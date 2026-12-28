<?php

namespace App\Support\DocumentVault;

use App\Contracts\DocumentVaultSourceAdapter;
use App\Models\VaultDocument;
use App\Support\SriLankanRegions;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Adapter for standalone Admin-managed Document Vault uploads (`vault_managed`)
 * stored exclusively on the private `local` disk under `document-vault/items/{id}/`.
 */
class VaultManagedDocumentSourceAdapter implements DocumentVaultSourceAdapter
{
    public const PRIVATE_DISK = 'local';

    public function sourceType(): string
    {
        return VaultDocument::SOURCE_VAULT_MANAGED;
    }

    public function label(): string
    {
        return 'Admin Regulatory Upload';
    }

    public function keyPrefix(): string
    {
        return 'vault';
    }

    public function isVaultManaged(): bool
    {
        return true;
    }

    public function indexQuery(string $today, string $thirtyDaysAhead): Builder
    {
        $driver = DB::connection()->getDriverName();
        $docKeyExpr = $driver === 'sqlite'
            ? "'vault-' || CAST(vd.id AS TEXT)"
            : "CONCAT('vault-', vd.id::text)";

        $districtExpr = "COALESCE(NULLIF(vd.district, ''), NULLIF(v.location, ''))";
        $provinceFallback = SriLankanRegions::provinceCaseSql($districtExpr);
        $provinceExpr = "COALESCE(NULLIF(vd.province, ''), {$provinceFallback})";

        $effectiveStatusExpr = "CASE
            WHEN vd.archived_at IS NOT NULL THEN 'archived'
            WHEN vd.compliance_status = 'superseded' THEN 'superseded'
            WHEN vd.compliance_status = 'flagged' THEN 'flagged'
            WHEN vd.expiry_date IS NOT NULL AND vd.expiry_date < ? THEN 'expired'
            WHEN vd.expiry_date IS NOT NULL AND vd.expiry_date <= ? THEN 'expiring_soon'
            ELSE 'verified'
        END";

        return DB::table('vault_documents as vd')
            ->leftJoin('vendors as v', 'v.id', '=', 'vd.vendor_id')
            ->where('vd.source_type', '=', VaultDocument::SOURCE_VAULT_MANAGED)
            ->selectRaw("{$docKeyExpr} AS doc_key")
            ->selectRaw('? AS source_type', [VaultDocument::SOURCE_VAULT_MANAGED])
            ->selectRaw('vd.id AS source_id')
            ->selectRaw('vd.id AS vault_document_id')
            ->selectRaw('vd.title AS title')
            ->selectRaw("COALESCE(vd.original_name, '') AS original_name")
            ->selectRaw("COALESCE(vd.mime, '') AS mime")
            ->selectRaw('COALESCE(vd.size, 0) AS size')
            ->selectRaw('vd.checksum_sha256 AS checksum_sha256')
            ->selectRaw('vd.vendor_id AS vendor_id')
            ->selectRaw('NULL AS vendor_application_id')
            ->selectRaw("COALESCE(NULLIF(v.business_name, ''), 'Platform Regulatory') AS organization_name")
            ->selectRaw("COALESCE(v.business_registration_no, '') AS br_number")
            ->selectRaw('vd.category AS category')
            ->selectRaw("COALESCE(vd.regulatory_authority, '') AS regulatory_authority")
            ->selectRaw("{$provinceExpr} AS province")
            ->selectRaw("{$districtExpr} AS district")
            ->selectRaw('vd.classification AS classification')
            ->selectRaw("'managed' AS source_review_status")
            ->selectRaw('vd.compliance_status AS overlay_compliance_status')
            ->selectRaw("{$effectiveStatusExpr} AS effective_status", [$today, $thirtyDaysAhead])
            ->selectRaw("CASE WHEN vd.compliance_status = 'superseded' THEN 1 ELSE 0 END AS is_superseded")
            ->selectRaw('CASE WHEN vd.archived_at IS NOT NULL THEN 1 ELSE 0 END AS is_archived')
            ->selectRaw('vd.version AS version')
            ->selectRaw('vd.expiry_date AS expiry_date')
            ->selectRaw('vd.created_at AS ingested_at');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDetail(int $sourceId): ?array
    {
        $doc = VaultDocument::query()
            ->with([
                'vendor',
                'uploader:id,name,email,role',
                'events' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
            ])
            ->where('source_type', VaultDocument::SOURCE_VAULT_MANAGED)
            ->find($sourceId);

        if ($doc === null) {
            return null;
        }

        $rootDoc = $this->findChainRoot($doc);
        $chainIds = $this->collectChainIds($rootDoc);

        $versions = VaultDocument::query()
            ->whereIn('id', $chainIds)
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VaultDocument $ver): array => [
                'doc_key' => 'vault-'.$ver->getKey(),
                'version' => (int) $ver->version,
                'original_name' => $ver->original_name ?: $ver->title,
                'review_status' => $ver->archived_at !== null ? 'archived' : ($ver->compliance_status === 'superseded' ? 'superseded' : 'active'),
                'is_current' => (int) $ver->getKey() === (int) $doc->getKey(),
                'size' => (int) $ver->size,
                'created_at' => $ver->created_at,
                'reviewed_at' => null,
                'review_note' => null,
            ])
            ->values()
            ->all();

        $fileInfo = $this->resolvePrivateFile($sourceId);
        $fileExists = false;

        if ($fileInfo !== null) {
            $disk = Storage::disk($fileInfo['disk']);
            $realRoot = realpath($disk->path($fileInfo['allowed_root_relative']));
            $realFile = $disk->exists($fileInfo['path']) ? realpath($disk->path($fileInfo['path'])) : false;

            $fileExists = is_string($realRoot)
                && is_string($realFile)
                && str_starts_with($realFile, rtrim($realRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR);
        }

        $today = today()->toDateString();
        $thirtyDays = today()->addDays(30)->toDateString();
        $expiryStr = $doc->expiry_date?->toDateString();

        $effectiveStatus = match (true) {
            $doc->archived_at !== null => 'archived',
            $doc->compliance_status === VaultDocument::STATUS_SUPERSEDED => 'superseded',
            $doc->compliance_status === VaultDocument::STATUS_FLAGGED => 'flagged',
            $expiryStr !== null && $expiryStr < $today => 'expired',
            $expiryStr !== null && $expiryStr <= $thirtyDays => 'expiring_soon',
            default => 'verified',
        };

        $categories = config('document_vault.categories', []);
        $rawDistrict = $doc->district ?: $doc->vendor?->location;
        $canonicalDistrict = SriLankanRegions::normalizeDistrict($rawDistrict);
        $province = $doc->province ?: SriLankanRegions::provinceForDistrict($canonicalDistrict);

        return [
            'doc_key' => 'vault-'.$doc->getKey(),
            'source_type' => $this->sourceType(),
            'source_label' => $this->label(),
            'source_id' => (int) $doc->getKey(),
            'is_vault_managed' => true,
            'vault_document' => $doc,
            'title' => $doc->title,
            'description' => $doc->description,
            'original_name' => $doc->original_name ?: $doc->title,
            'mime' => $doc->mime ?: 'application/octet-stream',
            'size' => (int) $doc->size,
            'checksum_sha256' => $doc->checksum_sha256,
            'file_exists' => $fileExists,
            'previewable' => $fileExists && in_array($doc->mime, array_keys(config('document_vault.mime_extensions', [])), true),
            'category' => $doc->category,
            'category_label' => $categories[$doc->category]['label'] ?? ucfirst(str_replace('_', ' ', (string) $doc->category)),
            'regulatory_authority' => $doc->regulatory_authority,
            'province' => $province,
            'province_label' => SriLankanRegions::provinceLabel($province),
            'district' => $canonicalDistrict ?? $rawDistrict,
            'district_label' => SriLankanRegions::districtLabel($canonicalDistrict) ?? ($rawDistrict ? ucwords(str_replace('-', ' ', $rawDistrict)) : null),
            'classification' => $doc->classification,
            'source_review_status' => 'managed',
            'overlay_compliance_status' => $doc->compliance_status,
            'compliance_note' => $doc->compliance_note,
            'effective_status' => $effectiveStatus,
            'expiry_date' => $doc->expiry_date,
            'version' => (int) $doc->version,
            'is_superseded' => $doc->isSuperseded(),
            'is_archived' => $doc->isArchived(),
            'ingested_at' => $doc->created_at,
            'updated_at' => $doc->updated_at,
            'organization_name' => $doc->vendor?->business_name ?: 'Platform Regulatory',
            'br_number' => $doc->vendor?->business_registration_no,
            'vendor_id' => $doc->vendor_id,
            'vendor_user_id' => $doc->vendor?->user_id,
            'vendor_application_id' => null,
            'application_is_demo' => false,
            'application_status' => null,
            'uploader_name' => $doc->uploader?->name,
            'reviewer_name' => null,
            'reviewed_at' => null,
            'source_review_note' => null,
            'versions' => $versions,
            'events' => $doc->events,
        ];
    }

    /**
     * @return array{disk: string, path: string, allowed_root_relative: string, original_name: string, mime: string, size: int}|null
     */
    public function resolvePrivateFile(int $sourceId): ?array
    {
        $doc = VaultDocument::query()
            ->where('source_type', VaultDocument::SOURCE_VAULT_MANAGED)
            ->find($sourceId);

        if ($doc === null || $doc->disk !== self::PRIVATE_DISK || empty($doc->path)) {
            return null;
        }

        $prefix = trim((string) config('document_vault.storage_prefix', 'document-vault/items'), '/');
        $rootRelative = $prefix.'/'.$doc->getKey();
        $path = (string) $doc->path;

        if (! str_starts_with($path, $rootRelative.'/')) {
            return null;
        }

        $mime = in_array($doc->mime, array_keys(config('document_vault.mime_extensions', [])), true)
            ? (string) $doc->mime
            : 'application/octet-stream';

        return [
            'disk' => self::PRIVATE_DISK,
            'path' => $path,
            'allowed_root_relative' => $rootRelative,
            'original_name' => (string) ($doc->original_name ?: $doc->title),
            'mime' => $mime,
            'size' => (int) $doc->size,
        ];
    }

    private function findChainRoot(VaultDocument $doc): VaultDocument
    {
        $current = $doc;
        $seen = [$current->getKey() => true];

        while ($current->supersedes_id !== null && ! isset($seen[$current->supersedes_id])) {
            $parent = VaultDocument::query()->find($current->supersedes_id);
            if ($parent === null) {
                break;
            }
            $seen[$parent->getKey()] = true;
            $current = $parent;
        }

        return $current;
    }

    /**
     * @return list<int>
     */
    private function collectChainIds(VaultDocument $root): array
    {
        $ids = [(int) $root->getKey()];
        $queue = [(int) $root->getKey()];

        while ($queue !== []) {
            $children = VaultDocument::query()
                ->whereIn('supersedes_id', $queue)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $new = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $new);
            $queue = $new;
        }

        return $ids;
    }
}
