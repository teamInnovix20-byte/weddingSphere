<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceEventAssignment extends Model
{
    use HasFactory;

    public const STATUSES = [
        'assigned' => 'Assigned',
        'confirmed' => 'Confirmed',
        'on_standby' => 'On Standby',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'vendor_inquiry_id',
        'vendor_package_id',
        'booking_reference',
        'event_name',
        'client_name',
        'venue',
        'event_date',
        'start_time',
        'end_time',
        'status',
        'booked_package_name',
        'booked_package_price',
        'booked_overtime_rate',
        'overtime_hours',
        'overtime_total',
        'total_price',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'booked_package_price' => 'decimal:2',
            'booked_overtime_rate' => 'decimal:2',
            'overtime_hours' => 'decimal:2',
            'overtime_total' => 'decimal:2',
            'total_price' => 'decimal:2',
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

    public function package(): BelongsTo
    {
        return $this->belongsTo(VendorPackage::class, 'vendor_package_id');
    }

    public function performers(): HasMany
    {
        return $this->hasMany(ServiceEventPerformer::class, 'service_event_assignment_id');
    }

    public function technicalRequirement(): HasOne
    {
        return $this->hasOne(ServiceTechnicalRequirement::class, 'service_event_assignment_id');
    }

    public function audioChannels(): HasMany
    {
        return $this->hasMany(ServiceAudioChannel::class, 'service_event_assignment_id')->orderBy('channel_number');
    }

    public function performanceSchedules(): HasMany
    {
        return $this->hasMany(ServicePerformanceSchedule::class, 'service_event_assignment_id')->orderBy('sequence_order');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
