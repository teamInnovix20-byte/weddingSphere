<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountStatusAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspended_user_cannot_log_in(): void
    {
        $user = User::factory()->suspended()->create([
            'email' => 'suspended@example.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'couple',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'ValidPass123!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'This account is suspended. Please contact support.']);
        $this->assertGuest();
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->deactivated()->create([
            'email' => 'deactivated@example.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'vendor',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'ValidPass123!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'This account is deactivated. Please contact support.']);
        $this->assertGuest();
    }

    public function test_reactivated_user_can_log_in_again(): void
    {
        $user = User::factory()->suspended()->create([
            'email' => 'reactivated@example.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'couple',
        ]);

        $user->update(['account_status' => User::ACCOUNT_STATUS_ACTIVE]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'ValidPass123!',
        ])->assertRedirect(route('workspace.overview'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_active_couple_vendor_and_admin_logins_still_redirect_by_role(): void
    {
        $couple = User::factory()->create([
            'email' => 'active-couple@example.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'couple',
        ]);
        $vendor = User::factory()->create([
            'email' => 'active-vendor@example.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'vendor',
        ]);
        $admin = User::factory()->create([
            'email' => 'active-admin@example.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'admin',
        ]);

        $this->post(route('login.store'), ['email' => $couple->email, 'password' => 'ValidPass123!'])
            ->assertRedirect(route('workspace.overview'));
        $this->assertAuthenticatedAs($couple);

        auth()->logout();

        $this->post(route('login.store'), ['email' => $vendor->email, 'password' => 'ValidPass123!'])
            ->assertRedirect(route('vendor.dashboard'));
        $this->assertAuthenticatedAs($vendor);

        auth()->logout();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'ValidPass123!'])
            ->assertRedirect(route('admin.overview'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_already_logged_in_suspended_user_is_logged_out_of_protected_routes(): void
    {
        $user = User::factory()->suspended()->create(['role' => 'couple']);

        $response = $this->actingAs($user)->get(route('workspace.overview'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'Your account has been suspended. Please contact support.']);
        $this->assertGuest();
    }

    public function test_already_logged_in_deactivated_vendor_is_blocked_from_vendor_dashboard(): void
    {
        $user = User::factory()->deactivated()->create(['role' => 'vendor']);
        Vendor::factory()->create(['user_id' => $user->getKey()]);

        $response = $this->actingAs($user)->get(route('vendor.dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'Your account has been deactivated. Please contact support.']);
        $this->assertGuest();
    }

    public function test_active_vendor_can_still_access_vendor_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'vendor']);
        Vendor::factory()->create(['user_id' => $user->getKey()]);

        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertOk();
    }

    public function test_active_session_is_not_affected_by_the_status_middleware(): void
    {
        $user = User::factory()->create(['role' => 'couple', 'account_status' => User::ACCOUNT_STATUS_ACTIVE]);

        $this->actingAs($user)->get(route('workspace.overview'))->assertOk();
        $this->get(route('workspace.overview'))->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_suspended_user_can_access_protected_route_again_after_reactivation(): void
    {
        $user = User::factory()->suspended()->create(['role' => 'couple']);

        $this->actingAs($user)->get(route('workspace.overview'))->assertRedirect(route('login'));
        $this->assertGuest();

        $user->update(['account_status' => User::ACCOUNT_STATUS_ACTIVE]);
        $this->actingAs($user->fresh())->get(route('workspace.overview'))->assertOk();
    }

    public function test_json_requests_from_suspended_sessions_return_forbidden_json(): void
    {
        $user = User::factory()->deactivated()->create(['role' => 'couple']);

        $this->actingAs($user)
            ->getJson(route('workspace.overview'))
            ->assertForbidden()
            ->assertJson(['message' => 'Your account has been deactivated. Please contact support.']);

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_pass_login_even_with_correct_remember_flag(): void
    {
        $user = User::factory()->suspended()->create([
            'email' => 'remember-suspended@example.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'vendor',
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'ValidPass123!',
            'remember' => '1',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
