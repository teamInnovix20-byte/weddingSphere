<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePerformanceSchedule extends Model
{
    use HasFactory;

    public const CUE_CATEGORIES = [
        'preparation' => 'Artiste Preparation',
        'processional' => 'Traditional Processional',
        'jayamangala_gatha' => 'Jayamangala Gatha',
        'poruwa_ceremony' => 'Poruwa & Nekath Ceremony',
        'reception' => 'Reception & Gala Set',
        'general' => 'General Run of Show',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'vendor_package_id',
        'service_event_assignment_id',
        'sequence_order',
        'timing_label',
        'cue_title',
        'cue_category',
        'instructions',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence_order' => 'integer',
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

    public function cueCategoryLabel(): string
    {
        return self::CUE_CATEGORIES[$this->cue_category] ?? 'Run of Show';
    }
}
