<?php

namespace App\Services;

use App\Contracts\DocumentVaultSourceAdapter;
use App\Models\User;
use App\Models\VaultDocument;
use App\Models\VaultDocumentEvent;
use App\Models\VaultReminderLog;
use App\Notifications\DocumentExpiryReminder;
use App\Support\SriLankanRegions;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

/**
 * Core service for the hybrid Admin Document Vault.
 *
 * Aggregates all registered DocumentVaultSourceAdapter implementations at the
 * SQL layer (no full-collection loading), manages standalone private uploads
 * and optional external-source metadata overlays, enforces strict path
 * containment, streams safe CSV/ZIP exports, dispatches idempotent expiry
 * reminders, and logs safe structured events to AuditLogger (`domain = 'int'`).
 */
class DocumentVaultService
{
    /**
     * @var array<string, DocumentVaultSourceAdapter>
     */
    private array $adapters = [];

    /**
     * @var array<string, string>
     */
    private array $prefixToSource = [];

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {
        $sources = config('document_vault.sources', []);

        foreach ($sources as $sourceType => $meta) {
            $class = $meta['adapter'] ?? null;
            if (! is_string($class) || ! class_exists($class)) {
                continue;
            }

            $adapter = app($class);
            if (! $adapter instanceof DocumentVaultSourceAdapter) {
                continue;
            }

            $this->registerAdapter($adapter);
        }
    }

    /**
     * Register a source adapter dynamically (supports future document sources
     * without modifying directory or UI logic).
     */
    public function registerAdapter(DocumentVaultSourceAdapter $adapter): void
    {
        $this->adapters[$adapter->sourceType()] = $adapter;
        $this->prefixToSource[$adapter->keyPrefix()] = $adapter->sourceType();
    }

    /**
     * @return array<string, DocumentVaultSourceAdapter>
     */
    public function adapters(): array
    {
        return $this->adapters;
    }

    /**
     * Parse an opaque typed document key (`app-12`, `vault-5`).
     *
     * @return array{source_type: string, source_id: int, adapter: DocumentVaultSourceAdapter}|null
     */
    public function parseDocKey(string $docKey): ?array
    {
        if (! preg_match('/^([a-z][a-z0-9_]*)-([1-9][0-9]*)$/', trim($docKey), $matches)) {
            return null;
        }

        $prefix = $matches[1];
        $sourceId = (int) $matches[2];
        $sourceType = $this->prefixToSource[$prefix] ?? null;

        if ($sourceType === null || ! isset($this->adapters[$sourceType])) {
            return null;
        }

        return [
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'adapter' => $this->adapters[$sourceType],
        ];
    }

    /**
     * Build the SQL UNION ALL base query across all registered adapters.
     */
    public function baseQuery(): Builder
    {
        if ($this->adapters === []) {
            throw new RuntimeException('No Document Vault source adapters are registered.');
        }

        $today = today()->toDateString();
        $thirtyDaysAhead = today()->addDays(30)->toDateString();

        $queries = array_values(array_map(
            fn (DocumentVaultSourceAdapter $adapter): Builder => $adapter->indexQuery($today, $thirtyDaysAhead),
            $this->adapters,
        ));

        $union = array_shift($queries);
        foreach ($queries as $query) {
            $union->unionAll($query);
        }

        return DB::query()->fromSub($union, 'vault_index');
    }

    /**
     * Compute real live summary KPIs, category tab counts, and expiry bucket
     * counts in a single SQL aggregate pass.
     *
     * @return array{
     *   summary: array<string, int>,
     *   category_counts: array<string, int>,
     *   expiry_buckets: array<string, int>,
     *   last_reminder_run: ?string,
     *   reminders_dispatched_total: int,
     *   reminders_dispatched_month: int
     * }
     */
    public function dashboardStats(): array
    {
        $today = today()->toDateString();
        $day7 = today()->addDays(7)->toDateString();
        $day30 = today()->addDays(30)->toDateString();
        $day60 = today()->addDays(60)->toDateString();

        $categories = array_keys(config('document_vault.categories', []));
        $activeScope = 'is_superseded = 0 AND is_archived = 0';

        $selects = [
            "SUM(CASE WHEN {$activeScope} THEN 1 ELSE 0 END) AS total_active",
            "SUM(CASE WHEN {$activeScope} AND source_type = 'vendor_application_document' THEN 1 ELSE 0 END) AS total_app_docs",
            "SUM(CASE WHEN {$activeScope} AND source_type = 'vault_managed' THEN 1 ELSE 0 END) AS total_vault_managed",
            'SUM(CASE WHEN is_superseded = 1 THEN 1 ELSE 0 END) AS total_superseded',
            'SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END) AS total_archived',
            "SUM(CASE WHEN {$activeScope} AND effective_status = 'pending_verification' THEN 1 ELSE 0 END) AS pending_verification",
            "SUM(CASE WHEN {$activeScope} AND expiry_date IS NOT NULL THEN 1 ELSE 0 END) AS with_expiry",
            "SUM(CASE WHEN {$activeScope} AND expiry_date IS NOT NULL AND expiry_date >= '{$today}' AND expiry_date <= '{$day30}' THEN 1 ELSE 0 END) AS expiring_30",
            "SUM(CASE WHEN {$activeScope} AND effective_status IN ('flagged', 'changes_requested', 'expired') THEN 1 ELSE 0 END) AS flagged_non_compliant",
            "SUM(CASE WHEN {$activeScope} AND expiry_date IS NOT NULL AND expiry_date < '{$today}' THEN 1 ELSE 0 END) AS bucket_expired",
            "SUM(CASE WHEN {$activeScope} AND expiry_date IS NOT NULL AND expiry_date >= '{$today}' AND expiry_date <= '{$day7}' THEN 1 ELSE 0 END) AS bucket_7",
            "SUM(CASE WHEN {$activeScope} AND expiry_date IS NOT NULL AND expiry_date > '{$day7}' AND expiry_date <= '{$day30}' THEN 1 ELSE 0 END) AS bucket_30",
            "SUM(CASE WHEN {$activeScope} AND expiry_date IS NOT NULL AND expiry_date > '{$day30}' AND expiry_date <= '{$day60}' THEN 1 ELSE 0 END) AS bucket_60",
        ];

        foreach ($categories as $slug) {
            $safe = preg_replace('/[^a-z0-9_]/', '', strtolower($slug));
            $selects[] = "SUM(CASE WHEN {$activeScope} AND category = '{$safe}' THEN 1 ELSE 0 END) AS cat_{$safe}";
        }

        $row = $this->baseQuery()->selectRaw(implode(', ', $selects))->first();

        $categoryCounts = ['all' => (int) ($row->total_active ?? 0)];
        foreach ($categories as $slug) {
            $safe = preg_replace('/[^a-z0-9_]/', '', strtolower($slug));
            $categoryCounts[$slug] = (int) ($row->{'cat_'.$safe} ?? 0);
        }

        $lastRun = VaultReminderLog::query()->max('sent_at');
        $totalDispatched = (int) VaultReminderLog::query()->sum('recipient_count');
        $monthDispatched = (int) VaultReminderLog::query()
            ->where('sent_at', '>=', now()->startOfMonth())
            ->sum('recipient_count');

        return [
            'summary' => [
                'total_active' => (int) ($row->total_active ?? 0),
                'total_app_docs' => (int) ($row->total_app_docs ?? 0),
                'total_vault_managed' => (int) ($row->total_vault_managed ?? 0),
                'total_superseded' => (int) ($row->total_superseded ?? 0),
                'total_archived' => (int) ($row->total_archived ?? 0),
                'pending_verification' => (int) ($row->pending_verification ?? 0),
                'with_expiry' => (int) ($row->with_expiry ?? 0),
                'expiring_30' => (int) ($row->expiring_30 ?? 0),
                'flagged_non_compliant' => (int) ($row->flagged_non_compliant ?? 0),
            ],
            'category_counts' => $categoryCounts,
            'expiry_buckets' => [
                't60' => (int) ($row->bucket_60 ?? 0),
                't30' => (int) ($row->bucket_30 ?? 0),
                't7' => (int) ($row->bucket_7 ?? 0),
                'expired' => (int) ($row->bucket_expired ?? 0),
            ],
            'last_reminder_run' => $lastRun ? (string) $lastRun : null,
            'reminders_dispatched_total' => $totalDispatched,
            'reminders_dispatched_month' => $monthDispatched,
        ];
    }

    /**
     * Build a filtered, sorted SQL query for both pagination and CSV export.
     *
     * @param  array<string, mixed>  $filters
     */
    public function filteredQuery(array $filters): Builder
    {
        $query = $this->baseQuery();

        $status = (string) ($filters['status'] ?? 'all');
        $showSuperseded = (bool) ($filters['show_superseded'] ?? false);

        if ($status === 'superseded') {
            $query->where('is_superseded', 1);
        } elseif ($status === 'archived') {
            $query->where('is_archived', 1);
        } else {
            $query->where('is_archived', 0);

            if (! $showSuperseded) {
                $query->where('is_superseded', 0);
            }

            if ($status !== 'all') {
                $query->where('effective_status', $status);
            }
        }

        $category = (string) ($filters['category'] ?? 'all');
        if ($category !== 'all' && $category !== '') {
            $query->where('category', $category);
        }

        $province = (string) ($filters['province'] ?? 'all');
        if ($province !== 'all' && $province !== '') {
            $query->where('province', $province);
        }

        $source = (string) ($filters['source'] ?? 'all');
        if ($source !== 'all' && $source !== '') {
            $query->where('source_type', $source);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function (Builder $sub) use ($needle): void {
                $sub->whereRaw('LOWER(title) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(original_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(organization_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(br_number) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(regulatory_authority) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(checksum_sha256, '')) LIKE ?", [$needle]);
            });
        }

        $sort = (string) ($filters['sort'] ?? 'newest');
        match ($sort) {
            'oldest' => $query->orderBy('ingested_at')->orderBy('doc_key'),
            'title_asc' => $query->orderByRaw('LOWER(title) ASC')->orderBy('doc_key'),
            'expiry_asc' => $query->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('expiry_date')
                ->orderByDesc('ingested_at'),
            'status' => $query->orderBy('effective_status')->orderByDesc('ingested_at'),
            default => $query->orderByDesc('ingested_at')->orderByDesc('source_id'),
        };

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage, int $page, string $path, array $queryParams): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->paginate($perPage, ['*'], 'page', $page)
            ->withPath($path)
            ->appends($queryParams);
    }

    /**
     * Fetch the full dossier for an opaque typed document key.
     *
     * @return array<string, mixed>|null
     */
    public function findDetail(string $docKey): ?array
    {
        $parsed = $this->parseDocKey($docKey);
        if ($parsed === null) {
            return null;
        }

        return $parsed['adapter']->findDetail($parsed['source_id']);
    }

    /**
     * Resolve and strictly verify a private file path on disk before streaming.
     *
     * @return array{disk: string, path: string, real_path: string, original_name: string, mime: string, size: int}|null
     */
    public function resolveVerifiedFile(string $docKey): ?array
    {
        $parsed = $this->parseDocKey($docKey);
        if ($parsed === null) {
            return null;
        }

        $info = $parsed['adapter']->resolvePrivateFile($parsed['source_id']);
        if ($info === null || $info['disk'] !== 'local') {
            return null;
        }

        $path = $info['path'];
        $prefix = rtrim($info['allowed_root_relative'], '/').'/';

        if (
            $path === ''
            || str_contains($path, "\0")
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

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return null;
        }

        $realRoot = realpath($disk->path($info['allowed_root_relative']));
        $realFile = realpath($disk->path($path));

        if (
            ! is_string($realRoot)
            || ! is_string($realFile)
            || ! str_starts_with($realFile, rtrim($realRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
        ) {
            return null;
        }

        return [
            'disk' => 'local',
            'path' => $path,
            'real_path' => $realFile,
            'original_name' => $info['original_name'],
            'mime' => $info['mime'],
            'size' => $info['size'],
        ];
    }

    /**
     * Store a brand-new standalone Admin-managed regulatory document privately.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function uploadStandalone(array $attributes, UploadedFile $file, User $actor): VaultDocument
    {
        $mime = $this->validateUpload($file);
        $mimeMap = config('document_vault.mime_extensions', []);
        $extension = $mimeMap[$mime];
        $originalName = $this->sanitizeOriginalName($file);
        $size = (int) ($file->getSize() ?: 0);

        [$province, $district] = $this->normalizeLocation(
            $attributes['province'] ?? null,
            $attributes['district'] ?? null,
        );

        $storedPath = null;

        try {
            return DB::transaction(function () use ($attributes, $file, $actor, $mime, $extension, $originalName, $size, $province, $district, &$storedPath): VaultDocument {
                $doc = VaultDocument::query()->create([
                    'source_type' => VaultDocument::SOURCE_VAULT_MANAGED,
                    'source_id' => null,
                    'vendor_id' => $attributes['vendor_id'] ?? null,
                    'title' => trim((string) $attributes['title']),
                    'description' => $this->nullableTrim($attributes['description'] ?? null),
                    'category' => (string) $attributes['category'],
                    'regulatory_authority' => $this->nullableTrim($attributes['regulatory_authority'] ?? null),
                    'province' => $province,
                    'district' => $district,
                    'classification' => (string) ($attributes['classification'] ?? 'internal'),
                    'compliance_status' => VaultDocument::STATUS_ACTIVE,
                    'compliance_note' => $this->nullableTrim($attributes['compliance_note'] ?? null),
                    'expiry_date' => $attributes['expiry_date'] ?? null,
                    'disk' => (string) config('document_vault.disk', 'local'),
                    'path' => null,
                    'original_name' => $originalName,
                    'mime' => $mime,
                    'size' => $size,
                    'checksum_sha256' => null,
                    'version' => 1,
                    'uploaded_by' => $actor->getKey(),
                ]);

                $dir = trim((string) config('document_vault.storage_prefix', 'document-vault/items'), '/').'/'.$doc->getKey();
                $storedPath = $file->storeAs($dir, Str::uuid()->toString().'.'.$extension, 'local');

                if (! is_string($storedPath) || $storedPath === '') {
                    throw new RuntimeException('Unable to store document file privately.');
                }

                $fullPath = Storage::disk('local')->path($storedPath);
                $checksum = is_file($fullPath) ? hash_file('sha256', $fullPath) : null;

                $doc->path = $storedPath;
                $doc->checksum_sha256 = is_string($checksum) ? $checksum : null;
                $doc->save();

                $this->recordEvent($doc, VaultDocumentEvent::TYPE_UPLOADED, $actor, null, [
                    'version' => 1,
                    'category' => $doc->category,
                    'classification' => $doc->classification,
                    'checksum_prefix' => $doc->checksum_sha256 ? substr($doc->checksum_sha256, 0, 12) : null,
                ]);

                $this->auditLogger->record([
                    'domain' => 'int',
                    'severity' => 'info',
                    'action' => 'document_vault.uploaded',
                    'title' => 'Document Vault File Uploaded',
                    'summary' => sprintf('Uploaded standalone vault document "%s" (v1).', $doc->title),
                    'subject_type' => VaultDocument::class,
                    'subject_id' => (string) $doc->getKey(),
                    'subject_label' => $doc->title,
                    'context' => $doc->category,
                    'metadata' => [
                        'vault_document_id' => $doc->getKey(),
                        'source_type' => VaultDocument::SOURCE_VAULT_MANAGED,
                        'category' => $doc->category,
                        'classification' => $doc->classification,
                        'version' => 1,
                        'checksum_prefix' => $doc->checksum_sha256 ? substr($doc->checksum_sha256, 0, 12) : null,
                    ],
                ], $actor);

                return $doc->fresh();
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    /**
     * Upload a replacement version for a standalone Admin-managed document while
     * preserving the previous record, private file, and history.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function uploadNewVersion(VaultDocument $existing, UploadedFile $file, User $actor, array $attributes = []): VaultDocument
    {
        if (! $existing->isStandalone()) {
            throw ValidationException::withMessages([
                'document' => 'Replacement versions for vendor application documents must be uploaded through Vendor Applications.',
            ]);
        }

        $mime = $this->validateUpload($file);
        $mimeMap = config('document_vault.mime_extensions', []);
        $extension = $mimeMap[$mime];
        $originalName = $this->sanitizeOriginalName($file);
        $size = (int) ($file->getSize() ?: 0);
        $storedPath = null;

        try {
            return DB::transaction(function () use ($existing, $file, $actor, $mime, $extension, $originalName, $size, $attributes, &$storedPath): VaultDocument {
                $locked = VaultDocument::query()->whereKey($existing->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->isArchived()) {
                    throw ValidationException::withMessages([
                        'document' => 'Archived documents cannot receive new versions.',
                    ]);
                }

                if ($locked->isSuperseded()) {
                    throw ValidationException::withMessages([
                        'document' => 'Only the latest active version can be replaced.',
                    ]);
                }

                $newVersion = VaultDocument::query()->create([
                    'source_type' => VaultDocument::SOURCE_VAULT_MANAGED,
                    'source_id' => null,
                    'vendor_id' => $locked->vendor_id,
                    'title' => $locked->title,
                    'description' => $locked->description,
                    'category' => $locked->category,
                    'regulatory_authority' => $locked->regulatory_authority,
                    'province' => $locked->province,
                    'district' => $locked->district,
                    'classification' => $locked->classification,
                    'compliance_status' => VaultDocument::STATUS_ACTIVE,
                    'compliance_note' => $locked->compliance_note,
                    'expiry_date' => $attributes['expiry_date'] ?? $locked->expiry_date?->toDateString(),
                    'disk' => (string) config('document_vault.disk', 'local'),
                    'path' => null,
                    'original_name' => $originalName,
                    'mime' => $mime,
                    'size' => $size,
                    'checksum_sha256' => null,
                    'version' => $locked->version + 1,
                    'supersedes_id' => $locked->getKey(),
                    'uploaded_by' => $actor->getKey(),
                ]);

                $dir = trim((string) config('document_vault.storage_prefix', 'document-vault/items'), '/').'/'.$newVersion->getKey();
                $storedPath = $file->storeAs($dir, Str::uuid()->toString().'.'.$extension, 'local');

                if (! is_string($storedPath) || $storedPath === '') {
                    throw new RuntimeException('Unable to store replacement version privately.');
                }

                $fullPath = Storage::disk('local')->path($storedPath);
                $checksum = is_file($fullPath) ? hash_file('sha256', $fullPath) : null;

                $newVersion->path = $storedPath;
                $newVersion->checksum_sha256 = is_string($checksum) ? $checksum : null;
                $newVersion->save();

                $locked->compliance_status = VaultDocument::STATUS_SUPERSEDED;
                $locked->save();

                $note = $this->nullableTrim($attributes['note'] ?? null);

                $this->recordEvent($newVersion, VaultDocumentEvent::TYPE_VERSION_UPLOADED, $actor, $note, [
                    'version' => $newVersion->version,
                    'supersedes_id' => $locked->getKey(),
                    'checksum_prefix' => $newVersion->checksum_sha256 ? substr($newVersion->checksum_sha256, 0, 12) : null,
                ]);

                $this->auditLogger->record([
                    'domain' => 'int',
                    'severity' => 'info',
                    'action' => 'document_vault.version_uploaded',
                    'title' => 'Document Vault Version Uploaded',
                    'summary' => sprintf('Uploaded version %d of "%s" (supersedes v%d).', $newVersion->version, $newVersion->title, $locked->version),
                    'subject_type' => VaultDocument::class,
                    'subject_id' => (string) $newVersion->getKey(),
                    'subject_label' => $newVersion->title,
                    'context' => $newVersion->category,
                    'metadata' => [
                        'vault_document_id' => $newVersion->getKey(),
                        'supersedes_id' => $locked->getKey(),
                        'source_type' => VaultDocument::SOURCE_VAULT_MANAGED,
                        'category' => $newVersion->category,
                        'version' => $newVersion->version,
                        'checksum_prefix' => $newVersion->checksum_sha256 ? substr($newVersion->checksum_sha256, 0, 12) : null,
                    ],
                ], $actor);

                return $newVersion->fresh();
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    /**
     * Save metadata for either a standalone `vault_managed` record or an
     * optional overlay pointing at an external source record without modifying
     * the source row or file.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateMetadata(string $docKey, array $attributes, User $actor): VaultDocument
    {
        $parsed = $this->parseDocKey($docKey);
        if ($parsed === null) {
            throw ValidationException::withMessages(['document' => 'Invalid document identifier.']);
        }

        $detail = $parsed['adapter']->findDetail($parsed['source_id']);
        if ($detail === null) {
            abort(404);
        }

        [$province, $district] = $this->normalizeLocation(
            $attributes['province'] ?? null,
            $attributes['district'] ?? null,
        );

        $targetStatus = (string) ($attributes['compliance_status'] ?? VaultDocument::STATUS_ACTIVE);
        if (! array_key_exists($targetStatus, VaultDocument::COMPLIANCE_STATUS_OPTIONS)) {
            throw ValidationException::withMessages(['compliance_status' => 'Please choose a valid compliance status.']);
        }

        $note = $this->nullableTrim($attributes['compliance_note'] ?? null);

        return DB::transaction(function () use ($parsed, $detail, $attributes, $province, $district, $targetStatus, $note, $actor): VaultDocument {
            if ($parsed['adapter']->isVaultManaged()) {
                $doc = VaultDocument::query()
                    ->where('source_type', VaultDocument::SOURCE_VAULT_MANAGED)
                    ->whereKey($parsed['source_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($doc->isSuperseded()) {
                    throw ValidationException::withMessages([
                        'document' => 'Superseded document versions cannot be edited.',
                    ]);
                }

                $previousStatus = $doc->compliance_status;
            } else {
                $doc = VaultDocument::query()
                    ->where('source_type', $parsed['source_type'])
                    ->where('source_id', $parsed['source_id'])
                    ->lockForUpdate()
                    ->first();

                $previousStatus = $doc?->compliance_status ?? VaultDocument::STATUS_ACTIVE;

                if ($doc === null) {
                    $doc = new VaultDocument([
                        'source_type' => $parsed['source_type'],
                        'source_id' => $parsed['source_id'],
                        'vendor_id' => $detail['vendor_id'] ?? null,
                        'disk' => null,
                        'path' => null,
                        'original_name' => null,
                        'mime' => null,
                        'size' => 0,
                        'checksum_sha256' => $detail['checksum_sha256'] ?? null,
                        'version' => (int) ($detail['version'] ?? 1),
                        'uploaded_by' => $actor->getKey(),
                    ]);
                }
            }

            $doc->title = trim((string) ($attributes['title'] ?? $detail['title']));
            $doc->description = $this->nullableTrim($attributes['description'] ?? $doc->description);
            $doc->category = (string) ($attributes['category'] ?? $doc->category ?: 'vendor_verification');
            $doc->regulatory_authority = $this->nullableTrim($attributes['regulatory_authority'] ?? null);
            $doc->province = $province;
            $doc->district = $district;
            $doc->classification = (string) ($attributes['classification'] ?? $doc->classification ?: 'internal');
            $doc->expiry_date = $attributes['expiry_date'] ?: null;
            $doc->compliance_status = $targetStatus;
            $doc->compliance_note = $note;

            if (! $parsed['adapter']->isVaultManaged() && $doc->checksum_sha256 === null && ! empty($detail['checksum_sha256'])) {
                $doc->checksum_sha256 = $detail['checksum_sha256'];
            }

            $dirty = array_keys($doc->getDirty());
            $doc->save();

            $eventType = match (true) {
                $previousStatus !== VaultDocument::STATUS_FLAGGED && $targetStatus === VaultDocument::STATUS_FLAGGED => VaultDocumentEvent::TYPE_FLAGGED,
                $previousStatus === VaultDocument::STATUS_FLAGGED && $targetStatus === VaultDocument::STATUS_ACTIVE => VaultDocumentEvent::TYPE_FLAG_CLEARED,
                default => VaultDocumentEvent::TYPE_METADATA_UPDATED,
            };

            $auditAction = match ($eventType) {
                VaultDocumentEvent::TYPE_FLAGGED => 'document_vault.flagged',
                VaultDocumentEvent::TYPE_FLAG_CLEARED => 'document_vault.flag_cleared',
                default => 'document_vault.metadata_updated',
            };

            $safeChanged = array_values(array_diff($dirty, ['compliance_note', 'path', 'disk']));

            $this->recordEvent($doc, $eventType, $actor, $note, [
                'changed_fields' => $safeChanged,
                'previous_status' => $previousStatus,
                'new_status' => $targetStatus,
            ]);

            $this->auditLogger->record([
                'domain' => 'int',
                'severity' => $eventType === VaultDocumentEvent::TYPE_FLAGGED ? 'high' : 'info',
                'action' => $auditAction,
                'title' => match ($eventType) {
                    VaultDocumentEvent::TYPE_FLAGGED => 'Document Flagged in Vault',
                    VaultDocumentEvent::TYPE_FLAG_CLEARED => 'Document Vault Flag Cleared',
                    default => 'Document Vault Metadata Updated',
                },
                'summary' => sprintf('Updated compliance metadata for "%s".', $doc->title),
                'subject_type' => VaultDocument::class,
                'subject_id' => (string) $doc->getKey(),
                'subject_label' => $doc->title,
                'context' => $doc->category,
                'metadata' => [
                    'vault_document_id' => $doc->getKey(),
                    'source_type' => $doc->source_type,
                    'source_id' => $doc->source_id,
                    'category' => $doc->category,
                    'classification' => $doc->classification,
                    'previous_status' => $previousStatus,
                    'new_status' => $targetStatus,
                    'changed_fields' => $safeChanged,
                ],
            ], $actor);

            return $doc->fresh();
        });
    }

    /**
     * Soft-archive a standalone Admin-managed document while retaining its
     * physical private file, database row, and event history.
     */
    public function archiveStandalone(VaultDocument $doc, User $actor, ?string $note = null): VaultDocument
    {
        if (! $doc->isStandalone()) {
            throw ValidationException::withMessages([
                'document' => 'Vendor application documents cannot be archived from the Document Vault.',
            ]);
        }

        return DB::transaction(function () use ($doc, $actor, $note): VaultDocument {
            $locked = VaultDocument::query()->whereKey($doc->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isArchived()) {
                throw ValidationException::withMessages([
                    'document' => 'This document is already archived.',
                ]);
            }

            $locked->archived_at = now();
            $locked->save();

            $this->recordEvent($locked, VaultDocumentEvent::TYPE_ARCHIVED, $actor, $this->nullableTrim($note), [
                'version' => $locked->version,
            ]);

            $this->auditLogger->record([
                'domain' => 'int',
                'severity' => 'medium',
                'action' => 'document_vault.archived',
                'title' => 'Document Vault File Archived',
                'summary' => sprintf('Archived standalone document "%s" (v%d). File retained privately.', $locked->title, $locked->version),
                'subject_type' => VaultDocument::class,
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->title,
                'context' => $locked->category,
                'metadata' => [
                    'vault_document_id' => $locked->getKey(),
                    'source_type' => VaultDocument::SOURCE_VAULT_MANAGED,
                    'category' => $locked->category,
                    'version' => $locked->version,
                ],
            ], $actor);

            return $locked->fresh();
        });
    }

    /**
     * Stream a formula-safe UTF-8 CSV respecting active filters (works with 0 rows).
     *
     * @param  array<string, mixed>  $filters
     */
    public function streamCsvExport(array $filters, User $actor): StreamedResponse
    {
        $categories = config('document_vault.categories', []);
        $classifications = config('document_vault.classifications', []);
        $chunkSize = (int) config('document_vault.csv_chunk_size', 200);
        $filename = 'document-vault-export-'.now()->format('Y-m-d-His').'.csv';

        $this->auditLogger->record([
            'domain' => 'int',
            'severity' => 'info',
            'action' => 'document_vault.exported_csv',
            'title' => 'Document Vault CSV Exported',
            'summary' => 'Exported filtered Document Vault index as CSV.',
            'subject_type' => 'document_vault',
            'subject_id' => 'csv-export',
            'subject_label' => $filename,
            'metadata' => [
                'category_filter' => (string) ($filters['category'] ?? 'all'),
                'status_filter' => (string) ($filters['status'] ?? 'all'),
                'province_filter' => (string) ($filters['province'] ?? 'all'),
                'source_filter' => (string) ($filters['source'] ?? 'all'),
            ],
        ], $actor);

        return response()->streamDownload(function () use ($filters, $categories, $classifications, $chunkSize): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Excel compatibility.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Document Key',
                'Source Type',
                'Title',
                'Original Filename',
                'Organization',
                'BR Number',
                'Category',
                'Regulatory Authority',
                'Province',
                'District',
                'Classification',
                'Effective Status',
                'Source Review Status',
                'Version',
                'MIME Type',
                'Size (Bytes)',
                'SHA-256 Checksum',
                'Ingested Date',
                'Expiry Date',
            ]);

            $page = 1;
            do {
                $rows = $this->filteredQuery($filters)
                    ->forPage($page, $chunkSize)
                    ->get();

                foreach ($rows as $row) {
                    $catLabel = $categories[$row->category]['label'] ?? (string) $row->category;
                    $clsLabel = $classifications[$row->classification]['label'] ?? (string) $row->classification;

                    fputcsv($handle, array_map([$this, 'csvSafe'], [
                        $row->doc_key,
                        $row->source_type,
                        $row->title,
                        $row->original_name,
                        $row->organization_name,
                        $row->br_number,
                        $catLabel,
                        $row->regulatory_authority,
                        SriLankanRegions::provinceLabel($row->province) ?? '',
                        SriLankanRegions::districtLabel($row->district) ?? ($row->district ?? ''),
                        $clsLabel,
                        ucwords(str_replace('_', ' ', (string) $row->effective_status)),
                        $row->source_review_status,
                        $row->version,
                        $row->mime,
                        $row->size,
                        $row->checksum_sha256 ?? '',
                        $row->ingested_at ? substr((string) $row->ingested_at, 0, 10) : '',
                        $row->expiry_date ? substr((string) $row->expiry_date, 0, 10) : '',
                    ]));
                }

                $page++;
            } while ($rows->count() === $chunkSize);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Build and stream a temporary ZIP archive of selected private files plus a
     * formula-safe `manifest.csv` containing metadata and SHA-256 checksums.
     *
     * @param  list<string>  $docKeys
     */
    public function buildZipExport(array $docKeys, User $actor): BinaryFileResponse
    {
        $maxFiles = (int) config('document_vault.zip_max_files', 50);
        $maxBytes = (int) config('document_vault.zip_max_total_bytes', 52428800);

        $uniqueKeys = array_values(array_unique(array_filter(array_map(
            static fn ($k): string => is_string($k) ? trim($k) : '',
            $docKeys,
        ), static fn (string $k): bool => $k !== '')));

        if ($uniqueKeys === []) {
            throw ValidationException::withMessages([
                'doc_keys' => 'Select at least one document before exporting a ZIP archive.',
            ]);
        }

        if (count($uniqueKeys) > $maxFiles) {
            throw ValidationException::withMessages([
                'doc_keys' => sprintf('You can export at most %d documents per ZIP archive.', $maxFiles),
            ]);
        }

        $entries = [];
        $totalBytes = 0;
        $categories = config('document_vault.categories', []);

        foreach ($uniqueKeys as $docKey) {
            $detail = $this->findDetail($docKey);
            $file = $this->resolveVerifiedFile($docKey);

            if ($detail === null || $file === null) {
                throw ValidationException::withMessages([
                    'doc_keys' => sprintf('One or more selected documents (%s) are unavailable in private storage.', $docKey),
                ]);
            }

            $fileSize = (int) (@filesize($file['real_path']) ?: 0);
            $totalBytes += $fileSize;

            if ($totalBytes > $maxBytes) {
                throw ValidationException::withMessages([
                    'doc_keys' => sprintf(
                        'Selected files exceed the maximum ZIP export size (%s MB).',
                        number_format($maxBytes / 1048576, 0),
                    ),
                ]);
            }

            $hash = @hash_file('sha256', $file['real_path']);
            $entries[] = [
                'doc_key' => $docKey,
                'detail' => $detail,
                'real_path' => $file['real_path'],
                'size' => $fileSize,
                'checksum' => is_string($hash) ? $hash : '',
                'entry_name' => $this->safeZipEntryName($docKey, $file['original_name'], $file['mime']),
            ];
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'ws_vault_');
        if ($tempPath === false) {
            throw new RuntimeException('Unable to create temporary ZIP file.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Unable to initialize ZIP archive.');
        }

        $usedNames = [];
        $manifestRows = [];

        foreach ($entries as $entry) {
            $name = $entry['entry_name'];
            $counter = 1;
            while (isset($usedNames[strtolower($name)])) {
                $info = pathinfo($entry['entry_name']);
                $ext = isset($info['extension']) ? '.'.$info['extension'] : '';
                $name = ($info['filename'] ?? 'document').'-'.$counter.$ext;
                $counter++;
            }
            $usedNames[strtolower($name)] = true;

            $zip->addFile($entry['real_path'], 'files/'.$name);

            $d = $entry['detail'];
            $manifestRows[] = [
                $this->csvSafe($entry['doc_key']),
                $this->csvSafe('files/'.$name),
                $this->csvSafe($d['source_type']),
                $this->csvSafe($d['title']),
                $this->csvSafe($d['organization_name']),
                $this->csvSafe($categories[$d['category']]['label'] ?? $d['category']),
                $this->csvSafe($d['regulatory_authority'] ?? ''),
                $this->csvSafe($d['classification']),
                $this->csvSafe(ucwords(str_replace('_', ' ', (string) $d['effective_status']))),
                $this->csvSafe((string) $d['version']),
                $this->csvSafe($d['mime']),
                $this->csvSafe((string) $entry['size']),
                $this->csvSafe($entry['checksum']),
                $this->csvSafe($d['expiry_date']?->toDateString() ?? ''),
            ];

            if ($d['vault_document'] instanceof VaultDocument) {
                $this->recordEvent($d['vault_document'], VaultDocumentEvent::TYPE_EXPORTED_ZIP, $actor, null, [
                    'file_count' => count($entries),
                ]);
            }
        }

        $manifestHandle = fopen('php://temp', 'r+');
        if ($manifestHandle !== false) {
            fwrite($manifestHandle, "\xEF\xBB\xBF");
            fputcsv($manifestHandle, [
                'Document Key',
                'Archive Path',
                'Source Type',
                'Title',
                'Organization',
                'Category',
                'Regulatory Authority',
                'Classification',
                'Effective Status',
                'Version',
                'MIME Type',
                'Size (Bytes)',
                'SHA-256 Checksum',
                'Expiry Date',
            ]);
            foreach ($manifestRows as $row) {
                fputcsv($manifestHandle, $row);
            }
            rewind($manifestHandle);
            $manifestCsv = stream_get_contents($manifestHandle) ?: '';
            fclose($manifestHandle);
            $zip->addFromString('manifest.csv', $manifestCsv);
        }

        $zip->close();

        $this->auditLogger->record([
            'domain' => 'int',
            'severity' => 'info',
            'action' => 'document_vault.exported_zip',
            'title' => 'Document Vault ZIP Exported',
            'summary' => sprintf('Exported %d private file(s) from Document Vault as ZIP.', count($entries)),
            'subject_type' => 'document_vault',
            'subject_id' => 'zip-export',
            'subject_label' => 'Selected Files Archive',
            'metadata' => [
                'file_count' => count($entries),
                'total_bytes' => $totalBytes,
                'document_keys' => array_column($entries, 'doc_key'),
            ],
        ], $actor);

        return response()
            ->download($tempPath, 'document-vault-selection-'.now()->format('Y-m-d-His').'.zip', [
                'Content-Type' => 'application/zip',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Dispatch idempotent in-app expiry reminders to all active Admin accounts.
     *
     * @return array{documents_checked: int, reminders_sent: int, notifications_created: int}
     */
    public function dispatchExpiryReminders(?User $actor = null): array
    {
        $today = today();
        $intervals = config('document_vault.reminder_intervals', [60, 30, 7]);
        sort($intervals);

        $activeAdmins = User::query()
            ->where('role', 'admin')
            ->where('account_status', User::ACCOUNT_STATUS_ACTIVE)
            ->get();

        if ($activeAdmins->isEmpty()) {
            return [
                'documents_checked' => 0,
                'reminders_sent' => 0,
                'notifications_created' => 0,
            ];
        }

        $documents = VaultDocument::query()
            ->with('vendor:id,business_name')
            ->whereNotNull('expiry_date')
            ->whereNull('archived_at')
            ->where('compliance_status', '!=', VaultDocument::STATUS_SUPERSEDED)
            ->get();

        $remindersSent = 0;
        $notificationsCreated = 0;

        foreach ($documents as $doc) {
            if ($doc->expiry_date === null) {
                continue;
            }

            $daysRemaining = (int) $today->diffInDays($doc->expiry_date->copy()->startOfDay(), false);

            $threshold = null;
            if ($daysRemaining < 0) {
                $threshold = 0;
            } else {
                foreach ($intervals as $interval) {
                    if ($daysRemaining <= (int) $interval) {
                        $threshold = (int) $interval;
                        break;
                    }
                }
            }

            if ($threshold === null) {
                continue;
            }

            $expirySnapshot = $doc->expiry_date->toDateString();

            $created = DB::transaction(function () use ($doc, $threshold, $expirySnapshot, $daysRemaining, $activeAdmins, $actor): int {
                $alreadySent = VaultReminderLog::query()
                    ->where('vault_document_id', $doc->getKey())
                    ->where('interval_days', $threshold)
                    ->whereDate('expiry_date_snapshot', $expirySnapshot)
                    ->lockForUpdate()
                    ->exists();

                if ($alreadySent) {
                    return 0;
                }

                $docKey = $doc->typedKey();
                $orgName = $doc->vendor?->business_name;

                if ($doc->source_type === VaultDocument::SOURCE_VENDOR_APPLICATION_DOCUMENT && $doc->source_id !== null) {
                    $detail = $this->findDetail($docKey);
                    $orgName = $detail['organization_name'] ?? $orgName;
                }

                $notification = DocumentExpiryReminder::fromDocument(
                    $doc,
                    $docKey,
                    $threshold,
                    $daysRemaining,
                    $orgName,
                );

                $sentCount = 0;
                foreach ($activeAdmins as $admin) {
                    $before = $admin->notifications()->count();
                    $admin->notify($notification);
                    if ($admin->notifications()->count() > $before) {
                        $sentCount++;
                    }
                }

                VaultReminderLog::query()->create([
                    'vault_document_id' => $doc->getKey(),
                    'interval_days' => $threshold,
                    'expiry_date_snapshot' => $expirySnapshot,
                    'recipient_count' => $sentCount,
                    'sent_at' => now(),
                ]);

                $this->recordEvent($doc, VaultDocumentEvent::TYPE_REMINDER_DISPATCHED, $actor, null, [
                    'interval_days' => $threshold,
                    'expiry_date' => $expirySnapshot,
                    'recipient_count' => $sentCount,
                ]);

                return $sentCount;
            });

            if ($created > 0 || VaultReminderLog::query()
                ->where('vault_document_id', $doc->getKey())
                ->where('interval_days', $threshold)
                ->whereDate('expiry_date_snapshot', $expirySnapshot)
                ->where('sent_at', '>=', now()->subSeconds(5))
                ->exists()) {
                if ($created > 0) {
                    $remindersSent++;
                    $notificationsCreated += $created;
                }
            }
        }

        if ($remindersSent > 0 || $actor !== null) {
            $auditAttributes = [
                'domain' => 'int',
                'severity' => 'info',
                'action' => 'document_vault.reminders_dispatched',
                'title' => 'Document Expiry Reminders Checked',
                'summary' => sprintf('Checked %d document(s); dispatched %d reminder batch(es) (%d notification(s)).', $documents->count(), $remindersSent, $notificationsCreated),
                'subject_type' => 'document_vault',
                'subject_id' => 'expiry-reminders',
                'subject_label' => 'Expiry Reminder Check',
                'metadata' => [
                    'documents_checked' => $documents->count(),
                    'reminders_sent' => $remindersSent,
                    'notifications_created' => $notificationsCreated,
                ],
            ];

            if ($actor === null) {
                $auditAttributes['actor_name'] = 'Document Vault Scheduler';
                $auditAttributes['actor_role'] = 'system';
            }

            $this->auditLogger->record($auditAttributes, $actor);
        }

        return [
            'documents_checked' => $documents->count(),
            'reminders_sent' => $remindersSent,
            'notifications_created' => $notificationsCreated,
        ];
    }

    /**
     * Build sanitized download filename without internal paths or control bytes.
     */
    public function sanitizeDownloadFilename(string $rawName, string $mime, string $fallbackBase = 'document'): string
    {
        $name = str_replace(['\\', '/', "\0", "\r", "\n", '"', ';'], ' ', basename($rawName));
        $name = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $name) ?? '');
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');

        if ($name === '' || $name === '.' || $name === '..') {
            $ext = config('document_vault.mime_extensions.'.$mime, 'bin');

            return $fallbackBase.'.'.$ext;
        }

        return Str::limit($name, 180, '');
    }

    private function safeZipEntryName(string $docKey, string $rawName, string $mime): string
    {
        $clean = $this->sanitizeDownloadFilename($rawName, $mime, $docKey);
        $clean = preg_replace('/[^A-Za-z0-9._-]+/', '_', $clean) ?? $docKey;
        $clean = trim($clean, '._');

        if ($clean === '') {
            $ext = config('document_vault.mime_extensions.'.$mime, 'bin');
            $clean = $docKey.'.'.$ext;
        }

        return $docKey.'_'.Str::limit($clean, 120, '');
    }

    private function validateUpload(UploadedFile $file): string
    {
        $maxKb = (int) config('document_vault.max_upload_kb', 10240);
        $allowedExtensions = config('document_vault.allowed_extensions', ['pdf', 'jpg', 'jpeg', 'png']);
        $mimeMap = config('document_vault.mime_extensions', []);

        Validator::make(
            ['file' => $file],
            [
                'file' => [
                    'required',
                    'file',
                    'mimes:'.implode(',', $allowedExtensions),
                    'mimetypes:'.implode(',', array_keys($mimeMap)),
                    'max:'.$maxKb,
                ],
            ],
            [
                'file.required' => 'Please select a document file to upload.',
                'file.mimes' => 'Only PDF, JPG, JPEG, and PNG files are allowed.',
                'file.mimetypes' => 'Only PDF, JPG, JPEG, and PNG files are allowed.',
                'file.max' => sprintf('The document file may not exceed %d KB.', $maxKb),
            ],
        )->validate();

        $clientExt = strtolower($file->getClientOriginalExtension());
        if ($clientExt === '' || ! in_array($clientExt, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                'file' => 'The document must have a PDF, JPG, JPEG, or PNG extension.',
            ]);
        }

        $mime = $file->getMimeType();
        if (! is_string($mime) || ! array_key_exists($mime, $mimeMap)) {
            throw ValidationException::withMessages([
                'file' => 'Unsupported document MIME type.',
            ]);
        }

        return $mime;
    }

    /**
     * Validate and normalize district/province pair so contradictory values
     * are rejected and known districts infer their official province.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function normalizeLocation(mixed $rawProvince, mixed $rawDistrict): array
    {
        $provinceInput = is_string($rawProvince) ? trim($rawProvince) : '';
        $districtInput = is_string($rawDistrict) ? trim($rawDistrict) : '';

        $province = $provinceInput !== '' ? SriLankanRegions::normalizeProvince($provinceInput) : null;
        $district = $districtInput !== '' ? SriLankanRegions::normalizeDistrict($districtInput) : null;

        if ($provinceInput !== '' && $province === null) {
            throw ValidationException::withMessages(['province' => 'Please select a valid Sri Lankan province.']);
        }

        if ($districtInput !== '' && $district === null) {
            throw ValidationException::withMessages(['district' => 'Please select a valid Sri Lankan district.']);
        }

        if ($district !== null && $province !== null && ! SriLankanRegions::isConsistent($province, $district)) {
            throw ValidationException::withMessages([
                'district' => 'The selected district does not belong to the chosen province.',
            ]);
        }

        if ($district !== null && $province === null) {
            $province = SriLankanRegions::provinceForDistrict($district);
        }

        return [$province, $district];
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordEvent(VaultDocument $doc, string $eventType, ?User $actor, ?string $note, array $metadata = []): void
    {
        VaultDocumentEvent::query()->create([
            'vault_document_id' => $doc->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actor?->getKey(),
            'actor_name' => $actor?->name ?? 'System Scheduler',
            'actor_role' => $actor?->role ?? 'system',
            'note' => $note,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }

    private function csvSafe(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str === '') {
            return '';
        }

        $trimmed = ltrim($str, " \t\r\n");
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }

    private function sanitizeOriginalName(UploadedFile $file): string
    {
        $name = basename($file->getClientOriginalName());
        $name = str_replace(["\0", "\r", "\n"], '', $name);

        return Str::limit($name !== '' ? $name : 'document', 255, '');
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
