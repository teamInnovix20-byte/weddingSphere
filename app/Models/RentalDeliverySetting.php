<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalDeliverySetting extends Model
{
    use HasFactory;

    public const CREW_REQUIREMENTS = [
        'technical_crew_selected' => 'Technical crew for selected equipment',
        'full_setup_breakdown' => 'Full setup & breakdown crew included',
        'driver_unload_only' => 'Driver & tailgate unloading only',
        'self_pickup_none' => 'No technical crew required',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'fuel_surcharge',
        'extra_distance_rate',
        'additional_trip_fee',
        'crew_charge',
        'crew_requirement',
        'min_crew_quantity',
        'crew_active',
        'crew_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fuel_surcharge' => 'decimal:2',
            'extra_distance_rate' => 'decimal:2',
            'additional_trip_fee' => 'decimal:2',
            'crew_charge' => 'decimal:2',
            'min_crew_quantity' => 'integer',
            'crew_active' => 'boolean',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function hasUnconfiguredCharges(): bool
    {
        return $this->fuel_surcharge === null
            || $this->extra_distance_rate === null
            || $this->additional_trip_fee === null
            || $this->crew_charge === null;
    }
}
