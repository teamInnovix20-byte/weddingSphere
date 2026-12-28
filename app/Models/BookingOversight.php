<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Private Admin oversight state for a single authoritative Booking record.
 *
 * Stored in its own table so teammate-owned booking lifecycle tables remain
 * untouched and oversight flags never alter the booking's workflow status.
 */
class BookingOversight extends Model
{
    /**
     * Supported administrative flag categories.
     *
     * @var array<string, string>
     */
    public const FLAG_CATEGORIES = [
        'dispute' => 'Dispute / Complaint',
        'payment_issue' => 'Payment Issue',
        'schedule_conflict' => 'Schedule Conflict',
        'compliance' => 'Compliance / Policy',
        'other' => 'Other',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_id',
        'is_flagged',
        'flag_category',
        'flag_reason',
        'flagged_by',
        'flagged_at',
        'resolved_by',
        'resolved_at',
        'resolution_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_flagged' => 'boolean',
            'flagged_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function flaggedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'flagged_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function flagCategoryLabel(): string
    {
        if (! is_string($this->flag_category) || $this->flag_category === '') {
            return 'Uncategorized';
        }

        return self::FLAG_CATEGORIES[$this->flag_category]
            ?? ucfirst(str_replace('_', ' ', $this->flag_category));
    }
}
