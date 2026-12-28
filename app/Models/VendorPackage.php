<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class VendorPackage extends Model
{
    use HasFactory;

    public const FALLBACK_SERVICE_IMAGE = 'images/services/gala-dance-band.webp';

    /**
     * Supported pricing units selectable by the vendor.
     *
     * @var array<string, string>
     */
    public const PRICING_UNITS = [
        'per_day' => 'Per Day',
        'per_event' => 'Per Event',
        'per_person' => 'Per Person',
        'per_hour' => 'Per Hour',
    ];

    /**
     * Default performance service categories and curated realistic imagery.
     *
     * @var array<string, array{label: string, badge: string, default_image: string}>
     */
    public const SERVICE_CATEGORIES = [
        'traditional_kandyan' => [
            'label' => 'Traditional Kandyan',
            'badge' => 'Traditional Ritual Act',
            'default_image' => 'images/services/kandyan-magul-bera.webp',
        ],
        'jayamangala_gatha' => [
            'label' => 'Jayamangala Gatha',
            'badge' => 'Ceremonial Blessing Choir',
            'default_image' => 'images/services/jayamangala-gatha.webp',
        ],
        'live_band_acoustic' => [
            'label' => 'Live Bands & Acoustic',
            'badge' => 'Dinner & Party Ensemble',
            'default_image' => 'images/services/gala-dance-band.webp',
        ],
        'jazz_contemporary' => [
            'label' => 'Jazz & Contemporary',
            'badge' => 'Cocktail & Twilight',
            'default_image' => 'images/services/acoustic-saxophone.webp',
        ],
        'mc_toastmaster' => [
            'label' => 'MC & Toastmaster',
            'badge' => 'Bilingual MC & Protocol',
            'default_image' => 'images/services/master-of-ceremonies.webp',
        ],
    ];

    /**
     * Supported operational statuses for performance packages.
     *
     * @var array<string, string>
     */
    public const PACKAGE_STATUSES = [
        'active' => 'Active on Booking Engine',
        'inactive' => 'Inactive / Paused',
        'waitlist' => 'Peak Season Waitlist',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'name',
        'service_category',
        'price',
        'overtime_rate',
        'short_summary',
        'image_path',
        'artistes_count',
        'crew_count',
        'duration_hours',
        'duration_label',
        'repertoire_type',
        'pricing_unit',
        'advance_amount',
        'deliverables',
        'included_equipment',
        'setlist',
        'is_active',
        'package_status',
        'sort_order',
        'is_archived',
        'archived_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'overtime_rate' => 'decimal:2',
            'advance_amount' => 'decimal:2',
            'duration_hours' => 'decimal:2',
            'artistes_count' => 'integer',
            'crew_count' => 'integer',
            'deliverables' => 'array',
            'included_equipment' => 'array',
            'setlist' => 'array',
            'is_active' => 'boolean',
            'is_archived' => 'boolean',
            'archived_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->where('is_archived', false);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function rosterMembers(): BelongsToMany
    {
        return $this->belongsToMany(ServiceRosterMember::class, 'service_package_roster_member', 'vendor_package_id', 'service_roster_member_id')
            ->withPivot(['role_in_package', 'is_lead'])
            ->withTimestamps();
    }

    public function eventAssignments(): HasMany
    {
        return $this->hasMany(ServiceEventAssignment::class, 'vendor_package_id');
    }

    public function technicalRequirement(): HasOne
    {
        return $this->hasOne(ServiceTechnicalRequirement::class, 'vendor_package_id')->whereNull('service_event_assignment_id');
    }

    public function audioChannels(): HasMany
    {
        return $this->hasMany(ServiceAudioChannel::class, 'vendor_package_id')->orderBy('channel_number');
    }

    public function performanceSchedules(): HasMany
    {
        return $this->hasMany(ServicePerformanceSchedule::class, 'vendor_package_id')->orderBy('sequence_order');
    }

    public function pricingUnitLabel(): string
    {
        return self::PRICING_UNITS[$this->pricing_unit] ?? 'Per Event';
    }

    public function serviceCategoryLabel(): string
    {
        $cat = (string) ($this->service_category ?? '');

        return self::SERVICE_CATEGORIES[$cat]['label'] ?? ($cat !== '' ? ucwords(str_replace(['_', '-'], ' ', $cat)) : 'Performance Package');
    }

    public function serviceCategoryBadge(): string
    {
        $cat = (string) ($this->service_category ?? '');

        return self::SERVICE_CATEGORIES[$cat]['badge'] ?? $this->serviceCategoryLabel();
    }

    public function effectiveStatus(): string
    {
        if (! empty($this->package_status) && array_key_exists($this->package_status, self::PACKAGE_STATUSES)) {
            return $this->package_status;
        }

        return $this->is_active ? 'active' : 'inactive';
    }

    public function statusLabel(): string
    {
        return self::PACKAGE_STATUSES[$this->effectiveStatus()] ?? 'Active';
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->image_path) {
            if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
                return $this->image_path;
            }
            if (str_starts_with($this->image_path, 'images/')) {
                return asset($this->image_path);
            }
            if (Storage::disk('public')->exists($this->image_path)) {
                return asset('storage/'.ltrim($this->image_path, '/'));
            }
        }

        $cat = (string) ($this->service_category ?? '');
        $default = self::SERVICE_CATEGORIES[$cat]['default_image'] ?? self::FALLBACK_SERVICE_IMAGE;

        return asset($default);
    }
}
