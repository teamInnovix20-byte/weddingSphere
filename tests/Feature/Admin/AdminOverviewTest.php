<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\BookingOversight;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorPayout;
use App\Models\Wedding;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOverviewTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Overview Admin',
            'role' => 'admin',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $vendorOverrides
     * @param  array<string, mixed>  $bookingOverrides
     * @return array{0: User, 1: Vendor, 2: Booking}
     */
    private function createBooking(array $vendorOverrides = [], array $bookingOverrides = []): array
    {
        static $seq = 1;
        $num = $seq++;

        $couple = User::factory()->create([
            'name' => 'Couple User '.$num,
            'role' => 'couple',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ]);

        $wedding = Wedding::create([
            'user_id' => $couple->id,
            'title' => 'Wedding '.$num,
            'bride_name' => 'Bride '.$num,
            'groom_name' => 'Groom '.$num,
            'wedding_date' => now()->addDays(60)->toDateString(),
            'venue_name' => 'Cinnamon Grand',
            'total_budget' => 2500000,
            'currency' => 'LKR',
        ]);

        $vendorOwner = User::factory()->create([
            'name' => 'Vendor Owner '.$num,
            'role' => 'vendor',
        ]);

        $vendor = Vendor::create(array_merge([
            'user_id' => $vendorOwner->id,
            'business_name' => 'Studio '.$num,
            'slug' => 'studio-'.$num.'-'.uniqid(),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'island_wide' => true,
            'description' => 'Wedding photography services.',
            'starting_price' => 150000,
            'price_note' => 'Full day',
            'contact_phone' => '+94 77 000 0000',
            'contact_email' => 'vendor'.$num.'@example.lk',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ], $vendorOverrides));

        $total = (float) ($bookingOverrides['total_amount'] ?? 200000);
        $deposit = (float) ($bookingOverrides['deposit_amount'] ?? round($total * 0.20, 2));
        $balance = (float) ($bookingOverrides['balance_amount'] ?? round($total - $deposit, 2));
        $createdAt = $bookingOverrides['created_at'] ?? null;
        unset($bookingOverrides['created_at']);

        $booking = Booking::create(array_merge([
            'reference_code' => sprintf('WS-BK-OV-%04d', $num),
            'user_id' => $couple->id,
            'wedding_id' => $wedding->id,
            'vendor_id' => $vendor->id,
            'vendor_name_snapshot' => $vendor->business_name,
            'vendor_category_snapshot' => 'Photography',
            'package_name_snapshot' => 'Signature Package',
            'package_price_snapshot' => $total,
            'addons' => [],
            'event_date' => now()->addDays(45)->toDateString(),
            'event_name' => 'Poruwa Ceremony',
            'event_time' => '09:15 AM',
            'venue_name' => 'Galle Face Hotel',
            'guest_count' => 200,
            'customer_name' => 'Couple Customer '.$num,
            'customer_email' => $couple->email,
            'customer_phone' => '+94 77 123 4567',
            'notes' => 'Setup note.',
            'addons_total' => 0,
            'total_amount' => $total,
            'deposit_amount' => $deposit,
            'balance_amount' => $balance,
            'currency' => 'LKR',
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
        ], $bookingOverrides));

        if ($createdAt !== null) {
            $booking->forceFill(['created_at' => $createdAt])->save();
        }

        return [$couple, $vendor, $booking];
    }

    private function recordDeposit(Booking $booking, User $couple, float $amount, mixed $paidAt = null): BookingPayment
    {
        static $pSeq = 1;
        $num = $pSeq++;

        return BookingPayment::create([
            'booking_id' => $booking->id,
            'user_id' => $couple->id,
            'transaction_reference' => sprintf('WS-TXN-OV-%04d', $num),
            'invoice_number' => sprintf('WS-INV-OV-%04d', $num),
            'payment_type' => BookingPayment::TYPE_DEPOSIT,
            'method' => 'bank_transfer',
            'amount' => $amount,
            'currency' => 'LKR',
            'payer_name' => $couple->name,
            'payer_email' => $couple->email,
            'payer_phone' => '+94 77 111 2222',
            'payer_city' => 'Colombo',
            'payer_reference' => 'BANK-REF-'.$num,
            'status' => BookingPayment::STATUS_RECORDED,
            'terms_accepted_at' => $paidAt ?? now(),
            'paid_at' => $paidAt ?? now(),
        ]);
    }

    public function test_overview_enforces_admin_authorization(): void
    {
        $asyncHeaders = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'];

        $this->get(route('admin.overview'))->assertRedirect(route('login'));
        $this->withHeaders($asyncHeaders)->get(route('admin.overview'))->assertRedirect(route('login'));

        $couple = User::factory()->create(['role' => 'couple']);
        $this->actingAs($couple)->get(route('admin.overview'))->assertForbidden();
        $this->actingAs($couple)->withHeaders($asyncHeaders)->get(route('admin.overview'))->assertForbidden();

        $vendor = User::factory()->create(['role' => 'vendor']);
        $this->actingAs($vendor)->get(route('admin.overview'))->assertForbidden();
        $this->actingAs($vendor)->withHeaders($asyncHeaders)->get(route('admin.overview'))->assertForbidden();

        $suspendedAdmin = $this->createAdmin(['account_status' => User::ACCOUNT_STATUS_SUSPENDED]);
        $this->actingAs($suspendedAdmin)->get(route('admin.overview'))->assertRedirect(route('login'));
        $this->actingAs($suspendedAdmin)->withHeaders($asyncHeaders)->get(route('admin.overview'))->assertRedirect(route('login'));

        $activeAdmin = $this->createAdmin();
        $this->actingAs($activeAdmin)->get(route('admin.overview'))->assertOk();
        $this->actingAs($activeAdmin)
            ->withHeaders($asyncHeaders)
            ->get(route('admin.overview'))
            ->assertOk()
            ->assertSee('data-admin-async', false);
    }

    public function test_empty_database_renders_honest_zero_states_without_sample_strings(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.overview'));
        $response->assertOk();

        $html = $response->getContent();

        $response->assertSee('LKR 0.00 recorded deposits (0 payments)', false);
        $response->assertSee('All clear', false);
        $response->assertSee('no pending priority alerts', false);
        $response->assertSee('No bookings recorded yet.');
        $response->assertSee('Showing 0 bookings');
        $response->assertSee('0 Pending Review');
        $response->assertSee('No applications awaiting review');
        $response->assertSee('No active booking market data for this period');
        $response->assertSee('No admin activity recorded yet.');
        $response->assertSee('Database: Reachable');
        $response->assertSee('No Live Gateway');
        $response->assertSee('Configured (Not Verified)');
        $response->assertSee('Export All Bookings (CSV)');
        $response->assertDontSee('Pause Payments');
        $response->assertDontSee('Pause Payments (Unavailable)');
        $response->assertSee(route('admin.bookings.export'), false);

        foreach ([
            'Dr. L. Alwis',
            '14,820',
            'WS-BK-9104',
            'REV-482',
            '4.2TB',
            '99.98%',
            'LKR 84.65M',
            'PERIODS =',
            'BOOKINGS =',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html, "Unexpected static/forbidden string found: {$forbidden}");
        }

        $this->assertStringContainsString('data-admin-async', $html);
    }

    public function test_kpis_aggregate_real_records_and_keep_deposits_separate_from_booking_value(): void
    {
        $admin = $this->createAdmin();

        // 2 couples created in current period, 0 in previous period (delta must be null / hidden)
        User::factory()->create(['role' => 'couple', 'account_status' => User::ACCOUNT_STATUS_ACTIVE, 'created_at' => now()->subDays(5)]);
        User::factory()->create(['role' => 'couple', 'account_status' => User::ACCOUNT_STATUS_SUSPENDED, 'created_at' => now()->subDays(10)]);

        // Vendors: 1 public approved+active, 1 approved but not_ready, 1 pending
        $vendorOwnerA = User::factory()->create(['role' => 'vendor']);
        $vendorOwnerB = User::factory()->create(['role' => 'vendor']);
        $vendorOwnerC = User::factory()->create(['role' => 'vendor']);
        Vendor::factory()->create(['user_id' => $vendorOwnerA->id, 'vendor_type' => 'portfolio', 'verification_status' => 'approved', 'activation_status' => 'active']);
        $vendorB = Vendor::factory()->create(['user_id' => $vendorOwnerB->id, 'vendor_type' => 'service', 'verification_status' => 'approved', 'activation_status' => 'not_ready']);
        // Approved vendor with an application row stays non-public until explicitly activated.
        VendorApplication::factory()->create([
            'vendor_id' => $vendorB->id,
            'user_id' => $vendorOwnerB->id,
            'status' => 'approved',
            'record_origin' => 'live',
        ]);
        Vendor::factory()->create(['user_id' => $vendorOwnerC->id, 'vendor_type' => 'rental', 'verification_status' => 'pending', 'activation_status' => 'not_ready']);

        // Bookings: 2 active (300,000 + 200,000 = 500,000), 1 cancelled (excluded), 1 rejected (excluded)
        [$c1, , $activeBooking] = $this->createBooking([], [
            'status' => Booking::STATUS_CONFIRMED,
            'total_amount' => 300000,
            'deposit_amount' => 60000,
            'balance_amount' => 240000,
        ]);
        $this->createBooking([], [
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'total_amount' => 200000,
        ]);
        $this->createBooking([], [
            'status' => Booking::STATUS_CANCELLED,
            'total_amount' => 900000,
        ]);
        $this->createBooking([], [
            'status' => Booking::STATUS_REJECTED,
            'total_amount' => 400000,
        ]);
        $this->recordDeposit($activeBooking, $c1, 60000);

        // createBooking also created 4 couples (6 total couples: 5 active, 1 suspended; 3 total active+inactive+extra vendors = 7)
        $response = $this->actingAs($admin)->get(route('admin.overview'));
        $response->assertOk();

        $kpis = $response->viewData('kpis');

        $this->assertSame(6, $kpis['couples']['value']);
        $this->assertSame(5, $kpis['couples']['active_all']);
        $this->assertNull($kpis['couples']['delta']);

        $this->assertSame(7, $kpis['vendors']['value']);
        $this->assertSame(5, $kpis['vendors']['public']);
        $this->assertSame(1, $kpis['vendors']['pending']);
        $this->assertSame(5, $kpis['vendors']['portfolio']);
        $this->assertSame(1, $kpis['vendors']['service']);
        $this->assertSame(1, $kpis['vendors']['rental']);

        $this->assertSame(2, $kpis['bookings']['value']);
        $this->assertSame(1, $kpis['bookings']['confirmed']);
        $this->assertSame(1, $kpis['bookings']['pending']);
        $this->assertSame(0, $kpis['bookings']['flagged']);

        $this->assertSame(500000.0, $kpis['booking_value']['value']);
        $this->assertSame(60000.0, $kpis['booking_value']['deposits_total']);
        $this->assertSame(1, $kpis['booking_value']['deposits_count']);

        $response->assertSee('LKR 60,000.00 recorded deposits (1)');
        $response->assertSee('Deposit: LKR 60,000.00');
    }

    public function test_period_filter_computes_growth_delta_and_normalizes_invalid_values(): void
    {
        $admin = $this->createAdmin();

        // 2 couples in previous 30d window (30..59 days ago), 3 in current 30d window -> +50.0%
        User::factory()->count(2)->create(['role' => 'couple', 'created_at' => now()->subDays(40)]);
        User::factory()->count(3)->create(['role' => 'couple', 'created_at' => now()->subDays(5)]);

        [$bookingCouple1] = $this->createBooking([], ['total_amount' => 150000, 'created_at' => now()->subDays(5)]);
        [$bookingCouple2] = $this->createBooking([], ['total_amount' => 450000, 'created_at' => now()->subDays(120)]);
        $bookingCouple1->forceFill(['created_at' => now()->subDays(120)])->save();
        $bookingCouple2->forceFill(['created_at' => now()->subDays(120)])->save();

        $res30 = $this->actingAs($admin)->get(route('admin.overview', ['period' => '30d']));
        $res30->assertOk();
        $this->assertSame('30d', $res30->viewData('period'));
        $this->assertSame(50.0, $res30->viewData('kpis')['couples']['delta']);
        $this->assertSame(150000.0, $res30->viewData('kpis')['booking_value']['value']);
        $res30->assertSee('+50.0%');

        $resInvalid = $this->actingAs($admin)->get(route('admin.overview', ['period' => 'bogus']));
        $resInvalid->assertOk();
        $this->assertSame('all', $resInvalid->viewData('period'));
        $this->assertSame(600000.0, $resInvalid->viewData('kpis')['booking_value']['value']);
    }

    public function test_recent_bookings_status_filter_and_pagination_preserve_query_parameters(): void
    {
        $admin = $this->createAdmin();

        for ($i = 0; $i < 7; $i++) {
            $this->createBooking([], [
                'status' => $i === 0 ? Booking::STATUS_CONFIRMED : Booking::STATUS_PENDING_APPROVAL,
                'created_at' => now()->subMinutes($i),
            ]);
        }

        $page1 = $this->actingAs($admin)->get(route('admin.overview', ['period' => '90d']));
        $page1->assertOk();
        $this->assertCount(6, $page1->viewData('recentBookings')->items());
        $this->assertSame(7, $page1->viewData('recentBookings')->total());
        $page1->assertSee('period=90d', false);

        $page2 = $this->actingAs($admin)->get(route('admin.overview', ['period' => '90d', 'page' => 2]));
        $page2->assertOk();
        $this->assertCount(1, $page2->viewData('recentBookings')->items());

        $filtered = $this->actingAs($admin)->get(route('admin.overview', ['booking_status' => Booking::STATUS_CONFIRMED]));
        $filtered->assertOk();
        $this->assertSame(1, $filtered->viewData('recentBookings')->total());
    }

    public function test_priority_alerts_reflect_flagged_bookings_applications_and_processing_payouts(): void
    {
        $admin = $this->createAdmin();

        [, $vendor, $booking] = $this->createBooking();
        BookingOversight::create([
            'booking_id' => $booking->id,
            'is_flagged' => true,
            'flag_category' => 'payment_issue',
            'flag_reason' => 'Reference check needed.',
            'flagged_by' => $admin->id,
            'flagged_at' => now()->subMinutes(10),
        ]);

        VendorApplication::factory()->create([
            'status' => 'pending',
            'record_origin' => 'live',
            'business_name' => 'Kandy Florals',
        ]);

        VendorPayout::create([
            'vendor_id' => $vendor->id,
            'payout_reference' => 'PO-OV-0001',
            'couple_name' => 'Test Couple',
            'gross_amount' => 100000,
            'platform_fee' => 10000,
            'net_amount' => 90000,
            'bank_name' => 'Commercial Bank',
            'account_mask' => '****1234',
            'status' => VendorPayout::STATUS_PROCESSING,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.overview'));
        $response->assertOk();

        $alerts = $response->viewData('alerts');
        $this->assertCount(3, $alerts);
        $this->assertSame('High', $alerts[0]['priority']);
        $this->assertSame('Medium', $alerts[1]['priority']);
        $this->assertSame('Low', $alerts[2]['priority']);

        $response->assertSee('Flagged bookings require oversight review');
        $response->assertSee('Vendor applications awaiting action');
        $response->assertSee('Vendor payouts pending settlement recording');
        $response->assertSee('Flagged');
        $response->assertDontSee('Vendor review needs moderation');
    }

    public function test_verification_queue_shows_only_actionable_apps_with_demo_badge_and_no_inline_decisions(): void
    {
        $admin = $this->createAdmin();

        $demoApp = VendorApplication::factory()->create([
            'status' => 'pending',
            'record_origin' => 'application_demo',
            'demo_key' => 'demo-ov-1',
            'business_name' => 'Demo Heritage Studio',
        ]);
        VendorApplication::factory()->create([
            'status' => 'documents_requested',
            'record_origin' => 'live',
            'business_name' => 'Live Docs Studio',
        ]);
        VendorApplication::factory()->create([
            'status' => 'approved',
            'record_origin' => 'live',
            'business_name' => 'Already Approved Studio',
        ]);
        VendorApplication::factory()->create([
            'status' => 'rejected',
            'record_origin' => 'live',
            'business_name' => 'Already Rejected Studio',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.overview'));
        $response->assertOk();

        $this->assertSame(2, $response->viewData('pendingApplicationsTotal'));
        $response->assertSee('2 Pending Review');
        $response->assertSee('Demo Heritage Studio');
        $response->assertSee('Live Docs Studio');
        $response->assertSee('Demo');
        $response->assertSee(route('admin.vendor-applications.show', $demoApp->id), false);
        $response->assertDontSee('Already Approved Studio');
        $response->assertDontSee('Already Rejected Studio');
        $response->assertDontSee('data-approve', false);
        $response->assertDontSee('data-reject', false);
    }

    public function test_market_overview_and_recent_activity_display_real_records_safely(): void
    {
        $admin = $this->createAdmin();

        $this->createBooking(
            ['location' => 'kandy'],
            [
                'vendor_category_snapshot' => 'Photography',
                'total_amount' => 300000,
                'status' => Booking::STATUS_CONFIRMED,
            ],
        );
        $this->createBooking(
            ['location' => 'galle'],
            [
                'vendor_category_snapshot' => 'Catering',
                'total_amount' => 100000,
                'status' => Booking::STATUS_PENDING_APPROVAL,
            ],
        );
        $this->createBooking(
            ['location' => 'colombo'],
            [
                'vendor_category_snapshot' => 'Venues',
                'total_amount' => 999000,
                'status' => Booking::STATUS_CANCELLED,
            ],
        );

        app(AuditLogger::class)->record([
            'domain' => 'ven',
            'severity' => 'info',
            'actor_name' => 'System',
            'action' => 'vendor.demo_seeded',
            'title' => 'Seeded sample vendor record',
            'subject_type' => Vendor::class,
            'subject_label' => 'Demo Artisan',
            'metadata' => ['demo_batch' => 'audit-demo-v1', 'internal_secret' => 'MUST_NOT_LEAK'],
        ], null);

        $response = $this->actingAs($admin)->get(route('admin.overview'));
        $response->assertOk();

        $market = $response->viewData('market');
        $this->assertSame(400000.0, $market['total_value']);
        $this->assertSame('Photography', $market['categories'][0]['label']);
        $this->assertSame(75.0, $market['categories'][0]['share']);
        $this->assertSame('Kandy', $market['regions'][0]['label']);
        $this->assertSame(75.0, $market['regions'][0]['share']);

        $response->assertSee('Photography');
        $response->assertSee('Catering');
        $response->assertSee('Kandy');
        $response->assertSee('Galle');
        $response->assertDontSee('Venues');

        $response->assertSee('System');
        $response->assertSee('Seeded sample vendor record');
        $response->assertSee('Demo Artisan');
        $response->assertSee('Demo');
        $response->assertDontSee('MUST_NOT_LEAK');
        $response->assertDontSee('audit-demo-v1');
    }

    public function test_header_displays_dynamic_year_and_supported_controls_without_pause_button(): void
    {
        $admin = $this->createAdmin();

        $this->travelTo(now()->setYear(2031)->setMonth(6)->setDay(15));
        try {
            $response = $this->actingAs($admin)->get(route('admin.overview'));
            $response->assertOk();

            $this->assertSame(2031, $response->viewData('currentYear'));
            $response->assertSee('Live 2031');
            $response->assertSee('Database: Reachable');
            $response->assertSee('All Time');
            $response->assertSee('Export All Bookings (CSV)');
            $response->assertSee(route('admin.bookings.export'), false);
            $response->assertDontSee('Pause Payments');
            $response->assertSee('data-admin-async', false);
        } finally {
            $this->travelBack();
        }
    }

    public function test_async_period_status_and_pagination_requests_preserve_filters_and_exclude_ordinary_links(): void
    {
        $admin = $this->createAdmin();

        for ($i = 0; $i < 7; $i++) {
            $this->createBooking(
                ['location' => $i === 0 ? 'kandy' : 'colombo'],
                [
                    'status' => $i === 0 ? Booking::STATUS_CONFIRMED : Booking::STATUS_PENDING_APPROVAL,
                    'total_amount' => $i === 0 ? 300000 : 100000,
                    'created_at' => now()->subDays($i === 6 ? 120 : 2)->subMinutes($i),
                ],
            );
        }

        $headers = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'];

        // Async period filter updates period-sensitive server data and preserves booking_status.
        $periodRes = $this->actingAs($admin)
            ->withHeaders($headers)
            ->get(route('admin.overview', ['period' => '30d', 'booking_status' => Booking::STATUS_PENDING_APPROVAL]))
            ->assertOk();

        $this->assertSame('30d', $periodRes->viewData('period'));
        $this->assertSame(Booking::STATUS_PENDING_APPROVAL, $periodRes->viewData('bookingStatus'));
        $periodRes->assertSee('data-async-region="kpis"', false);
        $periodRes->assertSee('data-async-region="market"', false);
        $periodRes->assertSee('data-async-region="bookings-table"', false);
        $periodRes->assertSee('Last 30 Days');
        $periodRes->assertSee('800,000.00');
        $periodRes->assertSee('booking_status='.Booking::STATUS_PENDING_APPROVAL, false);
        $periodRes->assertSee('period=30d', false);

        // Async booking status filter updates booking records and preserves period.
        $statusRes = $this->actingAs($admin)
            ->withHeaders($headers)
            ->get(route('admin.overview', ['period' => '30d', 'booking_status' => Booking::STATUS_CONFIRMED]))
            ->assertOk();

        $this->assertSame('30d', $statusRes->viewData('period'));
        $this->assertSame(Booking::STATUS_CONFIRMED, $statusRes->viewData('bookingStatus'));
        $this->assertSame(1, $statusRes->viewData('recentBookings')->total());
        $this->assertSame(1, $statusRes->viewData('recentBookings')->currentPage());
        $statusRes->assertSee('WS-BK-OV-');
        $statusRes->assertSee('matching bookings');
        $statusRes->assertSee('data-async-region="bookings-table"', false);
        $statusRes->assertSee('period=30d', false);

        // Async pagination preserves period and returns page 2 of 6-per-page results.
        $page2Res = $this->actingAs($admin)
            ->withHeaders($headers)
            ->get(route('admin.overview', ['period' => '30d', 'page' => 2]))
            ->assertOk();

        $this->assertSame('30d', $page2Res->viewData('period'));
        $this->assertSame(6, $page2Res->viewData('recentBookings')->perPage());
        $this->assertCount(1, $page2Res->viewData('recentBookings')->items());
        $this->assertSame(2, $page2Res->viewData('recentBookings')->currentPage());
        $page2Res->assertSee('period=30d', false);

        // Invalid filter values still normalize safely on async requests.
        $invalidRes = $this->actingAs($admin)
            ->withHeaders($headers)
            ->get(route('admin.overview', ['period' => 'invalid', 'booking_status' => 'unknown']))
            ->assertOk();

        $this->assertSame('all', $invalidRes->viewData('period'));
        $this->assertSame('all', $invalidRes->viewData('bookingStatus'));

        // Ordinary navigation & export links must stay outside async link containers/hooks.
        $html = $page2Res->getContent();
        $this->assertStringContainsString('<noscript>', $html);

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $asyncRoot = $xpath->query('//*[@data-admin-async]')->item(0);
        $this->assertNotNull($asyncRoot);

        $normalLinksChecked = 0;
        foreach ($xpath->query('.//a[@href]', $asyncRoot) as $link) {
            $href = $link->getAttribute('href');
            if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, 'javascript:')) {
                continue;
            }

            $path = parse_url($href, PHP_URL_PATH);
            if ($path === null || rtrim($path, '/') === '/admin/overview') {
                continue;
            }

            $normalLinksChecked++;
            $this->assertFalse($link->hasAttribute('data-async-link'), 'Ordinary link opted into data-async-link: '.$href);
            $this->assertSame(
                0,
                $xpath->query('ancestor::*[@data-async-links]', $link)->length,
                'Ordinary link was placed inside data-async-links: '.$href,
            );
        }

        $this->assertGreaterThanOrEqual(5, $normalLinksChecked);
        $this->assertStringContainsString(route('admin.bookings.export'), $html);
        $this->assertStringContainsString(route('admin.bookings'), $html);
        $this->assertStringContainsString(route('admin.payments'), $html);
        $this->assertStringContainsString(route('admin.audit'), $html);

        // Unauthorized async requests remain blocked.
        auth()->logout();
        $this->withHeaders($headers)
            ->get(route('admin.overview', ['period' => '30d']))
            ->assertRedirect(route('login'));
    }

    public function test_async_booking_pagination_preserves_filters_and_empty_and_invalid_pages_are_honest(): void
    {
        $admin = $this->createAdmin();
        $headers = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'];

        $confirmedBookings = [];
        for ($i = 0; $i < 7; $i++) {
            [, , $booking] = $this->createBooking([], [
                'status' => Booking::STATUS_CONFIRMED,
                'total_amount' => 150000,
                'created_at' => now()->subDays(2)->subMinutes($i),
            ]);
            $confirmedBookings[] = $booking;
        }

        $this->createBooking([], [
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'created_at' => now()->subDays(2),
        ]);

        $page2 = $this->actingAs($admin)
            ->withHeaders($headers)
            ->get(route('admin.overview', [
                'period' => '30d',
                'booking_status' => Booking::STATUS_CONFIRMED,
                'page' => 2,
            ]))
            ->assertOk();

        $paginator = $page2->viewData('recentBookings');
        $this->assertSame('30d', $page2->viewData('period'));
        $this->assertSame(Booking::STATUS_CONFIRMED, $page2->viewData('bookingStatus'));
        $this->assertSame(6, $paginator->perPage());
        $this->assertSame(2, $paginator->currentPage());
        $this->assertCount(1, $paginator->items());
        $page2->assertSee($confirmedBookings[6]->reference_code);
        $page2->assertDontSee($confirmedBookings[0]->reference_code);
        $page2->assertSee('period=30d', false);
        $page2->assertSee('booking_status='.Booking::STATUS_CONFIRMED, false);

        // Filter links preserve the other active filter and drop page so status changes return to page 1.
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($page2->getContent());
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $filterMenu = $xpath->query('//*[@id="filterMenu"]')->item(0);
        $this->assertNotNull($filterMenu);
        $filterLinksChecked = 0;
        foreach ($xpath->query('.//a[@href]', $filterMenu) as $link) {
            parse_str((string) parse_url($link->getAttribute('href'), PHP_URL_QUERY), $params);
            $this->assertArrayNotHasKey('page', $params);
            $this->assertSame('30d', $params['period'] ?? null);
            $filterLinksChecked++;
        }
        $this->assertGreaterThan(0, $filterLinksChecked);

        $periodMenu = $xpath->query('//*[@id="periodMenu"]')->item(0);
        $this->assertNotNull($periodMenu);
        $periodLinksChecked = 0;
        foreach ($xpath->query('.//a[@href]', $periodMenu) as $link) {
            parse_str((string) parse_url($link->getAttribute('href'), PHP_URL_QUERY), $params);
            $this->assertArrayNotHasKey('page', $params);
            $this->assertSame(Booking::STATUS_CONFIRMED, $params['booking_status'] ?? null);
            $periodLinksChecked++;
        }
        $this->assertGreaterThan(0, $periodLinksChecked);

        // Empty status results remain honest on async requests.
        $empty = $this->actingAs($admin)
            ->withHeaders($headers)
            ->get(route('admin.overview', ['period' => '30d', 'booking_status' => 'flagged']))
            ->assertOk();

        $this->assertSame(0, $empty->viewData('recentBookings')->total());
        $empty->assertSee('No bookings match this status filter.');
        $empty->assertSee('Showing 0 bookings');
        $empty->assertSee('data-async-region="bookings-table"', false);

        // Invalid page values safely normalize to page 1 with six records per page.
        $invalidPage = $this->actingAs($admin)
            ->withHeaders($headers)
            ->get(route('admin.overview', ['page' => 'not-a-page']))
            ->assertOk();

        $this->assertSame(1, $invalidPage->viewData('recentBookings')->currentPage());
        $this->assertSame(6, $invalidPage->viewData('recentBookings')->perPage());
        $this->assertCount(6, $invalidPage->viewData('recentBookings')->items());
    }
}
