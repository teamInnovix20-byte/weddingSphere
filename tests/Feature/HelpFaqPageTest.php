<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class HelpFaqPageTest extends TestCase
{
    public function test_faq_page_renders_and_help_redirects_to_faq(): void
    {
        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('Frequently Asked')
            ->assertSee('SafeHaven')
            ->assertSee('Concierge Support Desk')
            ->assertSee(route('register'))
            ->assertSee(route('vendor.register'));

        $this->get('/help')->assertRedirect(route('faq'));
    }

    public function test_header_removes_mode_pill_and_includes_help_and_faq_link(): void
    {
        $vendor = User::factory()->make(['role' => 'vendor']);

        $response = $this->actingAs($vendor)->get(route('about'));

        $response->assertOk();
        $response->assertDontSee('Couple Mode');
        $response->assertDontSee('Vendor Mode');
        $response->assertSee('Help &amp; FAQ', false);
        $response->assertSee(route('faq'));
    }
}
