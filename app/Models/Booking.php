<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_DEPOSIT_PAID = 'deposit_paid';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_DEPOSIT_PAID = 'deposit_paid';

    /**
     * Server-owned add-on catalog so client payloads can never tamper with prices.
     *
     * @var array<string, array{key: string, name: string, price: float, desc: string}>
     */
    public const ADDONS = [
        'extra-hour' => [
            'key' => 'extra-hour',
            'name' => 'Extra service hour',
            'price' => 25000.00,
            'desc' => 'Add one more hour of service on the wedding day.',
        ],
        'extra-crew' => [
            'key' => 'extra-crew',
            'name' => 'Extra team member',
            'price' => 15000.00,
            'desc' => 'Add one extra team member for the event.',
        ],
        'priority-delivery' => [
            'key' => 'priority-delivery',
            'name' => 'Priority delivery',
            'price' => 12000.00,
            'desc' => 'Move your final delivery to the front of the queue.',
        ],
    ];

    /**
     * Display metadata for each workflow status.
     *
     * @var array<string, array{label: string, tone: string, icon: string}>
     */
    public const STATUS_META = [
        self::STATUS_PENDING_APPROVAL => ['label' => 'Pending Approval', 'tone' => 'gold', 'icon' => 'hourglass'],
        self::STATUS_ACCEPTED => ['label' => 'Accepted – Awaiting Deposit', 'tone' => 'wine', 'icon' => 'circle-check'],
        self::STATUS_REJECTED => ['label' => 'Rejected', 'tone' => 'red', 'icon' => 'x'],
        self::STATUS_DEPOSIT_PAID => ['label' => 'Deposit Paid', 'tone' => 'green', 'icon' => 'circle-check'],
        self::STATUS_CONFIRMED => ['label' => 'Confirmed', 'tone' => 'green', 'icon' => 'badge-check'],
        self::STATUS_CANCELLED => ['label' => 'Cancelled', 'tone' => 'gray', 'icon' => 'x'],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference_code',
        'user_id',
        'wedding_id',
        'vendor_id',
        'vendor_package_id',
        'vendor_name_snapshot',
        'vendor_category_snapshot',
        'package_name_snapshot',
        'package_price_snapshot',
        'addons',
        'event_date',
        'event_name',
        'event_time',
        'venue_name',
        'guest_count',
        'customer_name',
        'customer_email',
        'customer_phone',
        'notes',
        'addons_total',
        'total_amount',
        'deposit_amount',
        'balance_amount',
        'currency',
        'status',
        'payment_status',
        'rejection_reason',
        'responded_at',
        'confirmed_at',
        'customer_notice_read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'addons' => 'array',
            'event_date' => 'date',
            'guest_count' => 'integer',
            'package_price_snapshot' => 'decimal:2',
            'addons_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
            'responded_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'customer_notice_read_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference_code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(VendorPackage::class, 'vendor_package_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }

    public function depositPayment(): HasOne
    {
        return $this->hasOne(BookingPayment::class)
            ->where('payment_type', BookingPayment::TYPE_DEPOSIT);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function statusMeta(): array
    {
        return self::STATUS_META[$this->status] ?? self::STATUS_META[self::STATUS_PENDING_APPROVAL];
    }

    public function statusLabel(): string
    {
        return $this->statusMeta()['label'];
    }

    public function paymentStatusLabel(): string
    {
        return $this->payment_status === self::PAYMENT_DEPOSIT_PAID ? 'Deposit Paid' : 'Unpaid';
    }

    public function canBePaid(): bool
    {
        return $this->status === self::STATUS_ACCEPTED
            && $this->payment_status === self::PAYMENT_UNPAID;
    }

    public function canBeDecidedByVendor(): bool
    {
        return $this->status === self::STATUS_PENDING_APPROVAL;
    }

    public function canBeConfirmedByVendor(): bool
    {
        return $this->status === self::STATUS_DEPOSIT_PAID;
    }

    public function canBeCancelledByCouple(): bool
    {
        return $this->status === self::STATUS_PENDING_APPROVAL
            && $this->payment_status === self::PAYMENT_UNPAID;
    }

    public function hasUnreadDecisionNotice(): bool
    {
        return $this->responded_at !== null
            && in_array($this->status, [self::STATUS_ACCEPTED, self::STATUS_REJECTED, self::STATUS_CONFIRMED], true)
            && $this->customer_notice_read_at === null;
    }
}
