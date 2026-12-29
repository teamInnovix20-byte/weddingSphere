<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingOversight;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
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

    private function createBookingWithOptionalPayment(array $bookingOverrides = [], ?array $paymentOverrides = null): array
    {
        $couple = User::factory()->create(['role' => 'couple', 'account_status' => User::ACCOUNT_STATUS_ACTIVE]);
        $vendorOwner = User::factory()->create(['role' => 'vendor', 'account_status' => User::ACCOUNT_STATUS_ACTIVE]);
        $vendor = Vendor::factory()->create([
            'user_id' => $vendorOwner->id,
            'business_name' => $bookingOverrides['vendor_name_snapshot'] ?? 'Ceylon Cinema Studio',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        static $seq = 1;
        $num = $seq++;

        $booking = Booking::query()->create(array_merge([
            'reference_code' => sprintf('WS-BK-PAY-%04d', $num),
            'user_id' => $couple->id,
            'vendor_id' => $vendor->id,
            'vendor_name_snapshot' => $vendor->business_name,
            'vendor_category_snapshot' => 'Photography',
            'package_name_snapshot' => 'Royal Package',
            'package_price_snapshot' => 200000,
            'addons' => [],
            'event_date' => now()->addMonths(2)->toDateString(),
            'event_name' => 'Poruwa Ceremony',
            'venue_name' => 'Colombo',
            'customer_name' => $couple->name,
            'customer_email' => $couple->email,
            'customer_phone' => '+94 77 111 2222',
            'addons_total' => 0,
            'total_amount' => 200000,
            'deposit_amount' => 40000,
            'balance_amount' => 160000,
            'currency' => 'LKR',
            'status' => $paymentOverrides !== null ? Booking::STATUS_DEPOSIT_PAID : Booking::STATUS_ACCEPTED,
            'payment_status' => $paymentOverrides !== null ? Booking::PAYMENT_DEPOSIT_PAID : Booking::PAYMENT_UNPAID,
        ], $bookingOverrides));

        $payment = null;
        if ($paymentOverrides !== null) {
            $payment = BookingPayment::query()->create(array_merge([
                'booking_id' => $booking->id,
                'user_id' => $couple->id,
                'transaction_reference' => sprintf('WS-TXN-TEST-%04d', $num),
                'invoice_number' => sprintf('WS-INV-TEST-%04d', $num),
                'payment_type' => BookingPayment::TYPE_DEPOSIT,
                'method' => 'bank_transfer',
                'amount' => $booking->deposit_amount,
                'currency' => 'LKR',
                'payer_name' => $couple->name,
                'payer_email' => $couple->email,
                'payer_phone' => '+94 77 111 2222',
                'payer_city' => 'Colombo',
                'payer_reference' => 'SLIP-'.$num,
                'status' => BookingPayment::STATUS_RECORDED,
                'terms_accepted_at' => now(),
                'paid_at' => now(),
            ], $paymentOverrides));
        }

        return [$booking, $payment, $couple, $vendor];
    }

    public function test_guests_and_non_admins_cannot_access_payment_management(): void
    {
        [, $payment] = $this->createBookingWithOptionalPayment([], ['method' => 'bank_transfer']);

        $this->get(route('admin.payments'))->assertRedirect(route('login'));
        $this->get(route('admin.payments.export'))->assertRedirect(route('login'));
        $this->get(route('admin.payments.show', $payment->transaction_reference))->assertRedirect(route('login'));

        $couple = User::factory()->create(['role' => 'couple']);
        $vendor = User::factory()->create(['role' => 'vendor']);

        foreach ([$couple, $vendor] as $user) {
            $this->actingAs($user)->get(route('admin.payments'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.payments.export'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.payments.show', $payment->transaction_reference))->assertForbidden();
        }
    }

    public function test_empty_database_renders_honest_zero_kpis_empty_state_empty_csv_and_async_contract(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.payments'));
        $response->assertOk();
        $html = $response->getContent();

        $response->assertSee('Payment Management');
        $response->assertSee('LKR 0.00');
        $response->assertSee('No recorded booking payments yet');
        $response->assertSee('No Live Gateway');
        $response->assertDontSee('SafeHaven');
        $response->assertDontSee('CBSL REGULATED');
        $response->assertDontSee('Emergency Escrow Pause');
        $response->assertDontSee('Trigger Bank Batch Wire');
        $response->assertDontSee('RAMIS');

        // Issue #63 async contract
        $this->assertStringContainsString('data-admin-async', $html);
        foreach (['kpis', 'tabs', 'results', 'date-alert', 'tab-input'] as $region) {
            $this->assertStringContainsString('data-async-region="'.$region.'"', $html);
        }
        $this->assertStringContainsString('data-async-sync="export"', $html);
        $this->assertStringContainsString('data-async-form', $html);
        $this->assertStringContainsString('data-async-debounce="400"', $html);

        // Empty CSV export has UTF-8 BOM + headers only
        $csv = $this->actingAs($admin)->get(route('admin.payments.export'));
        $csv->assertOk();
        $body = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('Transaction Reference', $body);
        $this->assertCount(1, array_filter(explode("\n", trim(substr($body, 3)))));
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.ledger_exported', 'domain' => 'esc']);
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_kpis_tabs_filters_search_sort_pagination_and_details_work_with_real_records(): void
    {
        $admin = $this->createAdmin();

        // Accepted unpaid booking counted in Awaiting Deposit KPI
        $this->createBookingWithOptionalPayment(['deposit_amount' => 30000, 'status' => Booking::STATUS_ACCEPTED, 'payment_status' => Booking::PAYMENT_UNPAID]);

        [$b1, $p1] = $this->createBookingWithOptionalPayment(
            ['vendor_name_snapshot' => 'Heritage Films', 'deposit_amount' => 40000, 'total_amount' => 200000, 'balance_amount' => 160000],
            ['method' => 'bank_transfer', 'amount' => 40000, 'payer_name' => '=HYPERLINK("http://evil")', 'paid_at' => Carbon::now()],
        );
        [$b2, $p2] = $this->createBookingWithOptionalPayment(
            ['vendor_name_snapshot' => 'Lotus Floral', 'deposit_amount' => 60000, 'total_amount' => 300000, 'balance_amount' => 240000],
            ['method' => 'card_demo', 'amount' => 60000, 'payer_name' => 'Amaya Perera', 'paid_at' => Carbon::now()->subMonths(2)],
        );
        [$b3, $p3] = $this->createBookingWithOptionalPayment(
            ['vendor_name_snapshot' => 'Kandy Drums', 'deposit_amount' => 25000, 'total_amount' => 125000, 'balance_amount' => 100000],
            ['method' => 'qr_demo', 'amount' => 25000, 'payer_name' => 'Kasun Silva', 'paid_at' => Carbon::now()],
        );

        // Flag booking 2
        BookingOversight::query()->create([
            'booking_id' => $b2->id,
            'is_flagged' => true,
            'flag_category' => 'payment_issue',
            'flag_reason' => 'Reference check requested',
            'flagged_by' => $admin->id,
            'flagged_at' => now(),
        ]);

        // Index shows real sums: Total 125,000.00; This Month 65,000.00; Awaiting 1 (30,000.00); Flagged 1
        $this->actingAs($admin)->get(route('admin.payments'))
            ->assertOk()
            ->assertSee('LKR 125,000.00')
            ->assertSee('LKR 65,000.00')
            ->assertSee('LKR 30,000.00')
            ->assertSee($p1->transaction_reference)
            ->assertSee($p2->transaction_reference)
            ->assertSee($p3->transaction_reference);

        // Tabs filter cleanly
        $this->actingAs($admin)->get(route('admin.payments', ['tab' => 'bank_transfer']))
            ->assertOk()
            ->assertSee($p1->transaction_reference)
            ->assertDontSee($p2->transaction_reference);

        $this->actingAs($admin)->get(route('admin.payments', ['tab' => 'card_demo']))
            ->assertOk()
            ->assertSee($p2->transaction_reference)
            ->assertDontSee($p1->transaction_reference);

        $this->actingAs($admin)->get(route('admin.payments', ['tab' => 'qr_demo']))
            ->assertOk()
            ->assertSee($p3->transaction_reference)
            ->assertDontSee($p1->transaction_reference);

        $this->actingAs($admin)->get(route('admin.payments', ['tab' => 'flagged']))
            ->assertOk()
            ->assertSee($p2->transaction_reference)
            ->assertDontSee($p1->transaction_reference);

        // Search by vendor & invoice ref
        $this->actingAs($admin)->get(route('admin.payments', ['q' => 'Lotus Floral']))
            ->assertOk()
            ->assertSee($p2->transaction_reference)
            ->assertDontSee($p3->transaction_reference);

        // Date filter excludes 2-month-old payment
        $this->actingAs($admin)->get(route('admin.payments', ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->endOfMonth()->toDateString()]))
            ->assertOk()
            ->assertSee($p1->transaction_reference)
            ->assertDontSee($p2->transaction_reference);

        // Sort + per_page
        $this->actingAs($admin)->get(route('admin.payments', ['sort' => 'amount_desc', 'per_page' => 10]))
            ->assertOk();

        // Details page reuses Booking Details and Receipt links
        $this->actingAs($admin)->get(route('admin.payments.show', $p2->transaction_reference))
            ->assertOk()
            ->assertSee('Transaction Details')
            ->assertSee($p2->transaction_reference)
            ->assertSee($b2->reference_code)
            ->assertSee('Reference check requested')
            ->assertSee(route('admin.bookings.show', $b2->reference_code), false)
            ->assertSee(route('admin.bookings.invoice', $b2->reference_code), false);

        // CSV export filters + formula neutralisation
        $csvRes = $this->actingAs($admin)->get(route('admin.payments.export', ['tab' => 'bank_transfer']));
        $csvRes->assertOk();
        $csv = $csvRes->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString($p1->transaction_reference, $csv);
        $this->assertStringNotContainsString($p2->transaction_reference, $csv);
        $this->assertSame('nosniff', $csvRes->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $csvRes->headers->get('Cache-Control'));

        // Audit log integrity stays valid
        $audit = AuditLog::query()->where('action', 'payment.ledger_exported')->latest('id')->firstOrFail();
        $this->assertSame('esc', $audit->domain);
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);

        // Index View Details link renders on one line (whitespace-nowrap).
        $indexHtml = $this->actingAs($admin)->get(route('admin.payments'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/whitespace-nowrap[^>]*>\s*View Details\s*<\/a>/s', $indexHtml);
    }
}
