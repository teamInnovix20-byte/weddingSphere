<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorApplicationEvent extends Model
{
    use HasFactory;

    /**
     * Event types recorded in the application timeline.
     *
     * @var array<string, string>
     */
    public const TYPES = [
        'submitted' => 'Submitted',
        'documents_requested' => 'Documents Requested',
        'documents_submitted' => 'Documents Submitted',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'activated' => 'Activated',
    ];

    /**
     * The application timeline is append-only.
     *
     * @var string|null
     */
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vendor_application_id',
        'type',
        'from_status',
        'to_status',
        'actor_id',
        'actor_name',
        'actor_role',
        'note',
        'metadata',
        'created_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Application this event belongs to.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(VendorApplication::class, 'vendor_application_id');
    }

    /**
     * Account that performed the action, when known.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
