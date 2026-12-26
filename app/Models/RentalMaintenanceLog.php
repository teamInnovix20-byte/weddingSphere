<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalMaintenanceLog extends Model
{
    use HasFactory;

    public const TYPES = [
        'routine_service' => 'Routine service',
        'repair' => 'Repair',
        'calibration' => 'Calibration & QA',
        'safety_inspection' => 'Safety inspection',
    ];

    public const STATUSES = [
        'scheduled' => 'Scheduled',
        'in_progress' => 'In maintenance',
        'completed' => 'Completed',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'rental_equipment_id',
        'maintenance_type',
        'quantity',
        'start_date',
        'end_date',
        'status',
        'notes',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->maintenance_type] ?? ucfirst(str_replace('_', ' ', (string) $this->maintenance_type));
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(RentalEquipment::class, 'rental_equipment_id');
    }
}
