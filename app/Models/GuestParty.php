<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class GuestParty extends Model
{
    use HasFactory;

    /**
     * Which side of the family invited this household.
     */
    public const SIDES = [
        'bride' => "Bride's Side",
        'groom' => "Groom's Side",
    ];

    /**
     * Which ceremonies the household is invited to.
     */
    public const CEREMONIES = [
        'both' => 'Both Ceremonies',
        'poruwa' => 'Traditional Poruwa',
        'gala' => 'Evening Gala',
    ];

    /**
     * Delivery telemetry states for the digital invitation envelope.
     */
    public const DISPATCH_STATUSES = [
        'draft' => 'Draft',
        'sent' => 'Sent',
        'delivered' => 'Delivered',
        'opened' => 'Opened',
        'bounced' => 'Bounced',
        'failed' => 'Failed',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'wedding_id',
        'display_name',
        'side',
        'is_vip',
        'ceremonies',
        'invitation_token',
        'primary_email',
        'primary_phone',
        'mailing_address',
        'plus_one_allowed',
        'invitation_channel',
        'dispatch_status',
        'sent_at',
        'delivered_at',
        'opened_count',
        'last_opened_at',
        'bounce_type',
        'bounce_reason',
        'rsvp_deadline',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_vip' => 'boolean',
            'plus_one_allowed' => 'boolean',
            'opened_count' => 'integer',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'last_opened_at' => 'datetime',
            'rsvp_deadline' => 'date',
        ];
    }

    /**
     * Every invitation gets a secure token the guest uses to open the RSVP page.
     */
    protected static function booted(): void
    {
        static::creating(function (self $party) {
            if (blank($party->invitation_token)) {
                $party->invitation_token = Str::random(40);
            }
        });
    }

    /**
     * Wedding this household belongs to.
     */
    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    /**
     * Individual people covered by this invitation.
     */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /**
     * Number of people covered by the invitation.
     */
    public function partySize(): int
    {
        return (int) ($this->guests_count ?? $this->guests()->count());
    }

    /**
     * Number of attending guests (uses withCount aliases when available).
     */
    public function attendingCount(): int
    {
        return (int) ($this->attending_count ?? $this->guests()->where('rsvp_status', 'attending')->count());
    }

    /**
     * Number of declined guests.
     */
    public function declinedCount(): int
    {
        return (int) ($this->declined_count ?? $this->guests()->where('rsvp_status', 'declined')->count());
    }

    /**
     * Number of guests who have not answered yet.
     */
    public function pendingCount(): int
    {
        return (int) ($this->pending_count ?? $this->guests()->where('rsvp_status', 'pending')->count());
    }

    /**
     * Aggregated RSVP state for the whole household.
     */
    public function rsvpState(): string
    {
        if ($this->attendingCount() > 0) {
            return 'attending';
        }

        if ($this->pendingCount() > 0) {
            return 'awaiting';
        }

        if ($this->declinedCount() > 0) {
            return 'declined';
        }

        return 'awaiting';
    }

    /**
     * Friendly side badge, including VIP when relevant.
     */
    public function affiliationLabel(): string
    {
        $label = self::SIDES[$this->side] ?? ucfirst($this->side);

        return $this->is_vip ? $label.' • VIP' : $label;
    }

    /**
     * Dietary tags gathered from every guest in the party.
     *
     * @return list<string>
     */
    public function dietaryTags(): array
    {
        $guests = $this->relationLoaded('guests') ? $this->guests : $this->guests()->get();

        return $guests
            ->flatMap(fn (Guest $guest) => $guest->dietary_requirements ?? [])
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Table allocated to the household (first seated guest wins).
     */
    public function allocatedTable(): ?GuestTable
    {
        // NOTE: `$guest->table` would resolve to the model's protected $table
        // property from inside this class, so read the relation explicitly.
        $guests = $this->relationLoaded('guests') ? $this->guests : $this->guests()->get();
        $guests->loadMissing('table');

        foreach ($guests as $guest) {
            $table = $guest->getRelation('table');

            if ($table) {
                return $table;
            }
        }

        return null;
    }

    /**
     * Search party name, contact details and member names.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $inner) use ($like) {
            $inner->where('display_name', 'like', $like)
                ->orWhere('primary_email', 'like', $like)
                ->orWhere('primary_phone', 'like', $like)
                ->orWhere('mailing_address', 'like', $like)
                ->orWhereHas('guests', fn (Builder $guest) => $guest->where('name', 'like', $like));
        });
    }
}
