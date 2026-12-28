<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VaultDocument;
use App\Models\Vendor;
use App\Services\DocumentVaultService;
use App\Support\SriLankanRegions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Document Vault controller.
 *
 * Protected by the shared `['auth', EnsureUserIsAdmin::class]` middleware group
 * in `routes/admin.php`. Aggregates existing `vendor_application_documents`
 * without duplicating files alongside standalone Admin-managed uploads.
 */
class DocumentVaultController extends Controller
{
    private const MAX_SEARCH_LENGTH = 120;

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    /**
     * @var list<string>
     */
    private const ALLOWED_STATUSES = [
        'all',
        'pending_verification',
        'verified',
        'changes_requested',
        'expiring_soon',
        'expired',
        'flagged',
        'superseded',
        'archived',
    ];

    /**
     * @var array<string, string>
     */
    private const SORT_OPTIONS = [
        'newest' => 'Newest uploaded',
        'oldest' => 'Oldest uploaded',
        'title_asc' => 'Title (A–Z)',
        'expiry_asc' => 'Soonest expiry',
        'status' => 'Status',
    ];

    public function index(Request $request, DocumentVaultService $vault): View
    {
        $filters = $this->filtersFrom($request);
        $stats = $vault->dashboardStats();

        $documents = $vault->paginate(
            $filters,
            $filters['per_page'],
            $filters['page'],
            $request->url(),
            $this->queryParamsForPagination($filters),
        );

        $gateways = config('document_vault.government_gateways', []);
        $configuredGateways = collect($gateways)->where('configured', true)->count();

        $vendors = Vendor::query()
            ->select(['id', 'business_name', 'location'])
            ->orderBy('business_name')
            ->get();

        return view('admin.document-vault.index', [
            'documents' => $documents,
            'filters' => $filters,
            'stats' => $stats,
            'categories' => config('document_vault.categories', []),
            'classifications' => config('document_vault.classifications', []),
            'authorities' => config('document_vault.authorities', []),
            'sources' => config('document_vault.sources', []),
            'provinces' => SriLankanRegions::PROVINCES,
            'districts' => SriLankanRegions::DISTRICTS,
            'sortOptions' => self::SORT_OPTIONS,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'statusOptions' => [
                'all' => 'All Statuses',
                'pending_verification' => 'Pending Verification',
                'verified' => 'Verified',
                'changes_requested' => 'Changes Requested',
                'expiring_soon' => 'Expiring Soon (≤ 30d)',
                'expired' => 'Expired',
                'flagged' => 'Flagged / Non-Compliant',
                'superseded' => 'Superseded Versions',
                'archived' => 'Archived (Admin Uploads)',
            ],
            'gateways' => $gateways,
            'configuredGatewaysCount' => $configuredGateways,
            'totalGatewaysCount' => count($gateways),
            'vendors' => $vendors,
            'maxUploadMb' => (int) ceil(((int) config('document_vault.max_upload_kb', 10240)) / 1024),
            'zipMaxFiles' => (int) config('document_vault.zip_max_files', 50),
            'exportQuery' => $this->exportQueryParams($filters),
            'hasActiveFilters' => $this->hasActiveFilters($filters),
        ]);
    }

    public function show(string $key, DocumentVaultService $vault): View
    {
        $detail = $vault->findDetail($key);
        abort_if($detail === null, 404);

        $vendors = Vendor::query()
            ->select(['id', 'business_name', 'location'])
            ->orderBy('business_name')
            ->get();

        return view('admin.document-vault.show', [
            'document' => $detail,
            'categories' => config('document_vault.categories', []),
            'classifications' => config('document_vault.classifications', []),
            'authorities' => config('document_vault.authorities', []),
            'provinces' => SriLankanRegions::PROVINCES,
            'districts' => SriLankanRegions::DISTRICTS,
            'districtToProvince' => SriLankanRegions::DISTRICT_TO_PROVINCE,
            'complianceOptions' => VaultDocument::COMPLIANCE_STATUS_OPTIONS,
            'vendors' => $vendors,
            'maxUploadMb' => (int) ceil(((int) config('document_vault.max_upload_kb', 10240)) / 1024),
        ]);
    }

    public function store(Request $request, DocumentVaultService $vault): RedirectResponse
    {
        $actor = $this->actingAdmin($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', 'string', Rule::in(array_keys(config('document_vault.categories', [])))],
            'regulatory_authority' => ['nullable', 'string', 'max:120'],
            'vendor_id' => ['nullable', 'integer', Rule::exists('vendors', 'id')],
            'province' => ['nullable', 'string', Rule::in(array_keys(SriLankanRegions::PROVINCES))],
            'district' => ['nullable', 'string', Rule::in(array_keys(SriLankanRegions::DISTRICTS))],
            'classification' => ['required', 'string', Rule::in(array_keys(config('document_vault.classifications', [])))],
            'expiry_date' => ['nullable', 'date'],
            'compliance_note' => ['nullable', 'string', 'max:2000'],
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', config('document_vault.allowed_extensions', ['pdf', 'jpg', 'jpeg', 'png'])),
                'mimetypes:'.implode(',', array_keys(config('document_vault.mime_extensions', []))),
                'max:'.((int) config('document_vault.max_upload_kb', 10240)),
            ],
        ], [
            'title.required' => 'Please enter a document title.',
            'category.required' => 'Please choose a document category.',
            'file.required' => 'Please choose a PDF, JPG, JPEG, or PNG file to upload.',
        ]);

        $doc = $vault->uploadStandalone($validated, $request->file('file'), $actor);

        return redirect()
            ->route('admin.document-vault.show', $doc->typedKey())
            ->with('status', sprintf('Document "%s" uploaded securely to the private vault.', $doc->title));
    }

    public function updateMetadata(Request $request, string $key, DocumentVaultService $vault): RedirectResponse
    {
        $actor = $this->actingAdmin($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', 'string', Rule::in(array_keys(config('document_vault.categories', [])))],
            'regulatory_authority' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', Rule::in(array_keys(SriLankanRegions::PROVINCES))],
            'district' => ['nullable', 'string', Rule::in(array_keys(SriLankanRegions::DISTRICTS))],
            'classification' => ['required', 'string', Rule::in(array_keys(config('document_vault.classifications', [])))],
            'expiry_date' => ['nullable', 'date'],
            'compliance_status' => ['required', 'string', Rule::in(array_keys(VaultDocument::COMPLIANCE_STATUS_OPTIONS))],
            'compliance_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $vault->updateMetadata($key, $validated, $actor);

        return redirect()
            ->route('admin.document-vault.show', $key)
            ->with('status', 'Vault compliance metadata updated.');
    }

    public function uploadVersion(Request $request, string $key, DocumentVaultService $vault): RedirectResponse
    {
        $actor = $this->actingAdmin($request);
        $parsed = $vault->parseDocKey($key);
        abort_if($parsed === null || ! $parsed['adapter']->isVaultManaged(), 404);

        $existing = VaultDocument::query()
            ->where('source_type', VaultDocument::SOURCE_VAULT_MANAGED)
            ->findOrFail($parsed['source_id']);

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', config('document_vault.allowed_extensions', ['pdf', 'jpg', 'jpeg', 'png'])),
                'mimetypes:'.implode(',', array_keys(config('document_vault.mime_extensions', []))),
                'max:'.((int) config('document_vault.max_upload_kb', 10240)),
            ],
            'expiry_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $newDoc = $vault->uploadNewVersion($existing, $request->file('file'), $actor, $validated);

        return redirect()
            ->route('admin.document-vault.show', $newDoc->typedKey())
            ->with('status', sprintf('Uploaded version %d. Previous version and file were retained.', $newDoc->version));
    }

    public function archive(Request $request, string $key, DocumentVaultService $vault): RedirectResponse
    {
        $actor = $this->actingAdmin($request);
        $parsed = $vault->parseDocKey($key);
        abort_if($parsed === null || ! $parsed['adapter']->isVaultManaged(), 404);

        $doc = VaultDocument::query()
            ->where('source_type', VaultDocument::SOURCE_VAULT_MANAGED)
            ->findOrFail($parsed['source_id']);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $vault->archiveStandalone($doc, $actor, $validated['note'] ?? null);

        return redirect()
            ->route('admin.document-vault.show', $key)
            ->with('status', 'Document archived. The private file and event history remain preserved.');
    }

    public function preview(string $key, DocumentVaultService $vault): StreamedResponse
    {
        $file = $vault->resolveVerifiedFile($key);
        abort_if($file === null, 404);

        $allowed = array_keys(config('document_vault.mime_extensions', []));
        abort_unless(in_array($file['mime'], $allowed, true), 415);

        $disk = Storage::disk($file['disk']);
        $safeName = $vault->sanitizeDownloadFilename($file['original_name'], $file['mime'], $key);

        return $disk->response($file['path'], $safeName, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => 'inline; filename="'.str_replace('"', '', $safeName).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Content-Security-Policy' => "sandbox; default-src 'none'; img-src 'self'; object-src 'self';",
        ]);
    }

    public function download(string $key, DocumentVaultService $vault): StreamedResponse
    {
        $file = $vault->resolveVerifiedFile($key);
        abort_if($file === null, 404);

        $disk = Storage::disk($file['disk']);
        $safeName = $vault->sanitizeDownloadFilename($file['original_name'], $file['mime'], $key);

        return $disk->download($file['path'], $safeName, [
            'Content-Type' => $file['mime'],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportCsv(Request $request, DocumentVaultService $vault): StreamedResponse
    {
        $actor = $this->actingAdmin($request);
        $filters = $this->filtersFrom($request);

        return $vault->streamCsvExport($filters, $actor);
    }

    public function exportZip(Request $request, DocumentVaultService $vault): BinaryFileResponse
    {
        $actor = $this->actingAdmin($request);

        $validated = $request->validate([
            'doc_keys' => ['required', 'array', 'min:1', 'max:'.((int) config('document_vault.zip_max_files', 50))],
            'doc_keys.*' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]*-[1-9][0-9]*$/'],
        ], [
            'doc_keys.required' => 'Select at least one document before exporting a ZIP archive.',
            'doc_keys.min' => 'Select at least one document before exporting a ZIP archive.',
            'doc_keys.max' => sprintf('You can export at most %d documents per ZIP archive.', (int) config('document_vault.zip_max_files', 50)),
        ]);

        return $vault->buildZipExport($validated['doc_keys'], $actor);
    }

    public function runReminders(Request $request, DocumentVaultService $vault): RedirectResponse
    {
        $actor = $this->actingAdmin($request);
        $result = $vault->dispatchExpiryReminders($actor);

        if ($result['reminders_sent'] === 0) {
            return redirect()
                ->route('admin.document-vault')
                ->with('status', sprintf(
                    'Expiry check completed (%d document(s) with expiry dates checked). No new reminders were due.',
                    $result['documents_checked'],
                ));
        }

        return redirect()
            ->route('admin.document-vault')
            ->with('status', sprintf(
                'Expiry check dispatched %d reminder batch(es) (%d in-app notification(s)).',
                $result['reminders_sent'],
                $result['notifications_created'],
            ));
    }

    /**
     * @return array<string, mixed>
     */
    private function filtersFrom(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) > self::MAX_SEARCH_LENGTH) {
            $q = mb_substr($q, 0, self::MAX_SEARCH_LENGTH);
        }

        $categoryKeys = array_keys(config('document_vault.categories', []));
        $category = (string) $request->query('category', 'all');
        if ($category !== 'all' && ! in_array($category, $categoryKeys, true)) {
            $category = 'all';
        }

        $status = (string) $request->query('status', 'all');
        if (! in_array($status, self::ALLOWED_STATUSES, true)) {
            $status = 'all';
        }

        $province = (string) $request->query('province', 'all');
        if ($province !== 'all' && ! array_key_exists($province, SriLankanRegions::PROVINCES)) {
            $province = 'all';
        }

        $sourceKeys = array_keys(config('document_vault.sources', []));
        $source = (string) $request->query('source', 'all');
        if ($source !== 'all' && ! in_array($source, $sourceKeys, true)) {
            $source = 'all';
        }

        $sort = (string) $request->query('sort', 'newest');
        if (! array_key_exists($sort, self::SORT_OPTIONS)) {
            $sort = 'newest';
        }

        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 15;
        }

        return [
            'q' => $q,
            'category' => $category,
            'status' => $status,
            'province' => $province,
            'source' => $source,
            'sort' => $sort,
            'per_page' => $perPage,
            'show_superseded' => $request->boolean('show_superseded'),
            'page' => max(1, (int) $request->query('page', 1)),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function exportQueryParams(array $filters): array
    {
        return array_filter([
            'q' => $filters['q'] !== '' ? $filters['q'] : null,
            'category' => $filters['category'] !== 'all' ? $filters['category'] : null,
            'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
            'province' => $filters['province'] !== 'all' ? $filters['province'] : null,
            'source' => $filters['source'] !== 'all' ? $filters['source'] : null,
            'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
            'show_superseded' => $filters['show_superseded'] ? '1' : null,
        ], static fn ($value): bool => $value !== null && $value !== '');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function queryParamsForPagination(array $filters): array
    {
        $params = $this->exportQueryParams($filters);
        if ($filters['per_page'] !== 15) {
            $params['per_page'] = $filters['per_page'];
        }

        return $params;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function hasActiveFilters(array $filters): bool
    {
        return $filters['q'] !== ''
            || $filters['category'] !== 'all'
            || $filters['status'] !== 'all'
            || $filters['province'] !== 'all'
            || $filters['source'] !== 'all'
            || $filters['show_superseded'];
    }

    private function actingAdmin(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
