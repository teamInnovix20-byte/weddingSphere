<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\PortfolioGallerySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortfolioGallerySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_editable_backend_curated_photos_for_empty_portfolio_vendors(): void
    {
        $owner = User::factory()->create(['role' => 'vendor', 'name' => 'Seeded Studio Owner']);
        $vendor = Vendor::create([
            'user_id' => $owner->id,
            'business_name' => 'Silver Frame Studios',
            'slug' => 'silver-frame-studios-'.Str::lower(Str::random(5)),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'description' => 'Editorial Sri Lankan wedding storytelling.',
            'starting_price' => 185000,
            'verification_status' => 'approved',
        ]);

        $this->seed(PortfolioGallerySeeder::class);

        $fresh = $vendor->fresh();
        $this->assertNotEmpty($fresh->starter_samples);
        $this->assertCount(count(PortfolioGallerySeeder::curatedPortfolioItems()), $fresh->starter_samples);
        $this->assertSame('images/vendors/photo-kandyan-poruwa.jpg', $fresh->cover_image_path);
        $this->assertCount(4, $fresh->portfolio_meta['collections'] ?? []);
        $this->assertSame('images/vendors/bridal-makeup-jewellery.jpg', $fresh->portfolio_meta['hero_slots']['2'] ?? null);

        // Connected cleanly to /vendor/portfolio with real file sizes & editable forms
        $page = $this->actingAs($owner)->get(route('vendor.portfolio'));
        $page->assertOk();
        $page->assertSee('Heritance Tea Factory Grand Poruwa');
        $page->assertSee('Royal Kandyan Poruwa');
        $page->assertDontSee('0 B / 50 GB');
        $page->assertDontSee('15.2 GB / 50 GB');

        // Vendor can edit a seeded item and delete a seeded item via standard routes
        $this->actingAs($owner)
            ->from(route('vendor.portfolio'))
            ->patch(route('vendor.portfolio.item.update'), [
                'path' => 'images/vendors/photo-tea-highlands.jpg',
                'title' => 'Edited Nuwara Eliya Story',
                'collection' => 'preshoot',
                'caption' => 'Updated Venue Caption',
                'tags' => 'Nuwara Eliya, Edited Tag',
            ])
            ->assertRedirect(route('vendor.portfolio'));

        $this->assertSame(
            'Edited Nuwara Eliya Story',
            $vendor->fresh()->portfolio_meta['items']['images/vendors/photo-tea-highlands.jpg']['title'] ?? null
        );

        $this->actingAs($owner)
            ->from(route('vendor.portfolio'))
            ->delete(route('vendor.portfolio.sample.destroy'), [
                'path' => 'images/vendors/photo-church-gala.jpg',
            ])
            ->assertRedirect(route('vendor.portfolio'));

        $this->assertNotContains('images/vendors/photo-church-gala.jpg', $vendor->fresh()->starter_samples);

        // Re-running seeder does not overwrite vendor's customized items
        $this->seed(PortfolioGallerySeeder::class);
        $this->assertNotContains('images/vendors/photo-church-gala.jpg', $vendor->fresh()->starter_samples);
        $this->assertSame(
            'Edited Nuwara Eliya Story',
            $vendor->fresh()->portfolio_meta['items']['images/vendors/photo-tea-highlands.jpg']['title'] ?? null
        );
    }
}
