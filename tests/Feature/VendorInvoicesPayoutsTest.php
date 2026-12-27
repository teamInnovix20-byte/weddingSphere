<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorInvoicesPayoutsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_payout_models_mask_account_numbers_and_resolve_escrow_statuses(): void
    {
        $owner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::create([
            'user_id' => $owner->id,
            'business_name' => 'Golden Moments Photography',
            'slug' => 'golden-moments-photography-test',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'starting_price' => 180000,
        ]);

        $account = VendorPayoutAccount::create([
            'vendor_id' => $vendor->id,
            'bank_name' => 'Commercial Bank of Ceylon',
            'branch_name' => 'Colombo 07',
            'account_holder_name' => 'Golden Moments Photography',
            'account_number' => '1002345678',
        ]);

        $inquiry = VendorInquiry::create([
            'reference_code' => 'WS-INQ-2027-0011',
            'vendor_id' => $vendor->id,
            'couple_name' => 'Shenali & Dinuka',
            'email' => 'shenali@weddingsphere.lk',
            'phone' => '+94 77 123 4567',
            'package_name' => 'Grand Royal Cinematography',
            'package_price' => 260000,
            'deposit_amount' => 52000,
            'message' => 'Full wedding day coverage.',
            'status' => 'confirmed',
        ]);

        $this->assertSame('•••• •••• 5678', $account->maskedAccountNumber());
        $this->assertSame(VendorInquiry::ESCROW_DEPOSIT_HELD, $inquiry->resolvedEscrowStatus());

        $payout = VendorPayout::create([
            'vendor_id' => $vendor->id,
            'vendor_inquiry_id' => $inquiry->id,
            'payout_reference' => 'WS-PAY-2027-0001',
            'couple_name' => 'Shenali & Dinuka',
            'gross_amount' => 260000,
            'platform_fee' => 13000,
            'net_amount' => 247000,
            'bank_name' => 'Commercial Bank of Ceylon',
            'account_mask' => $account->maskedAccountNumber(),
            'status' => VendorPayout::STATUS_SETTLED,
            'transferred_at' => now(),
        ]);

        $this->assertSame(VendorInquiry::ESCROW_RELEASED, $inquiry->fresh()->resolvedEscrowStatus());
        $this->assertSame('Settled', $payout->statusLabel());
    }
}
