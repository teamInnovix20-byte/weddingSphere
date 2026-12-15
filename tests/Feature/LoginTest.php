<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome Back to WeddingSphere');
    }

    public function test_couple_user_logs_in_and_redirects_to_workspace_overview(): void
    {
        $user = User::factory()->create([
            'email' => 'couple.test@weddingsphere.lk',
            'password' => Hash::make('Shehan@123'),
            'role' => 'couple',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'Couple.Test@weddingsphere.lk',
            'password' => 'Shehan@123',
        ]);

        $response->assertRedirect(route('workspace.overview'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_user_logs_in_and_redirects_to_admin_overview(): void
    {
        $user = User::factory()->create([
            'email' => 'admin.test@weddingsphere.lk',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'admin.test@weddingsphere.lk',
            'password' => 'AdminPass123!',
        ]);

        $response->assertRedirect(route('admin.overview'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_vendor_user_logs_in_and_redirects_to_vendor_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'vendor.test@weddingsphere.lk',
            'password' => Hash::make('VendorPass123!'),
            'role' => 'vendor',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'vendor.test@weddingsphere.lk',
            'password' => 'VendorPass123!',
        ]);

        $response->assertRedirect(route('vendor.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_return_validation_error(): void
    {
        User::factory()->create([
            'email' => 'couple.test@weddingsphere.lk',
            'password' => Hash::make('CorrectPass123!'),
            'role' => 'couple',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'couple.test@weddingsphere.lk',
            'password' => 'WrongPassword',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_dashboard_and_admin_sidebars_render_post_logout_forms(): void
    {
        $couple = User::factory()->create([
            'name' => 'Amaya & Kavinda',
            'role' => 'couple',
        ]);

        $this->actingAs($couple)
            ->get(route('workspace.overview'))
            ->assertOk()
            ->assertSee('Amaya &amp; Kavinda', false)
            ->assertSee('action="'.route('logout').'"', false);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.overview'))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false);
    }
}
