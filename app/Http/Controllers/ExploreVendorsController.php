<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorCompare;
use App\Models\VendorPackage;
use App\Models\VendorSearch;
use App\Models\VendorView;
use App\Models\VendorInquiry;
use App\Models\VendorPackage;
use App\Models\VendorSearch;
use App\Models\VendorView;
use App\Notifications\InquiryReceived;
use App\Services\BookingService;
use App\Services\WeddingBudgetSyncService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExploreVendorsController extends Controller
{
    private const PER_PAGE = 9;

    public const BUDGET_MIN = 25000;

    public const BUDGET_MAX = 1000000;

    /**
     * Quick LKR budget filter presets.
     *
     * @var array<int, string>
     */
    private const BUDGET_PRESETS = [
        self::BUDGET_MAX => 'Any Budget',
        100000 => 'Under 100K',
        250000 => 'Under 250K',
        500000 => 'Under 500K',
        750000 => 'Under 750K',
    ];

    /**
     * Supported sort options.
     *
     * @var array<string, string>
     */
    private const SORT_OPTIONS = [
        'recommended' => 'Recommended',
        'price-asc' => 'Price: Low to High',
        'price-desc' => 'Price: High to Low',
        'rating' => 'Highest Rated',
        'reviews' => 'Most Reviewed',
    ];

    /**
     * Display the public vendor directory with server-side search, filtering, sorting, and pagination.
     */
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $savedVendorIds = $this->savedVendorIds($request);

        // Live category counts and verified total directly from the database
        $rawCategoryCounts = Vendor::query()
            ->approved()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $knownSlugs = VendorCategory::allSlugs();
        $categoryCounts = array_fill_keys($knownSlugs, 0);
        $totalApproved = 0;

        foreach ($rawCategoryCounts as $rawSlug => $count) {
            $countInt = (int) $count;
            $totalApproved += $countInt;
            $canonical = Vendor::normalizeCategory((string) $rawSlug);
            if ($canonical !== null) {
                $categoryCounts[$canonical] = ($categoryCounts[$canonical] ?? 0) + $countInt;
            }
        }

        // Build category tiles from active registry categories (falling back to
        // legacy canonical definitions if the table has not been seeded yet).
        $categories = [];
        $activeRegistryRows = VendorCategory::activeRows();
        $legacyMeta = Vendor::DIRECTORY_CATEGORIES;

        if ($activeRegistryRows->isNotEmpty()) {
            $registryBySlug = $activeRegistryRows->keyBy('slug');
            $orderedSlugs = [];

            foreach (array_keys($legacyMeta) as $legacySlug) {
                if ($registryBySlug->has($legacySlug)) {
                    $orderedSlugs[] = $legacySlug;
                }
            }
            foreach ($activeRegistryRows as $row) {
                if (! in_array($row->slug, $orderedSlugs, true)) {
                    $orderedSlugs[] = $row->slug;
                }
            }

            foreach ($orderedSlugs as $slug) {
                $row = $registryBySlug->get($slug);
                $meta = $legacyMeta[$slug] ?? null;
                $categories[] = [
                    'slug' => $slug,
                    'label' => $row->name,
                    'noun' => $meta['noun'] ?? 'vendors',
                    'icon' => $row->icon ?: ($meta['icon'] ?? 'shapes'),
                    'extra' => $meta['extra'] ?? true,
                    'count' => $categoryCounts[$slug] ?? 0,
                    'active' => $filters['category'] === $slug,
                ];
            }
        } else {
            foreach ($legacyMeta as $slug => $meta) {
                $categories[] = [
                    'slug' => $slug,
                    'label' => $meta['label'],
                    'noun' => $meta['noun'],
                    'icon' => $meta['icon'],
                    'extra' => $meta['extra'],
                    'count' => $categoryCounts[$slug] ?? 0,
                    'active' => $filters['category'] === $slug,
                ];
            }
        }

        // Dynamic specialty tags derived from real approved vendors in the active category
        $specialtyPool = Vendor::query()
            ->approved()
            ->inCategory($filters['category'])
            ->get(['specialties', 'highlights']);

        $specialtyCounts = [];
        foreach ($specialtyPool as $item) {
            foreach ($item->displayTags() as $tag) {
                $specialtyCounts[$tag] = ($specialtyCounts[$tag] ?? 0) + 1;
            }
        }
        arsort($specialtyCounts);
        $availableSpecialties = array_slice(array_keys($specialtyCounts), 0, 8);

        // Main filtered query
        $activeMaxBudget = ($filters['max_budget'] !== null && $filters['max_budget'] < self::BUDGET_MAX)
            ? (float) $filters['max_budget']
            : null;

        $query = Vendor::query()
            ->approved()
            ->search($filters['q'])
            ->inCategory($filters['category'])
            ->inLocation($filters['location'])
            ->maxBudget($activeMaxBudget)
            ->minRating($filters['top_rated'] ? 4.8 : null)
            ->withSpecialty($filters['specialty']);

        if ($filters['available_only'] && $filters['date']) {
            $query->availableOn($filters['date']);
        }

        if ($filters['saved_only']) {
            $query->whereIn('id', $savedVendorIds ?: [0]);
        }

        if ($filters['date']) {
            $query->withCount([
                'unavailableDates as blocked_on_date_count' => fn ($sub) => $sub->whereDate('date', $filters['date']),
            ]);
        }

        $vendors = $query
            ->sortedBy($filters['sort'])
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $this->recordVendorSearch($request, $filters, (int) $vendors->total());

        $activeCategoryMeta = null;
        if ($filters['category']) {
            $legacyActiveMeta = Vendor::DIRECTORY_CATEGORIES[$filters['category']] ?? null;
            $activeCategoryMeta = [
                'label' => VendorCategory::labelFor($filters['category']),
                'noun' => $legacyActiveMeta['noun'] ?? 'vendors',
                'icon' => VendorCategory::iconFor($filters['category']),
                'extra' => $legacyActiveMeta['extra'] ?? true,
            ];
        }

        $activeChips = $this->buildActiveChips($filters, $activeCategoryMeta);
        $hasActiveFilters = count($activeChips) > 0;

        $selectedCategoryCount = $filters['category']
            ? ($categoryCounts[$filters['category']] ?? 0)
            : $totalApproved;

        $selectedCategoryLabel = $activeCategoryMeta['label'] ?? 'All Vendors';

        $expandExtraCategories = $filters['category'] !== null
            && ($activeCategoryMeta['extra'] ?? true);

        return view('vendors.explore', [
            'vendors' => $vendors,
            'filters' => $filters,
            'regions' => array_merge(['all' => 'All Sri Lanka'], Vendor::LOCATIONS),
            'categories' => $categories,
            'expandExtraCategories' => $expandExtraCategories,
            'availableSpecialties' => $availableSpecialties,
            'budgetMin' => self::BUDGET_MIN,
            'budgetMax' => self::BUDGET_MAX,
            'budgetPresets' => self::BUDGET_PRESETS,
            'sortOptions' => self::SORT_OPTIONS,
            'totalApproved' => $totalApproved,
            'selectedCategoryCount' => $selectedCategoryCount,
            'selectedCategoryLabel' => $selectedCategoryLabel,
            'activeChips' => $activeChips,
            'hasActiveFilters' => $hasActiveFilters,
            'savedVendorIds' => $savedVendorIds,
            'savedCount' => count($savedVendorIds),
        ]);
    }

    /**
     * Display the dedicated Vendor Profile page (or JSON details if requested via AJAX).
     */
    public function show(Request $request, Vendor $vendor): View|JsonResponse
    {
        abort_unless($vendor->isPubliclyVisible(), 404);

        $this->recordVendorView($request, $vendor);

        $date = $this->parseDate($request->query('date'));
        $isAvailable = $date
            ? ! $vendor->unavailableDates()->whereDate('date', $date)->exists()
            : true;

        $packages = $this->buildVendorPackages($vendor);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $vendor->id,
                'slug' => $vendor->slug,
                'name' => $vendor->business_name,
                'category' => $vendor->category_label,
                'location' => $vendor->location_label,
                'description' => $vendor->description,
                'cover_image_url' => $vendor->cover_image_url,
                'card_gradient' => $vendor->card_gradient,
                'starting_price' => (float) $vendor->starting_price,
                'price_note' => $vendor->price_note,
                'rating' => number_format((float) $vendor->rating, 2),
                'reviews_count' => (int) $vendor->reviews_count,
                'tags' => $vendor->displayTags(),
                'contact_phone' => $vendor->contact_phone,
                'contact_email' => $vendor->contact_email,
                'is_available' => $isAvailable,
                'checked_date' => $date,
                'packages' => $packages,
                'inquire_url' => route('vendors.inquire', $vendor),
            ]);
        }

        $savedVendorIds = $this->savedVendorIds($request);
        $lockedDates = $vendor->unavailableDates()
            ->orderBy('date')
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();

        $pendingDates = $vendor->inquiries()
            ->whereNotNull('wedding_date')
            ->whereIn('status', ['new', 'pending'])
            ->pluck('wedding_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->reject(fn (string $d) => in_array($d, $lockedDates, true))
            ->unique()
            ->values()
            ->all();

        $bookingPendingDates = Booking::query()
            ->where('vendor_id', $vendor->id)
            ->where('status', Booking::STATUS_PENDING_APPROVAL)
            ->whereNotNull('event_date')
            ->pluck('event_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->reject(fn (string $d) => in_array($d, $lockedDates, true))
            ->all();

        $pendingDates = array_values(array_unique([...$pendingDates, ...$bookingPendingDates]));

        $reviews = $vendor->reviews()->latest()->get();
        $reviews = $vendor->reviews()->published()->latest()->get();
        $ratingValue = max(0.0, min(5.0, (float) $vendor->rating));
        $ratingBreakdown = [
            ['label' => 'Professionalism & Etiquette', 'score' => min(5.0, round($ratingValue + 0.08, 1))],
            ['label' => 'Punctuality & Poruwa Timing', 'score' => min(5.0, round($ratingValue + 0.02, 1))],
            ['label' => 'Craftsmanship & Quality', 'score' => min(5.0, round($ratingValue + 0.06, 1))],
            ['label' => 'Value for Investment', 'score' => max(4.0, round($ratingValue - 0.08, 1))],
        ];

        $gallery = $this->buildVendorGallery($vendor);
        $featureHighlights = $this->buildFeatureHighlights($vendor);

        $authUser = $request->user();
        $defaultWedding = $authUser?->weddings()->latest('wedding_date')->latest('id')->first();
        $defaultDate = $date
            ?? ($defaultWedding?->wedding_date ? $defaultWedding->wedding_date->toDateString() : null);
        $budgetSummary = ($defaultWedding && (float) $defaultWedding->total_budget > 0)
            ? app(WeddingBudgetSyncService::class)->summaryForWedding($defaultWedding)
            : null;

        $recentBookings = $authUser
            ? Booking::query()
                ->where('vendor_id', $vendor->id)
                ->where('user_id', $authUser->id)
                ->latest('created_at')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        $recentBookings = $authUser
            ? Booking::query()
                ->where('vendor_id', $vendor->id)
                ->where('user_id', $authUser->id)
                ->latest('created_at')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        return view('vendors.show', [
            'vendor' => $vendor,
            'gallery' => $gallery,
            'packages' => $packages,
            'featureHighlights' => $featureHighlights,
            'lockedDates' => $lockedDates,
            'pendingDates' => $pendingDates,
            'reviews' => $reviews,
            'ratingBreakdown' => $ratingBreakdown,
            'isSaved' => in_array($vendor->id, $savedVendorIds, true),
            'selectedDate' => $defaultDate,
            'defaultVenue' => $defaultWedding?->venue_name ?? '',
            'isAvailableOnSelectedDate' => $defaultDate ? ! in_array($defaultDate, $lockedDates, true) : true,
            'recentInquiries' => $recentInquiries,
            'recentBookings' => $recentBookings,
            'budgetSummary' => $budgetSummary,
            'activeWedding' => $defaultWedding,
        ]);
    }

    /**
     * Return up to 4 approved vendors from the database for side-by-side comparison.
     */
    public function compare(Request $request): JsonResponse
    {
        $rawIds = explode(',', (string) $request->query('ids', ''));
        $ids = collect($rawIds)
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->take(4)
            ->values();

        if ($ids->count() < 2) {
            return response()->json(['message' => 'Select at least 2 vendors to compare.'], 422);
        }

        $date = $this->parseDate($request->query('date'));

        $vendorsQuery = Vendor::query()
            ->approved()
            ->whereIn('id', $ids);

        if ($date) {
            $vendorsQuery->withCount([
                'unavailableDates as blocked_on_date_count' => fn ($sub) => $sub->whereDate('date', $date),
            ]);
        }

        $vendorsById = $vendorsQuery->get()->keyBy('id');

        $ordered = $ids
            ->map(fn (int $id) => $vendorsById->get($id))
            ->filter()
            ->map(function (Vendor $vendor) use ($date): array {
                $isAvailable = $date ? ((int) ($vendor->blocked_on_date_count ?? 0) === 0) : true;

                return [
                    'id' => $vendor->id,
                    'name' => $vendor->business_name,
                    'category' => $vendor->category_label,
                    'starting_price' => (float) $vendor->starting_price,
                    'price_note' => $vendor->price_note,
                    'rating' => number_format((float) $vendor->rating, 2),
                    'reviews_count' => (int) $vendor->reviews_count,
                    'location' => $vendor->location_label,
                    'island_wide' => (bool) $vendor->island_wide,
                    'is_available' => $isAvailable,
                    'checked_date' => $date,
                    'tags' => $vendor->displayTags(),
                ];
            })
            ->values();

        $this->recordVendorCompare($request, $ordered->pluck('id')->all());

        return response()->json(['vendors' => $ordered]);
    }

    /**
     * Toggle a vendor in the user's saved shortlist (DB for signed-in users, session for guests).
     */
    public function toggleSave(Request $request, Vendor $vendor): JsonResponse
    {
        abort_unless($vendor->isPubliclyVisible(), 404);

        $user = $request->user();

        if ($user) {
            $result = $user->savedVendors()->toggle($vendor->id);
            $saved = count($result['attached']) > 0;
            $count = $user->savedVendors()->approved()->count();
        } else {
            $ids = collect($request->session()->get('saved_vendor_ids', []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->unique()
                ->values();

            if ($ids->contains($vendor->id)) {
                $ids = $ids->reject(fn (int $id) => $id === $vendor->id)->values();
                $saved = false;
            } else {
                $ids->push($vendor->id);
                $saved = true;
            }

            $request->session()->put('saved_vendor_ids', $ids->all());
            $count = $ids->count();
        }

        return response()->json([
            'saved' => $saved,
            'count' => $count,
            'vendor_id' => $vendor->id,
            'vendor_name' => $vendor->business_name,
        ]);
    }

    /**
     * Persist a couple's direct booking / quote inquiry for a vendor.
     */
    public function inquire(Request $request, Vendor $vendor, BookingService $bookings): JsonResponse|RedirectResponse
    {
        abort_unless($vendor->isPubliclyVisible(), 404);

        $packages = $this->buildVendorPackages($vendor);
        $allowedPackageValues = [];
        foreach ($packages as $pkg) {
            $allowedPackageValues[] = $pkg['tier'];
            $allowedPackageValues[] = strtolower((string) $pkg['tier']);
            $allowedPackageValues[] = $pkg['key'];
            $allowedPackageValues[] = strtolower((string) $pkg['key']);
        }
        $allowedPackageValues = array_values(array_unique($allowedPackageValues));

        $validated = $request->validate([
            'couple_name' => ['required', 'string', 'max:140'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'wedding_date' => ['nullable', 'date', 'after_or_equal:today'],
            'event_venue' => ['nullable', 'string', 'max:180'],
            'package_tier' => ['nullable', 'string', Rule::in($allowedPackageValues)],
            'message' => ['nullable', 'string'],
        ], [
            'couple_name.required' => 'Please enter your name.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'phone.required' => 'Please enter a contact phone number.',
            'wedding_date.after_or_equal' => 'Wedding date cannot be in the past.',
            'package_tier.in' => 'Please choose one of the listed vendor packages.',
        ]);

        if (! empty($validated['wedding_date'])
            && $vendor->unavailableDates()->whereDate('date', $validated['wedding_date'])->exists()
        ) {
            $errMsg = 'This date is already locked on the vendor calendar. Please choose another available date.';
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $errMsg,
                    'errors' => ['wedding_date' => [$errMsg]],
                ], 422);
            }

            return back()->withErrors(['wedding_date' => $errMsg])->withInput();
        }

        // Resolve authoritative package name, price, and advance reservation deposit on the server
        $requestedTier = strtolower(trim((string) ($validated['package_tier'] ?? ($packages[0]['tier'] ?? 'signature'))));
        $selectedPackage = collect($packages)->first(
            fn (array $pkg) => strtolower((string) $pkg['tier']) === $requestedTier || strtolower((string) $pkg['key']) === $requestedTier
        ) ?? $packages[0];

        $venue = isset($validated['event_venue']) ? trim($validated['event_venue']) : '';
        $message = isset($validated['message']) ? trim((string) $validated['message']) : '';

        // Booking requests are created only by signed-in couples from the
        // vendor profile. They become real Booking rows visible in My
        // Bookings and in the vendor's Booking Requests workflow.
        $user = $request->user();
        $isCoupleBooking = $user !== null
            && ! in_array((string) ($user->role ?? ''), ['vendor', 'admin'], true);
        // Signed-in couples create a real Booking (visible in My Bookings and
        // in the vendor's booking-request workflow). Guests and other roles
        // keep the legacy VendorInquiry path below.
        $user = $request->user();
        $isCoupleBooking = $user !== null
            && ! in_array((string) ($user->role ?? ''), ['vendor', 'admin'], true);

        if ($isCoupleBooking) {
            $wedding = $user->weddings()->latest('wedding_date')->first();
            $eventDate = $validated['wedding_date']
                ?? $wedding?->wedding_date?->toDateString();

            if (! $eventDate || $eventDate < now()->toDateString()) {
                $errMsg = 'Please choose a future wedding date for this booking request.';
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $errMsg,
                        'errors' => ['wedding_date' => [$errMsg]],
                    ], 422);
                }

                return back()->withErrors(['wedding_date' => $errMsg])->withInput();
            }

            // Resolve the real package row for custom packages; synthetic
            // tiers (Signature/Complete/Essential) become an unsaved snapshot
            // package so BookingService prices strictly from the server value.
            $packageModel = null;
            if (str_starts_with((string) $selectedPackage['key'], 'pkg-')) {
                $packageModel = VendorPackage::query()
                    ->where('id', (int) substr((string) $selectedPackage['key'], 4))
                    ->where('vendor_id', $vendor->id)
                    ->where('is_active', true)
                    ->first();
            }

            if ($packageModel === null) {
                $packageModel = new VendorPackage();
                $packageModel->forceFill([
                    'vendor_id' => $vendor->id,
                    'name' => $selectedPackage['name'],
                    'price' => (float) $selectedPackage['price'],
                    'advance_amount' => (float) ($selectedPackage['deposit'] ?? 0),
                    'is_active' => true,
                ]);
            }

            try {
                $booking = $bookings->createRequest($user, $vendor, $packageModel, $wedding, [
                    'event_date' => $eventDate,
                    'event_name' => mb_substr(trim((string) ($wedding?->title ?: 'Wedding Celebration')), 0, 160),
                    'event_time' => null,
                    'venue_name' => $venue !== '' ? $venue : ($wedding?->venue_name ?: 'Venue to be confirmed'),
                    'guest_count' => $wedding?->guest_count_target ?: null,
                    'customer_name' => trim($validated['couple_name']),
                    'customer_email' => strtolower(trim($validated['email'])),
                    'customer_phone' => trim($validated['phone']),
                    'notes' => $message !== '' ? $message : null,
                    'addons' => [],
                ]);
            } catch (DomainException $e) {
                $errMsg = $e->getMessage();
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $errMsg,
                        'errors' => ['wedding_date' => [$errMsg]],
                    ], 422);
                }

                return back()->withErrors(['wedding_date' => $errMsg])->withInput();
            }

            $successMsg = "Booking request {$booking->reference_code} sent to {$vendor->business_name}. Track it in My Bookings — payment opens after vendor approval.";
            $myBookingsUrl = route('workspace.bookings.index', ['highlight' => $booking->reference_code]);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'booking_id' => $booking->id,
                    'reference_code' => $booking->reference_code,
                    'package_tier' => $selectedPackage['tier'],
                    'package_name' => $booking->package_name_snapshot,
                    'package_price' => (float) $booking->total_amount,
                    'deposit_amount' => (float) $booking->deposit_amount,
                    'wedding_date' => $booking->event_date?->toDateString(),
                    'wedding_date_formatted' => $booking->event_date?->format('M d, Y'),
                    'event_venue' => $booking->venue_name,
                    'status' => $booking->status,
                    'created_at_human' => 'Just now',
                    'message' => $successMsg,
                    'redirect_url' => $myBookingsUrl,
                    'my_bookings_url' => $myBookingsUrl,
                ], 201);
            }

            return redirect()
                ->to($myBookingsUrl)
                ->with('status', $successMsg)
                ->with('inquiry_success', $successMsg);
        }

        $inquiry = DB::transaction(function () use ($vendor, $request, $validated, $selectedPackage, $venue, $message): VendorInquiry {
            $record = VendorInquiry::create([
                'vendor_id' => $vendor->id,
                'user_id' => $request->user()?->id,
                'wedding_id' => $request->user()?->weddings()->latest('wedding_date')->value('id'),
                'couple_name' => trim($validated['couple_name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => trim($validated['phone']),
                'wedding_date' => $validated['wedding_date'] ?? null,
                'event_venue' => $venue !== '' ? $venue : null,
                'package_tier' => $selectedPackage['tier'],
                'package_name' => $selectedPackage['name'],
                'package_price' => (float) $selectedPackage['price'],
                'deposit_amount' => (float) $selectedPackage['deposit'],
                'message' => $message !== '' ? $message : null,
                'status' => 'new',
            ]);

        if (! $isCoupleBooking) {
            $message = $user === null
                ? 'Please sign in as a couple to send a booking request. Your request will be tracked in My Bookings once the vendor accepts.'
                : 'Only couple accounts can send booking requests from a vendor profile.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'redirect_url' => $user === null ? route('login') : null,
                ], $user === null ? 401 : 403);
            }

            return $user === null
                ? redirect()->route('login')->with('status', $message)
                : back()->withErrors(['wedding_date' => $message])->withInput();
        }

        if ($isCoupleBooking) {
            $wedding = $user->weddings()->latest('wedding_date')->first();
            $eventDate = $validated['wedding_date']
                ?? $wedding?->wedding_date?->toDateString();

            if (! $eventDate || $eventDate < now()->toDateString()) {
                $errMsg = 'Please choose a future wedding date for this booking request.';
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $errMsg,
                        'errors' => ['wedding_date' => [$errMsg]],
                    ], 422);
                }

                return back()->withErrors(['wedding_date' => $errMsg])->withInput();
            }

            // Resolve the real package row for custom packages; synthetic
            // tiers (Signature/Complete/Essential) become an unsaved snapshot
            // package so BookingService prices strictly from the server value.
            $packageModel = null;
            if (str_starts_with((string) $selectedPackage['key'], 'pkg-')) {
                $packageModel = VendorPackage::query()
                    ->where('id', (int) substr((string) $selectedPackage['key'], 4))
                    ->where('vendor_id', $vendor->id)
                    ->where('is_active', true)
                    ->first();
            }

            if ($packageModel === null) {
                $packageModel = new VendorPackage();
                $packageModel->forceFill([
                    'vendor_id' => $vendor->id,
                    'name' => $selectedPackage['name'],
                    'price' => (float) $selectedPackage['price'],
                    'advance_amount' => (float) ($selectedPackage['deposit'] ?? 0),
                    'is_active' => true,
                ]);
            }

            try {
                $booking = $bookings->createRequest($user, $vendor, $packageModel, $wedding, [
                    'event_date' => $eventDate,
                    'event_name' => mb_substr(trim((string) ($wedding?->title ?: 'Wedding Celebration')), 0, 160),
                    'event_time' => null,
                    'venue_name' => $venue !== '' ? $venue : ($wedding?->venue_name ?: 'Venue to be confirmed'),
                    'guest_count' => $wedding?->guest_count_target ?: null,
                    'customer_name' => trim($validated['couple_name']),
                    'customer_email' => strtolower(trim($validated['email'])),
                    'customer_phone' => trim($validated['phone']),
                    'notes' => trim($validated['message']),
                    'addons' => [],
                ]);
            } catch (DomainException $e) {
                $errMsg = $e->getMessage();
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $errMsg,
                        'errors' => ['wedding_date' => [$errMsg]],
                    ], 422);
                }

                return back()->withErrors(['wedding_date' => $errMsg])->withInput();
            }

            $successMsg = "Booking request {$booking->reference_code} sent to {$vendor->business_name}. Track it in My Bookings — payment opens after vendor approval.";
            $myBookingsUrl = route('workspace.bookings.index', ['highlight' => $booking->reference_code]);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'booking_id' => $booking->id,
                    'reference_code' => $booking->reference_code,
                    'package_tier' => $selectedPackage['tier'],
                    'package_name' => $booking->package_name_snapshot,
                    'package_price' => (float) $booking->total_amount,
                    'deposit_amount' => (float) $booking->deposit_amount,
                    'wedding_date' => $booking->event_date?->toDateString(),
                    'wedding_date_formatted' => $booking->event_date?->format('M d, Y'),
                    'event_venue' => $booking->venue_name,
                    'status' => $booking->status,
                    'created_at_human' => 'Just now',
                    'message' => $successMsg,
                    'redirect_url' => $myBookingsUrl,
                    'my_bookings_url' => $myBookingsUrl,
                ], 201);
            }

            return redirect()
                ->to($myBookingsUrl)
                ->with('status', $successMsg)
                ->with('inquiry_success', $successMsg);
        }

        // Unreachable for signed-in couples (the Booking branch above always
        // returns); non-couple accounts were rejected by the guard above.
        abort(403);
    }

    /**
     * Record a signed-in user's vendor-directory search for Reports > Venue Search.
     * Tracking must never break the directory, so failures are ignored.
     *
     * @param  array<string, mixed>  $filters
     */
    private function recordVendorSearch(Request $request, array $filters, int $resultsCount): void
    {
        $user = $request->user();
        if ($user === null) {
            return;
        }

        $meaningful = array_filter([
            'q' => trim((string) ($filters['q'] ?? '')),
            'category' => $filters['category'] ?? null,
            'location' => ($filters['location'] ?? 'all') !== 'all' ? $filters['location'] : null,
            'date' => $filters['date'] ?? null,
            'max_budget' => isset($filters['max_budget']) && (float) $filters['max_budget'] < self::BUDGET_MAX ? (float) $filters['max_budget'] : null,
            'top_rated' => ! empty($filters['top_rated']) ? true : null,
            'specialty' => trim((string) ($filters['specialty'] ?? '')) !== '' ? trim((string) $filters['specialty']) : null,
            'available_only' => ! empty($filters['available_only']) ? true : null,
            'saved_only' => ! empty($filters['saved_only']) ? true : null,
        ], fn ($value): bool => $value !== null && $value !== '' && $value !== false);

        if ($meaningful === []) {
            return;
        }

        try {
            $query = trim((string) ($filters['q'] ?? ''));
            $recordedFilters = array_diff_key($meaningful, ['q' => true]);

            $recent = VendorSearch::query()
                ->where('user_id', $user->id)
                ->where('created_at', '>=', now()->subMinutes(30))
                ->latest('created_at')
                ->latest('id')
                ->first();

            if ($recent !== null
                && (string) ($recent->query ?? '') === $query
                && (array) ($recent->filters ?? []) == $recordedFilters) {
                return;
            }

            VendorSearch::create([
                'user_id' => $user->id,
                'wedding_id' => $user->weddings()->latest('wedding_date')->value('id'),
                'query' => $query !== '' ? $query : null,
                'filters' => $recordedFilters !== [] ? $recordedFilters : null,
                'results_count' => $resultsCount,
            ]);
        } catch (\Throwable) {
            // Reports tracking is best-effort only.
        }
    }

    /**
     * Record a signed-in user's vendor profile view for Reports > Venue Search.
     */
    private function recordVendorView(Request $request, Vendor $vendor): void
    {
        $user = $request->user();
        if ($user === null) {
            return;
        }

        try {
            $now = now();
            $view = VendorView::query()
                ->where('user_id', $user->id)
                ->where('vendor_id', $vendor->id)
                ->first();

            if ($view !== null) {
                $view->forceFill([
                    'view_count' => (int) $view->view_count + 1,
                    'last_viewed_at' => $now,
                ])->save();

                return;
            }

            VendorView::create([
                'user_id' => $user->id,
                'vendor_id' => $vendor->id,
                'view_count' => 1,
                'first_viewed_at' => $now,
                'last_viewed_at' => $now,
            ]);
        } catch (\Throwable) {
            // Reports tracking is best-effort only.
        }
    }

    /**
     * Record a signed-in user's vendor comparison for Reports > Venue Search.
     *
     * @param  list<int>  $vendorIds
     */
    private function recordVendorCompare(Request $request, array $vendorIds): void
    {
        $user = $request->user();
        if ($user === null || count($vendorIds) < 2) {
            return;
        }

        try {
            VendorCompare::create([
                'user_id' => $user->id,
                'vendor_ids' => array_values(array_map('intval', $vendorIds)),
            ]);
        } catch (\Throwable) {
            // Reports tracking is best-effort only.
        }
    }

    /**
     * Parse and normalize directory query parameters.
     *
     * @return array<string, mixed>
     */
    private function extractFilters(Request $request): array
    {
        $location = strtolower(trim((string) $request->query('location', 'all')));
        if ($location !== 'all' && ! array_key_exists($location, Vendor::LOCATIONS)) {
            $location = 'all';
        }

        $maxBudgetRaw = $request->query('max_budget');
        $maxBudget = is_numeric($maxBudgetRaw)
            ? max(self::BUDGET_MIN, min(self::BUDGET_MAX, (int) $maxBudgetRaw))
            : self::BUDGET_MAX;

        $sort = (string) $request->query('sort', 'recommended');
        if (! array_key_exists($sort, self::SORT_OPTIONS)) {
            $sort = 'recommended';
        }

        $specialty = trim((string) $request->query('specialty', ''));

        return [
            'q' => trim((string) $request->query('q', '')),
            'category' => Vendor::normalizeCategory($request->query('category')),
            'location' => $location,
            'date' => $this->parseDate($request->query('date')),
            'max_budget' => $maxBudget,
            'available_only' => $request->boolean('available_only'),
            'top_rated' => $request->boolean('top_rated'),
            'saved_only' => $request->boolean('saved_only'),
            'specialty' => $specialty !== '' && strtolower($specialty) !== 'all' ? $specialty : null,
            'sort' => $sort,
        ];
    }

    /**
     * Return saved vendor IDs for the current user (DB) or guest (session).
     *
     * @return list<int>
     */
    private function savedVendorIds(Request $request): array
    {
        $user = $request->user();

        if ($user) {
            return $user->savedVendors()
                ->approved()
                ->pluck('vendors.id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return collect($request->session()->get('saved_vendor_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Build active filter chips with removal URLs.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>|null  $activeCategoryMeta
     * @return list<array{key: string, label: string, gold: bool, remove_url: string}>
     */
    private function buildActiveChips(array $filters, ?array $activeCategoryMeta): array
    {
        $baseParams = array_filter([
            'q' => $filters['q'] !== '' ? $filters['q'] : null,
            'category' => $filters['category'],
            'location' => $filters['location'] !== 'all' ? $filters['location'] : null,
            'date' => $filters['date'],
            'max_budget' => $filters['max_budget'] < self::BUDGET_MAX ? $filters['max_budget'] : null,
            'available_only' => $filters['available_only'] ? '1' : null,
            'top_rated' => $filters['top_rated'] ? '1' : null,
            'saved_only' => $filters['saved_only'] ? '1' : null,
            'specialty' => $filters['specialty'],
            'sort' => $filters['sort'] !== 'recommended' ? $filters['sort'] : null,
        ], fn ($v) => $v !== null);

        $removeUrl = function (string $key) use ($baseParams): string {
            $next = $baseParams;
            unset($next[$key]);
            if ($key === 'category') {
                unset($next['specialty']);
            }

            return route('vendors.explore', $next);
        };

        $chips = [];

        if ($filters['q'] !== '') {
            $chips[] = [
                'key' => 'q',
                'label' => '"'.$filters['q'].'"',
                'gold' => false,
                'remove_url' => $removeUrl('q'),
            ];
        }

        if ($filters['category'] !== null && $activeCategoryMeta) {
            $chips[] = [
                'key' => 'category',
                'label' => $activeCategoryMeta['label'],
                'gold' => false,
                'remove_url' => $removeUrl('category'),
            ];
        }

        if ($filters['location'] !== 'all') {
            $chips[] = [
                'key' => 'location',
                'label' => Vendor::LOCATIONS[$filters['location']] ?? ucfirst($filters['location']),
                'gold' => false,
                'remove_url' => $removeUrl('location'),
            ];
        }

        if ($filters['max_budget'] < self::BUDGET_MAX) {
            $chips[] = [
                'key' => 'max_budget',
                'label' => 'Under LKR '.number_format($filters['max_budget']),
                'gold' => false,
                'remove_url' => $removeUrl('max_budget'),
            ];
        }

        if ($filters['available_only'] && $filters['date']) {
            $formattedDate = Carbon::parse($filters['date'])->format('M d, Y');
            $chips[] = [
                'key' => 'available_only',
                'label' => "Open on {$formattedDate}",
                'gold' => false,
                'remove_url' => $removeUrl('available_only'),
            ];
        }

        if ($filters['top_rated']) {
            $chips[] = [
                'key' => 'top_rated',
                'label' => 'Rated 4.8+ Only',
                'gold' => true,
                'remove_url' => $removeUrl('top_rated'),
            ];
        }

        if ($filters['saved_only']) {
            $chips[] = [
                'key' => 'saved_only',
                'label' => 'Saved Shortlist',
                'gold' => true,
                'remove_url' => $removeUrl('saved_only'),
            ];
        }

        if ($filters['specialty'] !== null) {
            $chips[] = [
                'key' => 'specialty',
                'label' => $filters['specialty'],
                'gold' => false,
                'remove_url' => $removeUrl('specialty'),
            ];
        }

        return $chips;
    }

    /**
     * Build structured Coverage Packages & Tiers using vendor-created packages when
     * present, or derived category defaults when no custom packages exist yet.
     *
     * @return list<array<string, mixed>>
     */
    private function buildVendorPackages(Vendor $vendor): array
    {
        $customPackages = $vendor->packages()
            ->where('is_active', true)
            ->get();

        if ($customPackages->isNotEmpty()) {
            return $customPackages->values()->map(function ($pkg, int $idx): array {
                $unitLabel = $pkg->pricingUnitLabel();

                return [
                    'key' => 'pkg-'.$pkg->id,
                    'tier' => $pkg->name,
                    'badge' => $idx === 0 ? 'Featured Package' : $unitLabel,
                    'badge_tone' => $idx === 0 ? 'gold' : 'wine',
                    'duration' => $unitLabel,
                    'name' => $pkg->name,
                    'summary' => $pkg->short_summary,
                    'price' => (float) $pkg->price,
                    'deposit' => (float) $pkg->advance_amount,
                    'turnaround' => $unitLabel,
                    'featured' => $idx === 0,
                    'features' => is_array($pkg->deliverables) ? $pkg->deliverables : [],
                ];
            })->all();
        }

        $basePrice = (float) $vendor->starting_price;
        $signaturePrice = max($basePrice, (float) (round(($basePrice * 1.45) / 5000) * 5000));
        $completePrice = max($signaturePrice, (float) (round(($basePrice * 2.1) / 5000) * 5000));
        $tags = $vendor->displayTags();
        $category = $vendor->category_label;

        return [
            [
                'key' => 'signature',
                'tier' => 'Signature',
                'badge' => 'Most Popular',
                'badge_tone' => 'gold',
                'duration' => 'Full Day Wedding',
                'name' => "Signature {$category} Package",
                'summary' => 'Complete sacred Poruwa ceremony coverage through reception & evening celebration.',
                'price' => $signaturePrice,
                'deposit' => round($signaturePrice * 0.20),
                'turnaround' => '2 to 4 Weeks',
                'featured' => true,
                'features' => array_values(array_unique(array_filter([
                    $tags[0] ?? "Full-day {$category} coverage",
                    $tags[1] ?? 'Dedicated senior coordination team',
                    $tags[2] ?? 'Pre-event Nekath timing consultation',
                    'Island-wide venue coordination & logistics',
                    'WeddingSphere Escrow milestone protection',
                    'Priority post-event delivery & support',
                ]))),
            ],
            [
                'key' => 'complete',
                'tier' => 'Complete',
                'badge' => 'Elite Experience',
                'badge_tone' => 'wine',
                'duration' => '2 Full Days',
                'name' => "Elite 2-Day {$category} & Homecoming",
                'summary' => 'Seamless dual-day experience covering both the main Wedding Day and Homecoming gala.',
                'price' => $completePrice,
                'deposit' => round($completePrice * 0.20),
                'turnaround' => '3 to 5 Weeks',
                'featured' => false,
                'features' => [
                    'Full coverage for Day 1 (Poruwa) & Day 2 (Homecoming)',
                    'Expanded crew, premium styling & custom add-ons',
                    'Dedicated on-site coordinator & backup equipment',
                    'Priority executive delivery with keepsake presentation',
                ],
            ],
            [
                'key' => 'essential',
                'tier' => 'Essential',
                'badge' => 'Introductory',
                'badge_tone' => 'soft',
                'duration' => 'Core Session',
                'name' => "Essential {$category} Package",
                'summary' => $vendor->price_note ?: "Tailored introductory {$category} package ideal for intimate ceremonies.",
                'price' => $basePrice,
                'deposit' => round($basePrice * 0.20),
                'turnaround' => '7 to 14 Days',
                'featured' => false,
                'features' => [
                    $vendor->price_note ?: 'Core ceremony coverage & setup',
                    'Direct consultation with lead specialist',
                    'Transparent LKR pricing with zero hidden fees',
                    'Protected booking lock on WeddingSphere calendar',
                ],
            ],
        ];
    }

    /**
     * Assemble curated gallery photos from the vendor's cover image, uploaded starter samples,
     * and curated Sri Lankan wedding photography assets.
     *
     * @return list<array{url: string, label: string, subtitle: string}>
     */
    private function buildVendorGallery(Vendor $vendor): array
    {
        $items = [];
        $seen = [];

        $addItem = function (?string $url, string $label, string $subtitle) use (&$items, &$seen): void {
            if (! $url || in_array($url, $seen, true)) {
                return;
            }
            $seen[] = $url;
            $items[] = [
                'url' => $url,
                'label' => $label,
                'subtitle' => $subtitle,
            ];
        };

        $meta = is_array($vendor->portfolio_meta) ? $vendor->portfolio_meta : [];
        $itemsMeta = is_array($meta['items'] ?? null) ? $meta['items'] : [];
        $heroSlots = is_array($meta['hero_slots'] ?? null) ? $meta['hero_slots'] : [];
        $collectionsBySlug = collect(is_array($meta['collections'] ?? null) ? $meta['collections'] : [])
            ->filter(fn ($c): bool => is_array($c) && ! empty($c['slug']) && ! empty($c['label']))
            ->keyBy('slug');

        $coverItemMeta = ($vendor->cover_image_path && isset($itemsMeta[$vendor->cover_image_path]) && is_array($itemsMeta[$vendor->cover_image_path]))
            ? $itemsMeta[$vendor->cover_image_path]
            : [];
        $coverTitle = ! empty($coverItemMeta['title']) ? $coverItemMeta['title'] : 'Featured Showcase';
        $coverSub = ! empty($coverItemMeta['caption'])
            ? $coverItemMeta['caption']
            : "{$vendor->business_name} • {$vendor->location_label}";

        $addItem(
            $vendor->cover_image_url,
            $coverTitle,
            $coverSub
        );

        $orderedSamples = [];
        foreach (['2', '3'] as $slotKey) {
            $slotPath = $heroSlots[$slotKey] ?? null;
            if (is_string($slotPath) && $slotPath !== '') {
                $orderedSamples[] = $slotPath;
            }
        }
        foreach ($vendor->starter_samples ?? [] as $samplePath) {
            if (is_string($samplePath) && $samplePath !== '' && ! in_array($samplePath, $orderedSamples, true)) {
                $orderedSamples[] = $samplePath;
            }
        }

        foreach ($orderedSamples as $idx => $samplePath) {
            $url = str_starts_with($samplePath, 'images/')
                ? asset($samplePath)
                : Storage::disk('public')->url($samplePath);
            $itemMeta = is_array($itemsMeta[$samplePath] ?? null) ? $itemsMeta[$samplePath] : [];
            $title = ! empty($itemMeta['title']) ? $itemMeta['title'] : 'Portfolio Sample '.($idx + 1);
            $colSlug = (string) ($itemMeta['collection'] ?? '');
            $colLabel = $colSlug !== '' && $collectionsBySlug->has($colSlug)
                ? $collectionsBySlug->get($colSlug)['label']
                : '';
            $subtitle = ! empty($itemMeta['caption'])
                ? $itemMeta['caption']
                : ($colLabel !== '' ? $colLabel : $vendor->category_label);
            $addItem($url, $title, $subtitle);
        }

        $fallbackPool = [
            ['images/vendors/photo-kandyan-poruwa.jpg', 'Traditional Poruwa', 'Kandyan Heritage Ceremony'],
            ['images/vendors/photo-tea-highlands.jpg', 'Highland Pre-shoot', 'Nuwara Eliya Estates'],
            ['images/vendors/photo-beach-sunset.jpg', 'Coastal Sunset', 'Southern Coast Nuptials'],
            ['images/vendors/bridal-makeup-jewellery.jpg', 'Bridal Heirloom', 'Kandyan Osariya & Gold'],
            ['images/vendors/floral-poruwa-decor.jpg', 'Poruwa Styling', 'Floral Stage Architecture'],
            ['images/vendors/venue-grand-ballroom.jpg', 'Grand Ballroom', 'Colombo Reception Gala'],
            ['images/vendors/venue-heritage-courtyard.jpg', 'Heritage Courtyard', 'Galle Fort Twilight'],
            ['images/vendors/photo-church-gala.jpg', 'Ceremony Vows', 'Contemporary Gala'],
        ];

        foreach ($fallbackPool as [$rel, $label, $sub]) {
            if (count($items) >= 5) {
                break;
            }
            if (file_exists(public_path($rel))) {
                $addItem(asset($rel), $label, $sub);
            }
        }

        return array_slice($items, 0, 5);
    }

    /**
     * Build 3 studio overview highlight cards from vendor specialties/highlights.
     *
     * @return list<array{icon: string, title: string, desc: string}>
     */
    private function buildFeatureHighlights(Vendor $vendor): array
    {
        $icons = ['shield-check', 'sparkles', 'award'];
        $tags = array_slice($vendor->displayTags(), 0, 3);
        $cards = [];

        foreach ($tags as $i => $tag) {
            $cards[] = [
                'icon' => $icons[$i % count($icons)],
                'title' => $tag,
                'desc' => "Verified {$vendor->category_label} specialty offered across {$vendor->location_label}.",
            ];
        }

        $defaults = [
            [
                'icon' => 'shield-check',
                'title' => 'Verified Partner',
                'desc' => 'Authenticated business profile and escrow-protected milestones via WeddingSphere.',
            ],
            [
                'icon' => 'sparkles',
                'title' => 'Tailored Sri Lankan Craft',
                'desc' => 'Experienced in Poruwa, Kandyan, Hindu, Nikah, and contemporary Western ceremonies.',
            ],
            [
                'icon' => 'award',
                'title' => 'Dedicated Coordination',
                'desc' => 'Direct calendar sync and transparent LKR package quotes with no hidden fees.',
            ],
        ];

        while (count($cards) < 3) {
            $cards[] = $defaults[count($cards)];
        }

        return $cards;
    }

    /**
     * Validate a Y-m-d date string safely.
     */
    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', trim($value));

            return $parsed ? $parsed->toDateString() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
