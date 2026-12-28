<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceAudioChannel extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'vendor_package_id',
        'service_event_assignment_id',
        'channel_number',
        'instrument_source',
        'microphone_requirement',
        'wireless_rf_details',
        'monitor_mix',
        'technical_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel_number' => 'integer',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(VendorPackage::class, 'vendor_package_id');
    }

    public function eventAssignment(): BelongsTo
    {
        return $this->belongsTo(ServiceEventAssignment::class, 'service_event_assignment_id');
    }
}
