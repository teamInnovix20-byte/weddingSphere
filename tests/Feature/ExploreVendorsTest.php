<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorReview;
use App\Models\VendorUnavailableDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExploreVendorsTest extends TestCase
{
    use RefreshDatabase;

    private function createVendor(array $overrides = []): Vendor
    {
        $owner = User::factory()->create(['role' => 'vendor']);

        return Vendor::create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Test Studio '.uniqid(),
            'slug' => 'test-studio-'.uniqid(),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'island_wide' => false,
            'description' => 'Editorial wedding photography and candid coverage.',
            'starting_price' => 120000,
            'price_note' => 'Full-day package',
            'highlights' => ['Drone shots', 'Online gallery'],
            'specialties' => ['Kandyan Poruwa', 'Drone Cinema'],
            'contact_phone' => '+94 77 123 4567',
            'contact_email' => 'studio@example.lk',
            'rating' => 4.85,
            'reviews_count' => 40,
            'verification_status' => 'approved',
            'is_featured' => false,
        ], $overrides));
    }

    public function test_empty_database_shows_no_demo_vendors_and_renders_empty_state(): void
    {
        $response = $this->get(route('vendors.explore'));

        $response->assertOk();
        $response->assertSee('0 Verified Vendors');
        $response->assertSee('No vendors match your filters');
        $response->assertDontSee('Golden Moments Photography');
        $response->assertDontSee('Shenali &amp; Dinuka', false);
    }

    public function test_directory_shows_only_approved_vendors(): void
    {
        $this->createVendor(['business_name' => 'Approved Lens Studio', 'verification_status' => 'approved']);
        $this->createVendor(['business_name' => 'Pending Secret Studio', 'verification_status' => 'pending']);

        $response = $this->get(route('vendors.explore'));

        $response->assertOk();
        $response->assertSee('Approved Lens Studio');
        $response->assertDontSee('Pending Secret Studio');
        $response->assertSee('1 Verified Vendor');
    }

    public function test_search_category_location_budget_rating_and_specialty_filters(): void
    {
        $this->createVendor([
            'business_name' => 'Kandy Royal Poruwa Films',
            'category' => 'photography',
            'location' => 'kandy',
            'island_wide' => false,
            'starting_price' => 95000,
            'rating' => 4.92,
            'specialties' => ['Kandyan Poruwa', 'Aerial Drone'],
        ]);

        $this->createVendor([
            'business_name' => 'Colombo Islandwide Cinema',
            'category' => 'photography',
            'location' => 'colombo',
            'island_wide' => true,
            'starting_price' => 180000,
            'rating' => 4.70,
            'specialties' => ['Fine Art'],
        ]);

        $this->createVendor([
            'business_name' => 'Galle Fort Grand Hall',
            'category' => 'wedding-halls',
            'location' => 'galle',
            'island_wide' => false,
            'starting_price' => 650000,
            'rating' => 4.95,
            'specialties' => ['Sunset Courtyard'],
        ]);

        // Keyword search
        $this->get(route('vendors.explore', ['q' => 'Poruwa']))
            ->assertOk()
            ->assertSee('Kandy Royal Poruwa Films')
            ->assertDontSee('Galle Fort Grand Hall');

        // Category alias support (venues -> wedding-halls)
        $this->get(route('vendors.explore', ['category' => 'venues']))
            ->assertOk()
            ->assertSee('Galle Fort Grand Hall')
            ->assertDontSee('Kandy Royal Poruwa Films');

        // Location filter includes island-wide vendors
        $this->get(route('vendors.explore', ['location' => 'kandy']))
            ->assertOk()
            ->assertSee('Kandy Royal Poruwa Films')
            ->assertSee('Colombo Islandwide Cinema')
            ->assertDontSee('Galle Fort Grand Hall');

        // Max budget filter
        $this->get(route('vendors.explore', ['max_budget' => 100000]))
            ->assertOk()
            ->assertSee('Kandy Royal Poruwa Films')
            ->assertDontSee('Colombo Islandwide Cinema')
            ->assertDontSee('Galle Fort Grand Hall');

        // 4.8+ Top rated filter
        $this->get(route('vendors.explore', ['top_rated' => '1']))
            ->assertOk()
            ->assertSee('Kandy Royal Poruwa Films')
            ->assertSee('Galle Fort Grand Hall')
            ->assertDontSee('Colombo Islandwide Cinema');

        // Specialty filter
        $this->get(route('vendors.explore', ['specialty' => 'Sunset Courtyard']))
            ->assertOk()
            ->assertSee('Galle Fort Grand Hall')
            ->assertDontSee('Kandy Royal Poruwa Films');
    }

    public function test_date_availability_filter_excludes_booked_vendors(): void
    {
        $openVendor = $this->createVendor(['business_name' => 'Open Date Studio']);
        $bookedVendor = $this->createVendor(['business_name' => 'Booked Date Studio']);

        VendorUnavailableDate::create([
            'vendor_id' => $bookedVendor->id,
            'date' => '2027-02-14',
            'reason' => 'Confirmed booking',
        ]);

        $response = $this->get(route('vendors.explore', [
            'date' => '2027-02-14',
            'available_only' => '1',
        ]));

        $response->assertOk();
        $response->assertSee($openVendor->business_name);
        $response->assertDontSee($bookedVendor->business_name);
    }

    public function test_sort_by_price_ascending_and_descending(): void
    {
        $cheap = $this->createVendor(['business_name' => 'Budget Florist', 'starting_price' => 50000]);
        $expensive = $this->createVendor(['business_name' => 'Luxury Estate', 'starting_price' => 800000]);

        $this->get(route('vendors.explore', ['sort' => 'price-asc']))
            ->assertOk()
            ->assertSeeInOrder([$cheap->business_name, $expensive->business_name]);

        $this->get(route('vendors.explore', ['sort' => 'price-desc']))
            ->assertOk()
            ->assertSeeInOrder([$expensive->business_name, $cheap->business_name]);
    }

    public function test_authenticated_user_can_save_and_filter_saved_shortlist(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $savedVendor = $this->createVendor(['business_name' => 'Saved Dream Studio']);
        $otherVendor = $this->createVendor(['business_name' => 'Other Studio']);

        $this->actingAs($couple)
            ->postJson(route('vendors.save.toggle', $savedVendor))
            ->assertOk()
            ->assertJson([
                'saved' => true,
                'count' => 1,
                'vendor_id' => $savedVendor->id,
            ]);

        $this->assertDatabaseHas('saved_vendors', [
            'user_id' => $couple->id,
            'vendor_id' => $savedVendor->id,
        ]);

        $this->actingAs($couple)
            ->get(route('vendors.explore', ['saved_only' => '1']))
            ->assertOk()
            ->assertSee('Saved Dream Studio')
            ->assertDontSee($otherVendor->business_name);
    }

    public function test_compare_and_show_and_inquiry_endpoints(): void
    {
        $v1 = $this->createVendor(['business_name' => 'Alpha Studio', 'starting_price' => 90000]);
        $v2 = $this->createVendor(['business_name' => 'Beta Studio', 'starting_price' => 140000]);

        // Compare endpoint
        $this->getJson(route('vendors.compare', ['ids' => "{$v1->id},{$v2->id}"]))
            ->assertOk()
            ->assertJsonCount(2, 'vendors')
            ->assertJsonPath('vendors.0.name', 'Alpha Studio')
            ->assertJsonPath('vendors.1.name', 'Beta Studio');

        // Show JSON endpoint
        $this->getJson(route('vendors.show', $v1))
            ->assertOk()
            ->assertJsonPath('name', 'Alpha Studio')
            ->assertJsonCount(3, 'packages');

        // Booking persistence endpoint (signed-in couples only)
        $couple = User::factory()->create(['role' => 'couple']);
        $weddingDate = now()->addMonths(4)->toDateString();
        $expectedSignaturePrice = (int) (round((90000 * 1.45) / 5000) * 5000);
        $expectedDeposit = (int) round($expectedSignaturePrice * 0.20);

        $inquiryResponse = $this->actingAs($couple)->postJson(route('vendors.inquire', $v1), [
            'couple_name' => 'Nimali & Kasun',
            'email' => 'nimali@example.lk',
            'phone' => '+94 77 555 8899',
            'wedding_date' => $weddingDate,
            'event_venue' => 'Cinnamon Grand Colombo',
            'package_tier' => 'Signature',
            'message' => 'We would love to check your availability for our Colombo Poruwa ceremony.',
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('package_tier', 'Signature')
            ->assertJsonPath('package_name', 'Signature Photography Package')
            ->assertJsonPath('package_price', $expectedSignaturePrice)
            ->assertJsonPath('deposit_amount', $expectedDeposit);

        $refCode = $inquiryResponse->json('reference_code');
        $this->assertNotEmpty($refCode);
        $this->assertStringStartsWith('WS-BK-', $refCode);

        $this->assertDatabaseHas('bookings', [
            'vendor_id' => $v1->id,
            'user_id' => $couple->id,
            'reference_code' => $refCode,
            'customer_name' => 'Nimali & Kasun',
            'customer_email' => 'nimali@example.lk',
            'venue_name' => 'Cinnamon Grand Colombo',
            'package_name_snapshot' => 'Signature Photography Package',
            'total_amount' => $expectedSignaturePrice,
            'deposit_amount' => $expectedDeposit,
            'status' => Booking::STATUS_PENDING_APPROVAL,
        ]);
        $this->assertDatabaseCount('vendor_inquiries', 0);

        // Reloading the vendor profile page displays the persisted booking from the database
        $this->get(route('vendors.show', $v1))
            ->assertOk()
            ->assertSee('Your Recent Requests')
            ->assertSee($refCode)
            ->assertSee('Signature Photography Package');
    }

    public function test_signed_in_couple_profile_request_creates_booking_seen_by_vendor_and_couple(): void
    {
        $vendor = $this->createVendor([
            'business_name' => 'Royal Heritage Cinema',
            'starting_price' => 100000,
        ]);
        $owner = User::findOrFail($vendor->user_id);
        $otherVendorUser = User::factory()->create(['role' => 'vendor']);
        $couple = User::factory()->create(['role' => 'couple']);

        $weddingDate = now()->addMonths(5)->toDateString();

        // Signed-in couple submits from the vendor profile: a real Booking is
        // created (not a VendorInquiry) priced from the synthetic Complete tier.
        $response = $this->actingAs($couple)
            ->post(route('vendors.inquire', $vendor), [
                'couple_name' => 'Dilshan & Tharushi',
                'email' => 'dilshan@example.lk',
                'phone' => '+94 71 222 3344',
                'wedding_date' => $weddingDate,
                'event_venue' => 'Shangri-La Colombo',
                'package_tier' => 'Complete',
                'message' => 'Planning a two-day Poruwa and Homecoming celebration in Colombo.',
            ])
            ->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('workspace.bookings.index', ['highlight' => $booking->reference_code]));

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('workspace.bookings.index', ['highlight' => $booking->reference_code]));

        $this->assertDatabaseCount('vendor_inquiries', 0);
        $this->assertSame($couple->id, $booking->user_id);
        $this->assertSame($vendor->id, $booking->vendor_id);
        $this->assertNull($booking->vendor_package_id);
        $this->assertSame('Elite 2-Day Photography & Homecoming', $booking->package_name_snapshot);
        $this->assertSame('210000.00', number_format((float) $booking->total_amount, 2, '.', ''));
        $this->assertSame('42000.00', number_format((float) $booking->deposit_amount, 2, '.', ''));
        $this->assertSame(Booking::STATUS_PENDING_APPROVAL, $booking->status);

        // The couple sees the request in My Bookings, not a dashboard form
        $this->actingAs($couple)
            ->get(route('workspace.bookings.index'))
            ->assertOk()
            ->assertSee($booking->reference_code)
            ->assertSee('Royal Heritage Cinema')
            ->assertSee('Pending Approval');

        // Another vendor cannot accept this booking
        $this->actingAs($otherVendorUser)
            ->patch(route('vendor.booking-requests.accept', $booking))
            ->assertForbidden();

        // The owning vendor sees the formal booking request on dashboard + bookings page
        $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Booking Requests')
            ->assertSee($booking->reference_code);

        $this->actingAs($owner)
            ->get(route('vendor.bookings'))
            ->assertOk()
            ->assertSee($booking->reference_code)
            ->assertSee('Accept Booking');

        // Booking notifications land in the vendor Bookings category
        $this->actingAs($owner)
            ->get(route('vendor.notifications', ['category' => 'bookings']))
            ->assertOk()
            ->assertSee($booking->reference_code);

        // Accepting unlocks the deposit; paying it locks the vendor date
        $this->actingAs($owner)
            ->patch(route('vendor.booking-requests.accept', $booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_ACCEPTED, $booking->status);

        $this->actingAs($couple)
            ->post(route('workspace.bookings.deposit.store', $booking), [
                'method' => 'bank_transfer',
                'payer_name' => 'Dilshan Perera',
                'payer_email' => 'dilshan@example.lk',
                'payer_phone' => '+94 71 222 3344',
                'terms_accepted' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('vendor_unavailable_dates', [
            'vendor_id' => $vendor->id,
            'reason' => "Confirmed booking ({$booking->reference_code})",
        ]);

        // Subsequent couples trying to inquire on that locked date are blocked cleanly
        $secondCouple = User::factory()->create(['role' => 'couple']);
        $this->actingAs($secondCouple)
            ->postJson(route('vendors.inquire', $vendor), [
                'couple_name' => 'Second Couple',
                'email' => 'second@example.lk',
                'phone' => '+94 77 999 0000',
                'wedding_date' => $weddingDate,
                'package_tier' => 'Essential',
                'message' => 'Checking if this date is still open for our ceremony.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['wedding_date']);
    }

    public function test_guest_inquiry_confirming_locks_date_and_declining_releases_it(): void
    {
        $vendor = $this->createVendor([
            'business_name' => 'Royal Heritage Cinema',
            'starting_price' => 100000,
        ]);
        $owner = User::findOrFail($vendor->user_id);
        $otherVendorUser = User::factory()->create(['role' => 'vendor']);

        $weddingDate = now()->addMonths(5)->toDateString();

        // Guests keep the legacy VendorInquiry path
        $this->post(route('vendors.inquire', $vendor), [
            'couple_name' => 'Dilshan & Tharushi',
            'email' => 'dilshan@example.lk',
            'phone' => '+94 71 222 3344',
            'wedding_date' => $weddingDate,
            'event_venue' => 'Shangri-La Colombo',
            'package_tier' => 'Complete',
            'message' => 'Planning a two-day Poruwa and Homecoming celebration in Colombo.',
        ])
            ->assertRedirect()
            ->assertSessionHas('inquiry_success');

        $inquiry = VendorInquiry::query()->where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertNull($inquiry->user_id);
        $this->assertSame('Complete', $inquiry->package_tier);
        $this->assertSame('210000.00', number_format((float) $inquiry->package_price, 2, '.', ''));
        $this->assertSame('42000.00', number_format((float) $inquiry->deposit_amount, 2, '.', ''));
        $this->assertDatabaseCount('bookings', 0);

        $this->assertDatabaseCount('vendor_inquiries', 0);
        $this->assertSame($couple->id, $booking->user_id);
        $this->assertSame($vendor->id, $booking->vendor_id);
        $this->assertNull($booking->vendor_package_id);
        $this->assertSame('Elite 2-Day Photography & Homecoming', $booking->package_name_snapshot);
        $this->assertSame('210000.00', number_format((float) $booking->total_amount, 2, '.', ''));
        $this->assertSame('42000.00', number_format((float) $booking->deposit_amount, 2, '.', ''));
        $this->assertSame(Booking::STATUS_PENDING_APPROVAL, $booking->status);

        // The couple sees the request in My Bookings, not a dashboard form
        $this->actingAs($couple)
            ->get(route('workspace.bookings.index'))
            ->assertOk()
            ->assertSee($booking->reference_code)
            ->assertSee('Royal Heritage Cinema')
            ->assertSee('Pending Approval');

        // Another vendor cannot accept this booking
        $this->actingAs($otherVendorUser)
            ->patch(route('vendor.booking-requests.accept', $booking))
            ->assertForbidden();

        // The owning vendor sees the formal booking request on dashboard + bookings page
        $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Booking Requests')
            ->assertSee($booking->reference_code);

        $this->actingAs($owner)
            ->get(route('vendor.bookings'))
            ->assertOk()
            ->assertSee($booking->reference_code)
            ->assertSee('Accept Booking');

        // Booking notifications land in the vendor Bookings category
        $this->actingAs($owner)
            ->get(route('vendor.notifications', ['category' => 'bookings']))
            ->assertOk()
            ->assertSee($booking->reference_code);

        // Accepting unlocks the deposit; paying it locks the vendor date
        $this->actingAs($owner)
            ->patch(route('vendor.booking-requests.accept', $booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_ACCEPTED, $booking->status);

        $this->actingAs($couple)
            ->post(route('workspace.bookings.deposit.store', $booking), [
                'method' => 'bank_transfer',
                'payer_name' => 'Dilshan Perera',
                'payer_email' => 'dilshan@example.lk',
                'payer_phone' => '+94 71 222 3344',
                'terms_accepted' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('vendor_unavailable_dates', [
            'vendor_id' => $vendor->id,
            'reason' => "Confirmed booking ({$booking->reference_code})",
        ]);

        // Subsequent couples trying to inquire on that locked date are blocked cleanly
        $secondCouple = User::factory()->create(['role' => 'couple']);
        $this->actingAs($secondCouple)
            ->postJson(route('vendors.inquire', $vendor), [
                'couple_name' => 'Second Couple',
                'email' => 'second@example.lk',
                'phone' => '+94 77 999 0000',
                'wedding_date' => $weddingDate,
                'package_tier' => 'Essential',
                'message' => 'Checking if this date is still open for our ceremony.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['wedding_date']);
        // Declining releases the inquiry-created calendar lock
        $this->actingAs($owner)
            ->patch(route('vendor.inquiries.update', $inquiry), ['status' => 'declined'])
            ->assertRedirect();

        $inquiry->refresh();
        $this->assertSame('declined', $inquiry->status);
        $this->assertDatabaseMissing('vendor_unavailable_dates', [
            'vendor_id' => $vendor->id,
            'reason' => "Confirmed booking ({$inquiry->reference_code})",
        ]);
    }

    public function test_guest_must_sign_in_to_send_booking_request(): void
    {
        $vendor = $this->createVendor([
            'business_name' => 'Royal Heritage Cinema',
            'starting_price' => 100000,
        ]);
        $owner = User::findOrFail($vendor->user_id);

        $weddingDate = now()->addMonths(5)->toDateString();
        $payload = [
            'couple_name' => 'Dilshan & Tharushi',
            'email' => 'dilshan@example.lk',
            'phone' => '+94 71 222 3344',
            'wedding_date' => $weddingDate,
            'event_venue' => 'Shangri-La Colombo',
            'package_tier' => 'Complete',
            'message' => 'Planning a two-day Poruwa and Homecoming celebration in Colombo.',
        ];

        // Guests are sent to sign-in (web) before any record is created
        $this->post(route('vendors.inquire', $vendor), $payload)
            ->assertRedirect(route('login'));

        $this->postJson(route('vendors.inquire', $vendor), $payload)
            ->assertUnauthorized()
            ->assertJsonPath('redirect_url', route('login'));

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('vendor_inquiries', 0);

        // A signed-in couple creates a real Booking that the vendor sees
        // under Booking Requests (no Incoming Booking Inquiries section).
        $couple = User::factory()->create(['role' => 'couple']);
        $this->actingAs($couple)
            ->post(route('vendors.inquire', $vendor), $payload)
            ->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertStringStartsWith('WS-BK-', $booking->reference_code);
        $this->assertDatabaseCount('vendor_inquiries', 0);

        $this->actingAs($owner)
            ->get(route('vendor.bookings'))
            ->assertOk()
            ->assertSee('Booking Requests')
            ->assertSee($booking->reference_code)
            ->assertSee('Dilshan &amp; Tharushi', false)
            ->assertSee('Shangri-La Colombo')
            ->assertSee('Accept Booking')
            ->assertDontSee('Incoming Booking Inquiries');
    }
    public function test_vendor_profile_page_replaces_popup_and_renders_full_profile_ui(): void
    {
        $vendor = $this->createVendor([
            'business_name' => 'Golden Moments Photography & Films',
            'slug' => 'golden-moments-photography-films',
            'starting_price' => 85000,
            'rating' => 4.92,
            'reviews_count' => 128,
            'island_wide' => true,
        ]);

        $blockedDate = now()->addMonths(3)->toDateString();
        VendorUnavailableDate::create([
            'vendor_id' => $vendor->id,
            'date' => $blockedDate,
            'reason' => 'Confirmed booking',
        ]);

        VendorReview::create([
            'vendor_id' => $vendor->id,
            'couple_name' => 'Kavindi & Roshan Wickremasinghe',
            'event_meta' => 'Married September 2025 • Cinnamon Grand Colombo',
            'title' => 'Flawless sacred Poruwa coverage',
            'body' => 'Every sacred moment was captured with grace and precision.',
            'rating' => 5.0,
            'is_verified' => true,
        ]);

        // Directory page links to profile and has no quick-view preview popup modal
        $this->get(route('vendors.explore'))
            ->assertOk()
            ->assertSee(route('vendors.show', $vendor))
            ->assertDontSee('data-preview-modal', false);

        // Full Vendor Profile page renders all design sections with real DB records
        $this->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertSee('Golden Moments Photography & Films')
            ->assertSee('Curated Nuptial Visuals')
            ->assertSee('Coverage Packages & Tiers')
            ->assertSee('Real-Time Availability Calendar')
            ->assertDontSee('Live Sync Active')
            ->assertSee('Verified Couple Testimonials')
            ->assertSee('Check Availability & Request Booking')
            ->assertSee('Studio Location')
            ->assertSee('Kavindi & Roshan Wickremasinghe')
            ->assertSee('Flawless sacred Poruwa coverage');

        // Booking request on an already locked date is rejected cleanly
        $this->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => 'Test Couple',
            'email' => 'couple@example.lk',
            'phone' => '+94 77 123 4567',
            'wedding_date' => $blockedDate,
            'package_tier' => 'Signature',
            'message' => 'Trying to request a date that is already booked.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['wedding_date']);
    }

    public function test_special_nuptial_details_field_is_optional_and_supports_empty_short_and_long_text(): void
    {
        $vendor = $this->createVendor([
            'business_name' => 'Ceylon Brass & Harmony Ensemble',
            'slug' => 'ceylon-brass-harmony-ensemble-'.uniqid(),
            'starting_price' => 145000,
        ]);
        $owner = User::findOrFail($vendor->user_id);
        $couple = User::factory()->create(['role' => 'couple']);

        // 1. Vendor profile form renders optional label without required/minlength/maxlength attributes
        $profileHtml = $this->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertSee('Special Nuptial Details (Optional)')
            ->assertDontSee('Special Nuptial Details <span', false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<textarea\s+[^>]*id="booking-message"[^>]*>/',
            $profileHtml
        );
        preg_match('/<textarea\s+[^>]*id="booking-message"[^>]*>/', $profileHtml, $textareaMatch);
        $textareaTag = $textareaMatch[0] ?? '';
        $this->assertStringNotContainsString('required', $textareaTag);
        $this->assertStringNotContainsString('minlength', $textareaTag);
        $this->assertStringNotContainsString('maxlength', $textareaTag);

        // 2. Signed-in couple booking flow: empty, omitted, short, and long Special Nuptial Details
        $weddingDate = now()->addMonths(4)->toDateString();
        $coupleEmptyResponse = $this->actingAs($couple)->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => 'Sandali & Enuri',
            'email' => 'sanenu@gmail.com',
            'phone' => '+94706446600',
            'wedding_date' => $weddingDate,
            'event_venue' => 'Marriott Weligama',
            'package_tier' => 'Signature',
            'message' => '',
        ])->assertCreated()
            ->assertJsonPath('ok', true);

        $coupleEmptyBooking = Booking::findOrFail($coupleEmptyResponse->json('booking_id'));
        $this->assertNull($coupleEmptyBooking->notes);

        $this->actingAs($couple)->post(route('vendors.inquire', $vendor), [
            'couple_name' => 'Omitted Details Couple',
            'email' => 'omitted@example.lk',
            'phone' => '+94 77 200 3000',
            'wedding_date' => now()->addMonths(4)->addDay()->toDateString(),
            'event_venue' => 'Galle Face Hotel',
            'package_tier' => 'Signature',
        ])->assertRedirect()
            ->assertSessionHas('inquiry_success');

        $coupleOmittedBooking = Booking::query()
            ->where('customer_name', 'Omitted Details Couple')
            ->firstOrFail();
        $this->assertNull($coupleOmittedBooking->notes);

        $longMessage = str_repeat('Detailed Kandyan Poruwa ceremony schedule, lighting cues, and guest hospitality notes. ', 75).'END-MARKER-UNTRUNCATED';
        $this->assertGreaterThan(6000, strlen($longMessage));

        $coupleLongResponse = $this->actingAs($couple)->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => 'Long Story Couple',
            'email' => 'longcouple@example.lk',
            'phone' => '+94 77 400 5001',
            'wedding_date' => now()->addMonths(4)->addDays(2)->toDateString(),
            'package_tier' => 'Signature',
            'message' => $longMessage,
        ])->assertCreated();

        $coupleLongBooking = Booking::findOrFail($coupleLongResponse->json('booking_id'));
        $this->assertSame($longMessage, $coupleLongBooking->notes);

        // 3. Guest inquiry flow: empty, omitted, short (previously blocked by min:10), and long (previously blocked by max:2000)
        auth()->logout();

        $guestEmptyResponse = $this->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => 'Guest Empty Details',
            'email' => 'guest-empty@example.lk',
            'phone' => '+94 77 250 3000',
            'wedding_date' => now()->addMonths(5)->toDateString(),
            'event_venue' => 'Shangri-La Colombo',
            'package_tier' => 'Signature',
            'message' => '',
        ])->assertCreated()
            ->assertJsonPath('ok', true);

        $emptyInquiry = VendorInquiry::findOrFail($guestEmptyResponse->json('inquiry_id'));
        $this->assertNull($emptyInquiry->message);

        // Notification handles empty inquiry message gracefully without empty quotes
        $notification = $owner->notifications()->latest()->first();
        $this->assertNotNull($notification);
        $this->assertStringNotContainsString('Message: ""', (string) ($notification->data['body'] ?? ''));

        $shortResponse = $this->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => 'Short Note Couple',
            'email' => 'short@example.lk',
            'phone' => '+94 77 300 4000',
            'wedding_date' => now()->addMonths(5)->addDay()->toDateString(),
            'package_tier' => 'Signature',
            'message' => 'Hi',
        ])->assertCreated();

        $shortInquiry = VendorInquiry::findOrFail($shortResponse->json('inquiry_id'));
        $this->assertSame('Hi', $shortInquiry->message);

        $longResponse = $this->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => 'Long Story Guest',
            'email' => 'long@example.lk',
            'phone' => '+94 77 400 5000',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'package_tier' => 'Signature',
            'message' => $longMessage,
        ])->assertCreated();

        $longInquiry = VendorInquiry::findOrFail($longResponse->json('inquiry_id'));
        $this->assertSame($longMessage, $longInquiry->message);

        // 4. Vendor dashboard and bookings dossier handle empty and long details cleanly for both Bookings and Inquiries
        $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Sandali &amp; Enuri', false)
            ->assertSee('Guest Empty Details');

        $this->actingAs($owner)
            ->get(route('vendor.bookings'))
            ->assertOk()
            ->assertSee('Sandali &amp; Enuri', false)
            ->assertSee('No special nuptial details provided.')
            ->assertDontSee('&ldquo;&rdquo;', false);

        $this->actingAs($owner)
            ->get(route('vendor.bookings', ['inquiry' => $emptyInquiry->id]))
            ->assertOk()
            ->assertSee('Guest Empty Details')
            ->assertSee('No special nuptial details provided.');

        $this->actingAs($owner)
            ->get(route('vendor.bookings', ['inquiry' => $longInquiry->id]))
            ->assertOk()
            ->assertSee('END-MARKER-UNTRUNCATED');

        // 5. Validation rules for all other booking fields remain unchanged
        auth()->logout();
        $this->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => '',
            'email' => 'not-an-email',
            'phone' => '',
            'wedding_date' => now()->subDay()->toDateString(),
            'package_tier' => 'InvalidTierName',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['couple_name', 'email', 'phone', 'wedding_date', 'package_tier'])
            ->assertJsonMissingValidationErrors(['message']);
    }
}
