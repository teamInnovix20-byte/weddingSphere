<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorPackagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_view_packages_and_pricing_page_with_sidebar_link(): void
    {
        [$user, $vendor] = $this->makeVendor();

        $response = $this->actingAs($user)->get(route('vendor.packages'));

        $response->assertOk();
        $response->assertSee('Packages &amp; Pricing', false);
        $response->assertSee('aria-current="page"', false);
        $response->assertSee('Add New Package');
        $response->assertSee('Included Services / Deliverables');
        $response->assertSee('+ Add Item');
        $response->assertSee('Per Day');
        $response->assertSee('Per Event');
        $response->assertSee('Per Person');
        $response->assertSee('Per Hour');
        $response->assertSee($vendor->business_name);
    }

    public function test_vendor_can_create_edit_toggle_and_delete_package_with_dynamic_deliverables(): void
    {
        [$user, $vendor] = $this->makeVendor();

        // Create package
        $this->actingAs($user)
            ->from(route('vendor.packages'))
            ->post(route('vendor.packages.store'), [
                'name' => 'Grand Poruwa Cinema Suite',
                'price' => 240000,
                'short_summary' => 'Full-day documentary & 4K highlight coverage for sacred Poruwa celebrations.',
                'pricing_unit' => 'per_day',
                'advance_amount' => 48000,
                'deliverables' => [
                    '2 Lead Cinematographers & 1 Photographer',
                    'Full-Day Kandyan Poruwa Coverage',
                    '15-Minute 4K Highlight Film',
                ],
            ])
            ->assertRedirect(route('vendor.packages'))
            ->assertSessionHas('status');

        $package = VendorPackage::query()->where('vendor_id', $vendor->id)->sole();
        $this->assertSame('Grand Poruwa Cinema Suite', $package->name);
        $this->assertSame('240000.00', number_format((float) $package->price, 2, '.', ''));
        $this->assertSame('per_day', $package->pricing_unit);
        $this->assertSame('48000.00', number_format((float) $package->advance_amount, 2, '.', ''));
        $this->assertCount(3, $package->deliverables);
        $this->assertTrue($package->is_active);

        $this->actingAs($user)
            ->get(route('vendor.packages'))
            ->assertOk()
            ->assertSee('Grand Poruwa Cinema Suite')
            ->assertSee('LKR 240,000')
            ->assertSee('Advance: LKR 48,000')
            ->assertSee('Per Day')
            ->assertSee('15-Minute 4K Highlight Film');

        // Edit package
        $this->actingAs($user)
            ->from(route('vendor.packages'))
            ->patch(route('vendor.packages.update', $package), [
                'name' => 'Royal Poruwa & Gala Suite',
                'price' => 295000,
                'short_summary' => 'Updated coverage through evening reception and dancing.',
                'pricing_unit' => 'per_event',
                'advance_amount' => 59000,
                'deliverables' => [
                    'Full Poruwa & Evening Reception',
                    'Same-Day Photo Sneak Peek',
                ],
            ])
            ->assertRedirect(route('vendor.packages'));

        $package->refresh();
        $this->assertSame('Royal Poruwa & Gala Suite', $package->name);
        $this->assertSame('per_event', $package->pricing_unit);
        $this->assertSame(['Full Poruwa & Evening Reception', 'Same-Day Photo Sneak Peek'], $package->deliverables);

        // Toggle active -> paused -> active
        $this->actingAs($user)
            ->patch(route('vendor.packages.toggle', $package))
            ->assertRedirect(route('vendor.packages'));
        $this->assertFalse($package->fresh()->is_active);

        $this->actingAs($user)
            ->patch(route('vendor.packages.toggle', $package))
            ->assertRedirect(route('vendor.packages'));
        $this->assertTrue($package->fresh()->is_active);

        // Delete package
        $this->actingAs($user)
            ->delete(route('vendor.packages.destroy', $package))
            ->assertRedirect(route('vendor.packages'));
        $this->assertDatabaseMissing('vendor_packages', ['id' => $package->id]);
    }

    public function test_package_validation_rejects_advance_exceeding_price_and_empty_deliverables(): void
    {
        [$user] = $this->makeVendor();

        $response = $this->actingAs($user)
            ->from(route('vendor.packages'))
            ->post(route('vendor.packages.store'), [
                'name' => 'Invalid Deposit Package',
                'price' => 50000,
                'short_summary' => 'Testing deposit validation.',
                'pricing_unit' => 'per_person',
                'advance_amount' => 75000,
                'deliverables' => ['   '],
            ]);

        $response->assertRedirect(route('vendor.packages'));
        $response->assertSessionHasErrors(['advance_amount']);
        $this->assertSame(0, VendorPackage::count());
    }

    public function test_vendor_cannot_edit_toggle_or_delete_another_vendors_package(): void
    {
        [, $ownerVendor] = $this->makeVendor();
        [$otherUser] = $this->makeVendor();

        $package = $ownerVendor->packages()->create([
            'name' => 'Protected Studio Package',
            'price' => 120000,
            'short_summary' => 'Protected summary.',
            'pricing_unit' => 'per_hour',
            'advance_amount' => 30000,
            'deliverables' => ['Hourly Coverage'],
        ]);

        $this->actingAs($otherUser)
            ->patch(route('vendor.packages.update', $package), [
                'name' => 'Hijacked',
                'price' => 1000,
                'short_summary' => 'Hijacked',
                'pricing_unit' => 'per_hour',
                'advance_amount' => 100,
                'deliverables' => ['Test'],
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->patch(route('vendor.packages.toggle', $package))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete(route('vendor.packages.destroy', $package))
            ->assertForbidden();

        $this->assertDatabaseHas('vendor_packages', [
            'id' => $package->id,
            'name' => 'Protected Studio Package',
        ]);
    }

    public function test_active_custom_packages_sync_to_public_storefront_and_inquiries(): void
    {
        [$owner, $vendor] = $this->makeVendor();
        $vendor->update(['activation_status' => 'active']);

        $vendor->packages()->create([
            'name' => 'Bespoke Tea Country Package',
            'price' => 310000,
            'short_summary' => 'Custom curated package for highland weddings.',
            'pricing_unit' => 'per_event',
            'advance_amount' => 62000,
            'deliverables' => ['3 Photographers', 'Fine Art Heirloom Album'],
            'is_active' => true,
        ]);

        $this->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertSee('Bespoke Tea Country Package')
            ->assertSee('LKR 310,000')
            ->assertSee('Fine Art Heirloom Album');

        $couple = User::factory()->create(['role' => 'couple']);
        $this->actingAs($couple)->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => 'Nethmi & Kasun',
            'email' => 'nethmi@example.lk',
            'phone' => '+94 77 444 5566',
            'wedding_date' => now()->addMonths(3)->toDateString(),
            'package_tier' => 'Bespoke Tea Country Package',
            'message' => 'We would love to reserve your Bespoke Tea Country Package for our wedding.',
        ])
            ->assertCreated()
            ->assertJsonPath('package_name', 'Bespoke Tea Country Package')
            ->assertJsonPath('package_price', 310000);
    }

    /**
     * @return array{0: User, 1: Vendor}
     */
    private function makeVendor(): array
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Kusal Fernando',
        ]);

        $name = 'Studio '.Str::title(Str::random(6));
        $vendor = Vendor::create([
            'user_id' => $user->id,
            'business_name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'description' => 'Luxury wedding studio.',
            'starting_price' => 150000,
            'verification_status' => 'approved',
        ]);

        return [$user, $vendor];
    }
}
