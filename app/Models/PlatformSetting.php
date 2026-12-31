<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

/**
 * Global WeddingSphere commercial fee, deposit & payout configuration.
 */
class PlatformSetting extends Model
{
    public const DEFAULT_COMMISSION_RATE = 5.00;

    public const DEFAULT_DEPOSIT_PERCENTAGE = 20.00;

    public const DEFAULT_VAT_RATE = 0.00;

    public const DEFAULT_MIN_PAYOUT_AMOUNT = 5000.00;

    public const DEFAULT_RELEASE_SCHEDULE = '50% advance on booking confirmation, 50% balance 48h post-ceremony';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'default_commission_rate',
        'deposit_percentage',
        'vat_rate',
        'min_payout_amount',
        'escrow_release_schedule',
        'updated_by_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_commission_rate' => 'decimal:2',
            'deposit_percentage' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'min_payout_amount' => 'decimal:2',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    /**
     * Retrieve the singleton persisted platform setting row or an unsaved fallback.
     */
    public static function current(): self
    {
        if (! Schema::hasTable('platform_settings')) {
            return new self([
                'default_commission_rate' => self::DEFAULT_COMMISSION_RATE,
                'deposit_percentage' => self::DEFAULT_DEPOSIT_PERCENTAGE,
                'vat_rate' => self::DEFAULT_VAT_RATE,
                'min_payout_amount' => self::DEFAULT_MIN_PAYOUT_AMOUNT,
                'escrow_release_schedule' => self::DEFAULT_RELEASE_SCHEDULE,
            ]);
        }

        $row = self::query()->orderBy('id')->first();
        if ($row !== null) {
            return $row;
        }

        return self::query()->create([
            'default_commission_rate' => self::DEFAULT_COMMISSION_RATE,
            'deposit_percentage' => self::DEFAULT_DEPOSIT_PERCENTAGE,
            'vat_rate' => self::DEFAULT_VAT_RATE,
            'min_payout_amount' => self::DEFAULT_MIN_PAYOUT_AMOUNT,
            'escrow_release_schedule' => self::DEFAULT_RELEASE_SCHEDULE,
        ]);
    }

    /**
     * Resolve the effective commission % for a vendor:
     * Vendor payout account override -> Category fee override -> Global platform default.
     */
    public static function effectiveCommissionRateForVendor(?Vendor $vendor): float
    {
        $settings = self::current();
        $defaultRate = (float) $settings->default_commission_rate;

        if (! $vendor) {
            return $defaultRate;
        }

        $vendor->loadMissing('payoutAccount');
        if ($vendor->payoutAccount && $vendor->payoutAccount->commission_rate !== null) {
            return (float) $vendor->payoutAccount->commission_rate;
        }

        if (Schema::hasTable('vendor_categories') && Schema::hasColumn('vendor_categories', 'commission_rate')) {
            $categorySlug = $vendor->canonical_category ?? $vendor->category;
            if (is_string($categorySlug) && $categorySlug !== '') {
                $categoryRate = VendorCategory::query()
                    ->where('slug', $categorySlug)
                    ->value('commission_rate');
                if ($categoryRate !== null) {
                    return (float) $categoryRate;
                }
            }
        }

        return $defaultRate;
    }
}
