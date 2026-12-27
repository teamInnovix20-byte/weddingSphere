<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class VendorManagementDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_lists_vendor_accounts_grouped_by_account_with_live_counts_tabs_and_guidelines(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Directory Admin']);
        User::factory()->create(['role' => 'couple', 'name' => 'Excluded Couple']);

        $multi = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Nimali Studio Owner',
            'email' => 'nimali.studio@example.lk',
            'phone' => '+94 77 123 4567',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-04-10 10:00:00'),
        ]);

        Vendor::factory()->create([
            'user_id' => $multi->getKey(),
            'business_name' => 'Lotus Heritage Studio',
            'category' => 'photography',
            'vendor_type' => 'portfolio',
            'verification_status' => 'pending',
            'created_at' => Carbon::parse('2026-04-10 10:05:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $multi->getKey(),
            'business_name' => 'Lotus Gala Cinema',
            'category' => 'videography',
            'vendor_type' => 'portfolio',
            'verification_status' => 'approved',
            'created_at' => Carbon::parse('2026-04-10 10:06:00'),
        ]);

        $suspended = User::factory()->suspended()->create([
            'role' => 'vendor',
            'name' => 'Suspended Sounds',
            'email' => 'suspended.sounds@example.lk',
            'created_at' => Carbon::parse('2026-05-02 10:00:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $suspended->getKey(),
            'business_name' => 'Suspended Sounds Storefront',
            'verification_status' => 'pending',
        ]);

        $deactivated = User::factory()->deactivated()->create([
            'role' => 'vendor',
            'name' => 'Deactivated Vendor',
            'email' => 'deactivated.vendor@example.lk',
            'created_at' => Carbon::parse('2026-03-01 10:00:00'),
        ]);

        $pendingActive = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Pending Active Vendor',
            'email' => 'pending.active@example.lk',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-02-14 10:00:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $pendingActive->getKey(),
            'business_name' => 'Pending Active Floral',
            'verification_status' => 'pending',
            'vendor_type' => 'service',
            'category' => 'catering',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.vendors'));

        $response->assertOk()
            ->assertViewIs('admin.vendors.index')
            ->assertSee('Vendor Management')
            ->assertSee('Vendor Management Guidelines')
            ->assertSee('CSV Export')
            ->assertSee('Total Vendors')
            ->assertSee('Active Accounts')
            ->assertSee('Suspended Accounts')
            ->assertSee('Deactivated Accounts')
            ->assertSee('Verified Vendors')
            ->assertSee('Pending Verification')
            ->assertSee('All Vendors')
            ->assertSee('Active Vendors')
            ->assertSee('Suspended Vendors')
            ->assertSee('Deactivated Vendors')
            ->assertSee('Vendor ID')
            ->assertSee('View Profile')
            ->assertSee('Nimali Studio Owner')
            ->assertSee('nimali.studio@example.lk')
            ->assertSee('Lotus Heritage Studio')
            ->assertSee('2 business listings linked')
            ->assertSee('Suspended Sounds')
            ->assertSee('Deactivated Vendor')
            ->assertSee('No business profile')
            ->assertSee('id="vendorGuidelinesDialog"', false)
            ->assertSee('data-vendor-guidelines-open', false)
            ->assertSee('data-dialog-close', false)
            ->assertSee("closest('[data-dialog-close]')", false)
            ->assertSee('Purpose of Vendor Management')
            ->assertSee('Vendor Management vs Vendor Applications')
            ->assertSee('Account Statuses')
            ->assertSee('Verification, Activation & Public Visibility')
            ->assertSee('How Account Controls Work')
            ->assertSee('Handling Vendor Information')
            ->assertSee('CSV Export')
            ->assertSee('Close Guidelines')
            ->assertDontSee('Excluded Couple');

        $response->assertViewHas('counts', fn (array $counts): bool => $counts === [
            'all' => 4,
            'active' => 2,
            'suspended' => 1,
            'deactivated' => 1,
            'verified' => 1,
            'pending_verification' => 2,
        ]);

        $vendors = $response->viewData('vendors');
        $this->assertSame(4, $vendors->total());
        $this->assertTrue($vendors->first()->relationLoaded('vendors'));
        $this->assertEqualsCanonicalizing(
            [$multi->getKey(), $suspended->getKey(), $deactivated->getKey(), $pendingActive->getKey()],
            collect($vendors->items())->pluck('id')->all(),
        );

        $rows = collect($vendors->items())->keyBy('id');
        $this->assertCount(2, $rows[$multi->getKey()]->vendors);
        $this->assertSame('Lotus Heritage Studio', $rows[$multi->getKey()]->vendors->first()->business_name);
        $this->assertCount(1, $rows[$suspended->getKey()]->vendors);
        $this->assertCount(0, $rows[$deactivated->getKey()]->vendors);

        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression(
            '/data-row="'.$multi->getKey().'".*?Verified.*?<\/article>/s',
            $html,
            'An account with any approved listing must be shown as Verified even when its primary listing is pending.',
        );
    }

    public function test_directory_searches_name_business_email_phone_and_vendor_id_and_filters_by_category_subcategory_status_verification_and_dates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $alpha = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Alpha Bridal Atelier',
            'email' => 'alpha@example.lk',
            'phone' => '+94 77 111 2222',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-01-15 10:00:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $alpha->getKey(),
            'business_name' => 'Alpha Couture House',
            'category' => 'bridal-dressing',
            'vendor_type' => 'portfolio',
            'verification_status' => 'approved',
        ]);

        $beta = User::factory()->suspended()->create([
            'role' => 'vendor',
            'name' => 'Beta Sound Crew',
            'email' => 'beta@example.lk',
            'phone' => '+94 71 333 4444',
            'created_at' => Carbon::parse('2026-03-20 10:00:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $beta->getKey(),
            'business_name' => 'Beta Sound & Light',
            'category' => 'sound-systems',
            'vendor_type' => 'rental',
            'verification_status' => 'pending',
        ]);

        $gamma = User::factory()->deactivated()->create([
            'role' => 'vendor',
            'name' => 'Gamma Planner',
            'email' => 'gamma@example.lk',
            'phone' => '+94 76 555 6666',
            'created_at' => Carbon::parse('2026-06-05 10:00:00'),
        ]);

        User::factory()->create([
            'role' => 'couple',
            'name' => 'Alpha Couple',
            'email' => 'alpha.couple@example.lk',
            'phone' => '+94 77 111 2222',
        ]);

        foreach ([
            'Alpha Bridal' => $alpha,
            'couture' => $alpha,
            'ALPHA@EXAMPLE.LK' => $alpha,
            '333 4444' => $beta,
            'sound & light' => $beta,
            'Vendor #'.$gamma->getKey() => $gamma,
            '#'.$gamma->getKey() => $gamma,
        ] as $term => $expected) {
            $results = $this->actingAs($admin)
                ->get(route('admin.vendors', ['q' => $term]))
                ->assertOk()
                ->viewData('vendors');

            $this->assertSame(1, $results->total(), 'Search term did not match the vendor account: '.$term);
            $this->assertSame($expected->getKey(), $results->items()[0]->getKey(), 'Unexpected search match for: '.$term);
        }

        foreach (['alpha.couple@example.lk', 'no-such-vendor'] as $term) {
            $this->assertSame(
                0,
                $this->actingAs($admin)
                    ->get(route('admin.vendors', ['q' => $term]))
                    ->assertOk()
                    ->viewData('vendors')
                    ->total(),
            );
        }

        $cases = [
            [['category' => 'bridal-dressing'], [$alpha->getKey()]],
            [['subcategory' => 'rental'], [$beta->getKey()]],
            [['status' => 'suspended'], [$beta->getKey()]],
            [['verification' => 'approved'], [$alpha->getKey()]],
            [['verification' => 'pending'], [$beta->getKey()]],
            [['verification' => 'none'], [$gamma->getKey()]],
            [['from' => '2026-02-01', 'to' => '2026-04-30'], [$beta->getKey()]],
            [[
                'q' => 'beta',
                'category' => 'sound-systems',
                'subcategory' => 'rental',
                'status' => 'suspended',
                'verification' => 'pending',
                'from' => '2026-03-01',
                'to' => '2026-03-31',
            ], [$beta->getKey()]],
        ];

        foreach ($cases as [$query, $expectedIds]) {
            $results = $this->actingAs($admin)
                ->get(route('admin.vendors', $query))
                ->assertOk()
                ->viewData('vendors');

            $this->assertSame(count($expectedIds), $results->total(), 'Unexpected result count for filters: '.json_encode($query));
            $this->assertEqualsCanonicalizing(
                $expectedIds,
                collect($results->items())->pluck('id')->all(),
                'Unexpected vendors for filters: '.json_encode($query),
            );
        }

        $invalid = $this->actingAs($admin)->get(route('admin.vendors', [
            'status' => 'archived',
            'category' => 'not-a-category',
            'subcategory' => 'weird',
            'verification' => 'maybe',
            'from' => 'bad-date',
            'to' => '2026-99-99',
        ]))->assertOk();

        $this->assertSame(3, $invalid->viewData('vendors')->total());
        $this->assertSame([
            'q' => '',
            'status' => 'all',
            'category' => null,
            'subcategory' => 'all',
            'verification' => 'all',
            'from' => null,
            'to' => null,
        ], $invalid->viewData('filters'));
    }

    public function test_directory_paginates_fifteen_vendor_accounts_and_preserves_active_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $createdAt = Carbon::parse('2026-03-10 12:00:00');

        for ($i = 1; $i <= 17; $i++) {
            User::factory()->create([
                'role' => 'vendor',
                'name' => sprintf('Paginated Vendor %02d', $i),
                'email' => sprintf('paginated-vendor-%02d@example.lk', $i),
                'account_status' => User::ACCOUNT_STATUS_ACTIVE,
                'created_at' => $createdAt,
            ]);
        }

        $query = [
            'q' => 'Paginated',
            'status' => 'active',
            'verification' => 'none',
        ];

        $firstPage = $this->actingAs($admin)->get(route('admin.vendors', $query))
            ->assertOk()
            ->assertSee('Showing 1&ndash;15 of 17 vendor accounts', false)
            ->viewData('vendors');
        $this->assertSame(17, $firstPage->total());
        $this->assertSame(15, $firstPage->perPage());
        $this->assertSame(1, $firstPage->currentPage());
        $this->assertCount(15, $firstPage->items());

        $secondPage = $this->actingAs($admin)->get(route('admin.vendors', array_merge($query, ['page' => 2])))
            ->assertOk()
            ->assertSee('Showing 16&ndash;17 of 17 vendor accounts', false)
            ->viewData('vendors');
        $this->assertSame(2, $secondPage->currentPage());
        $this->assertCount(2, $secondPage->items());

        $previous = (string) $secondPage->previousPageUrl();
        $firstPageUrl = (string) $secondPage->url(1);

        foreach (['q=Paginated', 'status=active', 'verification=none'] as $expected) {
            $this->assertStringContainsString($expected, $previous);
            $this->assertStringContainsString($expected, $firstPageUrl);
        }
    }

    public function test_sidebar_links_to_vendor_management_while_legacy_user_management_and_admin_controls_remain(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Directory Couple']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Directory Vendor']);

        $vendorPage = $this->actingAs($admin)->get(route('admin.vendors'))->assertOk();

        $vendorPage->assertSee('Vendor Management')
            ->assertSee('href="'.route('admin.vendors').'"', false)
            ->assertDontSee('href="'.route('admin.users').'"', false);

        $legacyPage = $this->actingAs($admin)->get(route('admin.users'));
        $legacyPage->assertOk()
            ->assertViewIs('admin.users')
            ->assertSee('User Management')
            ->assertSee('Directory Couple')
            ->assertSee('Directory Vendor');

        auth()->logout();
        $this->get(route('admin.vendors'))->assertRedirect(route('login'));
        $this->get(route('admin.vendors.export'))->assertRedirect(route('login'));
        $this->get(route('admin.vendors.show', $vendor->getKey()))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($couple)->get(route('admin.vendors'))->assertForbidden();
        $this->actingAs($couple)->get(route('admin.vendors.export'))->assertForbidden();
        $this->actingAs($vendor)->get(route('admin.vendors'))->assertForbidden();
        $this->actingAs($couple)
            ->post(route('admin.vendors.status.update', $vendor->getKey()), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'Self-requested change must not be allowed.',
            ])
            ->assertForbidden();
        $this->actingAs($vendor)
            ->post(route('admin.vendors.status.update', $vendor->getKey()), [
                'status' => User::ACCOUNT_STATUS_SUSPENDED,
                'reason' => 'Self-requested change must not be allowed.',
            ])
            ->assertForbidden();

        $this->assertSame(User::ACCOUNT_STATUS_ACTIVE, $vendor->fresh()->account_status);
        $this->assertSame(0, $vendor->accountStatusHistories()->count());
    }
}
