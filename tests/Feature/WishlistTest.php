<?php

namespace Tests\Feature;

use App\Models\SavedVendor;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPackage;
use App\Models\VendorUnavailableDate;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    private function createVendor(array $overrides = []): Vendor
    {
        $owner = User::factory()->create(['role' => 'vendor']);

        return Vendor::create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Test Studio '.uniqid(),
            'slug' => 'test-studio-'.uniqid(),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'island_wide' => false,
            'description' => 'Editorial wedding photography and candid coverage.',
            'starting_price' => 120000,
            'price_note' => 'Full-day package',
            'highlights' => ['Drone shots', 'Online gallery'],
            'specialties' => ['Kandyan Poruwa'],
            'contact_phone' => '+94 77 123 4567',
            'contact_email' => 'studio@example.lk',
            'rating' => 4.85,
            'reviews_count' => 40,
            'verification_status' => 'approved',
            'is_featured' => false,
        ], $overrides));
    }

    private function createPackage(Vendor $vendor, array $overrides = []): VendorPackage
    {
        return VendorPackage::create(array_merge([
            'vendor_id' => $vendor->id,
            'name' => 'Signature Package',
            'price' => 175000,
            'short_summary' => 'Full-day coverage with edited gallery.',
            'pricing_unit' => 'per_day',
            'advance_amount' => 35000,
            'deliverables' => ['800 edited photos'],
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    private function createWedding(User $user, array $overrides = []): Wedding
    {
        return Wedding::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Nimali & Kasun Wedding',
            'bride_name' => 'Nimali',
            'groom_name' => 'Kasun',
            'wedding_date' => '2027-02-14',
            'ceremony_type' => 'poruwa',
            'venue_name' => 'Cinnamon Grand Colombo',
            'location' => 'Colombo',
            'status' => 'planning',
        ], $overrides));
    }

    public function test_guests_are_redirected_to_login_for_all_wishlist_routes(): void
    {
        $owner = User::factory()->create(['role' => 'couple']);
        $vendor = $this->createVendor();
        $saved = SavedVendor::create([
            'user_id' => $owner->id,
            'vendor_id' => $vendor->id,
        ]);

        $this->get(route('workspace.wishlist'))->assertRedirect(route('login'));
        $this->post(route('workspace.wishlist.store'), ['vendor_id' => $vendor->id])->assertRedirect(route('login'));
        $this->patch(route('workspace.wishlist.note', $saved), ['notes' => 'Test'])->assertRedirect(route('login'));
        $this->delete(route('workspace.wishlist.destroy', $saved))->assertRedirect(route('login'));
        $this->get(route('workspace.wishlist.export'))->assertRedirect(route('login'));
    }

    public function test_empty_wishlist_renders_honest_empty_state_without_demo_data(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);

        $response = $this->actingAs($couple)->get(route('workspace.wishlist'));

        $response->assertOk();
        $response->assertSee('Explore Vendors');
        $response->assertDontSee('Golden Moments Photography');
        $response->assertDontSee('Ashan &amp; Thilini', false);
        $response->assertDontSee('data-demo', false);
        $response->assertSee('id="dashboard-sidebar"', false);
        $response->assertDontSee('<header', false);
    }

    public function test_user_only_sees_own_approved_saved_vendors(): void
    {
        $alice = User::factory()->create(['role' => 'couple']);
        $bob = User::factory()->create(['role' => 'couple']);

        $aliceVendor = $this->createVendor(['business_name' => 'Alice Saved Florals']);
        $bobVendor = $this->createVendor(['business_name' => 'Bob Private Venue', 'category' => 'wedding-halls']);
        $pendingVendor = $this->createVendor(['business_name' => 'Pending Unapproved Studio', 'verification_status' => 'pending']);

        SavedVendor::create(['user_id' => $alice->id, 'vendor_id' => $aliceVendor->id]);
        SavedVendor::create(['user_id' => $alice->id, 'vendor_id' => $pendingVendor->id]);
        SavedVendor::create(['user_id' => $bob->id, 'vendor_id' => $bobVendor->id]);

        $response = $this->actingAs($alice)->get(route('workspace.wishlist'));

        $response->assertOk();
        $response->assertSee('Alice Saved Florals');
        $response->assertDontSee('Bob Private Venue');
        $response->assertDontSee('Pending Unapproved Studio');
    }

    public function test_store_saves_vendor_with_package_and_note_and_prevents_duplicates(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $vendor = $this->createVendor(['business_name' => 'Kandy Heritage Lens']);
        $package = $this->createPackage($vendor, ['name' => 'Royal Poruwa Pack', 'price' => 195000]);

        $first = $this->actingAs($couple)->postJson(route('workspace.wishlist.store'), [
            'vendor_id' => $vendor->id,
            'vendor_package_id' => $package->id,
            'notes' => 'Ask about traditional album add-on.',
        ]);

        $first->assertCreated()
            ->assertJson([
                'saved' => true,
                'created' => true,
                'vendor_id' => $vendor->id,
                'count' => 1,
            ]);

        $this->assertDatabaseHas('saved_vendors', [
            'user_id' => $couple->id,
            'vendor_id' => $vendor->id,
            'vendor_package_id' => $package->id,
            'notes' => 'Ask about traditional album add-on.',
        ]);

        // Submitting again must not create a duplicate row
        $second = $this->actingAs($couple)->postJson(route('workspace.wishlist.store'), [
            'vendor_id' => $vendor->id,
            'notes' => 'Updated note after call.',
        ]);

        $second->assertOk()
            ->assertJson([
                'saved' => true,
                'created' => false,
                'vendor_id' => $vendor->id,
                'count' => 1,
            ]);

        $this->assertSame(1, SavedVendor::query()->where('user_id', $couple->id)->where('vendor_id', $vendor->id)->count());
        $this->assertDatabaseHas('saved_vendors', [
            'user_id' => $couple->id,
            'vendor_id' => $vendor->id,
            'vendor_package_id' => $package->id,
            'notes' => 'Updated note after call.',
        ]);
    }

    public function test_store_rejects_unapproved_vendor_and_mismatched_package(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $approvedVendor = $this->createVendor();
        $otherVendor = $this->createVendor();
        $pendingVendor = $this->createVendor(['verification_status' => 'pending']);
        $otherPackage = $this->createPackage($otherVendor);

        $this->actingAs($couple)
            ->postJson(route('workspace.wishlist.store'), [
                'vendor_id' => $pendingVendor->id,
            ])
            ->assertNotFound();

        $this->actingAs($couple)
            ->postJson(route('workspace.wishlist.store'), [
                'vendor_id' => $approvedVendor->id,
                'vendor_package_id' => $otherPackage->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vendor_package_id']);
    }

    public function test_update_note_and_validation_and_destroy(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $vendor = $this->createVendor(['business_name' => 'Galle Coastal Sounds']);
        $saved = SavedVendor::create([
            'user_id' => $couple->id,
            'vendor_id' => $vendor->id,
            'notes' => 'Initial note',
        ]);

        // Max length validation
        $this->actingAs($couple)
            ->patchJson(route('workspace.wishlist.note', $saved), [
                'notes' => str_repeat('a', 501),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['notes']);

        // Valid JSON note update
        $this->actingAs($couple)
            ->patchJson(route('workspace.wishlist.note', $saved), [
                'notes' => 'Confirmed acoustic trio availability.',
            ])
            ->assertOk()
            ->assertJson([
                'id' => $saved->id,
                'notes' => 'Confirmed acoustic trio availability.',
            ]);

        $this->assertDatabaseHas('saved_vendors', [
            'id' => $saved->id,
            'notes' => 'Confirmed acoustic trio availability.',
        ]);

        // Remove item via redirect flow
        $this->actingAs($couple)
            ->delete(route('workspace.wishlist.destroy', $saved))
            ->assertRedirect(route('workspace.wishlist'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('saved_vendors', ['id' => $saved->id]);
    }

    public function test_cross_user_cannot_update_note_or_delete_another_users_item(): void
    {
        $alice = User::factory()->create(['role' => 'couple']);
        $bob = User::factory()->create(['role' => 'couple']);
        $vendor = $this->createVendor();

        $bobsItem = SavedVendor::create([
            'user_id' => $bob->id,
            'vendor_id' => $vendor->id,
            'notes' => 'Bob secret note',
        ]);

        $this->actingAs($alice)
            ->patchJson(route('workspace.wishlist.note', $bobsItem), ['notes' => 'Hijacked'])
            ->assertForbidden();

        $this->actingAs($alice)
            ->deleteJson(route('workspace.wishlist.destroy', $bobsItem))
            ->assertForbidden();

        $this->assertDatabaseHas('saved_vendors', [
            'id' => $bobsItem->id,
            'notes' => 'Bob secret note',
        ]);
    }

    public function test_sorting_and_wedding_date_availability_badges(): void
    {
        $couple = User::factory()->create(['role' => 'couple']);
        $this->createWedding($couple, ['wedding_date' => '2027-02-14']);

        $budgetOpen = $this->createVendor([
            'business_name' => 'Budget Open Vendor',
            'starting_price' => 60000,
            'rating' => 4.20,
        ]);
        $premiumBooked = $this->createVendor([
            'business_name' => 'Premium Booked Venue',
            'category' => 'wedding-halls',
            'starting_price' => 500000,
            'rating' => 4.95,
        ]);

        VendorUnavailableDate::create([
            'vendor_id' => $premiumBooked->id,
            'date' => '2027-02-14',
            'reason' => 'Confirmed booking',
        ]);

        SavedVendor::create(['user_id' => $couple->id, 'vendor_id' => $budgetOpen->id]);
        SavedVendor::create(['user_id' => $couple->id, 'vendor_id' => $premiumBooked->id]);

        // Price ascending
        $this->actingAs($couple)
            ->get(route('workspace.wishlist', ['sort' => 'price-asc']))
            ->assertOk()
            ->assertSeeInOrder(['Budget Open Vendor', 'Premium Booked Venue']);

        // Price descending
        $this->actingAs($couple)
            ->get(route('workspace.wishlist', ['sort' => 'price-desc']))
            ->assertOk()
            ->assertSeeInOrder(['Premium Booked Venue', 'Budget Open Vendor']);

        // Rating descending
        $this->actingAs($couple)
            ->get(route('workspace.wishlist', ['sort' => 'rating']))
            ->assertOk()
            ->assertSeeInOrder(['Premium Booked Venue', 'Budget Open Vendor']);

        // Availability counts: 1 / 2 available on wedding date
        $response = $this->actingAs($couple)->get(route('workspace.wishlist'));
        $response->assertOk()
            ->assertSee('Available')
            ->assertSee('Unavailable')
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['total'] === 2
                    && $stats['vendors'] === 1
                    && $stats['venues'] === 1
                    && $stats['available'] === 1;
            });
    }

    public function test_csv_export_contains_only_authenticated_users_saved_vendors(): void
    {
        $alice = User::factory()->create(['role' => 'couple']);
        $bob = User::factory()->create(['role' => 'couple']);
        $this->createWedding($alice, ['wedding_date' => '2027-06-20']);

        $aliceVendor = $this->createVendor(['business_name' => 'Alice Export Florals', 'starting_price' => 85000]);
        $bobVendor = $this->createVendor(['business_name' => 'Bob Hidden Studio', 'starting_price' => 250000]);

        SavedVendor::create([
            'user_id' => $alice->id,
            'vendor_id' => $aliceVendor->id,
            'notes' => 'White lotus theme',
        ]);
        SavedVendor::create([
            'user_id' => $bob->id,
            'vendor_id' => $bobVendor->id,
        ]);

        $response = $this->actingAs($alice)->get(route('workspace.wishlist.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('weddingsphere-wishlist-'.$alice->id.'.csv', (string) $response->headers->get('Content-Disposition'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Vendor Name', $csv);
        $this->assertStringContainsString('Alice Export Florals', $csv);
        $this->assertStringContainsString('White lotus theme', $csv);
        $this->assertStringNotContainsString('Bob Hidden Studio', $csv);
    }
}
