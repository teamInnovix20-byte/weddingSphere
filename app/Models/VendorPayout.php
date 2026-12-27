<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPayout extends Model
{
    use HasFactory;

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SETTLED = 'settled';

    public const STATUSES = [
        self::STATUS_PROCESSING => 'Processing',
        self::STATUS_SETTLED => 'Settled',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'vendor_inquiry_id',
        'payout_reference',
        'couple_name',
        'gross_amount',
        'platform_fee',
        'net_amount',
        'bank_name',
        'account_mask',
        'status',
        'transferred_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'platform_fee' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'transferred_at' => 'datetime',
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

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
