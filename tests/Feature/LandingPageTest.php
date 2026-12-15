<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_displays_live_approved_vendor_counts_per_specialty(): void
    {
        $owner = User::factory()->create(['role' => 'vendor']);

        Vendor::create([
            'user_id' => $owner->id,
            'business_name' => 'Approved Ballroom 1',
            'slug' => 'approved-ballroom-1',
            'vendor_type' => 'portfolio',
            'category' => 'wedding-halls',
            'location' => 'colombo',
            'verification_status' => 'approved',
        ]);

        Vendor::create([
            'user_id' => $owner->id,
            'business_name' => 'Approved Venue Alias',
            'slug' => 'approved-venue-alias',
            'vendor_type' => 'portfolio',
            'category' => 'venues',
            'location' => 'kandy',
            'verification_status' => 'approved',
        ]);

        Vendor::create([
            'user_id' => $owner->id,
            'business_name' => 'Pending Ballroom',
            'slug' => 'pending-ballroom',
            'vendor_type' => 'portfolio',
            'category' => 'wedding-halls',
            'location' => 'galle',
            'verification_status' => 'pending',
        ]);

        Vendor::create([
            'user_id' => $owner->id,
            'business_name' => 'Approved Photo Studio',
            'slug' => 'approved-photo-studio',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'verification_status' => 'approved',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertViewHas('categoryCounts', function (array $counts): bool {
            return $counts['wedding-halls'] === 2
                && $counts['photography'] === 1
                && $counts['poruwa-suppliers'] === 0;
        });

        $response->assertSee('2 Available');
        $response->assertSee('1 Available');
        $response->assertSee('0 Available');
        $response->assertDontSee('142 Available');
        $response->assertDontSee('218 Available');
    }
}
