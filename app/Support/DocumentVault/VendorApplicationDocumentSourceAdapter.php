<?php

namespace App\Support\DocumentVault;

use App\Contracts\DocumentVaultSourceAdapter;
use App\Models\VaultDocument;
use App\Models\VendorApplicationDocument;
use App\Support\SriLankanRegions;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Read-only adapter exposing `vendor_application_documents` inside Document
 * Vault with optional `vault_documents` metadata overlays.
 *
 * Vendor Applications retains sole ownership of submission, replacement,
 * review decisions, and physical private files.
 */
class VendorApplicationDocumentSourceAdapter implements DocumentVaultSourceAdapter
{
    public const PRIVATE_DISK = 'local';

    public function sourceType(): string
    {
        return VaultDocument::SOURCE_VENDOR_APPLICATION_DOCUMENT;
    }

    public function label(): string
    {
        return 'Vendor Application Document';
    }

    public function keyPrefix(): string
    {
        return 'app';
    }

    public function isVaultManaged(): bool
    {
        return false;
    }

    public function indexQuery(string $today, string $thirtyDaysAhead): Builder
    {
        $driver = DB::connection()->getDriverName();
        $docKeyExpr = $driver === 'sqlite'
            ? "'app-' || CAST(vad.id AS TEXT)"
            : "CONCAT('app-', vad.id::text)";

        $districtExpr = "COALESCE(NULLIF(ov.district, ''), NULLIF(va.location, ''), NULLIF(v.location, ''))";
        $provinceFallback = SriLankanRegions::provinceCaseSql($districtExpr);
        $provinceExpr = "COALESCE(NULLIF(ov.province, ''), {$provinceFallback})";

        $effectiveStatusExpr = "CASE
            WHEN vad.review_status = 'superseded' THEN 'superseded'
            WHEN ov.compliance_status = 'flagged' THEN 'flagged'
            WHEN ov.expiry_date IS NOT NULL AND ov.expiry_date < ? THEN 'expired'
            WHEN vad.review_status = 'changes_requested' THEN 'changes_requested'
            WHEN vad.review_status = 'submitted' THEN 'pending_verification'
            WHEN ov.expiry_date IS NOT NULL AND ov.expiry_date <= ? THEN 'expiring_soon'
            WHEN vad.review_status = 'accepted' THEN 'verified'
            ELSE 'pending_verification'
        END";

        return DB::table('vendor_application_documents as vad')
            ->join('vendor_applications as va', 'va.id', '=', 'vad.vendor_application_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'va.vendor_id')
            ->leftJoin('vault_documents as ov', function ($join): void {
                $join->on('ov.source_id', '=', 'vad.id')
                    ->where('ov.source_type', '=', VaultDocument::SOURCE_VENDOR_APPLICATION_DOCUMENT);
            })
            ->selectRaw("{$docKeyExpr} AS doc_key")
            ->selectRaw('? AS source_type', [VaultDocument::SOURCE_VENDOR_APPLICATION_DOCUMENT])
            ->selectRaw('vad.id AS source_id')
            ->selectRaw('ov.id AS vault_document_id')
            ->selectRaw("COALESCE(NULLIF(ov.title, ''), NULLIF(vad.original_name, ''), 'Verification Document') AS title")
            ->selectRaw("COALESCE(vad.original_name, '') AS original_name")
            ->selectRaw("COALESCE(vad.mime, '') AS mime")
            ->selectRaw('COALESCE(vad.size, 0) AS size')
            ->selectRaw('ov.checksum_sha256 AS checksum_sha256')
            ->selectRaw('va.vendor_id AS vendor_id')
            ->selectRaw('vad.vendor_application_id AS vendor_application_id')
            ->selectRaw("COALESCE(NULLIF(v.business_name, ''), NULLIF(va.business_name, ''), 'Vendor Application') AS organization_name")
            ->selectRaw("COALESCE(v.business_registration_no, '') AS br_number")
            ->selectRaw("COALESCE(NULLIF(ov.category, ''), 'vendor_verification') AS category")
            ->selectRaw("COALESCE(NULLIF(ov.regulatory_authority, ''), 'WeddingSphere Vendor Onboarding') AS regulatory_authority")
            ->selectRaw("{$provinceExpr} AS province")
            ->selectRaw("{$districtExpr} AS district")
            ->selectRaw("COALESCE(NULLIF(ov.classification, ''), 'confidential') AS classification")
            ->selectRaw('vad.review_status AS source_review_status')
            ->selectRaw("COALESCE(ov.compliance_status, '') AS overlay_compliance_status")
            ->selectRaw("{$effectiveStatusExpr} AS effective_status", [$today, $thirtyDaysAhead])
            ->selectRaw("CASE WHEN vad.review_status = 'superseded' THEN 1 ELSE 0 END AS is_superseded")
            ->selectRaw('0 AS is_archived')
            ->selectRaw('vad.version AS version')
            ->selectRaw('ov.expiry_date AS expiry_date')
            ->selectRaw('vad.created_at AS ingested_at');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetail(int $sourceId): ?array
    {
        $source = VendorApplicationDocument::query()
            ->with([
                'application.vendor',
                'uploader:id,name,email,role',
                'reviewer:id,name,email,role',
            ])
            ->find($sourceId);

        if ($source === null) {
            return null;
        }

        $overlay = VaultDocument::query()
            ->with(['events' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id')])
            ->where('source_type', VaultDocument::SOURCE_VENDOR_APPLICATION_DOCUMENT)
            ->where('source_id', $source->getKey())
            ->first();

        $application = $source->application;
        $vendor = $application?->vendor;

        $rawDistrict = $overlay?->district ?: ($application?->location ?: $vendor?->location);
        $canonicalDistrict = SriLankanRegions::normalizeDistrict($rawDistrict);
        $province = $overlay?->province ?: SriLankanRegions::provinceForDistrict($canonicalDistrict);

        $fileInfo = $this->resolvePrivateFile($sourceId);
        $fileExists = false;
        $computedChecksum = $overlay?->checksum_sha256;

        if ($fileInfo !== null) {
            $disk = Storage::disk($fileInfo['disk']);
            $realPath = $this->verifiedRealPath($fileInfo);

            if ($realPath !== null) {
                $fileExists = true;
                if ($computedChecksum === null) {
                    $hash = @hash_file('sha256', $realPath);
                    $computedChecksum = is_string($hash) ? $hash : null;
                }
            }
        }

        $versions = VendorApplicationDocument::query()
            ->where('vendor_application_id', $source->vendor_application_id)
            ->where('document_type', $source->document_type)
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VendorApplicationDocument $ver): array => [
                'doc_key' => 'app-'.$ver->getKey(),
                'version' => (int) $ver->version,
                'original_name' => $ver->original_name ?: 'Verification Document',
                'review_status' => (string) $ver->review_status,
                'is_current' => (int) $ver->getKey() === (int) $source->getKey(),
                'size' => (int) $ver->size,
                'created_at' => $ver->created_at,
                'reviewed_at' => $ver->reviewed_at,
                'review_note' => $ver->review_note,
            ])
            ->values()
            ->all();

        $today = today()->toDateString();
        $thirtyDays = today()->addDays(30)->toDateString();
        $expiryStr = $overlay?->expiry_date?->toDateString();

        $effectiveStatus = match (true) {
            $source->review_status === 'superseded' => 'superseded',
            $overlay?->compliance_status === VaultDocument::STATUS_FLAGGED => 'flagged',
            $expiryStr !== null && $expiryStr < $today => 'expired',
            $source->review_status === 'changes_requested' => 'changes_requested',
            $source->review_status === 'submitted' => 'pending_verification',
            $expiryStr !== null && $expiryStr <= $thirtyDays => 'expiring_soon',
            $source->review_status === 'accepted' => 'verified',
            default => 'pending_verification',
        };

        $categories = config('document_vault.categories', []);
        $category = $overlay?->category ?: 'vendor_verification';

        return [
            'doc_key' => 'app-'.$source->getKey(),
            'source_type' => $this->sourceType(),
            'source_label' => $this->label(),
            'source_id' => (int) $source->getKey(),
            'is_vault_managed' => false,
            'vault_document' => $overlay,
            'title' => $overlay?->title ?: ($source->original_name ?: 'Verification Document'),
            'description' => $overlay?->description,
            'original_name' => $source->original_name ?: 'verification-document',
            'mime' => $source->mime ?: 'application/octet-stream',
            'size' => (int) $source->size,
            'checksum_sha256' => $computedChecksum,
            'file_exists' => $fileExists,
            'previewable' => $fileExists && in_array($source->mime, array_keys(config('document_vault.mime_extensions', [])), true),
            'category' => $category,
            'category_label' => $categories[$category]['label'] ?? ucfirst(str_replace('_', ' ', $category)),
            'regulatory_authority' => $overlay?->regulatory_authority ?: 'WeddingSphere Vendor Onboarding',
            'province' => $province,
            'province_label' => SriLankanRegions::provinceLabel($province),
            'district' => $canonicalDistrict ?? $rawDistrict,
            'district_label' => SriLankanRegions::districtLabel($canonicalDistrict) ?? ($rawDistrict ? ucwords(str_replace('-', ' ', $rawDistrict)) : null),
            'classification' => $overlay?->classification ?: 'confidential',
            'source_review_status' => (string) $source->review_status,
            'overlay_compliance_status' => $overlay?->compliance_status ?: VaultDocument::STATUS_ACTIVE,
            'compliance_note' => $overlay?->compliance_note,
            'effective_status' => $effectiveStatus,
            'expiry_date' => $overlay?->expiry_date,
            'version' => (int) $source->version,
            'is_superseded' => $source->review_status === 'superseded',
            'is_archived' => false,
            'ingested_at' => $source->created_at,
            'updated_at' => $overlay?->updated_at ?: $source->updated_at,
            'organization_name' => $vendor?->business_name ?: ($application?->business_name ?: 'Vendor Application'),
            'br_number' => $vendor?->business_registration_no,
            'vendor_id' => $vendor?->getKey(),
            'vendor_user_id' => $vendor?->user_id ?: $application?->user_id,
            'vendor_application_id' => $application?->getKey(),
            'application_is_demo' => (bool) $application?->isDemo(),
            'application_status' => $application?->status,
            'uploader_name' => $source->uploader?->name,
            'reviewer_name' => $source->reviewer?->name,
            'reviewed_at' => $source->reviewed_at,
            'source_review_note' => $source->review_note,
            'versions' => $versions,
            'events' => $overlay?->events ?? collect(),
        ];
    }

    /**
     * @return array{disk: string, path: string, allowed_root_relative: string, original_name: string, mime: string, size: int}|null
     */
    public function resolvePrivateFile(int $sourceId): ?array
    {
        $source = VendorApplicationDocument::query()->find($sourceId);

        if ($source === null || $source->disk !== self::PRIVATE_DISK) {
            return null;
        }

        $rootRelative = 'vendor-docs/applications/'.$source->vendor_application_id;
        $path = (string) $source->path;

        if ($path === '' || ! str_starts_with($path, $rootRelative.'/')) {
            return null;
        }

        $mime = in_array($source->mime, array_keys(config('document_vault.mime_extensions', [])), true)
            ? (string) $source->mime
            : 'application/octet-stream';

        return [
            'disk' => self::PRIVATE_DISK,
            'path' => $path,
            'allowed_root_relative' => $rootRelative,
            'original_name' => (string) ($source->original_name ?: 'verification-document-v'.$source->version),
            'mime' => $mime,
            'size' => (int) $source->size,
        ];
    }

    /**
     * @param  array{disk: string, path: string, allowed_root_relative: string}  $fileInfo
     */
    private function verifiedRealPath(array $fileInfo): ?string
    {
        $path = $fileInfo['path'];
        $prefix = $fileInfo['allowed_root_relative'].'/';

        if (
            str_contains($path, "\0")
            || str_contains($path, '\\')
            || str_starts_with($path, '/')
            || ! str_starts_with($path, $prefix)
        ) {
            return null;
        }

        $relative = substr($path, strlen($prefix));
        if ($relative === '' || str_contains($relative, '/')) {
            return null;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        $disk = Storage::disk($fileInfo['disk']);
        if (! $disk->exists($path)) {
            return null;
        }

        $realRoot = realpath($disk->path($fileInfo['allowed_root_relative']));
        $realFile = realpath($disk->path($path));

        if (
            ! is_string($realRoot)
            || ! is_string($realFile)
            || ! str_starts_with($realFile, rtrim($realRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
        ) {
            return null;
        }

        return $realFile;
    }
}
