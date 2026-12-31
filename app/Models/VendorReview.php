<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class VendorReview extends Model
{
    use HasFactory;

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_FLAGGED = 'flagged';

    public const STATUS_HIDDEN = 'hidden';

    public const MODERATION_STATUSES = [
        self::STATUS_PUBLISHED => 'Published',
        self::STATUS_FLAGGED => 'Flagged for Review',
        self::STATUS_HIDDEN => 'Hidden',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'user_id',
        'couple_name',
        'event_meta',
        'title',
        'body',
        'rating',
        'is_verified',
        'moderation_status',
        'moderation_note',
        'moderated_by_id',
        'moderated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'decimal:2',
            'is_verified' => 'boolean',
            'moderated_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function moderatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ModerationReport::class, 'vendor_review_id');
    }

    /**
     * Reviews visible to couples on public vendor profiles and reputation summaries.
     */
    public function scopePublished(Builder $query): Builder
    {
        if (! Schema::hasColumn('vendor_reviews', 'moderation_status')) {
            return $query;
        }

        return $query->where(function (Builder $q): void {
            $q->whereNull('moderation_status')
                ->orWhere('moderation_status', '!=', self::STATUS_HIDDEN);
        });
    }

    public function moderationStatusLabel(): string
    {
        $status = $this->moderation_status ?: self::STATUS_PUBLISHED;

        return self::MODERATION_STATUSES[$status] ?? ucfirst($status);
    }
}
