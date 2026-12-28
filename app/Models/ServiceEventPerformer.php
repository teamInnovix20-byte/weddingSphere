<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceEventPerformer extends Model
{
    use HasFactory;

    public const STATUSES = [
        'assigned' => 'Assigned',
        'confirmed' => 'Confirmed',
        'on_standby' => 'On Standby',
        'unavailable' => 'Unavailable',
        'replaced' => 'Replaced',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'service_event_assignment_id',
        'service_roster_member_id',
        'backup_member_id',
        'replaced_member_id',
        'assignment_role',
        'status',
        'replacement_reason',
        'replaced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'replaced_at' => 'datetime',
        ];
    }

    public function eventAssignment(): BelongsTo
    {
        return $this->belongsTo(ServiceEventAssignment::class, 'service_event_assignment_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(ServiceRosterMember::class, 'service_roster_member_id');
    }

    public function backupMember(): BelongsTo
    {
        return $this->belongsTo(ServiceRosterMember::class, 'backup_member_id');
    }

    public function replacedMember(): BelongsTo
    {
        return $this->belongsTo(ServiceRosterMember::class, 'replaced_member_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
