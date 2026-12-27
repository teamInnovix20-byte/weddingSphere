<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAccount;
use Database\Seeders\VendorPayoutSeeder;
use Database\Seeders\VendorTypesSeeder;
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

    public function test_vendor_invoices_page_renders_kpis_filters_search_and_csv_export(): void
    {
        $owner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::create([
            'user_id' => $owner->id,
            'business_name' => 'Serendib Cinema & Photo',
            'slug' => 'serendib-cinema-photo',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'starting_price' => 150000,
        ]);

        VendorInquiry::create([
            'reference_code' => 'WS-INQ-2027-0101',
            'vendor_id' => $vendor->id,
            'couple_name' => 'Anuki & Taariq',
            'email' => 'anuki@weddingsphere.lk',
            'phone' => '+94 77 222 1111',
            'wedding_date' => now()->addDays(35)->toDateString(),
            'event_venue' => 'Cinnamon Grand Colombo',
            'package_name' => 'Signature Candid Duo',
            'package_price' => 185000,
            'deposit_amount' => 45000,
            'message' => 'Booking request.',
            'status' => 'confirmed',
            'escrow_status' => VendorInquiry::ESCROW_DEPOSIT_HELD,
        ]);

        VendorInquiry::create([
            'reference_code' => 'WS-INQ-2027-0102',
            'vendor_id' => $vendor->id,
            'couple_name' => 'Roshan & Kavindi',
            'email' => 'roshan@weddingsphere.lk',
            'phone' => '+94 71 333 4444',
            'wedding_date' => now()->addDays(75)->toDateString(),
            'event_venue' => 'Galle Face Hotel',
            'package_name' => 'Platinum Heritage',
            'package_price' => 300000,
            'deposit_amount' => 60000,
            'message' => 'Awaiting date confirmation.',
            'status' => 'new',
            'escrow_status' => VendorInquiry::ESCROW_AWAITING_DEPOSIT,
        ]);

        $this->actingAs($owner)
            ->get(route('vendor.invoices'))
            ->assertOk()
            ->assertSee('Invoices &amp; Payouts', false)
            ->assertSee('LKR 185,000')
            ->assertSee('LKR 45,000')
            ->assertSee('Anuki &amp; Taariq', false)
            ->assertSee('Roshan &amp; Kavindi', false);

        // Filter by deposit_held
        $this->actingAs($owner)
            ->get(route('vendor.invoices', ['status' => VendorInquiry::ESCROW_DEPOSIT_HELD]))
            ->assertOk()
            ->assertSee('Anuki &amp; Taariq', false)
            ->assertDontSee('Roshan &amp; Kavindi', false);

        // Search by reference code filters the ledger table cleanly (KPI strip keeps upcoming release couple)
        $this->actingAs($owner)
            ->get(route('vendor.invoices', ['q' => 'WS-INQ-2027-0102']))
            ->assertOk()
            ->assertSee('Roshan &amp; Kavindi', false)
            ->assertSee('Platinum Heritage')
            ->assertDontSee('Signature Candid Duo');

        // CSV Export
        $csv = $this->actingAs($owner)
            ->get(route('vendor.invoices.export', ['q' => 'Anuki']));

        $csv->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=utf-8');
        $this->assertStringContainsString('WS-INQ-2027-0101', $csv->streamedContent());
    }

    public function test_vendor_can_save_bank_account_and_view_payout_transfer_history(): void
    {
        $owner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::create([
            'user_id' => $owner->id,
            'business_name' => 'Kandy Heritage Brass',
            'slug' => 'kandy-heritage-brass',
            'vendor_type' => 'service',
            'category' => 'music-bands',
            'location' => 'kandy',
            'starting_price' => 95000,
        ]);

        $this->actingAs($owner)
            ->put(route('vendor.invoices.bank.update'), [
                'bank_name' => 'Sampath Bank PLC',
                'branch_name' => 'Kandy City Centre',
                'account_holder_name' => 'Kandy Heritage Brass',
                'account_number' => '001122334455',
            ])
            ->assertRedirect(route('vendor.invoices'))
            ->assertSessionHas('status', 'Payout bank account updated successfully.');

        $this->assertDatabaseHas('vendor_payout_accounts', [
            'vendor_id' => $vendor->id,
            'bank_name' => 'Sampath Bank PLC',
            'branch_name' => 'Kandy City Centre',
        ]);

        VendorPayout::create([
            'vendor_id' => $vendor->id,
            'payout_reference' => 'WS-PAY-2027-0088',
            'couple_name' => 'Nethmi & Ravindu',
            'gross_amount' => 120000,
            'platform_fee' => 6000,
            'net_amount' => 114000,
            'bank_name' => 'Sampath Bank PLC',
            'account_mask' => '•••• •••• 4455',
            'status' => VendorPayout::STATUS_PROCESSING,
            'transferred_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('vendor.invoices'))
            ->assertOk()
            ->assertSee('Sampath Bank PLC')
            ->assertSee('•••• •••• 4455')
            ->assertSee('WS-PAY-2027-0088')
            ->assertSee('Nethmi &amp; Ravindu', false)
            ->assertSee('LKR 114,000')
            ->assertSee('Gross LKR 120,000')
            ->assertSee('Fee LKR 6,000')
            ->assertSee('Processing');
    }

    public function test_vendor_can_view_own_printable_invoice_and_cannot_view_another_vendors_invoice(): void
    {
        $ownerA = User::factory()->create(['role' => 'vendor']);
        $vendorA = Vendor::create([
            'user_id' => $ownerA->id,
            'business_name' => 'Studio Alpha',
            'slug' => 'studio-alpha-inv',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
        ]);

        $ownerB = User::factory()->create(['role' => 'vendor']);
        $vendorB = Vendor::create([
            'user_id' => $ownerB->id,
            'business_name' => 'Studio Beta',
            'slug' => 'studio-beta-inv',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'kandy',
        ]);

        $inquiryA = VendorInquiry::create([
            'reference_code' => 'WS-INQ-2027-0701',
            'vendor_id' => $vendorA->id,
            'couple_name' => 'Malith & Dewmini',
            'email' => 'malith@weddingsphere.lk',
            'phone' => '+94 77 000 1122',
            'package_name' => 'Classic Poruwa Package',
            'package_price' => 200000,
            'deposit_amount' => 100000,
            'message' => 'Booking details.',
            'status' => 'confirmed',
        ]);

        $this->actingAs($ownerA)
            ->get(route('vendor.invoices.show', $inquiryA))
            ->assertOk()
            ->assertSee($inquiryA->invoiceNumber())
            ->assertSee('Malith &amp; Dewmini', false)
            ->assertSee('LKR 200,000.00')
            ->assertSee('LKR 190,000.00')
            ->assertSee('window.print()', false);

        $this->actingAs($ownerB)
            ->get(route('vendor.invoices.show', $inquiryA))
            ->assertForbidden();
    }

    public function test_vendor_payout_seeder_populates_seeded_vendors_idempotently(): void
    {
        $this->seed(VendorTypesSeeder::class);
        $this->seed(VendorPayoutSeeder::class);
        $this->seed(VendorPayoutSeeder::class);

        $portfolioVendor = User::where('email', 'portfolio.vendor@weddingsphere.lk')->firstOrFail();

        $this->actingAs($portfolioVendor)
            ->get(route('vendor.invoices'))
            ->assertOk()
            ->assertSee('Commercial Bank of Ceylon')
            ->assertSee('WS-PAY-2026-0412')
            ->assertSee('Roshan &amp; Kavindi', false);
    }
}
