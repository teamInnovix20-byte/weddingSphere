<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorInquiry;
use App\Models\VendorReview;
use App\Models\VendorUnavailableDate;
use App\Notifications\InquiryResponded;
use App\Services\VendorApplicationDocumentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorDashboardController extends Controller
{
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

        $upcomingThirtyDays = $confirmedInquiries->filter(function ($inq): bool {
            return $inq->wedding_date !== null
                && $inq->wedding_date->between(now()->startOfDay(), now()->addDays(30)->endOfDay());
        })->count();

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
            ->where('vendor_id', $vendor->id)
            ->latest()
            ->limit(2)
            ->get();

        return view('vendor.dashboard', [
            'user' => $user,
            'vendor' => $vendor,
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
    public function updateInquiry(Request $request, VendorInquiry $inquiry): RedirectResponse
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

        DB::transaction(function () use ($inquiry, $newStatus, $lockReason): void {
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

        $uploadedPaths = is_array($vendor->starter_samples) ? $vendor->starter_samples : [];

        return view('vendor.portfolio', [
            'user' => $user,
            'vendor' => $vendor,
            'classification' => Vendor::CLASSIFICATIONS[$vendor->vendor_type] ?? Vendor::CLASSIFICATIONS['portfolio'],
            'categoryLabel' => Vendor::allCategoryLabels()[$vendor->category] ?? ucfirst(str_replace('-', ' ', $vendor->category)),
            'inquiryStats' => $inquiryStats,
            'isPubliclyVisible' => $vendor->isPubliclyVisible(),
            'uploadedPaths' => $uploadedPaths,
        ]);
    }

    /**
     * Upload 1–5 portfolio showcase images onto the public disk for this vendor.
     */
    public function uploadPortfolioSample(Request $request): RedirectResponse
    {
        $vendor = $request->user()?->vendor;
        abort_unless($vendor !== null && $vendor->vendor_type === 'portfolio', 403);

        $validated = $request->validate([
            'samples' => ['required', 'array', 'min:1', 'max:5'],
            'samples.*' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'samples.required' => 'Please choose at least one JPG or PNG image to upload.',
            'samples.max' => 'You can upload up to 5 showcase images at a time.',
        ]);

        $existing = is_array($vendor->starter_samples) ? $vendor->starter_samples : [];
        $added = [];

        foreach ($validated['samples'] as $file) {
            $added[] = $file->store('vendor-samples', 'public');
        }

        $vendor->starter_samples = array_values(array_merge($added, $existing));
        if (! $vendor->cover_image_path && isset($added[0])) {
            $vendor->cover_image_path = $added[0];
        }
        $vendor->save();

        $count = count($added);

        return back()->with('status', "Uploaded {$count} high-resolution ".($count === 1 ? 'image' : 'images').' to your Portfolio & Gallery.');
    }

    /**
     * Set one of the vendor's uploaded or curated images as their primary cover photo.
     */
    public function setPortfolioCover(Request $request): RedirectResponse
    {
        $vendor = $request->user()?->vendor;
        abort_unless($vendor !== null && $vendor->vendor_type === 'portfolio', 403);

        $validated = $request->validate([
            'path' => ['required', 'string', 'max:2048'],
        ]);

        $path = $validated['path'];
        $ownedSamples = is_array($vendor->starter_samples) ? $vendor->starter_samples : [];
        $allowedEditorial = [
            'images/vendors/photo-kandyan-poruwa.jpg',
            'images/vendors/bridal-makeup-jewellery.jpg',
            'images/vendors/floral-poruwa-decor.jpg',
            'images/vendors/photo-tea-highlands.jpg',
            'images/vendors/photo-beach-sunset.jpg',
            'images/vendors/photo-church-gala.jpg',
            'images/vendors/venue-grand-ballroom.jpg',
        ];

        abort_unless(in_array($path, $ownedSamples, true) || in_array($path, $allowedEditorial, true), 403);

        $vendor->cover_image_path = $path;
        $vendor->save();

        return back()->with('status', 'Primary cover photo updated on your storefront.');
    }

    /**
     * Remove an uploaded portfolio sample from the vendor's gallery and storage.
     */
    public function deletePortfolioSample(Request $request): RedirectResponse
    {
        $vendor = $request->user()?->vendor;
        abort_unless($vendor !== null && $vendor->vendor_type === 'portfolio', 403);

        $validated = $request->validate([
            'path' => ['required', 'string', 'max:2048'],
        ]);

        $path = $validated['path'];
        $samples = is_array($vendor->starter_samples) ? $vendor->starter_samples : [];

        abort_unless(in_array($path, $samples, true), 404);

        $remaining = array_values(array_filter($samples, fn (string $item) => $item !== $path));
        $vendor->starter_samples = $remaining;

        if ($vendor->cover_image_path === $path) {
            $vendor->cover_image_path = $remaining[0] ?? null;
        }

        $vendor->save();
        Storage::disk('public')->delete($path);

        return back()->with('status', 'Portfolio image removed from your showcase.');
    }
}
