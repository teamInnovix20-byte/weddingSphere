<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Testing\TestResponse;
use App\Models\VendorPackage;
use App\Models\VendorUnavailableDate;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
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

    /**
     * Submit a booking request the only supported way: from the vendor
     * profile (Explore Vendors) while signed in as a couple.
     */
    private function submitBookingViaVendorProfile(User $couple, Vendor $vendor, VendorPackage $package, array $overrides = []): TestResponse
    {
        return $this->actingAs($couple)->post(route('vendors.inquire', $vendor), array_merge([
            'couple_name' => 'Nimali Perera',
            'email' => 'nimali@example.lk',
            'phone' => '+94 77 333 4444',
            'wedding_date' => now()->addMonths(4)->toDateString(),
            'event_venue' => 'Cinnamon Grand Colombo',
            'package_tier' => $package->name,
            'message' => 'We would like to request this package for our wedding celebration.',
        ], $overrides));
    }

    public function test_guests_are_redirected_to_login_for_booking_routes(): void
    {
        $this->get(route('workspace.bookings.index'))->assertRedirect(route('login'));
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

        // 1. Submit booking request from the vendor profile (Explore Vendors).
        // Signed-in couples create a real Booking, never a VendorInquiry, and
        // the server prices strictly from the DB package.
        $submitResponse = $this->submitBookingViaVendorProfile($couple, $vendor, $package, [
            'wedding_date' => $eventDate,
        ]);
        $submitResponse->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $submitResponse->assertRedirect(route('workspace.bookings.index', ['highlight' => $booking->reference_code]));
        $this->assertDatabaseCount('vendor_inquiries', 0);
        $this->assertSame(Booking::STATUS_PENDING_APPROVAL, $booking->status);
        $this->assertSame(Booking::PAYMENT_UNPAID, $booking->payment_status);
        $this->assertSame($couple->id, $booking->user_id);
        $this->assertSame($package->id, $booking->vendor_package_id);
        // Server-side math: package 200,000; deposit 20% = 40,000; balance = 160,000
        $this->assertSame('200000.00', number_format((float) $booking->total_amount, 2, '.', ''));
        $this->assertSame('40000.00', number_format((float) $booking->deposit_amount, 2, '.', ''));
        $this->assertSame('160000.00', number_format((float) $booking->balance_amount, 2, '.', ''));

        // The new request is visible in the couple's My Bookings list
        $this->actingAs($couple)
            ->get(route('workspace.bookings.index'))
            ->assertOk()
            ->assertSee($booking->reference_code)
            ->assertSee('Pending Approval')
            ->assertSee('Explore Vendors')
            ->assertDontSee('New Booking Request');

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

        // 3. Vendor sees request on dashboard and bookings page, then accepts
        $this->actingAs($vendorOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee($booking->reference_code)
            ->assertSee('Booking Requests');

        $this->actingAs($vendorOwner)
            ->get(route('vendor.bookings'))
            ->assertOk()
            ->assertSee($booking->reference_code)
            ->assertSee('Accept Booking');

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
        $this->assertSame('40000.00', number_format((float) $payment->amount, 2, '.', ''));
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

        $this->submitBookingViaVendorProfile($alice, $vendor, $package, [
            'couple_name' => 'Alice',
            'email' => 'alice@example.lk',
            'phone' => '+94 77 555 6666',
            'wedding_date' => now()->addMonths(3)->toDateString(),
            'event_venue' => 'Galle Face Hotel',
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

        $this->submitBookingViaVendorProfile($alice, $vendor, $package, [
            'wedding_date' => $blockedDate,
        ])->assertSessionHasErrors('wedding_date');
    }

    public function test_dashboard_booking_request_routes_are_removed(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);

        $this->actingAs($couple)->get('/workspace/bookings/request')->assertNotFound();
        $this->actingAs($couple)->post('/workspace/bookings')->assertStatus(405);

        $this->actingAs($couple)
            ->get(route('workspace.bookings.index'))
            ->assertOk()
            ->assertDontSee('New Booking Request')
            ->assertSee(route('vendors.explore'), false);
    }

    public function test_verified_review_requires_eligible_booking_and_is_saved_once(): void
    {
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Nimali & Kasun']);
        $otherCouple = User::factory()->create(['role' => 'couple']);
        [$vendorOwner, $vendor, $package] = $this->createVendorWithPackage();

        $this->submitBookingViaVendorProfile($couple, $vendor, $package)->assertRedirect();
        $booking = Booking::query()->firstOrFail();

        // No review form for a merely pending booking
        $this->actingAs($couple)
            ->get(route('workspace.bookings.review'))
            ->assertOk()
            ->assertSee('No bookings eligible for review yet');

        $this->actingAs($couple)
            ->get(route('workspace.bookings.review', ['ref' => $booking->reference_code]))
            ->assertOk()
            ->assertSee('not eligible for a review');

        $this->actingAs($couple)
            ->post(route('workspace.bookings.review.store'), [
                'reference_code' => $booking->reference_code,
                'rating' => 5,
                'title' => 'Wonderful team',
                'body' => 'They were punctual, kind and delivered beautiful work for our day.',
                'certify' => '1',
            ])
            ->assertRedirect(route('workspace.bookings.index'))
            ->assertSessionHasErrors('booking');

        // Accept + pay deposit to make the booking review-eligible
        $this->actingAs($vendorOwner)
            ->patch(route('vendor.booking-requests.accept', $booking))
            ->assertRedirect();

        $this->actingAs($couple)
            ->post(route('workspace.bookings.deposit.store', $booking), [
                'method' => 'bank_transfer',
                'payer_name' => 'Nimali Perera',
                'payer_email' => 'nimali@example.lk',
                'payer_phone' => '+94 77 333 4444',
                'terms_accepted' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($couple)
            ->get(route('workspace.bookings.review', ['ref' => $booking->reference_code]))
            ->assertOk()
            ->assertSee($booking->vendor_name_snapshot)
            ->assertSee($booking->reference_code)
            ->assertDontSee('Claire');

        $this->actingAs($couple)
            ->post(route('workspace.bookings.review.store'), [
                'reference_code' => $booking->reference_code,
                'rating' => 5,
                'title' => 'Wonderful team',
                'body' => 'They were punctual, kind and delivered beautiful work for our day.',
                'certify' => '1',
            ])
            ->assertRedirect(route('workspace.bookings.index', ['highlight' => $booking->reference_code]));

        $this->assertDatabaseHas('vendor_reviews', [
            'vendor_id' => $vendor->id,
            'user_id' => $couple->id,
            'title' => 'Wonderful team',
            'is_verified' => 1,
        ]);

        // A second review for the same vendor is blocked, for owner and others alike
        $this->actingAs($couple)
            ->post(route('workspace.bookings.review.store'), [
                'reference_code' => $booking->reference_code,
                'rating' => 4,
                'title' => 'Second attempt',
                'body' => 'Trying to submit a duplicate review for the same vendor.',
                'certify' => '1',
            ])
            ->assertSessionHasErrors('booking');

        $this->actingAs($otherCouple)
            ->post(route('workspace.bookings.review.store'), [
                'reference_code' => $booking->reference_code,
                'rating' => 4,
                'title' => 'Not my booking',
                'body' => 'Trying to review a booking owned by another couple.',
                'certify' => '1',
            ])
            ->assertRedirect(route('workspace.bookings.index'))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('vendor_reviews', 1);
    }

    public function test_vendor_booking_requests_page_tabs_counts_and_confirm_flow(): void
    {
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Nimali & Kasun']);
        [$vendorOwner, $vendor, $package] = $this->createVendorWithPackage();

        $makeBooking = function (int $months) use ($couple, $vendor, $package): Booking {
            $this->submitBookingViaVendorProfile($couple, $vendor, $package, [
                'wedding_date' => now()->addMonths($months)->toDateString(),
            ])->assertRedirect();

            return Booking::query()->latest('id')->firstOrFail();
        };

        $pending = $makeBooking(2);
        $accepted = $makeBooking(3);
        $toConfirm = $makeBooking(4);
        $rejected = $makeBooking(5);
        $cancelled = $makeBooking(6);

        // Accept -> deposit -> vendor confirm for one booking
        $this->actingAs($vendorOwner)->patch(route('vendor.booking-requests.accept', $accepted))->assertRedirect(route('vendor.bookings').'#vendor-booking-requests');
        $this->actingAs($vendorOwner)->patch(route('vendor.booking-requests.accept', $toConfirm))->assertRedirect();
        $this->actingAs($couple)->post(route('workspace.bookings.deposit.store', $toConfirm), [
            'method' => 'bank_transfer',
            'payer_name' => 'Nimali Perera',
            'payer_email' => 'nimali@example.lk',
            'payer_phone' => '+94 77 333 4444',
            'terms_accepted' => '1',
        ])->assertRedirect();
        $toConfirm->refresh();
        $this->assertSame(Booking::STATUS_DEPOSIT_PAID, $toConfirm->status);

        // Deposit-paid booking appears under Pending with Confirm Booking
        $pendingPage = $this->actingAs($vendorOwner)
            ->get(route('vendor.bookings', ['status' => 'pending']))
            ->assertOk()
            ->assertDontSee('Incoming Booking Inquiries');
        $pendingSection = Str::between($pendingPage->getContent(), 'id="vendor-booking-requests"', '</section>');
        $this->assertStringContainsString('All (5)', $pendingSection);
        $this->assertStringContainsString('Pending (5)', $pendingSection);
        $this->assertStringContainsString('Confirmed (0)', $pendingSection);
        $this->assertStringContainsString('Declined (0)', $pendingSection);
        $this->assertStringContainsString($toConfirm->reference_code, $pendingSection);
        $this->assertStringContainsString('Confirm Booking', $pendingSection);
        $this->assertStringContainsString($pending->reference_code, $pendingSection);

        $this->actingAs($vendorOwner)
            ->patch(route('vendor.booking-requests.confirm', $toConfirm))
            ->assertRedirect(route('vendor.bookings').'#vendor-booking-requests');
        $toConfirm->refresh();
        $this->assertSame(Booking::STATUS_CONFIRMED, $toConfirm->status);

        // Reject one (reason required) and cancel one as the couple
        $this->actingAs($vendorOwner)->patch(route('vendor.booking-requests.reject', $rejected), [
            'rejection_reason' => 'Already committed elsewhere that week.',
        ])->assertRedirect();
        $this->actingAs($couple)->delete(route('workspace.bookings.cancel', $cancelled))->assertRedirect();

        // Confirmed tab
        $confirmedPage = $this->actingAs($vendorOwner)
            ->get(route('vendor.bookings', ['status' => 'confirmed']))
            ->assertOk();
        $confirmedSection = Str::between($confirmedPage->getContent(), 'id="vendor-booking-requests"', '</section>');
        $this->assertStringContainsString('Pending (2)', $confirmedSection);
        $this->assertStringContainsString('Confirmed (1)', $confirmedSection);
        $this->assertStringContainsString('Declined (2)', $confirmedSection);
        $this->assertStringContainsString($toConfirm->reference_code, $confirmedSection);
        $this->assertStringNotContainsString($pending->reference_code, $confirmedSection);
        $this->assertStringNotContainsString('Confirm Booking', $confirmedSection);

        // Declined tab (rejected + cancelled) shows the rejection reason
        $declinedPage = $this->actingAs($vendorOwner)
            ->get(route('vendor.bookings', ['status' => 'declined']))
            ->assertOk();
        $declinedSection = Str::between($declinedPage->getContent(), 'id="vendor-booking-requests"', '</section>');
        $this->assertStringContainsString($rejected->reference_code, $declinedSection);
        $this->assertStringContainsString('Already committed elsewhere that week.', $declinedSection);
        $this->assertStringContainsString($cancelled->reference_code, $declinedSection);
        $this->assertStringNotContainsString($pending->reference_code, $declinedSection);

        // All tab + invalid status falls back to all
        $allPage = $this->actingAs($vendorOwner)
            ->get(route('vendor.bookings', ['status' => 'bogus']))
            ->assertOk();
        $allSection = Str::between($allPage->getContent(), 'id="vendor-booking-requests"', '</section>');
        $this->assertStringContainsString('All (5)', $allSection);
        $this->assertStringContainsString($pending->reference_code, $allSection);
        $this->assertStringContainsString($toConfirm->reference_code, $allSection);

        // Dashboard no longer shows Incoming Booking Inquiries
        $this->actingAs($vendorOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertDontSee('Incoming Booking Inquiries')
            ->assertSee('Booking Requests');
    }
}
