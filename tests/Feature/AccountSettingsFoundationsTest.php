<?php

namespace Tests\Feature;

use App\Models\AccountActivity;
use App\Models\User;
use App\Models\UserSecuritySetting;
use App\Models\WeddingMember;
use App\Services\AccountActivityLogger;
use App\Services\AccountSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountSettingsFoundationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_and_settings_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('wedding_members'));
        $this->assertTrue(Schema::hasTable('user_security_settings'));
        $this->assertTrue(Schema::hasTable('account_activities'));
        $this->assertTrue(Schema::hasColumn('user_security_settings', 'two_factor_confirmed_at'));
        $this->assertTrue(Schema::hasColumn('account_activities', 'device_label'));
    }

    public function test_security_settings_are_lazily_created_with_defaults(): void
    {
        $user = User::factory()->create();
        $service = app(AccountSettingsService::class);

        $this->assertDatabaseCount('user_security_settings', 0);

        $first = $service->securitySettings($user);
        $second = $service->securitySettings($user);

        $this->assertSame($first->user_id, $second->user_id);
        $this->assertDatabaseCount('user_security_settings', 1);
        $this->assertSame(30, $first->idle_timeout_minutes);
        $this->assertTrue($first->require_password_for_payments);
        $this->assertTrue($first->login_alerts_email);
        $this->assertFalse($first->login_alerts_whatsapp);
        $this->assertTrue($first->login_alerts_failed);
        $this->assertFalse($first->hasTwoFactorEnabled());
        $this->assertSame(0, $first->unusedRecoveryCodeCount());
        $this->assertInstanceOf(UserSecuritySetting::class, $user->fresh()->securitySetting);
    }

    public function test_wedding_members_are_backfilled_from_bride_and_groom_names(): void
    {
        $user = User::factory()->create();
        $wedding = $user->weddings()->create([
            'title' => 'Claire & Julian',
            'bride_name' => 'Claire Senanayake',
            'groom_name' => 'Julian Jayawardena',
            'wedding_date' => now()->addMonths(3)->toDateString(),
        ]);

        $service = app(AccountSettingsService::class);

        $members = $service->ensureWeddingMembers($wedding);
        $service->ensureWeddingMembers($wedding);

        $this->assertCount(2, $members);
        $this->assertDatabaseCount('wedding_members', 2);
        $this->assertSame(WeddingMember::ROLE_BRIDE, $members[0]->role);
        $this->assertSame('Claire Senanayake', $members[0]->full_name);
        $this->assertSame(WeddingMember::ROLE_GROOM, $members[1]->role);
        $this->assertSame('Julian Jayawardena', $members[1]->full_name);
        $this->assertSame(2, $wedding->fresh()->members()->count());
        $this->assertSame($wedding->id, $service->activeWeddingFor($user)?->id);
    }

    public function test_sensitive_member_and_two_factor_fields_are_encrypted_at_rest(): void
    {
        $user = User::factory()->create();
        $wedding = $user->weddings()->create([
            'title' => 'Test Wedding',
            'bride_name' => 'Bride Name',
            'groom_name' => 'Groom Name',
        ]);

        $member = $wedding->members()->create([
            'role' => WeddingMember::ROLE_BRIDE,
            'full_name' => 'Bride Name',
            'nic_number' => '199482103982',
        ]);

        $settings = app(AccountSettingsService::class)->securitySettings($user);
        $settings->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $rawMember = (array) DB::table('wedding_members')->where('id', $member->id)->first();
        $rawSettings = (array) DB::table('user_security_settings')->where('user_id', $user->id)->first();

        $this->assertNotSame('199482103982', $rawMember['nic_number']);
        $this->assertNotSame('JBSWY3DPEHPK3PXP', $rawSettings['two_factor_secret']);
        $this->assertSame('199482103982', $member->fresh()->nic_number);
        $this->assertTrue($settings->fresh()->hasTwoFactorEnabled());
        $this->assertArrayNotHasKey('two_factor_secret', $settings->fresh()->toArray());
    }

    public function test_activity_logger_records_request_context_and_labels_events(): void
    {
        $user = User::factory()->create(['email' => 'couple@example.com']);

        $request = Request::create('/login', 'POST');
        $request->headers->set('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36');
        $request->server->set('REMOTE_ADDR', '203.0.113.10');

        $activity = app(AccountActivityLogger::class)->log(
            $user,
            AccountActivity::EVENT_LOGIN_SUCCESS,
            ['method' => 'password'],
            request: $request,
        );

        $this->assertSame($user->id, $activity->user_id);
        $this->assertSame('couple@example.com', $activity->email);
        $this->assertSame('203.0.113.10', $activity->ip_address);
        $this->assertSame('Windows • Chrome', $activity->device_label);
        $this->assertSame(['method' => 'password'], $activity->meta);
        $this->assertSame('Signed in', $activity->eventLabel());
        $this->assertNotNull($activity->created_at);
        $this->assertDatabaseCount('account_activities', 1);
        $this->assertSame(1, $user->accountActivities()->count());
    }

    public function test_failed_activity_logger_entry_works_without_a_user(): void
    {
        $request = Request::create('/login', 'POST');
        $request->headers->set('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) Firefox/121.0');

        $activity = app(AccountActivityLogger::class)->log(
            null,
            AccountActivity::EVENT_LOGIN_FAILED,
            ['reason' => 'credentials'],
            status: AccountActivity::STATUS_FAILED,
            email: 'unknown@example.com',
            request: $request,
        );

        $this->assertNull($activity->user_id);
        $this->assertSame('unknown@example.com', $activity->email);
        $this->assertSame('failed', $activity->status);
        $this->assertSame('Linux • Firefox', $activity->device_label);
        $this->assertSame('Failed sign-in', $activity->eventLabel());
    }

    public function test_profile_and_settings_pages_still_load_after_route_extraction(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('profile.show'))->assertOk();

        foreach (['security', 'notifications', 'connected', 'billing', 'sessions'] as $section) {
            $this->actingAs($user)->get(route('settings.show', $section))->assertOk();
        }
    }
}
