<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPayment extends Model
{
    public const TYPE_DEPOSIT = 'deposit';

    public const STATUS_RECORDED = 'recorded';

    /**
     * Supported local/demo payment methods (never stores card numbers or CVV).
     *
     * @var array<string, array{label: string, tag: string, sub: string, icon: string}>
     */
    public const METHODS = [
        'bank_transfer' => [
            'label' => 'Bank Transfer (Recorded)',
            'tag' => 'Bank',
            'sub' => 'Record a bank transfer reference locally (gateway not connected yet).',
            'icon' => 'landmark',
        ],
        'card_demo' => [
            'label' => 'Card Payment (Demo)',
            'tag' => 'Demo',
            'sub' => 'Simulated card confirmation for core workflow testing — no card details stored.',
            'icon' => 'credit-card',
        ],
        'qr_demo' => [
            'label' => 'QR Payment (Demo)',
            'tag' => 'QR',
            'sub' => 'Simulated mobile banking QR confirmation — no real charge is made.',
            'icon' => 'qr-code',
        ],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_id',
        'user_id',
        'transaction_reference',
        'invoice_number',
        'payment_type',
        'method',
        'amount',
        'currency',
        'payer_name',
        'payer_email',
        'payer_phone',
        'payer_city',
        'payer_reference',
        'status',
        'terms_accepted_at',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'terms_accepted_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'invoice_number';
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method]['label'] ?? ucfirst(str_replace('_', ' ', (string) $this->method));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_RECORDED => 'Recorded (Core Demo)',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }
}
