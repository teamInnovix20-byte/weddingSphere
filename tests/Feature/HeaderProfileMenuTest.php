<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderProfileMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_avatar_links_to_login_without_profile_of_tooltip(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Sign in to WeddingSphere')
            ->assertDontSee('Profile of ');
    }

    public function test_authenticated_couple_sees_profile_dropdown_without_profile_of_tooltip(): void
    {
        $user = User::factory()->create([
            'name' => 'Shenali & Dinuka',
            'email' => 'couple.menu@weddingsphere.lk',
            'role' => 'couple',
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Profile of Shenali')
            ->assertSee('data-profile-menu', false)
            ->assertSee('Profile &amp; Identity', false)
            ->assertSee('Security &amp; Settings', false)
            ->assertSee('My Workspace')
            ->assertSee(route('profile.show'), false)
            ->assertSee(route('settings.show', 'security'), false)
            ->assertSee(route('logout'), false);
    }

    public function test_vendor_dropdown_links_to_vendor_portal(): void
    {
        $vendorUser = User::factory()->create([
            'name' => 'Serendib Studio',
            'email' => 'vendor.menu@weddingsphere.lk',
            'role' => 'vendor',
        ]);

        Vendor::create([
            'user_id' => $vendorUser->id,
            'business_name' => 'Serendib Studio',
            'slug' => 'serendib-studio',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
        ]);

        $this->actingAs($vendorUser)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertDontSee('Profile of Serendib')
            ->assertSee('data-profile-menu', false)
            ->assertSee('Vendor Portal')
            ->assertSee(route('profile.show'), false)
            ->assertDontSee('title="Log out"', false);
    }

    public function test_directory_header_renders_avatar_dropdown_without_outer_anchor_wrapper(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $this->actingAs($user)
            ->get(route('vendors.explore'))
            ->assertOk()
            ->assertSee('data-profile-menu', false)
            ->assertDontSee('aria-label="Account profile"', false);
    }

    public function test_workspace_dashboard_header_shows_real_role_subtitle_and_dropdown(): void
    {
        $user = User::factory()->create([
            'name' => 'Amaya & Kasun',
            'role' => 'couple',
        ]);

        $this->actingAs($user)
            ->get(route('workspace.overview'))
            ->assertOk()
            ->assertSee('Amaya &amp; Kasun', false)
            ->assertSee('Couple Workspace')
            ->assertSee('data-profile-menu', false)
            ->assertDontSee('Bride / Workspace Lead')
            ->assertDontSee('title="Log out"', false);
    }

    public function test_shared_guest_header_shows_dashboard_and_profile_dropdown_when_authenticated(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('My Workspace')
            ->assertSee('data-profile-menu', false)
            ->assertDontSee('Profile of ');
    }
}
