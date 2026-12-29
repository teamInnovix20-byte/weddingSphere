<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserBillingProfile;
use App\Models\VendorPayout;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Shared transactional helpers for safe, audited Admin financial actions.
 *
 * Keeps teammate-owned booking, billing, and vendor payout workflows untouched
 * while enforcing row locking, state validation, privacy masking, and
 * AuditLogger (`domain = 'esc'`) hash-chain recording.
 */
class AdminFinanceService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Neutralise spreadsheet formula injection for CSV exports.
     */
    public static function csvSafe(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str === '') {
            return '';
        }

        $trimmed = ltrim($str, " \t\r\n");
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Manually verify or clear a user's saved VAT number for internal Admin review.
     *
     * Does NOT imply IRD/RAMIS or external government verification.
     */
    public function setVatVerification(User $account, bool $verify, User $admin): UserBillingProfile
    {
        return DB::transaction(function () use ($account, $verify, $admin): UserBillingProfile {
            $profile = UserBillingProfile::query()
                ->where('user_id', $account->getKey())
                ->lockForUpdate()
                ->first();

            if ($profile === null || ! $profile->hasVatNumber()) {
                throw ValidationException::withMessages([
                    'vat' => 'This account does not have a saved VAT number to verify.',
                ]);
            }

            $wasVerified = $profile->vat_verified_at !== null;

            if ($verify && $wasVerified) {
                throw ValidationException::withMessages([
                    'vat' => 'This VAT number is already marked as internally verified.',
                ]);
            }

            if (! $verify && ! $wasVerified) {
                throw ValidationException::withMessages([
                    'vat' => 'This VAT number is already pending verification.',
                ]);
            }

            $profile->vat_verified_at = $verify ? now() : null;
            $profile->save();

            $this->auditLogger->record([
                'domain' => 'esc',
                'severity' => 'info',
                'action' => 'billing_profile.vat_verified',
                'title' => $verify ? 'VAT Number Marked Verified (Internal)' : 'VAT Verification Cleared (Internal)',
                'summary' => sprintf(
                    'Internal VAT verification %s for account #%d.',
                    $verify ? 'recorded' : 'cleared',
                    $account->getKey(),
                ),
                'subject_type' => UserBillingProfile::class,
                'subject_id' => (string) $account->getKey(),
                'subject_label' => 'Billing Profile #'.$account->getKey(),
                'metadata' => [
                    'account_id' => $account->getKey(),
                    'previous_verified' => $wasVerified,
                    'new_verified' => $verify,
                ],
            ], $admin);

            return $profile->fresh();
        });
    }

    /**
     * Record an already completed external bank settlement for an existing
     * `processing` VendorPayout row.
     *
     * WeddingSphere does NOT execute any bank transfer.
     */
    public function recordSettlement(VendorPayout $payout, CarbonInterface $settledAt, User $admin, ?string $note = null): VendorPayout
    {
        $cleanNote = is_string($note) ? trim($note) : '';

        return DB::transaction(function () use ($payout, $settledAt, $admin, $cleanNote): VendorPayout {
            $locked = VendorPayout::query()
                ->whereKey($payout->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VendorPayout::STATUS_PROCESSING) {
                throw ValidationException::withMessages([
                    'status' => 'Only payouts in processing status can have an external settlement recorded.',
                ]);
            }

            $locked->status = VendorPayout::STATUS_SETTLED;
            $locked->transferred_at = $settledAt;

            if ($cleanNote !== '') {
                $existingNotes = trim((string) ($locked->notes ?? ''));
                $combined = $existingNotes !== '' ? $existingNotes.' | '.$cleanNote : $cleanNote;
                $locked->notes = mb_substr($combined, 0, 255);
            }

            $locked->save();

            // Never record plaintext account numbers or free-text private notes in central audit metadata.
            $this->auditLogger->record([
                'domain' => 'esc',
                'severity' => 'info',
                'action' => 'payout.settlement_recorded',
                'title' => 'External Payout Settlement Recorded: '.$locked->payout_reference,
                'summary' => sprintf(
                    'Recorded completed external settlement for payout %s (net LKR %s).',
                    $locked->payout_reference,
                    number_format((float) $locked->net_amount, 2),
                ),
                'subject_type' => VendorPayout::class,
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->payout_reference,
                'metadata' => [
                    'payout_id' => $locked->getKey(),
                    'payout_reference' => $locked->payout_reference,
                    'vendor_id' => $locked->vendor_id,
                    'previous_status' => VendorPayout::STATUS_PROCESSING,
                    'new_status' => VendorPayout::STATUS_SETTLED,
                    'gross_amount' => (string) $locked->gross_amount,
                    'platform_fee' => (string) $locked->platform_fee,
                    'net_amount' => (string) $locked->net_amount,
                    'account_mask' => $locked->account_mask,
                    'transferred_date' => $settledAt->toDateString(),
                ],
            ], $admin);

            return $locked->fresh(['vendor:id,business_name,slug,category,location', 'inquiry:id,reference_code,couple_name,status,escrow_status']);
        });
    }
}
