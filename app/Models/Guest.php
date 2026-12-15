<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guest extends Model
{
    use HasFactory;

    /**
     * RSVP decision for one person.
     */
    public const RSVP_STATUSES = [
        'pending' => 'Awaiting RSVP',
        'attending' => 'Attending',
        'declined' => 'Declined',
    ];

    /**
     * Role of the person within the invitation party.
     */
    public const ROLES = [
        'primary' => 'Primary Guest',
        'companion' => 'Companion',
        'child' => 'Child',
        'plus_one' => 'Plus One',
    ];

    /**
     * Adult / child split used by the KPI cards.
     */
    public const AGE_GROUPS = [
        'adult' => 'Adult',
        'child' => 'Child',
    ];

    /**
     * Dietary tags selectable in the RSVP portal and edit modal.
     */
    public const DIETARY_OPTIONS = [
        'diabetic' => 'Diabetic / Low Sugar',
        'jain' => 'Jain Vegetarian',
        'vegetarian' => 'Pure Vegetarian',
        'vegan' => 'Vegan',
        'halal' => 'Strictly Halal',
        'gluten_free' => 'Gluten / Celiac Free',
        'nut_allergy' => 'Nut Allergy',
        'child_meal' => 'Child Meal',
        'standard_non_veg' => 'Standard Non-Veg',
    ];

    /**
     * Estate logistics preference captured during RSVP.
     */
    public const TRANSPORT_OPTIONS = [
        'shuttle' => 'Estate Shuttle Pickup',
        'self_drive' => 'Self-driving',
        'none' => 'No transport needed',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'wedding_id',
        'guest_party_id',
        'guest_table_id',
        'name',
        'role',
        'age_group',
        'is_primary_contact',
        'is_plus_one',
        'rsvp_status',
        'responded_at',
        'dietary_requirements',
        'dietary_notes',
        'accessibility_needs',
        'transport_preference',
        'wishes',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary_contact' => 'boolean',
            'is_plus_one' => 'boolean',
            'responded_at' => 'datetime',
            'dietary_requirements' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Invitation party (household) this person belongs to.
     */
    public function guestParty(): BelongsTo
    {
        return $this->belongsTo(GuestParty::class);
    }

    /**
     * Wedding this guest is invited to.
     */
    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    /**
     * Seating table assigned to this guest.
     */
    public function table(): BelongsTo
    {
        return $this->belongsTo(GuestTable::class, 'guest_table_id');
    }

    /**
     * Human-readable dietary labels.
     *
     * @return list<string>
     */
    public function dietaryLabels(): array
    {
        return collect($this->dietary_requirements ?? [])
            ->map(fn (string $tag) => self::DIETARY_OPTIONS[$tag] ?? ucfirst(str_replace('_', ' ', $tag)))
            ->values()
            ->all();
    }

    /**
     * Short badge text for the guest list, e.g. "Diabetic / Low Sugar".
     */
    public function dietarySummary(): string
    {
        $labels = $this->dietaryLabels();

        return $labels === [] ? 'None Specified Yet' : implode(' + ', $labels);
    }

    /**
     * RSVP label for badges.
     */
    public function rsvpLabel(): string
    {
        return self::RSVP_STATUSES[$this->rsvp_status] ?? ucfirst($this->rsvp_status);
    }
}
