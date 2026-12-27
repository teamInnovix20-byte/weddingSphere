<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPayoutAccount extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'bank_name',
        'branch_name',
        'account_holder_name',
        'account_number',
        'commission_rate',
        'release_schedule',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'commission_rate' => 'decimal:2',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * Mask all but the last 4 digits of the settlement bank account number.
     */
    public function maskedAccountNumber(): string
    {
        $digits = preg_replace('/\s+/', '', (string) $this->account_number) ?? '';

        if (strlen($digits) <= 4) {
            return '•••• '.$digits;
        }

        return '•••• •••• '.substr($digits, -4);
    }
}
