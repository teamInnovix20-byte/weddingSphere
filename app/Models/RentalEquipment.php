<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class RentalEquipment extends Model
{
    use HasFactory;

    protected $table = 'rental_equipment';

    /**
     * Supported rental equipment categories with icons and fallback equipment artwork.
     *
     * @var array<string, array{label: string, icon: string, default_image: string}>
     */
    public const CATEGORIES = [
        'sound-systems' => [
            'label' => 'Sound Systems & PAs',
            'icon' => 'volume-2',
            'default_image' => 'images/rental/line-array-speaker.webp',
        ],
        'lighting' => [
            'label' => 'Lighting & Truss',
            'icon' => 'sparkles',
            'default_image' => 'images/rental/led-stage-light.webp',
        ],
        'furniture' => [
            'label' => 'Chairs & Tables',
            'icon' => 'armchair',
            'default_image' => 'images/rental/chiavari-chairs.webp',
        ],
        'marquees' => [
            'label' => 'Marquees & Tents',
            'icon' => 'tent',
            'default_image' => 'images/rental/marquee-tent.webp',
        ],
        'generators' => [
            'label' => 'Silent Generators',
            'icon' => 'zap',
            'default_image' => 'images/rental/silent-generator.webp',
        ],
        'staging' => [
            'label' => 'Staging & Flight Cases',
            'icon' => 'layers',
            'default_image' => 'images/rental/stage-truss.webp',
        ],
    ];

    public const FALLBACK_WAREHOUSE_IMAGE = 'images/rental/equipment-dispatch-bay.webp';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'rental_category_id',
        'name',
        'sku',
        'category',
        'brand',
        'model',
        'description',
        'unit_label',
        'total_quantity',
        'maintenance_quantity',
        'low_stock_threshold',
        'daily_rate',
        'power_spec',
        'technical_specs',
        'image_path',
        'is_archived',
        'archived_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_quantity' => 'integer',
            'maintenance_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'daily_rate' => 'decimal:2',
            'is_archived' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function categoryRecord(): BelongsTo
    {
        return $this->belongsTo(RentalCategory::class, 'rental_category_id');
    }

    public function packageItems(): HasMany
    {
        return $this->hasMany(RentalPackageItem::class, 'rental_equipment_id');
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(RentalMaintenanceLog::class, 'rental_equipment_id');
    }

    public function reservationItems(): HasMany
    {
        return $this->hasMany(RentalReservationItem::class, 'rental_equipment_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_archived', false);
    }

    protected function categoryLabel(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->relationLoaded('categoryRecord') && $this->categoryRecord) {
                return $this->categoryRecord->name;
            }

            return self::CATEGORIES[$this->category]['label']
                ?? ucwords(str_replace('-', ' ', (string) $this->category));
        });
    }

    protected function categoryIcon(): Attribute
    {
        return Attribute::get(fn (): string => self::CATEGORIES[$this->category]['icon'] ?? 'package');
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): string {
            $path = $this->image_path;

            if ($path) {
                if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                    return $path;
                }

                if (str_starts_with($path, 'images/') || str_starts_with($path, '/images/')) {
                    $relative = ltrim($path, '/');

                    // Seamlessly upgrade legacy default SVG paths to optimized WebP photographs
                    if (str_starts_with($relative, 'images/rental/') && str_ends_with($relative, '.svg')) {
                        $webpVariant = substr($relative, 0, -4).'.webp';
                        if (file_exists(public_path($webpVariant))) {
                            return asset($webpVariant);
                        }
                    }

                    if (file_exists(public_path($relative))) {
                        return asset($relative);
                    }
                } elseif (Storage::disk('public')->exists($path)) {
                    // Prioritize actual vendor-uploaded photographs stored on the public disk
                    return Storage::disk('public')->url($path);
                }
            }

            return asset($this->resolveDefaultImagePath());
        });
    }

    /**
     * Resolve the best matching local WebP equipment photograph based on item name & category.
     */
    private function resolveDefaultImagePath(): string
    {
        $name = mb_strtolower((string) $this->name);

        $keywordMap = [
            'flight case' => 'images/rental/audio-flight-cases.webp',
            'road case' => 'images/rental/audio-flight-cases.webp',
            'truss' => 'images/rental/stage-truss.webp',
            'generator' => 'images/rental/silent-generator.webp',
            'marquee' => 'images/rental/marquee-tent.webp',
            'tent' => 'images/rental/marquee-tent.webp',
            'canopy' => 'images/rental/marquee-tent.webp',
            'chair' => 'images/rental/chiavari-chairs.webp',
            'chiavari' => 'images/rental/chiavari-chairs.webp',
            'light' => 'images/rental/led-stage-light.webp',
            'wash' => 'images/rental/led-stage-light.webp',
            'speaker' => 'images/rental/line-array-speaker.webp',
            'line array' => 'images/rental/line-array-speaker.webp',
            'audio' => 'images/rental/line-array-speaker.webp',
        ];

        foreach ($keywordMap as $keyword => $candidate) {
            if (str_contains($name, $keyword) && file_exists(public_path($candidate))) {
                return $candidate;
            }
        }

        $categoryDefault = self::CATEGORIES[$this->category]['default_image'] ?? self::FALLBACK_WAREHOUSE_IMAGE;

        return file_exists(public_path($categoryDefault))
            ? $categoryDefault
            : self::FALLBACK_WAREHOUSE_IMAGE;
    }
}
