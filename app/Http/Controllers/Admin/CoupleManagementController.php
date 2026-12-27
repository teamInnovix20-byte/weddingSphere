<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Wedding;
use App\Services\UserAccountStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Couple Management directory, read-only couple profiles and account
 * status actions. Reuses the shared User Management filtering, CSV safety and
 * account-status transition helpers while scoping every query to couples.
 */
class CoupleManagementController extends UserManagementController
{
    /**
     * @var list<string>
     */
    private const WEDDING_FILTERS = ['all', 'with', 'without'];

    /**
     * Browse couple accounts with live counts, search, filters and pagination.
     */
    public function index(Request $request): View
    {
        $filters = $this->coupleFiltersFrom($request);

        $couples = $this->coupleQuery($filters)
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
            ->with(['weddings' => function ($query): void {
                $query->orderByRaw('wedding_date IS NULL')
                    ->orderByDesc('wedding_date')
                    ->orderByDesc('id')
                    ->select(['id', 'user_id', 'title', 'wedding_date']);
            }])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $base = User::query()->where('role', 'couple');

        $counts = [
            'all' => (clone $base)->count(),
            'active' => (clone $base)->where('account_status', User::ACCOUNT_STATUS_ACTIVE)->count(),
            'suspended' => (clone $base)->where('account_status', User::ACCOUNT_STATUS_SUSPENDED)->count(),
            'deactivated' => (clone $base)->where('account_status', User::ACCOUNT_STATUS_DEACTIVATED)->count(),
            'with_wedding' => (clone $base)->whereHas('weddings')->count(),
            'without_wedding' => (clone $base)->whereDoesntHave('weddings')->count(),
        ];

        return view('admin.couples.index', [
            'couples' => $couples,
            'filters' => $filters,
            'counts' => $counts,
        ]);
    }

    /**
     * Stream all couple accounts matching the active directory filters as a
     * safe CSV download. Pagination is ignored so the export always contains
     * every matching couple, ordered like the directory.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->coupleFiltersFrom($request);
        $filename = 'weddingsphere-couples-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM so Excel opens the file with the correct encoding.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, self::CSV_HEADERS, ',', '"', '');

            $this->coupleQuery($filters)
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
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->cursor()
                ->each(function (User $user) use ($handle): void {
                    fputcsv($handle, $this->csvRow($user), ',', '"', '');
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Show a read-only couple profile with linked weddings, read-only activity
     * summaries, account status history and relevant audit activity.
     */
    public function show(mixed $user): View
    {
        $account = $this->findCouple($user);

        $weddings = Wedding::query()
            ->where('user_id', $account->getKey())
            ->withCount([
                'guests',
                'guestParties',
                'guestTables',
                'guests as attending_guests_count' => fn (Builder $query) => $query->where('rsvp_status', 'attending'),
                'guests as declined_guests_count' => fn (Builder $query) => $query->where('rsvp_status', 'declined'),
                'guests as pending_guests_count' => fn (Builder $query) => $query->where('rsvp_status', 'pending'),
            ])
            ->with(['invitationDesigns' => fn ($query) => $query->select(['id', 'wedding_id', 'status', 'published_at'])])
            ->orderByRaw('wedding_date IS NULL')
            ->orderByDesc('wedding_date')
            ->orderByDesc('id')
            ->get([
                'id',
                'user_id',
                'title',
                'bride_name',
                'groom_name',
                'wedding_date',
                'nekath_time',
                'ceremony_type',
                'venue_name',
                'location',
                'guest_count_target',
                'status',
                'created_at',
            ]);

        $inquiryTotals = $account->vendorInquiries()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('admin.couples.show', [
            'account' => $account,
            'weddings' => $weddings,
            'statusHistory' => $this->statusHistoryFor($account),
            'activityLogs' => $this->auditActivityFor($account),
            'savedVendorsCount' => $account->savedVendors()->count(),
            'inquiryCounts' => [
                'total' => (int) $inquiryTotals->sum(),
                'new' => (int) ($inquiryTotals['new'] ?? 0),
                'confirmed' => (int) ($inquiryTotals['confirmed'] ?? 0),
                'declined' => (int) ($inquiryTotals['declined'] ?? 0),
            ],
        ]);
    }

    /**
     * Change a couple account's status through the shared transition service.
     */
    public function updateStatus(
        Request $request,
        UserAccountStatusService $statusService,
        mixed $user,
    ): RedirectResponse {
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        $account = $this->findCouple($user);

        return $this->transitionAccountStatus(
            $request,
            $statusService,
            $account,
            $actor,
            'admin.couples.show',
        );
    }

    /**
     * Resolve a numeric user id and ensure it belongs to a couple account.
     */
    private function findCouple(mixed $user): User
    {
        $account = $this->findUser($user);

        abort_unless($account->role === 'couple', 404);

        return $account;
    }

    /**
     * Couple-specific filters layered on the shared account filters.
     *
     * @return array{q: string, status: string, wedding_profile: string, from: string|null, to: string|null}
     */
    private function coupleFiltersFrom(Request $request): array
    {
        $filters = $this->filtersFrom($request);

        $rawWedding = $request->query('wedding_profile');
        $weddingProfile = is_string($rawWedding) ? strtolower(trim($rawWedding)) : 'all';
        $weddingProfile = in_array($weddingProfile, self::WEDDING_FILTERS, true) ? $weddingProfile : 'all';

        return [
            'q' => $filters['q'],
            'status' => $filters['status'],
            'wedding_profile' => $weddingProfile,
            'from' => $filters['from'],
            'to' => $filters['to'],
        ];
    }

    /**
     * Apply couple scoping, shared account filters and the wedding-profile
     * availability filter to a user query.
     *
     * @param  array{q: string, status: string, wedding_profile: string, from: string|null, to: string|null}  $filters
     */
    private function coupleQuery(array $filters): Builder
    {
        $query = User::query()->where('role', 'couple');

        $this->filteredQuery($query, [
            'q' => $filters['q'],
            'type' => 'all',
            'status' => $filters['status'],
            'from' => $filters['from'],
            'to' => $filters['to'],
        ]);

        if ($filters['wedding_profile'] === 'with') {
            $query->whereHas('weddings');
        } elseif ($filters['wedding_profile'] === 'without') {
            $query->whereDoesntHave('weddings');
        }

        return $query;
    }
}
