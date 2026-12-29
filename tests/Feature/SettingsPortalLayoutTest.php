<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsPortalLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_settings_and_profile_render_inside_admin_dashboard_shell(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([route('settings.show', 'security'), route('profile.show')] as $url) {
            $response = $this->actingAs($admin)->get($url);

            $response->assertOk()
                ->assertSee('id="adminSidebar"', false)
                ->assertSee('aria-label="Admin navigation"', false)
                ->assertDontSee('class="pp-side"', false)
                ->assertDontSee('class="pp-shell"', false)
                ->assertSee('data-settings-portal-nav', false);
        }

        $this->assertMatchesRegularExpression(
            '/<a href="'.preg_quote(route('settings.show', 'security'), '/').'"\s+aria-current="page"/',
            $this->actingAs($admin)->get(route('settings.show', 'security'))->getContent()
        );
    }

    public function test_vendor_settings_and_profile_render_inside_vendor_dashboard_shell(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        foreach ([route('settings.show', 'security'), route('profile.show')] as $url) {
            $response = $this->actingAs($vendor)->get($url);

            $response->assertOk()
                ->assertSee('id="dashboard-sidebar"', false)
                ->assertSee('aria-label="Vendor Dashboard Sidebar"', false)
                ->assertDontSee('class="pp-side"', false)
                ->assertDontSee('class="pp-shell"', false)
                ->assertSee('data-settings-portal-nav', false);
        }

        $this->assertMatchesRegularExpression(
            '/<a href="'.preg_quote(route('settings.show', 'security'), '/').'"\s+aria-current="page"/',
            $this->actingAs($vendor)->get(route('profile.show'))->getContent()
        );
    }

    public function test_couple_settings_and_profile_render_inside_couple_dashboard_shell(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);

        foreach ([route('settings.show', 'security'), route('profile.show')] as $url) {
            $response = $this->actingAs($couple)->get($url);

            $response->assertOk()
                ->assertSee('id="dashboard-sidebar"', false)
                ->assertSee('aria-label="Dashboard Sidebar"', false)
                ->assertDontSee('class="pp-side"', false)
                ->assertDontSee('class="pp-shell"', false)
                ->assertDontSee('id="adminSidebar"', false)
                ->assertSee('data-settings-portal-nav', false);
        }

        $this->assertMatchesRegularExpression(
            '/<a href="'.preg_quote(route('settings.show', 'security'), '/').'"\s+aria-current="page"/',
            $this->actingAs($couple)->get(route('settings.show', 'security'))->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<a href="'.preg_quote(route('profile.show'), '/').'"\s+aria-current="page"/',
            $this->actingAs($couple)->get(route('profile.show'))->getContent()
        );
    }
}
