<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HowItWorksPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_how_it_works_page_renders_couple_vendor_and_escrow_walkthrough(): void
    {
        $this->get(route('how-it-works'))
            ->assertOk()
            ->assertSee('From First Search to')
            ->assertSee('How Couples Plan on WeddingSphere')
            ->assertSee('How Vendors Grow on WeddingSphere')
            ->assertSee('Transparent LKR Milestone Protection')
            ->assertSee(route('portal.choose', 'couple'), false)
            ->assertSee(route('portal.choose', 'vendor'), false)
            ->assertSee(route('vendors.explore'), false);
    }

    public function test_shared_and_directory_headers_link_to_dedicated_how_it_works_page(): void
    {
        $expectedHref = 'href="'.route('how-it-works').'"';

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($expectedHref, false)
            ->assertSee('View Full Walkthrough for Couples &amp; Vendors', false)
            ->assertDontSee('href="'.route('home').'#how-it-works"', false);

        $this->get(route('vendors.explore'))
            ->assertOk()
            ->assertSee($expectedHref, false)
            ->assertDontSee('href="'.route('home').'#how-it-works"', false);
    }

    public function test_authenticated_users_can_view_how_it_works_page(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $this->actingAs($user)
            ->get(route('how-it-works'))
            ->assertOk()
            ->assertSee('How It Works - WeddingSphere')
            ->assertSee('My Workspace')
            ->assertSee('data-profile-menu', false);
    }
}
