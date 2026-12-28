<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wedding extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'bride_name',
        'groom_name',
        'wedding_date',
        'nekath_time',
        'ceremony_type',
        'venue_name',
        'location',
        'theme',
        'guest_count_target',
        'total_budget',
        'currency',
        'status',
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
            'wedding_date' => 'date',
            'guest_count_target' => 'integer',
            'total_budget' => 'decimal:2',
        ];
    }

    /**
     * Couple user account that owns this wedding.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Couple members (bride, groom or partner) attached to this wedding.
     */
    public function members(): HasMany
    {
        return $this->hasMany(WeddingMember::class);
    }

    /**
     * Household invitations sent for this wedding.
     */
    public function guestParties(): HasMany
    {
        return $this->hasMany(GuestParty::class);
    }

    /**
     * Individual guests invited to this wedding.
     */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /**
     * Seating tables configured for the venue.
     */
    public function guestTables(): HasMany
    {
        return $this->hasMany(GuestTable::class);
    }

    /**
     * Digital invitation drafts and published snapshots.
     */
    public function invitationDesigns(): HasMany
    {
        return $this->hasMany(InvitationDesign::class);
    }

    /**
     * Image and media uploads used by the invitation studio.
     */
    public function invitationAssets(): HasMany
    {
        return $this->hasMany(InvitationAsset::class);
    }

    /**
     * Budget category allocation caps for this wedding.
     */
    public function budgetCategories(): HasMany
    {
        return $this->hasMany(BudgetCategory::class);
    }

    /**
     * Budget ledger expenses and milestones for this wedding.
     */
    public function budgetExpenses(): HasMany
    {
        return $this->hasMany(BudgetExpense::class);
    }

    /**
     * Planning checklist tasks linked to this wedding.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(WeddingTask::class);
    }

    /**
     * Vendor inquiries linked to this wedding.
     */
    public function vendorInquiries(): HasMany
    {
        return $this->hasMany(VendorInquiry::class);
    }

    /**
     * Vendor directory searches recorded while planning this wedding.
     */
    public function vendorSearches(): HasMany
    {
        return $this->hasMany(VendorSearch::class);
    }

    /**
     * Vendor booking requests linked to this wedding.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}