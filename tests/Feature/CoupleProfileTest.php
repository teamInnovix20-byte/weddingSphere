<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoupleProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_couple_sees_real_database_profile_and_wedding_data_without_hardcoded_demo_names(): void
    {
        $user = User::factory()->create([
            'name' => 'Shenali & Dinuka',
            'email' => 'shenali.dinuka@weddingsphere.lk',
            'role' => 'couple',
            'phone' => '+94 77 555 0101',
        ]);

        $wedding = Wedding::create([
            'user_id' => $user->id,
            'title' => "Shenali & Dinuka's Poruwa & Reception",
            'bride_name' => 'Shenali Perera',
            'groom_name' => 'Dinuka Jayawardena',
            'wedding_date' => now()->addDays(120)->toDateString(),
            'nekath_time' => '09:42 AM',
            'ceremony_type' => 'poruwa',
            'venue_name' => 'Heritance Tea Factory',
            'location' => 'nuwara-eliya',
            'theme' => 'Royal Kandyan Heritage & Floral Gala',
            'guest_count_target' => 280,
            'total_budget' => 5750000.00,
            'currency' => 'LKR',
            'status' => 'active',
        ]);

        $party = GuestParty::factory()->create(['wedding_id' => $wedding->id]);
        Guest::factory()->create(['wedding_id' => $wedding->id, 'guest_party_id' => $party->id, 'rsvp_status' => 'attending']);
        Guest::factory()->create(['wedding_id' => $wedding->id, 'guest_party_id' => $party->id, 'rsvp_status' => 'pending']);

        $vendorOwner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::create([
            'user_id' => $vendorOwner->id,
            'business_name' => 'Test Studio LK',
            'slug' => 'test-studio-lk',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
        ]);

        VendorInquiry::create([
            'reference_code' => 'INQ-9001',
            'vendor_id' => $vendor->id,
            'user_id' => $user->id,
            'couple_name' => 'Shenali & Dinuka',
            'email' => $user->email,
            'phone' => '+94 77 555 0101',
            'message' => 'Confirming our wedding photography package.',
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($user)->get(route('profile.show'));

        $response->assertOk()
            ->assertSee('Shenali Perera &amp; Dinuka Jayawardena', false)
            ->assertSee('shenali.dinuka@weddingsphere.lk')
            ->assertSee('+94 77 555 0101')
            ->assertSee('Heritance Tea Factory, Nuwara Eliya')
            ->assertSee('09:42 AM')
            ->assertSee('1 / 2')
            ->assertSee('50% attending')
            ->assertSee('1 Vendor')
            ->assertSee('LKR 5,750,000')
            ->assertDontSee('Claire Senanayake')
            ->assertDontSee('Julian Jayawardena')
            ->assertDontSee('claire.s@luxuryweddings.lk')
            ->assertDontSee('Claire &amp; Julian', false);

        $this->actingAs($user)
            ->get(route('settings.show', 'billing'))
            ->assertOk()
            ->assertSee('Shenali Perera')
            ->assertSee('shenali.dinuka@weddingsphere.lk')
            ->assertDontSee('Claire Senanayake')
            ->assertDontSee('claire.s@luxuryweddings.lk');
    }

    public function test_non_couple_user_without_wedding_can_view_profile_cleanly(): void
    {
        $vendorUser = User::factory()->create([
            'name' => 'Serendib Artisan Studio',
            'email' => 'studio@weddingsphere.lk',
            'role' => 'vendor',
            'phone' => '+94 77 888 9999',
        ]);

        $this->actingAs($vendorUser)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Serendib Artisan Studio')
            ->assertSee('studio@weddingsphere.lk')
            ->assertDontSee('Claire Senanayake')
            ->assertDontSee('Julian Jayawardena');
    }

    public function test_couple_can_update_profile_wedding_details_and_avatar_photo(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Shenali & Dinuka',
            'email' => 'couple.edit@weddingsphere.lk',
            'role' => 'couple',
            'phone' => '+94 77 111 2222',
        ]);

        $wedding = Wedding::create([
            'user_id' => $user->id,
            'title' => 'Original Title',
            'bride_name' => 'Shenali Perera',
            'groom_name' => 'Dinuka Jayawardena',
            'wedding_date' => '2027-06-18',
            'nekath_time' => '09:42 AM',
            'ceremony_type' => 'poruwa',
            'venue_name' => 'Old Venue',
            'location' => 'colombo',
            'status' => 'active',
        ]);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $photo = UploadedFile::fake()->createWithContent('avatar.png', $pngBytes);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'bride_name' => 'Amaya Fernando',
            'groom_name' => 'Kasun Silva',
            'email' => 'amaya.kasun@weddingsphere.lk',
            'phone' => '+94 71 222 3333',
            'venue_name' => 'Galle Face Hotel',
            'wedding_date' => '2027-09-24',
            'nekath_time' => '10:15 AM',
            'photo' => $photo,
        ]);

        $response->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Profile details updated successfully.');

        $user->refresh();
        $wedding->refresh();

        $this->assertSame('Amaya & Kasun', $user->name);
        $this->assertSame('amaya.kasun@weddingsphere.lk', $user->email);
        $this->assertSame('+94 71 222 3333', $user->phone);
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);

        $this->assertSame('Amaya Fernando', $wedding->bride_name);
        $this->assertSame('Kasun Silva', $wedding->groom_name);
        $this->assertSame('Galle Face Hotel', $wedding->venue_name);
        $this->assertSame('2027-09-24', $wedding->wedding_date?->format('Y-m-d'));
        $this->assertSame('10:15 AM', $wedding->nekath_time);
    }

    public function test_profile_update_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@weddingsphere.lk']);

        $user = User::factory()->create([
            'name' => 'Couple One',
            'email' => 'couple.one@weddingsphere.lk',
            'role' => 'couple',
        ]);

        Wedding::create([
            'user_id' => $user->id,
            'title' => 'Test Wedding',
            'bride_name' => 'Nethmi Perera',
            'groom_name' => 'Ravindu De Silva',
            'ceremony_type' => 'poruwa',
            'location' => 'colombo',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'bride_name' => 'Nethmi Perera',
                'groom_name' => 'Ravindu De Silva',
                'email' => 'taken@weddingsphere.lk',
            ])
            ->assertSessionHasErrors('email');
    }
}
