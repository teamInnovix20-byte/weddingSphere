<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorReview;
use App\Models\VendorUnavailableDate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VendorTypesSeeder extends Seeder
{
    /**
     * Seed 3 complete vendor accounts (one for each vendor_type: portfolio, service, rental)
     * so each role-specific Vendor Portal dashboard and directory filter can be tested directly.
     */
    public function run(): void
    {
        foreach ($this->vendors() as $entry) {
            $user = User::updateOrCreate(
                ['email' => $entry['email']],
                [
                    'name' => $entry['owner_name'],
                    'password' => Hash::make('password'),
                    'role' => 'vendor',
                    'phone' => $entry['phone'],
                    'email_verified_at' => now(),
                ]
            );

            $vendor = Vendor::updateOrCreate(
                ['slug' => Str::slug($entry['business_name'])],
                [
                    'user_id' => $user->id,
                    'business_name' => $entry['business_name'],
                    'vendor_type' => $entry['vendor_type'],
                    'category' => $entry['category'],
                    'location' => $entry['location'],
                    'island_wide' => $entry['island_wide'],
                    'description' => $entry['description'],
                    'starting_price' => $entry['starting_price'],
                    'price_note' => $entry['price_note'],
                    'highlights' => $entry['highlights'],
                    'specialties' => $entry['specialties'],
                    'service_specs' => $entry['service_specs'],
                    'delivery_setup' => $entry['delivery_setup'],
                    'business_registration_no' => $entry['br_number'],
                    'contact_phone' => $entry['phone'],
                    'contact_email' => $entry['email'],
                    'cover_image_path' => $entry['cover_image_path'],
                    'rating' => $entry['rating'],
                    'reviews_count' => $entry['reviews_count'],
                    'verification_status' => 'approved',
                    'activation_status' => 'active',
                    'is_featured' => false,
                    'terms_accepted_at' => now(),
                ]
            );

            foreach ($entry['unavailable_dates'] as $date) {
                VendorUnavailableDate::firstOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'date' => $date,
                    ],
                    [
                        'reason' => 'Confirmed wedding booking',
                    ]
                );
            }

            foreach ($entry['reviews'] as $review) {
                VendorReview::firstOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'couple_name' => $review['couple_name'],
                    ],
                    [
                        'event_meta' => $review['event_meta'],
                        'title' => $review['title'],
                        'body' => $review['body'],
                        'rating' => $review['rating'],
                        'is_verified' => true,
                    ]
                );
            }
        }
    }

    /**
     * One dummy vendor per classification: portfolio, service, and rental.
     *
     * @return list<array<string, mixed>>
     */
    private function vendors(): array
    {
        return [
            [
                'vendor_type' => 'portfolio',
                'owner_name' => 'Kanishka Alahakoon',
                'email' => 'portfolio.vendor@weddingsphere.lk',
                'phone' => '+94 77 410 2201',
                'business_name' => 'Serendib Heritage Photography & Cinema',
                'category' => 'photography',
                'location' => 'colombo',
                'island_wide' => true,
                'starting_price' => 185000,
                'price_note' => 'Full-day Poruwa & reception coverage, 2 photographers',
                'br_number' => 'PV 00293481',
                'cover_image_path' => 'images/vendors/photo-kandyan-poruwa.jpg',
                'rating' => 4.9,
                'reviews_count' => 64,
                'description' => 'Luxury editorial wedding photography and 4K cinematic films tailored for Kandyan Poruwa rituals, coastal ceremonies, and destination galas.',
                'highlights' => ['Two lead photographers', '4K highlight film', 'Fine-art heirloom album'],
                'specialties' => ['Kandyan Tradition', 'Destination Weddings', 'Candid Storytelling', 'Editorial 4K'],
                'service_specs' => null,
                'delivery_setup' => null,
                'unavailable_dates' => ['2027-06-18', '2027-07-10'],
                'reviews' => [
                    [
                        'couple_name' => 'Dilini & Ashan Jayawardena',
                        'event_meta' => 'Married October 2025 • Galle Fort',
                        'title' => 'Captured every Nekath moment effortlessly',
                        'body' => 'Kanishka and his crew blended right into our Poruwa ceremony and delivered timeless portraits within two weeks.',
                        'rating' => 4.9,
                    ],
                ],
            ],
            [
                'vendor_type' => 'service',
                'owner_name' => 'Ruwan Wijesinghe',
                'email' => 'service.vendor@weddingsphere.lk',
                'phone' => '+94 77 520 3302',
                'business_name' => 'Ceylon Brass & Harmony Ensemble',
                'category' => 'music-bands',
                'location' => 'kandy',
                'island_wide' => true,
                'starting_price' => 145000,
                'price_note' => 'Four-hour live band performance with bilingual MC',
                'br_number' => 'BR-KDY-88412',
                'cover_image_path' => 'images/vendors/venue-heritage-courtyard.jpg',
                'rating' => 4.8,
                'reviews_count' => 51,
                'description' => 'Seven-piece wedding band blending traditional Sri Lankan percussions, baila classics, acoustic dinner jazz, and bilingual MC hosting.',
                'highlights' => ['7-piece live band', 'Bilingual MC included', 'Full PA & sound engineer'],
                'specialties' => ['Live Music', 'Bilingual MC', 'Custom Setlists'],
                'service_specs' => '7-Piece Live Band + Bilingual MC & Magul Bera Fusion (100–450 Pax)',
                'delivery_setup' => null,
                'unavailable_dates' => ['2027-06-25', '2027-08-14'],
                'reviews' => [
                    [
                        'couple_name' => 'Tharushi & Nadeesha Perera',
                        'event_meta' => 'Married November 2025 • Earl’s Regency Kandy',
                        'title' => 'Kept the entire ballroom dancing all night',
                        'body' => 'Smooth transitions from dinner jazz to high-energy baila and English classics, with zero audio glitches.',
                        'rating' => 4.8,
                    ],
                ],
            ],
            [
                'vendor_type' => 'rental',
                'owner_name' => 'Suresh Gunasekara',
                'email' => 'rental.vendor@weddingsphere.lk',
                'phone' => '+94 71 630 4403',
                'business_name' => 'Lanka Royal Marquee & Lighting Hire',
                'category' => 'tent-rental',
                'location' => 'islandwide',
                'island_wide' => true,
                'starting_price' => 95000,
                'price_note' => 'Clear-span marquee & warm ambient lighting (150 guests)',
                'br_number' => 'PV 00319044',
                'cover_image_path' => 'images/vendors/venue-beach-resort.jpg',
                'rating' => 4.7,
                'reviews_count' => 39,
                'description' => 'Weatherproof glass-top marquees, Tiffany seating, warm fairy-light canopies, and silent backup generators delivered and installed islandwide.',
                'highlights' => ['Islandwide delivery', 'On-site technician crew', 'Weatherproof marquees'],
                'specialties' => ['Glass-Top Marquees', 'Ambient Fairy Lighting', 'Backup Generators'],
                'service_specs' => null,
                'delivery_setup' => [
                    'delivery_available' => true,
                    'setup_included' => true,
                ],
                'unavailable_dates' => ['2027-07-03', '2027-09-12'],
                'reviews' => [
                    [
                        'couple_name' => 'Hashini & Kevin De Silva',
                        'event_meta' => 'Married December 2025 • Bentota Beach',
                        'title' => 'Punctual setup and spotless marquee finish',
                        'body' => 'Their team arrived a full day early, wired all canopy lights cleanly, and kept a technician on standby throughout the reception.',
                        'rating' => 4.7,
                    ],
                ],
            ],
        ];
    }
}
