<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorInquiry;
use App\Models\VendorPayout;
use App\Services\AdminAnalyticsService;
use Database\Seeders\AnalyticsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AnalyticsDemoSeederTest extends TestCase
{
    use RefreshDatabase;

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

    private function createBaselineCouple(): User
    {
        return User::factory()->create([
            'name' => 'Existing Couple',
            'email' => 'existing.couple@example.lk',
            'role' => 'couple',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-11-01 09:00:00'),
        ]);
    }

    private function createBaselineVendor(): Vendor
    {
        $owner = User::factory()->create([
            'name' => 'Existing Vendor Owner',
            'email' => 'existing.vendor@example.lk',
            'role' => 'vendor',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ]);

        return Vendor::create([
            'user_id' => $owner->id,
            'business_name' => 'Existing Approved Studio',
            'slug' => 'existing-approved-studio',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'island_wide' => false,
            'description' => 'Pre-existing vendor that must stay untouched.',
            'starting_price' => 180000,
            'price_note' => 'Base package',
            'contact_phone' => '+94 77 123 4567',
            'contact_email' => 'existing.vendor@example.lk',
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'activated_at' => now(),
        ]);
    }

    private function createExistingBooking(User $couple, Vendor $vendor): Booking
    {
        $booking = Booking::create([
            'reference_code' => 'WS-EXISTING-0001',
            'user_id' => $couple->id,
            'wedding_id' => null,
            'vendor_id' => $vendor->id,
            'vendor_package_id' => null,
            'vendor_name_snapshot' => $vendor->business_name,
            'vendor_category_snapshot' => VendorCategory::labelFor($vendor->category),
            'package_name_snapshot' => 'Existing Package',
            'package_price_snapshot' => 123456,
            'addons' => [],
            'event_date' => '2027-02-14',
            'event_name' => 'Existing Ceremony',
            'event_time' => '09:00 AM',
            'venue_name' => 'Existing Venue',
            'guest_count' => 100,
            'customer_name' => $couple->name,
            'customer_email' => $couple->email,
            'customer_phone' => '+94 77 123 4567',
            'notes' => 'Must not be modified by AnalyticsDemoSeeder.',
            'addons_total' => 0,
            'total_amount' => 123456,
            'deposit_amount' => 24691.20,
            'balance_amount' => 98764.80,
            'currency' => 'LKR',
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
        ]);

        $booking->forceFill([
            'created_at' => Carbon::parse('2026-12-05 10:00:00'),
            'updated_at' => Carbon::parse('2026-12-05 10:00:00'),
        ])->saveQuietly();

        return $booking;
    }

    /**
     * @return array<string, int>
     */
    private function tableCounts(): array
    {
        return [
            'users' => User::query()->count(),
            'vendors' => Vendor::query()->count(),
            'bookings' => Booking::query()->count(),
            'payments' => BookingPayment::query()->count(),
            'inquiries' => VendorInquiry::query()->count(),
            'payouts' => VendorPayout::query()->count(),
        ];
    }

    public function test_seeder_is_additive_repeatable_traceable_and_financially_consistent(): void
    {
        $couple = $this->createBaselineCouple();
        $vendor = $this->createBaselineVendor();
        $existingBooking = $this->createExistingBooking($couple, $vendor);
        $existingAttributes = $existingBooking->fresh()->getAttributes();

        $before = $this->tableCounts();

        $this->seed(AnalyticsDemoSeeder::class);

        $after = $this->tableCounts();
        $this->assertSame($before['users'], $after['users']);
        $this->assertSame($before['vendors'], $after['vendors']);
        $this->assertSame($before['bookings'] + 14, $after['bookings']);
        $this->assertSame($before['payments'] + 9, $after['payments']);
        $this->assertSame($before['inquiries'] + 14, $after['inquiries']);
        $this->assertSame($before['payouts'] + 6, $after['payouts']);

        $this->assertSame($existingAttributes, $existingBooking->fresh()->getAttributes());

        $demoBookings = Booking::query()
            ->where('reference_code', 'like', AnalyticsDemoSeeder::REF_PREFIX.'BK-%')
            ->orderBy('reference_code')
            ->get();
        $this->assertCount(14, $demoBookings);
        $this->assertSame(
            array_map(
                static fn (int $n): string => AnalyticsDemoSeeder::REF_PREFIX.'BK-'.sprintf('%02d', $n),
                range(1, 14)
            ),
            $demoBookings->pluck('reference_code')->all()
        );

        $bookingByRef = $demoBookings->keyBy('reference_code');

        foreach ($demoBookings as $booking) {
            $this->assertStringContainsString(AnalyticsDemoSeeder::BATCH, (string) $booking->notes);
            $this->assertGreaterThan(0, (float) $booking->total_amount);
            $this->assertSame(
                round((float) $booking->total_amount * 0.20, 2),
                round((float) $booking->deposit_amount, 2)
            );
            $this->assertSame(
                round((float) $booking->total_amount - (float) $booking->deposit_amount, 2),
                round((float) $booking->balance_amount, 2)
            );
            $this->assertContains($booking->status, [
                Booking::STATUS_PENDING_APPROVAL,
                Booking::STATUS_ACCEPTED,
                Booking::STATUS_REJECTED,
                Booking::STATUS_DEPOSIT_PAID,
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_CANCELLED,
            ]);
            $this->assertTrue($booking->created_at->lte(now()));
        }

        $this->assertSame(14, VendorInquiry::query()
            ->where('reference_code', 'like', AnalyticsDemoSeeder::REF_PREFIX.'INQ-%')
            ->count());

        $payments = BookingPayment::query()
            ->where('transaction_reference', 'like', AnalyticsDemoSeeder::REF_PREFIX.'TXN-%')
            ->with('booking')
            ->orderBy('transaction_reference')
            ->get();
        $this->assertCount(9, $payments);

        foreach ($payments as $payment) {
            $booking = $payment->booking;
            $this->assertNotNull($booking);
            $this->assertStringStartsWith(AnalyticsDemoSeeder::REF_PREFIX.'BK-', $booking->reference_code);
            $this->assertSame(BookingPayment::TYPE_DEPOSIT, $payment->payment_type);
            $this->assertSame(BookingPayment::STATUS_RECORDED, $payment->status);
            $this->assertSame(round((float) $booking->deposit_amount, 2), round((float) $payment->amount, 2));
            $this->assertSame(Booking::PAYMENT_DEPOSIT_PAID, $booking->payment_status);
            $this->assertContains($booking->status, [Booking::STATUS_CONFIRMED, Booking::STATUS_DEPOSIT_PAID]);
            $this->assertTrue($payment->paid_at->lte(now()));
            $this->assertStringContainsString(AnalyticsDemoSeeder::REF_PREFIX.'INV-', $payment->invoice_number);
        }

        $inquiries = VendorInquiry::query()
            ->where('reference_code', 'like', AnalyticsDemoSeeder::REF_PREFIX.'INQ-%')
            ->orderBy('reference_code')
            ->get();
        $this->assertCount(14, $inquiries);
        foreach ($inquiries as $inquiry) {
            $this->assertStringContainsString(AnalyticsDemoSeeder::BATCH, (string) $inquiry->message);
            $this->assertContains($inquiry->status, ['new', 'confirmed', 'declined']);
            $this->assertTrue($inquiry->created_at->lte(now()));
        }

        $payouts = VendorPayout::query()
            ->where('payout_reference', 'like', AnalyticsDemoSeeder::REF_PREFIX.'PAY-%')
            ->orderBy('payout_reference')
            ->get();
        $this->assertCount(6, $payouts);

        foreach ($payouts as $payout) {
            $this->assertStringContainsString(AnalyticsDemoSeeder::BATCH, (string) $payout->notes);
            $this->assertSame(VendorPayout::STATUS_SETTLED, $payout->status);
            $this->assertNotNull($payout->transferred_at);
            $this->assertTrue($payout->transferred_at->lte(now()));

            $gross = round((float) $payout->gross_amount, 2);
            $fee = round((float) $payout->platform_fee, 2);
            $net = round((float) $payout->net_amount, 2);
            $this->assertSame(round($gross * 0.05, 2), $fee);
            $this->assertSame(round($gross - $fee, 2), $net);

            $inquiry = VendorInquiry::query()->find($payout->vendor_inquiry_id);
            $this->assertNotNull($inquiry);
            $this->assertStringStartsWith(AnalyticsDemoSeeder::REF_PREFIX.'INQ-', $inquiry->reference_code);
            $this->assertSame('confirmed', $inquiry->status);
            $this->assertSame(VendorInquiry::ESCROW_RELEASED, $inquiry->escrow_status);
            $this->assertSame($gross, round((float) $inquiry->package_price, 2));

            $seq = substr($payout->payout_reference, -2);
            $booking = $bookingByRef[AnalyticsDemoSeeder::REF_PREFIX.'BK-'.$seq] ?? null;
            $this->assertNotNull($booking);
            $this->assertSame(Booking::STATUS_CONFIRMED, $booking->status);
            $this->assertSame($gross, round((float) $booking->total_amount, 2));
        }

        $activeDemoCount = $demoBookings
            ->whereNotIn('status', [Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED])
            ->count();
        $this->assertSame(12, $activeDemoCount);

        $service = app(AdminAnalyticsService::class);
        $analytics = $service->build();
        $this->assertTrue($analytics['chart']['has_data']);
        $this->assertCount(22, $analytics['matrix']['rows']);
        $this->assertNotEmpty($analytics['regions']['cards']);
        $this->assertSame(5, count($analytics['funnel']['stages']));
        $this->assertGreaterThan(123456.0, (float) collect($analytics['matrix']['rows'])->sum('value'));

        $snapshotCounts = $this->tableCounts();
        $snapshotAttributes = $demoBookings->first()->fresh()->getAttributes();

        $this->seed(AnalyticsDemoSeeder::class);

        $this->assertSame($snapshotCounts, $this->tableCounts());
        $this->assertSame($snapshotAttributes, $demoBookings->first()->fresh()->getAttributes());
        $this->assertSame(1, Booking::query()->where('reference_code', 'WS-EXISTING-0001')->count());
        $this->assertSame(14, Booking::query()
            ->where('reference_code', 'like', AnalyticsDemoSeeder::REF_PREFIX.'BK-%')
            ->count());
    }

    public function test_seeder_bootstraps_traceable_fallback_accounts_and_vendors_when_database_is_empty(): void
    {
        $this->seed(AnalyticsDemoSeeder::class);

        $couple = User::query()->where('email', 'analytics.demo.couple@weddingsphere.lk')->first();
        $vendorOwner = User::query()->where('email', 'analytics.demo.vendor@weddingsphere.lk')->first();

        $this->assertNotNull($couple);
        $this->assertSame('couple', $couple->role);
        $this->assertNotNull($vendorOwner);
        $this->assertSame('vendor', $vendorOwner->role);

        $this->assertSame(4, Vendor::query()->where('user_id', $vendorOwner->id)->count());
        $this->assertSame(4, Vendor::query()->approved()->count());
        $this->assertSame(14, Booking::query()->where('reference_code', 'like', AnalyticsDemoSeeder::REF_PREFIX.'BK-%')->count());
        $this->assertSame(9, BookingPayment::query()->where('transaction_reference', 'like', AnalyticsDemoSeeder::REF_PREFIX.'TXN-%')->count());
        $this->assertSame(14, VendorInquiry::query()->where('reference_code', 'like', AnalyticsDemoSeeder::REF_PREFIX.'INQ-%')->count());
        $this->assertSame(6, VendorPayout::query()->where('payout_reference', 'like', AnalyticsDemoSeeder::REF_PREFIX.'PAY-%')->count());

        $counts = $this->tableCounts();
        $this->seed(AnalyticsDemoSeeder::class);
        $this->assertSame($counts, $this->tableCounts());

        $analytics = app(AdminAnalyticsService::class)->build();
        $this->assertTrue($analytics['chart']['has_data']);
        $this->assertCount(22, $analytics['matrix']['rows']);
        $this->assertCount(4, $analytics['regions']['cards']);
        $this->assertSame(4, $analytics['regions']['coverage']['district_count']);
        $this->assertSame(4, $analytics['regions']['coverage']['approved_vendors']);
    }
}
