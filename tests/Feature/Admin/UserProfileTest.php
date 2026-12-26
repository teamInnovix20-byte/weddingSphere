<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_couple_profile_displays_header_linked_wedding_history_and_activity(): void
    {
        Carbon::setTestNow('2026-12-22 10:00:00');

        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Nirmani Jayawardena',
        ]);

        $couple = User::factory()->unverified()->create([
            'role' => 'couple',
            'name' => 'Amaya Perera',
            'email' => 'amaya@example.lk',
            'phone' => '+94 77 111 2222',
            'password' => bcrypt('SecretPass!'),
            'remember_token' => 'private-remember-token',
        ]);

        $wedding = Wedding::factory()->create([
            'user_id' => $couple->getKey(),
            'title' => 'Amaya & Kavinda Poruwa',
            'bride_name' => 'Amaya',
            'groom_name' => 'Kavinda',
            'venue_name' => 'Heritage Pavilion',
            'location' => 'Kandy',
            'status' => 'active',
        ]);

        $couple->accountStatusHistories()->create([
            'previous_status' => User::ACCOUNT_STATUS_ACTIVE,
            'new_status' => User::ACCOUNT_STATUS_SUSPENDED,
            'changed_by' => $admin->getKey(),
            'reason' => 'Unverified payment dispute.',
            'created_at' => Carbon::parse('2026-12-20 09:30:00'),
        ]);

        $logger = app(AuditLogger::class);
        $logger->record([
            'domain' => 'usr',
            'severity' => 'info',
            'action' => 'user.account_status.suspended',
            'title' => 'User Account Suspended',
            'summary' => 'Couple account for Amaya Perera moved from Active to Suspended.',
            'subject_type' => 'user',
            'subject_id' => (string) $couple->getKey(),
            'subject_label' => $couple->name,
        ], $admin);
        $logger->record([
            'domain' => 'usr',
            'severity' => 'info',
            'action' => 'user.unrelated.event',
            'title' => 'Unrelated Account Event',
            'subject_type' => 'user',
            'subject_id' => '999999',
            'subject_label' => 'Someone Else',
        ], $admin);

        $response = $this->actingAs($admin)->get(route('admin.users.show', $couple->getKey()));

        $response->assertOk()
            ->assertViewIs('admin.user-show')
            ->assertSee('Amaya Perera')
            ->assertSee('amaya@example.lk')
            ->assertSee('+94 77 111 2222')
            ->assertSee('Couple')
            ->assertSee('Unverified')
            ->assertSee('Account Overview')
            ->assertSee('Linked Information')
            ->assertSee('Amaya &amp; Kavinda Poruwa', false)
            ->assertSee('Heritage Pavilion')
            ->assertSee('Kandy')
            ->assertSee('Account Status History')
            ->assertSee('Unverified payment dispute.')
            ->assertSee('Nirmani Jayawardena')
            ->assertSee('Relevant System Activity')
            ->assertSee('User Account Suspended')
            ->assertSee('User Management')
            ->assertDontSee('Unrelated Account Event')
            ->assertDontSee((string) $couple->password)
            ->assertDontSee('private-remember-token');

        $response->assertViewHas('weddings', fn ($weddings): bool => $weddings->count() === 1
            && $weddings->first()->getKey() === $wedding->getKey());
        $response->assertViewHas('statusHistory', fn ($history): bool => $history->count() === 1);
        $response->assertViewHas('activityLogs', fn ($logs): bool => $logs->count() === 1);
    }

    public function test_vendor_profile_lists_every_linked_vendor_record_by_user_id(): void
    {
        $vendorUser = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Vendor Owner',
        ]);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Profile Admin']);

        $first = Vendor::factory()->create([
            'user_id' => $vendorUser->getKey(),
            'business_name' => 'Lotus Photography',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'verification_doc_path' => 'private/vendor-doc.pdf',
        ]);
        $second = Vendor::factory()->create([
            'user_id' => $vendorUser->getKey(),
            'business_name' => 'Lotus Events Planning',
            'vendor_type' => 'service',
            'category' => 'planning',
            'location' => 'kandy',
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ]);

        $this->assertNotNull($vendorUser->vendor);
        $this->assertNotSame($first->getKey(), $second->getKey());

        $response = $this->actingAs($admin)->get(route('admin.users.show', $vendorUser->getKey()));

        $response->assertOk()
            ->assertSee('Lotus Photography')
            ->assertSee('Lotus Events Planning')
            ->assertSee('Vendor #'.$first->getKey())
            ->assertSee('Vendor #'.$second->getKey())
            ->assertDontSee('private/vendor-doc.pdf');

        $response->assertViewHas('vendors', fn ($vendors): bool => $vendors->count() === 2);
    }

    public function test_profile_title_escapes_ampersands_once_and_non_admin_viewers_are_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Anne & John']);
        $otherCouple = User::factory()->create(['role' => 'couple', 'name' => 'Other Couple']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Viewer']);

        $this->get(route('admin.users.show', $couple->getKey()))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($otherCouple)
            ->get(route('admin.users.show', $couple->getKey()))
            ->assertForbidden();

        $this->actingAs($vendor)
            ->get(route('admin.users.show', $couple->getKey()))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.users.show', $couple->getKey()))
            ->assertOk()
            ->assertSee('Anne &amp; John', false)
            ->assertDontSee('Anne &amp;amp; John', false)
            ->assertSee('data-status="suspended"', false)
            ->assertSee('data-status="deactivated"', false);

        $directory = $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('data-user="Anne &amp; John"', false)
            ->assertDontSee('Anne &amp;amp; John', false)
            ->getContent();
        $this->assertMatchesRegularExpression('/>\s*AJ\s*</', $directory);
    }

    public function test_admin_profile_is_monitoring_only_and_has_no_status_actions(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Platform Administrator',
            'email' => 'admin@example.lk',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.show', $admin->getKey()));

        $response->assertOk()
            ->assertSee('Platform Administrator')
            ->assertSee('Monitoring only')
            ->assertSee('Administrator account')
            ->assertSee('cannot be suspended, deactivated or removed')
            ->assertDontSee('data-status-open', false)
            ->assertDontSee('Suspend Account')
            ->assertDontSee('Deactivate Account');
    }

    public function test_empty_profile_sections_show_helpful_empty_states(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Profile Viewer']);
        $couple = User::factory()->create(['role' => 'couple']);
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $couple->getKey()))
            ->assertOk()
            ->assertSee('No wedding profile linked')
            ->assertSee('No status changes recorded')
            ->assertSee('No related activity recorded');

        $this->actingAs($admin)
            ->get(route('admin.users.show', $vendor->getKey()))
            ->assertOk()
            ->assertSee('No vendor profiles linked');
    }

    public function test_profile_renders_status_history_in_newest_first_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Audit Admin']);
        $user = User::factory()->deactivated()->create(['role' => 'couple']);

        $user->accountStatusHistories()->create([
            'previous_status' => User::ACCOUNT_STATUS_ACTIVE,
            'new_status' => User::ACCOUNT_STATUS_SUSPENDED,
            'changed_by' => $admin->getKey(),
            'reason' => 'Older reason text',
            'created_at' => Carbon::parse('2026-11-01 08:00:00'),
        ]);
        $user->accountStatusHistories()->create([
            'previous_status' => User::ACCOUNT_STATUS_SUSPENDED,
            'new_status' => User::ACCOUNT_STATUS_DEACTIVATED,
            'changed_by' => $admin->getKey(),
            'reason' => 'Newer reason text',
            'created_at' => Carbon::parse('2026-12-01 08:00:00'),
        ]);

        $history = $this->actingAs($admin)->get(route('admin.users.show', $user->getKey()))
            ->assertOk()
            ->viewData('statusHistory');

        $this->assertSame('Newer reason text', $history->first()->reason);
        $this->assertSame('Older reason text', $history->last()->reason);
    }

    public function test_missing_or_invalid_profile_ids_return_not_found(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Lookup Admin']);

        $this->actingAs($admin)->get('/admin/users/not-a-number')->assertNotFound();
        $this->actingAs($admin)->get(route('admin.users.show', 999999))->assertNotFound();
    }

    public function test_profile_activity_includes_records_where_the_user_is_the_actor(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Activity Admin']);
        $user = User::factory()->create(['role' => 'couple', 'name' => 'Acting User']);
        app(AuditLogger::class)->record([
            'domain' => 'sec',
            'severity' => 'info',
            'action' => 'user.login',
            'title' => 'User Signed In',
            'subject_type' => 'session',
            'subject_id' => 'session-1',
        ], $user);

        $logs = $this->actingAs($admin)->get(route('admin.users.show', $user->getKey()))
            ->assertOk()
            ->assertSee('User Signed In')
            ->viewData('activityLogs');

        $this->assertSame(1, $logs->count());
        $this->assertSame($user->getKey(), $logs->first()->actor_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.login', 'actor_id' => $user->getKey()]);
        $this->assertSame(1, AuditLog::query()->count());
    }
}
