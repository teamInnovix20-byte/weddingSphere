<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_registration_page_renders_with_vendor_onboarding_badge(): void
    {
        $response = $this->get(route('vendor.register'));

        $response->assertOk();
        $response->assertSee('Register Your Artisan Storefront');
        $response->assertSee('Vendor Onboarding');
        $response->assertDontSee('Couple Mode');
    }

    public function test_portal_vendor_redirects_to_vendor_registration(): void
    {
        $this->get(route('portal.choose', 'vendor'))
            ->assertRedirect(route('vendor.register'));
    }

    public function test_portfolio_vendor_registration_creates_pending_vendor_with_samples_and_redirects(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $response = $this->post(route('vendor.register.store'), [
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'business_name' => 'Serendib Heritage Photography',
            'name' => 'Kanishka Alahakoon',
            'location' => 'colombo',
            'price_min' => 125000,
            'phone' => '+94 77 123 4567',
            'br_number' => 'PV 00293481',
            'verification_doc' => UploadedFile::fake()->create('br-cert.pdf', 200, 'application/pdf'),
            'starter_samples' => [
                UploadedFile::fake()->createWithContent(
                    'sample1.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
                ),
                UploadedFile::fake()->createWithContent(
                    'sample2.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
                ),
            ],
            'description' => 'Editorial Poruwa and destination wedding photography across Sri Lanka.',
            'specialties' => ['Kandyan Tradition', 'Destination Weddings'],
            'email' => 'bookings@serendibmedia.lk',
            'password' => 'ArtisanPass123!',
            'password_confirmation' => 'ArtisanPass123!',
            'terms_accepted' => '1',
        ]);

        $response->assertRedirect(route('vendor.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'bookings@serendibmedia.lk')->firstOrFail();
        $this->assertSame('vendor', $user->role);
        $this->assertTrue(Hash::check('ArtisanPass123!', $user->password));

        $vendor = Vendor::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('portfolio', $vendor->vendor_type);
        $this->assertSame('photography', $vendor->category);
        $this->assertSame('pending', $vendor->verification_status);
        $this->assertSame('PV 00293481', $vendor->business_registration_no);
        $this->assertCount(2, $vendor->starter_samples);
        $this->assertNotNull($vendor->verification_doc_path);

        $dashboard = $this->get(route('vendor.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Your storefront is currently Pending Admin Verification.');
        $dashboard->assertSee('Portfolio &amp; Gallery', false);
        $dashboard->assertSee('Packages &amp; Pricing', false);
        $dashboard->assertDontSee('Starter Work Samples');
        $dashboard->assertDontSee('Your Storefront Modules');
    }

    public function test_service_and_rental_vendors_load_their_specific_dashboard_modules(): void
    {
        $this->post(route('vendor.register.store'), [
            'vendor_type' => 'service',
            'category' => 'music-bands',
            'business_name' => 'Ceylon Brass Collective',
            'name' => 'Ruwan Perera',
            'location' => 'kandy',
            'price_min' => 150000,
            'phone' => '+94 77 333 4444',
            'br_number' => '199112345678',
            'description' => 'Six-piece live wedding band and bilingual MC services.',
            'service_specs' => '6-Piece Live Band, 100-400 Pax',
            'specialties' => ['Live Music', 'Bilingual MC'],
            'email' => 'band@ceylonbrass.lk',
            'password' => 'BandPass123!',
            'password_confirmation' => 'BandPass123!',
            'terms_accepted' => '1',
        ])->assertRedirect(route('vendor.dashboard'));

        $this->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Services & Equipment Offered')
            ->assertSee('6-Piece Live Band, 100-400 Pax');

        $this->post(route('logout'));

        $this->post(route('vendor.register.store'), [
            'vendor_type' => 'rental',
            'category' => 'tent-rental',
            'business_name' => 'Lanka Marquee Rentals',
            'name' => 'Suresh Silva',
            'location' => 'islandwide',
            'price_min' => 95000,
            'phone' => '+94 71 888 9999',
            'br_number' => 'BR-778899',
            'description' => 'Glass-top marquees, sound systems, and generator rentals islandwide.',
            'delivery_available' => '1',
            'setup_included' => '1',
            'email' => 'rent@lankamarquee.lk',
            'password' => 'RentalPass123!',
            'password_confirmation' => 'RentalPass123!',
            'terms_accepted' => '1',
        ])->assertRedirect(route('vendor.dashboard'));

        $this->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Equipment Inventory & Quantities')
            ->assertSee('Delivery & Setup')
            ->assertSee('Rental Packages');
    }

    public function test_category_must_match_selected_vendor_classification(): void
    {
        $response = $this->from(route('vendor.register'))->post(route('vendor.register.store'), [
            'vendor_type' => 'rental',
            'category' => 'photography',
            'business_name' => 'Invalid Combo',
            'name' => 'Test Owner',
            'location' => 'colombo',
            'price_min' => 50000,
            'phone' => '+94 77 000 0000',
            'br_number' => 'BR-111',
            'description' => 'Testing category mismatch validation.',
            'email' => 'mismatch@example.lk',
            'password' => 'ValidPass123!',
            'password_confirmation' => 'ValidPass123!',
            'terms_accepted' => '1',
        ]);

        $response->assertRedirect(route('vendor.register'));
        $response->assertSessionHasErrors('category');
        $this->assertGuest();
    }
}
