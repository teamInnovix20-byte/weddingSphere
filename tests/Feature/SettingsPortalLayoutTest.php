<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsPortalLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_settings_and_profile_render_inside_admin_dashboard_shell(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $cases = [
            [route('settings.show', 'security'), route('settings.show', 'security')],
            [route('profile.show'), route('profile.show')],
        ];

        foreach ($cases as [$url, $activeUrl]) {
            $response = $this->actingAs($admin)->get($url);

            $response->assertOk()
                ->assertSee('id="adminSidebar"', false)
                ->assertSee('aria-label="Admin navigation"', false)
                ->assertDontSee('class="pp-side"', false)
                ->assertDontSee('class="pp-shell"', false)
                ->assertDontSee('data-settings-portal-nav', false)
                ->assertSee('data-settings-group-variant="admin"', false)
                ->assertSee('data-settings-group-toggle', false)
                ->assertSee('data-settings-group-panel', false);

            $this->assertMatchesRegularExpression(
                '/data-settings-group-toggle\s+aria-expanded="true"/',
                $response->getContent()
            );
            $this->assertMatchesRegularExpression(
                '/<a href="'.preg_quote($activeUrl, '/').'"\s+aria-current="page"/',
                $response->getContent()
            );
        }
    }

    public function test_vendor_settings_and_profile_render_inside_vendor_dashboard_shell(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $cases = [
            [route('settings.show', 'security'), route('settings.show', 'security')],
            [route('profile.show'), route('profile.show')],
        ];

        foreach ($cases as [$url, $activeUrl]) {
            $response = $this->actingAs($vendor)->get($url);

            $response->assertOk()
                ->assertSee('id="dashboard-sidebar"', false)
                ->assertSee('aria-label="Vendor Dashboard Sidebar"', false)
                ->assertDontSee('class="pp-side"', false)
                ->assertDontSee('class="pp-shell"', false)
                ->assertDontSee('data-settings-portal-nav', false)
                ->assertSee('data-settings-group-variant="vendor"', false)
                ->assertSee('data-settings-group-toggle', false)
                ->assertSee('data-settings-group-panel', false);

            $this->assertMatchesRegularExpression(
                '/data-settings-group-toggle\s+aria-expanded="true"/',
                $response->getContent()
            );
            $this->assertMatchesRegularExpression(
                '/<a href="'.preg_quote($activeUrl, '/').'"\s+aria-current="page"/',
                $response->getContent()
            );
        }
    }

    public function test_couple_settings_and_profile_render_inside_couple_dashboard_shell(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);

        $cases = [
            [route('settings.show', 'security'), route('settings.show', 'security')],
            [route('profile.show'), route('profile.show')],
        ];

        foreach ($cases as [$url, $activeUrl]) {
            $response = $this->actingAs($couple)->get($url);

            $response->assertOk()
                ->assertSee('id="dashboard-sidebar"', false)
                ->assertSee('aria-label="Dashboard Sidebar"', false)
                ->assertDontSee('class="pp-side"', false)
                ->assertDontSee('class="pp-shell"', false)
                ->assertDontSee('id="adminSidebar"', false)
                ->assertDontSee('data-settings-portal-nav', false)
                ->assertSee('data-settings-group-variant="couple"', false)
                ->assertSee('data-settings-group-toggle', false)
                ->assertSee('data-settings-group-panel', false);

            $this->assertMatchesRegularExpression(
                '/data-settings-group-toggle\s+aria-expanded="true"/',
                $response->getContent()
            );
            $this->assertMatchesRegularExpression(
                '/<a href="'.preg_quote($activeUrl, '/').'"\s+aria-current="page"/',
                $response->getContent()
            );
        }
    }

    public function test_settings_sidebar_group_is_collapsed_outside_settings_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $couple = User::factory()->create(['role' => 'couple']);
        Wedding::factory()->create(['user_id' => $couple->id]);

        $vendor = User::factory()->create(['role' => 'vendor']);
        Vendor::factory()->create([
            'user_id' => $vendor->id,
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        foreach ([
            [$admin, route('admin.overview')],
            [$couple, route('workspace.overview')],
            [$vendor, route('vendor.dashboard')],
        ] as [$user, $url]) {
            $response = $this->actingAs($user)->get($url);

            $response->assertOk()
                ->assertSee('data-settings-group-toggle', false)
                ->assertSee('aria-expanded="false"', false);

            $this->assertMatchesRegularExpression(
                '/data-settings-group-toggle\s+aria-expanded="false"/',
                $response->getContent()
            );
            $this->assertMatchesRegularExpression(
                '/data-settings-group-panel[^>]*\bhidden\b/s',
                $response->getContent()
            );
        }
    }
}
