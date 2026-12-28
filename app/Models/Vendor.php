<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Vendor extends Model
{
    use HasFactory;

    /**
     * Vendor classifications and their 22 primary categories.
     *
     * @var array<string, array{label: string, subtitle: string, categories: array<string, string>}>
     */
    public const CLASSIFICATIONS = [
        'portfolio' => [
            'label' => 'Portfolio-Based',
            'subtitle' => 'Photographers, Venues, Bridal, Florals & Cakes',
            'categories' => [
                'photography' => 'Photography',
                'videography' => 'Videography',
                'makeup-artists' => 'Makeup Artists',
                'bridal-dressing' => 'Bridal Dressing',
                'wedding-cakes' => 'Wedding Cakes',
                'decorations' => 'Decorations',
                'floral-decorations' => 'Floral Decorations',
                'wedding-halls' => 'Wedding Halls',
                'luxury-cars' => 'Luxury Cars',
                'poruwa-suppliers' => 'Poruwa Suppliers',
                'honeymoon-packages' => 'Honeymoon Packages',
            ],
        ],
        'service' => [
            'label' => 'Performance & Service',
            'subtitle' => 'DJs, Live Bands, Catering, Hosts & Security',
            'categories' => [
                'djs' => 'DJs',
                'music-bands' => 'Music Bands',
                'dance-groups' => 'Dance Groups',
                'event-hosts' => 'Event Hosts',
                'catering' => 'Catering',
                'security-services' => 'Security Services',
            ],
        ],
        'rental' => [
            'label' => 'Equipment & Rental',
            'subtitle' => 'Sound Systems, Lighting, Tents & Furniture',
            'categories' => [
                'sound-systems' => 'Sound Systems',
                'lighting' => 'Lighting',
                'tent-rental' => 'Tent Rental',
                'furniture-rental' => 'Furniture Rental',
                'generator-rental' => 'Generator Rental',
            ],
        ],
    ];

    /**
     * Primary district / service coverage options across Sri Lanka.
     *
     * @var array<string, string>
     */
    public const LOCATIONS = [
        'colombo' => 'Colombo',
        'negombo' => 'Negombo',
        'kalutara' => 'Kalutara & Bentota',
        'kandy' => 'Kandy',
        'galle' => 'Galle',
        'matara' => 'Matara',
        'nuwara-eliya' => 'Nuwara Eliya',
        'kurunegala' => 'Kurunegala',
        'anuradhapura' => 'Anuradhapura',
        'jaffna' => 'Jaffna',
        'trincomalee' => 'Trincomalee',
        'islandwide' => 'Islandwide Coverage',
    ];

    /**
     * Aliases mapping shorthand or legacy category slugs to the 22 canonical slugs.
     *
     * @var array<string, string>
     */
    public const CATEGORY_ALIASES = [
        'halls' => 'wedding-halls',
        'venues' => 'wedding-halls',
        'floral' => 'floral-decorations',
        'decoration' => 'floral-decorations',
        'makeup' => 'makeup-artists',
        'beauty' => 'makeup-artists',
        'dressing' => 'bridal-dressing',
        'bridal' => 'bridal-dressing',
        'poruwa' => 'poruwa-suppliers',
        'cake' => 'wedding-cakes',
        'cakes' => 'wedding-cakes',
        'bands' => 'music-bands',
        'music' => 'music-bands',
        'dance' => 'dance-groups',
        'sound' => 'sound-systems',
        'cars' => 'luxury-cars',
        'transport' => 'luxury-cars',
        'marquees' => 'tent-rental',
        'furniture' => 'furniture-rental',
        'generators' => 'generator-rental',
        'security' => 'security-services',
        'hosts' => 'event-hosts',
        'honeymoon' => 'honeymoon-packages',
        'invitations' => 'decorations',
    ];

    /**
     * UI metadata (icon, unit noun, gradient, default photo, ordering) for the 22 directory categories.
     *
     * @var array<string, array{label: string, noun: string, icon: string, gradient: string, image: string, extra: bool}>
     */
    public const DIRECTORY_CATEGORIES = [
        'wedding-halls' => ['label' => 'Wedding Halls', 'noun' => 'venues', 'icon' => 'building', 'gradient' => 'linear-gradient(160deg,#a9808a 0%,#7d3b50 55%,#5c132e 100%)', 'image' => 'images/vendors/venue-grand-ballroom.jpg', 'extra' => false],
        'photography' => ['label' => 'Photography', 'noun' => 'studios', 'icon' => 'camera', 'gradient' => 'linear-gradient(160deg,#d9a37f 0%,#8a4a5e 60%,#5c132e 100%)', 'image' => 'images/vendors/photo-kandyan-poruwa.jpg', 'extra' => false],
        'videography' => ['label' => 'Videography', 'noun' => 'creators', 'icon' => 'video', 'gradient' => 'linear-gradient(160deg,#d8be98 0%,#8c6958 100%)', 'image' => 'images/vendors/photo-beach-sunset.jpg', 'extra' => false],
        'catering' => ['label' => 'Catering', 'noun' => 'suppliers', 'icon' => 'utensils', 'gradient' => 'linear-gradient(160deg,#f3b58a 0%,#b3566f 100%)', 'image' => 'images/vendors/venue-heritage-courtyard.jpg', 'extra' => false],
        'floral-decorations' => ['label' => 'Floral Decor', 'noun' => 'florists', 'icon' => 'flower', 'gradient' => 'linear-gradient(160deg,#e8b4c2 0%,#a35a74 100%)', 'image' => 'images/vendors/floral-poruwa-decor.jpg', 'extra' => false],
        'makeup-artists' => ['label' => 'Makeup & Hair', 'noun' => 'artists', 'icon' => 'brush', 'gradient' => 'linear-gradient(160deg,#ffd9a0 0%,#e8896b 100%)', 'image' => 'images/vendors/bridal-makeup-jewellery.jpg', 'extra' => false],
        'bridal-dressing' => ['label' => 'Bridal Dressing', 'noun' => 'stylists', 'icon' => 'user', 'gradient' => 'linear-gradient(160deg,#c4a1b3 0%,#732f46 100%)', 'image' => 'images/vendors/bridal-makeup-jewellery.jpg', 'extra' => false],
        'poruwa-suppliers' => ['label' => 'Poruwa Decor', 'noun' => 'artisans', 'icon' => 'landmark', 'gradient' => 'linear-gradient(160deg,#d2b8a8 0%,#7a5360 100%)', 'image' => 'images/vendors/floral-poruwa-decor.jpg', 'extra' => false],

        'decorations' => ['label' => 'Decorations', 'noun' => 'designers', 'icon' => 'sparkles', 'gradient' => 'linear-gradient(160deg,#d6c0a0 0%,#8a6a4e 100%)', 'image' => 'images/vendors/floral-poruwa-decor.jpg', 'extra' => true],
        'wedding-cakes' => ['label' => 'Wedding Cake', 'noun' => 'bakers', 'icon' => 'cake', 'gradient' => 'linear-gradient(160deg,#f0c9a8 0%,#c57a8c 100%)', 'image' => 'images/vendors/wedding-cake-luxury.jpg', 'extra' => true],
        'djs' => ['label' => 'Wedding DJs', 'noun' => 'artists', 'icon' => 'headphones', 'gradient' => 'linear-gradient(160deg,#9c7d8a 0%,#4f1f33 100%)', 'image' => 'images/vendors/venue-grand-ballroom.jpg', 'extra' => true],
        'music-bands' => ['label' => 'Music Bands', 'noun' => 'bands', 'icon' => 'music', 'gradient' => 'linear-gradient(160deg,#b9a38d 0%,#5b4a4f 100%)', 'image' => 'images/vendors/venue-heritage-courtyard.jpg', 'extra' => true],
        'dance-groups' => ['label' => 'Dance Troupes', 'noun' => 'troupes', 'icon' => 'users', 'gradient' => 'linear-gradient(160deg,#e3b99a 0%,#b0647c 100%)', 'image' => 'images/vendors/photo-kandyan-poruwa.jpg', 'extra' => true],
        'sound-systems' => ['label' => 'Sound System', 'noun' => 'providers', 'icon' => 'volume-2', 'gradient' => 'linear-gradient(160deg,#9c8b92 0%,#4f2f3c 100%)', 'image' => 'images/vendors/venue-grand-ballroom.jpg', 'extra' => true],
        'lighting' => ['label' => 'Lighting Sets', 'noun' => 'crews', 'icon' => 'sun', 'gradient' => 'linear-gradient(160deg,#f2d9b8 0%,#9a6b3e 100%)', 'image' => 'images/vendors/venue-heritage-courtyard.jpg', 'extra' => true],
        'luxury-cars' => ['label' => 'Luxury Cars', 'noun' => 'fleets', 'icon' => 'car', 'gradient' => 'linear-gradient(160deg,#b59a98 0%,#5c3b46 100%)', 'image' => 'images/vendors/photo-church-gala.jpg', 'extra' => true],
        'tent-rental' => ['label' => 'Marquees / Tents', 'noun' => 'setups', 'icon' => 'tent', 'gradient' => 'linear-gradient(160deg,#c9b49c 0%,#7b5a44 100%)', 'image' => 'images/vendors/venue-beach-resort.jpg', 'extra' => true],
        'furniture-rental' => ['label' => 'Furniture Hire', 'noun' => 'sets', 'icon' => 'armchair', 'gradient' => 'linear-gradient(160deg,#cbb8a9 0%,#78555c 100%)', 'image' => 'images/vendors/venue-heritage-courtyard.jpg', 'extra' => true],
        'generator-rental' => ['label' => 'Generators', 'noun' => 'units', 'icon' => 'plug', 'gradient' => 'linear-gradient(160deg,#a3989a 0%,#4c3b42 100%)', 'image' => 'images/vendors/venue-beach-resort.jpg', 'extra' => true],
        'security-services' => ['label' => 'VIP Security', 'noun' => 'firms', 'icon' => 'shield-check', 'gradient' => 'linear-gradient(160deg,#8d7d84 0%,#3f2731 100%)', 'image' => 'images/vendors/venue-grand-ballroom.jpg', 'extra' => true],
        'event-hosts' => ['label' => 'Hosts & MCs', 'noun' => 'hosts', 'icon' => 'mic', 'gradient' => 'linear-gradient(160deg,#d8b99c 0%,#8d4e62 100%)', 'image' => 'images/vendors/photo-kandyan-poruwa.jpg', 'extra' => true],
        'honeymoon-packages' => ['label' => 'Honeymoon', 'noun' => 'tours', 'icon' => 'plane', 'gradient' => 'linear-gradient(160deg,#e9c6a8 0%,#a66376 100%)', 'image' => 'images/vendors/photo-tea-highlands.jpg', 'extra' => true],
    ];

    /**
     * Return the static legacy flat map of canonical category slugs => labels.
     * Preserved as compatibility fallback for seeding and pre-migration contexts.
     *
     * @return array<string, string>
     */
    public static function legacyCategoryLabels(): array
    {
        $labels = [];
        foreach (self::CLASSIFICATIONS as $group) {
            $labels += $group['categories'];
        }

        return $labels;
    }

    /**
     * Return a flat map of all category slugs => labels from the central
     * database-backed registry (falling back to legacy constants).
     *
     * @return array<string, string>
     */
    public static function allCategoryLabels(): array
    {
        return VendorCategory::allLabels();
    }

    /**
     * Normalize any shorthand/legacy slug to a canonical category slug (or null if invalid).
     */
    public static function normalizeCategory(?string $slug): ?string
    {
        return VendorCategory::normalizeSlug($slug);
    }

    /**
     * Return all database slug values that map to a canonical category slug.
     *
     * @return list<string>
     */
    public static function categorySlugVariants(string $canonical): array
    {
        $variants = [$canonical];
        foreach (self::CATEGORY_ALIASES as $alias => $target) {
            if ($target === $canonical) {
                $variants[] = $alias;
            }
        }

        return array_values(array_unique($variants));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'business_name',
        'slug',
        'vendor_type',
        'category',
        'location',
        'island_wide',
        'description',
        'starting_price',
        'price_note',
        'highlights',
        'specialties',
        'service_specs',
        'delivery_setup',
        'business_registration_no',
        'verification_doc_path',
        'contact_phone',
        'contact_email',
        'website_url',
        'cover_image_path',
        'starter_samples',
        'portfolio_meta',
        'rating',
        'reviews_count',
        'verification_status',
        'activation_status',
        'activated_at',
        'activated_by',
        'is_featured',
        'terms_accepted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'island_wide' => 'boolean',
            'starting_price' => 'decimal:2',
            'highlights' => 'array',
            'specialties' => 'array',
            'delivery_setup' => 'array',
            'starter_samples' => 'array',
            'portfolio_meta' => 'array',
            'rating' => 'decimal:2',
            'reviews_count' => 'integer',
            'activated_at' => 'datetime',
            'is_featured' => 'boolean',
            'terms_accepted_at' => 'datetime',
        ];
    }

    /**
     * Public URL for the vendor's cover image, falling back to the category's editorial photo.
     */
    protected function coverImageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $path = $this->cover_image_path;

            if ($path) {
                if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                    return $path;
                }

                if (str_starts_with($path, 'images/') || str_starts_with($path, '/images/')) {
                    $relative = ltrim($path, '/');

                    if (file_exists(public_path($relative))) {
                        return asset($relative);
                    }
                } else {
                    return Storage::disk('public')->url($path);
                }
            }

            $defaultRel = self::DIRECTORY_CATEGORIES[$this->canonical_category]['image'] ?? null;

            return ($defaultRel && file_exists(public_path($defaultRel))) ? asset($defaultRel) : null;
        });
    }

    /**
     * Canonical category slug for this vendor.
     */
    protected function canonicalCategory(): Attribute
    {
        return Attribute::get(fn (): string => self::normalizeCategory($this->category) ?? $this->category);
    }

    /**
     * Human-readable category label.
     */
    protected function categoryLabel(): Attribute
    {
        return Attribute::get(fn (): string => VendorCategory::labelFor($this->canonical_category));
    }

    /**
     * Human-readable district / coverage label.
     */
    protected function locationLabel(): Attribute
    {
        return Attribute::get(function (): string {
            $base = self::LOCATIONS[$this->location] ?? ucwords(str_replace('-', ' ', (string) $this->location));

            if ($this->island_wide && $this->location !== 'islandwide') {
                return "{$base} & Islandwide";
            }

            return $base;
        });
    }

    /**
     * Category-matched fallback gradient when a vendor has no cover image.
     */
    protected function cardGradient(): Attribute
    {
        return Attribute::get(function (): string {
            $canonical = $this->canonical_category;

            return self::DIRECTORY_CATEGORIES[$canonical]['gradient']
                ?? 'linear-gradient(160deg,#d9a37f 0%,#8a4a5e 60%,#5c132e 100%)';
        });
    }

    /**
     * Unique specialty/highlight tags for display on cards and comparison tables.
     *
     * @return list<string>
     */
    public function displayTags(): array
    {
        $combined = array_merge(
            is_array($this->specialties) ? $this->specialties : [],
            is_array($this->highlights) ? $this->highlights : []
        );

        $unique = [];
        foreach ($combined as $tag) {
            $clean = trim((string) $tag);
            if ($clean !== '' && ! in_array($clean, $unique, true)) {
                $unique[] = $clean;
            }
        }

        return $unique;
    }

    /**
     * Scope: only approved vendors visible in the public directory.
     *
     * Vendors created directly (legacy directory profiles and admin fixtures)
     * remain visible once approved. Vendors linked to a vendor application only
     * become public after an explicit activation step.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('verification_status', 'approved')
            ->where(function (Builder $sub): void {
                $sub->where('activation_status', 'active')
                    ->orWhereDoesntHave('application');
            });
    }

    /**
     * Whether this vendor may be shown in the public directory or handled by
     * public vendor endpoints.
     */
    public function isPubliclyVisible(): bool
    {
        if ($this->verification_status !== 'approved') {
            return false;
        }

        if ($this->activation_status === 'active') {
            return true;
        }

        return ! $this->application()->exists();
    }

    /**
     * Scope: keyword search across name, description, location, category, price note, and tags.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%'.strtolower($term).'%';

        return $query->where(function (Builder $sub) use ($like) {
            $sub->whereRaw('LOWER(business_name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(location) LIKE ?', [$like])
                ->orWhereRaw('LOWER(category) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(price_note, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(CAST(highlights AS TEXT), \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(CAST(specialties AS TEXT), \'\')) LIKE ?', [$like]);
        });
    }

    /**
     * Scope: filter by canonical category (matching both canonical and legacy slugs).
     */
    public function scopeInCategory(Builder $query, ?string $category): Builder
    {
        $canonical = self::normalizeCategory($category);
        if (! $canonical) {
            return $query;
        }

        return $query->whereIn('category', self::categorySlugVariants($canonical));
    }

    /**
     * Scope: filter by district/region (includes island-wide vendors).
     */
    public function scopeInLocation(Builder $query, ?string $location): Builder
    {
        $location = strtolower(trim((string) $location));
        if ($location === '' || $location === 'all') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($location) {
            $sub->where('location', $location)
                ->orWhere('location', 'islandwide')
                ->orWhere('island_wide', true);
        });
    }

    /**
     * Scope: filter by maximum starting price in LKR.
     */
    public function scopeMaxBudget(Builder $query, ?float $maxBudget): Builder
    {
        if ($maxBudget === null || $maxBudget <= 0) {
            return $query;
        }

        return $query->where('starting_price', '<=', $maxBudget);
    }

    /**
     * Scope: filter out vendors that have marked a specific date as unavailable.
     */
    public function scopeAvailableOn(Builder $query, ?string $date): Builder
    {
        if (! $date) {
            return $query;
        }

        return $query->whereDoesntHave('unavailableDates', function (Builder $sub) use ($date) {
            $sub->whereDate('date', $date);
        });
    }

    /**
     * Scope: filter by minimum rating.
     */
    public function scopeMinRating(Builder $query, ?float $minRating): Builder
    {
        if ($minRating === null || $minRating <= 0) {
            return $query;
        }

        return $query->where('rating', '>=', $minRating);
    }

    /**
     * Scope: filter by specialty/highlight keyword.
     */
    public function scopeWithSpecialty(Builder $query, ?string $specialty): Builder
    {
        $specialty = trim((string) $specialty);
        if ($specialty === '' || strtolower($specialty) === 'all') {
            return $query;
        }

        $like = '%'.strtolower($specialty).'%';

        return $query->where(function (Builder $sub) use ($like) {
            $sub->whereRaw('LOWER(COALESCE(CAST(specialties AS TEXT), \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(CAST(highlights AS TEXT), \'\')) LIKE ?', [$like]);
        });
    }

    /**
     * Scope: apply directory sort order.
     */
    public function scopeSortedBy(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'price-asc' => $query->orderBy('starting_price', 'asc')->orderByDesc('rating'),
            'price-desc' => $query->orderBy('starting_price', 'desc')->orderByDesc('rating'),
            'rating' => $query->orderByDesc('rating')->orderByDesc('reviews_count'),
            'reviews' => $query->orderByDesc('reviews_count')->orderByDesc('rating'),
            default => $query->orderByDesc('is_featured')->orderByDesc('rating')->orderByDesc('reviews_count'),
        };
    }

    /**
     * User account that owns this vendor business profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Direct chat conversations between this storefront and couples.
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * Vendor application submitted for this business profile, if any.
     *
     * The vendor_id column is unique, so a profile has at most one application.
     */
    public function application(): HasOne
    {
        return $this->hasOne(VendorApplication::class);
    }

    /**
     * Activation readiness checks recorded for this vendor.
     */
    public function activationChecks(): HasMany
    {
        return $this->hasMany(VendorActivationCheck::class);
    }

    /**
     * Dates blocked/booked by this vendor.
     */
    public function unavailableDates(): HasMany
    {
        return $this->hasMany(VendorUnavailableDate::class);
    }

    /**
     * Custom pricing packages created by this vendor.
     */
    public function packages(): HasMany
    {
        return $this->hasMany(VendorPackage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Couple quote & availability inquiries for this vendor.
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(VendorInquiry::class);
    }

    /**
     * Signed-in profile views of this storefront (Reports > Venue Search).
     */
    public function views(): HasMany
    {
        return $this->hasMany(VendorView::class);
    }

    /**
     * Verified couple reviews for this vendor.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(VendorReview::class);
    }

    /**
     * Users who have shortlisted/saved this vendor.
     */
    public function savedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_vendors')->withTimestamps();
    }

    /**
     * Rental equipment categories defined by this vendor.
     */
    public function rentalCategories(): HasMany
    {
        return $this->hasMany(RentalCategory::class);
    }

    /**
     * Equipment items managed in this vendor's rental inventory.
     */
    public function rentalEquipment(): HasMany
    {
        return $this->hasMany(RentalEquipment::class);
    }

    /**
     * Equipment reservations belonging to this vendor.
     */
    public function rentalReservations(): HasMany
    {
        return $this->hasMany(RentalReservation::class);
    }

    /**
     * Maintenance schedules & logs for this vendor's equipment.
     */
    public function rentalMaintenanceLogs(): HasMany
    {
        return $this->hasMany(RentalMaintenanceLog::class);
    }

    /**
     * Equipment rental packages defined by this vendor.
     */
    public function rentalPackages(): HasMany
    {
        return $this->hasMany(RentalPackage::class);
    }

    /**
     * Delivery service zones & base rates configured by this vendor.
     */
    public function rentalDeliveryZones(): HasMany
    {
        return $this->hasMany(RentalDeliveryZone::class);
    }

    /**
     * Delivery surcharges & crew configuration for this vendor.
     */
    public function rentalDeliverySetting(): HasOne
    {
        return $this->hasOne(RentalDeliverySetting::class);
    }

    /**
     * Custom performance service categories defined by this vendor.
     */
    public function serviceCategories(): HasMany
    {
        return $this->hasMany(ServiceCategory::class);
    }

    /**
     * Lead artistes and technical crew members in this vendor's roster.
     */
    public function serviceRosterMembers(): HasMany
    {
        return $this->hasMany(ServiceRosterMember::class);
    }

    /**
     * Event performance assignments belonging to this vendor.
     */
    public function serviceEventAssignments(): HasMany
    {
        return $this->hasMany(ServiceEventAssignment::class);
    }

    /**
     * Stage and green room technical requirements for this vendor.
     */
    public function serviceTechnicalRequirements(): HasMany
    {
        return $this->hasMany(ServiceTechnicalRequirement::class);
    }

    /**
     * Audio patch and RF channel entries for this vendor.
     */
    public function serviceAudioChannels(): HasMany
    {
        return $this->hasMany(ServiceAudioChannel::class);
    }

    /**
     * Poruwa & Nekath performance schedule cues for this vendor.
     */
    public function servicePerformanceSchedules(): HasMany
    {
        return $this->hasMany(ServicePerformanceSchedule::class);
    }

    /**
     * Linked settlement bank account and escrow commission configuration.
     */
    public function payoutAccount(): HasOne
    {
        return $this->hasOne(VendorPayoutAccount::class);
    }

    /**
     * Bank payout transfers issued to this vendor.
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(VendorPayout::class);
    }

    /**
     * Couple booking requests directed to this vendor storefront.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
