<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorInquiry extends Model
{
    use HasFactory;

    public const STATUSES = ['new', 'confirmed', 'declined'];

    public const ESCROW_AWAITING_DEPOSIT = 'awaiting_deposit';

    public const ESCROW_DEPOSIT_HELD = 'deposit_held';

    public const ESCROW_RELEASED = 'released';

    public const ESCROW_REFUNDED = 'refunded';

    public const ESCROW_LABELS = [
        self::ESCROW_AWAITING_DEPOSIT => 'Awaiting Deposit',
        self::ESCROW_DEPOSIT_HELD => 'Advance Held in Escrow',
        self::ESCROW_RELEASED => 'Final Balance Released',
        self::ESCROW_REFUNDED => 'Refunded',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference_code',
        'vendor_id',
        'user_id',
        'wedding_id',
        'couple_name',
        'email',
        'phone',
        'wedding_date',
        'event_venue',
        'package_tier',
        'package_name',
        'package_price',
        'deposit_amount',
        'message',
        'status',
        'escrow_status',
        'responded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wedding_date' => 'date',
            'package_price' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'responded_at' => 'datetime',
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

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(VendorPayout::class);
    }

    /**
     * Derive the effective escrow milestone status even for legacy inquiries without an explicit column value.
     */
    public function resolvedEscrowStatus(): string
    {
        if ($this->escrow_status && array_key_exists($this->escrow_status, self::ESCROW_LABELS)) {
            return $this->escrow_status;
        }

        if ($this->status === 'declined') {
            return self::ESCROW_REFUNDED;
        }

        if ($this->status === 'confirmed') {
            $hasSettledPayout = $this->relationLoaded('payouts')
                ? $this->payouts->contains('status', VendorPayout::STATUS_SETTLED)
                : $this->payouts()->where('status', VendorPayout::STATUS_SETTLED)->exists();

            return $hasSettledPayout
                ? self::ESCROW_RELEASED
                : self::ESCROW_DEPOSIT_HELD;
        }

        return self::ESCROW_AWAITING_DEPOSIT;
    }

    public function escrowStatusLabel(): string
    {
        $resolved = $this->resolvedEscrowStatus();

        return self::ESCROW_LABELS[$resolved] ?? ucfirst(str_replace('_', ' ', $resolved));
    }

    /**
     * Deterministic invoice number paired with the inquiry booking reference.
     */
    public function invoiceNumber(): string
    {
        $year = $this->created_at?->format('Y') ?? now()->format('Y');

        return sprintf('INV-%s-%04d', $year, $this->id);
    }
}
