<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingOversight;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorPayout;
use App\Support\SriLankanRegions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Dynamic backend controller for the Admin Overview dashboard.
 *
 * Uses existing authoritative models, scopes, and completed module routes
 * without adding migrations, seeders, or duplicate dashboard datasets.
 * Server-rendered Blade remains authoritative and opts into the shared
 * `data-admin-async` progressive-enhancement contract.
 */
class OverviewController extends Controller
{
    private const BOOKINGS_PER_PAGE = 6;

    private const VERIFICATION_LIMIT = 3;

    private const ACTIVITY_LIMIT = 6;

    /**
     * Supported server-side period filters.
     *
     * @var array<string, string>
     */
    private const PERIOD_OPTIONS = [
        'all' => 'All Time',
        '30d' => 'Last 30 Days',
        '90d' => 'Last 90 Days',
        'year' => 'Current Year',
    ];

    /**
     * Supported server-side booking status filters for Recent Bookings.
     *
     * @var array<string, string>
     */
    private const BOOKING_STATUS_FILTERS = [
        'all' => 'All statuses',
        Booking::STATUS_PENDING_APPROVAL => 'Pending Approval',
        Booking::STATUS_ACCEPTED => 'Accepted (Awaiting Deposit)',
        Booking::STATUS_DEPOSIT_PAID => 'Deposit Paid',
        Booking::STATUS_CONFIRMED => 'Confirmed',
        'flagged' => 'Flagged',
        'cancelled_rejected' => 'Cancelled / Rejected',
    ];

    /**
     * Render the dynamic Admin Overview dashboard.
     */
    public function index(Request $request): View
    {
        $period = $this->normalizePeriod($request->query('period'));
        $bookingStatus = $this->normalizeBookingStatus($request->query('booking_status'));
        [$periodStart, $periodEnd, $previousStart, $previousEnd] = $this->periodBounds($period);

        $periodLabel = $period === 'year'
            ? 'Current Year ('.now()->year.')'
            : self::PERIOD_OPTIONS[$period];

        $periodOptions = self::PERIOD_OPTIONS;
        $periodOptions['year'] = 'Current Year ('.now()->year.')';

        $dbHealth = $this->checkDatabaseHealth();

        // 1. KPI Cards (SQL aggregates only)
        $kpis = $this->buildKpis($period, $periodStart, $periodEnd, $previousStart, $previousEnd);

        // 2. Operational Priority Alerts (live current state — unaffected by historical period)
        $alerts = $this->buildPriorityAlerts();

        // 3. Recent Bookings & Payments (server-side filtered & paginated, 6/page)
        $bookingsQuery = Booking::query()
            ->with([
                'vendor:id,business_name,location',
                'depositPayment:id,booking_id,amount,status,method,paid_at',
            ]);

        $this->applyBookingStatusFilter($bookingsQuery, $bookingStatus);

        $recentBookings = $bookingsQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::BOOKINGS_PER_PAGE)
            ->withQueryString();

        $pageBookingIds = $recentBookings->getCollection()->pluck('id')->all();
        $flaggedBookingIds = $pageBookingIds === []
            ? []
            : BookingOversight::query()
                ->whereIn('booking_id', $pageBookingIds)
                ->where('is_flagged', true)
                ->pluck('booking_id')
                ->flip()
                ->all();

        // 4. Vendor Verification Queue (current actionable applications, no inline approve/reject)
        $actionableStatuses = ['pending', 'documents_requested'];
        $pendingApplicationsTotal = VendorApplication::query()
            ->whereIn('status', $actionableStatuses)
            ->count();

        $verificationQueue = VendorApplication::query()
            ->with('vendor:id,business_name,location')
            ->whereIn('status', $actionableStatuses)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::VERIFICATION_LIMIT)
            ->get();

        // 5. Wedding Market Overview (real non-cancelled/non-rejected bookings in selected period)
        $market = $this->buildMarketOverview($periodStart, $periodEnd);

        // 6. Honest System Health Summary (no fake uptime/storage/gateway claims)
        $systems = $this->buildSystemHealth($dbHealth);

        // 7. Recent Admin Activity (latest AuditLog records, safe display only)
        $recentActivity = AuditLog::query()
            ->newestFirst()
            ->limit(self::ACTIVITY_LIMIT)
            ->get([
                'id',
                'event_id',
                'occurred_at',
                'actor_type',
                'actor_id',
                'actor_name',
                'actor_role',
                'action',
                'title',
                'subject_label',
                'subject_type',
                'metadata',
            ]);

        return view('admin.overview', [
            'period' => $period,
            'periodLabel' => $periodLabel,
            'periodOptions' => $periodOptions,
            'bookingStatus' => $bookingStatus,
            'bookingStatusFilters' => self::BOOKING_STATUS_FILTERS,
            'currentYear' => now()->year,
            'dbHealth' => $dbHealth,
            'kpis' => $kpis,
            'alerts' => $alerts,
            'recentBookings' => $recentBookings,
            'flaggedBookingIds' => $flaggedBookingIds,
            'pendingApplicationsTotal' => $pendingApplicationsTotal,
            'verificationQueue' => $verificationQueue,
            'market' => $market,
            'systems' => $systems,
            'recentActivity' => $recentActivity,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildKpis(
        string $period,
        ?Carbon $periodStart,
        ?Carbon $periodEnd,
        ?Carbon $previousStart,
        ?Carbon $previousEnd,
    ): array {
        // Total Registered Couples
        $couplesTotalAll = User::query()->where('role', 'couple')->count();
        $couplesActiveAll = User::query()
            ->where('role', 'couple')
            ->where('account_status', User::ACCOUNT_STATUS_ACTIVE)
            ->count();

        $couplesPeriodCount = $periodStart !== null && $periodEnd !== null
            ? User::query()->where('role', 'couple')->whereBetween('created_at', [$periodStart, $periodEnd])->count()
            : $couplesTotalAll;

        $couplesPreviousCount = $previousStart !== null && $previousEnd !== null
            ? User::query()->where('role', 'couple')->whereBetween('created_at', [$previousStart, $previousEnd])->count()
            : null;

        $couplesDelta = $this->calculateGrowthPercent($couplesPeriodCount, $couplesPreviousCount);

        // Total Vendors (lifetime — note verification & activation overlap and are NOT mutually exclusive)
        $vendorsTotal = Vendor::query()->count();
        $vendorsPublic = Vendor::query()->approved()->count();
        $vendorsPending = Vendor::query()->where('verification_status', 'pending')->count();
        $vendorTypeCounts = Vendor::query()
            ->select('vendor_type', DB::raw('COUNT(*) as total'))
            ->groupBy('vendor_type')
            ->pluck('total', 'vendor_type')
            ->all();

        // Active Bookings & Total Booking Value (authoritative PR #61 bookings, excluding cancelled/rejected)
        $activeBookingsBase = Booking::query()
            ->whereNotIn('status', [Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED]);

        if ($periodStart !== null && $periodEnd !== null) {
            $activeBookingsBase->whereBetween('created_at', [$periodStart, $periodEnd]);
        }

        $activeBookingsCount = (clone $activeBookingsBase)->count();
        $confirmedCount = (clone $activeBookingsBase)->where('status', Booking::STATUS_CONFIRMED)->count();
        $pendingApprovalCount = (clone $activeBookingsBase)->where('status', Booking::STATUS_PENDING_APPROVAL)->count();

        $flaggedActiveCount = (clone $activeBookingsBase)
            ->whereIn('id', BookingOversight::query()->where('is_flagged', true)->select('booking_id'))
            ->count();

        $bookingValueTotal = (float) (clone $activeBookingsBase)->sum('total_amount');

        // Recorded Deposits (separate from gross booking value; never presented as escrow/revenue)
        $depositsQuery = BookingPayment::query();
        if ($periodStart !== null && $periodEnd !== null) {
            $depositsQuery->whereBetween('paid_at', [$periodStart, $periodEnd]);
        }
        $depositsTotal = (float) (clone $depositsQuery)->sum('amount');
        $depositsCount = (clone $depositsQuery)->count();

        return [
            'couples' => [
                'value' => $couplesPeriodCount,
                'total_all' => $couplesTotalAll,
                'active_all' => $couplesActiveAll,
                'delta' => $couplesDelta,
                'is_period_scoped' => $period !== 'all',
            ],
            'vendors' => [
                'value' => $vendorsTotal,
                'public' => $vendorsPublic,
                'pending' => $vendorsPending,
                'portfolio' => (int) ($vendorTypeCounts['portfolio'] ?? 0),
                'service' => (int) ($vendorTypeCounts['service'] ?? 0),
                'rental' => (int) ($vendorTypeCounts['rental'] ?? 0),
            ],
            'bookings' => [
                'value' => $activeBookingsCount,
                'confirmed' => $confirmedCount,
                'pending' => $pendingApprovalCount,
                'flagged' => $flaggedActiveCount,
                'is_period_scoped' => $period !== 'all',
            ],
            'booking_value' => [
                'value' => $bookingValueTotal,
                'deposits_total' => $depositsTotal,
                'deposits_count' => $depositsCount,
                'is_period_scoped' => $period !== 'all',
            ],
        ];
    }

    /**
     * Build up to 3 genuine operational alerts from live DB conditions.
     * Returns an empty array when all clear (no fabricated review/weather alerts).
     *
     * @return list<array<string, mixed>>
     */
    private function buildPriorityAlerts(): array
    {
        $alerts = [];

        $flaggedQuery = BookingOversight::query()->where('is_flagged', true);
        $flaggedCount = (clone $flaggedQuery)->count();
        if ($flaggedCount > 0) {
            $latestFlaggedAt = (clone $flaggedQuery)->max('flagged_at');
            $alerts[] = [
                'priority' => 'High',
                'badge' => 'bg-[#fddcdc] text-[#b3303f]',
                'card' => 'bg-gradient-to-r from-[#fcecea] via-[#fdf4f3] to-[#fffafa]',
                'icon' => 'triangle-alert',
                'iconCls' => 'bg-[#fbd5d5] text-[#c43d4b]',
                'title' => 'Flagged bookings require oversight review',
                'highlight' => $flaggedCount.' '.($flaggedCount === 1 ? 'booking' : 'bookings'),
                'detail' => 'currently flagged inside Bookings Oversight and awaiting resolution.',
                'time' => $latestFlaggedAt ? Carbon::parse($latestFlaggedAt)->timezone('Asia/Colombo')->diffForHumans() : 'Active',
                'action' => 'Review Flagged Bookings',
                'href' => route('admin.bookings', ['tab' => 'flagged']),
            ];
        }

        $actionableAppsQuery = VendorApplication::query()->whereIn('status', ['pending', 'documents_requested']);
        $actionableAppsCount = (clone $actionableAppsQuery)->count();
        if ($actionableAppsCount > 0) {
            $pendingOnly = (clone $actionableAppsQuery)->where('status', 'pending')->count();
            $docsRequested = (clone $actionableAppsQuery)->where('status', 'documents_requested')->count();
            $latestAppAt = (clone $actionableAppsQuery)->max('created_at');

            $breakdown = [];
            if ($pendingOnly > 0) {
                $breakdown[] = $pendingOnly.' pending review';
            }
            if ($docsRequested > 0) {
                $breakdown[] = $docsRequested.' awaiting documents';
            }

            $alerts[] = [
                'priority' => 'Medium',
                'badge' => 'bg-gold-bg text-gold-ink',
                'card' => 'bg-gradient-to-r from-white via-[#fffaf1] to-[#fff3dc]',
                'icon' => 'bell',
                'iconCls' => 'bg-gold-bg text-gold-ink',
                'title' => 'Vendor applications awaiting action',
                'highlight' => $actionableAppsCount.' '.($actionableAppsCount === 1 ? 'application' : 'applications'),
                'detail' => '('.implode(', ', $breakdown).') in the verification queue.',
                'time' => $latestAppAt ? Carbon::parse($latestAppAt)->timezone('Asia/Colombo')->diffForHumans() : 'Active',
                'action' => 'Review Applications',
                'href' => route('admin.vendor-applications'),
            ];
        }

        $processingPayoutsQuery = VendorPayout::query()->where('status', VendorPayout::STATUS_PROCESSING);
        $processingPayoutsCount = (clone $processingPayoutsQuery)->count();
        if ($processingPayoutsCount > 0) {
            $processingNet = (float) (clone $processingPayoutsQuery)->sum('net_amount');
            $latestPayoutAt = (clone $processingPayoutsQuery)->max('created_at');
            $alerts[] = [
                'priority' => 'Low',
                'badge' => 'bg-chip text-muted',
                'card' => 'bg-gradient-to-r from-[#fdfcfb] via-[#fbf8f5] to-[#f8f4f0]',
                'icon' => 'wallet',
                'iconCls' => 'bg-[#efe6e3] text-[#5b4a3a]',
                'title' => 'Vendor payouts pending settlement recording',
                'highlight' => $processingPayoutsCount.' '.($processingPayoutsCount === 1 ? 'payout' : 'payouts'),
                'detail' => 'totalling LKR '.number_format($processingNet, 2).' marked processing.',
                'time' => $latestPayoutAt ? Carbon::parse($latestPayoutAt)->timezone('Asia/Colombo')->diffForHumans() : 'Active',
                'action' => 'View Vendor Payouts',
                'href' => route('admin.invoices-payouts', ['tab' => 'payouts', 'status' => VendorPayout::STATUS_PROCESSING]),
            ];
        }

        return $alerts;
    }

    /**
     * Aggregate category and district market share from real active bookings.
     *
     * @return array{total_value: float, categories: list<array<string, mixed>>, regions: list<array<string, mixed>>}
     */
    private function buildMarketOverview(?Carbon $periodStart, ?Carbon $periodEnd): array
    {
        $barPalette = [
            'bg-[#5c132e]',
            'bg-[#735a22]',
            'bg-[#732f46]',
            'bg-[#e5c383]',
            'bg-[#85737a]',
            'bg-[#c9a86a]',
        ];

        $baseBookings = Booking::query()
            ->whereNotIn('bookings.status', [Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED]);

        if ($periodStart !== null && $periodEnd !== null) {
            $baseBookings->whereBetween('bookings.created_at', [$periodStart, $periodEnd]);
        }

        $totalValue = (float) (clone $baseBookings)->sum('bookings.total_amount');

        if ($totalValue <= 0.0) {
            return [
                'total_value' => 0.0,
                'categories' => [],
                'regions' => [],
            ];
        }

        $categoryRows = (clone $baseBookings)
            ->select(
                'bookings.vendor_category_snapshot as category_label',
                DB::raw('SUM(bookings.total_amount) as total_amount'),
                DB::raw('COUNT(*) as booking_count'),
            )
            ->groupBy('bookings.vendor_category_snapshot')
            ->orderByDesc('total_amount')
            ->limit(6)
            ->get();

        $categories = [];
        foreach ($categoryRows as $index => $row) {
            $amount = (float) $row->total_amount;
            $share = $totalValue > 0 ? round(($amount / $totalValue) * 100, 1) : 0.0;
            $label = trim((string) ($row->category_label ?? '')) ?: 'Uncategorized';
            $categories[] = [
                'label' => $label,
                'amount' => $amount,
                'count' => (int) $row->booking_count,
                'share' => $share,
                'bar' => $barPalette[$index % count($barPalette)],
            ];
        }

        $regionRows = (clone $baseBookings)
            ->leftJoin('vendors', 'vendors.id', '=', 'bookings.vendor_id')
            ->select(
                'vendors.location as location_key',
                DB::raw('SUM(bookings.total_amount) as total_amount'),
                DB::raw('COUNT(bookings.id) as booking_count'),
            )
            ->groupBy('vendors.location')
            ->orderByDesc('total_amount')
            ->limit(4)
            ->get();

        $regions = [];
        foreach ($regionRows as $row) {
            $amount = (float) $row->total_amount;
            $rawLoc = trim((string) ($row->location_key ?? ''));
            $label = SriLankanRegions::districtLabel($rawLoc)
                ?? ($rawLoc !== '' ? ucwords(str_replace('-', ' ', $rawLoc)) : 'Unassigned');
            $share = $totalValue > 0 ? round(($amount / $totalValue) * 100, 1) : 0.0;

            $regions[] = [
                'label' => $label,
                'amount' => $amount,
                'count' => (int) $row->booking_count,
                'share' => $share,
            ];
        }

        return [
            'total_value' => $totalValue,
            'categories' => $categories,
            'regions' => $regions,
        ];
    }

    /**
     * Check DB connectivity safely without crashing Overview or exposing credentials/SQL errors.
     *
     * @return array{ok: bool, latency_ms: int|null}
     */
    private function checkDatabaseHealth(): array
    {
        try {
            $start = hrtime(true);
            DB::select('SELECT 1');
            $elapsedMs = (int) round((hrtime(true) - $start) / 1_000_000);

            return ['ok' => true, 'latency_ms' => max(0, $elapsedMs)];
        } catch (Throwable) {
            return ['ok' => false, 'latency_ms' => null];
        }
    }

    /**
     * Build 4 honest runtime/configuration health rows (zero fake uptime/storage/gateway claims).
     *
     * @param  array{ok: bool, latency_ms: int|null}  $dbHealth
     * @return list<array<string, string|null>>
     */
    private function buildSystemHealth(array $dbHealth): array
    {
        $auditCount = AuditLog::query()->count();
        $mailDriver = (string) config('mail.default', 'unknown');
        $queueDriver = (string) config('queue.default', 'unknown');

        return [
            [
                'name' => 'Database Connection',
                'status' => $dbHealth['ok'] ? 'Reachable' : 'Unavailable',
                'tone' => $dbHealth['ok'] ? 'text-[#2f7a4b]' : 'text-[#b3303f]',
                'dot' => $dbHealth['ok'] ? 'bg-[#2f8f5b]' : 'bg-[#b3303f]',
                'detail' => $dbHealth['ok']
                    ? 'Primary database query succeeded ('.$dbHealth['latency_ms'].' ms)'
                    : 'Database connectivity check failed',
                'icon' => 'server',
                'href' => null,
            ],
            [
                'name' => 'Payment Service',
                'status' => 'No Live Gateway',
                'tone' => 'text-gold-ink',
                'dot' => 'bg-[#d9a63a]',
                'detail' => 'Recorded bank & demo deposits only — no live payment gateway connected',
                'icon' => 'wallet',
                'href' => route('admin.payments'),
            ],
            [
                'name' => 'Notification & Mail',
                'status' => 'Configured (Not Verified)',
                'tone' => 'text-muted',
                'dot' => 'bg-muted-2',
                'detail' => sprintf('Mail driver: %s · Queue driver: %s (delivery not verified here)', $mailDriver, $queueDriver),
                'icon' => 'bell',
                'href' => null,
            ],
            [
                'name' => 'Audit Ledger',
                'status' => number_format($auditCount).' Records',
                'tone' => 'text-[#2f7a4b]',
                'dot' => 'bg-[#2f8f5b]',
                'detail' => 'Run integrity verification on the Audit Logs page to check hash chain',
                'icon' => 'scroll',
                'href' => route('admin.audit'),
            ],
        ];
    }

    private function applyBookingStatusFilter(Builder $query, string $status): void
    {
        match ($status) {
            Booking::STATUS_PENDING_APPROVAL,
            Booking::STATUS_ACCEPTED,
            Booking::STATUS_DEPOSIT_PAID,
            Booking::STATUS_CONFIRMED => $query->where('status', $status),
            'flagged' => $query->whereIn('id', BookingOversight::query()->where('is_flagged', true)->select('booking_id')),
            'cancelled_rejected' => $query->whereIn('status', [Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED]),
            default => null,
        };
    }

    private function normalizePeriod(mixed $raw): string
    {
        if (! is_string($raw)) {
            return 'all';
        }

        $key = strtolower(trim($raw));

        return array_key_exists($key, self::PERIOD_OPTIONS) ? $key : 'all';
    }

    private function normalizeBookingStatus(mixed $raw): string
    {
        if (! is_string($raw)) {
            return 'all';
        }

        $key = strtolower(trim($raw));

        return array_key_exists($key, self::BOOKING_STATUS_FILTERS) ? $key : 'all';
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon, 2: ?Carbon, 3: ?Carbon}
     */
    private function periodBounds(string $period): array
    {
        $now = now();

        return match ($period) {
            '30d' => [
                $now->copy()->subDays(29)->startOfDay(),
                $now->copy()->endOfDay(),
                $now->copy()->subDays(59)->startOfDay(),
                $now->copy()->subDays(30)->endOfDay(),
            ],
            '90d' => [
                $now->copy()->subDays(89)->startOfDay(),
                $now->copy()->endOfDay(),
                $now->copy()->subDays(179)->startOfDay(),
                $now->copy()->subDays(90)->endOfDay(),
            ],
            'year' => [
                $now->copy()->startOfYear(),
                $now->copy()->endOfDay(),
                $now->copy()->subYear()->startOfYear(),
                $now->copy()->subYear()->endOfYear(),
            ],
            default => [null, null, null, null],
        };
    }

    private function calculateGrowthPercent(int $current, ?int $previous): ?float
    {
        if ($previous === null || $previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
