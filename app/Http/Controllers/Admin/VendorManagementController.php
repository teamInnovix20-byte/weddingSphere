<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorInquiry;
use App\Models\VendorPackage;
use App\Models\VendorReview;
use App\Services\UserAccountStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Vendor Management directory, read-only vendor profiles and owner
 * account status actions.
 *
 * The directory is account-scoped: one row represents one vendor-role user
 * account ("one account = one vendor = one business"). Legacy demo accounts
 * that own several vendor listings are listed and counted once. Status actions
 * change only the owner account's sign-in status and never approve, activate
 * or modify vendor applications or business records.
 */
class VendorManagementController extends UserManagementController
{
    /**
     * @var list<string>
     */
    private const SUBTYPES = ['portfolio', 'service', 'rental'];

    /**
     * @var list<string>
     */
    private const VERIFICATION_FILTERS = ['all', 'approved', 'pending', 'none'];

    /**
     * @var list<string>
     */
    private const PROFILE_TABS = ['overview', 'account', 'business', 'activity', 'history'];

    /**
     * Vendor directory CSV export column order.
     *
     * @var list<string>
     */
    private const VENDOR_CSV_HEADERS = [
        'Vendor ID',
        'Vendor Name',
        'Email',
        'Business Name',
        'Category',
        'Subcategory',
        'Verification Status',
        'Account Status',
        'Registration Date',
    ];

    /**
     * Browse vendor accounts with live counts, search, filters and pagination.
     */
    public function index(Request $request): View
    {
        $filters = $this->vendorFiltersFrom($request);

        $vendors = $this->vendorQuery($filters)
            ->select([
                'id',
                'name',
                'email',
                'phone',
                'role',
                'account_status',
                'email_verified_at',
                'created_at',
            ])
            ->with(['vendors' => $this->vendorListingsEagerLoad()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $base = User::query()->where('role', 'vendor');

        $counts = [
            'all' => (clone $base)->count(),
            'active' => (clone $base)->where('account_status', User::ACCOUNT_STATUS_ACTIVE)->count(),
            'suspended' => (clone $base)->where('account_status', User::ACCOUNT_STATUS_SUSPENDED)->count(),
            'deactivated' => (clone $base)->where('account_status', User::ACCOUNT_STATUS_DEACTIVATED)->count(),
            'verified' => (clone $base)
                ->whereHas('vendor', fn (Builder $query) => $query->where('verification_status', 'approved'))
                ->count(),
            'pending_verification' => (clone $base)
                ->whereHas('vendor')
                ->whereDoesntHave('vendor', fn (Builder $query) => $query->where('verification_status', 'approved'))
                ->count(),
        ];

        return view('admin.vendors.index', [
            'vendors' => $vendors,
            'filters' => $filters,
            'counts' => $counts,
            'categories' => Vendor::allCategoryLabels(),
            'classifications' => collect(Vendor::CLASSIFICATIONS)->map(fn (array $group): string => $group['label'])->all(),
        ]);
    }

    /**
     * Stream all vendor accounts matching the active directory filters as a
     * safe CSV download. Pagination is ignored so every matching account is
     * exported once, ordered like the directory.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->vendorFiltersFrom($request);
        $filename = 'weddingsphere-vendors-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM so Excel opens the file with the correct encoding.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, self::VENDOR_CSV_HEADERS, ',', '"', '');

            $this->vendorQuery($filters)
                ->select([
                    'id',
                    'name',
                    'email',
                    'role',
                    'account_status',
                    'created_at',
                ])
                ->with(['vendors' => $this->vendorListingsEagerLoad()])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->chunk(200, function (Collection $accounts) use ($handle): void {
                    foreach ($accounts as $account) {
                        fputcsv($handle, $this->vendorCsvRow($account), ',', '"', '');
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Show a read-only vendor profile with five data tabs: overview, account
     * information, business information, business activity and account history.
     */
    public function show(mixed $user): View
    {
        $request = request();
        $account = $this->findVendorAccount($user);

        $vendorListings = Vendor::query()
            ->where('user_id', $account->getKey())
            ->orderBy('created_at')
            ->orderBy('id')
            ->get([
                'id',
                'user_id',
                'business_name',
                'slug',
                'vendor_type',
                'category',
                'location',
                'island_wide',
                'description',
                'starting_price',
                'price_note',
                'highlights',
                'specialties',
                'business_registration_no',
                'contact_phone',
                'contact_email',
                'website_url',
                'verification_status',
                'activation_status',
                'activated_at',
                'activated_by',
                'is_featured',
                'terms_accepted_at',
                'rating',
                'reviews_count',
                'created_at',
                'updated_at',
            ]);

        $listingIds = $vendorListings->pluck('id')->all();

        $applications = VendorApplication::query()
            ->where(function (Builder $query) use ($account, $listingIds): void {
                $query->where('user_id', $account->getKey());

                if ($listingIds !== []) {
                    $query->orWhereIn('vendor_id', $listingIds);
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get([
                'id',
                'vendor_id',
                'user_id',
                'record_origin',
                'status',
                'business_name',
                'created_at',
            ]);

        $applicationsByVendor = $applications
            ->filter(fn (VendorApplication $application): bool => $application->vendor_id !== null)
            ->keyBy('vendor_id');

        $primaryVendor = $vendorListings->first();
        $primaryApplication = ($primaryVendor ? $applicationsByVendor->get($primaryVendor->getKey()) : null)
            ?? $applications->first();

        $rawTab = $request->query('tab');
        $tab = is_string($rawTab) ? strtolower(trim($rawTab)) : 'overview';

        if (! in_array($tab, self::PROFILE_TABS, true)) {
            $tab = 'overview';
        }

        $inquiryStatusCounts = $listingIds === []
            ? collect()
            : VendorInquiry::query()
                ->whereIn('vendor_id', $listingIds)
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status');

        $reviewsQuery = fn () => VendorReview::query()->whereIn('vendor_id', $listingIds);
        $reviewsTotal = $listingIds === [] ? 0 : $reviewsQuery()->count();
        $reviewsVerified = $listingIds === [] ? 0 : $reviewsQuery()->where('is_verified', true)->count();
        $reviewsAverage = $listingIds === [] ? null : $reviewsQuery()->avg('rating');

        $packagesQuery = fn () => VendorPackage::query()->whereIn('vendor_id', $listingIds);
        $packagesTotal = $listingIds === [] ? 0 : $packagesQuery()->count();
        $packagesActive = $listingIds === [] ? 0 : $packagesQuery()->where('is_active', true)->count();

        $listingsPublic = $vendorListings->filter(function (Vendor $vendor) use ($applicationsByVendor): bool {
            if ($vendor->verification_status !== 'approved') {
                return false;
            }

            if ($vendor->activation_status === 'active') {
                return true;
            }

            return ! $applicationsByVendor->has($vendor->getKey());
        })->count();

        $isPrimaryPublic = $primaryVendor !== null
            && $primaryVendor->verification_status === 'approved'
            && ($primaryVendor->activation_status === 'active'
                || ! $applicationsByVendor->has($primaryVendor->getKey()));

        $activity = [
            'listings_total' => $vendorListings->count(),
            'listings_public' => $listingsPublic,
            'inquiries_total' => (int) $inquiryStatusCounts->sum(),
            'inquiries_new' => (int) ($inquiryStatusCounts['new'] ?? 0),
            'inquiries_confirmed' => (int) ($inquiryStatusCounts['confirmed'] ?? 0),
            'inquiries_declined' => (int) ($inquiryStatusCounts['declined'] ?? 0),
            'reviews_total' => $reviewsTotal,
            'reviews_verified' => $reviewsVerified,
            'reviews_average' => $reviewsTotal > 0 && $reviewsAverage !== null ? round((float) $reviewsAverage, 2) : null,
            'packages_total' => $packagesTotal,
            'packages_active' => $packagesActive,
            'saved_count' => $listingIds === []
                ? 0
                : DB::table('saved_vendors')->whereIn('vendor_id', $listingIds)->count(),
        ];

        $applicationIds = $applications
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->all();

        $activityLogs = AuditLog::query()
            ->where(function (Builder $query) use ($account, $applicationIds): void {
                $query->where(function (Builder $subject) use ($account): void {
                    $subject->where('subject_type', 'user')
                        ->where('subject_id', (string) $account->getKey());
                })->orWhere('actor_id', $account->getKey());

                if ($applicationIds !== []) {
                    $query->orWhere(function (Builder $subject) use ($applicationIds): void {
                        $subject->where('subject_type', 'vendor_application')
                            ->whereIn('subject_id', $applicationIds);
                    });
                }
            })
            ->newestFirst()
            ->limit(25)
            ->get();

        return view('admin.vendors.show', [
            'account' => $account,
            'tab' => $tab,
            'vendorListings' => $vendorListings,
            'primaryVendor' => $primaryVendor,
            'applications' => $applications,
            'primaryApplication' => $primaryApplication,
            'isPrimaryPublic' => $isPrimaryPublic,
            'activity' => $activity,
            'statusHistory' => $this->statusHistoryFor($account),
            'activityLogs' => $activityLogs,
        ]);
    }

    /**
     * Change the vendor owner account's status through the shared transition
     * service. Business listings and vendor applications are never modified.
     */
    public function updateStatus(
        Request $request,
        UserAccountStatusService $statusService,
        mixed $user,
    ): RedirectResponse {
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        $account = $this->findVendorAccount($user);

        return $this->transitionAccountStatus(
            $request,
            $statusService,
            $account,
            $actor,
            'admin.vendors.show',
        );
    }

    /**
     * Resolve a numeric user id and ensure it belongs to a vendor account.
     */
    private function findVendorAccount(mixed $user): User
    {
        $account = $this->findUser($user);

        abort_unless($account->role === 'vendor', 404);

        return $account;
    }

    /**
     * Vendor-specific filters layered on the shared account filters.
     *
     * @return array{q: string, status: string, category: string|null, subcategory: string, verification: string, from: string|null, to: string|null}
     */
    private function vendorFiltersFrom(Request $request): array
    {
        $shared = $this->filtersFrom($request);

        $rawCategory = $request->query('category');
        $categoryValue = is_string($rawCategory) ? strtolower(trim($rawCategory)) : '';
        $category = $categoryValue !== '' && $categoryValue !== 'all'
            ? Vendor::normalizeCategory($categoryValue)
            : null;

        $rawSubcategory = $request->query('subcategory', $request->query('vendor_type'));
        $subcategory = is_string($rawSubcategory) ? strtolower(trim($rawSubcategory)) : 'all';
        $subcategory = in_array($subcategory, self::SUBTYPES, true) ? $subcategory : 'all';

        $rawVerification = $request->query('verification');
        $verification = is_string($rawVerification) ? strtolower(trim($rawVerification)) : 'all';
        $verification = in_array($verification, self::VERIFICATION_FILTERS, true) ? $verification : 'all';

        return [
            'q' => $shared['q'],
            'status' => $shared['status'],
            'category' => $category,
            'subcategory' => $subcategory,
            'verification' => $verification,
            'from' => $shared['from'],
            'to' => $shared['to'],
        ];
    }

    /**
     * Apply vendor-account scoping, shared account filters and the vendor
     * directory filters (business listing attributes) to a user query.
     *
     * @param  array{q: string, status: string, category: string|null, subcategory: string, verification: string, from: string|null, to: string|null}  $filters
     */
    private function vendorQuery(array $filters): Builder
    {
        $query = User::query()->where('role', 'vendor');

        $this->filteredQuery($query, [
            'q' => '',
            'type' => 'all',
            'status' => $filters['status'],
            'from' => $filters['from'],
            'to' => $filters['to'],
        ]);

        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';
            $idMatch = preg_match('/^(?:vendor\s*)?#?(\d+)$/iu', $filters['q'], $matches) === 1;

            $query->where(function (Builder $sub) use ($like, $idMatch, $matches): void {
                $sub->where(function (Builder $account) use ($like): void {
                    $account->orWhereLike('name', $like, caseSensitive: false)
                        ->orWhereLike('email', $like, caseSensitive: false)
                        ->orWhereLike('phone', $like, caseSensitive: false);
                });

                if ($idMatch) {
                    $sub->orWhere('id', (int) $matches[1]);
                }

                $sub->orWhereHas('vendor', function (Builder $vendorQuery) use ($like): void {
                    $vendorQuery->where(function (Builder $business) use ($like): void {
                        $business->orWhereLike('business_name', $like, caseSensitive: false)
                            ->orWhereLike('slug', $like, caseSensitive: false);
                    });
                });
            });
        }

        if ($filters['category'] !== null) {
            $query->whereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery->inCategory($filters['category']));
        }

        if ($filters['subcategory'] !== 'all') {
            $query->whereHas(
                'vendor',
                fn (Builder $vendorQuery) => $vendorQuery->where('vendor_type', $filters['subcategory']),
            );
        }

        if ($filters['verification'] === 'approved') {
            $query->whereHas(
                'vendor',
                fn (Builder $vendorQuery) => $vendorQuery->where('verification_status', 'approved'),
            );
        } elseif ($filters['verification'] === 'pending') {
            $query->whereHas('vendor')
                ->whereDoesntHave(
                    'vendor',
                    fn (Builder $vendorQuery) => $vendorQuery->where('verification_status', 'approved'),
                );
        } elseif ($filters['verification'] === 'none') {
            $query->whereDoesntHave('vendor');
        }

        return $query;
    }

    /**
     * Eager-load constraint for all business listings owned by a vendor account.
     */
    private function vendorListingsEagerLoad(): \Closure
    {
        return function ($query): void {
            $query->select([
                'id',
                'user_id',
                'business_name',
                'slug',
                'vendor_type',
                'category',
                'location',
                'island_wide',
                'verification_status',
                'activation_status',
                'created_at',
            ])->orderBy('created_at')->orderBy('id');
        };
    }

    /**
     * Build one safe, formula-neutralised CSV row for a vendor account.
     *
     * @return list<string>
     */
    private function vendorCsvRow(User $account): array
    {
        $listings = $account->vendors;
        $primary = $listings->first();

        $values = [
            'Vendor #'.$account->getKey(),
            $account->name,
            $account->email,
            $primary?->business_name ?? '',
            $primary?->category_label ?? '',
            $primary ? $this->subcategoryLabel($primary->vendor_type) : '',
            $this->verificationLabel($listings),
            $account->accountStatusLabel(),
            $account->created_at?->toIso8601String() ?? '',
        ];

        return array_map(fn (mixed $value): string => $this->csvCell($value), $values);
    }

    /**
     * Human-readable subcategory label for a vendor classification.
     */
    private function subcategoryLabel(?string $vendorType): string
    {
        if (! filled($vendorType)) {
            return '';
        }

        return Vendor::CLASSIFICATIONS[$vendorType]['label']
            ?? ucfirst(str_replace(['-', '_'], ' ', (string) $vendorType));
    }

    /**
     * Account-level verification state derived from all linked listings.
     */
    private function verificationLabel(Collection $listings): string
    {
        if ($listings->isEmpty()) {
            return 'No Business Profile';
        }

        if ($listings->contains(fn (Vendor $vendor): bool => $vendor->verification_status === 'approved')) {
            return 'Verified';
        }

        return 'Pending Verification';
    }
}
