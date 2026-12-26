<?php

namespace Tests\Feature;

use App\Http\Middleware\EnforceIdleTimeout;
use App\Models\AccountActivity;
use App\Models\User;
use App\Models\UserSecuritySetting;
use App\Models\WeddingMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileSettingsBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_profile_and_settings_endpoints(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->patch(route('profile.update'), [])->assertRedirect(route('login'));
        $this->post(route('profile.photo.update'), [])->assertRedirect(route('login'));
        $this->delete(route('profile.photo.destroy'))->assertRedirect(route('login'));
        $this->get(route('profile.download'))->assertRedirect(route('login'));
        $this->post(route('settings.security.password'), [])->assertRedirect(route('login'));
        $this->get(route('settings.security.activity.download'))->assertRedirect(route('login'));
        $this->post(route('settings.sessions.preferences'), [])->assertRedirect(route('login'));
        $this->post(route('settings.sessions.others.destroy'))->assertRedirect(route('login'));
        $this->delete(route('settings.sessions.destroy', 'abc123'))->assertRedirect(route('login'));
        $this->get(route('settings.sessions.history.download'))->assertRedirect(route('login'));
        $this->post(route('settings.billing.update'), [])->assertRedirect(route('login'));
        $this->get(route('settings.billing.download'))->assertRedirect(route('login'));
    }

    public function test_couple_can_view_and_update_profile_wedding_and_members(): void
    {
        $user = User::factory()->create([
            'role' => 'couple',
            'name' => 'Claire & Julian',
            'email' => 'claire@example.lk',
            'phone' => '+94 77 111 2222',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $wedding = $user->weddings()->create([
            'title' => 'Claire & Julian Wedding',
            'bride_name' => 'Claire Senanayake',
            'groom_name' => 'Julian Jayawardena',
            'wedding_date' => now()->addMonths(4)->toDateString(),
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Claire Senanayake')
            ->assertSee('Julian Jayawardena')
            ->assertSee('Not connected')
            ->assertDontSee('199482103982');

        $bride = WeddingMember::query()
            ->where('wedding_id', $wedding->id)
            ->where('role', WeddingMember::ROLE_BRIDE)
            ->firstOrFail();

        $response = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Claire & Julian Updated',
            'email' => 'claire@example.lk',
            'phone' => '+94 77 999 0000',
            'bride_name' => 'Claire Perera',
            'groom_name' => 'Julian Jayawardena',
            'wedding_date' => now()->addMonths(5)->toDateString(),
            'venue_name' => 'Galle Face Hotel',
            'location' => 'Colombo',
            'theme' => 'Ivory & Gold',
            'notes' => 'Morning Poruwa followed by dinner',
            'members' => [
                $bride->id => [
                    'preferred_name' => 'Claire',
                    'email' => 'claire.member@example.lk',
                    'phone' => '+94 77 888 7777',
                    'nic_number' => '199482103999',
                    'province' => 'Western',
                    'address' => 'Colombo 03',
                    'dress_preferences' => 'Osariya, Ivory',
                    'dietary_preferences' => 'Vegetarian, Nut-free',
                    'payment_authority' => WeddingMember::AUTHORITY_MAIN,
                ],
            ],
        ]);

        $response->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Profile updated.');

        $user->refresh();
        $wedding->refresh();
        $bride->refresh();

        $this->assertSame('Claire & Julian Updated', $user->name);
        $this->assertSame('+94 77 999 0000', $user->phone);
        $this->assertSame('Claire Perera', $wedding->bride_name);
        $this->assertSame('Galle Face Hotel', $wedding->venue_name);
        $this->assertSame('Claire Perera', $bride->full_name);
        $this->assertSame('199482103999', $bride->nic_number);
        $this->assertSame(['Osariya', 'Ivory'], $bride->dress_preferences);
        $this->assertSame(['Vegetarian', 'Nut-free'], $bride->dietary_preferences);
        $this->assertSame(WeddingMember::AUTHORITY_MAIN, $bride->payment_authority);
        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_PROFILE_UPDATED,
        ]);
    }

    public function test_changing_email_requires_current_password_and_logs_change(): void
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'email' => 'old@example.lk',
            'email_verified_at' => now(),
            'password' => Hash::make('StrongPass123!'),
        ]);

        $this->actingAs($user)
            ->from(route('profile.show'))
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => 'new@example.lk',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => 'new@example.lk',
                'current_password' => 'StrongPass123!',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Profile updated.');

        $user->refresh();
        $this->assertSame('new@example.lk', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_EMAIL_CHANGED,
        ]);
    }

    public function test_profile_photo_can_be_uploaded_replaced_and_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'couple']);

        $tinyPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=',
            true
        );

        $first = UploadedFile::fake()->createWithContent('avatar1.png', (string) $tinyPng);

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $first])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Profile photo updated.');

        $firstPath = $user->fresh()->profile_photo_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $second = UploadedFile::fake()->createWithContent('avatar2.png', (string) $tinyPng);

        $this->actingAs($user)
            ->post(route('profile.photo.update'), ['photo' => $second])
            ->assertRedirect(route('profile.show'));

        $secondPath = $user->fresh()->profile_photo_path;
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->actingAs($user)
            ->delete(route('profile.photo.destroy'))
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Profile photo removed.');

        $this->assertNull($user->fresh()->profile_photo_path);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_profile_download_returns_json_with_real_account_data(): void
    {
        $user = User::factory()->create(['email' => 'download@example.lk', 'role' => 'couple']);

        $response = $this->actingAs($user)->get(route('profile.download'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/json');

        $payload = json_decode($response->streamedContent(), true);
        $this->assertSame('download@example.lk', $payload['account']['email']);
    }

    public function test_password_can_be_updated_and_activity_is_logged(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldStrongPass1!'),
        ]);

        $this->actingAs($user)
            ->from(route('settings.show', 'security'))
            ->post(route('settings.security.password'), [
                'current_password' => 'WrongPassword!',
                'password' => 'NewStrongPass99!',
                'password_confirmation' => 'NewStrongPass99!',
            ])
            ->assertRedirect(route('settings.show', 'security'))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->post(route('settings.security.password'), [
                'current_password' => 'OldStrongPass1!',
                'password' => 'NewStrongPass99!',
                'password_confirmation' => 'NewStrongPass99!',
            ])
            ->assertRedirect(route('settings.show', 'security'))
            ->assertSessionHas('status', 'Password updated.');

        $this->assertTrue(Hash::check('NewStrongPass99!', $user->fresh()->password));
        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_PASSWORD_CHANGED,
        ]);

        $this->actingAs($user)
            ->get(route('settings.show', 'security'))
            ->assertOk()
            ->assertSee('Two-step off')
            ->assertSee('Password changed')
            ->assertDontSee('Authenticator + SMS')
            ->assertDontSee('4F2A-91C7');

        $download = $this->actingAs($user)->get(route('settings.security.activity.download'));
        $download->assertOk();
        $json = json_decode($download->streamedContent(), true);
        $this->assertSame(1, $json['count']);
        $this->assertSame(AccountActivity::EVENT_PASSWORD_CHANGED, $json['activities'][0]['event']);
    }

    public function test_login_and_logout_record_account_activity(): void
    {
        $user = User::factory()->create([
            'email' => 'audit@example.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'couple',
        ]);

        $this->post(route('login.store'), [
            'email' => 'audit@example.lk',
            'password' => 'WrongPassword',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('account_activities', [
            'email' => 'audit@example.lk',
            'event' => AccountActivity::EVENT_LOGIN_FAILED,
            'status' => AccountActivity::STATUS_FAILED,
        ]);

        $this->post(route('login.store'), [
            'email' => 'audit@example.lk',
            'password' => 'ValidPass123!',
        ])->assertRedirect(route('workspace.overview'));

        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_LOGIN_SUCCESS,
            'status' => AccountActivity::STATUS_SUCCESS,
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_LOGOUT,
        ]);
    }

    public function test_session_preferences_and_revocation_work(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        DB::table('sessions')->insert([
            [
                'id' => 'other-device-1',
                'user_id' => $user->id,
                'ip_address' => '198.51.100.10',
                'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => now()->subMinutes(10)->getTimestamp(),
            ],
            [
                'id' => 'other-device-2',
                'user_id' => $user->id,
                'ip_address' => '198.51.100.11',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => now()->subHours(2)->getTimestamp(),
            ],
            [
                'id' => 'foreign-user-session',
                'user_id' => $otherUser->id,
                'ip_address' => '198.51.100.99',
                'user_agent' => 'Mozilla/5.0 (Linux) Firefox/121.0',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => now()->getTimestamp(),
            ],
        ]);

        $this->actingAs($user)
            ->post(route('settings.sessions.preferences'), [
                'idle_timeout_minutes' => 15,
                'require_password_for_payments' => '1',
                'login_alerts_email' => '1',
                'login_alerts_failed' => '1',
            ])
            ->assertRedirect(route('settings.show', 'sessions'))
            ->assertSessionHas('status', 'Session settings saved.');

        $setting = UserSecuritySetting::query()->findOrFail($user->id);
        $this->assertSame(15, $setting->idle_timeout_minutes);
        $this->assertTrue($setting->require_password_for_payments);
        $this->assertTrue($setting->login_alerts_email);
        $this->assertFalse($setting->login_alerts_whatsapp);
        $this->assertTrue($setting->login_alerts_failed);

        // Cannot delete another user's session.
        $this->actingAs($user)
            ->delete(route('settings.sessions.destroy', 'foreign-user-session'))
            ->assertRedirect(route('settings.show', 'sessions'))
            ->assertSessionHasErrors('session');
        $this->assertDatabaseHas('sessions', ['id' => 'foreign-user-session']);

        // Can delete one own session.
        $this->actingAs($user)
            ->delete(route('settings.sessions.destroy', 'other-device-1'))
            ->assertRedirect(route('settings.show', 'sessions'))
            ->assertSessionHas('status', 'Device signed out.');
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-1']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-device-2']);

        // Can revoke remaining other sessions.
        $this->actingAs($user)
            ->post(route('settings.sessions.others.destroy'))
            ->assertRedirect(route('settings.show', 'sessions'));
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-2']);
        $this->assertDatabaseHas('sessions', ['id' => 'foreign-user-session']);

        $this->actingAs($user)
            ->get(route('settings.show', 'sessions'))
            ->assertOk()
            ->assertSee('Locks after 15 minutes');
    }

    public function test_idle_timeout_middleware_logs_user_out(): void
    {
        $user = User::factory()->create();
        UserSecuritySetting::query()->create([
            'user_id' => $user->id,
            'idle_timeout_minutes' => 15,
        ]);

        $this->actingAs($user)
            ->withSession([EnforceIdleTimeout::SESSION_KEY => now()->subMinutes(16)->getTimestamp()])
            ->get(route('profile.show'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('account_activities', [
            'user_id' => $user->id,
            'event' => AccountActivity::EVENT_LOGOUT,
        ]);
    }

    public function test_billing_profile_saves_locally_without_fake_gateway_or_invoices(): void
    {
        $user = User::factory()->create(['email' => 'billing@example.lk']);

        $this->actingAs($user)
            ->post(route('settings.billing.update'), [
                'billing_name' => 'Senanayake Weddings',
                'vat_number' => '134567890-7000',
                'address' => '14/2 Alfred Place',
                'city' => 'Colombo 03',
                'invoice_email' => 'Finance@Example.lk',
                'invoice_notes' => 'Include reference #WS-101',
            ])
            ->assertRedirect(route('settings.show', 'billing'))
            ->assertSessionHas('status', 'Billing details saved.');

        $this->assertDatabaseHas('user_billing_profiles', [
            'user_id' => $user->id,
            'billing_name' => 'Senanayake Weddings',
            'vat_number' => '134567890-7000',
            'invoice_email' => 'finance@example.lk',
        ]);

        $this->actingAs($user)
            ->get(route('settings.show', 'billing'))
            ->assertOk()
            ->assertSee('Senanayake Weddings')
            ->assertSee('Pending verification')
            ->assertSee('No invoices have been issued yet.')
            ->assertDontSee('Visa •••• 4242')
            ->assertDontSee('INV-2026-0412');

        $download = $this->actingAs($user)->get(route('settings.billing.download'));
        $download->assertOk();
        $payload = json_decode($download->streamedContent(), true);
        $this->assertFalse($payload['payment_gateway_connected']);
        $this->assertSame('unverified', $payload['vat_verification_status']);
        $this->assertSame([], $payload['invoices']);
    }

    public function test_csv_exports_and_remember_token_rotation_work(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldStrongPass1!'),
            'remember_token' => 'initial-token-value',
        ]);

        // Password change rotates remember_token
        $this->actingAs($user)
            ->patch(route('settings.security.password'), [
                'current_password' => 'OldStrongPass1!',
                'password' => 'NewStrongPass99!',
                'password_confirmation' => 'NewStrongPass99!',
            ])
            ->assertRedirect(route('settings.show', 'security'));

        $afterPassword = $user->fresh()->remember_token;
        $this->assertNotSame('initial-token-value', $afterPassword);

        // Revoking other sessions rotates remember_token again
        $this->actingAs($user)
            ->delete(route('settings.sessions.others.destroy'))
            ->assertRedirect(route('settings.show', 'sessions'));

        $this->assertNotSame($afterPassword, $user->fresh()->remember_token);

        // Activity CSV export works
        $activityCsv = $this->actingAs($user)->get(route('settings.security.activity.export'));
        $activityCsv->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $activityCsv->headers->get('content-type'));
        $this->assertStringContainsString('password_changed', $activityCsv->streamedContent());

        // Sign-in history CSV export works
        $sessionCsv = $this->actingAs($user)->get(route('settings.sessions.export'));
        $sessionCsv->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $sessionCsv->headers->get('content-type'));
        $this->assertStringContainsString('sessions_revoked', $sessionCsv->streamedContent());
    }

    public function test_failed_login_warning_and_new_device_in_app_alerts_fire(): void
    {
        $user = User::factory()->create([
            'email' => 'alerts@example.lk',
            'password' => Hash::make('ValidPass123!'),
            'role' => 'couple',
        ]);

        // 3 failed attempts trigger a single in-app security alert
        for ($i = 0; $i < 3; $i++) {
            $this->withServerVariables(['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0'])
                ->post(route('login.store'), [
                    'email' => 'alerts@example.lk',
                    'password' => 'WrongPassword!',
                ]);
        }

        $this->assertSame(1, $user->notifications()->where('data->meta->variant', 'failed_attempts')->count());

        // First successful login from Windows • Chrome does not fire new-device alert
        $this->withServerVariables(['HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0'])
            ->post(route('login.store'), [
                'email' => 'alerts@example.lk',
                'password' => 'ValidPass123!',
            ])
            ->assertRedirect(route('workspace.overview'));

        $this->assertSame(0, $user->notifications()->where('data->meta->variant', 'new_device')->count());

        $this->post(route('logout'));

        // Login from a different device triggers new-device alert
        $this->withServerVariables(['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1'])
            ->post(route('login.store'), [
                'email' => 'alerts@example.lk',
                'password' => 'ValidPass123!',
            ])
            ->assertRedirect(route('workspace.overview'));

        $this->assertSame(1, $user->notifications()->where('data->meta->variant', 'new_device')->count());
    }

    public function test_connected_accounts_page_shows_honest_deferred_states(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.show', 'connected'))
            ->assertOk()
            ->assertSee('0 apps connected')
            ->assertSee('Not connected')
            ->assertDontSee('18 events synced')
            ->assertDontSee('4 apps connected');
    }
}
