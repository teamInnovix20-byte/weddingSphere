<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingOversight;
use App\Models\BookingOversightNote;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorUnavailableDate;
use App\Services\AdminBookingOversightService;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Bookings Oversight directory, booking dossier, printable deposit
 * receipt, CSV export, and safe administrative oversight controls.
 *
 * Driven strictly by the authoritative PR #61 `bookings`, `booking_payments`,
 * and `booking_status_histories` tables. Legacy `vendor_inquiries` rows are
 * never mixed into this directory.
 */
class BookingOversightController extends Controller
{
    private const MAX_SEARCH_LENGTH = 120;

    private const PRIMARY_CURRENCY = 'LKR';

    private const EXPORT_CHUNK_SIZE = 200;

    /**
     * Allowed page sizes for the bookings directory.
     *
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    /**
     * Canonical 25 official Sri Lankan districts (kept separate from the
     * legacy Vendor::LOCATIONS list).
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
     * @var list<string>
     */
    private const ALLOWED_TABS = [
        'all',
        Booking::STATUS_PENDING_APPROVAL,
        Booking::STATUS_ACCEPTED,
        Booking::STATUS_DEPOSIT_PAID,
        Booking::STATUS_CONFIRMED,
        'rejected_cancelled',
        'flagged',
    ];

    /**
     * @var array<string, string>
     */
    private const SORT_OPTIONS = [
        'newest' => 'Newest created',
        'oldest' => 'Oldest created',
        'event_asc' => 'Event date (soonest)',
        'event_desc' => 'Event date (latest)',
        'amount_desc' => 'Total value (high to low)',
        'amount_asc' => 'Total value (low to high)',
    ];

    /**
     * @var array<string, string>
     */
    private const WINDOW_OPTIONS = [
        'all' => 'All Ceremony Dates',
        'upcoming' => 'All Upcoming',
        'upcoming_30d' => 'Next 30 Days',
        'upcoming_90d' => 'Next 90 Days',
        'past' => 'Past Events',
    ];

    /**
     * @var list<string>
     */
    private const CSV_HEADERS = [
        'Booking Reference',
        'Booking Status',
        'Payment Status',
        'Oversight Flagged',
        'Event Date',
        'Event Name',
        'Venue',
        'Couple Name',
        'Couple Email',
        'Vendor Name',
        'Category',
        'District',
        'Package',
        'Add-on Count',
        'Currency',
        'Total Amount',
        'Deposit Amount',
        'Remaining Balance',
        'Invoice Number',
        'Transaction Reference',
        'Payment Method',
        'Payment Status Detail',
        'Created At',
    ];

    /**
     * Display the authoritative Admin Bookings Oversight directory with live
     * KPIs, status tabs, search, filters, sorting, and server-side pagination.
     */
    public function index(Request $request): View
    {
        $filters = $this->filtersFrom($request);
        $dateRangeError = null;
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $dateRangeError = 'The "From" ceremony date cannot be later than the "To" date.';
        }

        $base = Booking::query();

        $bookings = $this->filteredQuery(clone $base, $filters)
            ->with([
                'vendor' => fn ($query) => $query
                    ->select(['id', 'user_id', 'business_name', 'slug', 'category', 'location', 'verification_status', 'activation_status'])
                    ->withExists('application'),
                'user:id,name,email',
                'depositPayment',
            ])
            ->paginate($filters['per_page'])
            ->withQueryString();

        $bookingIds = $bookings->getCollection()->pluck('id')->all();
        $oversightsByBooking = $bookingIds === []
            ? collect()
            : BookingOversight::query()
                ->whereIn('booking_id', $bookingIds)
                ->get()
                ->keyBy('booking_id');

        $publicVisibilityByVendor = [];
        foreach ($bookings->getCollection() as $booking) {
            $vendor = $booking->vendor;
            if ($vendor !== null && ! array_key_exists($vendor->id, $publicVisibilityByVendor)) {
                $publicVisibilityByVendor[$vendor->id] = $vendor->verification_status === 'approved'
                    && ($vendor->activation_status === 'active' || ! (bool) $vendor->application_exists);
            }
        }

        $lockedDateKeys = $this->calendarLockMapFor($bookings->getCollection());

        // Live global summary metrics (never hardcoded; monetary sums scoped consistently to LKR).
        $totalCount = (clone $base)->count();
        $recentCount = (clone $base)->where('created_at', '>=', now()->subDays(7))->count();
        $activeBookingsScope = (clone $base)->whereNotIn('status', [Booking::STATUS_REJECTED, Booking::STATUS_CANCELLED]);
        $totalActiveValue = (float) (clone $activeBookingsScope)
            ->where('currency', self::PRIMARY_CURRENCY)
            ->sum('total_amount');

        $depositsRecordedSum = (float) DB::table('booking_payments')
            ->where('payment_type', 'deposit')
            ->where('currency', self::PRIMARY_CURRENCY)
            ->sum('amount');
        $depositsRecordedCount = (clone $base)
            ->where('payment_status', Booking::PAYMENT_DEPOSIT_PAID)
            ->count();
        $outstandingBalanceSum = (float) (clone $activeBookingsScope)
            ->where('currency', self::PRIMARY_CURRENCY)
            ->sum('balance_amount');

        $hasMixedCurrencies = (clone $base)
            ->where('currency', '!=', self::PRIMARY_CURRENCY)
            ->exists()
            || DB::table('booking_payments')
                ->where('payment_type', 'deposit')
                ->where('currency', '!=', self::PRIMARY_CURRENCY)
                ->exists();

        $pendingCount = (clone $base)->where('status', Booking::STATUS_PENDING_APPROVAL)->count();
        $acceptedCount = (clone $base)->where('status', Booking::STATUS_ACCEPTED)->count();
        $depositPaidCount = (clone $base)->where('status', Booking::STATUS_DEPOSIT_PAID)->count();
        $confirmedCount = (clone $base)->where('status', Booking::STATUS_CONFIRMED)->count();
        $rejectedCancelledCount = (clone $base)
            ->whereIn('status', [Booking::STATUS_REJECTED, Booking::STATUS_CANCELLED])
            ->count();
        $flaggedCount = BookingOversight::query()->where('is_flagged', true)->count();

        $summary = [
            'total' => $totalCount,
            'recent_7d' => $recentCount,
            'total_active_value' => $totalActiveValue,
            'deposits_recorded' => $depositsRecordedSum,
            'deposits_count' => $depositsRecordedCount,
            'outstanding_balance' => $outstandingBalanceSum,
            'currency' => self::PRIMARY_CURRENCY,
            'has_mixed_currencies' => $hasMixedCurrencies,
            'pending_approval' => $pendingCount,
            'awaiting_deposit' => $acceptedCount,
            'awaiting_action' => $pendingCount + $acceptedCount,
            'confirmed' => $confirmedCount,
            'flagged' => $flaggedCount,
        ];

        $tabCounts = [
            'all' => $totalCount,
            Booking::STATUS_PENDING_APPROVAL => $pendingCount,
            Booking::STATUS_ACCEPTED => $acceptedCount,
            Booking::STATUS_DEPOSIT_PAID => $depositPaidCount,
            Booking::STATUS_CONFIRMED => $confirmedCount,
            'rejected_cancelled' => $rejectedCancelledCount,
            'flagged' => $flaggedCount,
        ];

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'oversightsByBooking' => $oversightsByBooking,
            'publicVisibilityByVendor' => $publicVisibilityByVendor,
            'lockedDateKeys' => $lockedDateKeys,
            'filters' => $filters,
            'dateRangeError' => $dateRangeError,
            'summary' => $summary,
            'tabCounts' => $tabCounts,
            'categories' => VendorCategory::allLabels(),
            'districts' => self::DISTRICTS,
            'sortOptions' => self::SORT_OPTIONS,
            'windowOptions' => self::WINDOW_OPTIONS,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    /**
     * Display the full Admin booking dossier, payment record, history,
     * calendar-lock status, and private oversight controls.
     */
    public function show(Booking $booking, AdminBookingOversightService $oversightService): View
    {
        $booking->load([
            'user:id,name,email,phone,role,account_status',
            'wedding:id,user_id,title,wedding_date,venue_name,guest_count_target',
            'vendor:id,user_id,business_name,slug,category,location,island_wide,contact_email,contact_phone,verification_status,activation_status',
            'vendor.user:id,name,email,role',
            'package:id,vendor_id,name,price,pricing_unit,is_active',
            'depositPayment',
            'statusHistories' => fn ($query) => $query
                ->reorder()
                ->orderBy('created_at')
                ->orderBy('id')
                ->with('actor:id,name,role'),
        ]);

        $oversight = BookingOversight::query()
            ->with(['flaggedBy:id,name,role', 'resolvedBy:id,name,role'])
            ->where('booking_id', $booking->id)
            ->first();

        $oversightNotes = BookingOversightNote::query()
            ->with('admin:id,name,role')
            ->where('booking_id', $booking->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $calendarLock = null;
        if ($booking->event_date !== null) {
            $calendarLock = VendorUnavailableDate::query()
                ->where('vendor_id', $booking->vendor_id)
                ->whereDate('date', $booking->event_date->toDateString())
                ->first();
        }

        $districtLabel = null;
        if ($booking->vendor?->location) {
            $locKey = strtolower(trim($booking->vendor->location));
            $districtLabel = self::DISTRICTS[$locKey] ?? ucwords(str_replace('-', ' ', $locKey));
        }

        return view('admin.bookings.show', [
            'booking' => $booking,
            'oversight' => $oversight,
            'oversightNotes' => $oversightNotes,
            'calendarLock' => $calendarLock,
            'districtLabel' => $districtLabel,
            'canCancel' => $oversightService->canCancel($booking),
            'flagCategories' => BookingOversight::FLAG_CATEGORIES,
        ]);
    }

    /**
     * Admin-only printable deposit invoice / core workflow record view.
     */
    public function printInvoice(Booking $booking): View
    {
        $booking->load(['vendor:id,business_name,category,location', 'depositPayment']);

        abort_if($booking->depositPayment === null, 404);

        return view('admin.bookings.invoice-print', [
            'booking' => $booking,
            'payment' => $booking->depositPayment,
        ]);
    }

    /**
     * Stream all filtered bookings (ignoring pagination) as a safe UTF-8 CSV
     * download without exposing private Admin notes or flag reasons.
     */
    public function export(Request $request, AuditLogger $auditLogger): StreamedResponse
    {
        $filters = $this->filtersFrom($request);
        $actor = $request->user();

        $matchedCount = $this->filteredQuery(Booking::query(), $filters)->count();

        $auditLogger->record([
            'domain' => 'esc',
            'severity' => 'info',
            'action' => 'bookings.exported',
            'title' => 'Bookings oversight CSV exported',
            'summary' => $matchedCount.' booking row(s) exported with active filters.',
            'subject_type' => Booking::class,
            'subject_id' => null,
            'subject_label' => 'Bookings Export',
            'metadata' => [
                'row_count' => $matchedCount,
                'tab' => $filters['tab'],
                'category' => $filters['category'],
                'district' => $filters['district'],
                'payment' => $filters['payment'],
                'window' => $filters['window'],
                'has_search' => $filters['q'] !== '',
                'has_date_range' => $filters['date_from'] !== '' || $filters['date_to'] !== '',
            ],
        ], $actor);

        $filename = 'weddingsphere-bookings-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean Excel compatibility.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::CSV_HEADERS, ',', '"', '');

            $this->filteredQuery(Booking::query(), $filters, applySort: false)
                ->with(['vendor:id,business_name,category,location', 'depositPayment'])
                ->chunkById(self::EXPORT_CHUNK_SIZE, function (Collection $chunk) use ($handle): void {
                    $flaggedIds = BookingOversight::query()
                        ->whereIn('booking_id', $chunk->pluck('id')->all())
                        ->where('is_flagged', true)
                        ->pluck('booking_id')
                        ->all();
                    $flaggedLookup = array_flip($flaggedIds);

                    foreach ($chunk as $booking) {
                        fputcsv($handle, $this->csvRow($booking, isset($flaggedLookup[$booking->id])), ',', '"', '');
                    }
                }, 'bookings.id', 'id');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Append a private Admin internal note for a booking.
     */
    public function storeNote(
        Request $request,
        Booking $booking,
        AdminBookingOversightService $oversightService,
    ): RedirectResponse {
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'body.required' => 'Please enter an internal oversight note.',
            'body.min' => 'Internal note must be at least 3 characters.',
            'body.max' => 'Internal note may not exceed 2,000 characters.',
        ]);

        $oversightService->addNote($booking, $request->user(), (string) $validated['body']);

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('status', 'Private internal note recorded for '.$booking->reference_code.'.');
    }

    /**
     * Raise an administrative oversight flag without altering booking status.
     */
    public function flag(
        Request $request,
        Booking $booking,
        AdminBookingOversightService $oversightService,
    ): RedirectResponse {
        $validated = $request->validate([
            'flag_category' => ['required', 'string', Rule::in(array_keys(BookingOversight::FLAG_CATEGORIES))],
            'flag_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'flag_category.required' => 'Please select a flag category.',
            'flag_category.in' => 'Please choose a valid flag category.',
            'flag_reason.required' => 'Please provide a reason for flagging this booking.',
            'flag_reason.min' => 'Flag reason must be at least 5 characters.',
            'flag_reason.max' => 'Flag reason may not exceed 500 characters.',
        ]);

        $oversightService->flag(
            $booking,
            $request->user(),
            (string) $validated['flag_category'],
            (string) $validated['flag_reason'],
        );

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('status', 'Booking '.$booking->reference_code.' has been flagged for oversight review.');
    }

    /**
     * Resolve an active administrative oversight flag while keeping history.
     */
    public function resolveFlag(
        Request $request,
        Booking $booking,
        AdminBookingOversightService $oversightService,
    ): RedirectResponse {
        $validated = $request->validate([
            'resolution_note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'resolution_note.required' => 'Please enter a resolution note.',
            'resolution_note.min' => 'Resolution note must be at least 5 characters.',
            'resolution_note.max' => 'Resolution note may not exceed 500 characters.',
        ]);

        $oversightService->resolveFlag($booking, $request->user(), (string) $validated['resolution_note']);

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('status', 'Oversight flag resolved for '.$booking->reference_code.'.');
    }

    /**
     * Safely cancel an unpaid booking in Pending Approval or Accepted status.
     */
    public function cancel(
        Request $request,
        Booking $booking,
        AdminBookingOversightService $oversightService,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Please provide a reason for cancelling this booking.',
            'reason.min' => 'Cancellation reason must be at least 5 characters.',
            'reason.max' => 'Cancellation reason may not exceed 500 characters.',
        ]);

        $oversightService->cancelUnpaid($booking, $request->user(), (string) $validated['reason']);

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('status', 'Unpaid booking '.$booking->reference_code.' has been cancelled.');
    }

    /**
     * @param  array{q: string, tab: string, category: string|null, district: string|null, payment: string, window: string, date_from: string, date_to: string, sort: string, per_page: int}  $filters
     */
    private function filteredQuery(Builder $query, array $filters, bool $applySort = true): Builder
    {
        if ($filters['tab'] === 'flagged') {
            $query->whereExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('booking_oversights')
                    ->whereColumn('booking_oversights.booking_id', 'bookings.id')
                    ->where('booking_oversights.is_flagged', true);
            });
        } elseif ($filters['tab'] === 'rejected_cancelled') {
            $query->whereIn('status', [Booking::STATUS_REJECTED, Booking::STATUS_CANCELLED]);
        } elseif ($filters['tab'] !== 'all') {
            $query->where('status', $filters['tab']);
        }

        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';
            $query->where(function (Builder $sub) use ($like): void {
                foreach ([
                    'reference_code',
                    'customer_name',
                    'customer_email',
                    'vendor_name_snapshot',
                    'package_name_snapshot',
                    'venue_name',
                    'event_name',
                ] as $column) {
                    $sub->orWhereLike($column, $like, caseSensitive: false);
                }

                $sub->orWhereHas('vendor', function (Builder $vendorQuery) use ($like): void {
                    $vendorQuery->whereLike('business_name', $like, caseSensitive: false);
                });
            });
        }

        if ($filters['category'] !== null) {
            $slug = $filters['category'];
            $variants = Vendor::categorySlugVariants($slug);
            $label = mb_strtolower(VendorCategory::labelFor($slug));

            $query->where(function (Builder $sub) use ($variants, $label): void {
                $sub->whereHas('vendor', fn (Builder $vq) => $vq->whereIn('category', $variants))
                    ->orWhereRaw('LOWER(vendor_category_snapshot) = ?', [$label]);
            });
        }

        if ($filters['district'] !== null) {
            $district = $filters['district'];
            $query->whereHas('vendor', function (Builder $vq) use ($district): void {
                $vq->where('location', $district);
            });
        }

        if ($filters['payment'] !== 'all') {
            $query->where('payment_status', $filters['payment']);
        }

        $today = Carbon::today()->toDateString();
        match ($filters['window']) {
            'upcoming' => $query->whereDate('event_date', '>=', $today),
            'upcoming_30d' => $query
                ->whereDate('event_date', '>=', $today)
                ->whereDate('event_date', '<=', Carbon::today()->addDays(30)->toDateString()),
            'upcoming_90d' => $query
                ->whereDate('event_date', '>=', $today)
                ->whereDate('event_date', '<=', Carbon::today()->addDays(90)->toDateString()),
            'past' => $query->whereDate('event_date', '<', $today),
            default => null,
        };

        if ($filters['date_from'] !== '') {
            $query->whereDate('event_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('event_date', '<=', $filters['date_to']);
        }

        if (! $applySort) {
            return $query;
        }

        return match ($filters['sort']) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'event_asc' => $query->orderBy('event_date')->orderBy('id'),
            'event_desc' => $query->orderByDesc('event_date')->orderByDesc('id'),
            'amount_desc' => $query->orderByDesc('total_amount')->orderByDesc('id'),
            'amount_asc' => $query->orderBy('total_amount')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    /**
     * Build a lookup map of `"{vendor_id}|{YYYY-MM-DD}" => true` for the
     * current page of bookings without N+1 queries.
     *
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, bool>
     */
    private function calendarLockMapFor($bookings): array
    {
        if ($bookings->isEmpty()) {
            return [];
        }

        $vendorIds = $bookings->pluck('vendor_id')->unique()->values()->all();
        $eventDates = $bookings
            ->pluck('event_date')
            ->filter()
            ->map(fn ($date): string => $date->toDateString())
            ->unique()
            ->values()
            ->all();

        if ($eventDates === []) {
            return [];
        }

        $rows = VendorUnavailableDate::query()
            ->whereIn('vendor_id', $vendorIds)
            ->where(function (Builder $query) use ($eventDates): void {
                foreach ($eventDates as $date) {
                    $query->orWhereDate('date', $date);
                }
            })
            ->get(['vendor_id', 'date']);

        $map = [];
        foreach ($rows as $row) {
            if ($row->date !== null) {
                $map[$row->vendor_id.'|'.$row->date->toDateString()] = true;
            }
        }

        return $map;
    }

    /**
     * @return list<string>
     */
    private function csvRow(Booking $booking, bool $isFlagged): array
    {
        $locKey = $booking->vendor?->location ? strtolower(trim($booking->vendor->location)) : '';
        $district = $locKey !== ''
            ? (self::DISTRICTS[$locKey] ?? ucwords(str_replace('-', ' ', $locKey)))
            : '';
        $payment = $booking->depositPayment;
        $addons = is_array($booking->addons) ? count($booking->addons) : 0;

        $values = [
            $booking->reference_code,
            $booking->statusLabel(),
            $booking->paymentStatusLabel(),
            $isFlagged ? 'Yes' : 'No',
            $booking->event_date?->toDateString() ?? '',
            $booking->event_name,
            $booking->venue_name,
            $booking->customer_name,
            $booking->customer_email,
            $booking->vendor_name_snapshot,
            $booking->vendor_category_snapshot,
            $district,
            $booking->package_name_snapshot,
            (string) $addons,
            $booking->currency ?: 'LKR',
            number_format((float) $booking->total_amount, 2, '.', ''),
            number_format((float) $booking->deposit_amount, 2, '.', ''),
            number_format((float) $booking->balance_amount, 2, '.', ''),
            $payment?->invoice_number ?? '',
            $payment?->transaction_reference ?? '',
            $payment?->methodLabel() ?? '',
            $payment?->statusLabel() ?? '',
            $booking->created_at?->toIso8601String() ?? '',
        ];

        return array_map(fn (mixed $value): string => $this->csvCell($value), $values);
    }

    private function csvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $string = (string) $value;
        $trimmed = preg_replace('/^[\s\p{Z}\x00-\x1F]+/u', '', $string);
        if ($trimmed === null) {
            $trimmed = (string) preg_replace('/^[\s\x00-\x1F]+/', '', $string);
        }

        if ($trimmed !== '' && str_contains('=+-@', $trimmed[0])) {
            return "'".$string;
        }

        return $string;
    }

    /**
     * @return array{q: string, tab: string, category: string|null, district: string|null, payment: string, window: string, date_from: string, date_to: string, sort: string, per_page: int}
     */
    private function filtersFrom(Request $request): array
    {
        $q = $request->query('q', $request->query('search'));
        $q = is_string($q) ? trim($q) : '';
        if (mb_strlen($q) > self::MAX_SEARCH_LENGTH) {
            $q = mb_substr($q, 0, self::MAX_SEARCH_LENGTH);
        }

        $rawTab = $request->query('tab', $request->query('status', 'all'));
        $tab = is_string($rawTab) ? strtolower(trim($rawTab)) : 'all';
        if (! in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'all';
        }

        $rawCategory = $request->query('category');
        $category = is_string($rawCategory) ? VendorCategory::normalizeSlug($rawCategory) : null;

        $rawDistrict = $request->query('district');
        $district = null;
        if (is_string($rawDistrict)) {
            $needle = strtolower(trim($rawDistrict));
            if ($needle !== '' && $needle !== 'all') {
                foreach (self::DISTRICTS as $key => $label) {
                    if ($needle === strtolower($key) || $needle === strtolower($label)) {
                        $district = $key;
                        break;
                    }
                }
            }
        }

        $rawPayment = $request->query('payment', 'all');
        $payment = is_string($rawPayment) ? strtolower(trim($rawPayment)) : 'all';
        if (! in_array($payment, ['all', Booking::PAYMENT_UNPAID, Booking::PAYMENT_DEPOSIT_PAID], true)) {
            $payment = 'all';
        }

        $rawWindow = $request->query('window', 'all');
        $window = is_string($rawWindow) ? strtolower(trim($rawWindow)) : 'all';
        if (! array_key_exists($window, self::WINDOW_OPTIONS)) {
            $window = 'all';
        }

        $dateFrom = $this->parseDateParam($request->query('date_from'));
        $dateTo = $this->parseDateParam($request->query('date_to'));

        $rawSort = $request->query('sort', 'newest');
        $sort = is_string($rawSort) ? strtolower(trim($rawSort)) : 'newest';
        if (! array_key_exists($sort, self::SORT_OPTIONS)) {
            $sort = 'newest';
        }

        $rawPerPage = (int) $request->query('per_page', 15);
        $perPage = in_array($rawPerPage, self::PER_PAGE_OPTIONS, true) ? $rawPerPage : 15;

        return [
            'q' => $q,
            'tab' => $tab,
            'category' => $category,
            'district' => $district,
            'payment' => $payment,
            'window' => $window,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'sort' => $sort,
            'per_page' => $perPage,
        ];
    }

    private function parseDateParam(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $trimmed = trim($value);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return '';
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $trimmed)->toDateString();
        } catch (\Throwable) {
            return '';
        }
    }
}
