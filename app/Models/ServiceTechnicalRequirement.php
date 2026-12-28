<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceTechnicalRequirement extends Model
{
    use HasFactory;

    public const APPROVAL_STATUSES = [
        'pending' => 'Pending Venue Review',
        'sent' => 'Sent to Venue / Planner',
        'approved' => 'Venue Approved',
        'revision_requested' => 'Revision Requested',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'vendor_package_id',
        'service_event_assignment_id',
        'title',
        'stage_dimensions',
        'power_requirements',
        'dressing_room_requirements',
        'green_room_facilities',
        'hospitality_requirements',
        'venue_approval_status',
        'notes',
    ];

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

    public function approvalLabel(): string
    {
        return self::APPROVAL_STATUSES[$this->venue_approval_status] ?? ucfirst((string) $this->venue_approval_status);
    }
}
