<?php

namespace Tests\Feature;

use App\Models\AccountActivity;
use App\Models\User;
use App\Models\UserSecuritySetting;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_service_matches_rfc6238_test_vector(): void
    {
        $totp = app(TotpService::class);
        // Official RFC 6238 SHA-1 test key: "12345678901234567890" -> Base32
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', $totp->codeAt($secret, 59));
        $this->assertTrue($totp->verify($secret, '287082', 0, 59));
        $this->assertFalse($totp->verify($secret, '000000', 0, 59));
    }

    public function test_user_can_setup_confirm_with_valid_code_and_reject_wrong_code(): void
    {
        $user = User::factory()->create([
            'email' => 'tfa@example.lk',
            'password' => Hash::make('StrongPass123!'),
        ]);

        // Start setup -> secret saved, NOT confirmed yet
        $this->actingAs($user)
            ->post(route('settings.security.two-factor.setup'))
            ->assertRedirect(route('settings.show', 'security'));

        $setting = UserSecuritySetting::query()->findOrFail($user->id);
        $this->assertNotNull($setting->two_factor_secret);
        $this->assertNull($setting->two_factor_confirmed_at);
        $this->assertFalse($setting->hasTwoFactorEnabled());

        // Setup screen displays manual key & otpauth URI
        $this->actingAs($user)
            ->get(route('settings.show', 'security'))
            ->assertOk()
            ->assertSee('Manual Setup Key')
            ->assertSee('otpauth://totp/');

        // Wrong code does not confirm 2FA
        $this->actingAs($user)
            ->post(route('settings.security.two-factor.confirm'), ['code' => '000000'])
            ->assertRedirect(route('settings.show', 'security'))
            ->assertSessionHasErrors('code');

        $this->assertFalse($setting->fresh()->hasTwoFactorEnabled());

        // Right code enables 2FA and flashes 10 recovery codes once
        $validCode = app(TotpService::class)->codeAt($setting->two_factor_secret);

        $confirm = $this->actingAs($user)
            ->post(route('settings.security.two-factor.confirm'), ['code' => $validCode]);

        $confirm->assertRedirect(route('settings.show', 'security'))
            ->assertSessionHas('two_factor_recovery_codes');

        $plainCodes = session('two_factor_recovery_codes');
        $this->assertCount(10, $plainCodes);

        $setting->refresh();
        $this->assertTrue($setting->hasTwoFactorEnabled());
        $this->assertSame(10, $setting->unusedRecoveryCodeCount());
        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_TWO_FACTOR_ENABLED,
        ]);
    }

    public function test_login_challenge_blocks_dashboard_until_valid_totp_code(): void
    {
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user = User::factory()->create([
            'role' => 'couple',
            'email' => 'challenge@example.lk',
            'password' => Hash::make('StrongPass123!'),
        ]);

        UserSecuritySetting::query()->create([
            'user_id' => $user->id,
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'recovery_codes' => $totp->hashRecoveryCodes($totp->generateRecoveryCodes(10)),
        ]);

        // Password succeeds -> parked in challenge, NOT authenticated
        $this->post(route('login.store'), [
            'email' => 'challenge@example.lk',
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
        $this->get(route('workspace.overview'))->assertRedirect(route('login'));

        // Wrong challenge code stays guest and records failed attempt
        $this->post(route('two-factor.challenge.store'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        // Valid TOTP completes sign-in
        $validCode = $totp->codeAt($secret);
        $this->post(route('two-factor.challenge.store'), ['code' => $validCode])
            ->assertRedirect(route('workspace.overview'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_LOGIN_SUCCESS,
        ]);
    }

    public function test_recovery_code_works_once_then_fails_and_regenerate_invalidates_old_codes(): void
    {
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $plainCodes = $totp->generateRecoveryCodes(10);

        $user = User::factory()->create([
            'role' => 'couple',
            'email' => 'recovery@example.lk',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $setting = UserSecuritySetting::query()->create([
            'user_id' => $user->id,
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'recovery_codes' => $totp->hashRecoveryCodes($plainCodes),
        ]);

        // Login using first recovery code
        $this->post(route('login.store'), [
            'email' => 'recovery@example.lk',
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.challenge.store'), [
            'recovery_code' => $plainCodes[0],
        ])->assertRedirect(route('workspace.overview'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(9, $setting->fresh()->unusedRecoveryCodeCount());

        // Logout and confirm reused recovery code fails
        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => 'recovery@example.lk',
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.challenge.store'), [
            'recovery_code' => $plainCodes[0],
        ])->assertSessionHasErrors('recovery_code');

        $this->assertGuest();

        // Regenerate recovery codes requires current password
        $this->actingAs($user)
            ->post(route('settings.security.recovery-codes.regenerate'), [
                'current_password' => 'WrongPassword!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->post(route('settings.security.recovery-codes.regenerate'), [
                'current_password' => 'StrongPass123!',
            ])
            ->assertRedirect(route('settings.show', 'security'))
            ->assertSessionHas('two_factor_recovery_codes');

        $newCodes = session('two_factor_recovery_codes');
        $this->assertCount(10, $newCodes);
        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_RECOVERY_CODES_REGENERATED,
        ]);

        // Old unused code no longer works
        $this->assertFalse($totp->consumeRecoveryCode($setting->fresh(), $plainCodes[1]));
        // New code works
        $this->assertTrue($totp->consumeRecoveryCode($setting->fresh(), $newCodes[0]));
    }

    public function test_disabling_two_factor_requires_password_and_logs_event(): void
    {
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();

        $user = User::factory()->create([
            'password' => Hash::make('StrongPass123!'),
        ]);

        $setting = UserSecuritySetting::query()->create([
            'user_id' => $user->id,
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'recovery_codes' => $totp->hashRecoveryCodes($totp->generateRecoveryCodes(10)),
        ]);

        // Missing or wrong password fails
        $this->actingAs($user)
            ->delete(route('settings.security.two-factor.destroy'), [])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->delete(route('settings.security.two-factor.destroy'), [
                'current_password' => 'WrongPass!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue($setting->fresh()->hasTwoFactorEnabled());

        // Wrong optional TOTP code fails
        $this->actingAs($user)
            ->delete(route('settings.security.two-factor.destroy'), [
                'current_password' => 'StrongPass123!',
                'code' => '000000',
            ])
            ->assertSessionHasErrors('code');

        $this->assertTrue($setting->fresh()->hasTwoFactorEnabled());

        // Right password disables 2FA
        $this->actingAs($user)
            ->delete(route('settings.security.two-factor.destroy'), [
                'current_password' => 'StrongPass123!',
            ])
            ->assertRedirect(route('settings.show', 'security'))
            ->assertSessionHas('status', 'Two-factor authentication has been disabled.');

        $setting->refresh();
        $this->assertFalse($setting->hasTwoFactorEnabled());
        $this->assertNull($setting->two_factor_secret);
        $this->assertNull($setting->recovery_codes);
        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_TWO_FACTOR_DISABLED,
        ]);
    }
}
