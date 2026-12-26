<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Local billing and VAT details saved by an account owner.
 */
class UserBillingProfile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'billing_name',
        'vat_number',
        'vat_verified_at',
        'vat_certificate_path',
        'address',
        'city',
        'invoice_email',
        'invoice_notes',
        'currency',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vat_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasVatNumber(): bool
    {
        return is_string($this->vat_number) && trim($this->vat_number) !== '';
    }

    public function hasVerifiedVat(): bool
    {
        return $this->hasVatNumber() && $this->vat_verified_at !== null;
    }
}
