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
        'address',
        'city',
        'invoice_email',
        'invoice_notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasVatNumber(): bool
    {
        return is_string($this->vat_number) && trim($this->vat_number) !== '';
    }
}
