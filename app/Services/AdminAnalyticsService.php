<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorInquiry;
use App\Models\VendorPayout;
use App\Support\SriLankanRegions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Authoritative calculation layer for the Admin Analytics & Intelligence page.
 *
 * Every figure is derived from existing platform records (users, vendors,
 * vendor_categories, bookings, booking_payments, vendor_payouts,
 * vendor_inquiries). There is no seeded/hard-coded dashboard dataset and no
 * special "demo" branch: any eligible record saved through any application
 * workflow (or the dedicated demonstration seeder) is included by the same
 * queries.
 */
class AdminAnalyticsService
{
    /**
     * Reporting calendar timezone. Database timestamps remain in app storage
     * timezone (UTC) and are converted at calendar-period boundaries.
     */
    private const REPORT_TIMEZONE = 'Asia/Colombo';

    /**
     * @var array<string, string>
     */
    public const PERIOD_OPTIONS = [
        'all' => 'All Time',
        '30d' => 'Last 30 Days',
        '90d' => 'Last 90 Days',
        'year' => 'Current Year',
    ];

    /**
     * @var array<string, string>
     */
    public const MATRIX_SORTS = [
        'gmv' => 'Booking Value',
        'share' => 'Market Share',
        'vendors' => 'Vendors',
        'avg' => 'Average Booking Value',
        'fees' => 'Platform Fees',
        'growth' => 'Period Growth',
    ];

    /**
     * Tile + bar palettes preserving the Analytics page visual language.
     *
     * @var list<array{tile: string, bar: string}>
     */
    private const CATEGORY_PALETTE = [
        ['tile' => 'bg-[#f3e6e3] text-wine-dark', 'bar' => '#5c132e'],
        ['tile' => 'bg-[#ece4d8] text-[#735a22]', 'bar' => '#735a22'],
        ['tile' => 'bg-[#fcd6e3] text-[#b3305f]', 'bar' => '#b3305f'],
        ['tile' => 'bg-[#fdd98f] text-[#735a22]', 'bar' => '#c9942d'],
        ['tile' => 'bg-wine text-white', 'bar' => '#732f46'],
    ];

    /**
     * @return array<string, mixed>
     */
    public function build(?string $rawPeriod = null, ?string $rawProvince = null, ?string $rawSort = null, ?string $rawDir = null, ?string $rawDistrict = null): array
    {
        $period = $this->normalizePeriod($rawPeriod);
        $province = $this->normalizeProvince($rawProvince);
        $district = $this->normalizeDistrict($rawDistrict, $province);
        $sort = $this->normalizeSort($rawSort);
        $dir = $this->normalizeDir($rawDir);

        [$periodStart, $periodEnd, $previousStart, $previousEnd] = $this->periodBounds($period);
        $periodLabel = $this->periodLabel($period);
        $provinceLabel = $province === 'all'
            ? 'All Provinces'
            : (SriLankanRegions::PROVINCES[$province] ?? 'All Provinces');
        $districtLabel = $district !== null
            ? (SriLankanRegions::DISTRICTS[$district] ?? null)
            : null;
        $scopeLabel = $districtLabel !== null ? $provinceLabel.' · '.$districtLabel : $provinceLabel;

        $coupleStats = $this->coupleStats($periodStart, $periodEnd, $previousStart, $previousEnd);
        $current = $this->scopeMetrics($province, $district, $periodStart, $periodEnd);
        $previous = $this->scopeMetrics($province, $district, $previousStart, $previousEnd);

        $regionBookingQuery = $this->bookingQuery($province, $periodStart, $periodEnd, false, null);
        $paymentQuery = $this->paymentQuery($province, $periodStart, $periodEnd, $district);
        $payoutQuery = $this->payoutQuery($province, $periodStart, $periodEnd, $district);
        $inquiryQuery = $this->inquiryQuery($province, $periodStart, $periodEnd, $district);

        $kpis = $this->buildKpis($period, $periodLabel, $province, $district, $coupleStats, $current, $previous);

        $chart = $this->buildChart($period, $province, $district);
        $matrix = $this->buildMatrix($province, $district, $period, $periodStart, $periodEnd, $previousStart, $previousEnd, $sort, $dir, $current['booking_value']);
        $regions = $this->buildRegions($province, $district, $period, $sort, $dir, $regionBookingQuery);
        $upcoming = $this->buildUpcomingEvent($province, $district);
        $paymentOverview = $this->buildPaymentOverview($current);
        $funnel = $this->buildFunnel($province, $district, $periodStart, $periodEnd, $periodLabel, $coupleStats['period_count'], $inquiryQuery);
        $financial = $this->buildFinancialOverview($current, $periodLabel, $scopeLabel);

        return [
            'filters' => [
                'period' => $period,
                'period_label' => $periodLabel,
                'province' => $province,
                'province_label' => $provinceLabel,
                'district' => $district,
                'district_label' => $districtLabel,
                'scope_label' => $scopeLabel,
                'sort' => $sort,
                'dir' => $dir,
                'sort_label' => self::MATRIX_SORTS[$sort],
                'period_options' => $this->periodOptions(),
                'province_options' => $this->provinceOptions(),
                'query' => $this->queryParams($period, $province, $sort, $dir, true, $district),
                'filter_query' => $this->queryParams($period, $province, 'gmv', 'desc', false, $district),
                'district_clear_query' => $this->queryParams($period, $province, $sort, $dir, true, null),
                'is_filtered' => $period !== 'all' || $province !== 'all' || $district !== null,
            ],
            'kpis' => $kpis,
            'chart' => $chart,
            'upcoming' => $upcoming,
            'payment_overview' => $paymentOverview,
            'matrix' => $matrix,
            'regions' => $regions,
            'funnel' => $funnel,
            'financial' => $financial,
            'generated_at' => $this->reportingNow()->format('M j, Y · H:i'),
            'generated_date' => $this->reportingNow()->toDateString(),
        ];
    }

    private function normalizePeriod(?string $raw): string
    {
        $key = strtolower(trim((string) $raw));

        return array_key_exists($key, self::PERIOD_OPTIONS) ? $key : 'all';
    }

    private function normalizeProvince(?string $raw): string
    {
        $normalized = SriLankanRegions::normalizeProvince($raw);

        return $normalized ?? 'all';
    }

    private function normalizeDistrict(?string $raw, string $province): ?string
    {
        $district = SriLankanRegions::normalizeDistrict($raw);

        if ($district === null || $province === 'all') {
            return null;
        }

        return (SriLankanRegions::DISTRICT_TO_PROVINCE[$district] ?? null) === $province
            ? $district
            : null;
    }

    private function normalizeSort(?string $raw): string
    {
        $key = strtolower(trim((string) $raw));

        return array_key_exists($key, self::MATRIX_SORTS) ? $key : 'gmv';
    }

    private function normalizeDir(?string $raw): string
    {
        return strtolower(trim((string) $raw)) === 'asc' ? 'asc' : 'desc';
    }

    /**
     * @return array<string, string>
     */
    private function periodOptions(): array
    {
        $options = self::PERIOD_OPTIONS;
        $options['year'] = 'Current Year ('.$this->reportingNow()->year.')';

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private function provinceOptions(): array
    {
        return ['all' => 'All Provinces (25 Districts)'] + SriLankanRegions::PROVINCES;
    }

    private function periodLabel(string $period): string
    {
        return $period === 'year'
            ? 'Current Year ('.$this->reportingNow()->year.')'
            : self::PERIOD_OPTIONS[$period];
    }

    private function reportingNow(): Carbon
    {
        return now()->timezone(self::REPORT_TIMEZONE);
    }

    /**
     * Query-string parameters shared by pagination-free GET filters, sort links
     * and CSV export links. Default values are omitted to keep URLs clean.
     *
     * @return array<string, string>
     */
    private function queryParams(string $period, string $province, string $sort, string $dir, bool $includeSort, ?string $district = null): array
    {
        $params = [];

        if ($period !== 'all') {
            $params['period'] = $period;
        }

        if ($province !== 'all') {
            $params['province'] = $province;
        }

        if ($includeSort) {
            if ($sort !== 'gmv') {
                $params['sort'] = $sort;
            }

            if ($dir !== 'desc') {
                $params['dir'] = $dir;
            }
        }

        if ($district !== null) {
            $params['district'] = $district;
        }

        return $params;
    }

    /**
     * Calendar period boundaries are calculated in Asia/Colombo and converted
     * back to the app storage timezone (UTC) before querying timestamps.
     *
     * @return array{0: ?Carbon, 1: ?Carbon, 2: ?Carbon, 3: ?Carbon}
     */
    private function periodBounds(string $period): array
    {
        $now = $this->reportingNow();
        $utc = static fn (Carbon $date): Carbon => $date->copy()->timezone(config('app.timezone', 'UTC'));

        return match ($period) {
            '30d' => [
                $utc($now->copy()->subDays(29)->startOfDay()),
                $utc($now->copy()->endOfDay()),
                $utc($now->copy()->subDays(59)->startOfDay()),
                $utc($now->copy()->subDays(30)->endOfDay()),
            ],
            '90d' => [
                $utc($now->copy()->subDays(89)->startOfDay()),
                $utc($now->copy()->endOfDay()),
                $utc($now->copy()->subDays(179)->startOfDay()),
                $utc($now->copy()->subDays(90)->endOfDay()),
            ],
            'year' => [
                $utc($now->copy()->startOfYear()),
                $utc($now->copy()->endOfDay()),
                $utc($now->copy()->subYearNoOverflow()->startOfYear()),
                $utc($now->copy()->subYearNoOverflow()->endOfDay()),
            ],
            default => [null, null, null, null],
        };
    }

    /**
     * @return array{period_count: int, total: int, active: int, previous_count: int|null}
     */
    private function coupleStats(?Carbon $start, ?Carbon $end, ?Carbon $previousStart, ?Carbon $previousEnd): array
    {
        $total = User::query()->where('role', 'couple')->count();
        $active = User::query()
            ->where('role', 'couple')
            ->where('account_status', User::ACCOUNT_STATUS_ACTIVE)
            ->count();

        $periodCount = $start !== null && $end !== null
            ? User::query()->where('role', 'couple')->whereBetween('created_at', [$start, $end])->count()
            : $total;

        $previousCount = $previousStart !== null && $previousEnd !== null
            ? User::query()->where('role', 'couple')->whereBetween('created_at', [$previousStart, $previousEnd])->count()
            : null;

        return [
            'period_count' => $periodCount,
            'total' => $total,
            'active' => $active,
            'previous_count' => $previousCount,
        ];
    }

    /**
     * Apply province or district scope to a query joined to `vendors`.
     * District always takes precedence and already implies its province.
     */
    private function applyRegionFilter(Builder $query, string $province, ?string $district, string $locationColumn = 'vendors.location'): void
    {
        if ($district !== null) {
            $query->whereRaw(
                SriLankanRegions::districtCaseSql($locationColumn).' = ?',
                [$district],
            );

            return;
        }

        if ($province !== 'all') {
            $query->whereRaw(
                SriLankanRegions::provinceCaseSql($locationColumn).' = ?',
                [$province],
            );
        }
    }

    /**
     * Eager, non-cancelled/rejected bookings joined to their vendor so vendor
     * location (province/district) and category groupings stay authoritative.
     */
    private function bookingQuery(string $province, ?Carbon $start, ?Carbon $end, bool $includeClosed, ?string $district = null): Builder
    {
        $query = Booking::query()
            ->join('vendors', 'vendors.id', '=', 'bookings.vendor_id');

        if (! $includeClosed) {
            $query->whereNotIn('bookings.status', [
                Booking::STATUS_CANCELLED,
                Booking::STATUS_REJECTED,
            ]);
        } else {
            $query->whereIn('bookings.status', [
                Booking::STATUS_PENDING_APPROVAL,
                Booking::STATUS_ACCEPTED,
                Booking::STATUS_REJECTED,
                Booking::STATUS_DEPOSIT_PAID,
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_CANCELLED,
            ]);
        }

        if ($start !== null && $end !== null) {
            $query->whereBetween('bookings.created_at', [$start, $end]);
        }

        $this->applyRegionFilter($query, $province, $district);

        return $query;
    }

    private function paymentQuery(string $province, ?Carbon $start, ?Carbon $end, ?string $district = null): Builder
    {
        $query = BookingPayment::query()
            ->join('bookings', 'bookings.id', '=', 'booking_payments.booking_id')
            ->join('vendors', 'vendors.id', '=', 'bookings.vendor_id')
            ->where('booking_payments.payment_type', BookingPayment::TYPE_DEPOSIT)
            ->where('booking_payments.status', BookingPayment::STATUS_RECORDED)
            ->whereNotNull('booking_payments.paid_at');

        if ($start !== null && $end !== null) {
            $query->whereBetween('booking_payments.paid_at', [$start, $end]);
        }

        $this->applyRegionFilter($query, $province, $district);

        return $query;
    }

    /**
     * Recorded deposit payments attached to active (non-cancelled, non-rejected)
     * bookings created in the selected period/region. Used for deposit coverage
     * so cancelled/rejected booking payments are never compared with active value.
     */
    private function activeDepositQuery(string $province, ?Carbon $start, ?Carbon $end, ?string $district = null): Builder
    {
        $query = BookingPayment::query()
            ->join('bookings', 'bookings.id', '=', 'booking_payments.booking_id')
            ->join('vendors', 'vendors.id', '=', 'bookings.vendor_id')
            ->where('booking_payments.payment_type', BookingPayment::TYPE_DEPOSIT)
            ->where('booking_payments.status', BookingPayment::STATUS_RECORDED)
            ->whereNotIn('bookings.status', [
                Booking::STATUS_CANCELLED,
                Booking::STATUS_REJECTED,
            ]);

        if ($start !== null && $end !== null) {
            $query->whereBetween('bookings.created_at', [$start, $end]);
        }

        $this->applyRegionFilter($query, $province, $district);

        return $query;
    }

    private function payoutQuery(string $province, ?Carbon $start, ?Carbon $end, ?string $district = null): Builder
    {
        $query = VendorPayout::query()
            ->join('vendors', 'vendors.id', '=', 'vendor_payouts.vendor_id');

        if ($start !== null && $end !== null) {
            $query->whereBetween(
                DB::raw('COALESCE(vendor_payouts.transferred_at, vendor_payouts.created_at)'),
                [$start, $end],
            );
        }

        $this->applyRegionFilter($query, $province, $district);

        return $query;
    }

    private function inquiryQuery(string $province, ?Carbon $start, ?Carbon $end, ?string $district = null): Builder
    {
        $query = VendorInquiry::query()
            ->join('vendors', 'vendors.id', '=', 'vendor_inquiries.vendor_id');

        if ($start !== null && $end !== null) {
            $query->whereBetween('vendor_inquiries.created_at', [$start, $end]);
        }

        $this->applyRegionFilter($query, $province, $district);

        return $query;
    }

    /**
     * Aggregate monetary and workflow metrics for one period + region scope.
     *
     * @return array<string, int|float|null>
     */
    private function scopeMetrics(string $province, ?string $district, ?Carbon $start, ?Carbon $end): array
    {
        $activeQuery = $this->bookingQuery($province, $start, $end, false, $district);
        $allStatusQuery = $this->bookingQuery($province, $start, $end, true, $district);

        $activeCount = (int) (clone $activeQuery)->count('bookings.id');
        $bookingValue = (float) (clone $activeQuery)->sum('bookings.total_amount');
        $expectedDeposits = (float) (clone $activeQuery)->sum('bookings.deposit_amount');

        $allStatusCount = (int) (clone $allStatusQuery)->count('bookings.id');
        $acceptedCount = (int) (clone $allStatusQuery)
            ->whereIn('bookings.status', [
                Booking::STATUS_ACCEPTED,
                Booking::STATUS_DEPOSIT_PAID,
                Booking::STATUS_CONFIRMED,
            ])
            ->count('bookings.id');
        $depositPaidCount = (int) (clone $allStatusQuery)
            ->whereIn('bookings.status', [
                Booking::STATUS_DEPOSIT_PAID,
                Booking::STATUS_CONFIRMED,
            ])
            ->count('bookings.id');
        $confirmedCount = (int) (clone $allStatusQuery)
            ->where('bookings.status', Booking::STATUS_CONFIRMED)
            ->count('bookings.id');
        $closedCount = (int) (clone $allStatusQuery)
            ->whereIn('bookings.status', [
                Booking::STATUS_CANCELLED,
                Booking::STATUS_REJECTED,
            ])
            ->count('bookings.id');

        $depositsQuery = $this->paymentQuery($province, $start, $end, $district);
        $recordedDeposits = (float) (clone $depositsQuery)->sum('booking_payments.amount');
        $paymentsCount = (int) (clone $depositsQuery)->count('booking_payments.id');

        $activeDepositsQuery = $this->activeDepositQuery($province, $start, $end, $district);
        $activeRecordedDeposits = (float) (clone $activeDepositsQuery)->sum('booking_payments.amount');
        $activePaymentsCount = (int) (clone $activeDepositsQuery)->count('booking_payments.id');

        $payoutQuery = $this->payoutQuery($province, $start, $end, $district);
        $payoutsGross = (float) (clone $payoutQuery)->sum('vendor_payouts.gross_amount');
        $platformFees = (float) (clone $payoutQuery)->sum('vendor_payouts.platform_fee');
        $payoutsNet = (float) (clone $payoutQuery)->sum('vendor_payouts.net_amount');
        $payoutsCount = (int) (clone $payoutQuery)->count('vendor_payouts.id');
        $settledPayoutsCount = (int) (clone $payoutQuery)
            ->where('vendor_payouts.status', VendorPayout::STATUS_SETTLED)
            ->count('vendor_payouts.id');
        $processingPayoutsCount = (int) (clone $payoutQuery)
            ->where('vendor_payouts.status', VendorPayout::STATUS_PROCESSING)
            ->count('vendor_payouts.id');

        $bookingRate = $allStatusCount > 0
            ? round(($depositPaidCount / $allStatusCount) * 100, 1)
            : null;

        return [
            'active_count' => $activeCount,
            'booking_value' => $bookingValue,
            'expected_deposits' => $expectedDeposits,
            'all_status_count' => $allStatusCount,
            'accepted_count' => $acceptedCount,
            'deposit_paid_count' => $depositPaidCount,
            'confirmed_count' => $confirmedCount,
            'closed_count' => $closedCount,
            'recorded_deposits' => $recordedDeposits,
            'payments_count' => $paymentsCount,
            'active_recorded_deposits' => $activeRecordedDeposits,
            'active_payments_count' => $activePaymentsCount,
            'payouts_gross' => $payoutsGross,
            'platform_fees' => $platformFees,
            'payouts_net' => $payoutsNet,
            'payouts_count' => $payoutsCount,
            'settled_payouts_count' => $settledPayoutsCount,
            'processing_payouts_count' => $processingPayoutsCount,
            'booking_rate' => $bookingRate,
        ];
    }

    /**
     * @param  array<string, mixed>  $coupleStats
     * @param  array<string, int|float|null>  $current
     * @param  array<string, int|float|null>  $previous
     * @return list<array<string, mixed>>
     */
    private function buildKpis(
        string $period,
        string $periodLabel,
        string $province,
        ?string $district,
        array $coupleStats,
        array $current,
        array $previous,
    ): array {
        $scoped = $period !== 'all';

        $bookingValueGrowth = $scoped
            ? $this->growthPercent((float) $current['booking_value'], $scoped ? (float) $previous['booking_value'] : null)
            : null;

        $feeGrowth = $scoped
            ? $this->growthPercent((float) $current['platform_fees'], (float) $previous['platform_fees'])
            : null;

        $rateGrowth = null;
        if ($scoped && $current['booking_rate'] !== null && $previous['booking_rate'] !== null && (float) $previous['all_status_count'] > 0) {
            $rateGrowth = round((float) $current['booking_rate'] - (float) $previous['booking_rate'], 1);
        }

        $coupleGrowth = $scoped
            ? $this->growthPercent((float) $coupleStats['period_count'], $coupleStats['previous_count'])
            : null;

        $couplesValue = (int) $coupleStats['period_count'];
        $couplesTotal = (int) $coupleStats['total'];
        $couplesActive = (int) $coupleStats['active'];

        $bookingValue = (float) $current['booking_value'];
        $deposits = (float) $current['active_recorded_deposits'];
        $fees = (float) $current['platform_fees'];
        $payoutsGross = (float) $current['payouts_gross'];
        $rate = $current['booking_rate'];

        $scopeNote = $district !== null
            ? ' in '.(SriLankanRegions::DISTRICTS[$district] ?? $this->provinceLabel($province))
            : ($province === 'all' ? '' : ' in '.$this->provinceLabel($province));

        return [
            [
                'key' => 'booking_value',
                'label' => 'Total Booking Value',
                'icon' => 'banknote',
                'icon_cls' => 'bg-[#f1e4e2] text-wine-dark',
                'value_cls' => 'text-wine-dark',
                'blob' => 'bg-wine/10',
                'bar' => 'bg-wine-dark',
                'value' => $this->formatLkrCompact($bookingValue),
                'pill' => $bookingValueGrowth === null ? null : $this->signedPercent($bookingValueGrowth),
                'pill_tone' => $bookingValueGrowth !== null && $bookingValueGrowth < 0 ? 'red' : 'green',
                'pill_icon' => $bookingValueGrowth !== null && $bookingValueGrowth < 0 ? 'circle-arrow-down' : 'trending-up',
                'sub' => $bookingValue > 0
                    ? $current['active_count'].' active booking'.((int) $current['active_count'] === 1 ? '' : 's').' · deposits cover '.$this->sharePercent($deposits, $bookingValue).' of value'
                    : 'No active bookings in '.$this->periodLabelLower($period, $periodLabel).$scopeNote,
                'bar_percent' => $bookingValue > 0 ? min(100, round(($deposits / $bookingValue) * 100, 1)) : 0.0,
                'sub_icon' => 'shield',
            ],
            [
                'key' => 'platform_fees',
                'label' => 'Platform Fees',
                'icon' => 'landmark',
                'icon_cls' => 'bg-[#efe6d6] text-[#735a22]',
                'value_cls' => 'text-ink',
                'blob' => 'bg-[#735a22]/10',
                'bar' => 'bg-[#735a22]',
                'value' => $this->formatLkrCompact($fees),
                'pill' => $feeGrowth === null ? null : $this->signedPercent($feeGrowth),
                'pill_tone' => $feeGrowth !== null && $feeGrowth < 0 ? 'red' : 'green',
                'pill_icon' => $feeGrowth !== null && $feeGrowth < 0 ? 'circle-arrow-down' : 'arrow-up',
                'sub' => $payoutsGross > 0 && (int) $current['payouts_count'] > 0
                    ? 'From '.(int) $current['payouts_count'].' payout record'.((int) $current['payouts_count'] === 1 ? '' : 's').' · effective '.$this->sharePercent($fees, $payoutsGross)
                    : 'No vendor payout records in this selection',
                'bar_percent' => $payoutsGross > 0 ? min(100, round(($fees / $payoutsGross) * 100, 1)) : 0.0,
                'sub_icon' => 'percent',
            ],
            [
                'key' => 'booking_rate',
                'label' => 'Booking Conversion Rate',
                'icon' => 'armchair',
                'icon_cls' => 'bg-[#f1e4e2] text-wine-dark',
                'value_cls' => 'text-wine-dark',
                'blob' => 'bg-[#732f46]/10',
                'bar' => 'bg-[#d98f1f]',
                'value' => $rate === null ? '—' : number_format((float) $rate, 1).'%',
                'pill' => $rateGrowth === null ? null : $this->signedPoints($rateGrowth),
                'pill_tone' => $rateGrowth !== null && $rateGrowth < 0 ? 'red' : 'green',
                'pill_icon' => $rateGrowth !== null && $rateGrowth < 0 ? 'circle-arrow-down' : 'arrow-up',
                'sub' => (int) $current['all_status_count'] > 0
                    ? (int) $current['deposit_paid_count'].' deposit-paid of '.(int) $current['all_status_count'].' booking requests'
                    : 'No booking requests in this selection',
                'bar_percent' => $rate === null ? 0.0 : min(100, (float) $rate),
                'sub_icon' => 'target',
            ],
            [
                'key' => 'couples',
                'label' => $period === 'all' ? 'Registered Couples' : 'New Registered Couples',
                'icon' => 'heart',
                'icon_cls' => 'bg-[#fbd78a] text-[#8a4a10]',
                'value_cls' => 'text-ink',
                'blob' => 'bg-[#fbd78a]/50',
                'bar' => 'bg-[#3b7a52]',
                'value' => number_format($couplesValue),
                'pill' => $coupleGrowth === null ? null : $this->signedPercent($coupleGrowth),
                'pill_tone' => $coupleGrowth !== null && $coupleGrowth < 0 ? 'red' : 'green',
                'pill_icon' => $coupleGrowth !== null && $coupleGrowth < 0 ? 'circle-arrow-down' : 'trending-up',
                'sub' => $couplesActive.' active of '.$couplesTotal.' registered couple account'.($couplesTotal === 1 ? '' : 's').' (platform-wide)',
                'bar_percent' => $couplesTotal > 0 ? min(100, round(($couplesActive / $couplesTotal) * 100, 1)) : 0.0,
                'sub_icon' => 'gem',
            ],
        ];
    }

    private function periodLabelLower(string $period, string $periodLabel): string
    {
        return match ($period) {
            '30d' => 'the last 30 days',
            '90d' => 'the last 90 days',
            'year' => 'the current year',
            default => 'the recorded period',
        };
    }

    /**
     * Build a month-by-month series window (portable PHP aggregation after a
     * scoped database fetch, so SQLite tests and PostgreSQL both behave alike).
     *
     * @return array<string, mixed>
     */
    private function buildChart(string $period, string $province, ?string $district = null): array
    {
        $reportingNow = $this->reportingNow();
        $utc = static fn (Carbon $date): Carbon => $date->copy()->timezone(config('app.timezone', 'UTC'));

        $end = $reportingNow->copy()->startOfMonth();
        $start = match ($period) {
            'year' => $reportingNow->copy()->startOfYear()->startOfMonth(),
            '30d', '90d' => $end->copy()->subMonths(5)->startOfMonth(),
            default => $end->copy()->subMonths(11)->startOfMonth(),
        };

        $windowStart = $utc($start->copy()->startOfDay());
        $windowEnd = $utc($end->copy()->endOfMonth());

        $months = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $key = $cursor->format('Y-m');
            $months[$key] = [
                'key' => $key,
                'label' => $cursor->format('M'),
                'full' => $cursor->format('M Y'),
            ];
            $cursor->addMonthNoOverflow();
        }

        $bookingSeries = array_fill_keys(array_keys($months), 0.0);
        $payoutSeries = array_fill_keys(array_keys($months), 0.0);
        $depositSeries = array_fill_keys(array_keys($months), 0.0);

        $bookingRows = $this->bookingQuery($province, $windowStart, $windowEnd, false, $district)
            ->get(['bookings.created_at', 'bookings.total_amount']);

        foreach ($bookingRows as $row) {
            $key = Carbon::parse($row->created_at)->timezone(self::REPORT_TIMEZONE)->format('Y-m');
            if (array_key_exists($key, $bookingSeries)) {
                $bookingSeries[$key] += (float) $row->total_amount;
            }
        }

        $payoutRows = $this->payoutQuery($province, $windowStart, $windowEnd, $district)
            ->selectRaw('COALESCE(vendor_payouts.transferred_at, vendor_payouts.created_at) as payout_date, vendor_payouts.gross_amount')
            ->get();

        foreach ($payoutRows as $row) {
            $key = Carbon::parse($row->payout_date)->timezone(self::REPORT_TIMEZONE)->format('Y-m');
            if (array_key_exists($key, $payoutSeries)) {
                $payoutSeries[$key] += (float) $row->gross_amount;
            }
        }

        $depositRows = $this->paymentQuery($province, $windowStart, $windowEnd, $district)
            ->get(['booking_payments.paid_at', 'booking_payments.amount']);

        foreach ($depositRows as $row) {
            $key = Carbon::parse($row->paid_at)->timezone(self::REPORT_TIMEZONE)->format('Y-m');
            if (array_key_exists($key, $depositSeries)) {
                $depositSeries[$key] += (float) $row->amount;
            }
        }

        $maxRaw = max(
            $bookingSeries === [] ? 0.0 : max($bookingSeries),
            $payoutSeries === [] ? 0.0 : max($payoutSeries),
            $depositSeries === [] ? 0.0 : max($depositSeries),
        );

        $hasData = $maxRaw > 0.0;
        $niceMax = $this->niceMax($hasData ? $maxRaw : 1.0);
        $step = $niceMax / 4;

        $ticks = [];
        for ($i = 0; $i <= 4; $i++) {
            $value = $step * $i;
            $ticks[] = [
                'value' => $value,
                'label' => 'LKR '.$this->formatCompactNumber($value),
            ];
        }

        $totals = [
            'deposits' => array_sum($depositSeries),
            'payouts' => array_sum($payoutSeries),
            'booking_value' => array_sum($bookingSeries),
            'fees' => (float) $this->payoutQuery($province, $windowStart, $windowEnd, $district)->sum('vendor_payouts.platform_fee'),
        ];

        $isIndependentWindow = in_array($period, ['30d', '90d'], true);
        $windowBadge = match ($period) {
            'year' => 'Current Year Trend',
            '30d', '90d' => 'Independent 6-Month Trend',
            default => '12-Month Trend',
        };

        return [
            'has_data' => $hasData,
            'window_label' => $start->format('M Y').' – '.$end->format('M Y'),
            'window_badge' => $windowBadge,
            'is_independent_window' => $isIndependentWindow,
            'is_current_year' => $period === 'year',
            'months' => array_values($months),
            'series' => [
                'booking_value' => array_values($bookingSeries),
                'vendor_payouts' => array_values($payoutSeries),
                'recorded_deposits' => array_values($depositSeries),
            ],
            'max' => $niceMax,
            'ticks' => $ticks,
            'window_totals' => [
                'deposits_label' => $this->formatLkrCompact($totals['deposits']),
                'payouts_label' => $this->formatLkrCompact($totals['payouts']),
                'fees_label' => $this->formatLkrCompact($totals['fees']),
            ],
        ];
    }

    private function niceMax(float $maxValue): float
    {
        if ($maxValue <= 0.0) {
            return 1.0;
        }

        $rawStep = $maxValue / 4;
        $magnitude = 10 ** floor(log10($rawStep));
        $normalized = $rawStep / $magnitude;

        foreach ([1, 2, 2.5, 5, 10] as $candidate) {
            if ($normalized <= $candidate) {
                return $candidate * $magnitude * 4;
            }
        }

        return 10 * $magnitude * 4;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildUpcomingEvent(string $province, ?string $district = null): ?array
    {
        $query = Booking::query()
            ->join('vendors', 'vendors.id', '=', 'bookings.vendor_id')
            ->whereNotIn('bookings.status', [
                Booking::STATUS_CANCELLED,
                Booking::STATUS_REJECTED,
            ])
            ->whereDate('bookings.event_date', '>=', $this->reportingNow()->toDateString());

        $this->applyRegionFilter($query, $province, $district);

        $row = (clone $query)
            ->selectRaw('bookings.event_date as event_date, COUNT(bookings.id) as booking_count, SUM(bookings.total_amount) as total_value')
            ->groupBy('bookings.event_date')
            ->orderByDesc('booking_count')
            ->orderByDesc('total_value')
            ->orderBy('bookings.event_date')
            ->first();

        if ($row === null) {
            return null;
        }

        $confirmedCount = (int) (clone $query)
            ->where('bookings.status', Booking::STATUS_CONFIRMED)
            ->where('bookings.event_date', $row->event_date)
            ->count('bookings.id');

        $date = Carbon::parse($row->event_date);

        return [
            'date_iso' => $date->toDateString(),
            'date_label' => $date->format('M j, Y'),
            'booking_count' => (int) $row->booking_count,
            'confirmed_count' => $confirmedCount,
            'total_value' => (float) $row->total_value,
            'value_label' => $this->formatLkrCompact((float) $row->total_value),
        ];
    }

    /**
     * @param  array<string, int|float|null>  $current
     * @return array<string, mixed>
     */
    private function buildPaymentOverview(array $current): array
    {
        $recorded = (float) $current['active_recorded_deposits'];
        $expected = (float) $current['expected_deposits'];
        $paymentsCount = (int) $current['active_payments_count'];

        $rate = $expected > 0
            ? round(($recorded / $expected) * 100, 1)
            : null;

        return [
            'recorded_deposits' => $recorded,
            'expected_deposits' => $expected,
            'payments_count' => $paymentsCount,
            'collection_rate' => $rate,
            'has_data' => $paymentsCount > 0 || $expected > 0,
            'ring_dash' => $rate !== null ? round(94.25 * (min(100, max(0, $rate)) / 100), 2) : 0.0,
        ];
    }

    /**
     * Build all category rows (canonical registry + any additional registered
     * category) with real booking value, market share, vendor supply, average
     * booking value, payout fees and previous-period growth.
     *
     * @return array<string, mixed>
     */
    private function buildMatrix(
        string $province,
        ?string $district,
        string $period,
        ?Carbon $periodStart,
        ?Carbon $periodEnd,
        ?Carbon $previousStart,
        ?Carbon $previousEnd,
        string $sort,
        string $dir,
        float $totalBookingValue,
    ): array {
        $definitions = $this->categoryDefinitions();
        $labelMap = $this->categoryLabelMap();
        $canonicalSlug = function (?string $raw) use ($labelMap): ?string {
            $clean = mb_strtolower(trim((string) $raw));
            if ($clean === '') {
                return null;
            }

            if (isset($labelMap[$clean])) {
                return $labelMap[$clean];
            }

            $normalized = VendorCategory::normalizeSlug($raw);

            return $normalized;
        };

        $bookingRows = $this->bookingQuery($province, $periodStart, $periodEnd, false, $district)
            ->selectRaw('bookings.vendor_category_snapshot as category_label, SUM(bookings.total_amount) as total_value, COUNT(bookings.id) as booking_count')
            ->groupBy('bookings.vendor_category_snapshot')
            ->get();

        $valueBySlug = [];
        $countBySlug = [];
        $unmatchedValue = 0.0;
        $unmatchedCount = 0;

        foreach ($bookingRows as $row) {
            $slug = $canonicalSlug($row->category_label);
            $value = (float) $row->total_value;
            $count = (int) $row->booking_count;

            if ($slug === null) {
                $unmatchedValue += $value;
                $unmatchedCount += $count;

                continue;
            }

            $valueBySlug[$slug] = ($valueBySlug[$slug] ?? 0.0) + $value;
            $countBySlug[$slug] = ($countBySlug[$slug] ?? 0) + $count;
        }

        $previousValueBySlug = [];
        if ($period !== 'all' && $previousStart !== null && $previousEnd !== null) {
            $previousRows = $this->bookingQuery($province, $previousStart, $previousEnd, false, $district)
                ->selectRaw('bookings.vendor_category_snapshot as category_label, SUM(bookings.total_amount) as total_value')
                ->groupBy('bookings.vendor_category_snapshot')
                ->get();

            foreach ($previousRows as $row) {
                $slug = $canonicalSlug($row->category_label);
                if ($slug === null) {
                    continue;
                }

                $previousValueBySlug[$slug] = ($previousValueBySlug[$slug] ?? 0.0) + (float) $row->total_value;
            }
        }

        $payoutRows = $this->payoutQuery($province, $periodStart, $periodEnd, $district)
            ->selectRaw('vendors.category as vendor_category, SUM(vendor_payouts.platform_fee) as fee_total')
            ->groupBy('vendors.category')
            ->get();

        $feesBySlug = [];
        foreach ($payoutRows as $row) {
            $slug = $canonicalSlug($row->vendor_category);
            if ($slug === null) {
                continue;
            }

            $feesBySlug[$slug] = ($feesBySlug[$slug] ?? 0.0) + (float) $row->fee_total;
        }

        if ($province === 'all' && $district === null) {
            $vendorCounts = VendorCategory::vendorCountsByCanonicalSlug(true);
        } else {
            $vendorCounts = [];
            $scopedVendorQuery = Vendor::query()->approved();
            $this->applyRegionFilter($scopedVendorQuery, $province, $district, 'vendors.location');

            $scopedVendorRows = $scopedVendorQuery
                ->selectRaw('vendors.category as vendor_category, COUNT(*) as total')
                ->groupBy('vendors.category')
                ->pluck('total', 'vendor_category');

            foreach ($scopedVendorRows as $rawCategory => $count) {
                $slug = $canonicalSlug((string) $rawCategory);
                if ($slug === null) {
                    continue;
                }

                $vendorCounts[$slug] = ($vendorCounts[$slug] ?? 0) + (int) $count;
            }
        }

        $rows = [];
        foreach ($definitions as $index => $definition) {
            $slug = $definition['slug'];
            $value = $valueBySlug[$slug] ?? 0.0;
            $count = $countBySlug[$slug] ?? 0;
            $palette = self::CATEGORY_PALETTE[$index % count(self::CATEGORY_PALETTE)];

            $share = $value > 0.0 && $totalBookingValue > 0.0
                ? round(($value / $totalBookingValue) * 100, 1)
                : null;
            $avg = $value > 0.0 && $count > 0 ? $value / $count : null;

            $growth = null;
            if ($period !== 'all' && array_key_exists($slug, $previousValueBySlug)) {
                $previousValue = (float) $previousValueBySlug[$slug];
                if ($previousValue > 0.0) {
                    $growth = round((($value - $previousValue) / $previousValue) * 100, 1);
                }
            }

            $rows[] = [
                'slug' => $slug,
                'name' => $definition['name'],
                'description' => $definition['description'],
                'icon' => $definition['icon'],
                'tile' => $palette['tile'],
                'bar' => $palette['bar'],
                'value' => $value,
                'value_label' => $value > 0.0 ? $this->formatLkrCompact($value) : null,
                'has_value' => $value > 0.0,
                'bookings' => $count,
                'share' => $share,
                'share_label' => $share === null ? null : number_format($share, 1).'%',
                'share_bar' => $share === null ? 0.0 : min(100, max(4, $share * 2.2)),
                'vendors' => (int) ($vendorCounts[$slug] ?? 0),
                'avg' => $avg,
                'avg_label' => $avg === null ? null : 'LKR '.number_format($avg, 0),
                'fees' => array_key_exists($slug, $feesBySlug) ? $feesBySlug[$slug] : null,
                'fees_label' => array_key_exists($slug, $feesBySlug)
                    ? $this->formatLkrCompact((float) $feesBySlug[$slug])
                    : null,
                'growth' => $growth,
                'growth_label' => $growth === null
                    ? null
                    : (($growth >= 0 ? '+' : '').number_format($growth, 1).'%'),
            ];
        }

        if ($unmatchedValue > 0.0 || $unmatchedCount > 0) {
            $palette = self::CATEGORY_PALETTE[count($rows) % count(self::CATEGORY_PALETTE)];
            $share = $totalBookingValue > 0.0 ? round(($unmatchedValue / $totalBookingValue) * 100, 1) : null;
            $rows[] = [
                'slug' => '_uncategorised',
                'name' => 'Uncategorised',
                'description' => 'Bookings whose category snapshot does not map to a registered category',
                'icon' => 'shapes',
                'tile' => $palette['tile'],
                'bar' => $palette['bar'],
                'value' => $unmatchedValue,
                'value_label' => $unmatchedValue > 0.0 ? $this->formatLkrCompact($unmatchedValue) : null,
                'has_value' => $unmatchedValue > 0.0,
                'bookings' => $unmatchedCount,
                'share' => $share,
                'share_label' => $share === null ? null : number_format($share, 1).'%',
                'share_bar' => $share === null ? 0.0 : min(100, max(4, $share * 2.2)),
                'vendors' => 0,
                'avg' => $unmatchedValue > 0.0 && $unmatchedCount > 0 ? $unmatchedValue / $unmatchedCount : null,
                'avg_label' => $unmatchedValue > 0.0 && $unmatchedCount > 0
                    ? 'LKR '.number_format($unmatchedValue / $unmatchedCount, 0)
                    : null,
                'fees' => null,
                'fees_label' => null,
                'growth' => null,
                'growth_label' => null,
            ];
        }

        $sortKey = $this->matrixSortKey($sort);
        $direction = $dir === 'asc' ? 1 : -1;

        usort($rows, function (array $a, array $b) use ($sortKey, $direction): int {
            $av = $a[$sortKey] ?? null;
            $bv = $b[$sortKey] ?? null;

            $aNull = $av === null;
            $bNull = $bv === null;

            if ($aNull && $bNull) {
                return strcasecmp($a['name'], $b['name']);
            }

            if ($aNull) {
                return 1;
            }

            if ($bNull) {
                return -1;
            }

            if ($av == $bv) {
                return strcasecmp($a['name'], $b['name']);
            }

            return ($av <=> $bv) * $direction;
        });

        return [
            'rows' => $rows,
            'count' => count($rows),
            'total_value_label' => $this->formatLkr($totalBookingValue),
            'growth_available' => $period !== 'all',
            'sort_links' => $this->matrixSortLinks($period, $province, $sort, $dir, $district),
            'sort' => $sort,
            'dir' => $dir,
        ];
    }

    private function matrixSortKey(string $sort): string
    {
        return match ($sort) {
            'share' => 'share',
            'vendors' => 'vendors',
            'avg' => 'avg',
            'fees' => 'fees',
            'growth' => 'growth',
            default => 'value',
        };
    }

    /**
     * @return array<string, string>
     */
    private function matrixSortLinks(string $period, string $province, string $sort, string $dir, ?string $district = null): array
    {
        $links = [];

        foreach (array_keys(self::MATRIX_SORTS) as $key) {
            $nextDir = ($sort === $key && $dir === 'desc') ? 'asc' : 'desc';
            $params = $this->queryParams($period, $province, $key, $nextDir, true, $district);
            $links[$key] = route('admin.analytics', $params);
        }

        return $links;
    }

    /**
     * @return list<array{slug: string, name: string, description: string, icon: string}>
     */
    private function categoryDefinitions(): array
    {
        $definitions = [];

        if (VendorCategory::tableReady()) {
            foreach (VendorCategory::allRows() as $row) {
                $description = trim((string) ($row->description ?? ''));
                if ($description === '') {
                    $classification = VendorCategory::CLASSIFICATIONS[$row->classification]['label'] ?? null;
                    $description = $classification !== null
                        ? $classification.' category'
                        : 'Wedding service category';
                }

                $icon = is_string($row->icon) && $row->icon !== '' ? $row->icon : 'shapes';

                $definitions[] = [
                    'slug' => $row->slug,
                    'name' => $row->name,
                    'description' => $description,
                    'icon' => $icon,
                ];
            }
        }

        $existingSlugs = array_column($definitions, 'slug');

        foreach (Vendor::CLASSIFICATIONS as $group) {
            foreach ($group['categories'] as $slug => $label) {
                if (in_array($slug, $existingSlugs, true)) {
                    continue;
                }

                $directory = Vendor::DIRECTORY_CATEGORIES[$slug] ?? null;
                $definitions[] = [
                    'slug' => $slug,
                    'name' => $label,
                    'description' => $group['label'].' category',
                    'icon' => $directory['icon'] ?? 'shapes',
                ];
            }
        }

        return $definitions;
    }

    /**
     * Lower-cased labels/slugs/aliases mapped to canonical category slugs.
     *
     * @return array<string, string>
     */
    private function categoryLabelMap(): array
    {
        $map = [];

        if (VendorCategory::tableReady()) {
            foreach (VendorCategory::allRows() as $row) {
                $map[mb_strtolower(trim($row->name))] = $row->slug;
                $map[mb_strtolower(trim($row->slug))] = $row->slug;
            }
        }

        foreach (Vendor::legacyCategoryLabels() as $slug => $label) {
            $map[mb_strtolower(trim($label))] = $slug;
            $map[mb_strtolower(trim($slug))] = $slug;
        }

        foreach (Vendor::DIRECTORY_CATEGORIES as $slug => $meta) {
            $map[mb_strtolower(trim($meta['label']))] = $slug;
            $map[mb_strtolower(trim($slug))] = $slug;
        }

        foreach (Vendor::CATEGORY_ALIASES as $alias => $target) {
            $map[mb_strtolower(trim($alias))] = $target;
        }

        return $map;
    }

    /**
     * Aggregate booking value by province (or by district when a province
     * filter is active) using vendor locations.
     *
     * @return array<string, mixed>
     */
    private function buildRegions(
        string $province,
        ?string $district,
        string $period,
        string $sort,
        string $dir,
        Builder $regionBookingQuery,
    ): array {
        $locationRows = (clone $regionBookingQuery)
            ->selectRaw('vendors.location as location_key, COUNT(bookings.id) as booking_count, SUM(bookings.total_amount) as total_value')
            ->groupBy('vendors.location')
            ->get();

        $regionTotalBookingValue = (float) $locationRows->sum('total_value');

        $buckets = [];
        foreach ($locationRows as $row) {
            $rawLocation = trim((string) ($row->location_key ?? ''));
            $normDistrict = SriLankanRegions::normalizeDistrict($rawLocation);
            $provinceKey = $normDistrict !== null
                ? (SriLankanRegions::DISTRICT_TO_PROVINCE[$normDistrict] ?? null)
                : null;

            if ($province === 'all') {
                $key = $provinceKey ?? 'unassigned';
                $label = $provinceKey !== null
                    ? (SriLankanRegions::PROVINCES[$provinceKey] ?? 'Unassigned')
                    : 'Islandwide / Unassigned';
                $area = $provinceKey !== null ? $label : 'Coverage not district-tagged';
                if (! isset($buckets[$key])) {
                    $buckets[$key] = [
                        'key' => $key,
                        'area' => $area,
                        'districts' => [],
                        'value' => 0.0,
                        'count' => 0,
                    ];
                }
                if ($normDistrict !== null) {
                    $buckets[$key]['districts'][$normDistrict] = SriLankanRegions::DISTRICTS[$normDistrict] ?? $normDistrict;
                }
                $buckets[$key]['value'] += (float) $row->total_value;
                $buckets[$key]['count'] += (int) $row->booking_count;
            } else {
                if ($normDistrict === null) {
                    continue;
                }
                $key = $normDistrict;
                if (! isset($buckets[$key])) {
                    $buckets[$key] = [
                        'key' => $key,
                        'area' => SriLankanRegions::PROVINCES[$province] ?? 'Province',
                        'districts' => [$normDistrict => SriLankanRegions::DISTRICTS[$normDistrict] ?? $normDistrict],
                        'value' => 0.0,
                        'count' => 0,
                    ];
                }
                $buckets[$key]['value'] += (float) $row->total_value;
                $buckets[$key]['count'] += (int) $row->booking_count;
            }
        }

        $approvedVendorLocations = Vendor::query()->approved()->pluck('location');
        $vendorCountsByProvince = [];
        $vendorCountsByDistrict = [];
        $districtCoverage = [];
        $unassignedVendorCount = 0;
        $scopeDistricts = $province === 'all'
            ? array_keys(SriLankanRegions::DISTRICTS)
            : array_keys(array_filter(
                SriLankanRegions::DISTRICT_TO_PROVINCE,
                static fn (string $provinceKey): bool => $provinceKey === $province,
            ));

        foreach ($approvedVendorLocations as $rawLocation) {
            $normDistrict = SriLankanRegions::normalizeDistrict((string) $rawLocation);
            if ($normDistrict === null) {
                $unassignedVendorCount++;
                if ($province === 'all') {
                    $vendorCountsByProvince['unassigned'] = ($vendorCountsByProvince['unassigned'] ?? 0) + 1;
                }

                continue;
            }

            $regionProvince = SriLankanRegions::DISTRICT_TO_PROVINCE[$normDistrict] ?? null;
            if ($province !== 'all' && $regionProvince !== $province) {
                continue;
            }

            $districtCoverage[$normDistrict] = true;
            $vendorCountsByDistrict[$normDistrict] = ($vendorCountsByDistrict[$normDistrict] ?? 0) + 1;
            if ($regionProvince !== null) {
                $vendorCountsByProvince[$regionProvince] = ($vendorCountsByProvince[$regionProvince] ?? 0) + 1;
            }
        }

        $cards = [];
        foreach ($buckets as $bucket) {
            $value = (float) $bucket['value'];
            $count = (int) $bucket['count'];
            $vendorCount = $bucket['key'] === 'unassigned'
                ? $unassignedVendorCount
                : ($province === 'all'
                    ? (int) ($vendorCountsByProvince[$bucket['key']] ?? 0)
                    : (int) ($vendorCountsByDistrict[$bucket['key']] ?? 0));

            $districtNames = array_values($bucket['districts']);
            if ($province === 'all') {
                $name = $districtNames === []
                    ? 'Coverage not district-tagged'
                    : implode(' · ', array_slice($districtNames, 0, 3)).(count($districtNames) > 3 ? ' +'.(count($districtNames) - 3) : '');
            } else {
                $name = $districtNames[0] ?? $bucket['key'];
            }

            $share = $regionTotalBookingValue > 0.0 ? round(($value / $regionTotalBookingValue) * 100, 1) : 0.0;
            $vendorDescription = $bucket['key'] === 'unassigned'
                ? number_format($vendorCount).' approved vendor'.($vendorCount === 1 ? '' : 's').' with islandwide or untagged locations'
                : number_format($vendorCount).' approved vendor'.($vendorCount === 1 ? '' : 's').' based here';

            $isSelected = $province !== 'all' && $district === $bucket['key'];
            $href = null;
            if ($province === 'all' && $bucket['key'] !== 'unassigned') {
                $href = route('admin.analytics', $this->queryParams($period, $bucket['key'], $sort, $dir, true, null));
            } elseif ($province !== 'all') {
                $nextDistrict = $isSelected ? null : $bucket['key'];
                $href = route('admin.analytics', $this->queryParams($period, $province, $sort, $dir, true, $nextDistrict));
            }

            $cards[] = [
                'key' => $bucket['key'],
                'area' => $bucket['area'],
                'name' => $name,
                'tag' => 'Active Region',
                'value' => $value,
                'gmv_label' => $this->formatLkrCompact($value),
                'bookings_label' => number_format($count).' booking'.($count === 1 ? '' : 's'),
                'description' => number_format($share, 1).'% of booking value · '.$vendorDescription,
                'avg_label' => 'Avg Booking: '.($count > 0 ? $this->formatLkrCompact($value / $count) : '—'),
                'share_pct' => $share,
                'href' => $href,
                'is_selected' => $isSelected,
            ];
        }

        usort($cards, function (array $a, array $b): int {
            if ($a['value'] !== $b['value']) {
                return $b['value'] <=> $a['value'];
            }

            return strcasecmp($a['name'], $b['name']);
        });

        $initialLimit = 4;
        $selectedIndex = null;
        foreach ($cards as $index => &$card) {
            if ($card['is_selected']) {
                $selectedIndex = $index;
            }
            $card['tag'] = $card['is_selected']
                ? 'Selected District'
                : ($index === 0 ? 'Highest Booking Value' : 'Active Region');
            $card['tag_classes'] = match ($index % 3) {
                0 => 'bg-wine-dark text-white',
                1 => 'bg-[#735a22] text-white',
                default => 'bg-[#fbeeee] text-ink',
            };
            $card['gradient'] = match ($index % 4) {
                0 => 'from-[#8c6b4a] to-[#3a2a22]',
                1 => 'from-[#d9a273] to-[#6b4a3a]',
                2 => 'from-[#8fa58a] to-[#3f5a45]',
                default => 'from-[#b98a5a] to-[#4a3a2a]',
            };
        }
        unset($card);

        $scopedVendorCount = $province === 'all'
            ? $approvedVendorLocations->count()
            : array_sum($vendorCountsByDistrict);

        $totalCount = count($cards);

        return [
            'cards' => $cards,
            'initial_limit' => $initialLimit,
            'total_count' => $totalCount,
            'has_more' => $totalCount > $initialLimit,
            'hidden_count' => max(0, $totalCount - $initialLimit),
            'default_expanded' => $selectedIndex !== null && $selectedIndex >= $initialLimit,
            'selected_district' => $district,
            'selected_label' => $district !== null ? (SriLankanRegions::DISTRICTS[$district] ?? null) : null,
            'clear_href' => $district !== null
                ? route('admin.analytics', $this->queryParams($period, $province, $sort, $dir, true, null))
                : null,
            'mode' => $province === 'all' ? 'province' : 'district',
            'coverage' => [
                'district_count' => count($districtCoverage),
                'total_districts' => count($scopeDistricts),
                'approved_vendors' => $scopedVendorCount,
                'has_unassigned' => $unassignedVendorCount > 0,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $coupleStats
     * @return array<string, mixed>
     */
    private function buildFunnel(
        string $province,
        ?string $district,
        ?Carbon $periodStart,
        ?Carbon $periodEnd,
        string $periodLabel,
        int $registeredCouples,
        Builder $inquiryQuery,
    ): array {
        $inquiryCount = (int) (clone $inquiryQuery)->count('vendor_inquiries.id');
        $allBookingsQuery = $this->bookingQuery($province, $periodStart, $periodEnd, true, $district);
        $requests = (int) (clone $allBookingsQuery)->count('bookings.id');
        $deposits = (int) (clone $allBookingsQuery)
            ->whereIn('bookings.status', [Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
            ->count('bookings.id');
        $confirmed = (int) (clone $allBookingsQuery)
            ->where('bookings.status', Booking::STATUS_CONFIRMED)
            ->count('bookings.id');

        $stageDefs = [];
        if ($province === 'all') {
            $stageDefs[] = ['label' => 'Registered Couples', 'note' => 'Platform-wide couple accounts created in this period (accounts have no location field)', 'count' => $registeredCouples, 'bar' => 'bg-wine-dark'];
        }
        $stageDefs[] = ['label' => 'Vendor Inquiries', 'note' => 'Vendor inquiries submitted in scope', 'count' => $inquiryCount, 'bar' => 'bg-wine'];
        $stageDefs[] = ['label' => 'Booking Requests', 'note' => 'All booking requests in scope, including cancelled and rejected', 'count' => $requests, 'bar' => 'bg-[#735a22]'];
        $stageDefs[] = ['label' => 'Deposit Paid', 'note' => 'Bookings with a deposit-paid workflow status', 'count' => $deposits, 'bar' => 'bg-[#e5c383]'];
        $stageDefs[] = ['label' => 'Confirmed by Vendor', 'note' => 'Deposit-paid bookings confirmed by the vendor', 'count' => $confirmed, 'bar' => 'bg-wine-dark'];

        $maxCount = max(1, ...array_column($stageDefs, 'count'));

        $stages = [];
        $largestDrop = null;
        foreach ($stageDefs as $index => $stage) {
            $count = (int) $stage['count'];
            $previousCount = $index > 0 ? (int) $stageDefs[$index - 1]['count'] : null;

            $changeLabel = null;
            $changeTone = 'text-muted';
            if ($previousCount !== null) {
                if ($previousCount > 0 && $count < $previousCount) {
                    $dropPct = round((($previousCount - $count) / $previousCount) * 100, 1);
                    $changeLabel = '−'.number_format($dropPct, 1).'% drop';
                    if ($largestDrop === null || ($previousCount - $count) > $largestDrop['amount']) {
                        $largestDrop = [
                            'amount' => $previousCount - $count,
                            'label' => $stageDefs[$index - 1]['label'].' → '.$stage['label'],
                            'count' => $previousCount - $count,
                        ];
                    }
                } elseif ($count > $previousCount && $previousCount > 0) {
                    $growthPct = round((($count - $previousCount) / $previousCount) * 100, 1);
                    $changeLabel = '+'.number_format($growthPct, 1).'% growth';
                    $changeTone = 'text-[#2f7a4b]';
                } elseif ($previousCount === 0 && $count === 0) {
                    $changeLabel = 'No records';
                } elseif ($count === $previousCount) {
                    $changeLabel = 'No change';
                }
            }

            $stages[] = [
                'number' => $index + 1,
                'label' => $stage['label'],
                'note' => $stage['note'],
                'count' => $count,
                'value_label' => number_format($count),
                'change_label' => $changeLabel,
                'change_tone' => $changeTone,
                'bar_percent' => $maxCount > 0 ? round(($count / $maxCount) * 100, 1) : 0.0,
                'bar_class' => $stage['bar'],
            ];
        }

        $dropSummary = $largestDrop === null
            ? 'No stage-to-stage decrease in this selection.'
            : 'Largest step-down: '.$largestDrop['label'].' (−'.number_format($largestDrop['count']).').';

        $scopeLabel = $district !== null
            ? (SriLankanRegions::DISTRICTS[$district] ?? $this->provinceLabel($province))
            : $this->provinceLabel($province);

        return [
            'period_label' => $periodLabel,
            'subtitle' => $province === 'all'
                ? 'Independent stage record counts across all provinces; stage changes compare aggregate totals, not a deduplicated cohort.'
                : 'Vendor inquiry-to-confirmation record counts for '.$scopeLabel.'. Couple registration is platform-wide and appears in the KPI cards above.',
            'stages' => $stages,
            'drop_summary' => $dropSummary,
            'bars_note' => 'Bars scale to the largest stage count. Stages are independent records in scope.',
        ];
    }

    /**
     * @param  array<string, int|float|null>  $current
     * @return array<string, mixed>
     */
    private function buildFinancialOverview(array $current, string $periodLabel, string $provinceLabel): array
    {
        $payoutsCount = (int) $current['payouts_count'];
        $settled = (int) $current['settled_payouts_count'];
        $processing = (int) $current['processing_payouts_count'];

        return [
            'scope_label' => $periodLabel.' · '.$provinceLabel,
            'items' => [
                [
                    'icon' => 'wallet',
                    'title' => 'Recorded Booking Value',
                    'subtitle' => (int) $current['active_count'].' active booking'.((int) $current['active_count'] === 1 ? '' : 's').' · '.(int) $current['closed_count'].' cancelled/rejected excluded',
                    'value' => $this->formatLkrCompact((float) $current['booking_value']),
                    'tone' => 'bg-[#f3e6e3] text-wine-dark',
                ],
                [
                    'icon' => 'receipt',
                    'title' => 'Recorded Deposits',
                    'subtitle' => (int) $current['payments_count'].' deposit payment'.((int) $current['payments_count'] === 1 ? '' : 's').' logged · no live payment gateway connected',
                    'value' => $this->formatLkrCompact((float) $current['recorded_deposits']),
                    'tone' => $current['payments_count'] > 0 ? 'bg-[#e1eee6] text-[#3b7a52]' : 'bg-chip text-muted',
                ],
                [
                    'icon' => 'landmark',
                    'title' => 'Vendor Payouts Recorded',
                    'subtitle' => $payoutsCount > 0
                        ? number_format($settled).' settled · '.number_format($processing).' processing · gross '.$this->formatLkrCompact((float) $current['payouts_gross']).' · net '.$this->formatLkrCompact((float) $current['payouts_net'])
                        : 'No vendor payout records in this selection',
                    'value' => $this->formatLkrCompact((float) $current['payouts_gross']),
                    'tone' => $payoutsCount > 0 ? 'bg-gold-bg text-gold-ink' : 'bg-chip text-muted',
                ],
            ],
        ];
    }

    private function growthPercent(float $current, ?float $previous): ?float
    {
        if ($previous === null || $previous <= 0.0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function signedPercent(?float $value): string
    {
        if ($value === null) {
            return '—';
        }

        return ($value > 0 ? '+' : '').number_format($value, 1).'%';
    }

    private function signedPoints(float $value): string
    {
        return ($value > 0 ? '+' : '').number_format($value, 1).' pts';
    }

    private function sharePercent(float $part, float $total): string
    {
        if ($total <= 0.0) {
            return '0.0%';
        }

        return number_format(($part / $total) * 100, 1).'%';
    }

    private function formatLkr(float $amount): string
    {
        return 'LKR '.number_format($amount, 2);
    }

    private function formatLkrCompact(float $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $abs = abs($amount);

        if ($abs >= 1_000_000_000) {
            return $sign.'LKR '.number_format($abs / 1_000_000_000, 2).'B';
        }

        if ($abs >= 1_000_000) {
            return $sign.'LKR '.number_format($abs / 1_000_000, 2).'M';
        }

        if ($abs >= 10_000) {
            return $sign.'LKR '.number_format($abs / 1_000, 0).'K';
        }

        if ($abs >= 1_000) {
            return $sign.'LKR '.number_format($abs / 1_000, 1).'K';
        }

        return $sign.'LKR '.number_format($abs, 2);
    }

    private function formatCompactNumber(float $amount): string
    {
        $abs = abs($amount);

        if ($abs >= 1_000_000_000) {
            return number_format($abs / 1_000_000_000, 1).'B';
        }

        if ($abs >= 1_000_000) {
            return rtrim(rtrim(number_format($abs / 1_000_000, 2), '0'), '.').'M';
        }

        if ($abs >= 1_000) {
            return rtrim(rtrim(number_format($abs / 1_000, 1), '0'), '.').'K';
        }

        return number_format($abs, 0);
    }

    private function provinceLabel(string $province): string
    {
        return SriLankanRegions::PROVINCES[$province] ?? 'All Provinces';
    }
}
