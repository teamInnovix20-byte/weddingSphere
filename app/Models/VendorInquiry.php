<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorInquiry extends Model
{
    use HasFactory;

    public const STATUSES = ['new', 'confirmed', 'declined'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference_code',
        'vendor_id',
        'user_id',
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
}
