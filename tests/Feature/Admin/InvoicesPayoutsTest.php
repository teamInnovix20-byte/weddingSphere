<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\User;
use App\Models\UserBillingProfile;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAccount;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicesPayoutsTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Finance Admin',
            'role' => 'admin',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ]);
    }

    private function createInvoiceWithProfile(array $invoiceOverrides = [], array $profileOverrides = []): array
    {
        $account = User::factory()->create(['role' => 'couple']);
        $profile = UserBillingProfile::query()->create(array_merge([
            'user_id' => $account->id,
            'billing_name' => 'Perera Events',
            'vat_number' => '134567890-7000',
            'invoice_email' => 'billing@perera.lk',
            'currency' => 'LKR',
        ], $profileOverrides));

        static $seq = 1;
        $num = $seq++;

        $invoice = Invoice::query()->create(array_merge([
            'user_id' => $account->id,
            'number' => sprintf('INV-2026-%05d', $num),
            'description' => 'Premier Couple Suite',
            'subtotal' => 45000,
            'vat_rate' => 18.00,
            'vat_amount' => 8100,
            'total' => 53100,
            'currency' => 'LKR',
            'status' => Invoice::STATUS_DUE,
            'issued_at' => now(),
            'due_at' => now()->addDays(14),
            'source' => 'plan_change',
        ], $invoiceOverrides));

        $invoice->items()->create([
            'description' => $invoice->description,
            'quantity' => 1,
            'unit_price' => $invoice->subtotal,
            'vat_rate' => $invoice->vat_rate,
            'line_total' => $invoice->total,
        ]);

        return [$invoice, $account, $profile];
    }

    private function createPayoutWithAccount(string $plainAccount = '100234881999', array $payoutOverrides = []): array
    {
        $vendorOwner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::factory()->create([
            'user_id' => $vendorOwner->id,
            'business_name' => $payoutOverrides['business_name'] ?? 'Golden Lotus Studio',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        $account = VendorPayoutAccount::query()->create([
            'vendor_id' => $vendor->id,
            'bank_name' => 'Commercial Bank of Ceylon',
            'branch_name' => 'Colombo 07',
            'account_holder_name' => $vendor->business_name,
            'account_number' => $plainAccount,
            'commission_rate' => 5.00,
        ]);

        $inquiry = VendorInquiry::query()->create([
            'reference_code' => 'WS-INQ-FIN-'.uniqid(),
            'vendor_id' => $vendor->id,
            'couple_name' => $payoutOverrides['couple_name'] ?? 'Nethmi & Kavindu',
            'email' => 'couple@example.lk',
            'phone' => '+94 77 123 4567',
            'message' => 'Test inquiry',
            'status' => 'confirmed',
        ]);

        static $pSeq = 1;
        $num = $pSeq++;

        $payout = VendorPayout::query()->create(array_merge([
            'vendor_id' => $vendor->id,
            'vendor_inquiry_id' => $inquiry->id,
            'payout_reference' => sprintf('WS-PAY-TEST-%04d', $num),
            'couple_name' => $inquiry->couple_name,
            'gross_amount' => 200000,
            'platform_fee' => 10000,
            'net_amount' => 190000,
            'bank_name' => $account->bank_name,
            'account_mask' => $account->maskedAccountNumber(),
            'status' => VendorPayout::STATUS_PROCESSING,
        ], array_diff_key($payoutOverrides, ['business_name' => true])));

        return [$payout, $vendor, $account, $inquiry];
    }

    public function test_guests_and_non_admins_are_denied_all_routes(): void
    {
        $this->get(route('admin.invoices-payouts'))->assertRedirect(route('login'));
        $this->get(route('admin.invoices-payouts.invoices.export'))->assertRedirect(route('login'));
        $this->get(route('admin.invoices-payouts.payouts.export'))->assertRedirect(route('login'));
        $this->post(route('admin.invoices-payouts.vat-verify', 1), ['action' => 'verify'])->assertRedirect(route('login'));
        $this->post(route('admin.invoices-payouts.payouts.settle', 'WS-PAY-1'), ['settled_date' => today()->toDateString()])->assertRedirect(route('login'));

        $couple = User::factory()->create(['role' => 'couple']);
        $this->actingAs($couple)->get(route('admin.invoices-payouts'))->assertForbidden();
        $this->actingAs($couple)->get(route('admin.invoices-payouts', ['tab' => 'payouts']))->assertForbidden();
    }

    public function test_empty_default_invoices_tab_renders_honest_zero_kpis_empty_csv_and_async_contract(): void
    {
        $admin = $this->createAdmin();

        $res = $this->actingAs($admin)->get(route('admin.invoices-payouts'));
        $res->assertOk();
        $html = $res->getContent();

        $res->assertSee('Tax Invoices & Payouts');
        $res->assertSee('No account VAT invoices issued yet');
        $res->assertSee('LKR 0.00');
        $res->assertSee('Booking Deposit Receipts (0)');
        $res->assertDontSee('Send Payout');
        $res->assertDontSee('Trigger Bank Batch');

        $this->assertStringContainsString('data-admin-async', $html);
        foreach (['tabs', 'kpis', 'filter-bar', 'results', 'date-alert'] as $region) {
            $this->assertStringContainsString('data-async-region="'.$region.'"', $html);
        }
        $this->assertStringContainsString('data-async-sync="export"', $html);

        $csv = $this->actingAs($admin)->get(route('admin.invoices-payouts.invoices.export'));
        $csv->assertOk();
        $body = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('Invoice Number', $body);
        $this->assertCount(1, array_filter(explode("\n", trim(substr($body, 3)))));
    }

    public function test_invoice_listing_details_download_vat_verification_and_export_work_safely(): void
    {
        $admin = $this->createAdmin();
        [$inv1, $account1] = $this->createInvoiceWithProfile(
            ['status' => Invoice::STATUS_DUE, 'description' => '=SUM(A1:A2)'],
            ['billing_name' => 'Alpha Weddings', 'vat_number' => '111222333-7000'],
        );
        [$inv2] = $this->createInvoiceWithProfile(
            ['status' => Invoice::STATUS_PAID, 'paid_at' => now(), 'subtotal' => 100000, 'vat_amount' => 18000, 'total' => 118000],
            ['billing_name' => 'Beta Events', 'vat_number' => '444555666-7000', 'vat_verified_at' => now()],
        );

        // Listing + KPIs
        $this->actingAs($admin)->get(route('admin.invoices-payouts'))
            ->assertOk()
            ->assertSee($inv1->number)
            ->assertSee($inv2->number)
            ->assertSee('LKR 171,100.00')
            ->assertSee('LKR 26,100.00')
            ->assertSee('Paid VAT: LKR 18,000.00');

        // Filter by status
        $this->actingAs($admin)->get(route('admin.invoices-payouts', ['status' => 'due']))
            ->assertOk()
            ->assertSee($inv1->number)
            ->assertDontSee($inv2->number);

        // Details page & HTML download
        $this->actingAs($admin)->get(route('admin.invoices-payouts.invoices.show', $inv1->number))
            ->assertOk()
            ->assertSee('Invoice Details')
            ->assertSee('Mark VAT Verified (Internal Review)')
            ->assertDontSee('Mark Paid')
            ->assertDontSee('Void Invoice');

        $download = $this->actingAs($admin)->get(route('admin.invoices-payouts.invoices.download', $inv1->number));
        $download->assertOk()
            ->assertSee($inv1->number)
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Manual VAT verification sets vat_verified_at and writes audit log
        $this->actingAs($admin)->post(route('admin.invoices-payouts.vat-verify', $account1->id), ['action' => 'verify'])
            ->assertRedirect();
        $this->assertNotNull(UserBillingProfile::query()->find($account1->id)->vat_verified_at);

        // Repeat verify rejected
        $this->actingAs($admin)->from(route('admin.invoices-payouts.invoices.show', $inv1->number))
            ->post(route('admin.invoices-payouts.vat-verify', $account1->id), ['action' => 'verify'])
            ->assertSessionHasErrors('vat');

        // Clear VAT verification succeeds
        $this->actingAs($admin)->post(route('admin.invoices-payouts.vat-verify', $account1->id), ['action' => 'clear'])
            ->assertRedirect();
        $this->assertNull(UserBillingProfile::query()->find($account1->id)->vat_verified_at);

        // CSV export neutralises formula injection
        $csvRes = $this->actingAs($admin)->get(route('admin.invoices-payouts.invoices.export', ['status' => 'due']));
        $csv = $csvRes->streamedContent();
        $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
        $this->assertStringNotContainsString($inv2->number, $csv);
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_payouts_tab_masks_bank_numbers_everywhere_and_records_settlement_safely(): void
    {
        $admin = $this->createAdmin();
        $secretAccountNumber = '987654321098';

        [$processingPayout] = $this->createPayoutWithAccount($secretAccountNumber, [
            'status' => VendorPayout::STATUS_PROCESSING,
            'couple_name' => '=EXEC("calc")',
            'gross_amount' => 200000,
            'platform_fee' => 10000,
            'net_amount' => 190000,
        ]);
        [$settledPayout] = $this->createPayoutWithAccount('555544443333', [
            'status' => VendorPayout::STATUS_SETTLED,
            'transferred_at' => now()->subDays(3),
            'gross_amount' => 100000,
            'platform_fee' => 5000,
            'net_amount' => 95000,
        ]);

        // Index tab masks account numbers and shows accurate KPIs
        $indexRes = $this->actingAs($admin)->get(route('admin.invoices-payouts', ['tab' => 'payouts']));
        $indexRes->assertOk()
            ->assertSee($processingPayout->payout_reference)
            ->assertSee($settledPayout->payout_reference)
            ->assertSee('LKR 300,000.00')
            ->assertSee('LKR 95,000.00')
            ->assertSee('LKR 190,000.00')
            ->assertSee('LKR 15,000.00')
            ->assertSee('•••• •••• 1098')
            ->assertDontSee($secretAccountNumber)
            ->assertDontSee('555544443333');

        // Details page masks account number & shows Record Settlement for processing payout
        $detailRes = $this->actingAs($admin)->get(route('admin.invoices-payouts.payouts.show', $processingPayout->payout_reference));
        $detailRes->assertOk()
            ->assertSee('Payout Details')
            ->assertSee('Record Settlement')
            ->assertSee('•••• •••• 1098')
            ->assertDontSee('Send Payout')
            ->assertDontSee($secretAccountNumber);

        // Future settlement date rejected
        $this->actingAs($admin)->from(route('admin.invoices-payouts.payouts.show', $processingPayout->payout_reference))
            ->post(route('admin.invoices-payouts.payouts.settle', $processingPayout->payout_reference), [
                'settled_date' => now()->addDays(2)->toDateString(),
            ])
            ->assertSessionHasErrors('settled_date');

        // Valid external settlement recording succeeds
        $this->actingAs($admin)->post(route('admin.invoices-payouts.payouts.settle', $processingPayout->payout_reference), [
            'settled_date' => today()->toDateString(),
            'note' => 'Verified slip ref 991',
        ])->assertRedirect(route('admin.invoices-payouts.payouts.show', $processingPayout->payout_reference));

        $processingPayout->refresh();
        $this->assertSame(VendorPayout::STATUS_SETTLED, $processingPayout->status);
        $this->assertNotNull($processingPayout->transferred_at);

        // Repeated settlement transition rejected
        $this->actingAs($admin)->from(route('admin.invoices-payouts.payouts.show', $processingPayout->payout_reference))
            ->post(route('admin.invoices-payouts.payouts.settle', $processingPayout->payout_reference), [
                'settled_date' => today()->toDateString(),
            ])
            ->assertSessionHasErrors('status');

        // CSV export masks account number & neutralises formulas
        $csvRes = $this->actingAs($admin)->get(route('admin.invoices-payouts.payouts.export'));
        $csvRes->assertOk();
        $csv = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=EXEC", $csv);
        $this->assertStringContainsString('•••• •••• 1098', $csv);
        $this->assertStringNotContainsString($secretAccountNumber, $csv);
        $this->assertStringNotContainsString('555544443333', $csv);

        // Audit metadata never leaks plaintext account numbers or private notes
        $audit = AuditLog::query()->where('action', 'payout.settlement_recorded')->latest('id')->firstOrFail();
        $encoded = json_encode($audit->metadata);
        $this->assertStringNotContainsString($secretAccountNumber, $encoded);
        $this->assertStringNotContainsString('Verified slip ref 991', $encoded);
        $this->assertSame('esc', $audit->domain);
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }
}
