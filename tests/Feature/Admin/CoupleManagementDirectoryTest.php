<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CoupleManagementDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_lists_only_couples_with_couple_scoped_summary_counts_and_latest_wedding(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Couples Admin']);
        $active = User::factory()->create(['role' => 'couple', 'name' => 'Active Couple']);
        $suspended = User::factory()->suspended()->create(['role' => 'couple', 'name' => 'Suspended Couple']);
        $deactivated = User::factory()->deactivated()->create(['role' => 'couple', 'name' => 'Deactivated Couple']);
        $vendor = User::factory()->suspended()->create(['role' => 'vendor', 'name' => 'Excluded Vendor']);

        Wedding::factory()->create([
            'user_id' => $active->getKey(),
            'title' => 'Undated Celebration',
            'wedding_date' => null,
        ]);
        Wedding::factory()->create([
            'user_id' => $active->getKey(),
            'title' => 'Older Gala',
            'wedding_date' => '2026-11-20',
        ]);
        Wedding::factory()->create([
            'user_id' => $active->getKey(),
            'title' => 'Latest Poruwa',
            'wedding_date' => '2027-02-14',
        ]);
        Wedding::factory()->create([
            'user_id' => $suspended->getKey(),
            'title' => 'Suspended Wedding',
            'wedding_date' => '2027-01-10',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.couples'));

        $response->assertOk()
            ->assertViewIs('admin.couples.index')
            ->assertSee('Couple Management')
            ->assertSee('Total Couples')
            ->assertSee('With Wedding Profile')
            ->assertSee('No Wedding Profile')
            ->assertSee('Active Couple')
            ->assertSee('Suspended Couple')
            ->assertSee('Deactivated Couple')
            ->assertSee('Latest Poruwa')
            ->assertSee('3 wedding profiles')
            ->assertSee('No wedding profile yet')
            ->assertDontSee('Excluded Vendor')
            ->assertDontSee('Older Gala')
            ->assertDontSee('Undated Celebration');

        $response->assertViewHas('counts', fn (array $counts): bool => $counts === [
            'all' => 3,
            'active' => 1,
            'suspended' => 1,
            'deactivated' => 1,
            'with_wedding' => 2,
            'without_wedding' => 1,
        ]);

        $couples = $response->viewData('couples');
        $this->assertSame(3, $couples->total());
        $this->assertEqualsCanonicalizing(
            [$active->getKey(), $suspended->getKey(), $deactivated->getKey()],
            collect($couples->items())->pluck('id')->all(),
        );
        $this->assertNotContains($vendor->getKey(), collect($couples->items())->pluck('id')->all());
        $this->assertSame('Latest Poruwa', $couples->firstWhere('id', $active->getKey())->weddings->first()->title);
    }

    public function test_directory_searches_name_email_and_phone_and_filters_by_status_date_and_wedding_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $nimali = User::factory()->create([
            'role' => 'couple',
            'name' => 'Nimali Perera',
            'email' => 'nimali@example.lk',
            'phone' => '+94 77 123 4567',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-01-15 10:00:00'),
        ]);
        $suspended = User::factory()->suspended()->create([
            'role' => 'couple',
            'name' => 'Suspended Couple',
            'email' => 'suspended@example.lk',
            'phone' => '+94 71 000 0000',
            'created_at' => Carbon::parse('2026-06-20 10:00:00'),
        ]);
        $deactivated = User::factory()->deactivated()->create([
            'role' => 'couple',
            'name' => 'March Couple',
            'email' => 'march@example.lk',
            'phone' => '+94 76 000 0000',
            'created_at' => Carbon::parse('2026-03-05 10:00:00'),
        ]);
        User::factory()->suspended()->create([
            'role' => 'vendor',
            'name' => 'Nimali Vendor',
            'email' => 'nimali.vendor@example.lk',
            'phone' => '+94 77 123 4567',
        ]);

        Wedding::factory()->create(['user_id' => $nimali->getKey()]);
        Wedding::factory()->create(['user_id' => $deactivated->getKey()]);

        foreach (['nimali', 'NIMALI@EXAMPLE.LK', '123 4567'] as $term) {
            $results = $this->actingAs($admin)->get(route('admin.couples', ['q' => $term]))
                ->assertOk()
                ->viewData('couples');

            $this->assertSame(1, $results->total(), 'Search term did not match the couple: '.$term);
            $this->assertSame($nimali->getKey(), $results->items()[0]->getKey());
        }

        $this->assertSame(
            0,
            $this->actingAs($admin)
                ->get(route('admin.couples', ['q' => 'nimali.vendor@example.lk']))
                ->assertOk()
                ->viewData('couples')
                ->total(),
        );

        $suspendedResults = $this->actingAs($admin)->get(route('admin.couples', ['status' => 'suspended']))
            ->assertOk()
            ->viewData('couples');
        $this->assertSame(1, $suspendedResults->total());
        $this->assertSame($suspended->getKey(), $suspendedResults->items()[0]->getKey());

        foreach (['with' => [$nimali->getKey(), $deactivated->getKey()], 'without' => [$suspended->getKey()]] as $profile => $expectedIds) {
            $profileResults = $this->actingAs($admin)
                ->get(route('admin.couples', ['wedding_profile' => $profile]))
                ->assertOk()
                ->viewData('couples');

            $this->assertSame(count($expectedIds), $profileResults->total());
            $this->assertEqualsCanonicalizing($expectedIds, collect($profileResults->items())->pluck('id')->all());
        }

        $dateResults = $this->actingAs($admin)->get(route('admin.couples', [
            'from' => '2026-02-01',
            'to' => '2026-04-30',
        ]))->assertOk()->viewData('couples');
        $this->assertSame(1, $dateResults->total());
        $this->assertSame($deactivated->getKey(), $dateResults->items()[0]->getKey());

        $combined = $this->actingAs($admin)->get(route('admin.couples', [
            'q' => 'perera',
            'status' => 'active',
            'wedding_profile' => 'with',
            'from' => '2026-01-01',
            'to' => '2026-01-31',
        ]))->assertOk()->viewData('couples');
        $this->assertSame(1, $combined->total());
        $this->assertSame($nimali->getKey(), $combined->items()[0]->getKey());

        $invalid = $this->actingAs($admin)->get(route('admin.couples', [
            'wedding_profile' => 'invalid',
            'status' => 'archived',
            'from' => 'not-a-date',
            'to' => '2026-99-99',
        ]))->assertOk();

        $this->assertSame(3, $invalid->viewData('couples')->total());
        $this->assertSame([
            'q' => '',
            'status' => 'all',
            'wedding_profile' => 'all',
            'from' => null,
            'to' => null,
        ], $invalid->viewData('filters'));
    }

    public function test_directory_paginates_fifteen_couples_and_preserves_active_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $createdAt = Carbon::parse('2026-03-10 12:00:00');

        for ($i = 1; $i <= 17; $i++) {
            $couple = User::factory()->create([
                'role' => 'couple',
                'name' => sprintf('Paginated Couple %02d', $i),
                'email' => sprintf('paginated-couple-%02d@example.lk', $i),
                'account_status' => User::ACCOUNT_STATUS_ACTIVE,
                'created_at' => $createdAt,
            ]);
            Wedding::factory()->create(['user_id' => $couple->getKey()]);
        }

        $query = [
            'q' => 'Paginated',
            'status' => 'active',
            'wedding_profile' => 'with',
        ];

        $firstPage = $this->actingAs($admin)->get(route('admin.couples', $query))
            ->assertOk()
            ->assertSee('Showing 1&ndash;15 of 17 couples', false)
            ->viewData('couples');
        $this->assertSame(17, $firstPage->total());
        $this->assertSame(15, $firstPage->perPage());
        $this->assertSame(1, $firstPage->currentPage());
        $this->assertCount(15, $firstPage->items());

        $secondPage = $this->actingAs($admin)->get(route('admin.couples', array_merge($query, ['page' => 2])))
            ->assertOk()
            ->assertSee('Showing 16&ndash;17 of 17 couples', false)
            ->viewData('couples');
        $this->assertSame(2, $secondPage->currentPage());
        $this->assertCount(2, $secondPage->items());

        $previous = (string) $secondPage->previousPageUrl();
        $firstPageUrl = (string) $secondPage->url(1);

        foreach (['q=Paginated', 'status=active', 'wedding_profile=with'] as $expected) {
            $this->assertStringContainsString($expected, $previous);
            $this->assertStringContainsString($expected, $firstPageUrl);
        }
    }

    public function test_sidebar_uses_couple_management_while_legacy_user_management_and_access_controls_remain(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Directory Couple']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Directory Vendor']);

        $couplePage = $this->actingAs($admin)->get(route('admin.couples'))->assertOk();

        $couplePage->assertSee('Couple Management')
            ->assertSee('href="'.route('admin.couples').'"', false)
            ->assertDontSee('User Management')
            ->assertDontSee('href="'.route('admin.users').'"', false);

        $legacyPage = $this->actingAs($admin)->get(route('admin.users'));
        $legacyPage->assertOk()
            ->assertViewIs('admin.users')
            ->assertSee('User Management')
            ->assertSee('Directory Couple')
            ->assertSee('Directory Vendor');

        auth()->logout();
        $this->get(route('admin.couples'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($couple)->get(route('admin.couples'))->assertForbidden();
        $this->actingAs($couple)
            ->post(route('admin.couples.status.update', $couple->getKey()), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'Self-requested change must not be allowed.',
            ])
            ->assertForbidden();

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $couple->fresh()->account_status);
        $this->actingAs($vendor)->get(route('admin.couples'))->assertForbidden();
    }
}
