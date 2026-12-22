<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPackage extends Model
{
    use HasFactory;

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
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'name',
        'price',
        'short_summary',
        'pricing_unit',
        'advance_amount',
        'deliverables',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'advance_amount' => 'decimal:2',
            'deliverables' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function pricingUnitLabel(): string
    {
        return self::PRICING_UNITS[$this->pricing_unit] ?? 'Per Event';
    }
}
