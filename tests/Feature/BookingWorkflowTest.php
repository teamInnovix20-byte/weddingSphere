<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPackage;
use App\Models\VendorUnavailableDate;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createVendorWithPackage(array $vendorOverrides = [], array $packageOverrides = []): array
    {
        $owner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Royal Lens Studio',
            'slug' => 'royal-lens-'.uniqid(),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'island_wide' => true,
            'description' => 'Poruwa and gala photography.',
            'starting_price' => 100000,
            'price_note' => 'Full day',
            'contact_phone' => '+94 77 111 2222',
            'contact_email' => 'vendor@example.lk',
            'rating' => 4.9,
            'reviews_count' => 12,
            'verification_status' => 'approved',
        ], $vendorOverrides));

        $package = VendorPackage::create(array_merge([
            'vendor_id' => $vendor->id,
            'name' => 'Signature Photography',
            'price' => 200000,
            'short_summary' => 'Full-day coverage.',
            'pricing_unit' => 'per_day',
            'advance_amount' => 40000,
            'deliverables' => ['Edited gallery'],
            'is_active' => true,
            'sort_order' => 1,
        ], $packageOverrides));

        return [$owner, $vendor, $package];
    }

    public function test_guests_are_redirected_to_login_for_booking_routes(): void
    {
        $this->get(route('workspace.bookings.index'))->assertRedirect(route('login'));
        $this->get(route('workspace.bookings.request'))->assertRedirect(route('login'));
        $this->get(route('workspace.bookings.checkout'))->assertRedirect(route('login'));
        $this->get(route('workspace.bookings.payment-success'))->assertRedirect(route('login'));
        $this->get(route('workspace.bookings.invoices'))->assertRedirect(route('login'));
    }

    public function test_full_booking_lifecycle_accept_pay_confirm_invoice_and_duplicate_protection(): void
    {
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Nimali & Kasun']);
        Wedding::create([
            'user_id' => $couple->id,
            'title' => 'Nimali & Kasun Wedding',
            'bride_name' => 'Nimali',
            'groom_name' => 'Kasun',
            'wedding_date' => now()->addMonths(4)->toDateString(),
            'venue_name' => 'Cinnamon Grand Colombo',
            'total_budget' => 3000000,
            'currency' => 'LKR',
        ]);
        [$vendorOwner, $vendor, $package] = $this->createVendorWithPackage();
        $eventDate = now()->addMonths(4)->toDateString();

        // 1. Submit booking request (tampered client totals must be ignored)
        $this->actingAs($couple)->post(route('workspace.bookings.store'), [
            'vendor_id' => $vendor->id,
            'vendor_package_id' => $package->id,
            'event_date' => $eventDate,
            'event_name' => 'Poruwa Ceremony',
            'venue_name' => 'Cinnamon Grand Colombo',
            'guest_count' => 220,
            'customer_name' => 'Nimali Perera',
            'customer_email' => 'nimali@example.lk',
            'customer_phone' => '+94 77 333 4444',
            'addons' => ['extra-hour'], // +25,000
            'total_amount' => 1, // ignored!
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame(Booking::STATUS_PENDING_APPROVAL, $booking->status);
        $this->assertSame(Booking::PAYMENT_UNPAID, $booking->payment_status);
        // Server-side math: 200,000 + 25,000 = 225,000; deposit 20% = 45,000; balance = 180,000
        $this->assertSame('225000.00', number_format((float) $booking->total_amount, 2, '.', ''));
        $this->assertSame('45000.00', number_format((float) $booking->deposit_amount, 2, '.', ''));
        $this->assertSame('180000.00', number_format((float) $booking->balance_amount, 2, '.', ''));

        // 2. Payment blocked while pending approval
        $this->actingAs($couple)
            ->get(route('workspace.bookings.checkout', ['ref' => $booking->reference_code]))
            ->assertOk()
            ->assertSee('Waiting for Vendor Approval');

        $this->actingAs($couple)
            ->post(route('workspace.bookings.deposit.store', $booking), [
                'method' => 'bank_transfer',
                'payer_name' => 'Nimali Perera',
                'payer_email' => 'nimali@example.lk',
                'payer_phone' => '+94 77 333 4444',
                'terms_accepted' => '1',
            ])
            ->assertRedirect(route('workspace.bookings.checkout', ['ref' => $booking->reference_code]))
            ->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('booking_payments', 0);

        // 3. Vendor sees request on dashboard and accepts
        $this->actingAs($vendorOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee($booking->reference_code);

        $this->actingAs($vendorOwner)
            ->patch(route('vendor.booking-requests.accept', $booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_ACCEPTED, $booking->status);
        $this->assertTrue($booking->hasUnreadDecisionNotice());

        // 4. Couple pays deposit once
        $payResponse = $this->actingAs($couple)
            ->post(route('workspace.bookings.deposit.store', $booking), [
                'method' => 'bank_transfer',
                'payer_name' => 'Nimali Perera',
                'payer_email' => 'nimali@example.lk',
                'payer_phone' => '+94 77 333 4444',
                'payer_reference' => 'CEFT-9001',
                'terms_accepted' => '1',
            ]);

        $payment = BookingPayment::query()->firstOrFail();
        $payResponse->assertRedirect(route('workspace.bookings.payment-success', [
            'ref' => $booking->reference_code,
            'txn' => $payment->transaction_reference,
        ]));
        $this->assertSame('45000.00', number_format((float) $payment->amount, 2, '.', ''));
        $this->assertStringStartsWith('WS-TXN-', $payment->transaction_reference);
        $this->assertStringStartsWith('WS-INV-', $payment->invoice_number);

        // 5. Duplicate deposit attempt is blocked
        $this->actingAs($couple)
            ->post(route('workspace.bookings.deposit.store', $booking), [
                'method' => 'card_demo',
                'payer_name' => 'Nimali Perera',
                'payer_email' => 'nimali@example.lk',
                'payer_phone' => '+94 77 333 4444',
                'terms_accepted' => '1',
            ])
            ->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('booking_payments', 1);

        // 6. Confirmation page is read-only and guarded against wrong txn
        $this->actingAs($couple)
            ->get(route('workspace.bookings.payment-success', [
                'ref' => $booking->reference_code,
                'txn' => $payment->transaction_reference,
            ]))
            ->assertOk()
            ->assertSee($payment->transaction_reference);

        $this->actingAs($couple)
            ->get(route('workspace.bookings.payment-success', [
                'ref' => $booking->reference_code,
                'txn' => 'WS-TXN-FAKE',
            ]))
            ->assertOk()
            ->assertSee('Payment Record Not Found');

        // 7. Vendor confirms booking -> locks date on calendar
        $this->actingAs($vendorOwner)
            ->patch(route('vendor.booking-requests.confirm', $booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->status);
        $this->assertDatabaseHas('vendor_unavailable_dates', [
            'vendor_id' => $vendor->id,
            'reason' => 'Confirmed booking ('.$booking->reference_code.')',
        ]);

        // 8. Invoice & print views work and CSV export contains record
        $this->actingAs($couple)
            ->get(route('workspace.bookings.invoices', ['ref' => $booking->reference_code]))
            ->assertOk()
            ->assertSee($payment->invoice_number);

        $this->actingAs($couple)
            ->get(route('workspace.bookings.invoices.print', $payment))
            ->assertOk()
            ->assertSee($payment->invoice_number)
            ->assertSee('Core workflow record');

        $csv = $this->actingAs($couple)
            ->get(route('workspace.bookings.invoices.export'))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString($payment->invoice_number, $csv);
    }

    public function test_vendor_rejection_requires_reason_and_blocks_payment_and_cross_user_access(): void
    {
        $alice = User::factory()->create(['role' => 'couple']);
        $bob = User::factory()->create(['role' => 'couple']);
        [$vendorOwner, $vendor, $package] = $this->createVendorWithPackage();
        [$otherVendorOwner] = $this->createVendorWithPackage(['business_name' => 'Other Vendor']);

        $this->actingAs($alice)->post(route('workspace.bookings.store'), [
            'vendor_id' => $vendor->id,
            'vendor_package_id' => $package->id,
            'event_date' => now()->addMonths(3)->toDateString(),
            'event_name' => 'Homecoming',
            'venue_name' => 'Galle Face Hotel',
            'customer_name' => 'Alice',
            'customer_email' => 'alice@example.lk',
            'customer_phone' => '+94 77 555 6666',
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();

        // Cross-user couple and cross-vendor access blocked
        $this->actingAs($bob)->get(route('workspace.bookings.show', $booking))->assertForbidden();
        $this->actingAs($otherVendorOwner)->patch(route('vendor.booking-requests.accept', $booking))->assertForbidden();

        // Rejection without reason fails validation
        $this->actingAs($vendorOwner)
            ->patch(route('vendor.booking-requests.reject', $booking), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        // Rejection with valid reason persists and blocks payment
        $this->actingAs($vendorOwner)
            ->patch(route('vendor.booking-requests.reject', $booking), [
                'rejection_reason' => 'Already committed to an overseas wedding that week.',
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_REJECTED, $booking->status);
        $this->actingAs($alice)
            ->get(route('workspace.bookings.checkout', ['ref' => $booking->reference_code]))
            ->assertOk()
            ->assertSee('Already committed to an overseas wedding that week.');

        // Blocked date prevents creating a new request
        $blockedDate = now()->addMonths(5)->toDateString();
        VendorUnavailableDate::create([
            'vendor_id' => $vendor->id,
            'date' => $blockedDate,
            'reason' => 'Already booked',
        ]);

        $this->actingAs($alice)->post(route('workspace.bookings.store'), [
            'vendor_id' => $vendor->id,
            'vendor_package_id' => $package->id,
            'event_date' => $blockedDate,
            'event_name' => 'Reception',
            'venue_name' => 'Colombo',
            'customer_name' => 'Alice',
            'customer_email' => 'alice@example.lk',
            'customer_phone' => '+94 77 555 6666',
        ])->assertSessionHasErrors('event_date');
    }
}
