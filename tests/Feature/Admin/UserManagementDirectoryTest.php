<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UserManagementDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_renders_live_summary_cards_tabs_and_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Monitor']);
        User::factory()->create(['role' => 'couple', 'name' => 'Active Couple']);
        User::factory()->suspended()->create(['role' => 'vendor', 'name' => 'Suspended Vendor']);
        User::factory()->deactivated()->create(['role' => 'couple', 'name' => 'Deactivated Couple']);

        $response = $this->actingAs($admin)->get(route('admin.users'));

        $response->assertOk()
            ->assertViewIs('admin.users')
            ->assertSee('User Management')
            ->assertSee('Total Users')
            ->assertSee('Active')
            ->assertSee('Suspended')
            ->assertSee('Deactivated')
            ->assertSee('Couples')
            ->assertSee('Vendors')
            ->assertSee('Admin Accounts')
            ->assertSee('All Accounts')
            ->assertSee('aria-label="View profile for Active Couple"', false)
            ->assertSee('Monitoring only')
            ->assertSee('Email verified');

        $response->assertViewHas('counts', function (array $counts): bool {
            return $counts === [
                'all' => 4,
                'active' => 2,
                'suspended' => 1,
                'deactivated' => 1,
                'couple' => 2,
                'vendor' => 1,
                'admin' => 1,
            ];
        });

        $users = $response->viewData('users');
        $this->assertSame(4, $users->total());
    }

    public function test_type_tabs_filter_accounts_by_role(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([
            'couple' => $couple,
            'vendor' => $vendor,
            'admin' => $admin,
        ] as $type => $expected) {
            $users = $this->actingAs($admin)->get(route('admin.users', ['type' => $type]))
                ->assertOk()
                ->viewData('users');

            $this->assertSame(1, $users->total());
            $this->assertSame($expected->getKey(), $users->items()[0]->getKey());
        }

        $all = $this->actingAs($admin)->get(route('admin.users'))->assertOk()->viewData('users');
        $this->assertSame(3, $all->total());
    }

    public function test_search_matches_name_email_and_phone_but_not_unrelated_private_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Directory Admin']);
        $target = User::factory()->create([
            'name' => 'Nimali Perera',
            'email' => 'nimali.perera@example.lk',
            'phone' => '+94 77 123 4567',
            'role' => 'couple',
        ]);
        User::factory()->create([
            'name' => 'Other Person',
            'email' => 'other@example.lk',
            'phone' => '+94 71 000 0000',
            'role' => 'couple',
        ]);

        foreach (['nimali', 'NIMALI.PERERA@EXAMPLE.LK', '123 4567'] as $term) {
            $users = $this->actingAs($admin)->get(route('admin.users', ['q' => $term]))
                ->assertOk()
                ->viewData('users');

            $this->assertSame(1, $users->total());
            $this->assertSame($target->getKey(), $users->items()[0]->getKey());
        }

        $this->assertSame(0, $this->actingAs($admin)->get(route('admin.users', ['q' => 'password']))->viewData('users')->total());
    }

    public function test_status_and_registration_date_filters_are_applied(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'created_at' => Carbon::parse('2026-12-22 10:00:00'),
        ]);
        $oldSuspended = User::factory()->suspended()->create([
            'name' => 'Old Suspended',
            'created_at' => Carbon::parse('2026-01-10 10:00:00'),
        ]);
        $newSuspended = User::factory()->suspended()->create([
            'name' => 'New Suspended',
            'created_at' => Carbon::parse('2026-06-15 10:00:00'),
        ]);
        $oldActive = User::factory()->create([
            'name' => 'Old Active',
            'created_at' => Carbon::parse('2026-01-12 10:00:00'),
        ]);

        $statusUsers = $this->actingAs($admin)->get(route('admin.users', ['status' => 'suspended']))
            ->assertOk()
            ->viewData('users');
        $this->assertSame(2, $statusUsers->total());
        $this->assertEqualsCanonicalizing(
            [$oldSuspended->getKey(), $newSuspended->getKey()],
            collect($statusUsers->items())->pluck('id')->all(),
        );

        $dateUsers = $this->actingAs($admin)->get(route('admin.users', [
            'from' => '2026-01-01',
            'to' => '2026-01-31',
        ]))->assertOk()->viewData('users');
        $this->assertSame(2, $dateUsers->total());
        $this->assertEqualsCanonicalizing(
            [$oldSuspended->getKey(), $oldActive->getKey()],
            collect($dateUsers->items())->pluck('id')->all(),
        );

        $combined = $this->actingAs($admin)->get(route('admin.users', [
            'status' => 'suspended',
            'from' => '2026-06-01',
            'to' => '2026-06-30',
        ]))->assertOk()->viewData('users');
        $this->assertSame(1, $combined->total());
        $this->assertSame($newSuspended->getKey(), $combined->items()[0]->getKey());
    }

    public function test_invalid_filter_values_are_ignored_safely(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Filter Admin']);
        User::factory()->count(2)->create(['role' => 'couple']);

        $response = $this->actingAs($admin)->get(route('admin.users', [
            'type' => 'unknown-role',
            'status' => 'not-a-status',
            'from' => 'not-a-date',
            'to' => '2026-99-99',
        ]));

        $response->assertOk();
        $this->assertSame(3, $response->viewData('users')->total());
        $this->assertSame('all', $response->viewData('filters')['type']);
        $this->assertSame('all', $response->viewData('filters')['status']);
        $this->assertNull($response->viewData('filters')['from']);
        $this->assertNull($response->viewData('filters')['to']);
    }

    public function test_pagination_preserves_active_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Pagination Admin']);
        $created = Carbon::parse('2026-03-10 12:00:00');

        User::factory()->count(18)->create([
            'name' => 'Paginated User',
            'role' => 'couple',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => $created,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users', [
            'type' => 'couple',
            'status' => 'active',
            'q' => 'Paginated',
            'from' => '2026-03-01',
            'to' => '2026-03-31',
            'page' => 2,
        ]));

        $response->assertOk();
        $users = $response->viewData('users');
        $this->assertSame(18, $users->total());
        $this->assertSame(2, $users->currentPage());
        $this->assertSame(15, $users->perPage());
        $this->assertCount(3, $users->items());

        $previous = (string) $users->previousPageUrl();
        $next = (string) $users->url(1);

        foreach (['type=couple', 'status=active', 'q=Paginated', 'from=2026-03-01', 'to=2026-03-31'] as $expected) {
            $this->assertStringContainsString($expected, $previous);
            $this->assertStringContainsString($expected, $next);
        }
    }

    public function test_admin_rows_offer_only_view_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Protected Admin']);
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Manageable Couple']);

        $response = $this->actingAs($admin)->get(route('admin.users'))->assertOk();
        $html = $response->getContent();

        $this->assertStringNotContainsString('data-user="'.$admin->name.'"', $html);
        $this->assertStringContainsString('data-user="'.$couple->name.'"', $html);
        $this->assertStringContainsString('Monitoring only', $html);
        $this->assertStringContainsString(route('admin.users.show', $admin->getKey()), $html);

        // The couple can be suspended or deactivated, while the admin cannot.
        $this->assertSame(2, substr_count($html, 'data-user="'.$couple->name.'"'));
        $this->assertStringNotContainsString('Suspend '.$admin->name, $html);
        $this->assertStringNotContainsString('Deactivate '.$admin->name, $html);

        // Compact desktop action controls stay on one line without wrapping.
        $this->assertStringContainsString('xl:flex-nowrap', $html);
        $this->assertStringContainsString('View <svg', $html);
        $this->assertStringNotContainsString('View Profile', $html);
    }

    public function test_guest_and_non_admin_sessions_cannot_access_the_directory(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Viewer']);
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Active Couple']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Viewer']);

        $this->get(route('admin.users'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($couple)
            ->get(route('admin.users'))
            ->assertForbidden();

        $this->actingAs($vendor)
            ->get(route('admin.users'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee($couple->name)
            ->assertSee($vendor->name)
            ->assertSee('Admin Viewer');
    }

    public function test_unknown_roles_and_statuses_are_displayed_gracefully(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Role Admin']);
        User::factory()->create([
            'role' => 'planner',
            'account_status' => 'pending_review',
            'name' => 'Future Role User',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users'))->assertOk();

        $response->assertSee('Future Role User')
            ->assertSee('Planner')
            ->assertSee('Pending review');
        $this->assertSame(2, $response->viewData('users')->total());
    }

    public function test_empty_states_and_reset_filters_are_shown(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Empty State Admin']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['q' => 'no-such-user']))
            ->assertOk()
            ->assertSee('No users found');

        User::factory()->create(['name' => 'Existing User']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['q' => 'no-such-user']))
            ->assertOk()
            ->assertSee('No users found')
            ->assertSee('Reset filters')
            ->assertSee('Clear filters');
    }
}
