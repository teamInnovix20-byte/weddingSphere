<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorActivationCheck extends Model
{
    use HasFactory;

    /**
     * The four agreed activation readiness areas.
     *
     * These are operational checks against data already collected during
     * onboarding, not a new legal or compliance framework.
     *
     * @var array<string, string>
     */
    public const AREAS = [
        'vendor_account_readiness' => 'Vendor account readiness',
        'business_profile_completeness' => 'Business profile completeness',
        'required_document_readiness' => 'Required document readiness',
        'public_profile_readiness' => 'Public profile readiness',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'area',
        'is_checked',
        'checked_at',
        'checked_by',
        'note',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_checked' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }

    /**
     * Vendor this activation check belongs to.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * Administrator who completed this check.
     */
    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
