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

    public function test_portfolio_vendor_can_open_portfolio_and_gallery_page(): void
    {
        [$user, $vendor] = $this->makeVendor('portfolio');

        $response = $this->actingAs($user)->get(route('vendor.portfolio'));

        $response->assertOk();
        $response->assertSee('Portfolio &amp; Gallery Showcase', false);
        $response->assertSee('Profile Hero &amp; Grand Stage Showcase', false);
        $response->assertSee('Media Inspector');
        $response->assertSee(route('vendor.portfolio'), false);
        $response->assertSee($vendor->business_name);
    }

    public function test_non_portfolio_vendor_is_redirected_from_portfolio_page(): void
    {
        [$user] = $this->makeVendor('service', 'djs');

        $response = $this->actingAs($user)->get(route('vendor.portfolio'));

        $response->assertRedirect(route('vendor.dashboard'));
        $response->assertSessionHas('status');
    }

    public function test_portfolio_vendor_can_upload_samples_and_auto_set_cover_image(): void
    {
        [$user, $vendor] = $this->makeVendor('portfolio');

        $file = UploadedFile::fake()->createWithContent(
            'poruwa-highlight.png',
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
        $this->assertSame($storedPath, $fresh->cover_image_path);
        Storage::disk('public')->assertExists($storedPath);
    }

    public function test_portfolio_vendor_can_set_owned_cover_photo_and_rejects_unauthorized_path(): void
    {
        [$user, $vendor] = $this->makeVendor('portfolio', 'photography', [
            'starter_samples' => [
                'vendor-samples/first.png',
                'vendor-samples/second.png',
            ],
            'cover_image_path' => 'vendor-samples/first.png',
        ]);

        $okResponse = $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->patch(route('vendor.portfolio.cover'), [
                'path' => 'vendor-samples/second.png',
            ]);

        $okResponse->assertRedirect(route('vendor.portfolio'));
        $this->assertSame('vendor-samples/second.png', $vendor->fresh()->cover_image_path);

        $forbiddenResponse = $this->actingAs($user)
            ->from(route('vendor.portfolio'))
            ->patch(route('vendor.portfolio.cover'), [
                'path' => 'vendor-samples/other-vendor-secret.png',
            ]);

        $forbiddenResponse->assertForbidden();
        $this->assertSame('vendor-samples/second.png', $vendor->fresh()->cover_image_path);
    }

    public function test_portfolio_vendor_can_delete_uploaded_sample_and_reassign_cover(): void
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
        $this->assertSame('vendor-samples/second.png', $fresh->cover_image_path);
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
