<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorSubPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_open_dedicated_bookings_and_reviews_pages_with_active_sidebar(): void
    {
        [$user, $vendor] = $this->makeVendor();

        $couple = User::factory()->create(['role' => 'couple']);
        $this->actingAs($couple)
            ->post(route('vendors.inquire', $vendor), [
                'couple_name' => 'Amaya & Kavinda',
                'email' => 'amaya@example.lk',
                'phone' => '+94 77 111 2222',
                'wedding_date' => now()->addMonths(2)->toDateString(),
                'event_venue' => 'Heritance Kandalama',
                'package_tier' => 'Signature',
                'message' => 'Looking forward to booking your studio for our morning Poruwa.',
            ])
            ->assertRedirect();

        $booking = Booking::query()->firstOrFail();

        VendorReview::create([
            'vendor_id' => $vendor->id,
            'couple_name' => 'Nethmi & Kasun',
            'event_meta' => 'Married Oct 2025 • Galle Face Hotel',
            'title' => 'Extraordinary Poruwa Coverage',
            'body' => 'Every sacred moment was captured gracefully and on schedule.',
            'rating' => 5.0,
            'is_verified' => true,
        ]);

        // 1. Booking Requests only (no Incoming Booking Inquiries section)
        $this->actingAs($user)
            ->get(route('vendor.bookings'))
            ->assertOk()
            ->assertSee('Booking Requests')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Amaya &amp; Kavinda', false)
            ->assertSee('Heritance Kandalama')
            ->assertSee($booking->reference_code)
            ->assertSee('Accept Booking')
            ->assertSee(route('vendor.messages'), false)
            ->assertDontSee('Booking Requests &amp; Inquiries', false)
            ->assertDontSee('Incoming Booking Inquiries')
            ->assertDontSee('Client Inquiries &amp; Chat', false);

        // 2. Legacy Client Inquiries & Chat URL redirects to Booking Requests
        $this->actingAs($user)
            ->get(route('vendor.inquiries', ['inquiry' => 123]))
            ->assertRedirect(route('vendor.bookings'));

        $this->actingAs($user)
            ->get(route('vendor.bookings', ['status' => 'pending']))
            ->assertOk()
            ->assertSee($booking->reference_code)
            ->assertSee('Pending (1)');

        $confirmedPage = $this->actingAs($user)
            ->get(route('vendor.bookings', ['status' => 'confirmed']))
            ->assertOk();
        $confirmedSection = Str::between($confirmedPage->getContent(), 'id="vendor-booking-requests"', '</section>');
        $this->assertStringContainsString('Confirmed (0)', $confirmedSection);
        $this->assertStringNotContainsString($booking->reference_code, $confirmedSection);
        $this->assertStringContainsString('No booking requests in this view.', $confirmedSection);

        // 3. Reviews & Reputation
        $this->actingAs($user)
            ->get(route('vendor.reviews'))
            ->assertOk()
            ->assertSee('Reviews &amp; Reputation', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Extraordinary Poruwa Coverage')
            ->assertSee('Nethmi &amp; Kasun', false);

        // 4. Overview Dashboard no longer renders the full booking-requests JS partial or review feed
        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertDontSee('data-vendor-booking-requests', false)
            ->assertDontSee('Extraordinary Poruwa Coverage')
            ->assertSee(route('vendor.bookings'), false)
            ->assertSee(route('vendor.reviews'), false);
    }

    /**
     * @return array{0: User, 1: Vendor}
     */
    private function makeVendor(): array
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Kusal Fernando',
        ]);

        $name = 'Studio '.Str::title(Str::random(6));
        $vendor = Vendor::create([
            'user_id' => $user->id,
            'business_name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'description' => 'Editorial Sri Lankan wedding storytelling.',
            'starting_price' => 185000,
            'rating' => 4.95,
            'reviews_count' => 12,
            'verification_status' => 'approved',
        ]);

        return [$user, $vendor];
    }
}
