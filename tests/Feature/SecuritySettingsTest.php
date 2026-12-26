<?php

namespace Tests\Feature;

use App\Models\AccountActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecuritySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_page_renders_password_reveal_eye_toggles(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $this->actingAs($user)
            ->get(route('settings.show', 'security'))
            ->assertOk()
            ->assertSee('data-reveal="pw_current"', false)
            ->assertSee('data-reveal="pw_new"', false)
            ->assertSee('data-reveal="pw_confirm"', false)
            ->assertSee('st-eye-show')
            ->assertSee('st-eye-hide')
            ->assertSee('data-suggest-password', false);
    }

    public function test_user_can_change_password_with_valid_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPass123!'),
            'role' => 'couple',
        ]);

        $response = $this->actingAs($user)
            ->post(route('settings.security.password'), [
                'current_password' => 'OldPass123!',
                'password' => 'NewWedding99!',
                'password_confirmation' => 'NewWedding99!',
            ]);

        $response->assertRedirect(route('settings.show', 'security'))
            ->assertSessionHas('status', 'Password updated successfully.');

        $user->refresh();

        $this->assertTrue(Hash::check('NewWedding99!', $user->password));
        $this->assertNotEmpty($user->security_settings['password_changed_at'] ?? null);
        $this->assertSame(1, AccountActivityLog::where('user_id', $user->id)->where('event', 'password_changed')->count());
    }

    public function test_password_change_rejects_wrong_current_password_and_mismatched_confirmation(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentPass1!'),
            'role' => 'couple',
        ]);

        $this->actingAs($user)
            ->post(route('settings.security.password'), [
                'current_password' => 'WrongPass1!',
                'password' => 'NewWedding99!',
                'password_confirmation' => 'Different99!',
            ])
            ->assertSessionHasErrors(['current_password', 'password']);

        $this->assertTrue(Hash::check('CurrentPass1!', $user->fresh()->password));
    }

    public function test_security_status_card_shows_real_login_history_and_no_hardcoded_demo_values(): void
    {
        $user = User::factory()->create([
            'email' => 'security.status@weddingsphere.lk',
            'password' => Hash::make('SecretPass123!'),
            'role' => 'couple',
            'created_at' => now()->subDays(3),
        ]);

        // Trigger a failed login then a real login to populate activity history
        $this->post(route('login.store'), [
            'email' => 'security.status@weddingsphere.lk',
            'password' => 'WrongPass99!',
        ]);
        $this->post(route('login.store'), [
            'email' => 'security.status@weddingsphere.lk',
            'password' => 'SecretPass123!',
        ]);

        $this->assertSame(1, AccountActivityLog::where('user_id', $user->id)->where('event', 'failed_sign_in')->count());
        $this->assertSame(1, AccountActivityLog::where('user_id', $user->id)->where('event', 'signed_in')->count());

        $this->actingAs($user)
            ->get(route('settings.show', 'security'))
            ->assertOk()
            ->assertSee('Not generated yet')
            ->assertDontSee('Changed 12 Aug 2026')
            ->assertDontSee('Authenticator + SMS')
            ->assertDontSee('4 of 10 unused')
            ->assertDontSee('Today, 10:14 AM')
            ->assertDontSee('Colombo, Sri Lanka • MacBook Pro');
    }

    public function test_user_can_toggle_and_persist_two_factor_settings_with_real_contact_info(): void
    {
        $user = User::factory()->create([
            'email' => 'couple.2fa@weddingsphere.lk',
            'phone' => '+94 71 999 8877',
            'role' => 'couple',
        ]);

        $this->actingAs($user)
            ->post(route('settings.security.two-factor'), [
                'two_factor_authenticator' => '1',
                'two_factor_sms' => '1',
            ])
            ->assertRedirect(route('settings.show', 'security'))
            ->assertSessionHas('status', 'Two-step verification settings saved.');

        $user->refresh();
        $this->assertTrue($user->security_settings['two_factor']['authenticator']);
        $this->assertTrue($user->security_settings['two_factor']['sms']);
        $this->assertFalse($user->security_settings['two_factor']['email']);

        $this->actingAs($user)
            ->get(route('settings.show', 'security'))
            ->assertOk()
            ->assertSee('+94 71 999 8877')
            ->assertSee('couple.2fa@weddingsphere.lk')
            ->assertDontSee('+94 77 123 4567');
    }

    public function test_enabling_sms_two_factor_without_phone_returns_validation_error(): void
    {
        $user = User::factory()->create([
            'phone' => null,
            'role' => 'couple',
        ]);

        $this->actingAs($user)
            ->post(route('settings.security.two-factor'), [
                'two_factor_sms' => '1',
            ])
            ->assertSessionHasErrors('two_factor_sms');
    }

    public function test_user_can_regenerate_view_and_download_real_recovery_codes(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $this->actingAs($user)
            ->post(route('settings.security.recovery-codes.regenerate'))
            ->assertRedirect(route('settings.show', 'security'))
            ->assertSessionHas('status');

        $user->refresh();
        $codes = $user->security_settings['recovery_codes'] ?? [];
        $this->assertCount(10, $codes);

        $firstCode = $codes[0]['code'];

        $this->actingAs($user)
            ->get(route('settings.show', 'security'))
            ->assertOk()
            ->assertSee($firstCode)
            ->assertSee('10 unused codes')
            ->assertDontSee('4F2A-91C7')
            ->assertDontSee('12 Aug 2026');

        $download = $this->actingAs($user)
            ->get(route('settings.security.recovery-codes.download'));

        $download->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSee($firstCode);
    }

    public function test_recent_account_activity_renders_and_exports_real_logs_without_demo_rows(): void
    {
        $user = User::factory()->create([
            'email' => 'activity.user@weddingsphere.lk',
            'password' => Hash::make('ActivityPass1!'),
            'role' => 'couple',
        ]);

        $this->actingAs($user)
            ->post(route('settings.security.password'), [
                'current_password' => 'ActivityPass1!',
                'password' => 'UpdatedPass99!',
                'password_confirmation' => 'UpdatedPass99!',
            ]);

        $this->actingAs($user)
            ->get(route('settings.show', 'security'))
            ->assertOk()
            ->assertSee('Password changed')
            ->assertDontSee('10 Dec, 10:14 AM')
            ->assertDontSee('Payment approved (LKR 1.2M)')
            ->assertDontSee('Windows PC • Chrome, Kandy');

        $csv = $this->actingAs($user)
            ->get(route('settings.security.activity-log.download'));

        $csv->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=utf-8');

        $this->assertStringContainsString('Password changed', $csv->streamedContent());
    }

    public function test_security_page_header_chips_topbar_and_footer_use_real_account_data(): void
    {
        $user = User::factory()->create([
            'name' => 'Shenali & Dinuka',
            'email' => 'header.check@weddingsphere.lk',
            'role' => 'couple',
            'security_settings' => [
                'two_factor' => ['authenticator' => false, 'sms' => false, 'email' => false],
                'recovery_codes' => [],
            ],
        ]);

        $expectedCode = '#WS-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);

        $this->actingAs($user)
            ->get(route('settings.show', 'security'))
            ->assertOk()
            ->assertSee('Shenali &amp; Dinuka', false)
            ->assertSee('Two-step off')
            ->assertSee($expectedCode)
            ->assertDontSee('Claire &amp; Julian', false)
            ->assertDontSee('2 trusted devices')
            ->assertDontSee('#EVT-4912')
            ->assertDontSee('Today at 10:14 AM');
    }
}
