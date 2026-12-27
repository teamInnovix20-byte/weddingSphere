<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWishlistItemRequest;
use App\Http\Requests\UpdateWishlistNoteRequest;
use App\Models\SavedVendor;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WishlistController extends Controller
{
    /**
     * Display the authenticated user's saved vendors and venues from the database.
     */
    public function index(Request $request): View
    {
        $user = $this->user($request);
        $wedding = $user->weddings()->latest('wedding_date')->first();
        $weddingDate = $wedding?->wedding_date?->toDateString();

        $tab = (string) $request->query('tab', 'all');
        if (! in_array($tab, ['all', 'vendors', 'venues', 'inspirations'], true)) {
            $tab = 'all';
        }

        $sort = (string) $request->query('sort', 'recent');
        if (! in_array($sort, ['recent', 'price-asc', 'price-desc', 'rating'], true)) {
            $sort = 'recent';
        }

        $rows = $this->loadOwnedRows($user, $weddingDate, $sort);
        $items = $rows->map(fn (SavedVendor $row): array => $this->transformItem($row, $weddingDate))->values()->all();

        $vendorsList = array_values(array_filter($items, fn (array $item): bool => $item['type'] === 'vendor'));
        $venuesList = array_values(array_filter($items, fn (array $item): bool => $item['type'] === 'venue'));

        $stats = [
            'total' => count($items),
            'vendors' => count($vendorsList),
            'venues' => count($venuesList),
            'estimated_total' => array_sum(array_map(fn (array $item): float => (float) $item['price'], $items)),
            'available' => count(array_filter($items, fn (array $item): bool => $item['available'])),
        ];

        return view('workspace.wishlist.index', [
            'items' => $items,
            'stats' => $stats,
            'tab' => $tab,
            'sort' => $sort,
            'weddingDate' => $weddingDate,
            'coupleLabel' => $this->coupleLabel($user, $wedding),
            'inspirationsList' => [],
        ]);
    }

    /**
     * Save an approved vendor (and optional package/note) to the user's wishlist.
     */
    public function store(StoreWishlistItemRequest $request): JsonResponse|RedirectResponse
    {
        $user = $this->user($request);
        $validated = $request->validated();

        $vendor = Vendor::query()->approved()->findOrFail((int) $validated['vendor_id']);
        $packageId = isset($validated['vendor_package_id']) ? (int) $validated['vendor_package_id'] : null;
        $notes = $this->nullableString($validated['notes'] ?? null);

        $savedVendor = SavedVendor::query()->firstOrCreate(
            [
                'user_id' => $user->getKey(),
                'vendor_id' => $vendor->getKey(),
            ],
            [
                'vendor_package_id' => $packageId,
                'notes' => $notes,
            ],
        );

        $created = $savedVendor->wasRecentlyCreated;

        if (! $created) {
            $updates = [];
            if ($packageId !== null) {
                $updates['vendor_package_id'] = $packageId;
            }
            if ($request->exists('notes')) {
                $updates['notes'] = $notes;
            }
            if ($updates !== []) {
                $savedVendor->fill($updates)->save();
            }
        }

        $message = $created
            ? $vendor->business_name.' added to your wishlist.'
            : $vendor->business_name.' is already in your wishlist.';

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'created' => $created,
                'id' => $savedVendor->id,
                'vendor_id' => $vendor->id,
                'count' => $user->savedWishlistItems()->whereHas('vendor', fn ($q) => $q->approved())->count(),
                'message' => $message,
            ], $created ? 201 : 200);
        }

        return redirect()
            ->route('workspace.wishlist')
            ->with('status', $message);
    }

    /**
     * Update the private couple note on an owned wishlist item.
     */
    public function updateNote(UpdateWishlistNoteRequest $request, SavedVendor $savedVendor): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $savedVendor);

        $notes = $this->nullableString($request->validated('notes'));
        $savedVendor->notes = $notes;
        $savedVendor->save();

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $savedVendor->id,
                'notes' => $savedVendor->notes,
                'message' => 'Private note saved.',
            ]);
        }

        return redirect()
            ->route('workspace.wishlist')
            ->with('status', 'Private note saved.');
    }

    /**
     * Remove an owned vendor from the authenticated user's wishlist.
     */
    public function destroy(Request $request, SavedVendor $savedVendor): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $savedVendor);

        $vendorName = $savedVendor->vendor?->business_name ?? 'Item';
        $savedVendor->delete();

        $user = $this->user($request);
        $remaining = $user->savedWishlistItems()
            ->whereHas('vendor', fn ($q) => $q->approved())
            ->count();

        if ($request->expectsJson()) {
            return response()->json([
                'removed' => true,
                'count' => $remaining,
                'message' => $vendorName.' removed from your wishlist.',
            ]);
        }

        return redirect()
            ->route('workspace.wishlist')
            ->with('status', $vendorName.' removed from your wishlist.');
    }

    /**
     * Stream a CSV export of only the authenticated user's saved vendors.
     */
    public function export(Request $request): StreamedResponse
    {
        $user = $this->user($request);
        $wedding = $user->weddings()->latest('wedding_date')->first();
        $weddingDate = $wedding?->wedding_date?->toDateString();

        $rows = $this->loadOwnedRows($user, $weddingDate, 'recent');
        $filename = 'weddingsphere-wishlist-'.$user->id.'.csv';

        return response()->streamDownload(function () use ($rows, $weddingDate): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'Vendor Name',
                'Type',
                'Category',
                'Location',
                'Starting Rate (LKR)',
                'Rate Note',
                'Rating',
                'Reviews',
                $weddingDate ? 'Available on '.$weddingDate : 'Availability',
                'Private Note',
                'Saved Date',
            ]);

            foreach ($rows as $row) {
                $item = $this->transformItem($row, $weddingDate);
                fputcsv($out, [
                    $item['name'],
                    ucfirst($item['type']),
                    $item['category'],
                    $item['location'],
                    number_format((float) $item['price'], 2, '.', ''),
                    $item['price_unit'],
                    number_format((float) $item['rating'], 2),
                    $item['reviews_count'],
                    $weddingDate ? ($item['available'] ? 'Available' : 'Unavailable') : 'Date not set',
                    $item['note'],
                    $item['saved_at'],
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, SavedVendor>
     */
    private function loadOwnedRows(User $user, ?string $weddingDate, string $sort)
    {
        $query = $user->savedWishlistItems()
            ->whereHas('vendor', fn ($q) => $q->approved())
            ->with([
                'package',
                'vendor' => function ($vendorQuery) use ($weddingDate): void {
                    if ($weddingDate) {
                        $vendorQuery->withCount([
                            'unavailableDates as blocked_on_date_count' => fn ($sub) => $sub->whereDate('date', $weddingDate),
                        ]);
                    }
                },
            ]);

        $rows = $query->latest('created_at')->latest('id')->get();

        return match ($sort) {
            'price-asc' => $rows->sortBy(fn (SavedVendor $row): float => (float) ($row->package?->price ?? $row->vendor?->starting_price ?? 0))->values(),
            'price-desc' => $rows->sortByDesc(fn (SavedVendor $row): float => (float) ($row->package?->price ?? $row->vendor?->starting_price ?? 0))->values(),
            'rating' => $rows->sortByDesc(fn (SavedVendor $row): float => (float) ($row->vendor?->rating ?? 0))->values(),
            default => $rows,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function transformItem(SavedVendor $row, ?string $weddingDate): array
    {
        $vendor = $row->vendor;
        $canonicalCategory = Vendor::normalizeCategory($vendor->category) ?? $vendor->category;
        $categoryMeta = Vendor::DIRECTORY_CATEGORIES[$canonicalCategory] ?? null;
        $isVenue = $canonicalCategory === 'wedding-halls';
        $blockedCount = $weddingDate ? (int) ($vendor->blocked_on_date_count ?? 0) : 0;

        $price = $row->package ? (float) $row->package->price : (float) ($vendor->starting_price ?? 0);
        $priceUnit = $row->package
            ? '/ '.$row->package->pricingUnitLabel()
            : ($vendor->price_note ? (str_starts_with(trim($vendor->price_note), '/') ? trim($vendor->price_note) : '/ '.trim($vendor->price_note)) : '');

        $query = $weddingDate ? ['date' => $weddingDate] : [];

        return [
            'id' => $row->id,
            'vendor_id' => $vendor->id,
            'slug' => $vendor->slug,
            'type' => $isVenue ? 'venue' : 'vendor',
            'category' => $vendor->category_label,
            'category_icon' => $categoryMeta['icon'] ?? ($isVenue ? 'building' : 'store'),
            'name' => $vendor->business_name,
            'location' => $vendor->island_wide
                ? $vendor->location_label.' • Islandwide'
                : $vendor->location_label,
            'image' => $vendor->cover_image_url,
            'rating' => (float) ($vendor->rating ?? 0),
            'reviews_count' => (int) ($vendor->reviews_count ?? 0),
            'price' => $price,
            'price_unit' => $priceUnit,
            'available' => $weddingDate ? $blockedCount === 0 : true,
            'description' => (string) ($vendor->description ?? ''),
            'package_name' => $row->package?->name,
            'note' => (string) ($row->notes ?? ''),
            'url' => route('vendors.show', array_merge(['vendor' => $vendor->slug], $query)),
            'saved_at' => $row->created_at?->toDateString() ?? now()->toDateString(),
        ];
    }

    private function coupleLabel(User $user, ?Wedding $wedding): string
    {
        if ($wedding) {
            $names = array_values(array_filter([
                trim((string) $wedding->bride_name),
                trim((string) $wedding->groom_name),
            ]));
            if ($names !== []) {
                return implode(' & ', $names);
            }
        }

        return (string) $user->name;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
