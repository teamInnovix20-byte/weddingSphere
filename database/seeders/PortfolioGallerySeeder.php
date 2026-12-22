<?php

namespace Database\Seeders;

use App\Models\Vendor;
use Illuminate\Database\Seeder;

class PortfolioGallerySeeder extends Seeder
{
    /**
     * Curated showcase samples backed by real files under public/images/vendors/
     * and stored per vendor in starter_samples + portfolio_meta so vendors can
     * edit metadata, organize collections, assign Hero Slots, or delete them.
     *
     * @return list<array<string, mixed>>
     */
    public static function curatedPortfolioItems(): array
    {
        return [
            [
                'path' => 'images/vendors/photo-kandyan-poruwa.jpg',
                'title' => 'Heritance Tea Factory Grand Poruwa',
                'collection' => 'poruwa',
                'caption' => 'Shenali & Dinuka (Nuwara Eliya)',
                'tags' => ['Sinhala Poruwa', 'Kandyan Heritage', 'Highland Tea Country'],
                'gear_note' => 'Sony A7 IV • 35mm f/1.4 GM',
                'specs_note' => '1/1000s • f/1.8 • ISO 100',
                'package_label' => 'Signature Poruwa Coverage',
            ],
            [
                'path' => 'images/vendors/bridal-makeup-jewellery.jpg',
                'title' => 'Royal Osariya & 7-Necklace Gold',
                'collection' => 'poruwa',
                'caption' => 'Kavindi & Roshan (Kandy)',
                'tags' => ['Kandyan Osariya', 'Gold Jewelry', 'Bridal Portrait'],
                'gear_note' => 'Sony A7 IV • 85mm f/1.4 GM',
                'specs_note' => '1/640s • f/2.0 • ISO 200',
                'package_label' => 'Bridal Dressing & Portraits',
            ],
            [
                'path' => 'images/vendors/floral-poruwa-decor.jpg',
                'title' => 'Magul Bera & Jayamangala Gatha',
                'collection' => 'poruwa',
                'caption' => 'Dilini & Ashan (Galle Fort)',
                'tags' => ['Magul Bera', 'Sacred Rituals', 'Heritage'],
                'gear_note' => 'Canon R5 • 50mm f/1.2 L',
                'specs_note' => '1/800s • f/2.2 • ISO 320',
                'package_label' => 'Cultural Ceremony Highlight',
            ],
            [
                'path' => 'images/vendors/photo-tea-highlands.jpg',
                'title' => 'Pedro Tea Estate Sunset Story',
                'collection' => 'preshoot',
                'caption' => 'Amaya & Kavinda (Nuwara Eliya)',
                'tags' => ['Highland Mist', 'Pre-Shoot', 'Golden Hour'],
                'gear_note' => 'Sony A7 IV • 24-70mm f/2.8',
                'specs_note' => '1/500s • f/2.8 • ISO 160',
                'package_label' => 'Highland Pre-Shoot Session',
            ],
            [
                'path' => 'images/vendors/photo-beach-sunset.jpg',
                'title' => 'Southern Coast 4K Film Teaser',
                'collection' => 'video',
                'caption' => 'Shenali & Dinuka (Southern Coast)',
                'tags' => ['Cinematic 4K', 'Drone Aerial', 'Highlight Film'],
                'gear_note' => 'Sony FX3 • 35mm Cine',
                'specs_note' => '1/100s • f/2.0 • ISO 800',
                'package_label' => '4K Cinema Highlight Reel',
            ],
            [
                'path' => 'images/vendors/venue-grand-ballroom.jpg',
                'title' => "Earl's Regency Twilight Gala",
                'collection' => 'western',
                'caption' => 'Tharushi & Nadeesha (Kandy)',
                'tags' => ['Ballroom Reception', 'Ambient Lighting', 'Kandy'],
                'gear_note' => 'Sony FX3 • 24mm f/1.4 GM',
                'specs_note' => '1/250s • f/1.8 • ISO 640',
                'package_label' => 'Evening Reception Coverage',
            ],
            [
                'path' => 'images/vendors/photo-church-gala.jpg',
                'title' => 'Colombo Cathedral & Sunset Portrait',
                'collection' => 'western',
                'caption' => 'Hashini & Kevin (Colombo)',
                'tags' => ['Western Ceremony', 'Colombo', 'Editorial'],
                'gear_note' => 'Leica Q2 • 28mm Summilux',
                'specs_note' => '1/1250s • f/2.0 • ISO 100',
                'package_label' => 'Contemporary Church Gala',
            ],
        ];
    }

    /**
     * @return list<array{slug: string, label: string}>
     */
    public static function curatedCollections(): array
    {
        return [
            ['slug' => 'poruwa', 'label' => 'Royal Kandyan Poruwa'],
            ['slug' => 'western', 'label' => 'Western Church & Ballroom'],
            ['slug' => 'preshoot', 'label' => 'Highland Mist Pre-Shoots'],
            ['slug' => 'video', 'label' => 'Cinematic Teasers (4K)'],
        ];
    }

    /**
     * Seed curated backend portfolio items on portfolio vendors that do not
     * already have gallery items or custom portfolio metadata.
     */
    public function run(): void
    {
        $catalog = self::curatedPortfolioItems();
        $collections = self::curatedCollections();

        Vendor::query()
            ->where('vendor_type', 'portfolio')
            ->get()
            ->each(function (Vendor $vendor) use ($catalog, $collections): void {
                $existingSamples = is_array($vendor->starter_samples) ? $vendor->starter_samples : [];
                $existingMeta = is_array($vendor->portfolio_meta) ? $vendor->portfolio_meta : [];

                if ($existingSamples !== [] || $existingMeta !== []) {
                    return;
                }

                $samplePaths = [];
                $itemsMeta = [];

                foreach ($catalog as $entry) {
                    $path = $entry['path'];
                    $fullPath = public_path($path);
                    if (! is_file($fullPath)) {
                        continue;
                    }

                    $samplePaths[] = $path;
                    $itemsMeta[$path] = [
                        'title' => $entry['title'],
                        'collection' => $entry['collection'],
                        'caption' => $entry['caption'],
                        'tags' => $entry['tags'],
                        'gear_note' => $entry['gear_note'],
                        'specs_note' => $entry['specs_note'],
                        'package_label' => $entry['package_label'],
                        'original_name' => basename($path),
                        'file_size' => (int) filesize($fullPath),
                    ];
                }

                if ($vendor->cover_image_path && ! in_array($vendor->cover_image_path, $samplePaths, true)) {
                    $coverRel = ltrim($vendor->cover_image_path, '/');
                    $coverFull = public_path($coverRel);
                    $size = is_file($coverFull) ? (int) filesize($coverFull) : 0;

                    array_unshift($samplePaths, $vendor->cover_image_path);
                    $itemsMeta[$vendor->cover_image_path] = [
                        'title' => $vendor->business_name.' Showcase Cover',
                        'collection' => $collections[0]['slug'],
                        'caption' => $vendor->location_label,
                        'tags' => is_array($vendor->specialties) ? array_slice($vendor->specialties, 0, 3) : [],
                        'gear_note' => '',
                        'specs_note' => '',
                        'package_label' => '',
                        'original_name' => basename($vendor->cover_image_path),
                        'file_size' => $size,
                    ];
                }

                if ($samplePaths === []) {
                    return;
                }

                $coverPath = $vendor->cover_image_path ?: $samplePaths[0];
                $slot2 = collect($samplePaths)->first(fn (string $p): bool => $p !== $coverPath) ?? '';
                $slot3 = collect($samplePaths)->first(fn (string $p): bool => $p !== $coverPath && $p !== $slot2) ?? '';

                $heroSlots = ['1' => $coverPath];
                if ($slot2 !== '') {
                    $heroSlots['2'] = $slot2;
                }
                if ($slot3 !== '') {
                    $heroSlots['3'] = $slot3;
                }

                $vendor->cover_image_path = $coverPath;
                $vendor->starter_samples = $samplePaths;
                $vendor->portfolio_meta = [
                    'collections' => $collections,
                    'hero_slots' => $heroSlots,
                    'items' => $itemsMeta,
                ];
                $vendor->save();
            });
    }
}
