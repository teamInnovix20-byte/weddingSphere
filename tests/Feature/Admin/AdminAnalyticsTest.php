<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorInquiry;
use App\Models\VendorPayout;
use App\Services\AdminAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 1;

    protected function setUp(): void
    {
        parent::setUp();
        VendorCategory::clearCache();
        $this->travelTo(Carbon::parse('2026-12-29 12:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        VendorCategory::clearCache();
        $this->travelBack();
        parent::tearDown();
    }

    private function createAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Analytics Admin',
            'email' => 'analytics.admin@example.lk',
            'role' => 'admin',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ], $overrides));
    }

    private function createCouple(?Carbon $createdAt = null, string $status = User::ACCOUNT_STATUS_ACTIVE): User
    {
        $n = self::$seq++;
        $couple = User::factory()->create([
            'name' => 'Analytics Couple '.$n,
            'email' => 'analytics.couple'.$n.'@example.lk',
            'role' => 'couple',
            'account_status' => $status,
        ]);

        if ($createdAt !== null) {
            $couple->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
        }

        return $couple;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createVendor(string $category = 'photography', string $location = 'colombo', float $price = 150000, array $overrides = []): Vendor
    {
        $n = self::$seq++;
        $owner = User::factory()->create([
            'name' => 'Vendor Owner '.$n,
            'email' => 'analytics.vendor'.$n.'@example.lk',
            'role' => 'vendor',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ]);

        return Vendor::create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Analytics Vendor '.$n,
            'slug' => 'analytics-vendor-'.$n,
            'vendor_type' => 'portfolio',
            'category' => $category,
            'location' => $location,
            'island_wide' => false,
            'description' => 'Analytics test vendor.',
            'starting_price' => $price,
            'price_note' => 'Base package',
            'contact_phone' => '+94 77 000 0000',
            'contact_email' => $owner->email,
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'activated_at' => now(),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createBooking(User $couple, Vendor $vendor, array $overrides = []): Booking
    {
        $n = self::$seq++;
        $total = (float) ($overrides['total_amount'] ?? 100000);
        $deposit = (float) ($overrides['deposit_amount'] ?? round($total * 0.2, 2));
        $balance = (float) ($overrides['balance_amount'] ?? round($total - $deposit, 2));
        $createdAt = $overrides['created_at'] ?? null;
        unset($overrides['created_at']);

        $booking = Booking::create(array_merge([
            'reference_code' => sprintf('WS-BK-AN-%04d', $n),
            'user_id' => $couple->id,
            'wedding_id' => null,
            'vendor_id' => $vendor->id,
            'vendor_package_id' => null,
            'vendor_name_snapshot' => $vendor->business_name,
            'vendor_category_snapshot' => VendorCategory::labelFor($vendor->category),
            'package_name_snapshot' => 'Analytics Test Package',
            'package_price_snapshot' => $total,
            'addons' => [],
            'event_date' => now()->addDays(30)->toDateString(),
            'event_name' => 'Poruwa Ceremony',
            'event_time' => '10:00 AM',
            'venue_name' => 'Analytics Test Venue',
            'guest_count' => 150,
            'customer_name' => $couple->name,
            'customer_email' => $couple->email,
            'customer_phone' => '+94 77 111 2222',
            'notes' => 'Analytics test booking.',
            'addons_total' => 0,
            'total_amount' => $total,
            'deposit_amount' => $deposit,
            'balance_amount' => $balance,
            'currency' => 'LKR',
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
        ], $overrides));

        if ($createdAt !== null) {
            $booking->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
        }

        return $booking;
    }

    private function recordDeposit(Booking $booking, User $couple, float $amount, ?Carbon $paidAt = null): BookingPayment
    {
        $n = self::$seq++;
        $paidAt = $paidAt ?? now();

        $payment = BookingPayment::create([
            'booking_id' => $booking->id,
            'user_id' => $couple->id,
            'transaction_reference' => sprintf('WS-TXN-AN-%04d', $n),
            'invoice_number' => sprintf('WS-INV-AN-%04d', $n),
            'payment_type' => BookingPayment::TYPE_DEPOSIT,
            'method' => 'bank_transfer',
            'amount' => $amount,
            'currency' => 'LKR',
            'payer_name' => $couple->name,
            'payer_email' => $couple->email,
            'payer_phone' => '+94 77 111 2222',
            'payer_city' => 'Colombo',
            'payer_reference' => 'AN-REF-'.$n,
            'status' => BookingPayment::STATUS_RECORDED,
            'terms_accepted_at' => $paidAt,
            'paid_at' => $paidAt,
        ]);

        $payment->forceFill(['created_at' => $paidAt, 'updated_at' => $paidAt])->saveQuietly();

        return $payment;
    }

    private function createPayout(Vendor $vendor, float $gross, ?Carbon $transferredAt = null, string $status = VendorPayout::STATUS_SETTLED, ?VendorInquiry $inquiry = null): VendorPayout
    {
        $n = self::$seq++;
        $fee = round($gross * 0.05, 2);

        $payout = VendorPayout::create([
            'vendor_id' => $vendor->id,
            'vendor_inquiry_id' => $inquiry?->id,
            'payout_reference' => sprintf('WS-PAY-AN-%04d', $n),
            'couple_name' => 'Analytics Payout Couple',
            'gross_amount' => $gross,
            'platform_fee' => $fee,
            'net_amount' => round($gross - $fee, 2),
            'bank_name' => 'Commercial Bank of Ceylon',
            'account_mask' => '•••• 0000',
            'status' => $status,
            'transferred_at' => $status === VendorPayout::STATUS_SETTLED ? ($transferredAt ?? now()) : null,
            'notes' => 'Analytics test payout.',
        ]);

        if ($transferredAt !== null) {
            $payout->forceFill(['created_at' => $transferredAt, 'updated_at' => $transferredAt])->saveQuietly();
        }

        return $payout;
    }

    private function createInquiry(Vendor $vendor, User $couple, string $status = 'new', ?Carbon $createdAt = null): VendorInquiry
    {
        $n = self::$seq++;

        $inquiry = VendorInquiry::create([
            'reference_code' => sprintf('WS-INQ-AN-%04d', $n),
            'vendor_id' => $vendor->id,
            'user_id' => $couple->id,
            'couple_name' => $couple->name,
            'email' => $couple->email,
            'phone' => '+94 77 111 2222',
            'wedding_date' => now()->addDays(60)->toDateString(),
            'event_venue' => 'Analytics Test Venue',
            'package_tier' => 'signature',
            'package_name' => 'Analytics Test Package',
            'package_price' => 100000,
            'deposit_amount' => 20000,
            'message' => 'Analytics test inquiry.',
            'status' => $status,
            'escrow_status' => $status === 'confirmed'
                ? VendorInquiry::ESCROW_DEPOSIT_HELD
                : VendorInquiry::ESCROW_AWAITING_DEPOSIT,
            'responded_at' => $status === 'new' ? null : ($createdAt ?? now()),
        ]);

        if ($createdAt !== null) {
            $inquiry->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
        }

        return $inquiry;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, array<string, mixed>>
     */
    private function kpisByKey(array $data): array
    {
        $keyed = [];
        foreach ($data['kpis'] as $kpi) {
            $keyed[$kpi['key']] = $kpi;
        }

        return $keyed;
    }

    public function test_analytics_enforces_admin_authorization_and_uses_shared_async_contract(): void
    {
        $this->get(route('admin.analytics'))->assertRedirect(route('login'));
        $this->get(route('admin.analytics.export'))->assertRedirect(route('login'));

        $couple = $this->createCouple();
        $this->actingAs($couple)->get(route('admin.analytics'))->assertForbidden();
        $this->actingAs($couple)->get(route('admin.analytics.export'))->assertForbidden();

        $vendorOwner = User::factory()->create(['role' => 'vendor']);
        $this->actingAs($vendorOwner)->get(route('admin.analytics'))->assertForbidden();
        $this->actingAs($vendorOwner)->get(route('admin.analytics.export'))->assertForbidden();

        $suspendedAdmin = $this->createAdmin([
            'account_status' => User::ACCOUNT_STATUS_SUSPENDED,
            'email' => 'suspended.analytics.admin@example.lk',
        ]);
        $this->actingAs($suspendedAdmin)->get(route('admin.analytics'))->assertRedirect(route('login'));

        $admin = $this->createAdmin();
        $this->actingAs($admin)
            ->get(route('admin.analytics'))
            ->assertOk()
            ->assertSee('data-admin-async', false)
            ->assertSee('data-async-form', false)
            ->assertDontSee('CSV export includes the filtered category matrix.');

        $this->actingAs($admin)
            ->get(route('admin.analytics.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_empty_analytics_page_renders_honest_empty_states_without_legacy_sample_strings(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.analytics'))->assertOk();
        $html = $response->getContent();

        $response->assertSee('Total Booking Value');
        $response->assertSee('No active bookings in the recorded period');
        $response->assertSee('No vendor payout records in this selection');
        $response->assertSee('No booking requests in this selection');
        $response->assertSee('0 active of 0 registered couple accounts (platform-wide)');
        $response->assertSee('No monthly activity in Jan 2026', false);
        $response->assertSee('No upcoming event dates');
        $response->assertSee('No recorded deposits or active booking deposit expectations exist');
        $response->assertSee('22 category rows shown');
        $response->assertSee('No active bookings matched the selected period and province.');
        $response->assertSee('Coverage: 0 of 25 districts represented by approved vendor locations (0 approved vendors)');
        $response->assertSee('Calculated from recorded platform tables on request');
        $response->assertSee('data-admin-async', false);
        $response->assertDontSee('CSV export includes the filtered category matrix.');

        foreach ([
            'LKR 162.8M',
            'LKR 14.85M',
            '84.6%',
            '12,450',
            'Dec 18, 2025',
            '412 ceremonies',
            '99.7%',
            '0.24%',
            '100% Tax Compliant',
            'CBSL',
            '100% district coverage',
            'Static sample data',
            'PERIODS =',
            'MATRIX =',
            'Schedule Report',
            '14:48 Colombo',
            'images/analytics/',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html, "Unexpected legacy/sample string found: {$forbidden}");
        }
    }

    public function test_analytics_calculates_kpis_matrix_regions_funnel_and_financials_from_authoritative_records(): void
    {
        $admin = $this->createAdmin();
        $coupleA = $this->createCouple(Carbon::parse('2026-12-01 09:00:00'));
        $coupleB = $this->createCouple(Carbon::parse('2026-11-01 09:00:00'));

        $photo = $this->createVendor('photography', 'colombo', 150000);
        $catering = $this->createVendor('catering', 'kandy', 200000);
        $this->createVendor('makeup-artists', 'galle', 90000);

        $b1 = $this->createBooking($coupleA, $photo, [
            'total_amount' => 300000,
            'deposit_amount' => 60000,
            'balance_amount' => 240000,
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
            'event_date' => '2027-01-20',
            'created_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);
        $b2 = $this->createBooking($coupleB, $catering, [
            'total_amount' => 200000,
            'deposit_amount' => 40000,
            'balance_amount' => 160000,
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
            'event_date' => '2027-01-20',
            'created_at' => Carbon::parse('2026-11-15 10:00:00'),
        ]);
        $b3 = $this->createBooking($coupleA, $photo, [
            'total_amount' => 100000,
            'deposit_amount' => 20000,
            'balance_amount' => 80000,
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
            'event_date' => '2027-01-20',
            'created_at' => Carbon::parse('2026-12-20 10:00:00'),
        ]);
        $b4 = $this->createBooking($coupleA, $photo, [
            'total_amount' => 900000,
            'deposit_amount' => 180000,
            'balance_amount' => 720000,
            'status' => Booking::STATUS_CANCELLED,
            'payment_status' => Booking::PAYMENT_UNPAID,
            'event_date' => '2027-01-20',
            'created_at' => Carbon::parse('2026-12-21 10:00:00'),
        ]);

        $this->recordDeposit($b1, $coupleA, 60000, Carbon::parse('2026-12-11 11:00:00'));
        $this->recordDeposit($b2, $coupleB, 40000, Carbon::parse('2026-11-16 11:00:00'));
        $this->recordDeposit($b4, $coupleA, 10000, Carbon::parse('2026-12-22 11:00:00'));

        $this->createPayout($photo, 300000, Carbon::parse('2026-12-05 11:00:00'));
        $this->createInquiry($photo, $coupleA, 'confirmed', Carbon::parse('2026-12-12 09:00:00'));
        $this->createInquiry($catering, $coupleB, 'new', Carbon::parse('2026-11-10 09:00:00'));

        $data = app(AdminAnalyticsService::class)->build();
        $kpis = $this->kpisByKey($data);

        $this->assertSame('All Time', $data['filters']['period_label']);
        $this->assertSame('All Provinces', $data['filters']['province_label']);

        $this->assertSame('LKR 600K', $kpis['booking_value']['value']);
        $this->assertSame('3 active bookings · deposits cover 16.7% of value', $kpis['booking_value']['sub']);
        $this->assertNull($kpis['booking_value']['pill']);

        $this->assertSame('LKR 15K', $kpis['platform_fees']['value']);
        $this->assertSame('From 1 payout record · effective 5.0%', $kpis['platform_fees']['sub']);

        $this->assertSame('50.0%', $kpis['booking_rate']['value']);
        $this->assertSame('2 deposit-paid of 4 booking requests', $kpis['booking_rate']['sub']);

        $this->assertSame('2', $kpis['couples']['value']);
        $this->assertSame('2 active of 2 registered couple accounts (platform-wide)', $kpis['couples']['sub']);

        $this->assertTrue($data['chart']['has_data']);
        $this->assertCount(12, $data['chart']['months']);
        $this->assertCount(12, $data['chart']['series']['booking_value']);
        $this->assertSame(200000.0, (float) $data['chart']['series']['booking_value'][10]);
        $this->assertSame(400000.0, (float) $data['chart']['series']['booking_value'][11]);
        $this->assertSame(300000.0, (float) $data['chart']['series']['vendor_payouts'][11]);
        $this->assertSame(40000.0, (float) $data['chart']['series']['recorded_deposits'][10]);
        $this->assertSame(70000.0, (float) $data['chart']['series']['recorded_deposits'][11]);
        $this->assertGreaterThanOrEqual(400000.0, (float) $data['chart']['max']);

        $this->assertSame(22, $data['matrix']['count']);
        $this->assertSame('LKR 600,000.00', $data['matrix']['total_value_label']);
        $rows = collect($data['matrix']['rows'])->keyBy('slug');
        $this->assertSame(400000.0, (float) $rows['photography']['value']);
        $this->assertSame('LKR 400K', $rows['photography']['value_label']);
        $this->assertSame(2, $rows['photography']['bookings']);
        $this->assertSame(66.7, (float) $rows['photography']['share']);
        $this->assertSame(1, $rows['photography']['vendors']);
        $this->assertSame(200000.0, (float) $rows['photography']['avg']);
        $this->assertSame(15000.0, (float) $rows['photography']['fees']);
        $this->assertNull($rows['photography']['growth']);
        $this->assertSame(200000.0, (float) $rows['catering']['value']);
        $this->assertSame(33.3, (float) $rows['catering']['share']);
        $this->assertNull($rows['catering']['fees']);
        $this->assertSame(0, $rows['makeup-artists']['bookings']);

        $this->assertSame(3, $data['regions']['coverage']['district_count']);
        $this->assertSame(25, $data['regions']['coverage']['total_districts']);
        $this->assertSame(3, $data['regions']['coverage']['approved_vendors']);
        $this->assertCount(2, $data['regions']['cards']);
        $this->assertSame('western', $data['regions']['cards'][0]['key']);
        $this->assertSame(400000.0, (float) $data['regions']['cards'][0]['value']);
        $this->assertSame('Highest Booking Value', $data['regions']['cards'][0]['tag']);
        $this->assertSame('2 bookings', $data['regions']['cards'][0]['bookings_label']);
        $this->assertSame(66.7, (float) $data['regions']['cards'][0]['share_pct']);
        $this->assertSame('central', $data['regions']['cards'][1]['key']);
        $this->assertSame(200000.0, (float) $data['regions']['cards'][1]['value']);

        $funnelStages = $data['funnel']['stages'];
        $this->assertSame(
            ['Registered Couples', 'Vendor Inquiries', 'Booking Requests', 'Deposit Paid', 'Confirmed by Vendor'],
            array_column($funnelStages, 'label')
        );
        $this->assertSame([2, 2, 4, 2, 2], array_column($funnelStages, 'count'));

        $this->assertSame(100000.0, (float) $data['payment_overview']['recorded_deposits']);
        $this->assertSame(120000.0, (float) $data['payment_overview']['expected_deposits']);
        $this->assertSame(2, $data['payment_overview']['payments_count']);
        $this->assertSame(83.3, (float) $data['payment_overview']['collection_rate']);

        $financial = collect($data['financial']['items'])->keyBy('title');
        $this->assertSame('LKR 600K', $financial['Recorded Booking Value']['value']);
        $this->assertSame('LKR 110K', $financial['Recorded Deposits']['value']);
        $this->assertStringContainsString('3 deposit payments logged', $financial['Recorded Deposits']['subtitle']);
        $this->assertSame('LKR 300K', $financial['Vendor Payouts Recorded']['value']);
        $this->assertStringContainsString('1 settled · 0 processing · gross LKR 300K · net LKR 285K', $financial['Vendor Payouts Recorded']['subtitle']);

        $this->assertNotNull($data['upcoming']);
        $this->assertSame('Jan 20, 2027', $data['upcoming']['date_label']);
        $this->assertSame(3, $data['upcoming']['booking_count']);
        $this->assertSame(2, $data['upcoming']['confirmed_count']);
        $this->assertSame(600000.0, (float) $data['upcoming']['total_value']);
        $this->assertSame('LKR 600K', $data['upcoming']['value_label']);

        $response = $this->actingAs($admin)->get(route('admin.analytics'))->assertOk();
        $response->assertSee('LKR 600K');
        $response->assertSee('LKR 15K');
        $response->assertSee('50.0%');
        $response->assertSee('66.7%');
        $response->assertSee('Jan 20, 2027');
        $response->assertSee('83.3%');
        $response->assertSee('LKR 110K');
        $response->assertSee('Coverage: 3 of 25 districts represented by approved vendor locations (3 approved vendors)');
        $response->assertSee('<polyline', false);
    }

    public function test_period_and_province_filters_scope_metrics_and_growth_honestly(): void
    {
        $admin = $this->createAdmin();
        $couple = $this->createCouple();
        $central = $this->createVendor('catering', 'kandy', 200000);
        $western = $this->createVendor('photography', 'colombo', 200000);

        $this->createBooking($couple, $central, [
            'total_amount' => 200000,
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
            'created_at' => Carbon::parse('2026-11-10 10:00:00'),
        ]);
        $this->createBooking($couple, $central, [
            'total_amount' => 300000,
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
            'created_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);
        $this->createBooking($couple, $western, [
            'total_amount' => 500000,
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
            'created_at' => Carbon::parse('2026-12-12 10:00:00'),
        ]);

        $service = app(AdminAnalyticsService::class);

        $all = $service->build();
        $allKpis = $this->kpisByKey($all);
        $this->assertSame('LKR 1.00M', $allKpis['booking_value']['value']);
        $this->assertNull($allKpis['booking_value']['pill']);

        $last30All = $service->build('30d');
        $last30AllKpis = $this->kpisByKey($last30All);
        $this->assertSame('LKR 800K', $last30AllKpis['booking_value']['value']);
        $this->assertSame('+300.0%', $last30AllKpis['booking_value']['pill']);

        $last30Central = $service->build('30d', 'central');
        $centralKpis = $this->kpisByKey($last30Central);
        $this->assertSame('30d', $last30Central['filters']['period']);
        $this->assertSame('central', $last30Central['filters']['province']);
        $this->assertSame('Last 30 Days', $last30Central['filters']['period_label']);
        $this->assertSame('Central Province', $last30Central['filters']['province_label']);
        $this->assertTrue($last30Central['filters']['is_filtered']);
        $this->assertSame('LKR 300K', $centralKpis['booking_value']['value']);
        $this->assertSame('+50.0%', $centralKpis['booking_value']['pill']);
        $this->assertCount(6, $last30Central['chart']['months']);
        // The trend chart shows the six-month window (Jul–Dec) for the selected
        // province, while KPI totals respect the 30-day period (Dec only).
        $this->assertSame(500000.0, (float) array_sum($last30Central['chart']['series']['booking_value']));
        $centralMatrix = collect($last30Central['matrix']['rows'])->keyBy('slug');
        $this->assertSame(1, $centralMatrix['catering']['vendors']);
        $this->assertSame(0, $centralMatrix['photography']['vendors']);

        $centralAll = $service->build('all', 'central');
        $this->assertSame('LKR 500K', $this->kpisByKey($centralAll)['booking_value']['value']);
        $this->assertCount(4, $centralAll['funnel']['stages']);
        $this->assertSame(
            ['Vendor Inquiries', 'Booking Requests', 'Deposit Paid', 'Confirmed by Vendor'],
            array_column($centralAll['funnel']['stages'], 'label')
        );
        $this->assertStringContainsString('Vendor inquiry-to-confirmation', $centralAll['funnel']['subtitle']);
        $this->assertSame(1, $centralAll['regions']['coverage']['district_count']);
        $this->assertSame(3, $centralAll['regions']['coverage']['total_districts']);
        $this->assertSame(1, $centralAll['regions']['coverage']['approved_vendors']);
        $this->assertSame('district', $centralAll['regions']['mode']);
        $this->assertSame('kandy', $centralAll['regions']['cards'][0]['key']);

        $last90 = $service->build('90d');
        $this->assertSame('LKR 1.00M', $this->kpisByKey($last90)['booking_value']['value']);
        $this->assertNull($this->kpisByKey($last90)['booking_value']['pill']);

        $response = $this->actingAs($admin)->get(route('admin.analytics', [
            'period' => '30d',
            'province' => 'central',
        ]))->assertOk();

        $response->assertSee('Last 30 Days');
        $response->assertSee('Central Province');
        $response->assertSee('+50.0%');
        $response->assertSee('LKR 300K');
        $response->assertSee('Reset');
        $response->assertSee('period=30d', false);
        $response->assertSee('province=central', false);
        $response->assertDontSee('PERIODS =');

        $invalid = $this->actingAs($admin)->get(route('admin.analytics', [
            'period' => 'bogus',
            'province' => 'mars',
            'sort' => 'nonsense',
            'dir' => 'sideways',
        ]))->assertOk();
        $invalid->assertSee('All Time');
        $invalid->assertSee('All Provinces');
    }

    public function test_newly_created_records_flow_into_analytics_and_rejected_bookings_are_excluded(): void
    {
        $admin = $this->createAdmin();
        $couple = $this->createCouple();
        $vendor = $this->createVendor('photography', 'colombo', 200000);

        $this->actingAs($admin)
            ->get(route('admin.analytics'))
            ->assertOk()
            ->assertSee('No active bookings in the recorded period');

        $confirmed = $this->createBooking($couple, $vendor, [
            'total_amount' => 400000,
            'deposit_amount' => 80000,
            'balance_amount' => 320000,
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
            'event_date' => now()->addDays(20)->toDateString(),
            'created_at' => Carbon::parse('2026-12-20 10:00:00'),
        ]);
        $this->createBooking($couple, $vendor, [
            'total_amount' => 500000,
            'status' => Booking::STATUS_REJECTED,
            'payment_status' => Booking::PAYMENT_UNPAID,
            'created_at' => Carbon::parse('2026-12-21 10:00:00'),
        ]);
        $this->recordDeposit($confirmed, $couple, 80000, Carbon::parse('2026-12-21 11:00:00'));
        $inquiry = $this->createInquiry($vendor, $couple, 'confirmed', Carbon::parse('2026-12-20 09:00:00'));
        $this->createPayout($vendor, 400000, Carbon::parse('2026-12-27 11:00:00'), VendorPayout::STATUS_SETTLED, $inquiry);

        $data = app(AdminAnalyticsService::class)->build();
        $kpis = $this->kpisByKey($data);

        $this->assertSame('LKR 400K', $kpis['booking_value']['value']);
        $this->assertSame('1 active booking · deposits cover 20.0% of value', $kpis['booking_value']['sub']);
        $this->assertSame('LKR 20K', $kpis['platform_fees']['value']);
        $this->assertSame('50.0%', $kpis['booking_rate']['value']);
        $this->assertSame('1 deposit-paid of 2 booking requests', $kpis['booking_rate']['sub']);
        $this->assertSame(400000.0, (float) $data['regions']['cards'][0]['value']);

        $response = $this->actingAs($admin)->get(route('admin.analytics'))->assertOk();
        $response->assertSee('LKR 400K');
        $response->assertSee('LKR 20K');
        $response->assertSee('1 active booking · deposits cover 20.0% of value');
        $response->assertSee('1 deposit-paid of 2 booking requests');
        $response->assertDontSee('LKR 500K');
        $response->assertDontSee('LKR 900K');
    }

    public function test_trend_chart_is_honest_without_data_growth_or_fabricated_forecasts(): void
    {
        $admin = $this->createAdmin();

        $empty = app(AdminAnalyticsService::class)->build('30d');
        $this->assertFalse($empty['chart']['has_data']);
        $this->assertCount(6, $empty['chart']['months']);
        $this->assertSame(array_fill(0, 6, 0.0), $empty['chart']['series']['booking_value']);
        $this->assertSame(array_fill(0, 6, 0.0), $empty['chart']['series']['vendor_payouts']);
        $this->assertSame(array_fill(0, 6, 0.0), $empty['chart']['series']['recorded_deposits']);

        $response = $this->actingAs($admin)->get(route('admin.analytics', ['period' => '30d']))->assertOk();
        $response->assertSee('No monthly activity in Jul 2026', false);
        $response->assertDontSee('<polyline', false);

        $couple = $this->createCouple();
        $vendor = $this->createVendor('photography', 'colombo', 250000);
        $this->createBooking($couple, $vendor, [
            'total_amount' => 250000,
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
            'created_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);

        $data = app(AdminAnalyticsService::class)->build('30d');
        $kpis = $this->kpisByKey($data);
        $this->assertTrue($data['chart']['has_data']);
        $this->assertNull($kpis['booking_value']['pill']);
        $this->assertSame(250000.0, (float) $data['chart']['series']['booking_value'][5]);
        $this->assertGreaterThanOrEqual(250000.0, (float) $data['chart']['max']);
        $this->assertCount(5, $data['chart']['ticks']);
        foreach ($data['chart']['series']['booking_value'] as $value) {
            $this->assertTrue(is_finite((float) $value));
            $this->assertGreaterThanOrEqual(0.0, (float) $value);
        }

        $response = $this->actingAs($admin)->get(route('admin.analytics', ['period' => '30d']))->assertOk();
        $response->assertSee('<polyline', false);
        $response->assertSee('no forecast series is shown');
        $response->assertDontSee('Projected');
        $response->assertDontSee('Forecast');
        $response->assertDontSee('+100.0%');
        $response->assertDontSee('+0.0%');
    }

    public function test_csv_export_is_filtered_formula_safe_and_audited(): void
    {
        $admin = $this->createAdmin();
        $couple = $this->createCouple();

        VendorCategory::clearCache();
        VendorCategory::create([
            'name' => '=SUM(1,2)',
            'slug' => 'formula-category',
            'classification' => 'portfolio',
            'description' => 'Custom category for CSV neutralisation coverage.',
            'icon' => 'shapes',
            'is_active' => true,
            'sort_order' => 999,
        ]);
        VendorCategory::clearCache();

        $vendor = $this->createVendor('formula-category', 'colombo', 125000);
        $this->createBooking($couple, $vendor, [
            'total_amount' => 125000,
            'deposit_amount' => 25000,
            'balance_amount' => 100000,
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
            'created_at' => Carbon::parse('2026-12-15 10:00:00'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.analytics.export', [
            'period' => '30d',
            'province' => 'western',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString(
            'attachment; filename=weddingsphere-analytics-30d-western-',
            (string) $response->headers->get('Content-Disposition')
        );

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        $lines = preg_split('/\r\n|\n|\r/', trim(substr($csv, 3))) ?: [];
        $header = str_getcsv($lines[0], ',', '"', '');
        $this->assertSame([
            'Period',
            'Province',
            'Category',
            'Booking Value (LKR)',
            'Booking Count',
            'Market Share (%)',
            'Active Vendors',
            'Average Booking Value (LKR)',
            'Platform Fees (LKR)',
            'Period Growth (%)',
            'Generated At (Asia/Colombo)',
        ], $header);

        $rows = [];
        foreach (array_slice($lines, 1) as $line) {
            if ($line === '') {
                continue;
            }
            $rows[] = str_getcsv($line, ',', '"', '');
        }

        $this->assertCount(23, $rows);

        $formulaRow = collect($rows)->firstWhere(2, "'=SUM(1,2)");
        $this->assertNotNull($formulaRow, 'Expected custom category row with formula-neutralised name.');
        $this->assertSame('Last 30 Days', $formulaRow[0]);
        $this->assertSame('Western Province', $formulaRow[1]);
        $this->assertSame('125000.00', $formulaRow[3]);
        $this->assertSame('1', $formulaRow[4]);
        $this->assertSame('100.0', $formulaRow[5]);
        $this->assertSame('1', $formulaRow[6]);
        $this->assertSame('125000.00', $formulaRow[7]);
        $this->assertSame('', $formulaRow[8]);
        $this->assertSame('', $formulaRow[9]);
        $this->assertNotSame('', $formulaRow[10]);

        $log = AuditLog::query()->where('action', 'analytics.exported')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('cfg', $log->domain);
        $this->assertSame('Analytics Category Matrix Export', $log->subject_label);
        $this->assertSame(23, $log->metadata['row_count']);
        $this->assertSame('30d', $log->metadata['period']);
        $this->assertSame('western', $log->metadata['province']);
        $this->assertSame('gmv', $log->metadata['sort']);
        $this->assertSame('desc', $log->metadata['dir']);
        $this->assertNull($log->metadata['district']);
        $this->assertSame($admin->id, $log->actor_id);
    }

    public function test_regions_expand_beyond_four_and_support_clickable_district_filtering(): void
    {
        $admin = $this->createAdmin();
        $couple = $this->createCouple();

        // Five distinct provinces -> all 5 cards returned, 4 shown initially with toggle button.
        foreach (['colombo', 'kandy', 'galle', 'jaffna', 'badulla'] as $index => $loc) {
            $vendor = $this->createVendor('photography', $loc, 100000 + ($index * 10000));
            $this->createBooking($couple, $vendor, [
                'total_amount' => 100000 + ($index * 50000),
                'status' => Booking::STATUS_CONFIRMED,
                'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
                'created_at' => Carbon::parse('2026-12-10 10:00:00'),
            ]);
        }

        // Extra district inside Western Province so district filtering can be verified.
        $gampaha = $this->createVendor('catering', 'gampaha', 120000);
        $this->createBooking($couple, $gampaha, [
            'total_amount' => 80000,
            'status' => Booking::STATUS_DEPOSIT_PAID,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
            'created_at' => Carbon::parse('2026-12-11 10:00:00'),
        ]);

        $allRegionsRes = $this->actingAs($admin)->get(route('admin.analytics', ['period' => '30d']))->assertOk();
        $this->assertCount(5, $allRegionsRes->viewData('regions')['cards']);
        $this->assertTrue($allRegionsRes->viewData('regions')['has_more']);
        $allRegionsRes->assertSee('View All Regions (5)');
        $allRegionsRes->assertSee('data-regions-toggle', false);
        $allRegionsRes->assertSee('Independent 6-Month Trend');

        // Clicking Western Province card -> filters to Western and shows Colombo + Gampaha district cards.
        $westernRes = $this->actingAs($admin)->get(route('admin.analytics', ['period' => '30d', 'province' => 'western']))->assertOk();
        $this->assertSame('district', $westernRes->viewData('regions')['mode']);
        $this->assertCount(2, $westernRes->viewData('regions')['cards']);

        // Selecting Gampaha district filters KPIs + CSV export + keeps clear-district link.
        $districtRes = $this->actingAs($admin)->get(route('admin.analytics', [
            'period' => '30d',
            'province' => 'western',
            'district' => 'gampaha',
        ]))->assertOk();
        $this->assertSame('gampaha', $districtRes->viewData('filters')['district']);
        $districtRes->assertSee('District: Gampaha');
        $districtRes->assertSee('LKR 80K');

        $csvRes = $this->actingAs($admin)->get(route('admin.analytics.export', [
            'period' => '30d',
            'province' => 'western',
            'district' => 'gampaha',
        ]))->assertOk();
        $this->assertStringContainsString('weddingsphere-analytics-30d-western-gampaha-', (string) $csvRes->headers->get('Content-Disposition'));
        $log = AuditLog::query()->where('action', 'analytics.exported')->latest('id')->firstOrFail();
        $this->assertSame('gampaha', $log->metadata['district']);
    }

    public function test_upcoming_event_respects_asia_colombo_calendar_date(): void
    {
        // 2026-12-29 20:00 UTC is 2026-12-30 01:30 Asia/Colombo.
        $this->travelTo(Carbon::parse('2026-12-29 20:00:00', 'UTC'));
        $couple = $this->createCouple();
        $vendor = $this->createVendor('photography', 'colombo', 100000);

        $this->createBooking($couple, $vendor, [
            'event_date' => '2026-12-29',
            'status' => Booking::STATUS_CONFIRMED,
            'total_amount' => 150000,
        ]);
        $this->createBooking($couple, $vendor, [
            'event_date' => '2026-12-30',
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'total_amount' => 220000,
        ]);

        $data = app(AdminAnalyticsService::class)->build();
        $this->assertNotNull($data['upcoming']);
        $this->assertSame('2026-12-30', $data['upcoming']['date_iso']);
        $this->assertSame(1, $data['upcoming']['booking_count']);
        $this->assertSame(220000.0, (float) $data['upcoming']['total_value']);
    }
}
