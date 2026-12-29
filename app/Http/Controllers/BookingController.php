<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepositPaymentRequest;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\VendorReview;
use App\Services\BookingService;
use App\Services\WeddingBudgetSyncService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
    ) {}

    /**
     * Step 1: Dedicated Booking Request form using real approved vendors and packages.
     */
    public function create(Request $request): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $wedding = $this->activeWedding();
        $vendors = Vendor::query()
            ->approved()
            ->with(['packages' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('price')])
            ->orderBy('business_name')
            ->get();

        $selectedVendorId = (int) $request->query('vendor_id', 0);
        if ($selectedVendorId <= 0 && $request->filled('vendor')) {
            $selectedVendorId = (int) ($vendors->firstWhere('slug', (string) $request->query('vendor'))?->id ?? 0);
        }

        $budgetSummary = ($wedding && (float) $wedding->total_budget > 0)
            ? app(WeddingBudgetSyncService::class)->summaryForWedding($wedding)
            : null;

        return view('workspace.bookings.request', [
            'user' => $user,
            'wedding' => $wedding,
            'budgetSummary' => $budgetSummary,
            'vendors' => $vendors,
            'addons' => array_values(Booking::ADDONS),
            'selectedVendorId' => $selectedVendorId,
            'selectedPackageId' => (int) $request->query('package_id', 0),
            'defaultDate' => $wedding?->wedding_date?->toDateString() ?? '',
            'defaultVenue' => $wedding?->venue_name ?? '',
            'defaultGuests' => $wedding?->guest_count_target ?: '',
        ]);
    }

    /**
     * Step 1 submit: Create a booking in pending_approval status (no payment taken).
     */
    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $validated = $request->validated();
        $vendor = $request->resolvedVendor();
        $package = ! empty($validated['vendor_package_id'])
            ? VendorPackage::query()
                ->where('vendor_id', $vendor->id)
                ->where('is_active', true)
                ->findOrFail((int) $validated['vendor_package_id'])
            : null;

        try {
            $booking = $this->bookings->createRequest(
                $user,
                $vendor,
                $package,
                $this->activeWedding(),
                $validated,
            );
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['event_date' => $e->getMessage()]);
        }

        return redirect()
            ->route('workspace.bookings.index', ['highlight' => $booking->reference_code])
            ->with('status', 'Booking request '.$booking->reference_code.' sent to '.$vendor->business_name.'. Payment opens only after vendor approval.');
    }

    /**
     * Step 2: My Bookings list with live KPIs, status tabs, search, sort, and decision notices.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $allBookings = Booking::query()
            ->where('user_id', $user->id)
            ->with(['vendor:id,slug,business_name,category,location,cover_image_path', 'depositPayment', 'statusHistories'])
            ->latest('created_at')
            ->latest('id')
            ->get();

        $tab = (string) $request->query('tab', 'all');
        $allowedTabs = ['all', 'pending_approval', 'accepted', 'rejected', 'deposit_paid', 'confirmed', 'cancelled'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'all';
        }

        $search = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'newest');

        $filtered = $allBookings
            ->when($tab !== 'all', fn ($col) => $col->where('status', $tab))
            ->when($search !== '', function ($col) use ($search) {
                $needle = mb_strtolower($search);

                return $col->filter(function (Booking $b) use ($needle): bool {
                    return str_contains(mb_strtolower($b->reference_code), $needle)
                        || str_contains(mb_strtolower($b->vendor_name_snapshot), $needle)
                        || str_contains(mb_strtolower($b->package_name_snapshot), $needle)
                        || str_contains(mb_strtolower($b->venue_name), $needle);
                });
            });

        $filtered = match ($sort) {
            'event-asc' => $filtered->sortBy(fn (Booking $b) => $b->event_date?->toDateString() ?? '9999-12-31')->values(),
            'amount-desc' => $filtered->sortByDesc(fn (Booking $b) => (float) $b->total_amount)->values(),
            default => $filtered->values(),
        };

        $tabCounts = [
            'all' => $allBookings->count(),
            'pending_approval' => $allBookings->where('status', Booking::STATUS_PENDING_APPROVAL)->count(),
            'accepted' => $allBookings->where('status', Booking::STATUS_ACCEPTED)->count(),
            'rejected' => $allBookings->where('status', Booking::STATUS_REJECTED)->count(),
            'deposit_paid' => $allBookings->where('status', Booking::STATUS_DEPOSIT_PAID)->count(),
            'confirmed' => $allBookings->where('status', Booking::STATUS_CONFIRMED)->count(),
            'cancelled' => $allBookings->where('status', Booking::STATUS_CANCELLED)->count(),
        ];

        $committedTotal = (float) $allBookings
            ->whereIn('status', [Booking::STATUS_ACCEPTED, Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
            ->sum('total_amount');

        $paidTotal = (float) $allBookings
            ->where('payment_status', Booking::PAYMENT_DEPOSIT_PAID)
            ->sum('deposit_amount');

        $notices = $allBookings
            ->filter(fn (Booking $b): bool => $b->hasUnreadDecisionNotice())
            ->values();

        $wedding = $this->activeWedding();
        $budgetSummary = ($wedding && (float) $wedding->total_budget > 0)
            ? app(WeddingBudgetSyncService::class)->summaryForWedding($wedding)
            : null;

        return view('workspace.bookings.index', [
            'bookings' => $filtered,
            'wedding' => $wedding,
            'budgetSummary' => $budgetSummary,
            'tabCounts' => $tabCounts,
            'activeTab' => $tab,
            'search' => $search,
            'sort' => $sort,
            'highlightRef' => (string) $request->query('highlight', ''),
            'reviewedVendorIds' => VendorReview::query()->where('user_id', $user->id)->pluck('vendor_id')->all(),
            'notices' => $notices,
            'stats' => [
                'total' => $allBookings->count(),
                'committed_total' => $committedTotal,
                'paid_total' => $paidTotal,
                'action_required' => $tabCounts['accepted'],
                'pending_count' => $tabCounts['pending_approval'],
            ],
        ]);
    }

    /**
     * Booking detail JSON endpoint (for details modal / API checks).
     */
    public function show(Booking $booking): JsonResponse
    {
        Gate::authorize('view', $booking);

        $booking->load(['depositPayment', 'statusHistories.actor:id,name']);

        return response()->json([
            'reference_code' => $booking->reference_code,
            'status' => $booking->status,
            'status_label' => $booking->statusLabel(),
            'payment_status' => $booking->payment_status,
            'payment_status_label' => $booking->paymentStatusLabel(),
            'vendor_name' => $booking->vendor_name_snapshot,
            'vendor_category' => $booking->vendor_category_snapshot,
            'package_name' => $booking->package_name_snapshot,
            'package_price' => (float) $booking->package_price_snapshot,
            'addons' => $booking->addons ?? [],
            'addons_total' => (float) $booking->addons_total,
            'total_amount' => (float) $booking->total_amount,
            'deposit_amount' => (float) $booking->deposit_amount,
            'balance_amount' => (float) $booking->balance_amount,
            'currency' => $booking->currency,
            'event_date' => $booking->event_date?->toDateString(),
            'event_name' => $booking->event_name,
            'event_time' => $booking->event_time,
            'venue_name' => $booking->venue_name,
            'guest_count' => $booking->guest_count,
            'customer_name' => $booking->customer_name,
            'customer_email' => $booking->customer_email,
            'customer_phone' => $booking->customer_phone,
            'notes' => $booking->notes,
            'rejection_reason' => $booking->rejection_reason,
            'payment' => $booking->depositPayment ? [
                'transaction_reference' => $booking->depositPayment->transaction_reference,
                'invoice_number' => $booking->depositPayment->invoice_number,
                'method' => $booking->depositPayment->methodLabel(),
                'amount' => (float) $booking->depositPayment->amount,
                'status' => $booking->depositPayment->statusLabel(),
                'paid_at' => $booking->depositPayment->paid_at?->toIso8601String(),
            ] : null,
            'histories' => $booking->statusHistories->map(fn ($h) => [
                'actor_role' => $h->actor_role,
                'from_status' => $h->from_status,
                'to_status' => $h->to_status,
                'note' => $h->note,
                'created_at' => $h->created_at?->format('M j, Y g:i A'),
            ])->values(),
        ]);
    }

    /**
     * Dismiss the vendor-decision banner for an owned booking.
     */
    public function dismissNotice(Booking $booking): RedirectResponse
    {
        Gate::authorize('dismissNotice', $booking);

        $booking->update(['customer_notice_read_at' => now()]);

        return redirect()->route('workspace.bookings.index');
    }

    /**
     * Couple cancels their own pending unpaid booking request.
     */
    public function cancel(Booking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        try {
            $this->bookings->cancel($booking, $user);
        } catch (DomainException $e) {
            return redirect()
                ->route('workspace.bookings.index')
                ->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()
            ->route('workspace.bookings.index')
            ->with('status', 'Booking request '.$booking->reference_code.' has been cancelled.');
    }

    /**
     * Step 3: Deposit Payment page with strict state & ownership guards.
     */
    public function checkout(Request $request): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $ref = trim((string) $request->query('ref', ''));
        $booking = $ref !== ''
            ? Booking::query()
                ->where('reference_code', $ref)
                ->where('user_id', $user->id)
                ->with(['vendor:id,slug,business_name,cover_image_path', 'depositPayment'])
                ->first()
            : null;

        $guardState = null;
        if (! $booking) {
            $guardState = 'not_found';
        } elseif ($booking->payment_status === Booking::PAYMENT_DEPOSIT_PAID || $booking->depositPayment !== null) {
            $guardState = 'already_paid';
        } elseif ($booking->status === Booking::STATUS_PENDING_APPROVAL) {
            $guardState = 'pending';
        } elseif ($booking->status === Booking::STATUS_REJECTED) {
            $guardState = 'rejected';
        } elseif ($booking->status === Booking::STATUS_CANCELLED) {
            $guardState = 'cancelled';
        } elseif (! $booking->canBePaid()) {
            $guardState = 'not_eligible';
        }

        return view('workspace.bookings.checkout', [
            'booking' => $booking,
            'guardState' => $guardState,
            'ref' => $ref,
            'methods' => BookingPayment::METHODS,
        ]);
    }

    /**
     * Step 3 submit: Atomically record the single 20% deposit payment (core demo — no real charge).
     */
    public function payDeposit(StoreDepositPaymentRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('pay', $booking);
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        try {
            $payment = $this->bookings->recordDepositPayment($booking, $user, $request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->route('workspace.bookings.checkout', ['ref' => $booking->reference_code])
                ->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->route('workspace.bookings.payment-success', [
            'ref' => $booking->reference_code,
            'txn' => $payment->transaction_reference,
        ]);
    }

    /**
     * Step 4: Read-only Payment Confirmation view (refresh never creates another payment).
     */
    public function paymentSuccess(Request $request): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $ref = trim((string) $request->query('ref', ''));
        $txn = trim((string) $request->query('txn', ''));

        $booking = ($ref !== '' && $txn !== '')
            ? Booking::query()
                ->where('reference_code', $ref)
                ->where('user_id', $user->id)
                ->with(['vendor:id,slug,business_name,cover_image_path', 'depositPayment'])
                ->first()
            : null;

        $payment = $booking?->depositPayment;
        $valid = $booking !== null
            && $payment !== null
            && hash_equals($payment->transaction_reference, $txn);

        return view('workspace.bookings.payment-success', [
            'booking' => $valid ? $booking : null,
            'payment' => $valid ? $payment : null,
            'ref' => $ref,
            'txn' => $txn,
        ]);
    }

    /**
     * Verified artisan review for one of the couple's own deposit-paid or
     * confirmed bookings. Without a valid ?ref= the page lists eligible
     * bookings instead of rendering a form against sample data.
     */
    public function review(Request $request): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $reviewedVendorIds = VendorReview::query()
            ->where('user_id', $user->id)
            ->pluck('vendor_id')
            ->all();

        $eligibleBookings = Booking::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
            ->whereNotIn('vendor_id', $reviewedVendorIds)
            ->with('vendor:id,slug,business_name,category,location,cover_image_path')
            ->latest('event_date')
            ->get();

        $ref = trim((string) $request->query('ref', ''));
        $booking = $ref !== ''
            ? $eligibleBookings->firstWhere('reference_code', $ref)
            : null;

        return view('workspace.bookings.review', [
            'booking' => $booking,
            'eligibleBookings' => $eligibleBookings,
            'refInvalid' => $ref !== '' && $booking === null,
        ]);
    }

    /**
     * Persist a verified review (one per couple per vendor) for an eligible booking.
     */
    public function storeReview(Request $request): RedirectResponse
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'reference_code' => ['required', 'string', 'max:32'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            'certify' => ['accepted'],
        ], [
            'certify.accepted' => 'Please certify that this review reflects your genuine experience.',
        ]);

        $booking = Booking::query()
            ->where('reference_code', $validated['reference_code'])
            ->where('user_id', $user->id)
            ->whereIn('status', [Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
            ->first();

        if ($booking === null) {
            return redirect()
                ->route('workspace.bookings.index')
                ->withErrors(['booking' => 'That booking is not eligible for a review.']);
        }

        $alreadyReviewed = VendorReview::query()
            ->where('user_id', $user->id)
            ->where('vendor_id', $booking->vendor_id)
            ->exists();

        if ($alreadyReviewed) {
            return back()
                ->withInput()
                ->withErrors(['booking' => 'You have already reviewed this vendor.']);
        }

        VendorReview::create([
            'vendor_id' => $booking->vendor_id,
            'user_id' => $user->id,
            'couple_name' => $booking->customer_name ?: $user->name,
            'event_meta' => trim(($booking->event_date?->format('M j, Y') ?? '').' • '.$booking->venue_name),
            'title' => trim($validated['title']),
            'body' => trim($validated['body']),
            'rating' => (int) $validated['rating'],
            'is_verified' => true,
        ]);

        return redirect()
            ->route('workspace.bookings.index', ['highlight' => $booking->reference_code])
            ->with('status', 'Review submitted for '.$booking->vendor_name_snapshot.'. Thank you!');
    }

    /**
     * Step 5: Invoices, Receipts & Payment History driven strictly by real DB records.
     */
    public function invoices(Request $request): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $allPayments = BookingPayment::query()
            ->where('user_id', $user->id)
            ->with('booking.vendor:id,slug,business_name')
            ->latest('paid_at')
            ->latest('id')
            ->get();

        $methodFilter = (string) $request->query('method', 'all');
        if ($methodFilter !== 'all' && ! array_key_exists($methodFilter, BookingPayment::METHODS)) {
            $methodFilter = 'all';
        }

        $search = trim((string) $request->query('q', ''));
        $filtered = $allPayments
            ->when($methodFilter !== 'all', fn ($col) => $col->where('method', $methodFilter))
            ->when($search !== '', function ($col) use ($search) {
                $needle = mb_strtolower($search);

                return $col->filter(function (BookingPayment $p) use ($needle): bool {
                    $b = $p->booking;

                    return str_contains(mb_strtolower($p->invoice_number), $needle)
                        || str_contains(mb_strtolower($p->transaction_reference), $needle)
                        || str_contains(mb_strtolower($b?->reference_code ?? ''), $needle)
                        || str_contains(mb_strtolower($b?->vendor_name_snapshot ?? ''), $needle)
                        || str_contains(mb_strtolower($b?->package_name_snapshot ?? ''), $needle);
                });
            })
            ->values();

        $selectedRef = trim((string) $request->query('ref', ''));
        $highlightedPayment = $selectedRef !== ''
            ? $allPayments->first(fn (BookingPayment $p) => $p->booking?->reference_code === $selectedRef)
            : $allPayments->first();

        $awaitingCount = Booking::query()
            ->where('user_id', $user->id)
            ->where('status', Booking::STATUS_ACCEPTED)
            ->where('payment_status', Booking::PAYMENT_UNPAID)
            ->count();

        $balanceTotal = (float) $allPayments->sum(fn (BookingPayment $p) => (float) ($p->booking?->balance_amount ?? 0));

        return view('workspace.bookings.invoices', [
            'payments' => $filtered,
            'allPaymentsCount' => $allPayments->count(),
            'highlightedPayment' => $highlightedPayment,
            'methods' => BookingPayment::METHODS,
            'methodFilter' => $methodFilter,
            'search' => $search,
            'stats' => [
                'invoice_count' => $allPayments->count(),
                'deposits_total' => (float) $allPayments->sum('amount'),
                'balance_total' => $balanceTotal,
                'awaiting_count' => $awaitingCount,
            ],
        ]);
    }

    /**
     * Step 5: Clean print-ready HTML invoice & receipt (no external PDF package needed).
     */
    public function printInvoice(BookingPayment $payment): View
    {
        $user = $this->activeUser();
        abort_unless($user !== null && (int) $payment->user_id === (int) $user->id, 403);

        $payment->load('booking');

        return view('workspace.bookings.invoice-print', [
            'payment' => $payment,
            'booking' => $payment->booking,
        ]);
    }

    /**
     * Optional CSV export of the authenticated couple's payment history.
     */
    public function exportInvoices(): StreamedResponse
    {
        $user = $this->activeUser();
        abort_unless($user !== null, 403);

        $payments = BookingPayment::query()
            ->where('user_id', $user->id)
            ->with('booking')
            ->latest('paid_at')
            ->latest('id')
            ->get();

        $filename = 'weddingsphere-booking-payments-'.$user->id.'.csv';

        return response()->streamDownload(function () use ($payments): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'Invoice Number',
                'Transaction Reference',
                'Booking Reference',
                'Vendor',
                'Package',
                'Method',
                'Amount (LKR)',
                'Remaining Balance (LKR)',
                'Status',
                'Paid At',
            ]);

            foreach ($payments as $payment) {
                $booking = $payment->booking;
                fputcsv($out, [
                    $payment->invoice_number,
                    $payment->transaction_reference,
                    $booking?->reference_code ?? '',
                    $booking?->vendor_name_snapshot ?? '',
                    $booking?->package_name_snapshot ?? '',
                    $payment->methodLabel(),
                    number_format((float) $payment->amount, 2, '.', ''),
                    number_format((float) ($booking?->balance_amount ?? 0), 2, '.', ''),
                    $payment->statusLabel(),
                    $payment->paid_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
