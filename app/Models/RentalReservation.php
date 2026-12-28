<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalReservation extends Model
{
    use HasFactory;

    public const STATUSES = [
        'confirmed' => 'Confirmed',
        'pending' => 'Pending',
        'cancelled' => 'Cancelled',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'vendor_inquiry_id',
        'user_id',
        'booking_reference',
        'event_name',
        'client_name',
        'venue',
        'rental_delivery_zone_id',
        'delivery_zone_name',
        'delivery_configured',
        'delivery_base_rate',
        'apply_fuel_surcharge',
        'fuel_surcharge_rate',
        'applied_fuel_surcharge',
        'extra_distance_km',
        'extra_distance_rate',
        'applied_extra_distance_cost',
        'additional_trips',
        'additional_trip_rate',
        'applied_additional_trip_cost',
        'crew_requirement',
        'crew_quantity',
        'crew_dispatch_enabled',
        'crew_charge_rate',
        'applied_crew_charge',
        'crew_notes',
        'delivery_total',
        'grand_total',
        'delivery_saved_at',
        'start_date',
        'end_date',
        'status',
        'hold_expires_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'hold_expires_at' => 'datetime',
            'delivery_saved_at' => 'datetime',
            'delivery_configured' => 'boolean',
            'delivery_base_rate' => 'decimal:2',
            'apply_fuel_surcharge' => 'boolean',
            'fuel_surcharge_rate' => 'decimal:2',
            'applied_fuel_surcharge' => 'decimal:2',
            'extra_distance_km' => 'decimal:2',
            'extra_distance_rate' => 'decimal:2',
            'applied_extra_distance_cost' => 'decimal:2',
            'additional_trips' => 'integer',
            'additional_trip_rate' => 'decimal:2',
            'applied_additional_trip_cost' => 'decimal:2',
            'crew_quantity' => 'integer',
            'crew_dispatch_enabled' => 'boolean',
            'crew_charge_rate' => 'decimal:2',
            'applied_crew_charge' => 'decimal:2',
            'delivery_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(VendorInquiry::class, 'vendor_inquiry_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(RentalDeliveryZone::class, 'rental_delivery_zone_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RentalReservationItem::class, 'rental_reservation_id');
    }

    public function isExpiredHold(): bool
    {
        return $this->status === 'pending'
            && $this->hold_expires_at !== null
            && $this->hold_expires_at->isPast();
    }

    public function totalValue(): float
    {
        return round((float) $this->items->sum('line_total'), 2);
    }

    public function deliveryTotalValue(): float
    {
        return $this->delivery_configured ? round((float) $this->delivery_total, 2) : 0.0;
    }

    public function grandTotalValue(): float
    {
        if (! $this->delivery_configured) {
            return $this->totalValue();
        }

        return round($this->totalValue() + $this->deliveryTotalValue(), 2);
    }

    public function crewRequirementLabel(): string
    {
        $key = $this->crew_requirement ?: 'technical_crew_selected';

        return RentalDeliverySetting::CREW_REQUIREMENTS[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    public function durationDays(): int
    {
        if (! $this->start_date || ! $this->end_date) {
            return 1;
        }

        return max(1, (int) $this->start_date->diffInDays($this->end_date) + 1);
    }
}
