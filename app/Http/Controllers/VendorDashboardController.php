<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorInquiry;
use App\Models\VendorReview;
use App\Models\VendorUnavailableDate;
use App\Notifications\InquiryResponded;
use App\Services\VendorApplicationDocumentService;
use App\Services\WeddingBudgetSyncService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorDashboardController extends Controller
{
    /**
     * Storage quota allocated per portfolio vendor in the CDN Vault (50 GB).
     */
    private const VAULT_QUOTA_BYTES = 50 * 1024 * 1024 * 1024;

    /**
     * Dashboard modules tailored to each vendor classification.
     *
     * @var array<string, list<array{title: string, desc: string, icon: string, badge: string}>>
     */
    private const MODULES_BY_TYPE = [
        'portfolio' => [
            ['title' => 'Portfolio / Gallery', 'desc' => 'Upload high-resolution wedding albums, ritual highlights, and cover photography.', 'icon' => 'image', 'badge' => 'Studio'],
            ['title' => 'Packages & Pricing', 'desc' => 'Define tiered LKR packages, add-ons, and custom couple quote templates.', 'icon' => 'package', 'badge' => 'Rates'],
            ['title' => 'Availability Calendar', 'desc' => 'Sync auspicious Nekath dates and block confirmed celebration dates.', 'icon' => 'calendar', 'badge' => 'Sync'],
            ['title' => 'Bookings', 'desc' => 'Review incoming couple inquiries, digital contracts, and escrow milestones.', 'icon' => 'rings', 'badge' => 'Active'],
            ['title' => 'Reviews', 'desc' => 'Track verified couple ratings and showcase testimonials on your storefront.', 'icon' => 'star', 'badge' => 'Trust'],
        ],
        'service' => [
            ['title' => 'Services & Equipment Offered', 'desc' => 'Detail your band lineup, catering menus, hosting style, or security team.', 'icon' => 'music', 'badge' => 'Crew'],
            ['title' => 'Packages & Pricing', 'desc' => 'Publish per-pax catering rates, performance hours, and overtime fees in LKR.', 'icon' => 'package', 'badge' => 'Rates'],
            ['title' => 'Availability Calendar', 'desc' => 'Manage date locks across peak Colombo, Kandy, and Galle wedding seasons.', 'icon' => 'calendar', 'badge' => 'Sync'],
            ['title' => 'Bookings', 'desc' => 'Coordinate run-sheets, venue arrival times, and escrow milestone payouts.', 'icon' => 'rings', 'badge' => 'Active'],
            ['title' => 'Reviews', 'desc' => 'Collect post-event ratings from couples and planners across Sri Lanka.', 'icon' => 'star', 'badge' => 'Trust'],
        ],
        'rental' => [
            ['title' => 'Equipment Inventory & Quantities', 'desc' => 'Track stock counts for speakers, lighting rigs, marquees, chairs, and generators.', 'icon' => 'package', 'badge' => 'Stock'],
            ['title' => 'Rental Packages', 'desc' => 'Bundle sound, lighting, or marquee setups with clear daily LKR pricing.', 'icon' => 'wallet', 'badge' => 'Rates'],
            ['title' => 'Calendar & Stock Availability', 'desc' => 'Prevent overbooking by reserving inventory units per wedding date.', 'icon' => 'calendar', 'badge' => 'Sync'],
            ['title' => 'Delivery & Setup', 'desc' => 'Configure island-wide transport fees, crew dispatch, and technician support.', 'icon' => 'truck', 'badge' => 'Logistics'],
            ['title' => 'Bookings', 'desc' => 'Manage venue load-in schedules, rental deposits, and signed agreements.', 'icon' => 'rings', 'badge' => 'Active'],
            ['title' => 'Reviews', 'desc' => 'Monitor reliability ratings for punctual delivery and on-site technical support.', 'icon' => 'star', 'badge' => 'Trust'],
        ],
    ];

    /**
     * Render the role-specific Vendor Portal dashboard with live incoming inquiries.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        $type = array_key_exists($vendor->vendor_type, self::MODULES_BY_TYPE)
            ? $vendor->vendor_type
            : 'portfolio';

        // Load incoming inquiries across all storefronts owned by this vendor account
        $ownedVendorIds = Vendor::query()
            ->where('user_id', $user->id)
            ->pluck('id');

        $inquiries = VendorInquiry::query()
            ->with('vendor:id,business_name,slug')
            ->whereIn('vendor_id', $ownedVendorIds)
            ->latest()
            ->limit(25)
            ->get();

        $inquiryStats = [
            'total' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->count(),
            'new' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'new')->count(),
            'confirmed' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'confirmed')->count(),
            'declined' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'declined')->count(),
        ];

        $application = $vendor->application()
            ->whereIn('record_origin', array_keys(VendorApplication::ORIGINS))
            ->with(['documents' => fn ($query) => $query->orderByDesc('version')->orderByDesc('id')])
            ->first();

        $latestDocument = $application?->documents->first();
        $documentRequestNote = null;
        $documentRequestAt = null;

        if ($application !== null && $application->status === 'documents_requested') {
            $latestDocumentRequestEvent = $application->events()
                ->select(['id', 'vendor_application_id', 'type', 'note', 'created_at'])
                ->where('type', 'documents_requested')
                ->whereNotNull('note')
                ->where('note', '!=', '')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->first(fn ($event) => trim((string) $event->note) !== '');

            if ($latestDocumentRequestEvent !== null) {
                $documentRequestNote = trim((string) $latestDocumentRequestEvent->note);
                $documentRequestAt = $latestDocumentRequestEvent->created_at;
            } elseif ($latestDocument?->review_status === 'changes_requested' && filled($latestDocument->review_note)) {
                $documentRequestNote = trim((string) $latestDocument->review_note);
                $documentRequestAt = $latestDocument->reviewed_at;
            }
        } elseif ($application?->status === 'pending' && $latestDocument?->review_status === 'changes_requested' && filled($latestDocument->review_note)) {
            $documentRequestNote = trim((string) $latestDocument->review_note);
            $documentRequestAt = $latestDocument->reviewed_at;
        }

        $calendarMonth = now()->startOfMonth();
        $blockedDates = VendorUnavailableDate::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->whereBetween('date', [$calendarMonth->toDateString(), $calendarMonth->copy()->endOfMonth()->toDateString()])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();

        $pendingHoldDates = VendorInquiry::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->where('status', 'new')
            ->whereNotNull('wedding_date')
            ->whereBetween('wedding_date', [$calendarMonth->toDateString(), $calendarMonth->copy()->endOfMonth()->toDateString()])
            ->pluck('wedding_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();

        $bookingPendingDates = Booking::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->where('status', Booking::STATUS_PENDING_APPROVAL)
            ->whereNotNull('event_date')
            ->whereBetween('event_date', [$calendarMonth->toDateString(), $calendarMonth->copy()->endOfMonth()->toDateString()])
            ->pluck('event_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->all();

        $pendingHoldDates = array_values(array_unique([...$pendingHoldDates, ...$bookingPendingDates]));

        $confirmedInquiries = VendorInquiry::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->where('status', 'confirmed')
            ->get(['package_price', 'deposit_amount', 'wedding_date']);

        $escrowRevenue = (float) $confirmedInquiries->sum(function ($inq): float {
            if ($inq->deposit_amount !== null) {
                return (float) $inq->deposit_amount;
            }

            return $inq->package_price !== null ? round((float) $inq->package_price * 0.20, 2) : 0.0;
        });

        $escrowRevenue += (float) Booking::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->where('payment_status', Booking::PAYMENT_DEPOSIT_PAID)
            ->sum('deposit_amount');

        $upcomingThirtyDays = $confirmedInquiries->filter(function ($inq): bool {
            return $inq->wedding_date !== null
                && $inq->wedding_date->between(now()->startOfDay(), now()->addDays(30)->endOfDay());
        })->count();

        $upcomingThirtyDays += Booking::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->whereIn('status', [Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
            ->whereBetween('event_date', [now()->startOfDay()->toDateString(), now()->addDays(30)->endOfDay()->toDateString()])
            ->count();

        $bookingStats = [
            'total' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->count(),
            'pending' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', Booking::STATUS_PENDING_APPROVAL)->count(),
            'accepted' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', Booking::STATUS_ACCEPTED)->count(),
            'deposit_paid' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', Booking::STATUS_DEPOSIT_PAID)->count(),
            'deposit_recorded' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->where('payment_status', Booking::PAYMENT_DEPOSIT_PAID)->count(),
            'confirmed' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', Booking::STATUS_CONFIRMED)->count(),
            'rejected' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', Booking::STATUS_REJECTED)->count(),
            'cancelled' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', Booking::STATUS_CANCELLED)->count(),
        ];
        $bookingStats['action_required'] = $bookingStats['pending'] + $bookingStats['deposit_paid'];
        $bookingStats['pending_total'] = $bookingStats['pending'] + $bookingStats['accepted'] + $bookingStats['deposit_paid'];
            'deposit_paid' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->where('payment_status', Booking::PAYMENT_DEPOSIT_PAID)->count(),
            'confirmed' => Booking::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', Booking::STATUS_CONFIRMED)->count(),
        ];

        $totalBlockedCount = VendorUnavailableDate::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->count();

        $hasPortfolioMedia = ! empty($vendor->starter_samples) || filled($vendor->cover_image_path);
        $hasSpecialties = ! empty($vendor->specialties) || filled($vendor->service_specs) || ! empty($vendor->delivery_setup);
        $hasVerification = filled($vendor->business_registration_no) || $vendor->verification_status === 'approved';
        $hasAvailability = $totalBlockedCount > 0;

        $strengthChecks = [
            ['label' => 'Basic Info Done', 'done' => filled($vendor->business_name) && filled($vendor->description)],
            ['label' => $type === 'portfolio' ? 'Portfolio Uploaded' : 'Storefront Media Ready', 'done' => $hasPortfolioMedia],
            ['label' => 'Specialties & Rate Set', 'done' => $hasSpecialties && (float) $vendor->starting_price > 0],
            ['label' => 'BR / NIC Submitted', 'done' => $hasVerification],
            ['label' => 'Availability Synced', 'done' => $hasAvailability],
        ];
        $completedChecks = collect($strengthChecks)->where('done', true)->count();
        $profileStrength = (int) round(($completedChecks / count($strengthChecks)) * 100);

        $recentReviews = VendorReview::query()
            ->published()
            ->where('vendor_id', $vendor->id)
            ->latest()
            ->limit(2)
            ->get();

        $vendorBookingRequests = Booking::query()
            ->with(['vendor:id,business_name,slug', 'depositPayment'])
            ->whereIn('vendor_id', $ownedVendorIds)
            ->latest('created_at')
            ->latest('id')
            ->limit(30)
            ->get();

        return view('vendor.dashboard', [
            'user' => $user,
            'vendor' => $vendor,
            'vendorBookingRequests' => $vendorBookingRequests,
            'application' => $application,
            'latestDocument' => $latestDocument,
            'documentRequestNote' => $documentRequestNote,
            'documentRequestAt' => $documentRequestAt,
            'isPubliclyVisible' => $vendor->isPubliclyVisible(),
            'modules' => self::MODULES_BY_TYPE[$type],
            'classification' => Vendor::CLASSIFICATIONS[$type] ?? Vendor::CLASSIFICATIONS['portfolio'],
            'categoryLabel' => Vendor::allCategoryLabels()[$vendor->category] ?? ucfirst(str_replace('-', ' ', $vendor->category)),
            'inquiries' => $inquiries,
            'inquiryStats' => $inquiryStats,
            'bookingStats' => $bookingStats,
            'ownedVendorsCount' => $ownedVendorIds->count(),
            'calendarMonth' => $calendarMonth,
            'blockedDates' => $blockedDates,
            'pendingHoldDates' => $pendingHoldDates,
            'totalBlockedCount' => $totalBlockedCount,
            'escrowRevenue' => $escrowRevenue,
            'upcomingThirtyDays' => $upcomingThirtyDays,
            'strengthChecks' => $strengthChecks,
            'profileStrength' => $profileStrength,
            'recentReviews' => $recentReviews,
        ]);
    }

    /**
     * Upload a replacement verification document for the authenticated
     * vendor's own live application.
     */
    public function uploadVerificationDocument(
        Request $request,
        VendorApplication $application,
        VendorApplicationDocumentService $documents,
    ): RedirectResponse {
        $user = $request->user();
        $vendor = $user?->vendor;

        abort_if(! in_array($application->record_origin, array_keys(VendorApplication::ORIGINS), true), 404);

        $application->loadMissing('vendor');

        abort_unless(
            $vendor !== null
            && $application->vendor !== null
            && (int) $application->vendor_id === (int) $vendor->getKey()
            && (int) $application->vendor->user_id === (int) $user->getKey()
            && ($application->user_id === null || (int) $application->user_id === (int) $user->getKey()),
            403,
        );

        $validated = $request->validate([
            'verification_doc' => ['required', 'file'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'verification_doc.required' => 'Please select a verification document to upload.',
            'verification_doc.file' => 'The uploaded verification document is invalid.',
        ]);

        $wasDocumentsRequested = $application->status === 'documents_requested';

        $document = $documents->uploadReplacement(
            $application,
            $request->file('verification_doc'),
            $user,
            isset($validated['note']) ? (string) $validated['note'] : null,
        );

        $flash = $wasDocumentsRequested
            ? sprintf(
                'Verification document version %d uploaded successfully. Your application has been returned to Pending Review.',
                $document->version,
            )
            : sprintf(
                'Verification document version %d uploaded successfully.',
                $document->version,
            );

        return back()->with('status', $flash);
    }

    /**
     * Confirm or decline a couple's booking inquiry and sync the vendor's availability calendar.
     */
    public function updateInquiry(
        Request $request,
        VendorInquiry $inquiry,
        WeddingBudgetSyncService $budgetSync,
    ): RedirectResponse
    {
        $inquiry->loadMissing('vendor');
        abort_unless($inquiry->vendor && $inquiry->vendor->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['confirmed', 'declined'])],
        ]);

        $newStatus = $validated['status'];
        $previousStatus = (string) $inquiry->status;
        $ref = $inquiry->reference_code ?: '#'.$inquiry->id;
        $lockReason = "Confirmed booking ({$ref})";

        DB::transaction(function () use ($inquiry, $newStatus, $lockReason, $budgetSync): void {
            $inquiry->status = $newStatus;
            $inquiry->responded_at = now();
            $inquiry->save();

            if ($inquiry->wedding_date) {
                $dateString = $inquiry->wedding_date->toDateString();

                if ($newStatus === 'confirmed') {
                    $existingLock = VendorUnavailableDate::query()
                        ->where('vendor_id', $inquiry->vendor_id)
                        ->whereDate('date', $dateString)
                        ->first();

                    if ($existingLock === null) {
                        VendorUnavailableDate::create([
                            'vendor_id' => $inquiry->vendor_id,
                            'date' => $dateString,
                            'reason' => $lockReason,
                        ]);
                    }
                } elseif ($newStatus === 'declined') {
                    VendorUnavailableDate::query()
                        ->where('vendor_id', $inquiry->vendor_id)
                        ->whereDate('date', $dateString)
                        ->where('reason', $lockReason)
                        ->delete();
                }
            }

            $budgetSync->syncConfirmedInquiry($inquiry);
        });

        if ($previousStatus !== $newStatus && $inquiry->user !== null) {
            $inquiry->loadMissing('vendor');
            $inquiry->user->notify(InquiryResponded::fromInquiry($inquiry, $newStatus));
        }

        $flash = $newStatus === 'confirmed'
            ? "Booking request {$ref} confirmed".($inquiry->wedding_date ? " and {$inquiry->wedding_date->format('M d, Y')} locked on your live calendar." : '.')
            : "Booking request {$ref} marked as declined.";

        return back()->with('status', $flash);
    }

    /**
     * Render the dedicated Master Booking Calendar for managing blocked dates and viewing bookings.
     */
    public function calendar(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        $ownedVendorIds = Vendor::query()
            ->where('user_id', $user->id)
            ->pluck('id');

        $rawMonth = trim((string) $request->query('month', ''));
        if (preg_match('/^\d{4}-\d{2}$/', $rawMonth) === 1) {
            try {
                $calendarMonth = Carbon::createFromFormat('Y-m', $rawMonth)->startOfMonth();
            } catch (\Throwable) {
                $calendarMonth = now()->startOfMonth();
            }
        } else {
            $calendarMonth = now()->startOfMonth();
        }

        $monthStart = $calendarMonth->copy()->startOfMonth()->toDateString();
        $monthEnd = $calendarMonth->copy()->endOfMonth()->toDateString();

        $unavailableDates = VendorUnavailableDate::query()
            ->with('vendor:id,business_name')
            ->whereIn('vendor_id', $ownedVendorIds)
            ->whereBetween('date', [$monthStart, $monthEnd])
            ->orderBy('date')
            ->get();

        $blockedByIso = [];
        foreach ($unavailableDates as $entry) {
            $iso = Carbon::parse($entry->date)->toDateString();
            $blockedByIso[$iso][] = $entry;
        }

        $inquiriesInMonth = VendorInquiry::query()
            ->with('vendor:id,business_name')
            ->whereIn('vendor_id', $ownedVendorIds)
            ->whereIn('status', ['confirmed', 'new'])
            ->whereNotNull('wedding_date')
            ->whereBetween('wedding_date', [$monthStart, $monthEnd])
            ->orderBy('wedding_date')
            ->get();

        $confirmedByIso = [];
        $pendingByIso = [];
        foreach ($inquiriesInMonth as $inq) {
            $iso = $inq->wedding_date->toDateString();
            if ($inq->status === 'confirmed') {
                $confirmedByIso[$iso][] = $inq;
            } else {
                $pendingByIso[$iso][] = $inq;
            }
        }

        $inquiryStats = $this->ownedInquiryStats($ownedVendorIds);

        $totalUpcomingBlocked = VendorUnavailableDate::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->whereDate('date', '>=', now()->toDateString())
            ->count();

        $type = array_key_exists($vendor->vendor_type, self::MODULES_BY_TYPE)
            ? $vendor->vendor_type
            : 'portfolio';

        return view('vendor.calendar', [
            'user' => $user,
            'vendor' => $vendor,
            'ownedVendors' => Vendor::query()->where('user_id', $user->id)->orderBy('business_name')->get(['id', 'business_name']),
            'classification' => Vendor::CLASSIFICATIONS[$type] ?? Vendor::CLASSIFICATIONS['portfolio'],
            'categoryLabel' => Vendor::allCategoryLabels()[$vendor->category] ?? ucfirst(str_replace('-', ' ', $vendor->category)),
            'calendarMonth' => $calendarMonth,
            'prevMonthUrl' => route('vendor.calendar', ['month' => $calendarMonth->copy()->subMonth()->format('Y-m')]),
            'nextMonthUrl' => route('vendor.calendar', ['month' => $calendarMonth->copy()->addMonth()->format('Y-m')]),
            'unavailableDates' => $unavailableDates,
            'blockedByIso' => $blockedByIso,
            'confirmedByIso' => $confirmedByIso,
            'pendingByIso' => $pendingByIso,
            'inquiriesInMonth' => $inquiriesInMonth,
            'inquiryStats' => $inquiryStats,
            'calendarStats' => [
                'confirmed_month' => count($confirmedByIso),
                'pending_month' => count($pendingByIso),
                'blocked_month' => count($blockedByIso),
                'upcoming_blocked' => $totalUpcomingBlocked,
            ],
            'isPubliclyVisible' => $vendor->isPubliclyVisible(),
        ]);
    }

    /**
     * Block a single date or contiguous date range (max 31 days) on the vendor's availability calendar.
     */
    public function blockDates(Request $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;
        abort_unless($vendor !== null, 403);

        $ownedVendorIds = Vendor::query()
            ->where('user_id', $user->id)
            ->pluck('id');

        $validated = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:180'],
            'vendor_id' => ['nullable', 'integer'],
        ], [
            'start_date.required' => 'Please choose a start date to block.',
            'start_date.after_or_equal' => 'You can only block today or future dates.',
            'end_date.after_or_equal' => 'End date must be on or after the start date.',
        ]);

        $targetVendorId = isset($validated['vendor_id']) ? (int) $validated['vendor_id'] : (int) $vendor->id;
        abort_unless($ownedVendorIds->contains($targetVendorId), 403);

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = ! empty($validated['end_date'])
            ? Carbon::parse($validated['end_date'])->startOfDay()
            : $start->copy();

        if ($start->diffInDays($end) > 30) {
            return back()
                ->withErrors(['end_date' => 'You can block up to 31 days in one range.'])
                ->withInput();
        }

        $reason = trim((string) ($validated['reason'] ?? ''));
        $reasonValue = $reason !== '' ? $reason : 'Unavailable — Blocked by vendor';
        $addedCount = 0;

        DB::transaction(function () use ($targetVendorId, $start, $end, $reasonValue, $reason, &$addedCount): void {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $dateStr = $cursor->toDateString();
                $record = VendorUnavailableDate::query()
                    ->where('vendor_id', $targetVendorId)
                    ->whereDate('date', $dateStr)
                    ->first();

                if ($record === null) {
                    VendorUnavailableDate::create([
                        'vendor_id' => $targetVendorId,
                        'date' => $dateStr,
                        'reason' => $reasonValue,
                    ]);
                    $addedCount++;
                } elseif ($reason !== '' && $record->reason !== $reasonValue) {
                    $record->update(['reason' => $reasonValue]);
                }

                $cursor->addDay();
            }
        });

        $dateSummary = $start->isSameDay($end)
            ? $start->format('M d, Y')
            : $start->format('M d, Y').' – '.$end->format('M d, Y');

        $message = $addedCount > 0
            ? "Blocked {$dateSummary} ({$addedCount} ".($addedCount === 1 ? 'date' : 'dates').') on your Master Booking Calendar.'
            : "Updated block note for {$dateSummary}.";

        return redirect()
            ->route('vendor.calendar', ['month' => $start->format('Y-m')])
            ->with('status', $message);
    }

    /**
     * Remove a manual or scheduled date block from the vendor's calendar.
     */
    public function unblockDate(Request $request, VendorUnavailableDate $unavailableDate): RedirectResponse
    {
        $user = $request->user();
        $ownedVendorIds = Vendor::query()
            ->where('user_id', $user?->id)
            ->pluck('id');

        abort_unless($ownedVendorIds->contains($unavailableDate->vendor_id), 403);

        $dateObj = Carbon::parse($unavailableDate->date);
        $label = $dateObj->format('M d, Y');
        $unavailableDate->delete();

        return redirect()
            ->route('vendor.calendar', ['month' => $dateObj->format('Y-m')])
            ->with('status', "Unblocked {$label} — couples can now request this date.");
    }

    /**
     * Render the dedicated Booking Requests page (real Booking rows only).
     *
     * Tabs: all | pending (pending_approval + accepted + deposit_paid)
     *       confirmed | declined (rejected + cancelled)
     */
    public function bookings(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        $ownedVendorIds = Vendor::query()->where('user_id', $user->id)->pluck('id');

        $pendingStatuses = [
            Booking::STATUS_PENDING_APPROVAL,
            Booking::STATUS_ACCEPTED,
            Booking::STATUS_DEPOSIT_PAID,
        ];
        $declinedStatuses = [
            Booking::STATUS_REJECTED,
            Booking::STATUS_CANCELLED,
        ];

        $bookingQuery = fn () => Booking::query()->whereIn('vendor_id', $ownedVendorIds);

        $bookingStats = [
            'total' => $bookingQuery()->count(),
            'pending_approval' => $bookingQuery()->where('status', Booking::STATUS_PENDING_APPROVAL)->count(),
            'accepted' => $bookingQuery()->where('status', Booking::STATUS_ACCEPTED)->count(),
            'deposit_paid' => $bookingQuery()->where('status', Booking::STATUS_DEPOSIT_PAID)->count(),
            'confirmed' => $bookingQuery()->where('status', Booking::STATUS_CONFIRMED)->count(),
            'rejected' => $bookingQuery()->where('status', Booking::STATUS_REJECTED)->count(),
            'cancelled' => $bookingQuery()->where('status', Booking::STATUS_CANCELLED)->count(),
        ];

        $bookingTabCounts = [
            'all' => $bookingStats['total'],
            'pending' => $bookingStats['pending_approval'] + $bookingStats['accepted'] + $bookingStats['deposit_paid'],
            'confirmed' => $bookingStats['confirmed'],
            'declined' => $bookingStats['rejected'] + $bookingStats['cancelled'],
        ];

        $statusFilter = trim((string) $request->query('status', 'all'));
        if (! in_array($statusFilter, ['all', 'pending', 'confirmed', 'declined'], true)) {
            $statusFilter = 'all';
        }

        $requestsQuery = $bookingQuery()
            ->with(['vendor:id,business_name,slug', 'depositPayment'])
            ->latest('created_at')
            ->latest('id');

        if ($statusFilter === 'pending') {
            $requestsQuery->whereIn('status', $pendingStatuses);
        } elseif ($statusFilter === 'confirmed') {
            $requestsQuery->where('status', Booking::STATUS_CONFIRMED);
        } elseif ($statusFilter === 'declined') {
            $requestsQuery->whereIn('status', $declinedStatuses);
        }

        $vendorBookingRequests = $requestsQuery->limit(50)->get();

        $escrowRevenue = (float) $bookingQuery()
            ->where('payment_status', Booking::PAYMENT_DEPOSIT_PAID)
            ->sum('deposit_amount');
        $escrowRevenue = (float) VendorInquiry::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->where('status', 'confirmed')
            ->get(['package_price', 'deposit_amount'])
            ->sum(function ($inq): float {
                if ($inq->deposit_amount !== null) {
                    return (float) $inq->deposit_amount;
                }

                return $inq->package_price !== null ? round((float) $inq->package_price * 0.20, 2) : 0.0;
            });

        $escrowRevenue += (float) Booking::query()
            ->whereIn('vendor_id', $ownedVendorIds)
            ->where('payment_status', Booking::PAYMENT_DEPOSIT_PAID)
            ->sum('deposit_amount');

        $vendorBookingRequests = Booking::query()
            ->with(['vendor:id,business_name,slug', 'depositPayment'])
            ->whereIn('vendor_id', $ownedVendorIds)
            ->latest('created_at')
            ->latest('id')
            ->limit(50)
            ->get();

        $selectedId = $request->integer('inquiry');
        $selectedInquiry = $selectedId > 0
            ? VendorInquiry::query()
                ->with('vendor:id,business_name,slug')
                ->whereIn('vendor_id', $ownedVendorIds)
                ->whereKey($selectedId)
                ->first()
            : null;

        $type = array_key_exists($vendor->vendor_type, self::MODULES_BY_TYPE)
            ? $vendor->vendor_type
            : 'portfolio';

        return view('vendor.bookings', [
            'user' => $user,
            'vendor' => $vendor,
            'classification' => Vendor::CLASSIFICATIONS[$type] ?? Vendor::CLASSIFICATIONS['portfolio'],
            'categoryLabel' => Vendor::allCategoryLabels()[$vendor->category] ?? ucfirst(str_replace('-', ' ', $vendor->category)),
            'vendorBookingRequests' => $vendorBookingRequests,
            'bookingStats' => $bookingStats,
            'bookingTabCounts' => $bookingTabCounts,
            'inquiries' => $inquiries,
            'vendorBookingRequests' => $vendorBookingRequests,
            'selectedInquiry' => $selectedInquiry,
            'inquiryStats' => $inquiryStats,
            'ownedVendorsCount' => $ownedVendorIds->count(),
            'statusFilter' => $statusFilter,
            'escrowRevenue' => $escrowRevenue,
            'isPubliclyVisible' => $vendor->isPubliclyVisible(),
        ]);
    }

    /**
     * Legacy Client Inquiries & Chat URL: consolidated into the Booking
     * Requests page while chat lives on the dedicated Messages page.
     */
    public function clientInquiries(Request $request): RedirectResponse
    {
        if (! $request->user()?->vendor) {
            return redirect()->route('vendor.register');
        }

        $status = trim((string) $request->query('status', ''));

        return redirect()->route('vendor.bookings', array_filter([
            'status' => in_array($status, ['pending', 'confirmed', 'declined'], true) ? $status : null,
        ]));
    }

    /**
     * Render the dedicated Reviews & Reputation page.
     */
    public function reviews(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        $ownedVendorIds = Vendor::query()->where('user_id', $user->id)->pluck('id');
        $inquiryStats = $this->ownedInquiryStats($ownedVendorIds);

        $reviews = VendorReview::query()
            ->published()
            ->with('vendor:id,business_name,slug')
            ->whereIn('vendor_id', $ownedVendorIds)
            ->latest()
            ->get();

        $totalReviewsCount = $reviews->count();
        $ratingBreakdown = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $count = $reviews->filter(fn (VendorReview $rev): bool => (int) round((float) $rev->rating) === $star)->count();
            $ratingBreakdown[$star] = [
                'count' => $count,
                'percent' => $totalReviewsCount > 0 ? (int) round(($count / $totalReviewsCount) * 100) : 0,
            ];
        }

        $type = array_key_exists($vendor->vendor_type, self::MODULES_BY_TYPE)
            ? $vendor->vendor_type
            : 'portfolio';

        return view('vendor.reviews', [
            'user' => $user,
            'vendor' => $vendor,
            'classification' => Vendor::CLASSIFICATIONS[$type] ?? Vendor::CLASSIFICATIONS['portfolio'],
            'categoryLabel' => Vendor::allCategoryLabels()[$vendor->category] ?? ucfirst(str_replace('-', ' ', $vendor->category)),
            'reviews' => $reviews,
            'ratingBreakdown' => $ratingBreakdown,
            'inquiryStats' => $inquiryStats,
            'isPubliclyVisible' => $vendor->isPubliclyVisible(),
        ]);
    }

    /**
     * Compute aggregate inquiry counts for all storefronts owned by a vendor user.
     *
     * @param  Collection<int, int>  $ownedVendorIds
     * @return array{total: int, new: int, confirmed: int, declined: int}
     */
    private function ownedInquiryStats($ownedVendorIds): array
    {
        return [
            'total' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->count(),
            'new' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'new')->count(),
            'confirmed' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'confirmed')->count(),
            'declined' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'declined')->count(),
        ];
    }

    /**
     * Render the Portfolio & Gallery Showcase page for portfolio-based vendors.
     */
    public function portfolio(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        if ($vendor->vendor_type !== 'portfolio') {
            return redirect()
                ->route('vendor.dashboard')
                ->with('status', 'Portfolio & Gallery is tailored for Portfolio-Based vendors.');
        }

        $ownedVendorIds = Vendor::query()
            ->where('user_id', $user->id)
            ->pluck('id');

        $inquiryStats = [
            'total' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->count(),
            'new' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'new')->count(),
            'confirmed' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'confirmed')->count(),
            'declined' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'declined')->count(),
        ];

        $uploadedPaths = $this->ownedSamplePaths($vendor);
        $meta = $this->normalizePortfolioMeta($vendor, $uploadedPaths);

        $collectionsBySlug = collect($meta['collections'])->keyBy('slug');
        $totalBytes = 0;
        $galleryItems = [];

        foreach ($uploadedPaths as $path) {
            $itemMeta = $meta['items'][$path] ?? [];
            $bytes = $this->resolveRealFileSize($path, $itemMeta['file_size'] ?? null);
            $totalBytes += $bytes;

            $originalName = is_string($itemMeta['original_name'] ?? null) && trim($itemMeta['original_name']) !== ''
                ? trim($itemMeta['original_name'])
                : basename($path);
            $fallbackTitle = Str::headline(pathinfo($originalName, PATHINFO_FILENAME)) ?: $originalName;
            $title = is_string($itemMeta['title'] ?? null) && trim($itemMeta['title']) !== ''
                ? trim($itemMeta['title'])
                : $fallbackTitle;

            $collectionSlug = is_string($itemMeta['collection'] ?? null) ? trim($itemMeta['collection']) : '';
            $collectionLabel = $collectionSlug !== '' && $collectionsBySlug->has($collectionSlug)
                ? $collectionsBySlug->get($collectionSlug)['label']
                : '';

            $tags = array_values(array_filter(
                is_array($itemMeta['tags'] ?? null) ? $itemMeta['tags'] : [],
                fn ($tag): bool => is_string($tag) && trim($tag) !== ''
            ));

            $assignedSlots = [];
            if ($vendor->cover_image_path === $path) {
                $assignedSlots[] = 1;
            }
            if (($meta['hero_slots']['2'] ?? null) === $path) {
                $assignedSlots[] = 2;
            }
            if (($meta['hero_slots']['3'] ?? null) === $path) {
                $assignedSlots[] = 3;
            }

            $galleryItems[] = [
                'path' => $path,
                'src' => $this->resolveMediaUrl($path),
                'title' => $title,
                'collection' => $collectionSlug,
                'collection_label' => $collectionLabel,
                'caption' => is_string($itemMeta['caption'] ?? null) ? trim($itemMeta['caption']) : '',
                'tags' => $tags,
                'gear_note' => is_string($itemMeta['gear_note'] ?? null) ? trim($itemMeta['gear_note']) : '',
                'specs_note' => is_string($itemMeta['specs_note'] ?? null) ? trim($itemMeta['specs_note']) : '',
                'package_label' => is_string($itemMeta['package_label'] ?? null) ? trim($itemMeta['package_label']) : '',
                'original_name' => $originalName,
                'file_size' => $bytes,
                'file_size_label' => $this->formatBytes($bytes),
                'is_cover' => $vendor->cover_image_path === $path,
                'hero_slots' => $assignedSlots,
            ];
        }

        $itemsByPath = collect($galleryItems)->keyBy('path');
        $heroSlots = [
            1 => ($vendor->cover_image_path && $itemsByPath->has($vendor->cover_image_path))
                ? $itemsByPath->get($vendor->cover_image_path)
                : ($vendor->cover_image_path ? [
                    'path' => $vendor->cover_image_path,
                    'src' => $this->resolveMediaUrl($vendor->cover_image_path),
                    'title' => basename($vendor->cover_image_path),
                    'collection_label' => '',
                    'caption' => '',
                ] : null),
            2 => ! empty($meta['hero_slots']['2']) ? $itemsByPath->get($meta['hero_slots']['2']) : null,
            3 => ! empty($meta['hero_slots']['3']) ? $itemsByPath->get($meta['hero_slots']['3']) : null,
        ];

        $pctExact = self::VAULT_QUOTA_BYTES > 0
            ? ($totalBytes / self::VAULT_QUOTA_BYTES) * 100
            : 0.0;
        $pctUsed = $totalBytes > 0 ? max(1, (int) round($pctExact)) : 0;

        $vaultUsage = [
            'used_bytes' => $totalBytes,
            'used_label' => $this->formatBytes($totalBytes),
            'quota_label' => '50 GB',
            'percent_used' => min(100, $pctUsed),
            'percent_available' => max(0, 100 - min(100, $pctUsed)),
            'file_count' => count($galleryItems),
        ];

        return view('vendor.portfolio', [
            'user' => $user,
            'vendor' => $vendor,
            'classification' => Vendor::CLASSIFICATIONS[$vendor->vendor_type] ?? Vendor::CLASSIFICATIONS['portfolio'],
            'categoryLabel' => Vendor::allCategoryLabels()[$vendor->category] ?? ucfirst(str_replace('-', ' ', $vendor->category)),
            'inquiryStats' => $inquiryStats,
            'isPubliclyVisible' => $vendor->isPubliclyVisible(),
            'uploadedPaths' => $uploadedPaths,
            'galleryItems' => $galleryItems,
            'collections' => $meta['collections'],
            'heroSlots' => $heroSlots,
            'vaultUsage' => $vaultUsage,
        ]);
    }

    /**
     * Upload 1–5 portfolio showcase images onto the public disk for this vendor
     * without inventing metadata or overwriting the vendor's cover photo.
     */
    public function uploadPortfolioSample(Request $request): RedirectResponse
    {
        $vendor = $this->requirePortfolioVendor($request);

        $validated = $request->validate([
            'samples' => ['required', 'array', 'min:1', 'max:5'],
            'samples.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'title' => ['nullable', 'string', 'max:120'],
            'collection' => ['nullable', 'string', 'max:64'],
            'caption' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
            'gear_note' => ['nullable', 'string', 'max:120'],
            'specs_note' => ['nullable', 'string', 'max:120'],
        ], [
            'samples.required' => 'Please choose at least one JPG, PNG, or WEBP image to upload.',
            'samples.max' => 'You can upload up to 5 showcase images at a time.',
        ]);

        $existing = $this->ownedSamplePaths($vendor);
        $meta = $this->normalizePortfolioMeta($vendor, $existing);
        $collectionSlug = $this->validateOwnedCollectionSlug($validated['collection'] ?? null, $meta['collections']);
        $tags = $this->parseTagsInput($validated['tags'] ?? null);
        $customTitle = isset($validated['title']) ? trim((string) $validated['title']) : '';
        $fileCount = count($validated['samples']);
        $added = [];

        foreach ($validated['samples'] as $idx => $file) {
            $path = $file->store('vendor-samples', 'public');
            $added[] = $path;

            $originalName = $file->getClientOriginalName() ?: basename($path);
            $resolvedTitle = $customTitle !== ''
                ? ($fileCount > 1 ? $customTitle.' ('.($idx + 1).')' : $customTitle)
                : (Str::headline(pathinfo($originalName, PATHINFO_FILENAME)) ?: $originalName);

            $meta['items'][$path] = [
                'title' => $resolvedTitle,
                'collection' => $collectionSlug,
                'caption' => trim((string) ($validated['caption'] ?? '')),
                'tags' => $tags,
                'gear_note' => trim((string) ($validated['gear_note'] ?? '')),
                'specs_note' => trim((string) ($validated['specs_note'] ?? '')),
                'package_label' => '',
                'original_name' => $originalName,
                'file_size' => (int) ($file->getSize() ?: 0),
            ];
        }

        $vendor->starter_samples = array_values(array_merge($added, $existing));
        $vendor->portfolio_meta = $meta;
        $vendor->save();

        $count = count($added);

        return back()->with('status', "Uploaded {$count} ".($count === 1 ? 'image' : 'images').' to your portfolio. You can edit details or assign your cover anytime.');
    }

    /**
     * Save vendor-edited metadata (title, collection, caption, tags, gear/specs) for an uploaded portfolio item.
     */
    public function updatePortfolioItem(Request $request): RedirectResponse
    {
        $vendor = $this->requirePortfolioVendor($request);

        $validated = $request->validate([
            'path' => ['required', 'string', 'max:2048'],
            'title' => ['required', 'string', 'max:120'],
            'collection' => ['nullable', 'string', 'max:64'],
            'caption' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
            'gear_note' => ['nullable', 'string', 'max:120'],
            'specs_note' => ['nullable', 'string', 'max:120'],
            'package_label' => ['nullable', 'string', 'max:120'],
        ]);

        $path = $validated['path'];
        $ownedSamples = $this->ownedSamplePaths($vendor);
        abort_unless(in_array($path, $ownedSamples, true), 403);

        $meta = $this->normalizePortfolioMeta($vendor, $ownedSamples);
        $existingItem = $meta['items'][$path] ?? [];
        $collectionSlug = $this->validateOwnedCollectionSlug($validated['collection'] ?? null, $meta['collections']);

        $meta['items'][$path] = [
            'title' => trim($validated['title']),
            'collection' => $collectionSlug,
            'caption' => trim((string) ($validated['caption'] ?? '')),
            'tags' => $this->parseTagsInput($validated['tags'] ?? null),
            'gear_note' => trim((string) ($validated['gear_note'] ?? '')),
            'specs_note' => trim((string) ($validated['specs_note'] ?? '')),
            'package_label' => trim((string) ($validated['package_label'] ?? '')),
            'original_name' => $existingItem['original_name'] ?? basename($path),
            'file_size' => $this->resolveRealFileSize($path, $existingItem['file_size'] ?? null),
        ];

        $vendor->portfolio_meta = $meta;
        $vendor->save();

        return back()->with('status', 'Portfolio item details updated.');
    }

    /**
     * Manually set one of the vendor's uploaded portfolio images as their primary cover photo (Hero Slot 01).
     */
    public function setPortfolioCover(Request $request): RedirectResponse
    {
        $vendor = $this->requirePortfolioVendor($request);

        $validated = $request->validate([
            'path' => ['required', 'string', 'max:2048'],
        ]);

        $path = $validated['path'];
        $ownedSamples = $this->ownedSamplePaths($vendor);
        abort_unless(in_array($path, $ownedSamples, true), 403);

        $meta = $this->normalizePortfolioMeta($vendor, $ownedSamples);
        $meta['hero_slots']['1'] = $path;

        $vendor->cover_image_path = $path;
        $vendor->portfolio_meta = $meta;
        $vendor->save();

        return back()->with('status', 'Primary cover photo updated on your storefront.');
    }

    /**
     * Manually clear the primary cover photo so no uploaded sample is forced as cover.
     */
    public function clearPortfolioCover(Request $request): RedirectResponse
    {
        $vendor = $this->requirePortfolioVendor($request);
        $ownedSamples = $this->ownedSamplePaths($vendor);
        $meta = $this->normalizePortfolioMeta($vendor, $ownedSamples);
        unset($meta['hero_slots']['1']);

        $vendor->cover_image_path = null;
        $vendor->portfolio_meta = $meta;
        $vendor->save();

        return back()->with('status', 'Primary cover photo removed. Your storefront will use your category default until you select a cover.');
    }

    /**
     * Manually assign or clear Hero Stage Slots 1, 2, or 3.
     */
    public function setPortfolioHeroSlot(Request $request): RedirectResponse
    {
        $vendor = $this->requirePortfolioVendor($request);

        $validated = $request->validate([
            'slot' => ['required', 'integer', Rule::in([1, 2, 3])],
            'path' => ['nullable', 'string', 'max:2048'],
        ]);

        $slot = (int) $validated['slot'];
        $path = trim((string) ($validated['path'] ?? ''));
        $ownedSamples = $this->ownedSamplePaths($vendor);
        $meta = $this->normalizePortfolioMeta($vendor, $ownedSamples);

        if ($path === '') {
            unset($meta['hero_slots'][(string) $slot]);
            if ($slot === 1) {
                $vendor->cover_image_path = null;
            }
            $vendor->portfolio_meta = $meta;
            $vendor->save();

            return back()->with('status', "Cleared Hero Slot 0{$slot}.");
        }

        abort_unless(in_array($path, $ownedSamples, true), 403);

        $meta['hero_slots'][(string) $slot] = $path;
        if ($slot === 1) {
            $vendor->cover_image_path = $path;
        }
        $vendor->portfolio_meta = $meta;
        $vendor->save();

        return back()->with('status', "Updated Hero Slot 0{$slot}.");
    }

    /**
     * Create a custom portfolio collection folder/category.
     */
    public function storePortfolioCollection(Request $request): RedirectResponse
    {
        $vendor = $this->requirePortfolioVendor($request);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
        ], [
            'label.required' => 'Please enter a collection name.',
        ]);

        $label = trim($validated['label']);
        $slug = Str::slug($label);
        if ($slug === '') {
            $slug = 'collection-'.Str::lower(Str::random(6));
        }

        $ownedSamples = $this->ownedSamplePaths($vendor);
        $meta = $this->normalizePortfolioMeta($vendor, $ownedSamples);

        $updated = false;
        foreach ($meta['collections'] as &$col) {
            if ($col['slug'] === $slug) {
                $col['label'] = $label;
                $updated = true;
                break;
            }
        }
        unset($col);

        if (! $updated) {
            $meta['collections'][] = ['slug' => $slug, 'label' => $label];
        }

        $vendor->portfolio_meta = $meta;
        $vendor->save();

        return back()->with('status', "Saved collection \"{$label}\".");
    }

    /**
     * Delete a custom portfolio collection and clear its tag from items.
     */
    public function destroyPortfolioCollection(Request $request): RedirectResponse
    {
        $vendor = $this->requirePortfolioVendor($request);

        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:64'],
        ]);

        $slug = $validated['slug'];
        $ownedSamples = $this->ownedSamplePaths($vendor);
        $meta = $this->normalizePortfolioMeta($vendor, $ownedSamples);

        $meta['collections'] = array_values(array_filter(
            $meta['collections'],
            fn (array $col): bool => $col['slug'] !== $slug
        ));

        foreach ($meta['items'] as &$item) {
            if (($item['collection'] ?? '') === $slug) {
                $item['collection'] = '';
            }
        }
        unset($item);

        $vendor->portfolio_meta = $meta;
        $vendor->save();

        return back()->with('status', 'Collection removed.');
    }

    /**
     * Run a batch organization or deletion action on selected owned portfolio items.
     */
    public function batchPortfolioAction(Request $request): RedirectResponse
    {
        $vendor = $this->requirePortfolioVendor($request);

        $validated = $request->validate([
            'action' => ['required', Rule::in(['assign_collection', 'delete'])],
            'paths' => ['required', 'array', 'min:1'],
            'paths.*' => ['required', 'string', 'max:2048'],
            'collection' => ['nullable', 'string', 'max:64'],
        ]);

        $ownedSamples = $this->ownedSamplePaths($vendor);
        $selectedPaths = array_values(array_unique(array_filter(
            $validated['paths'],
            fn (string $p): bool => in_array($p, $ownedSamples, true)
        )));

        abort_if($selectedPaths === [], 403);

        $meta = $this->normalizePortfolioMeta($vendor, $ownedSamples);

        if ($validated['action'] === 'assign_collection') {
            $collectionSlug = $this->validateOwnedCollectionSlug($validated['collection'] ?? null, $meta['collections']);
            foreach ($selectedPaths as $path) {
                $item = $meta['items'][$path] ?? [];
                $item['collection'] = $collectionSlug;
                $meta['items'][$path] = $item;
            }
            $vendor->portfolio_meta = $meta;
            $vendor->save();

            return back()->with('status', 'Updated collection for '.count($selectedPaths).' selected item(s).');
        }

        $remaining = array_values(array_filter(
            $ownedSamples,
            fn (string $p): bool => ! in_array($p, $selectedPaths, true)
        ));

        foreach ($selectedPaths as $path) {
            unset($meta['items'][$path]);
            if ($vendor->cover_image_path === $path) {
                $vendor->cover_image_path = null;
            }
            foreach (['1', '2', '3'] as $slotKey) {
                if (($meta['hero_slots'][$slotKey] ?? null) === $path) {
                    unset($meta['hero_slots'][$slotKey]);
                }
            }
            if (! str_starts_with($path, 'images/')) {
                Storage::disk('public')->delete($path);
            }
        }

        $vendor->starter_samples = $remaining;
        $vendor->portfolio_meta = $meta;
        $vendor->save();

        return back()->with('status', 'Deleted '.count($selectedPaths).' portfolio item(s).');
    }

    /**
     * Remove an uploaded portfolio sample from the vendor's gallery and storage.
     */
    public function deletePortfolioSample(Request $request): RedirectResponse
    {
        $vendor = $this->requirePortfolioVendor($request);

        $validated = $request->validate([
            'path' => ['required', 'string', 'max:2048'],
        ]);

        $path = $validated['path'];
        $samples = $this->ownedSamplePaths($vendor);

        abort_unless(in_array($path, $samples, true), 404);

        $remaining = array_values(array_filter($samples, fn (string $item): bool => $item !== $path));
        $meta = $this->normalizePortfolioMeta($vendor, $samples);

        unset($meta['items'][$path]);
        foreach (['1', '2', '3'] as $slotKey) {
            if (($meta['hero_slots'][$slotKey] ?? null) === $path) {
                unset($meta['hero_slots'][$slotKey]);
            }
        }

        if ($vendor->cover_image_path === $path) {
            $vendor->cover_image_path = null;
        }

        $vendor->starter_samples = $remaining;
        $vendor->portfolio_meta = $meta;
        $vendor->save();

        if (! str_starts_with($path, 'images/')) {
            Storage::disk('public')->delete($path);
        }

        return back()->with('status', 'Portfolio image removed from your showcase.');
    }

    private function requirePortfolioVendor(Request $request): Vendor
    {
        $vendor = $request->user()?->vendor;
        abort_unless($vendor !== null && $vendor->vendor_type === 'portfolio', 403);

        return $vendor;
    }

    /**
     * @return list<string>
     */
    private function ownedSamplePaths(Vendor $vendor): array
    {
        if (! is_array($vendor->starter_samples)) {
            return [];
        }

        return array_values(array_filter(
            $vendor->starter_samples,
            fn ($item): bool => is_string($item) && trim($item) !== ''
        ));
    }

    /**
     * @param  list<string>  $ownedPaths
     * @return array{collections: list<array{slug: string, label: string}>, hero_slots: array<string, string>, items: array<string, array<string, mixed>>}
     */
    private function normalizePortfolioMeta(Vendor $vendor, array $ownedPaths): array
    {
        $raw = is_array($vendor->portfolio_meta) ? $vendor->portfolio_meta : [];

        $collections = [];
        $seenSlugs = [];
        foreach (is_array($raw['collections'] ?? null) ? $raw['collections'] : [] as $col) {
            if (! is_array($col)) {
                continue;
            }
            $slug = trim((string) ($col['slug'] ?? ''));
            $label = trim((string) ($col['label'] ?? ''));
            if ($slug === '' || $label === '' || isset($seenSlugs[$slug])) {
                continue;
            }
            $seenSlugs[$slug] = true;
            $collections[] = ['slug' => $slug, 'label' => $label];
        }

        $heroSlots = [];
        foreach (is_array($raw['hero_slots'] ?? null) ? $raw['hero_slots'] : [] as $slotKey => $slotPath) {
            $slotStr = (string) $slotKey;
            if (! in_array($slotStr, ['1', '2', '3'], true) || ! is_string($slotPath) || $slotPath === '') {
                continue;
            }
            if (in_array($slotPath, $ownedPaths, true)) {
                $heroSlots[$slotStr] = $slotPath;
            }
        }
        if ($vendor->cover_image_path && in_array($vendor->cover_image_path, $ownedPaths, true)) {
            $heroSlots['1'] = $vendor->cover_image_path;
        }

        $items = [];
        foreach (is_array($raw['items'] ?? null) ? $raw['items'] : [] as $path => $itemData) {
            if (is_string($path) && is_array($itemData) && in_array($path, $ownedPaths, true)) {
                $items[$path] = $itemData;
            }
        }

        return [
            'collections' => $collections,
            'hero_slots' => $heroSlots,
            'items' => $items,
        ];
    }

    /**
     * @param  list<array{slug: string, label: string}>  $collections
     */
    private function validateOwnedCollectionSlug(?string $slug, array $collections): string
    {
        $slug = trim((string) $slug);
        if ($slug === '') {
            return '';
        }

        foreach ($collections as $col) {
            if ($col['slug'] === $slug) {
                return $slug;
            }
        }

        return '';
    }

    /**
     * @return list<string>
     */
    private function parseTagsInput(?string $raw): array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $parts = array_map(fn (string $tag): string => trim($tag), explode(',', $raw));
        $parts = array_values(array_unique(array_filter($parts, fn (string $tag): bool => $tag !== '')));

        return array_slice($parts, 0, 8);
    }

    private function resolveMediaUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'images/') || str_starts_with($path, '/images/')) {
            return asset(ltrim($path, '/'));
        }

        return Storage::disk('public')->url($path);
    }

    private function resolveRealFileSize(string $path, mixed $storedBytes = null): int
    {
        if (str_starts_with($path, 'images/') || str_starts_with($path, '/images/')) {
            $full = public_path(ltrim($path, '/'));

            return is_file($full) ? (int) filesize($full) : 0;
        }

        if (Storage::disk('public')->exists($path)) {
            return (int) Storage::disk('public')->size($path);
        }

        return is_numeric($storedBytes) && (int) $storedBytes >= 0 ? (int) $storedBytes : 0;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }
        if ($bytes < 1073741824) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        return number_format($bytes / 1073741824, 2).' GB';
    }
}
