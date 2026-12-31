<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Central database-backed registry for WeddingSphere vendor categories.
 *
 * Distinct from App\Models\RentalCategory (which holds per-vendor rental
 * inventory categories). Vendor and VendorApplication records continue to store
 * the stable slug value in their `category` column for backward compatibility.
 */
class VendorCategory extends Model
{
    protected $table = 'vendor_categories';

    /**
     * Fixed canonical classifications supported across WeddingSphere.
     *
     * @var array<string, array{label: string, subtitle: string}>
     */
    public const CLASSIFICATIONS = [
        'portfolio' => [
            'label' => 'Portfolio-Based',
            'subtitle' => 'Photographers, Venues, Bridal, Florals & Cakes',
        ],
        'service' => [
            'label' => 'Performance & Service',
            'subtitle' => 'DJs, Live Bands, Catering, Hosts & Security',
        ],
        'rental' => [
            'label' => 'Equipment & Rental',
            'subtitle' => 'Sound Systems, Lighting, Tents & Furniture',
        ],
    ];

    /**
     * Safe icon whitelist shared by <x-admin.icon> and <x-icon>.
     *
     * @var array<string, string>
     */
    public const ICON_CHOICES = [
        'building' => 'Venue / Hall',
        'camera' => 'Photography',
        'video' => 'Videography',
        'brush' => 'Makeup & Hair',
        'user' => 'Bridal / Stylist',
        'cake' => 'Wedding Cakes',
        'sparkles' => 'Decorations / Effects',
        'flower' => 'Floral Decor',
        'car' => 'Luxury Cars',
        'landmark' => 'Poruwa / Heritage',
        'plane' => 'Honeymoon / Travel',
        'headphones' => 'DJs / Audio',
        'music' => 'Music Bands',
        'users' => 'Dance Groups / Teams',
        'mic' => 'Event Hosts / MCs',
        'utensils' => 'Catering / Dining',
        'shield-check' => 'Security Services',
        'volume-2' => 'Sound Systems',
        'sun' => 'Lighting',
        'tent' => 'Tent / Marquee',
        'armchair' => 'Furniture Rental',
        'plug' => 'Generator / Power',
        'award' => 'Specialty / Artisan',
        'star' => 'Featured / Premium',
        'heart' => 'Ceremony / Romance',
        'store' => 'Storefront / General',
        'compass' => 'Experiences',
        'calendar' => 'Planning / Schedule',
        'file-text' => 'Stationery / Legal',
        'map-pin' => 'Location Services',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'classification',
        'description',
        'icon',
        'is_active',
        'sort_order',
        'commission_rate',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'commission_rate' => 'decimal:2',
        ];
    }

    /**
     * Per-request cache of all VendorCategory rows so repeated lookups on a
     * single page do not issue redundant queries. Cleared automatically on
     * model mutations and explicitly via clearCache().
     *
     * @var Collection<int, self>|null
     */
    private static ?Collection $cachedAll = null;

    private static ?bool $tableExists = null;

    protected static function booted(): void
    {
        static::saved(static fn () => self::clearCache());
        static::deleted(static fn () => self::clearCache());
    }

    /**
     * Clear the in-memory registry cache (called on writes and in tests).
     */
    public static function clearCache(): void
    {
        self::$cachedAll = null;
        self::$tableExists = null;
    }

    /**
     * Whether the vendor_categories table exists and can be queried safely.
     */
    public static function tableReady(): bool
    {
        if (self::$tableExists === null) {
            self::$tableExists = Schema::hasTable('vendor_categories');
        }

        return self::$tableExists;
    }

    /**
     * Scope: only active categories.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: filter by canonical classification key.
     */
    public function scopeInClassification(Builder $query, ?string $classification): Builder
    {
        $clean = is_string($classification) ? strtolower(trim($classification)) : '';

        if ($clean === '' || $clean === 'all' || ! array_key_exists($clean, self::CLASSIFICATIONS)) {
            return $query;
        }

        return $query->where('classification', $clean);
    }

    /**
     * Scope: default display order.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name')->orderBy('id');
    }

    /**
     * Case-insensitive search across name, slug and description.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $sub) use ($like): void {
            $sub->orWhereLike('name', $like, caseSensitive: false)
                ->orWhereLike('slug', $like, caseSensitive: false)
                ->orWhereLike('description', $like, caseSensitive: false);
        });
    }

    /**
     * Return all cached registry rows ordered for display.
     *
     * @return Collection<int, self>
     */
    public static function allRows(): Collection
    {
        if (! self::tableReady()) {
            return new Collection;
        }

        if (self::$cachedAll === null) {
            self::$cachedAll = self::query()->ordered()->get();
        }

        return self::$cachedAll;
    }

    /**
     * Return only active registry rows ordered for display.
     *
     * @return Collection<int, self>
     */
    public static function activeRows(): Collection
    {
        return self::allRows()->where('is_active', true)->values();
    }

    /**
     * Return all known category labels (active + inactive), preserving legacy
     * canonical labels as fallback when a table has not been seeded yet.
     *
     * @return array<string, string>
     */
    public static function allLabels(): array
    {
        $rows = self::allRows();

        if ($rows->isEmpty()) {
            return Vendor::legacyCategoryLabels();
        }

        $labels = [];
        foreach ($rows as $row) {
            $labels[$row->slug] = $row->name;
        }

        foreach (Vendor::legacyCategoryLabels() as $slug => $label) {
            if (! array_key_exists($slug, $labels)) {
                $labels[$slug] = $label;
            }
        }

        return $labels;
    }

    /**
     * Return active category labels keyed by stable slug.
     *
     * @return array<string, string>
     */
    public static function activeLabels(): array
    {
        if (! self::tableReady() || self::allRows()->isEmpty()) {
            return Vendor::legacyCategoryLabels();
        }

        $labels = [];
        foreach (self::activeRows() as $row) {
            $labels[$row->slug] = $row->name;
        }

        return $labels;
    }

    /**
     * Build the classification-grouped array of active categories matching the
     * shape consumed by vendor registration and onboarding views.
     *
     * @return array<string, array{label: string, subtitle: string, categories: array<string, string>}>
     */
    public static function activeByClassification(): array
    {
        if (! self::tableReady() || self::allRows()->isEmpty()) {
            return Vendor::CLASSIFICATIONS;
        }

        $grouped = [];
        foreach (self::CLASSIFICATIONS as $key => $meta) {
            $grouped[$key] = [
                'label' => $meta['label'],
                'subtitle' => $meta['subtitle'],
                'categories' => [],
            ];
        }

        foreach (self::activeRows() as $row) {
            if (array_key_exists($row->classification, $grouped)) {
                $grouped[$row->classification]['categories'][$row->slug] = $row->name;
            }
        }

        return $grouped;
    }

    /**
     * Allowed active category slugs for one classification.
     *
     * @return list<string>
     */
    public static function activeSlugsForClassification(string $classification): array
    {
        if (! array_key_exists($classification, self::CLASSIFICATIONS)) {
            return [];
        }

        if (! self::tableReady() || self::allRows()->isEmpty()) {
            return array_keys(Vendor::CLASSIFICATIONS[$classification]['categories'] ?? []);
        }

        return self::activeRows()
            ->where('classification', $classification)
            ->pluck('slug')
            ->values()
            ->all();
    }

    /**
     * Union of all registry slugs and legacy canonical slugs so historical
     * records and direct links keep resolving cleanly.
     *
     * @return list<string>
     */
    public static function allSlugs(): array
    {
        $slugs = array_keys(Vendor::DIRECTORY_CATEGORIES);

        foreach (self::allRows() as $row) {
            $slugs[] = $row->slug;
        }

        return array_values(array_unique($slugs));
    }

    /**
     * Normalize a raw category slug or legacy alias against the registry and
     * legacy compatibility map. Returns null when unknown or "all".
     */
    public static function normalizeSlug(?string $slug): ?string
    {
        if (! $slug || strtolower(trim($slug)) === 'all') {
            return null;
        }

        $clean = strtolower(trim($slug));
        $canonical = Vendor::CATEGORY_ALIASES[$clean] ?? $clean;

        if (self::allRows()->contains('slug', $canonical)) {
            return $canonical;
        }

        return array_key_exists($canonical, Vendor::DIRECTORY_CATEGORIES) ? $canonical : null;
    }

    /**
     * Resolve the human-readable label for a category slug (active, inactive,
     * or legacy fallback).
     */
    public static function labelFor(?string $slug): string
    {
        if (! is_string($slug) || trim($slug) === '') {
            return 'Uncategorised';
        }

        $canonical = self::normalizeSlug($slug) ?? strtolower(trim($slug));
        $row = self::allRows()->firstWhere('slug', $canonical);

        if ($row !== null) {
            return $row->name;
        }

        return Vendor::legacyCategoryLabels()[$canonical]
            ?? Vendor::DIRECTORY_CATEGORIES[$canonical]['label']
            ?? ucwords(str_replace('-', ' ', $canonical));
    }

    /**
     * Resolve the icon key for a category slug (active, inactive, or fallback).
     */
    public static function iconFor(?string $slug): string
    {
        if (! is_string($slug) || trim($slug) === '') {
            return 'shapes';
        }

        $canonical = self::normalizeSlug($slug) ?? strtolower(trim($slug));
        $row = self::allRows()->firstWhere('slug', $canonical);

        if ($row !== null && is_string($row->icon) && $row->icon !== '') {
            return $row->icon;
        }

        return Vendor::DIRECTORY_CATEGORIES[$canonical]['icon'] ?? 'shapes';
    }

    /**
     * Compute real vendor listing counts keyed by canonical category slug,
     * folding legacy alias slugs so listings are never double-counted.
     *
     * @return array<string, int>
     */
    public static function vendorCountsByCanonicalSlug(bool $approvedOnly = false): array
    {
        if (! Schema::hasTable('vendors')) {
            return [];
        }

        $query = Vendor::query()->selectRaw('category, COUNT(*) as total')->groupBy('category');

        if ($approvedOnly) {
            $query->approved();
        }

        $raw = $query->pluck('total', 'category');
        $counts = [];

        foreach ($raw as $rawSlug => $count) {
            $canonical = self::normalizeSlug((string) $rawSlug) ?? strtolower(trim((string) $rawSlug));
            $counts[$canonical] = ($counts[$canonical] ?? 0) + (int) $count;
        }

        return $counts;
    }

    /**
     * Compute real vendor application counts keyed by canonical category slug.
     *
     * @return array<string, int>
     */
    public static function applicationCountsByCanonicalSlug(): array
    {
        if (! Schema::hasTable('vendor_applications')) {
            return [];
        }

        $raw = DB::table('vendor_applications')
            ->whereNotNull('category')
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $counts = [];

        foreach ($raw as $rawSlug => $count) {
            $canonical = self::normalizeSlug((string) $rawSlug) ?? strtolower(trim((string) $rawSlug));
            $counts[$canonical] = ($counts[$canonical] ?? 0) + (int) $count;
        }

        return $counts;
    }

    /**
     * Generate a clean, unique machine-readable slug from a category name.
     */
    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'category', 72, '');
        $slug = $base;
        $counter = 2;

        while (self::query()->where('slug', $slug)->exists() || array_key_exists($slug, Vendor::CATEGORY_ALIASES)) {
            $suffix = '-'.$counter;
            $slug = Str::limit($base, 80 - strlen($suffix), '').$suffix;
            $counter++;
        }

        return $slug;
    }

    /**
     * Human-readable classification label.
     */
    public function classificationLabel(): string
    {
        return self::CLASSIFICATIONS[$this->classification]['label']
            ?? ucfirst(str_replace(['-', '_'], ' ', (string) $this->classification));
    }
}
