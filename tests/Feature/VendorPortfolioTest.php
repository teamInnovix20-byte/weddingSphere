<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorPortfolioTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_portfolio_page_renders_without_hardcoded_demo_items_or_fake_cdn_usage(): void
    {
        [$user, $vendor] = $this->makeVendor('portfolio');

        $response = $this->actingAs($user)->get(route('vendor.portfolio'));

        $response->assertOk();
        $response->assertSee('Portfolio &amp; Gallery Showcase', false);
        $response->assertSee('aria-current="page"', false);
        $response->assertSee('Profile Hero &amp; Grand Stage Showcase', false);
        $response->assertSee('Media Inspector');
        $response->assertSee('0 B / 50 GB');
        $response->assertSee('0 files stored');
        $response->assertSee('Your portfolio gallery is empty');

        // Hardcoded fake gallery & storage items must not appear
        $response->assertDontSee('15.2 GB / 50 GB');
        $response->assertDontSee('Heritance Tea Factory Grand Poruwa');
        $response->assertDontSee('Sony A7 IV');
        $response->assertSee($vendor->business_name);
    }

    public function test_non_portfolio_vendor_is_redirected_from_portfolio_page(): void
    {
        [$user] = $this->makeVendor('service', 'djs');

        $response = $this->actingAs($user)->get(route('vendor.portfolio'));

        $response->assertRedirect(route('vendor.dashboard'));
        $response->assertSessionHas('status');
    }

    public function test_uploading_media_does_not_overwrite_cover_photo_or_invent_details_and_updates_real_vault_size(): void
    {
        [$user, $vendor] = $this->makeVendor('portfolio');

        $file = UploadedFile::fake()->createWithContent(
            'custom-poruwa-shot.png',
            base64_decode(self::TINY_PNG_BASE64)
        );

        $response = $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->post(route('vendor.portfolio.upload'), [
                'samples' => [$file],
            ]);

        $response->assertRedirect(route('vendor.portfolio'));
        $response->assertSessionHas('status');

        $fresh = $vendor->fresh();
        $this->assertIsArray($fresh->starter_samples);
        $this->assertCount(1, $fresh->starter_samples);

        $storedPath = $fresh->starter_samples[0];
        $this->assertStringStartsWith('vendor-samples/', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        // Cover photo must NOT change automatically when uploading media
        $this->assertNull($fresh->cover_image_path);

        // Uploaded item keeps only genuine filename & byte size; optional metadata stays empty
        $itemMeta = $fresh->portfolio_meta['items'][$storedPath] ?? [];
        $this->assertSame('custom-poruwa-shot.png', $itemMeta['original_name'] ?? null);
        $this->assertSame(strlen(base64_decode(self::TINY_PNG_BASE64)), $itemMeta['file_size'] ?? null);
        $this->assertSame([], $itemMeta['tags'] ?? null);
        $this->assertSame('', $itemMeta['gear_note'] ?? null);

        // Vault shows actual size in bytes instead of hardcoded 15.2 GB
        $expectedBytes = strlen(base64_decode(self::TINY_PNG_BASE64));
        $page = $this->actingAs($user)->get(route('vendor.portfolio'));
        $page->assertOk();
        $page->assertSee($expectedBytes.' B / 50 GB');
        $page->assertSee('1 file stored');
    }

    public function test_vendor_can_create_collection_and_edit_portfolio_item_metadata(): void
    {
        [$user, $vendor] = $this->makeVendor('portfolio', 'photography', [
            'starter_samples' => ['vendor-samples/first.png'],
            'portfolio_meta' => [
                'items' => [
                    'vendor-samples/first.png' => [
                        'title' => 'First',
                        'original_name' => 'first.png',
                        'file_size' => 1024,
                    ],
                ],
            ],
        ]);

        Storage::disk('public')->put('vendor-samples/first.png', str_repeat('a', 1024));

        $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->post(route('vendor.portfolio.collections.store'), ['label' => 'Floral Arches'])
            ->assertRedirect(route('vendor.portfolio'));

        $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->patch(route('vendor.portfolio.item.update'), [
                'path' => 'vendor-samples/first.png',
                'title' => 'Kandy Estate Morning',
                'collection' => 'floral-arches',
                'caption' => 'Peradeniya Gardens',
                'tags' => 'Outdoor, Morning Light, Heritage',
                'gear_note' => 'Natural Daylight',
                'specs_note' => 'Full Frame',
                'package_label' => 'Bespoke Coverage',
            ])
            ->assertRedirect(route('vendor.portfolio'));

        $fresh = $vendor->fresh();
        $saved = $fresh->portfolio_meta['items']['vendor-samples/first.png'] ?? [];
        $this->assertSame('Kandy Estate Morning', $saved['title']);
        $this->assertSame('floral-arches', $saved['collection']);
        $this->assertSame('Peradeniya Gardens', $saved['caption']);
        $this->assertSame(['Outdoor', 'Morning Light', 'Heritage'], $saved['tags']);
        $this->assertSame('Natural Daylight', $saved['gear_note']);
        $this->assertSame('Bespoke Coverage', $saved['package_label']);

        $page = $this->actingAs($user)->get(route('vendor.portfolio'));
        $page->assertOk();
        $page->assertSee('Kandy Estate Morning');
        $page->assertSee('Floral Arches');
        $page->assertSee('Peradeniya Gardens');
        $page->assertSee('1.0 KB / 50 GB');
    }

    public function test_vendor_can_manually_set_clear_cover_and_assign_hero_slots_with_ownership_checks(): void
    {
        [$user, $vendor] = $this->makeVendor('portfolio', 'photography', [
            'starter_samples' => [
                'vendor-samples/first.png',
                'vendor-samples/second.png',
            ],
            'cover_image_path' => null,
        ]);

        // Set cover manually
        $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->patch(route('vendor.portfolio.cover'), ['path' => 'vendor-samples/second.png'])
            ->assertRedirect(route('vendor.portfolio'));
        $this->assertSame('vendor-samples/second.png', $vendor->fresh()->cover_image_path);

        // Assign Slot 02 manually
        $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->patch(route('vendor.portfolio.hero-slot.update'), [
                'slot' => 2,
                'path' => 'vendor-samples/first.png',
            ])
            ->assertRedirect(route('vendor.portfolio'));
        $this->assertSame('vendor-samples/first.png', $vendor->fresh()->portfolio_meta['hero_slots']['2'] ?? null);

        // Clear cover manually
        $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->delete(route('vendor.portfolio.cover.clear'))
            ->assertRedirect(route('vendor.portfolio'));
        $this->assertNull($vendor->fresh()->cover_image_path);

        // Reject unauthorized path
        $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->patch(route('vendor.portfolio.cover'), ['path' => 'vendor-samples/other-vendor-secret.png'])
            ->assertForbidden();
    }

    public function test_deleting_cover_sample_removes_file_and_leaves_cover_unset_until_manually_chosen(): void
    {
        Storage::disk('public')->put('vendor-samples/first.png', base64_decode(self::TINY_PNG_BASE64));
        Storage::disk('public')->put('vendor-samples/second.png', base64_decode(self::TINY_PNG_BASE64));

        [$user, $vendor] = $this->makeVendor('portfolio', 'photography', [
            'starter_samples' => [
                'vendor-samples/first.png',
                'vendor-samples/second.png',
            ],
            'cover_image_path' => 'vendor-samples/first.png',
        ]);

        $response = $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->delete(route('vendor.portfolio.sample.destroy'), [
                'path' => 'vendor-samples/first.png',
            ]);

        $response->assertRedirect(route('vendor.portfolio'));
        $response->assertSessionHas('status');

        $fresh = $vendor->fresh();
        $this->assertSame(['vendor-samples/second.png'], $fresh->starter_samples);
        $this->assertNull($fresh->cover_image_path);
        Storage::disk('public')->assertMissing('vendor-samples/first.png');
        Storage::disk('public')->assertExists('vendor-samples/second.png');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: Vendor}
     */
    private function makeVendor(string $type = 'portfolio', string $category = 'photography', array $overrides = []): array
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Kusal Fernando',
        ]);

        $businessName = $overrides['business_name'] ?? 'Golden Moments Photography & Films';

        $vendor = Vendor::create(array_merge([
            'user_id' => $user->id,
            'business_name' => $businessName,
            'slug' => Str::slug($businessName).'-'.Str::lower(Str::random(6)),
            'vendor_type' => $type,
            'category' => $category,
            'location' => 'Colombo',
            'description' => 'Luxury Kandyan Poruwa and Western wedding editorial storytelling.',
            'starting_price' => 185000,
            'verification_status' => 'approved',
        ], $overrides));

        return [$user, $vendor];
    }
}
