<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorReview;
use App\Models\VendorUnavailableDate;
use App\Models\Wedding;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with test accounts, a sample wedding,
     * and vendor listings matching resources/js/vendor-data.js.
     */
    public function run(): void
    {
        $couple = User::updateOrCreate(
            ['email' => 'couple@weddingsphere.lk'],
            [
                'name' => 'Shenali & Dinuka',
                'password' => Hash::make('password'),
                'role' => 'couple',
                'phone' => '+94 77 123 4567',
                'email_verified_at' => now(),
            ]
        );

        Wedding::firstOrCreate(
            [
                'user_id' => $couple->id,
                'title' => "Shenali & Dinuka's Poruwa & Reception",
            ],
            [
                'bride_name' => 'Shenali Perera',
                'groom_name' => 'Dinuka Jayawardena',
                'wedding_date' => '2027-06-18',
                'nekath_time' => '09:42 AM',
                'ceremony_type' => 'poruwa',
                'venue_name' => 'Heritance Tea Factory',
                'location' => 'nuwara-eliya',
                'theme' => 'Royal Kandyan Heritage & Floral Gala',
                'guest_count_target' => 280,
                'total_budget' => 5750000.00,
                'currency' => 'LKR',
                'status' => 'active',
                'notes' => 'Main Kandyan Poruwa ritual and ballroom reception.',
            ]
        );

        $vendorUser = User::updateOrCreate(
            ['email' => 'vendor@weddingsphere.lk'],
            [
                'name' => 'WeddingSphere Partner Studio',
                'password' => Hash::make('password'),
                'role' => 'vendor',
                'phone' => '+94 77 987 6543',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@weddingsphere.lk'],
            [
                'name' => 'WeddingSphere Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '+94 11 750 2025',
                'email_verified_at' => now(),
            ]
        );

        $this->call(VendorCategorySeeder::class);

        $categoryToType = [];
        foreach (Vendor::CLASSIFICATIONS as $type => $group) {
            foreach (array_keys($group['categories']) as $catSlug) {
                $categoryToType[$catSlug] = $type;
            }
        }

        foreach ($this->sampleVendors() as $index => $item) {
            $canonicalCategory = Vendor::normalizeCategory($item['category']) ?? $item['category'];
            $vendor = Vendor::updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                [
                    'user_id' => $vendorUser->id,
                    'business_name' => $item['name'],
                    'vendor_type' => $categoryToType[$canonicalCategory] ?? 'portfolio',
                    'category' => $canonicalCategory,
                    'location' => $item['location'],
                    'island_wide' => $item['islandWide'],
                    'description' => $item['description'],
                    'starting_price' => $item['price'],
                    'price_note' => $item['priceNote'],
                    'highlights' => $item['highlights'],
                    'specialties' => $item['specialties'] ?? $item['highlights'],
                    'contact_email' => 'vendor@weddingsphere.lk',
                    'contact_phone' => '+94 77 987 6543',
                    'cover_image_path' => $item['image'] ?? (Vendor::DIRECTORY_CATEGORIES[$canonicalCategory]['image'] ?? null),
                    'rating' => $item['rating'],
                    'reviews_count' => $item['reviews'],
                    'verification_status' => 'approved',
                    'is_featured' => $index < 6,
                ]
            );

            foreach ($item['unavailableDates'] ?? [] as $blockedDate) {
                VendorUnavailableDate::firstOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'date' => $blockedDate,
                    ],
                    [
                        'reason' => 'Booked wedding event',
                    ]
                );
            }

            // Seed two verified couple reviews per vendor for the profile testimonials section
            $reviews = [
                [
                    'couple_name' => 'Kavindi & Roshan Wickremasinghe',
                    'event_meta' => 'Married September 2025 • Cinnamon Grand Colombo',
                    'title' => 'Flawless sacred ceremony coordination',
                    'body' => "Working with {$vendor->business_name} was effortless from our first consultation. During our auspicious Nekath timings they were punctual, respectful, and attentive to every cultural detail.",
                    'rating' => min(5.0, max(4.7, (float) $vendor->rating)),
                ],
                [
                    'couple_name' => 'Shenali & Michael Fernando',
                    'event_meta' => 'Married January 2026 • Shangri-La Hambantota',
                    'title' => 'Exceeded every expectation on our big day',
                    'body' => "Planning our Sri Lankan destination celebration from overseas was seamless with {$vendor->business_name} through WeddingSphere. Communication was transparent and the final experience was worth every rupee.",
                    'rating' => min(5.0, max(4.6, (float) $vendor->rating)),
                ],
            ];

            foreach ($reviews as $rev) {
                VendorReview::firstOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'couple_name' => $rev['couple_name'],
                    ],
                    [
                        'event_meta' => $rev['event_meta'],
                        'title' => $rev['title'],
                        'body' => $rev['body'],
                        'rating' => $rev['rating'],
                        'is_verified' => true,
                    ]
                );
            }
        }

        $this->call(VendorTypesSeeder::class);
        $this->call(MockAccountsSeeder::class);
        $this->call(GuestSeeder::class);
        $this->call(InvitationDesignSeeder::class);
        $this->call(NotificationSeeder::class);
        $this->call(ChatSeeder::class);
        $this->call(PortfolioGallerySeeder::class);
        $this->call(VendorPayoutSeeder::class);
        $this->call(ServiceRosterDemoSeeder::class);

        // Demo audit history is development-only; the seeder re-checks this too.
        if (! app()->environment('production')) {
            $this->call(AuditLogDemoSeeder::class);
        }
    }

    /**
     * Sample vendors mirroring resources/js/vendor-data.js.
     *
     * @return list<array<string, mixed>>
     */
    private function sampleVendors(): array
    {
        return [
            [
                'name' => 'Lotus Pavilion Grand Ballroom',
                'category' => 'venues',
                'location' => 'colombo',
                'islandWide' => false,
                'rating' => 4.8,
                'reviews' => 212,
                'price' => 950000,
                'priceNote' => '150-guest ballroom package',
                'image' => 'images/vendors/venue-grand-ballroom.jpg',
                'description' => 'A pillar-free ballroom in the heart of Colombo with crystal chandeliers, a bridal suite and in-house event coordination.',
                'highlights' => ['Up to 400 guests', 'Bridal suite included', 'Valet parking'],
            ],
            [
                'name' => 'Silver Frame Studios',
                'category' => 'photography',
                'location' => 'colombo',
                'islandWide' => true,
                'rating' => 4.9,
                'reviews' => 188,
                'price' => 185000,
                'priceNote' => 'Full-day coverage, 2 photographers',
                'image' => 'images/vendors/photo-kandyan-poruwa.jpg',
                'description' => 'Editorial-style wedding photography and cinematic highlight films, covering homecomings, poruwa ceremonies and receptions.',
                'highlights' => ['Two photographers', 'Online gallery in 3 weeks', 'Printed album option'],
            ],
            [
                'name' => 'Spice Route Catering',
                'category' => 'catering',
                'location' => 'colombo',
                'islandWide' => false,
                'rating' => 4.8,
                'reviews' => 167,
                'price' => 320000,
                'priceNote' => 'Buffet for 100 guests',
                'image' => 'images/vendors/venue-beach-resort.jpg',
                'description' => 'Sri Lankan and fusion wedding buffets with live hopper and kottu stations, prepared by a team of experienced chefs.',
                'highlights' => ['Live food stations', 'Vegetarian menus', 'Tasting session'],
            ],
            [
                'name' => 'Blush & Bloom Floral Design',
                'category' => 'decoration',
                'location' => 'colombo',
                'islandWide' => true,
                'rating' => 4.9,
                'reviews' => 154,
                'price' => 210000,
                'priceNote' => 'Stage and entrance styling',
                'image' => 'images/vendors/floral-poruwa-decor.jpg',
                'description' => 'Fresh-flower stage designs, poruwa styling and table centrepieces in soft blush, ivory and gold palettes.',
                'highlights' => ['Poruwa styling', 'Fresh flowers', 'Same-day setup crew'],
            ],
            [
                'name' => 'Galle Fort Heritage Courtyard',
                'category' => 'wedding-halls',
                'location' => 'galle',
                'islandWide' => false,
                'rating' => 4.9,
                'reviews' => 96,
                'price' => 780000,
                'priceNote' => 'Courtyard + ceremony setup, 120 guests',
                'image' => 'images/vendors/venue-heritage-courtyard.jpg',
                'description' => 'A restored colonial courtyard inside the fort walls, ideal for intimate ceremonies under frangipani trees at sunset.',
                'highlights' => ['Up to 160 guests', 'Sunset ceremonies', 'Heritage setting'],
                'unavailableDates' => ['2027-01-23'],
            ],
            [
                'name' => 'Glow Bridal Studio',
                'category' => 'beauty',
                'location' => 'colombo',
                'islandWide' => true,
                'rating' => 4.9,
                'reviews' => 201,
                'price' => 90000,
                'priceNote' => 'Bridal makeup, hair and saree draping',
                'image' => 'images/vendors/bridal-makeup-jewellery.jpg',
                'description' => 'Bridal makeup artists and hairstylists who travel to your home or hotel, with a trial session before the big day.',
                'highlights' => ['Trial session', 'Saree draping', 'Travels to your venue'],
            ],
            [
                'name' => 'Poruwa Stories Photography',
                'category' => 'photography',
                'location' => 'kandy',
                'islandWide' => true,
                'rating' => 4.8,
                'reviews' => 122,
                'price' => 120000,
                'priceNote' => 'Ceremony and reception coverage',
                'image' => 'images/vendors/photo-tea-highlands.jpg',
                'description' => 'Warm, candid storytelling for Kandyan and low-country weddings, with a focus on family moments and rituals.',
                'highlights' => ['Candid style', 'Drone shots', 'Digital delivery'],
            ],
            [
                'name' => 'Kandyan Heirloom Jewellers',
                'category' => 'bridal',
                'location' => 'kandy',
                'islandWide' => false,
                'rating' => 4.7,
                'reviews' => 88,
                'price' => 260000,
                'priceNote' => 'Bridal jewellery set',
                'description' => 'Handcrafted Kandyan-style bridal sets and custom designs, made by a family workshop with three generations of experience.',
                'highlights' => ['Custom designs', 'Handcrafted', 'Rental sets available'],
            ],
            [
                'name' => 'Saree Couture by Ishara',
                'category' => 'bridal',
                'location' => 'colombo',
                'islandWide' => false,
                'rating' => 4.8,
                'reviews' => 136,
                'price' => 140000,
                'priceNote' => 'Bridal saree with fitting',
                'image' => 'images/vendors/photo-church-gala.jpg',
                'description' => 'Designer Kandyan osaris, silk sarees and groom outfits, tailored with two fittings and finishing to your timeline.',
                'highlights' => ['Two fittings', 'Groom wear', 'Rental and custom'],
            ],
            [
                'name' => 'Hill Country Tea Estate Gardens',
                'category' => 'venues',
                'location' => 'nuwara-eliya',
                'islandWide' => false,
                'rating' => 4.7,
                'reviews' => 64,
                'price' => 420000,
                'priceNote' => 'Garden ceremony for 80 guests',
                'image' => 'images/vendors/photo-tea-highlands.jpg',
                'description' => 'A misty hillside garden among tea bushes, with a colonial bungalow for the couple and cool-climate photo backdrops.',
                'highlights' => ['Up to 120 guests', 'On-site accommodation', 'Scenic backdrops'],
            ],
            [
                'name' => 'Kandyan Feast Caterers',
                'category' => 'catering',
                'location' => 'kandy',
                'islandWide' => false,
                'rating' => 4.7,
                'reviews' => 103,
                'price' => 240000,
                'priceNote' => 'Buffet for 100 guests',
                'description' => 'Traditional rice-and-curry spreads served in clay pots, plus welcome drinks, sweets and a dedicated service team.',
                'highlights' => ['Traditional menu', 'Clay-pot service', 'Sweets counter'],
            ],
            [
                'name' => 'The Sugar Lotus Cakery',
                'category' => 'cakes',
                'location' => 'colombo',
                'islandWide' => false,
                'rating' => 4.8,
                'reviews' => 119,
                'price' => 45000,
                'priceNote' => 'Three-tier wedding cake',
                'image' => 'images/vendors/wedding-cake-luxury.jpg',
                'description' => 'Custom wedding cakes, cupcake towers and dessert tables, with eggless and vegan options on request.',
                'highlights' => ['Eggless options', 'Dessert tables', 'Free tasting box'],
            ],
            [
                'name' => 'Negombo Lagoon Beach Resort',
                'category' => 'venues',
                'location' => 'negombo',
                'islandWide' => false,
                'rating' => 4.6,
                'reviews' => 141,
                'price' => 560000,
                'priceNote' => 'Beachfront package, 100 guests',
                'image' => 'images/vendors/venue-beach-resort.jpg',
                'description' => 'A beachfront resort with lagoon-view lawns, sunset ceremony decks and rooms for the wedding party.',
                'highlights' => ['Beachfront ceremony', 'Rooms for guests', 'Airport nearby'],
            ],
            [
                'name' => 'Raga Wedding Band',
                'category' => 'music',
                'location' => 'colombo',
                'islandWide' => true,
                'rating' => 4.7,
                'reviews' => 94,
                'price' => 130000,
                'priceNote' => 'Four-hour live performance',
                'description' => 'An eight-piece live band covering baila, Bollywood and classic English hits, with a professional sound crew.',
                'highlights' => ['8-piece band', 'Own sound system', 'Baila and pop sets'],
            ],
            [
                'name' => 'Coastal Light Films',
                'category' => 'videography',
                'location' => 'galle',
                'islandWide' => true,
                'rating' => 4.7,
                'reviews' => 77,
                'price' => 160000,
                'priceNote' => 'Wedding film, 5-minute highlight',
                'image' => 'images/vendors/photo-beach-sunset.jpg',
                'description' => 'Cinematic wedding films and same-day edits shot along the southern coast and beyond.',
                'highlights' => ['Same-day edit', 'Drone footage', '4K delivery'],
                'unavailableDates' => ['2027-01-23', '2027-06-18'],
            ],
            [
                'name' => 'Jaffna Hearth Kitchen',
                'category' => 'catering',
                'location' => 'jaffna',
                'islandWide' => false,
                'rating' => 4.6,
                'reviews' => 49,
                'price' => 180000,
                'priceNote' => 'Buffet for 100 guests',
                'description' => 'Northern-style wedding feasts, from crab curry to traditional sweets, cooked fresh on site.',
                'highlights' => ['Northern cuisine', 'On-site cooking', 'Seafood menus'],
            ],
            [
                'name' => 'Poruwa Dreams Decor',
                'category' => 'poruwa-suppliers',
                'location' => 'kurunegala',
                'islandWide' => false,
                'rating' => 4.6,
                'reviews' => 72,
                'price' => 95000,
                'priceNote' => 'Poruwa and hall decoration',
                'description' => 'Traditional poruwa construction and hall decoration with banana stem, coconut flowers and brass lamps.',
                'highlights' => ['Traditional poruwa', 'Hall decoration', 'Brass oil lamps'],
            ],
            [
                'name' => "Nilu's Bridal Artistry",
                'category' => 'beauty',
                'location' => 'galle',
                'islandWide' => false,
                'rating' => 4.6,
                'reviews' => 59,
                'price' => 55000,
                'priceNote' => 'Bridal makeup and hair',
                'description' => 'Natural-finish bridal makeup and hairstyling for southern-coast weddings, with early-morning availability.',
                'highlights' => ['Natural look', 'Early starts', 'Bridesmaid packages'],
            ],
            [
                'name' => 'Vintage Wheels Wedding Cars',
                'category' => 'transport',
                'location' => 'kandy',
                'islandWide' => true,
                'rating' => 4.6,
                'reviews' => 52,
                'price' => 75000,
                'priceNote' => 'Classic car with chauffeur, 6 hours',
                'description' => 'Restored classic cars decorated with fresh flowers, with uniformed chauffeurs for the bridal party.',
                'highlights' => ['Classic cars', 'Floral decoration', 'Chauffeur included'],
            ],
            [
                'name' => 'Inkwell & Lotus Stationery',
                'category' => 'invitations',
                'location' => 'colombo',
                'islandWide' => true,
                'rating' => 4.7,
                'reviews' => 66,
                'price' => 38000,
                'priceNote' => '100 printed invitations',
                'description' => 'Letterpress and foil-stamped invitations, save-the-dates and ceremony programmes in Sinhala, Tamil and English.',
                'highlights' => ['Trilingual designs', 'Foil stamping', 'Island-wide delivery'],
            ],
            [
                'name' => 'Ceylon Table Banquets',
                'category' => 'catering',
                'location' => 'negombo',
                'islandWide' => false,
                'rating' => 4.5,
                'reviews' => 58,
                'price' => 150000,
                'priceNote' => 'Buffet for 100 guests',
                'description' => 'Reliable banquet catering with seafood specials for beach and hotel weddings around Negombo.',
                'highlights' => ['Seafood specials', 'Hotel partnerships', 'Staff included'],
            ],
            [
                'name' => 'Baila Beats DJ Collective',
                'category' => 'djs',
                'location' => 'negombo',
                'islandWide' => true,
                'rating' => 4.5,
                'reviews' => 67,
                'price' => 60000,
                'priceNote' => 'Five-hour DJ set with lighting',
                'description' => 'High-energy DJs and MCs with dance-floor lighting, perfect for homecoming parties and receptions.',
                'highlights' => ['MC included', 'Dance-floor lighting', 'Custom playlists'],
            ],
            [
                'name' => 'Pixel & Petal',
                'category' => 'photography',
                'location' => 'kurunegala',
                'islandWide' => false,
                'rating' => 4.5,
                'reviews' => 41,
                'price' => 85000,
                'priceNote' => 'Ceremony coverage, 1 photographer',
                'image' => 'images/vendors/photo-church-gala.jpg',
                'description' => 'Friendly, affordable photography for small and mid-size weddings, with quick turnaround on edited photos.',
                'highlights' => ['Quick turnaround', 'Budget friendly', 'Pre-shoot included'],
            ],
            [
                'name' => 'Sacred Grove Garden Venue',
                'category' => 'venues',
                'location' => 'anuradhapura',
                'islandWide' => false,
                'rating' => 4.4,
                'reviews' => 27,
                'price' => 300000,
                'priceNote' => 'Garden venue, 150 guests',
                'description' => 'A tree-shaded garden venue with a covered stage and plenty of parking, close to the sacred city.',
                'highlights' => ['Covered stage', 'Ample parking', 'Up to 250 guests'],
            ],
            [
                'name' => 'Sunset Mandap Studio',
                'category' => 'decoration',
                'location' => 'matara',
                'islandWide' => false,
                'rating' => 4.4,
                'reviews' => 33,
                'price' => 70000,
                'priceNote' => 'Mandap and entrance decor',
                'description' => 'Colourful mandap and entrance decoration for southern weddings, with lighting and drapery included.',
                'highlights' => ['Lighting included', 'Drapery', 'Quick setup'],
            ],
            [
                'name' => 'Trinco Bay Photography',
                'category' => 'photography',
                'location' => 'trincomalee',
                'islandWide' => false,
                'rating' => 4.6,
                'reviews' => 36,
                'price' => 110000,
                'priceNote' => 'Beach shoot and ceremony coverage',
                'image' => 'images/vendors/photo-beach-sunset.jpg',
                'description' => 'Golden-hour beach portraits and ceremony photography on the east coast, with an optional engagement shoot.',
                'highlights' => ['Beach portraits', 'Golden-hour shoots', 'Engagement shoot option'],
            ],
        ];
    }
}
