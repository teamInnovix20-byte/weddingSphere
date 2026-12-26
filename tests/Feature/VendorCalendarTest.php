<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorUnavailableDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_view_master_booking_calendar_page_and_navigate_months(): void
    {
        [$user, $vendor] = $this->makeVendor();
        $targetMonth = now()->addMonths(2)->startOfMonth();

        VendorUnavailableDate::create([
            'vendor_id' => $vendor->id,
            'date' => $targetMonth->copy()->day(14)->toDateString(),
            'reason' => 'Outstation Highland Shoot',
        ]);

        VendorInquiry::create([
            'vendor_id' => $vendor->id,
            'couple_name' => 'Kavindi & Roshan',
            'email' => 'kavindi@example.lk',
            'phone' => '+94 77 123 4567',
            'wedding_date' => $targetMonth->copy()->day(20)->toDateString(),
            'event_venue' => 'Heritance Kandalama',
            'package_tier' => 'Signature',
            'package_name' => 'Signature Photography Package',
            'package_price' => 200000,
            'deposit_amount' => 40000,
            'message' => 'Checking your availability for our celebration.',
            'status' => 'confirmed',
            'reference_code' => 'WS-INQ-2026-0099',
        ]);

        $response = $this->actingAs($user)
            ->get(route('vendor.calendar', ['month' => $targetMonth->format('Y-m')]));

        $response->assertOk();
        $response->assertSee('Master Booking Calendar');
        $response->assertSee('aria-current="page"', false);
        $response->assertSee($targetMonth->format('F Y'));
        $response->assertSee('Outstation Highland Shoot');
        $response->assertSee('Kavindi &amp; Roshan', false);
        $response->assertSee('Heritance Kandalama');
    }

    public function test_vendor_can_block_date_range_and_public_inquiries_respect_the_lock(): void
    {
        [$user, $vendor] = $this->makeVendor(['activation_status' => 'active']);
        $start = now()->addDays(10)->toDateString();
        $end = now()->addDays(12)->toDateString();

        $this->actingAs($user)
            ->from(route('vendor.calendar'))
            ->post(route('vendor.calendar.block'), [
                'start_date' => $start,
                'end_date' => $end,
                'reason' => 'Personal Leave',
            ])
            ->assertRedirectContains(route('vendor.calendar'))
            ->assertSessionHas('status');

        foreach ([$start, now()->addDays(11)->toDateString(), $end] as $blockedIso) {
            $this->assertTrue(
                VendorUnavailableDate::query()
                    ->where('vendor_id', $vendor->id)
                    ->whereDate('date', $blockedIso)
                    ->where('reason', 'Personal Leave')
                    ->exists(),
                "Expected blocked date {$blockedIso} in database."
            );
        }

        // Public inquiry on the newly blocked date is rejected cleanly
        $this->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => 'Amaya & Kasun',
            'email' => 'amaya@example.lk',
            'phone' => '+94 77 555 6677',
            'wedding_date' => now()->addDays(11)->toDateString(),
            'package_tier' => 'Signature',
            'message' => 'Trying to inquire on a manually blocked calendar date.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['wedding_date']);
    }

    public function test_vendor_can_unblock_own_date_and_cannot_unblock_another_vendors_date(): void
    {
        [$owner, $vendor] = $this->makeVendor();
        [$otherVendorUser] = $this->makeVendor();

        $blocked = VendorUnavailableDate::create([
            'vendor_id' => $vendor->id,
            'date' => now()->addDays(18)->toDateString(),
            'reason' => 'Equipment Servicing',
        ]);

        $this->actingAs($otherVendorUser)
            ->delete(route('vendor.calendar.unblock', $blocked))
            ->assertForbidden();

        $this->assertDatabaseHas('vendor_unavailable_dates', ['id' => $blocked->id]);

        $this->actingAs($owner)
            ->from(route('vendor.calendar'))
            ->delete(route('vendor.calendar.unblock', $blocked))
            ->assertRedirectContains(route('vendor.calendar'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('vendor_unavailable_dates', ['id' => $blocked->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: Vendor}
     */
    private function makeVendor(array $overrides = []): array
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Kusal Fernando',
        ]);

        $name = 'Studio '.Str::title(Str::random(6));
        $vendor = Vendor::create(array_merge([
            'user_id' => $user->id,
            'business_name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'description' => 'Editorial Sri Lankan wedding storytelling.',
            'starting_price' => 185000,
            'verification_status' => 'approved',
        ], $overrides));

        return [$user, $vendor];
    }
}
