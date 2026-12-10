<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Models\VendorInquiry;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $categoryCounts = array_fill_keys(array_keys(Vendor::DIRECTORY_CATEGORIES), 0);
        $totalApproved = 0;

        foreach ($rawCategoryCounts as $rawSlug => $count) {
            $countInt = (int) $count;
            $totalApproved += $countInt;
            $canonical = Vendor::normalizeCategory((string) $rawSlug);
            if ($canonical !== null) {
                $categoryCounts[$canonical] += $countInt;
            }
        }

        // Build category tiles from canonical 22 categories + live DB counts
        $categories = [];
        foreach (Vendor::DIRECTORY_CATEGORIES as $slug => $meta) {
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

        $activeCategoryMeta = $filters['category']
            ? (Vendor::DIRECTORY_CATEGORIES[$filters['category']] ?? null)
            : null;

        $activeChips = $this->buildActiveChips($filters, $activeCategoryMeta);
        $hasActiveFilters = count($activeChips) > 0;

        $selectedCategoryCount = $filters['category']
            ? ($categoryCounts[$filters['category']] ?? 0)
            : $totalApproved;

        $selectedCategoryLabel = $activeCategoryMeta['label'] ?? 'All Vendors';

        $expandExtraCategories = $filters['category'] !== null
            && (Vendor::DIRECTORY_CATEGORIES[$filters['category']]['extra'] ?? false);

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
     * Return live vendor details and package tiers as JSON for the quick-view modal.
     */
    public function show(Request $request, Vendor $vendor): JsonResponse
    {
        abort_unless($vendor->verification_status === 'approved', 404);

        $date = $this->parseDate($request->query('date'));
        $isAvailable = $date
            ? ! $vendor->unavailableDates()->whereDate('date', $date)->exists()
            : true;

        $basePrice = (float) $vendor->starting_price;
        $signaturePrice = (float) (round(($basePrice * 1.45) / 5000) * 5000);
        $completePrice = (float) (round(($basePrice * 2.1) / 5000) * 5000);

        $packages = [
            [
                'tier' => 'Essential',
                'price' => $basePrice,
                'summary' => $vendor->price_note ?: 'Standard ceremony coverage & core deliverables',
                'featured' => false,
            ],
            [
                'tier' => 'Signature',
                'price' => max($signaturePrice, $basePrice),
                'summary' => 'Full-day coverage, priority coordination & expanded deliverables',
                'featured' => true,
            ],
            [
                'tier' => 'Complete',
                'price' => max($completePrice, $basePrice),
                'summary' => 'Multi-day Poruwa, reception & homecoming suite with custom add-ons',
                'featured' => false,
            ],
        ];

        return response()->json([
            'id' => $vendor->id,
            'slug' => $vendor->slug,
            'name' => $vendor->business_name,
            'category' => $vendor->category_label,
            'location' => $vendor->location_label,
            'description' => $vendor->description,
            'cover_image_url' => $vendor->cover_image_url,
            'card_gradient' => $vendor->card_gradient,
            'starting_price' => $basePrice,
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

        return response()->json(['vendors' => $ordered]);
    }

    /**
     * Toggle a vendor in the user's saved shortlist (DB for signed-in users, session for guests).
     */
    public function toggleSave(Request $request, Vendor $vendor): JsonResponse
    {
        abort_unless($vendor->verification_status === 'approved', 404);

        $user = $request->user();

        if ($user) {
            $result = $user->savedVendors()->toggle($vendor->id);
            $saved = count($result['attached']) > 0;
            $count = $user->savedVendors()->where('verification_status', 'approved')->count();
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
     * Persist a couple's quote / availability inquiry for a vendor.
     */
    public function inquire(Request $request, Vendor $vendor): JsonResponse
    {
        abort_unless($vendor->verification_status === 'approved', 404);

        $validated = $request->validate([
            'couple_name' => ['required', 'string', 'max:140'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'wedding_date' => ['nullable', 'date', 'after_or_equal:today'],
            'package_tier' => ['nullable', 'string', 'max:60'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'couple_name.required' => 'Please enter your name.',
            'email.required' => 'Please enter your email address.',
            'phone.required' => 'Please enter a contact phone number.',
            'wedding_date.after_or_equal' => 'Wedding date cannot be in the past.',
            'message.required' => 'Please include a short note about your wedding.',
            'message.min' => 'Please write at least 10 characters in your message.',
        ]);

        $inquiry = VendorInquiry::create([
            'vendor_id' => $vendor->id,
            'user_id' => $request->user()?->id,
            'couple_name' => trim($validated['couple_name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'wedding_date' => $validated['wedding_date'] ?? null,
            'package_tier' => $validated['package_tier'] ?? 'Signature',
            'message' => trim($validated['message']),
            'status' => 'new',
        ]);

        return response()->json([
            'ok' => true,
            'inquiry_id' => $inquiry->id,
            'message' => "Inquiry sent to {$vendor->business_name}. They will reply to {$inquiry->email}.",
        ], 201);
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
                ->where('verification_status', 'approved')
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
