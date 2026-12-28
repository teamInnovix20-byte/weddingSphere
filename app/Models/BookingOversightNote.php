<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only private Admin oversight note and flag history entry.
 *
 * Never exposed to couple or vendor endpoints, notifications, or
 * booking_status_histories.
 */
class BookingOversightNote extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_NOTE = 'note';

    public const TYPE_FLAG_RAISED = 'flag_raised';

    public const TYPE_FLAG_RESOLVED = 'flag_resolved';

    public const TYPE_CANCELLED = 'cancelled';

    /**
     * @var array<string, array{label: string, tone: string}>
     */
    public const TYPE_META = [
        self::TYPE_NOTE => ['label' => 'Internal Note', 'tone' => 'neutral'],
        self::TYPE_FLAG_RAISED => ['label' => 'Flag Raised', 'tone' => 'red'],
        self::TYPE_FLAG_RESOLVED => ['label' => 'Flag Resolved', 'tone' => 'green'],
        self::TYPE_CANCELLED => ['label' => 'Admin Cancellation', 'tone' => 'gold'],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_id',
        'admin_id',
        'type',
        'flag_category',
        'body',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function typeLabel(): string
    {
        return self::TYPE_META[$this->type]['label'] ?? ucfirst(str_replace('_', ' ', (string) $this->type));
    }

    public function flagCategoryLabel(): ?string
    {
        if (! is_string($this->flag_category) || $this->flag_category === '') {
            return null;
        }

        return BookingOversight::FLAG_CATEGORIES[$this->flag_category]
            ?? ucfirst(str_replace('_', ' ', $this->flag_category));
    }
}
