<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorPayoutAccount;
use Illuminate\Support\Facades\DB;

/**
 * Transactional, audited management of global platform fee defaults,
 * category fee overrides, and per-vendor commission rules.
 */
class PlatformSettingsService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Update global commercial fee, deposit & payout threshold settings.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateGlobalSettings(array $data, User $admin, bool $syncMatchingAccounts = false): PlatformSetting
    {
        return DB::transaction(function () use ($data, $admin, $syncMatchingAccounts): PlatformSetting {
            $setting = PlatformSetting::current();
            if (! $setting->exists) {
                $setting->save();
            }

            $locked = PlatformSetting::query()->lockForUpdate()->findOrFail($setting->id);
            $previous = [
                'default_commission_rate' => (float) $locked->default_commission_rate,
                'deposit_percentage' => (float) $locked->deposit_percentage,
                'vat_rate' => (float) $locked->vat_rate,
                'min_payout_amount' => (float) $locked->min_payout_amount,
                'escrow_release_schedule' => (string) $locked->escrow_release_schedule,
            ];

            $newCommission = round((float) $data['default_commission_rate'], 2);
            $newDeposit = round((float) $data['deposit_percentage'], 2);
            $newVat = round((float) $data['vat_rate'], 2);
            $newMinPayout = round((float) $data['min_payout_amount'], 2);
            $newSchedule = trim((string) $data['escrow_release_schedule']);

            $locked->update([
                'default_commission_rate' => $newCommission,
                'deposit_percentage' => $newDeposit,
                'vat_rate' => $newVat,
                'min_payout_amount' => $newMinPayout,
                'escrow_release_schedule' => $newSchedule,
                'updated_by_id' => $admin->id,
            ]);

            $syncedAccounts = 0;
            if ($syncMatchingAccounts) {
                $syncedAccounts = VendorPayoutAccount::query()
                    ->where('commission_rate', $previous['default_commission_rate'])
                    ->update(['commission_rate' => $newCommission]);
            }

            $this->auditLogger->record([
                'domain' => 'cfg',
                'severity' => 'medium',
                'action' => 'platform_settings.updated',
                'title' => 'Platform Fee & Escrow Rules Updated',
                'summary' => sprintf(
                    'Default commission %.2f%% → %.2f%%, reservation deposit %.2f%%, VAT %.2f%%.',
                    $previous['default_commission_rate'],
                    $newCommission,
                    $newDeposit,
                    $newVat,
                ),
                'subject_type' => PlatformSetting::class,
                'subject_id' => (string) $locked->id,
                'subject_label' => 'Platform Fee Configuration',
                'metadata' => [
                    'previous' => $previous,
                    'updated' => [
                        'default_commission_rate' => $newCommission,
                        'deposit_percentage' => $newDeposit,
                        'vat_rate' => $newVat,
                        'min_payout_amount' => $newMinPayout,
                        'escrow_release_schedule' => $newSchedule,
                    ],
                    'synced_vendor_accounts' => $syncedAccounts,
                ],
            ], $admin);

            return $locked->fresh();
        });
    }

    /**
     * Set or clear a category-level commission rate override.
     */
    public function updateCategoryCommission(VendorCategory $category, ?float $commissionRate, User $admin): VendorCategory
    {
        return DB::transaction(function () use ($category, $commissionRate, $admin): VendorCategory {
            $locked = VendorCategory::query()->lockForUpdate()->findOrFail($category->id);
            $previous = $locked->commission_rate !== null ? (float) $locked->commission_rate : null;
            $next = $commissionRate !== null ? round($commissionRate, 2) : null;

            $locked->update(['commission_rate' => $next]);

            $this->auditLogger->record([
                'domain' => 'cfg',
                'severity' => 'info',
                'action' => 'platform_settings.category_fee_updated',
                'title' => $next === null
                    ? 'Category Fee Reset to Platform Default: '.$locked->name
                    : 'Category Fee Override Set: '.$locked->name,
                'summary' => sprintf(
                    '%s (%s): %s → %s.',
                    $locked->name,
                    $locked->slug,
                    $previous !== null ? sprintf('%.2f%%', $previous) : 'Global Default',
                    $next !== null ? sprintf('%.2f%%', $next) : 'Global Default',
                ),
                'subject_type' => VendorCategory::class,
                'subject_id' => (string) $locked->id,
                'subject_label' => $locked->name,
                'metadata' => [
                    'category_id' => $locked->id,
                    'slug' => $locked->slug,
                    'previous_rate' => $previous,
                    'new_rate' => $next,
                ],
            ], $admin);

            return $locked->fresh();
        });
    }

    /**
     * Set or reset a specific vendor's commission rate and optional release schedule.
     */
    public function updateVendorCommission(
        Vendor $vendor,
        float $commissionRate,
        ?string $releaseSchedule,
        User $admin,
        bool $isReset = false,
    ): VendorPayoutAccount {
        return DB::transaction(function () use ($vendor, $commissionRate, $releaseSchedule, $admin, $isReset): VendorPayoutAccount {
            $setting = PlatformSetting::current();
            $rate = round($commissionRate, 2);
            $schedule = filled($releaseSchedule) ? trim((string) $releaseSchedule) : (string) $setting->escrow_release_schedule;

            $account = VendorPayoutAccount::query()
                ->where('vendor_id', $vendor->id)
                ->lockForUpdate()
                ->first();

            $previousRate = $account ? (float) $account->commission_rate : (float) $setting->default_commission_rate;

            if ($account === null) {
                $vendor->loadMissing('user:id,name');
                $account = VendorPayoutAccount::query()->create([
                    'vendor_id' => $vendor->id,
                    'bank_name' => 'Pending Settlement Bank',
                    'branch_name' => null,
                    'account_holder_name' => $vendor->user?->name ?: $vendor->business_name,
                    'account_number' => '0000',
                    'commission_rate' => $rate,
                    'release_schedule' => $schedule,
                ]);
            } else {
                $account->update([
                    'commission_rate' => $rate,
                    'release_schedule' => $schedule,
                ]);
            }

            $this->auditLogger->record([
                'domain' => 'cfg',
                'severity' => 'medium',
                'action' => $isReset ? 'platform_settings.vendor_fee_reset' : 'platform_settings.vendor_fee_updated',
                'title' => ($isReset ? 'Vendor Fee Reset to Default: ' : 'Vendor Fee Override Updated: ').$vendor->business_name,
                'summary' => sprintf(
                    '%s commission rate %.2f%% → %.2f%%.',
                    $vendor->business_name,
                    $previousRate,
                    $rate,
                ),
                'subject_type' => Vendor::class,
                'subject_id' => (string) $vendor->id,
                'subject_label' => $vendor->business_name,
                'metadata' => [
                    'vendor_id' => $vendor->id,
                    'previous_rate' => $previousRate,
                    'new_rate' => $rate,
                    'release_schedule' => $schedule,
                    'reset_to_default' => $isReset,
                ],
            ], $admin);

            return $account->fresh();
        });
    }
}
