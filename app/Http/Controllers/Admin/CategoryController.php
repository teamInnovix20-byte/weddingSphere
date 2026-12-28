<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorCategory;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Categories Management module backed by the central `vendor_categories`
 * registry table. Replaces the static frontend preview while preserving all
 * 22 canonical categories, existing vendor/application records, and AuditLogger
 * hash-chain integrity.
 */
class CategoryController extends Controller
{
    private const PER_PAGE = 15;

    private const MAX_SEARCH_LENGTH = 100;

    /**
     * @var list<string>
     */
    private const STATUS_FILTERS = ['all', 'active', 'inactive'];

    /**
     * @var array<string, string>
     */
    private const SORT_OPTIONS = [
        'order' => 'Display order',
        'name_asc' => 'Name (A–Z)',
        'name_desc' => 'Name (Z–A)',
        'vendors_desc' => 'Vendor count (high to low)',
        'newest' => 'Recently created',
    ];

    /**
     * @var list<string>
     */
    private const CSV_HEADERS = [
        'Category ID',
        'Category Name',
        'Slug',
        'Classification',
        'Status',
        'Vendor Listing Count',
        'Display Order',
        'Created Date',
        'Updated Date',
    ];

    /**
     * Display the paginated Categories directory with live summary cards,
     * classification tabs, search, status filter, and sorting.
     */
    public function index(Request $request): View
    {
        $filters = $this->filtersFrom($request);
        $vendorCounts = VendorCategory::vendorCountsByCanonicalSlug();

        $allCategories = VendorCategory::query()->get();

        $summary = [
            'total' => $allCategories->count(),
            'active' => $allCategories->where('is_active', true)->count(),
            'classifications' => count(VendorCategory::CLASSIFICATIONS),
            'vendor_listings' => Vendor::query()->count(),
        ];

        $tabCounts = [
            'all' => $allCategories->count(),
            'portfolio' => $allCategories->where('classification', 'portfolio')->count(),
            'service' => $allCategories->where('classification', 'service')->count(),
            'rental' => $allCategories->where('classification', 'rental')->count(),
        ];

        $filtered = $this->filteredCollection($filters, $vendorCounts);
        $page = max(1, (int) $request->query('page', 1));
        $slice = $filtered->forPage($page, self::PER_PAGE)->values();

        $categories = new LengthAwarePaginator(
            $slice,
            $filtered->count(),
            self::PER_PAGE,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        return view('admin.categories', [
            'categories' => $categories,
            'filters' => $filters,
            'summary' => $summary,
            'tabCounts' => $tabCounts,
            'vendorCounts' => $vendorCounts,
            'classifications' => VendorCategory::CLASSIFICATIONS,
            'iconChoices' => VendorCategory::ICON_CHOICES,
            'sortOptions' => self::SORT_OPTIONS,
            'nextSortOrder' => ((int) $allCategories->max('sort_order')) + 10,
        ]);
    }

    /**
     * Display full details and real usage statistics for one category.
     */
    public function show(int $category): View
    {
        $record = VendorCategory::query()->findOrFail($category);
        $slugVariants = Vendor::categorySlugVariants($record->slug);

        $vendorBase = Vendor::query()->whereIn('category', $slugVariants);
        $vendorStats = [
            'total' => (clone $vendorBase)->count(),
            'approved' => (clone $vendorBase)->where('verification_status', 'approved')->count(),
            'public' => (clone $vendorBase)->approved()->count(),
            'pending' => (clone $vendorBase)->where('verification_status', 'pending')->count(),
        ];

        $appBase = VendorApplication::query()->whereIn('category', $slugVariants);
        $applicationStats = [
            'total' => (clone $appBase)->count(),
            'pending' => (clone $appBase)->where('status', 'pending')->count(),
            'documents_requested' => (clone $appBase)->where('status', 'documents_requested')->count(),
            'approved' => (clone $appBase)->where('status', 'approved')->count(),
            'rejected' => (clone $appBase)->where('status', 'rejected')->count(),
        ];

        $recentVendors = (clone $vendorBase)
            ->select([
                'id',
                'user_id',
                'business_name',
                'slug',
                'location',
                'island_wide',
                'verification_status',
                'activation_status',
                'created_at',
            ])
            ->latest('created_at')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('admin.categories.show', [
            'category' => $record,
            'vendorStats' => $vendorStats,
            'applicationStats' => $applicationStats,
            'recentVendors' => $recentVendors,
            'classifications' => VendorCategory::CLASSIFICATIONS,
            'iconChoices' => VendorCategory::ICON_CHOICES,
        ]);
    }

    /**
     * Create a new category in the central registry with a unique, stable slug.
     */
    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'classification' => ['required', 'string', Rule::in(array_keys(VendorCategory::CLASSIFICATIONS))],
            'description' => ['nullable', 'string', 'max:600'],
            'icon' => ['nullable', 'string', Rule::in(array_keys(VendorCategory::ICON_CHOICES))],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ], [
            'name.required' => 'Please enter a category name.',
            'name.max' => 'The category name may not exceed 120 characters.',
            'classification.required' => 'Please choose a vendor classification.',
            'classification.in' => 'Please choose a valid classification (Portfolio, Service, or Rental).',
            'icon.in' => 'Please choose an icon from the supported icon list.',
            'sort_order.integer' => 'Display order must be a whole number.',
            'sort_order.min' => 'Display order cannot be negative.',
        ]);

        $name = trim((string) $validated['name']);
        $candidateSlug = Str::slug($name);

        if ($name === '' || $candidateSlug === '') {
            throw ValidationException::withMessages([
                'name' => 'Please enter a valid category name containing letters or numbers.',
            ]);
        }

        $duplicateName = VendorCategory::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($duplicateName) {
            throw ValidationException::withMessages([
                'name' => 'A category with this name already exists.',
            ]);
        }

        if (VendorCategory::query()->where('slug', $candidateSlug)->exists()
            || array_key_exists($candidateSlug, Vendor::CATEGORY_ALIASES)) {
            throw ValidationException::withMessages([
                'name' => 'A category or legacy alias with this slug already exists.',
            ]);
        }

        $actor = $request->user();
        $isActive = $request->boolean('is_active', true);
        $description = isset($validated['description']) && trim((string) $validated['description']) !== ''
            ? trim((string) $validated['description'])
            : null;
        $icon = isset($validated['icon']) && $validated['icon'] !== '' ? (string) $validated['icon'] : 'shapes';

        $category = DB::transaction(function () use ($validated, $name, $candidateSlug, $description, $icon, $isActive, $actor, $auditLogger): VendorCategory {
            $sortOrder = isset($validated['sort_order'])
                ? (int) $validated['sort_order']
                : (((int) VendorCategory::query()->max('sort_order')) + 10);

            $category = VendorCategory::query()->create([
                'name' => $name,
                'slug' => $candidateSlug,
                'classification' => (string) $validated['classification'],
                'description' => $description,
                'icon' => $icon,
                'is_active' => $isActive,
                'sort_order' => $sortOrder,
            ]);

            $auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => 'vendor.category.created',
                'title' => 'Vendor Category Created',
                'summary' => sprintf(
                    'Created category "%s" (%s) under %s.',
                    $category->name,
                    $category->slug,
                    $category->classificationLabel(),
                ),
                'description' => 'A new vendor category was added to the central WeddingSphere category registry.',
                'subject_type' => 'vendor_category',
                'subject_id' => (string) $category->getKey(),
                'subject_label' => $category->name,
                'context' => $category->classificationLabel(),
                'metadata' => [
                    'category_id' => $category->getKey(),
                    'slug' => $category->slug,
                    'classification' => $category->classification,
                    'is_active' => $category->is_active,
                    'sort_order' => $category->sort_order,
                ],
            ], $actor instanceof User ? $actor : null);

            return $category;
        });

        return redirect()
            ->route('admin.categories.show', $category->getKey())
            ->with('status', sprintf('Category "%s" created successfully.', $category->name));
    }

    /**
     * Update safe display fields for an existing category.
     *
     * The stable slug and classification are intentionally immutable after
     * creation to protect existing vendor and application references.
     */
    public function update(Request $request, int $category, AuditLogger $auditLogger): RedirectResponse
    {
        $record = VendorCategory::query()->findOrFail($category);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:600'],
            'icon' => ['nullable', 'string', Rule::in(array_keys(VendorCategory::ICON_CHOICES))],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
        ], [
            'name.required' => 'Please enter a category name.',
            'name.max' => 'The category name may not exceed 120 characters.',
            'icon.in' => 'Please choose an icon from the supported icon list.',
            'sort_order.required' => 'Please enter a display order.',
            'sort_order.integer' => 'Display order must be a whole number.',
            'sort_order.min' => 'Display order cannot be negative.',
        ]);

        if ($request->filled('slug') && $request->input('slug') !== $record->slug) {
            throw ValidationException::withMessages([
                'slug' => 'Category slugs are immutable after creation to protect existing vendor records.',
            ]);
        }

        if ($request->filled('classification') && $request->input('classification') !== $record->classification) {
            throw ValidationException::withMessages([
                'classification' => 'Category classifications cannot be reassigned after creation.',
            ]);
        }

        $name = trim((string) $validated['name']);

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Please enter a valid category name.',
            ]);
        }

        $duplicateName = VendorCategory::query()
            ->where('id', '!=', $record->getKey())
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($duplicateName) {
            throw ValidationException::withMessages([
                'name' => 'Another category with this name already exists.',
            ]);
        }

        $description = isset($validated['description']) && trim((string) $validated['description']) !== ''
            ? trim((string) $validated['description'])
            : null;
        $icon = isset($validated['icon']) && $validated['icon'] !== '' ? (string) $validated['icon'] : $record->icon;
        $sortOrder = (int) $validated['sort_order'];
        $actor = $request->user();

        $changedFields = DB::transaction(function () use ($record, $name, $description, $icon, $sortOrder, $actor, $auditLogger): array {
            $locked = VendorCategory::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();

            $locked->fill([
                'name' => $name,
                'description' => $description,
                'icon' => $icon,
                'sort_order' => $sortOrder,
            ]);

            $changed = array_keys($locked->getDirty());

            if ($changed === []) {
                return [];
            }

            $locked->save();

            $onlyReordered = $changed === ['sort_order'];

            $auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => $onlyReordered ? 'vendor.category.reordered' : 'vendor.category.updated',
                'title' => $onlyReordered ? 'Vendor Category Order Updated' : 'Vendor Category Updated',
                'summary' => sprintf(
                    'Updated category "%s" (%s).',
                    $locked->name,
                    implode(', ', $changed),
                ),
                'description' => 'Updated display metadata for an existing vendor category. Its stable slug and classification were preserved.',
                'subject_type' => 'vendor_category',
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->name,
                'context' => $locked->classificationLabel(),
                'metadata' => [
                    'category_id' => $locked->getKey(),
                    'slug' => $locked->slug,
                    'changed_fields' => $changed,
                    'sort_order' => $locked->sort_order,
                ],
            ], $actor instanceof User ? $actor : null);

            return $changed;
        });

        $message = $changedFields === []
            ? sprintf('No changes were made to "%s".', $record->name)
            : sprintf('Category "%s" updated successfully.', $name);

        return redirect()
            ->back(fallback: route('admin.categories.show', $record->getKey()))
            ->with('status', $message);
    }

    /**
     * Activate, deactivate, or reactivate a category without modifying or
     * suspending any existing vendor or application records.
     */
    public function updateStatus(Request $request, int $category, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['active', 'inactive'])],
        ], [
            'status.required' => 'Please specify the target category status.',
            'status.in' => 'Category status must be active or inactive.',
        ]);

        $targetActive = $validated['status'] === 'active';
        $actor = $request->user();

        $updated = DB::transaction(function () use ($category, $targetActive, $actor, $auditLogger): VendorCategory {
            $locked = VendorCategory::query()->whereKey($category)->lockForUpdate()->firstOrFail();

            if ($locked->is_active === $targetActive) {
                throw ValidationException::withMessages([
                    'status' => $targetActive
                        ? sprintf('Category "%s" is already active.', $locked->name)
                        : sprintf('Category "%s" is already inactive.', $locked->name),
                ]);
            }

            $previousStatus = $locked->is_active ? 'active' : 'inactive';
            $newStatus = $targetActive ? 'active' : 'inactive';

            $locked->is_active = $targetActive;
            $locked->save();

            $action = $targetActive ? 'vendor.category.activated' : 'vendor.category.deactivated';
            $title = $targetActive ? 'Vendor Category Activated' : 'Vendor Category Deactivated';

            $auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => $action,
                'title' => $title,
                'summary' => sprintf(
                    'Category "%s" changed from %s to %s.',
                    $locked->name,
                    $previousStatus,
                    $newStatus,
                ),
                'description' => $targetActive
                    ? 'The category was made available again for new vendor onboarding and public discovery.'
                    : 'The category was deactivated for new selections while all existing vendor and application records were preserved.',
                'subject_type' => 'vendor_category',
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->name,
                'context' => $locked->classificationLabel(),
                'metadata' => [
                    'category_id' => $locked->getKey(),
                    'slug' => $locked->slug,
                    'previous_status' => $previousStatus,
                    'new_status' => $newStatus,
                ],
            ], $actor instanceof User ? $actor : null);

            return $locked;
        });

        $message = $targetActive
            ? sprintf('Category "%s" is now active and available for new selections.', $updated->name)
            : sprintf('Category "%s" deactivated. Existing vendor and application records remain intact.', $updated->name);

        return redirect()
            ->back(fallback: route('admin.categories.show', $updated->getKey()))
            ->with('status', $message);
    }

    /**
     * Adjust display order for a single category (explicit integer or step up/down).
     */
    public function updateOrder(Request $request, int $category, AuditLogger $auditLogger): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'direction' => ['nullable', 'string', Rule::in(['up', 'down'])],
        ]);

        if (! isset($validated['sort_order']) && ! isset($validated['direction'])) {
            throw ValidationException::withMessages([
                'sort_order' => 'Provide a display order value or move direction.',
            ]);
        }

        $actor = $request->user();
        $changes = [];
        $neighborId = null;
        $movedId = $category;

        $result = DB::transaction(function () use ($category, $validated, $actor, $auditLogger, &$changes, &$neighborId, &$movedId): array {
            $locked = VendorCategory::query()->whereKey($category)->lockForUpdate()->firstOrFail();
            $previousOrder = $locked->sort_order;

            $recordChange = static function (VendorCategory $row) use (&$changes): void {
                $changes[(int) $row->getKey()] = [
                    'id' => (int) $row->getKey(),
                    'sort_order' => (int) $row->sort_order,
                ];
            };

            if (isset($validated['direction'])) {
                $direction = (string) $validated['direction'];

                $ordered = VendorCategory::query()
                    ->lockForUpdate()
                    ->get()
                    ->sortBy([
                        fn (VendorCategory $a, VendorCategory $b): int => $a->sort_order <=> $b->sort_order,
                        fn (VendorCategory $a, VendorCategory $b): int => strcasecmp($a->name, $b->name),
                        fn (VendorCategory $a, VendorCategory $b): int => $a->id <=> $b->id,
                    ])
                    ->values();

                $currentIndex = $ordered->search(fn (VendorCategory $row): bool => (int) $row->getKey() === (int) $locked->getKey());
                $neighborIndex = $currentIndex === false ? -1 : ($direction === 'up' ? $currentIndex - 1 : $currentIndex + 1);

                if ($currentIndex === false || $neighborIndex < 0 || $neighborIndex >= $ordered->count()) {
                    return ['updated' => null, 'previous' => (int) $previousOrder];
                }

                /** @var VendorCategory $neighbor */
                $neighbor = $ordered->get($neighborIndex);
                $neighborId = (int) $neighbor->getKey();

                if ($neighbor->sort_order !== $locked->sort_order) {
                    $targetOrder = $neighbor->sort_order;
                    $neighbor->sort_order = $previousOrder;
                    $neighbor->save();
                    $recordChange($neighbor);
                    $locked->sort_order = $targetOrder;
                } else {
                    // When adjacent rows share the same sort_order, swap their
                    // deterministic positions and normalize orders in steps of 10.
                    $items = $ordered->all();
                    $items[$currentIndex] = $neighbor;
                    $items[$neighborIndex] = $locked;

                    foreach ($items as $idx => $item) {
                        $newOrder = ($idx + 1) * 10;
                        if ($item->sort_order !== $newOrder) {
                            $item->sort_order = $newOrder;
                            if ((int) $item->getKey() !== (int) $locked->getKey()) {
                                $item->save();
                                $recordChange($item);
                            }
                        }
                    }
                }
            } else {
                $locked->sort_order = (int) $validated['sort_order'];
            }

            if ($locked->sort_order === $previousOrder) {
                return ['updated' => null, 'previous' => (int) $previousOrder];
            }

            $locked->save();
            $recordChange($locked);
            $movedId = (int) $locked->getKey();

            $auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => 'vendor.category.reordered',
                'title' => 'Vendor Category Order Updated',
                'summary' => sprintf(
                    'Display order for "%s" changed from %d to %d.',
                    $locked->name,
                    $previousOrder,
                    $locked->sort_order,
                ),
                'description' => 'Updated display ordering for a vendor category in the central registry.',
                'subject_type' => 'vendor_category',
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->name,
                'context' => $locked->classificationLabel(),
                'metadata' => [
                    'category_id' => $locked->getKey(),
                    'slug' => $locked->slug,
                    'previous_sort_order' => $previousOrder,
                    'new_sort_order' => $locked->sort_order,
                ],
            ], $actor instanceof User ? $actor : null);

            return ['updated' => $locked, 'previous' => (int) $previousOrder];
        });

        /** @var VendorCategory|null $updated */
        $updated = $result['updated'];
        $message = $updated !== null
            ? sprintf('Display order updated for "%s".', $updated->name)
            : 'Display order is already at the boundary.';

        $isExplicitAsyncOrderRequest = $request->expectsJson()
            && $request->headers->get('X-Admin-Async-Order') === '1';

        if ($isExplicitAsyncOrderRequest) {
            return response()->json([
                'ok' => true,
                'changed' => $updated !== null || count($changes) > 0,
                'message' => $message,
                'moved_id' => (int) $movedId,
                'neighbor_id' => $neighborId,
                'category' => $updated !== null ? [
                    'id' => (int) $updated->getKey(),
                    'name' => $updated->name,
                    'previous_sort_order' => $result['previous'],
                    'sort_order' => (int) $updated->sort_order,
                ] : null,
                'changes' => array_values($changes),
            ]);
        }

        return redirect()
            ->back(fallback: route('admin.categories'))
            ->with('status', $message);
    }

    /**
     * Stream categories matching active filters as a safe UTF-8 CSV download.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filtersFrom($request);
        $filename = 'weddingsphere-categories-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::CSV_HEADERS, ',', '"', '');

            $vendorCounts = VendorCategory::vendorCountsByCanonicalSlug();

            $this->filteredCollection($filters, $vendorCounts)
                ->each(function (VendorCategory $cat) use ($handle, $vendorCounts): void {
                    $row = [
                        $cat->getKey(),
                        $cat->name,
                        $cat->slug,
                        $cat->classificationLabel(),
                        $cat->is_active ? 'Active' : 'Inactive',
                        $vendorCounts[$cat->slug] ?? 0,
                        $cat->sort_order,
                        $cat->created_at?->toIso8601String(),
                        $cat->updated_at?->toIso8601String(),
                    ];

                    fputcsv($handle, array_map(fn (mixed $value): string => $this->csvCell($value), $row), ',', '"', '');
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Return filtered and sorted categories using real database records and
     * canonicalized vendor listing counts.
     *
     * @param  array{q: string, classification: string, status: string, sort: string}  $filters
     * @param  array<string, int>  $vendorCounts
     * @return Collection<int, VendorCategory>
     */
    private function filteredCollection(array $filters, array $vendorCounts): Collection
    {
        $rows = VendorCategory::query()
            ->inClassification($filters['classification'])
            ->when($filters['status'] === 'active', fn ($q) => $q->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn ($q) => $q->where('is_active', false))
            ->search($filters['q'])
            ->get();

        return match ($filters['sort']) {
            'name_asc' => $rows->sortBy(fn (VendorCategory $c): string => mb_strtolower($c->name))->values(),
            'name_desc' => $rows->sortByDesc(fn (VendorCategory $c): string => mb_strtolower($c->name))->values(),
            'vendors_desc' => $rows->sortBy([
                fn (VendorCategory $a, VendorCategory $b): int => ($vendorCounts[$b->slug] ?? 0) <=> ($vendorCounts[$a->slug] ?? 0),
                fn (VendorCategory $a, VendorCategory $b): int => strcasecmp($a->name, $b->name),
            ])->values(),
            'newest' => $rows->sortBy([
                fn (VendorCategory $a, VendorCategory $b): int => ($b->created_at?->getTimestamp() ?? 0) <=> ($a->created_at?->getTimestamp() ?? 0),
                fn (VendorCategory $a, VendorCategory $b): int => $b->id <=> $a->id,
            ])->values(),
            default => $rows->sortBy([
                fn (VendorCategory $a, VendorCategory $b): int => $a->sort_order <=> $b->sort_order,
                fn (VendorCategory $a, VendorCategory $b): int => strcasecmp($a->name, $b->name),
                fn (VendorCategory $a, VendorCategory $b): int => $a->id <=> $b->id,
            ])->values(),
        };
    }

    /**
     * Tolerantly parse directory filters from the query string.
     *
     * @return array{q: string, classification: string, status: string, sort: string}
     */
    private function filtersFrom(Request $request): array
    {
        $q = $request->query('q', $request->query('search'));
        $q = is_string($q) ? trim($q) : '';

        if (mb_strlen($q) > self::MAX_SEARCH_LENGTH) {
            $q = mb_substr($q, 0, self::MAX_SEARCH_LENGTH);
        }

        $classification = strtolower(trim((string) $request->query('classification', 'all')));
        if ($classification !== 'all' && ! array_key_exists($classification, VendorCategory::CLASSIFICATIONS)) {
            $classification = 'all';
        }

        $status = strtolower(trim((string) $request->query('status', 'all')));
        if (! in_array($status, self::STATUS_FILTERS, true)) {
            $status = 'all';
        }

        $sort = strtolower(trim((string) $request->query('sort', 'order')));
        if (! array_key_exists($sort, self::SORT_OPTIONS)) {
            $sort = 'order';
        }

        return [
            'q' => $q,
            'classification' => $classification,
            'status' => $status,
            'sort' => $sort,
        ];
    }

    /**
     * Neutralise spreadsheet formula prefixes while preserving ordinary text.
     */
    private function csvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $value = (string) $value;
        $trimmed = preg_replace('/^[\s\p{Z}\x00-\x1F]+/u', '', $value);

        if ($trimmed === null) {
            $trimmed = (string) preg_replace('/^[\s\x00-\x1F]+/', '', $value);
        }

        if ($trimmed !== '' && str_contains('=+-@', $trimmed[0])) {
            return "'".$value;
        }

        return $value;
    }
}
