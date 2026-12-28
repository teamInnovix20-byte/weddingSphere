<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorCategory;
use App\Services\AuditLogger;
use Database\Seeders\VendorCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        VendorCategory::clearCache();
    }

    protected function tearDown(): void
    {
        VendorCategory::clearCache();

        parent::tearDown();
    }

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ]);
    }

    public function test_seeder_populates_exact_22_canonical_categories_and_is_idempotent_without_overwriting_edits(): void
    {
        $this->seed(VendorCategorySeeder::class);

        $this->assertSame(22, VendorCategory::count());
        $this->assertSame(11, VendorCategory::where('classification', 'portfolio')->count());
        $this->assertSame(6, VendorCategory::where('classification', 'service')->count());
        $this->assertSame(5, VendorCategory::where('classification', 'rental')->count());
        $this->assertSame(22, VendorCategory::where('is_active', true)->count());

        foreach (Vendor::CLASSIFICATIONS as $classification => $group) {
            foreach ($group['categories'] as $slug => $label) {
                $row = VendorCategory::query()->where('slug', $slug)->first();
                $this->assertNotNull($row, "Missing canonical category slug: {$slug}");
                $this->assertSame($classification, $row->classification);
                $this->assertSame($label, $row->name);
            }
        }

        // Simulate an Admin editing a category before reseeding.
        $photo = VendorCategory::query()->where('slug', 'photography')->firstOrFail();
        $photo->update([
            'name' => 'Photography & Stills',
            'description' => 'Admin-managed description.',
            'is_active' => false,
            'sort_order' => 999,
        ]);

        // Re-running seeder must not duplicate rows or overwrite Admin edits.
        $this->seed(VendorCategorySeeder::class);

        $this->assertSame(22, VendorCategory::count());
        $photo->refresh();
        $this->assertSame('Photography & Stills', $photo->name);
        $this->assertSame('Admin-managed description.', $photo->description);
        $this->assertFalse($photo->is_active);
        $this->assertSame(999, $photo->sort_order);
    }

    public function test_guests_and_non_admins_cannot_access_category_management_or_export(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $category = VendorCategory::firstOrFail();

        $this->get(route('admin.categories'))->assertRedirect(route('login'));
        $this->get(route('admin.categories.export'))->assertRedirect(route('login'));
        $this->post(route('admin.categories.store'), ['name' => 'Test Cat', 'classification' => 'portfolio'])
            ->assertRedirect(route('login'));

        foreach (['couple', 'vendor'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            ]);

            $this->actingAs($user)->get(route('admin.categories'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.categories.show', $category->id))->assertForbidden();
            $this->actingAs($user)->get(route('admin.categories.export'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.categories.store'), [
                'name' => 'Blocked Cat '.$role,
                'classification' => 'portfolio',
            ])->assertForbidden();
            $this->actingAs($user)->put(route('admin.categories.update', $category->id), [
                'name' => 'Hacked',
                'sort_order' => 1,
            ])->assertForbidden();
            $this->actingAs($user)->post(route('admin.categories.status.update', $category->id), [
                'status' => 'inactive',
            ])->assertForbidden();
            $this->actingAs($user)->post(route('admin.categories.order.update', $category->id), [
                'sort_order' => 5,
            ])->assertForbidden();
        }
    }

    public function test_directory_shows_real_data_tabs_search_filters_sorting_pagination_and_fixed_sidebar(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeAdmin();

        $inactive = VendorCategory::query()->where('slug', 'generator-rental')->firstOrFail();
        $inactive->update(['is_active' => false]);

        // Add vendors (including one legacy alias 'venues' -> wedding-halls).
        Vendor::factory()->create(['category' => 'wedding-halls', 'verification_status' => 'approved', 'activation_status' => 'active']);
        Vendor::factory()->create(['category' => 'venues', 'verification_status' => 'approved', 'activation_status' => 'active']);
        Vendor::factory()->create(['category' => 'photography', 'verification_status' => 'pending', 'activation_status' => 'not_ready']);

        $response = $this->actingAs($admin)
            ->get(route('admin.categories'))
            ->assertOk()
            ->assertSee('Total Categories')
            ->assertSee('Active Categories')
            ->assertSee('Classifications')
            ->assertSee('Vendor Listings')
            ->assertSee('Wedding Halls')
            ->assertSee('System Activity &amp; Audit Logs', false)
            // Fictional legacy copy must be gone.
            ->assertDontSee('Categories &amp; Subcategories', false)
            ->assertDontSee('Total Subcategories')
            ->assertDontSee('Commission Rate Range')
            ->assertDontSee('DRC / CAA')
            ->assertDontSee('Weighted platform yield');

        // Sidebar link must not use clipping `truncate` on nav labels.
        $this->assertMatchesRegularExpression('/<span[^>]*class="[^"]*break-words[^"]*"[^>]*>\s*Categories\s*<\/span>/', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<span[^>]*class="[^"]*truncate[^"]*"[^>]*>\s*System Activity &amp; Audit Logs\s*<\/span>/', $response->getContent());

        // Pagination: 22 total with 15 per page => page 2 has 7.
        $page2 = $this->actingAs($admin)
            ->get(route('admin.categories', ['page' => 2]))
            ->assertOk();
        $this->assertCount(7, $page2->viewData('categories'));

        // Classification tab filter.
        $rental = $this->actingAs($admin)
            ->get(route('admin.categories', ['classification' => 'rental']))
            ->assertOk();
        $this->assertSame(5, $rental->viewData('categories')->total());

        // Status filter.
        $inactiveRes = $this->actingAs($admin)
            ->get(route('admin.categories', ['status' => 'inactive']))
            ->assertOk();
        $this->assertSame(1, $inactiveRes->viewData('categories')->total());
        $inactiveRes->assertSee('Generator Rental');

        // Search filter (by slug).
        $searchRes = $this->actingAs($admin)
            ->get(route('admin.categories', ['q' => 'poruwa-suppliers']))
            ->assertOk();
        $this->assertSame(1, $searchRes->viewData('categories')->total());
        $searchRes->assertSee('Poruwa Suppliers');

        // Sort by vendor count folds legacy alias 'venues' into 'wedding-halls' (2 listings).
        $sorted = $this->actingAs($admin)
            ->get(route('admin.categories', ['sort' => 'vendors_desc']))
            ->assertOk();
        $this->assertSame('wedding-halls', $sorted->viewData('categories')->first()->slug);
        $this->assertSame(2, $sorted->viewData('vendorCounts')['wedding-halls']);
    }

    public function test_admin_can_create_edit_reorder_deactivate_and_reactivate_category_with_audit_logs(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeAdmin();

        // Duplicate canonical name / alias slug / invalid classification rejected.
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'photography',
            'classification' => 'portfolio',
        ])->assertSessionHasErrors('name');

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Venues',
            'classification' => 'portfolio',
        ])->assertSessionHasErrors('name');

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Magic Shows',
            'classification' => 'invalid-type',
        ])->assertSessionHasErrors('classification');

        // Valid creation.
        $createRes = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Live Wedding Painting',
            'classification' => 'portfolio',
            'description' => 'On-site canvas painters capturing ceremonies.',
            'icon' => 'award',
            'is_active' => '1',
            'sort_order' => 5,
        ]);

        $created = VendorCategory::query()->where('slug', 'live-wedding-painting')->firstOrFail();
        $createRes->assertRedirect(route('admin.categories.show', $created->id));
        $this->assertTrue($created->is_active);
        $this->assertSame('portfolio', $created->classification);
        $this->assertSame(5, $created->sort_order);

        // Slug and classification immutability enforced on update.
        $this->actingAs($admin)->put(route('admin.categories.update', $created->id), [
            'name' => 'Live Wedding Painting',
            'slug' => 'tampered-slug',
            'sort_order' => 5,
        ])->assertSessionHasErrors('slug');

        $this->actingAs($admin)->put(route('admin.categories.update', $created->id), [
            'name' => 'Live Wedding Painting',
            'classification' => 'rental',
            'sort_order' => 5,
        ])->assertSessionHasErrors('classification');

        // Valid edit preserves slug & classification.
        $this->actingAs($admin)->put(route('admin.categories.update', $created->id), [
            'name' => 'Live Event Painting',
            'description' => 'Updated live painting description.',
            'icon' => 'star',
            'sort_order' => 15,
        ])->assertSessionHasNoErrors();

        $created->refresh();
        $this->assertSame('live-wedding-painting', $created->slug);
        $this->assertSame('portfolio', $created->classification);
        $this->assertSame('Live Event Painting', $created->name);
        $this->assertSame('star', $created->icon);
        $this->assertSame(15, $created->sort_order);

        // Reorder explicitly.
        $this->actingAs($admin)->post(route('admin.categories.order.update', $created->id), [
            'sort_order' => 25,
        ])->assertSessionHasNoErrors();
        $this->assertSame(25, $created->fresh()->sort_order);

        // Deactivate -> repeated deactivate rejected -> reactivate.
        $this->actingAs($admin)->post(route('admin.categories.status.update', $created->id), [
            'status' => 'inactive',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($created->fresh()->is_active);

        $this->actingAs($admin)->post(route('admin.categories.status.update', $created->id), [
            'status' => 'inactive',
        ])->assertSessionHasErrors('status');

        $this->actingAs($admin)->post(route('admin.categories.status.update', $created->id), [
            'status' => 'active',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($created->fresh()->is_active);

        // Verify central AuditLogger entries and intact hash chain.
        $actions = AuditLog::query()->where('subject_type', 'vendor_category')->pluck('action')->all();
        $this->assertContains('vendor.category.created', $actions);
        $this->assertContains('vendor.category.updated', $actions);
        $this->assertContains('vendor.category.reordered', $actions);
        $this->assertContains('vendor.category.deactivated', $actions);
        $this->assertContains('vendor.category.activated', $actions);
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_deterministic_directional_reordering_handles_ties_and_boundaries(): void
    {
        $admin = $this->makeAdmin();

        $alpha = VendorCategory::query()->create(['name' => 'Alpha Cat', 'slug' => 'alpha-cat', 'classification' => 'portfolio', 'is_active' => true, 'sort_order' => 0]);
        $beta = VendorCategory::query()->create(['name' => 'Beta Cat', 'slug' => 'beta-cat', 'classification' => 'portfolio', 'is_active' => true, 'sort_order' => 0]);
        $gamma = VendorCategory::query()->create(['name' => 'Gamma Cat', 'slug' => 'gamma-cat', 'classification' => 'portfolio', 'is_active' => true, 'sort_order' => 0]);

        // Moving the very first item up is a safe no-op.
        $this->actingAs($admin)->post(route('admin.categories.order.update', $alpha->id), ['direction' => 'up'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['alpha-cat', 'beta-cat', 'gamma-cat'], VendorCategory::query()->ordered()->pluck('slug')->all());

        // Moving Beta up swaps cleanly with Alpha and normalizes tied orders (10, 20, 30).
        $this->actingAs($admin)->post(route('admin.categories.order.update', $beta->id), ['direction' => 'up'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['beta-cat', 'alpha-cat', 'gamma-cat'], VendorCategory::query()->ordered()->pluck('slug')->all());

        // Moving Gamma down when already last is a safe no-op.
        $this->actingAs($admin)->post(route('admin.categories.order.update', $gamma->id), ['direction' => 'down'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['beta-cat', 'alpha-cat', 'gamma-cat'], VendorCategory::query()->ordered()->pluck('slug')->all());

        // Moving Beta down swaps back with Alpha.
        $this->actingAs($admin)->post(route('admin.categories.order.update', $beta->id), ['direction' => 'down'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['alpha-cat', 'beta-cat', 'gamma-cat'], VendorCategory::query()->ordered()->pluck('slug')->all());
    }

    public function test_category_details_header_groups_actions_on_one_desktop_row_and_vendor_profile_header_does_not_truncate_name_or_break_email(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeAdmin();
        $cat = VendorCategory::query()->where('slug', 'photography')->firstOrFail();

        $detailHtml = $this->actingAs($admin)
            ->get(route('admin.categories.show', $cat->id))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<div[^>]*xl:flex-nowrap[^>]*role="group"[^>]*aria-label="Category actions"[^>]*>.*?Back to Categories.*?Edit.*?Deactivate.*?<\/div>/s',
            $detailHtml,
        );

        $longVendorUser = User::factory()->create([
            'name' => 'WeddingSphere Heritage Partner Studio Colombo',
            'email' => 'demo.vendor.kalutara-palm-shade-honeymoons@example.lk',
            'role' => 'vendor',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ]);
        Vendor::factory()->create(['user_id' => $longVendorUser->id]);

        $vendorHtml = $this->actingAs($admin)
            ->get(route('admin.vendors.show', $longVendorUser->id))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/aria-label="Vendor profile header".*?<h2[^>]*class="[^"]*break-words[^"]*"[^>]*>WeddingSphere Heritage Partner Studio Colombo<\/h2>/s',
            $vendorHtml,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/aria-label="Vendor profile header".*?<h2[^>]*class="[^"]*truncate[^"]*"[^>]*>/s',
            $vendorHtml,
        );
        $this->assertMatchesRegularExpression(
            '/aria-label="Vendor profile header".*?sm:whitespace-nowrap[^>]*>demo\.vendor\.kalutara-palm-shade-honeymoons@example\.lk<\/p>/s',
            $vendorHtml,
        );
    }

    public function test_category_details_displays_real_vendor_and_application_stats(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeAdmin();

        $cat = VendorCategory::query()->where('slug', 'photography')->firstOrFail();
        $vendor = Vendor::factory()->create([
            'category' => 'photography',
            'business_name' => 'Kandy Lens House',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);
        VendorApplication::factory()->forVendor($vendor)->create([
            'category' => 'photography',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.categories.show', $cat->id))
            ->assertOk()
            ->assertSee('Photography')
            ->assertSee('Kandy Lens House')
            ->assertSee('Usage Statistics')
            ->assertDontSee('Change History');
    }

    public function test_csv_export_respects_filters_includes_bom_and_neutralises_formulas(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeAdmin();

        VendorCategory::query()->create([
            'name' => '=SUM(1,2) Custom',
            'slug' => 'formula-custom',
            'classification' => 'service',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.categories.export', ['classification' => 'service', 'q' => 'formula']))
            ->assertOk();

        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $raw = $response->streamedContent();
        $this->assertTrue(str_starts_with($raw, "\xEF\xBB\xBF"));

        $csv = substr($raw, 3);
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $csv);
        rewind($stream);
        $rows = [];
        while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        $this->assertSame([
            'Category ID',
            'Category Name',
            'Slug',
            'Classification',
            'Status',
            'Vendor Listing Count',
            'Display Order',
            'Created Date',
            'Updated Date',
        ], $rows[0]);
        $this->assertCount(2, $rows); // header + formula-custom
        $this->assertSame("'=SUM(1,2) Custom", $rows[1][1]);
        $this->assertSame('formula-custom', $rows[1][2]);
        $this->assertSame('Performance & Service', $rows[1][3]);
        $this->assertSame('Active', $rows[1][4]);
    }

    public function test_dynamic_category_works_end_to_end_across_registration_discovery_and_deactivation(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeAdmin();

        // 1. Admin creates a brand-new active category with zero source code edits.
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Live Wedding Painting',
            'classification' => 'portfolio',
            'description' => 'Live canvas artistry during ceremonies.',
            'icon' => 'award',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        // 2. Vendor registration page offers the new category.
        $this->get(route('vendor.register'))
            ->assertOk()
            ->assertSee('live-wedding-painting')
            ->assertSee('Live Wedding Painting');

        // 3. Vendor registers using the new dynamic category.
        $this->post(route('vendor.register.store'), [
            'vendor_type' => 'portfolio',
            'category' => 'live-wedding-painting',
            'business_name' => 'Ceylon Canvas Live Art',
            'name' => 'Amaya Painter',
            'location' => 'colombo',
            'price_min' => 85000,
            'phone' => '+94 77 555 1234',
            'br_number' => 'BR-LIVE-ART-01',
            'description' => 'Bespoke live painting of Poruwa and reception moments.',
            'email' => 'liveart@example.lk',
            'password' => 'StrongPass#123',
            'password_confirmation' => 'StrongPass#123',
            'terms_accepted' => '1',
        ])->assertRedirect(route('vendor.dashboard'));

        $vendor = Vendor::query()->where('business_name', 'Ceylon Canvas Live Art')->firstOrFail();
        $this->assertSame('live-wedding-painting', $vendor->category);
        $this->assertSame('Live Wedding Painting', $vendor->category_label);

        $application = VendorApplication::query()->where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('Live Wedding Painting', $application->category_label);

        // 4. Once approved + active, the vendor appears in public Explore Vendors under the new category.
        $vendor->update([
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);
        $application->update(['status' => 'approved']);

        $this->get(route('vendors.explore', ['category' => 'live-wedding-painting']))
            ->assertOk()
            ->assertSee('Live Wedding Painting')
            ->assertSee('Ceylon Canvas Live Art');

        // 5. Admin views the dynamic category inside Vendor Applications & Vendor Management.
        $this->actingAs($admin)
            ->get(route('admin.vendor-applications', ['category' => 'live-wedding-painting', 'status' => 'all']))
            ->assertOk()
            ->assertSee('Ceylon Canvas Live Art');

        $this->actingAs($admin)
            ->get(route('admin.vendors', ['category' => 'live-wedding-painting']))
            ->assertOk()
            ->assertSee('Ceylon Canvas Live Art');

        // 6. Deactivating the category prevents new registrations while preserving existing vendor & visibility.
        $cat = VendorCategory::query()->where('slug', 'live-wedding-painting')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.categories.status.update', $cat->id), [
            'status' => 'inactive',
        ])->assertSessionHasNoErrors();

        auth()->logout();

        $this->get(route('vendor.register'))
            ->assertOk()
            ->assertDontSee('live-wedding-painting');

        $this->post(route('vendor.register.store'), [
            'vendor_type' => 'portfolio',
            'category' => 'live-wedding-painting',
            'business_name' => 'Blocked Second Canvas',
            'name' => 'Blocked Owner',
            'location' => 'colombo',
            'price_min' => 50000,
            'phone' => '+94 77 555 9999',
            'br_number' => 'BR-BLOCK-02',
            'description' => 'Should be rejected because category is inactive.',
            'email' => 'blocked.liveart@example.lk',
            'password' => Hash::make('unused'),
            'password_confirmation' => Hash::make('unused'),
            'terms_accepted' => '1',
        ])->assertSessionHasErrors('category');

        // Existing vendor remains intact and directly resolvable on Explore Vendors.
        $this->assertTrue($vendor->fresh()->isPubliclyVisible());
        $this->get(route('vendors.explore', ['category' => 'live-wedding-painting']))
            ->assertOk()
            ->assertSee('Ceylon Canvas Live Art');
    }

    private function asyncOrderHeaders(): array
    {
        return [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
            'X-Admin-Async-Order' => '1',
        ];
    }

    public function test_async_order_update_returns_structured_json_swaps_adjacent_categories_and_records_audit(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeAdmin();

        $ordered = VendorCategory::query()->ordered()->get()->values();
        /** @var VendorCategory $neighbor */
        $neighbor = $ordered[0];
        /** @var VendorCategory $moved */
        $moved = $ordered[1];

        $neighborOld = $neighbor->sort_order;
        $movedOld = $moved->sort_order;
        $auditCountBefore = AuditLog::count();

        $response = $this->actingAs($admin)
            ->withHeaders($this->asyncOrderHeaders())
            ->post(route('admin.categories.order.update', $moved->getKey()), ['direction' => 'up']);

        $response->assertOk();
        $this->assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'));

        $payload = $response->json();
        $this->assertIsArray($payload);
        $this->assertTrue($payload['ok']);
        $this->assertTrue($payload['changed']);
        $this->assertSame(sprintf('Display order updated for "%s".', $moved->name), $payload['message']);
        $this->assertSame((int) $moved->getKey(), $payload['moved_id']);
        $this->assertSame((int) $neighbor->getKey(), $payload['neighbor_id']);
        $this->assertSame((int) $moved->getKey(), $payload['category']['id']);
        $this->assertSame($moved->name, $payload['category']['name']);
        $this->assertSame((int) $movedOld, $payload['category']['previous_sort_order']);
        $this->assertSame((int) $neighborOld, $payload['category']['sort_order']);

        $changes = collect($payload['changes'])->keyBy('id');
        $this->assertCount(2, $changes);
        $this->assertSame((int) $neighborOld, $changes[(int) $moved->getKey()]['sort_order']);
        $this->assertSame((int) $movedOld, $changes[(int) $neighbor->getKey()]['sort_order']);

        $this->assertSame((int) $neighborOld, $moved->fresh()->sort_order);
        $this->assertSame((int) $movedOld, $neighbor->fresh()->sort_order);
        $this->assertSame(
            [(int) $moved->getKey(), (int) $neighbor->getKey()],
            VendorCategory::query()->ordered()->limit(2)->pluck('id')->map(fn ($id): int => (int) $id)->all(),
        );

        $this->assertSame($auditCountBefore + 1, AuditLog::count());
        $latestAudit = AuditLog::query()->latest('id')->firstOrFail();
        $this->assertSame('vendor.category.reordered', $latestAudit->action);
        $this->assertSame((string) $moved->getKey(), $latestAudit->subject_id);
        $this->assertSame((int) $movedOld, $latestAudit->metadata['previous_sort_order']);
        $this->assertSame((int) $neighborOld, $latestAudit->metadata['new_sort_order']);
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);

        // Moving the new first item up is an honest async boundary no-op.
        $first = VendorCategory::query()->ordered()->firstOrFail();
        $auditCountAtBoundary = AuditLog::count();
        $boundary = $this->actingAs($admin)
            ->withHeaders($this->asyncOrderHeaders())
            ->post(route('admin.categories.order.update', $first->getKey()), ['direction' => 'up']);

        $boundary->assertOk();
        $boundaryPayload = $boundary->json();
        $this->assertTrue($boundaryPayload['ok']);
        $this->assertFalse($boundaryPayload['changed']);
        $this->assertSame('Display order is already at the boundary.', $boundaryPayload['message']);
        $this->assertNull($boundaryPayload['neighbor_id']);
        $this->assertSame([], $boundaryPayload['changes']);
        $this->assertNull($boundaryPayload['category']);
        $this->assertSame($auditCountAtBoundary, AuditLog::count());
        $this->assertSame((int) $first->sort_order, (int) $first->fresh()->sort_order);
    }

    public function test_order_update_keeps_laravel_redirect_and_flash_fallback_for_non_async_requests(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeAdmin();

        $ordered = VendorCategory::query()->ordered()->get()->values();
        /** @var VendorCategory $neighbor */
        $neighbor = $ordered[0];
        /** @var VendorCategory $moved */
        $moved = $ordered[1];

        $plain = $this->actingAs($admin)
            ->from(route('admin.categories'))
            ->post(route('admin.categories.order.update', $moved->getKey()), ['direction' => 'up']);

        $plain->assertRedirect(route('admin.categories'));
        $plain->assertSessionHas('status', sprintf('Display order updated for "%s".', $moved->name));
        $this->assertSame((int) $neighbor->sort_order, (int) $moved->fresh()->sort_order);

        // Accept: application/json alone is not an async ordering opt-in.
        $jsonWithoutOptIn = $this->actingAs($admin)
            ->from(route('admin.categories'))
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'application/json',
            ])
            ->post(route('admin.categories.order.update', $moved->getKey()), ['direction' => 'down']);

        $jsonWithoutOptIn->assertRedirect(route('admin.categories'));
        $jsonWithoutOptIn->assertSessionHas('status', sprintf('Display order updated for "%s".', $moved->name));
        $this->assertSame((int) $moved->sort_order, (int) $moved->fresh()->sort_order);
    }

    public function test_async_order_update_validates_payload_and_handles_explicit_sort_order(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeAdmin();
        $category = VendorCategory::query()->where('slug', 'photography')->firstOrFail();

        $this->actingAs($admin)
            ->withHeaders($this->asyncOrderHeaders())
            ->post(route('admin.categories.order.update', $category->getKey()), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('sort_order');

        $this->actingAs($admin)
            ->withHeaders($this->asyncOrderHeaders())
            ->post(route('admin.categories.order.update', $category->getKey()), ['direction' => 'sideways'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('direction');

        $previous = $category->sort_order;
        $response = $this->actingAs($admin)
            ->withHeaders($this->asyncOrderHeaders())
            ->post(route('admin.categories.order.update', $category->getKey()), ['sort_order' => 777]);

        $response->assertOk();
        $payload = $response->json();
        $this->assertTrue($payload['ok']);
        $this->assertTrue($payload['changed']);
        $this->assertNull($payload['neighbor_id']);
        $this->assertSame(777, $payload['category']['sort_order']);
        $this->assertSame((int) $previous, $payload['category']['previous_sort_order']);
        $this->assertSame(
            [['id' => (int) $category->getKey(), 'sort_order' => 777]],
            $payload['changes'],
        );
        $this->assertSame(777, $category->fresh()->sort_order);
    }

    public function test_async_order_update_normalizes_tied_orders_and_returns_all_changed_rows(): void
    {
        $admin = $this->makeAdmin();

        $alpha = VendorCategory::query()->create(['name' => 'Alpha Cat', 'slug' => 'alpha-cat', 'classification' => 'portfolio', 'is_active' => true, 'sort_order' => 0]);
        $beta = VendorCategory::query()->create(['name' => 'Beta Cat', 'slug' => 'beta-cat', 'classification' => 'portfolio', 'is_active' => true, 'sort_order' => 0]);
        $gamma = VendorCategory::query()->create(['name' => 'Gamma Cat', 'slug' => 'gamma-cat', 'classification' => 'portfolio', 'is_active' => true, 'sort_order' => 0]);

        $response = $this->actingAs($admin)
            ->withHeaders($this->asyncOrderHeaders())
            ->post(route('admin.categories.order.update', $beta->getKey()), ['direction' => 'up']);

        $response->assertOk();
        $payload = $response->json();
        $this->assertTrue($payload['changed']);
        $this->assertSame((int) $beta->getKey(), $payload['moved_id']);
        $this->assertSame((int) $alpha->getKey(), $payload['neighbor_id']);

        $changes = collect($payload['changes'])->keyBy('id');
        $this->assertCount(3, $changes);
        $this->assertSame(10, $changes[(int) $beta->getKey()]['sort_order']);
        $this->assertSame(20, $changes[(int) $alpha->getKey()]['sort_order']);
        $this->assertSame(30, $changes[(int) $gamma->getKey()]['sort_order']);

        $this->assertSame(['beta-cat', 'alpha-cat', 'gamma-cat'], VendorCategory::query()->ordered()->pluck('slug')->all());
        $this->assertSame(10, $beta->fresh()->sort_order);
        $this->assertSame(20, $alpha->fresh()->sort_order);
        $this->assertSame(30, $gamma->fresh()->sort_order);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'vendor.category.reordered',
            'subject_id' => (string) $beta->getKey(),
        ]);
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_async_order_update_uses_global_order_when_filtered_view_hides_the_neighbor(): void
    {
        $admin = $this->makeAdmin();

        $alpha = VendorCategory::query()->create(['name' => 'Alpha Cat', 'slug' => 'alpha-cat', 'classification' => 'portfolio', 'is_active' => true, 'sort_order' => 10]);
        $beta = VendorCategory::query()->create(['name' => 'Beta Cat', 'slug' => 'beta-cat', 'classification' => 'service', 'is_active' => true, 'sort_order' => 20]);
        $gamma = VendorCategory::query()->create(['name' => 'Gamma Cat', 'slug' => 'gamma-cat', 'classification' => 'portfolio', 'is_active' => true, 'sort_order' => 30]);

        // On a portfolio-filtered page Alpha is followed by Gamma, but the
        // backend swaps with the global neighbor Beta from the service tab.
        $response = $this->actingAs($admin)
            ->withHeaders($this->asyncOrderHeaders())
            ->post(route('admin.categories.order.update', $alpha->getKey()), ['direction' => 'down']);

        $response->assertOk();
        $payload = $response->json();
        $this->assertTrue($payload['changed']);
        $this->assertSame((int) $alpha->getKey(), $payload['moved_id']);
        $this->assertSame((int) $beta->getKey(), $payload['neighbor_id']);

        $changes = collect($payload['changes'])->keyBy('id');
        $this->assertCount(2, $changes);
        $this->assertSame(20, $changes[(int) $alpha->getKey()]['sort_order']);
        $this->assertSame(10, $changes[(int) $beta->getKey()]['sort_order']);
        $this->assertSame(20, $alpha->fresh()->sort_order);
        $this->assertSame(10, $beta->fresh()->sort_order);
        $this->assertSame(30, $gamma->fresh()->sort_order);

        $this->assertSame(
            ['beta-cat', 'alpha-cat', 'gamma-cat'],
            VendorCategory::query()->ordered()->pluck('slug')->all(),
        );
        $this->assertSame(
            ['alpha-cat', 'gamma-cat'],
            VendorCategory::query()->where('classification', 'portfolio')->ordered()->pluck('slug')->all(),
        );
    }

    public function test_async_order_update_rejects_guests_and_non_admins(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $category = VendorCategory::query()->firstOrFail();

        $this->withHeaders($this->asyncOrderHeaders())
            ->post(route('admin.categories.order.update', $category->getKey()), ['direction' => 'down'])
            ->assertUnauthorized();

        $vendorUser = User::factory()->create([
            'role' => 'vendor',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ]);

        $this->actingAs($vendorUser)
            ->withHeaders($this->asyncOrderHeaders())
            ->post(route('admin.categories.order.update', $category->getKey()), ['direction' => 'down'])
            ->assertForbidden();
    }
}
