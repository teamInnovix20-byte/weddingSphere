<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoupleRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_couple_registration_page_renders_successfully(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('Create Your Wedding Workspace');
    }

    public function test_portal_couple_redirects_to_registration(): void
    {
        $response = $this->get(route('portal.choose', 'couple'));

        $response->assertRedirect(route('register'));
    }

    public function test_couple_registration_creates_user_and_wedding_and_logs_in(): void
    {
        $response = $this->post(route('register.store'), [
            'bride_name' => 'Amaya Perera',
            'groom_name' => 'Kavinda Silva',
            'email' => 'amaya.kavinda@example.lk',
            'phone' => '+94 77 555 1234',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'ceremony_type' => 'poruwa',
            'location' => 'colombo',
            'venue_name' => 'Shangri-La Colombo',
            'guest_count_target' => 250,
            'total_budget' => 4500000,
        ]);

        $response->assertRedirect(route('workspace.overview'));
        $this->assertAuthenticated();

        $user = User::where('email', 'amaya.kavinda@example.lk')->firstOrFail();
        $this->assertSame('couple', $user->role);
        $this->assertSame('Amaya Perera & Kavinda Silva', $user->name);
        $this->assertTrue(Hash::check('SecretPass123!', $user->password));

        $wedding = Wedding::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Amaya Perera', $wedding->bride_name);
        $this->assertSame('Kavinda Silva', $wedding->groom_name);
        $this->assertSame('poruwa', $wedding->ceremony_type);
        $this->assertSame('colombo', $wedding->location);
        $this->assertSame(250, $wedding->guest_count_target);
        $this->assertSame('LKR', $wedding->currency);
        $this->assertSame('planning', $wedding->status);
    }

    public function test_couple_registration_validates_required_and_unique_fields(): void
    {
        User::factory()->create(['email' => 'taken@example.lk']);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'bride_name' => '',
            'groom_name' => '',
            'email' => 'taken@example.lk',
            'phone' => '',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
            'ceremony_type' => 'invalid-type',
            'wedding_date' => '2020-01-01',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'bride_name',
            'groom_name',
            'email',
            'phone',
            'password',
            'ceremony_type',
            'wedding_date',
        ]);
        $this->assertGuest();
    }
}
