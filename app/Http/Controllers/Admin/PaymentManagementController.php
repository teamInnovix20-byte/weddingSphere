<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingOversight;
use App\Models\BookingPayment;
use App\Models\User;
use App\Services\AdminFinanceService;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Payment Management ledger reading strictly from the authoritative
 * PR #61 `booking_payments`, `bookings`, and `booking_oversights` tables.
 *
 * No live payment gateway, escrow vault, or bank wire integration is connected.
 */
class PaymentManagementController extends Controller
{
    private const MAX_SEARCH_LENGTH = 120;

    private const EXPORT_CHUNK_SIZE = 200;

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    /**
     * @var list<string>
     */
    private const ALLOWED_TABS = [
        'all',
        'bank_transfer',
        'card_demo',
        'qr_demo',
        'flagged',
    ];

    /**
     * @var array<string, string>
     */
    private const SORT_OPTIONS = [
        'newest' => 'Newest recorded',
        'oldest' => 'Oldest recorded',
        'amount_desc' => 'Amount (high to low)',
        'amount_asc' => 'Amount (low to high)',
    ];

    /**
     * @var list<string>
     */
    private const CSV_HEADERS = [
        'Transaction Reference',
        'Invoice Reference',
        'Booking Reference',
        'Paid At',
        'Couple / Payer Name',
        'Payer Email',
        'Vendor',
        'Payment Method',
        'Payment Status',
        'Currency',
        'Deposit Recorded',
        'Booking Total',
        'Remaining Balance',
        'Booking Status',
        'Oversight Flagged',
    ];

    public function index(Request $request): View
    {
        $filters = $this->filtersFrom($request);
        $dateRangeError = null;

        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $dateRangeError = 'The "From" date cannot be after the "To" date. Showing results without date filtering.';
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $totalCount = BookingPayment::query()->count();
        $totalAmount = (float) BookingPayment::query()->sum('amount');

        $monthCount = BookingPayment::query()
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->count();
        $monthAmount = (float) BookingPayment::query()
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $awaitingBookings = Booking::query()
            ->where('status', Booking::STATUS_ACCEPTED)
            ->where('payment_status', Booking::PAYMENT_UNPAID);
        $awaitingCount = (clone $awaitingBookings)->count();
        $awaitingExpectedAmount = (float) (clone $awaitingBookings)->sum('deposit_amount');

        $flaggedPaymentsCount = BookingPayment::query()
            ->whereIn('booking_id', BookingOversight::query()->where('is_flagged', true)->select('booking_id'))
            ->count();

        $methodRows = BookingPayment::query()
            ->select('method', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(amount) as total_amount'))
            ->groupBy('method')
            ->get()
            ->keyBy('method');

        $methodSummary = [];
        foreach (BookingPayment::METHODS as $methodKey => $meta) {
            $row = $methodRows->get($methodKey);
            $methodSummary[$methodKey] = [
                'label' => $meta['label'],
                'tag' => $meta['tag'],
                'sub' => $meta['sub'],
                'icon' => $meta['icon'],
                'count' => (int) ($row->total_count ?? 0),
                'amount' => (float) ($row->total_amount ?? 0),
            ];
        }

        $tabCounts = [
            'all' => $totalCount,
            'bank_transfer' => $methodSummary['bank_transfer']['count'] ?? 0,
            'card_demo' => $methodSummary['card_demo']['count'] ?? 0,
            'qr_demo' => $methodSummary['qr_demo']['count'] ?? 0,
            'flagged' => $flaggedPaymentsCount,
        ];

        $payments = $this->filteredQuery($filters)
            ->with([
                'booking:id,reference_code,user_id,vendor_id,vendor_name_snapshot,vendor_category_snapshot,package_name_snapshot,customer_name,total_amount,deposit_amount,balance_amount,currency,status,payment_status,event_date',
            ])
            ->paginate($filters['per_page'])
            ->withPath($request->url())
            ->appends($this->paginationQuery($filters));

        $pageBookingIds = $payments->getCollection()->pluck('booking_id')->filter()->unique()->all();
        $flaggedOversights = $pageBookingIds === []
            ? collect()
            : BookingOversight::query()
                ->whereIn('booking_id', $pageBookingIds)
                ->where('is_flagged', true)
                ->get(['booking_id', 'is_flagged', 'flag_category', 'flagged_at'])
                ->keyBy('booking_id');

        $bookingStatusOptions = collect(Booking::STATUS_META)
            ->mapWithKeys(fn (array $meta, string $key): array => [$key => $meta['label']])
            ->all();

        return view('admin.payments.index', [
            'payments' => $payments,
            'flaggedOversights' => $flaggedOversights,
            'filters' => $filters,
            'dateRangeError' => $dateRangeError,
            'kpis' => [
                'total_count' => $totalCount,
                'total_amount' => $totalAmount,
                'month_count' => $monthCount,
                'month_amount' => $monthAmount,
                'awaiting_count' => $awaitingCount,
                'awaiting_expected' => $awaitingExpectedAmount,
                'flagged_count' => $flaggedPaymentsCount,
            ],
            'tabCounts' => $tabCounts,
            'methodSummary' => $methodSummary,
            'methods' => BookingPayment::METHODS,
            'bookingStatusOptions' => $bookingStatusOptions,
            'sortOptions' => self::SORT_OPTIONS,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'exportQuery' => $this->exportQuery($filters),
            'hasActiveFilters' => $this->hasActiveFilters($filters),
        ]);
    }

    public function show(BookingPayment $payment): View
    {
        $payment->load([
            'booking.vendor:id,business_name,slug,category,location,user_id',
            'user:id,name,email,phone',
        ]);

        $booking = $payment->booking;
        $oversight = $booking !== null
            ? BookingOversight::query()
                ->with('flaggedBy:id,name')
                ->where('booking_id', $booking->id)
                ->first()
            : null;

        return view('admin.payments.show', [
            'payment' => $payment,
            'booking' => $booking,
            'oversight' => $oversight,
        ]);
    }

    public function exportCsv(Request $request, AuditLogger $auditLogger): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $filters = $this->filtersFrom($request);
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        $matchedCount = $this->filteredQuery($filters, applySort: false)->count();

        $auditLogger->record([
            'domain' => 'esc',
            'severity' => 'info',
            'action' => 'payment.ledger_exported',
            'title' => 'Payment ledger CSV exported',
            'summary' => sprintf('Exported %d recorded booking payment row(s) as CSV.', $matchedCount),
            'subject_type' => BookingPayment::class,
            'subject_id' => null,
            'subject_label' => 'Payment Management Export',
            'metadata' => [
                'row_count' => $matchedCount,
                'tab' => $filters['tab'],
                'method' => $filters['method'],
                'booking_status' => $filters['booking_status'],
                'has_search' => $filters['q'] !== '',
                'has_date_range' => $filters['date_from'] !== '' || $filters['date_to'] !== '',
            ],
        ], $actor);

        $filename = 'weddingsphere-payments-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::CSV_HEADERS, ',', '"', '');

            $this->filteredQuery($filters, applySort: false)
                ->with(['booking:id,reference_code,vendor_name_snapshot,customer_name,total_amount,balance_amount,status'])
                ->chunkById(self::EXPORT_CHUNK_SIZE, function (Collection $chunk) use ($handle): void {
                    $bookingIds = $chunk->pluck('booking_id')->filter()->unique()->all();
                    $flaggedIds = $bookingIds === []
                        ? []
                        : BookingOversight::query()
                            ->whereIn('booking_id', $bookingIds)
                            ->where('is_flagged', true)
                            ->pluck('booking_id')
                            ->all();
                    $flaggedLookup = array_flip($flaggedIds);

                    foreach ($chunk as $payment) {
                        $booking = $payment->booking;
                        $bookingStatusLabel = $booking !== null
                            ? (Booking::STATUS_META[$booking->status]['label'] ?? ucfirst(str_replace('_', ' ', (string) $booking->status)))
                            : '';

                        fputcsv($handle, array_map([AdminFinanceService::class, 'csvSafe'], [
                            $payment->transaction_reference,
                            $payment->invoice_number,
                            $booking?->reference_code ?? '',
                            $payment->paid_at?->timezone('Asia/Colombo')->format('Y-m-d H:i') ?? '',
                            $payment->payer_name,
                            $payment->payer_email,
                            $booking?->vendor_name_snapshot ?? '',
                            $payment->methodLabel(),
                            $payment->statusLabel(),
                            $payment->currency,
                            number_format((float) $payment->amount, 2, '.', ''),
                            $booking !== null ? number_format((float) $booking->total_amount, 2, '.', '') : '0.00',
                            $booking !== null ? number_format((float) $booking->balance_amount, 2, '.', '') : '0.00',
                            $bookingStatusLabel,
                            isset($flaggedLookup[$payment->booking_id]) ? 'Yes' : 'No',
                        ]), ',', '"', '');
                    }
                }, 'booking_payments.id', 'id');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters, bool $applySort = true): Builder
    {
        $query = BookingPayment::query();

        $tab = (string) $filters['tab'];
        if (in_array($tab, ['bank_transfer', 'card_demo', 'qr_demo'], true)) {
            $query->where('booking_payments.method', $tab);
        } elseif ($tab === 'flagged') {
            $query->whereIn('booking_payments.booking_id', BookingOversight::query()->where('is_flagged', true)->select('booking_id'));
        }

        if ($filters['method'] !== 'all' && array_key_exists($filters['method'], BookingPayment::METHODS)) {
            $query->where('booking_payments.method', $filters['method']);
        }

        if ($filters['booking_status'] !== 'all' && array_key_exists($filters['booking_status'], Booking::STATUS_META)) {
            $status = $filters['booking_status'];
            $query->whereHas('booking', fn (Builder $q) => $q->where('status', $status));
        }

        if ($filters['date_from'] !== '') {
            $query->where('booking_payments.paid_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if ($filters['date_to'] !== '') {
            $query->where('booking_payments.paid_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        $q = (string) $filters['q'];
        if ($q !== '') {
            $needle = '%'.mb_strtolower($q).'%';
            $query->where(function (Builder $sub) use ($needle): void {
                $sub->whereRaw('LOWER(booking_payments.transaction_reference) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(booking_payments.invoice_number) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(booking_payments.payer_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(booking_payments.payer_email) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(booking_payments.payer_reference, '')) LIKE ?", [$needle])
                    ->orWhereHas('booking', function (Builder $bq) use ($needle): void {
                        $bq->whereRaw('LOWER(bookings.reference_code) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(bookings.vendor_name_snapshot) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(bookings.customer_name) LIKE ?', [$needle]);
                    });
            });
        }

        if ($applySort) {
            match ($filters['sort']) {
                'oldest' => $query->orderBy('booking_payments.paid_at')->orderBy('booking_payments.id'),
                'amount_desc' => $query->orderByDesc('booking_payments.amount')->orderByDesc('booking_payments.id'),
                'amount_asc' => $query->orderBy('booking_payments.amount')->orderByDesc('booking_payments.id'),
                default => $query->orderByDesc('booking_payments.paid_at')->orderByDesc('booking_payments.id'),
            };
        }

        return $query;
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

        $tab = (string) $request->query('tab', 'all');
        if (! in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'all';
        }

        $method = (string) $request->query('method', 'all');
        if ($method !== 'all' && ! array_key_exists($method, BookingPayment::METHODS)) {
            $method = 'all';
        }

        $bookingStatus = (string) $request->query('booking_status', 'all');
        if ($bookingStatus !== 'all' && ! array_key_exists($bookingStatus, Booking::STATUS_META)) {
            $bookingStatus = 'all';
        }

        $sort = (string) $request->query('sort', 'newest');
        if (! array_key_exists($sort, self::SORT_OPTIONS)) {
            $sort = 'newest';
        }

        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 15;
        }

        $dateFrom = $this->validDate($request->query('date_from'));
        $dateTo = $this->validDate($request->query('date_to'));

        return [
            'q' => $q,
            'tab' => $tab,
            'method' => $method,
            'booking_status' => $bookingStatus,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'sort' => $sort,
            'per_page' => $perPage,
        ];
    }

    private function validDate(mixed $raw): string
    {
        if (! is_string($raw)) {
            return '';
        }

        $trimmed = trim($raw);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return '';
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);

            return $parsed !== false && $parsed->format('Y-m-d') === $trimmed ? $trimmed : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function exportQuery(array $filters): array
    {
        return array_filter([
            'q' => $filters['q'] !== '' ? $filters['q'] : null,
            'tab' => $filters['tab'] !== 'all' ? $filters['tab'] : null,
            'method' => $filters['method'] !== 'all' ? $filters['method'] : null,
            'booking_status' => $filters['booking_status'] !== 'all' ? $filters['booking_status'] : null,
            'date_from' => $filters['date_from'] !== '' ? $filters['date_from'] : null,
            'date_to' => $filters['date_to'] !== '' ? $filters['date_to'] : null,
            'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
        ], static fn ($value): bool => $value !== null && $value !== '');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function paginationQuery(array $filters): array
    {
        $params = $this->exportQuery($filters);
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
            || $filters['tab'] !== 'all'
            || $filters['method'] !== 'all'
            || $filters['booking_status'] !== 'all'
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';
    }
}
