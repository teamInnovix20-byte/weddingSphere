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
        return (float) $this->items->sum('line_total');
    }

    public function durationDays(): int
    {
        if (! $this->start_date || ! $this->end_date) {
            return 1;
        }

        return max(1, (int) $this->start_date->diffInDays($this->end_date) + 1);
    }
}
