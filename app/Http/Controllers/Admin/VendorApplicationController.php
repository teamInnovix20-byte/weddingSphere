<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Services\VendorActivationService;
use App\Services\VendorApplicationDecisionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin vendor application queue, review page and review decisions.
 *
 * Only live applications submitted through vendor registration are handled.
 * Demo preview records are never listed, reviewed or modified here.
 */
class VendorApplicationController extends Controller
{
    /**
     * Applications shown per queue page.
     */
    private const PER_PAGE = 5;

    /**
     * Longest free-text search term accepted from the query string.
     */
    private const MAX_SEARCH_LENGTH = 120;

    /**
     * Canonical 25 official Sri Lankan districts for the Vendor Applications
     * queue filter. Kept local to this controller so legacy Vendor::LOCATIONS
     * remains untouched for vendor registration and public directory pages.
     *
     * @var array<string, string>
     */
    private const DISTRICTS = [
        'ampara' => 'Ampara',
        'anuradhapura' => 'Anuradhapura',
        'badulla' => 'Badulla',
        'batticaloa' => 'Batticaloa',
        'colombo' => 'Colombo',
        'galle' => 'Galle',
        'gampaha' => 'Gampaha',
        'hambantota' => 'Hambantota',
        'jaffna' => 'Jaffna',
        'kalutara' => 'Kalutara',
        'kandy' => 'Kandy',
        'kegalle' => 'Kegalle',
        'kilinochchi' => 'Kilinochchi',
        'kurunegala' => 'Kurunegala',
        'mannar' => 'Mannar',
        'matale' => 'Matale',
        'matara' => 'Matara',
        'monaragala' => 'Monaragala',
        'mullaitivu' => 'Mullaitivu',
        'nuwara-eliya' => 'Nuwara Eliya',
        'polonnaruwa' => 'Polonnaruwa',
        'puttalam' => 'Puttalam',
        'ratnapura' => 'Ratnapura',
        'trincomalee' => 'Trincomalee',
        'vavuniya' => 'Vavuniya',
    ];

    /**
     * Query-string status aliases accepted by the queue.
     *
     * @var array<string, string>
     */
    private const STATUS_ALIASES = [
        'pending' => 'pending',
        'documents_requested' => 'documents_requested',
        'documents_under_review' => 'documents_requested',
        'audit' => 'documents_requested',
        'approved' => 'approved',
        'rejected' => 'rejected',
        'all' => 'all',
    ];

    /**
     * Render the live application queue with server-side searching, filters,
     * sorting and pagination.
     */
    public function index(Request $request): View
    {
        $filters = $this->filtersFrom($request);
        $base = $this->liveApplicationsQuery();

        $applications = $this->filteredQuery(clone $base, $filters)
            ->with(['vendor', 'user'])
            ->withCount('documents')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $counts = [
            'pending' => (clone $base)->where('status', 'pending')->count(),
            'documents_requested' => (clone $base)->where('status', 'documents_requested')->count(),
            'approved' => (clone $base)
                ->where('status', 'approved')
                ->whereDoesntHave('vendor', fn (Builder $vendor): Builder => $vendor->where('activation_status', 'active'))
                ->count(),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
            'all' => (clone $base)->count(),
        ];

        $categories = Vendor::allCategoryLabels();

        return view('admin.vendor-applications', [
            'applications' => $applications,
            'queue' => $applications,
            'filters' => $filters,
            'counts' => $counts,
            'categories' => $categories,
            'locations' => self::DISTRICTS,
            'categoryCount' => (clone $base)->whereNotNull('category')->distinct()->count('category'),
            'locationCount' => (clone $base)->whereNotNull('location')->distinct()->count('location'),
        ]);
    }

    /**
     * Show one live application for review, using linked vendor details where
     * the application snapshot does not carry a value.
     */
    public function show(VendorActivationService $activation, mixed $application): View
    {
        $application = $this->findLiveApplication($application);
        $application->load([
            'vendor.user',
            'user',
            'documents' => fn ($query) => $query
                ->select([
                    'id',
                    'vendor_application_id',
                    'document_type',
                    'version',
                    'supersedes_id',
                    'disk',
                    'original_name',
                    'mime',
                    'size',
                    'uploaded_by',
                    'review_status',
                    'reviewed_by',
                    'reviewed_at',
                    'review_note',
                    'created_at',
                    'updated_at',
                ])
                ->orderByDesc('version')
                ->orderByDesc('id'),
            'events' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
        ]);

        $readiness = $application->status === 'approved'
            && $application->vendor !== null
            && $application->vendor->verification_status === 'approved'
                ? $activation->evaluateReadiness($application)
                : null;

        return view('admin.vendor-application-review', [
            'application' => $application,
            'readiness' => $readiness,
        ]);
    }

    /**
     * Approve a live application that is still awaiting a decision.
     */
    public function approve(
        Request $request,
        VendorApplicationDecisionService $decisions,
        mixed $application,
    ): RedirectResponse {
        $actor = $this->actingUser($request);
        $application = $this->findLiveApplication($application);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $decisions->approve(
            $application,
            $actor,
            isset($validated['note']) ? (string) $validated['note'] : null,
        );

        return redirect()
            ->route('admin.vendor-applications.show', $application->getKey())
            ->with('status', sprintf(
                'Application for %s approved – awaiting activation.',
                $application->business_name ?: 'this vendor',
            ));
    }

    /**
     * Reject a live application that is still awaiting a decision.
     */
    public function reject(
        Request $request,
        VendorApplicationDecisionService $decisions,
        mixed $application,
    ): RedirectResponse {
        $actor = $this->actingUser($request);
        $application = $this->findLiveApplication($application);

        $noteField = 'note';

        if (! $request->filled('note') && $request->filled('reason')) {
            $noteField = 'reason';
        }

        $validated = $request->validate([
            $noteField => ['required', 'string', 'max:2000'],
        ], [
            'note.required' => 'A rejection reason is required.',
            'reason.required' => 'A rejection reason is required.',
        ]);

        $decisions->reject($application, $actor, (string) $validated[$noteField]);

        return redirect()
            ->route('admin.vendor-applications.show', $application->getKey())
            ->with('status', sprintf(
                'Application for %s rejected.',
                $application->business_name ?: 'this vendor',
            ));
    }

    /**
     * Request additional or replacement documents from a live application.
     */
    public function requestDocuments(
        Request $request,
        VendorApplicationDecisionService $decisions,
        mixed $application,
    ): RedirectResponse {
        $actor = $this->actingUser($request);
        $application = $this->findLiveApplication($application);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ], [
            'note.required' => 'An explanation is required when requesting additional documents.',
            'note.max' => 'The document request note may not be longer than 2000 characters.',
        ]);

        $updated = $decisions->requestDocuments(
            $application,
            $actor,
            (string) $validated['note'],
        );

        return redirect()
            ->route('admin.vendor-applications.show', $updated->getKey())
            ->with('status', sprintf(
                'Additional documents requested from %s.',
                $updated->business_name ?: 'this vendor',
            ));
    }

    /**
     * Resolve the acting user when a session is present, or null for local
     * development actions taken without authentication.
     */
    private function actingUser(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Base query for queue applications (both genuine and demo applications).
     */
    private function liveApplicationsQuery(): Builder
    {
        return VendorApplication::query()
            ->whereIn('record_origin', array_keys(VendorApplication::ORIGINS));
    }

    /**
     * Load a queue application (genuine or demo) by numeric primary key,
     * returning 404 for unknown, non-numeric or invalid-origin records.
     */
    private function findLiveApplication(mixed $application): VendorApplication
    {
        $id = filter_var($application, FILTER_VALIDATE_INT);

        abort_if($id === false || $id < 1, 404);

        return VendorApplication::query()
            ->whereKey($id)
            ->whereIn('record_origin', array_keys(VendorApplication::ORIGINS))
            ->firstOrFail();
    }

    /**
     * Apply queue filters to the live application base query.
     *
     * @param  array{q: string, status: string, category: string|null, location: string|null, sort: string}  $filters
     */
    private function filteredQuery(Builder $query, array $filters): Builder
    {
        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);

            if ($filters['status'] === 'approved') {
                $query->whereDoesntHave('vendor', fn (Builder $vendor): Builder => $vendor->where('activation_status', 'active'));
            }
        }

        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';
            $columns = [
                'business_name',
                'owner_name',
                'headline',
                'category',
                'category_label',
                'location',
                'location_label',
                'contact_email',
            ];

            $query->where(function (Builder $sub) use ($columns, $like): void {
                foreach ($columns as $column) {
                    $sub->orWhereLike($column, $like, caseSensitive: false);
                }
            });
        }

        if ($filters['category'] !== null) {
            $canonical = $filters['category'];
            $variants = Vendor::categorySlugVariants($canonical);
            $labels = array_values(array_unique(array_filter([
                Vendor::DIRECTORY_CATEGORIES[$canonical]['label'] ?? null,
                Vendor::allCategoryLabels()[$canonical] ?? null,
            ])));

            $query->where(function (Builder $sub) use ($variants, $labels): void {
                $sub->whereIn('category', $variants);

                if ($labels !== []) {
                    $sub->orWhereIn('category_label', $labels);
                }
            });
        }

        if ($filters['location'] !== null) {
            $location = $filters['location'];
            $label = self::DISTRICTS[$location] ?? null;

            $query->where(function (Builder $sub) use ($location, $label): void {
                $sub->where('location', $location);

                if ($label !== null) {
                    $sub->orWhere('location_label', $label);
                }
            });
        }

        return match ($filters['sort']) {
            'oldest' => $query->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    /**
     * Normalise queue query parameters instead of rejecting ordinary browsing.
     *
     * @return array{q: string, status: string, category: string|null, location: string|null, sort: string}
     */
    private function filtersFrom(Request $request): array
    {
        $q = $request->query('q', $request->query('search'));
        $q = is_string($q) ? trim($q) : '';

        if (mb_strlen($q) > self::MAX_SEARCH_LENGTH) {
            $q = mb_substr($q, 0, self::MAX_SEARCH_LENGTH);
        }

        $rawStatus = $request->query('status');

        if ($rawStatus === null) {
            $status = 'pending';
        } elseif (! is_string($rawStatus)) {
            $status = 'all';
        } else {
            $cleanStatus = strtolower(trim($rawStatus));
            $status = $cleanStatus === ''
                ? 'all'
                : (self::STATUS_ALIASES[$cleanStatus] ?? 'all');
        }

        $category = $request->query('category', $request->query('cat'));
        $category = is_string($category)
            ? Vendor::normalizeCategory($category)
            : null;

        $rawLocation = $request->query('location', $request->query('district'));
        $location = null;

        if (is_string($rawLocation)) {
            $needle = strtolower(trim($rawLocation));

            if ($needle !== '' && $needle !== 'all') {
                foreach (self::DISTRICTS as $key => $label) {
                    if ($needle === strtolower($key) || $needle === strtolower($label)) {
                        $location = $key;
                        break;
                    }
                }
            }
        }

        $sort = $request->query('sort');
        $sort = is_string($sort) ? strtolower(trim($sort)) : 'default';
        $sort = match ($sort) {
            'oldest' => 'oldest',
            'newest', 'latest' => 'newest',
            default => 'default',
        };

        return [
            'q' => $q,
            'status' => $status,
            'category' => $category,
            'location' => $location,
            'sort' => $sort,
        ];
    }
}
