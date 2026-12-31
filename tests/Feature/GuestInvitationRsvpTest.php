<?php

namespace Tests\Feature;

use App\Models\GuestParty;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestInvitationRsvpTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Wedding, 1: GuestParty}
     */
    private function invitation(): array
    {
        $user = User::factory()->create(['role' => 'couple']);
        $wedding = Wedding::factory()->create(['user_id' => $user->id]);

        $party = $wedding->guestParties()->create([
            'display_name' => 'The Ratnayake Household',
            'side' => 'bride',
            'is_vip' => true,
            'ceremonies' => 'both',
            'dispatch_status' => 'delivered',
            'rsvp_deadline' => now()->addWeeks(2)->toDateString(),
        ]);

        $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Mohan Ratnayake',
            'role' => 'primary',
            'age_group' => 'adult',
            'is_primary_contact' => true,
            'rsvp_status' => 'pending',
            'sort_order' => 0,
        ]);

        $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Swarna Ratnayake',
            'role' => 'companion',
            'age_group' => 'adult',
            'rsvp_status' => 'pending',
            'sort_order' => 1,
        ]);

        return [$wedding, $party];
    }

    public function test_a_valid_token_renders_the_personalised_invitation_and_records_an_open(): void
    {
        [, $party] = $this->invitation();

        $this->get(route('guest.invitation', ['token' => $party->invitation_token]))
            ->assertOk()
            ->assertSee('The Ratnayake Household')
            ->assertSee('Mohan Ratnayake')
            ->assertSee('Swarna Ratnayake');

        $party->refresh();

        $this->assertSame(1, $party->opened_count);
        $this->assertSame('opened', $party->dispatch_status);
        $this->assertNotNull($party->last_opened_at);
    }

    public function test_guest_invitation_uses_minimal_header_and_rsvp_without_transport(): void
    {
        [, $party] = $this->invitation();

        $this->get(route('guest.invitation', ['token' => $party->invitation_token]))
            ->assertOk()
            ->assertSee('alt="WeddingSphere"', false)
            ->assertDontSee('sticky top-0', false)
            ->assertDontSee('Invitation &amp; Details', false)
            ->assertDontSee('Travel &amp; Stay', false)
            ->assertDontSee('Gift Registry')
            ->assertDontSee('Photo Album')
            ->assertDontSee('Travel &amp; Transport', false)
            ->assertDontSee('name="transport_preference"', false);
    }

    public function test_an_unknown_token_redirects_to_the_expired_page(): void
    {
        $this->get(route('guest.invitation', ['token' => 'not-a-real-token']))
            ->assertRedirect(route('guest.invitation.expired'));

        $this->get(route('guest.invitation.expired'))
            ->assertOk()
            ->assertDontSee('Travel &amp; Lodging Guides', false);
    }

    public function test_accepting_records_per_guest_status_dietary_and_logistics(): void
    {
        [, $party] = $this->invitation();

        [$mohan, $swarna] = $party->guests()->orderBy('sort_order')->get()->all();

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'attending' => 'yes',
            'guests' => [
                $mohan->id => ['status' => 'attending', 'dietary_requirements' => ['diabetic'], 'dietary_notes' => 'Low sodium', 'accessibility_needs' => 'Step-free'],
                $swarna->id => ['status' => 'attending', 'dietary_requirements' => ['vegetarian']],
            ],
            'transport_preference' => 'shuttle',
            'wishes' => 'May the Triple Gem bless your union.',
        ])->assertRedirect(route('guest.invitation', ['token' => $party->invitation_token]));

        $mohan->refresh();
        $swarna->refresh();

        $this->assertSame('attending', $mohan->rsvp_status);
        $this->assertSame(['diabetic'], $mohan->dietary_requirements);
        $this->assertSame('Low sodium', $mohan->dietary_notes);
        $this->assertSame('Step-free', $mohan->accessibility_needs);
        $this->assertSame('shuttle', $mohan->transport_preference);
        $this->assertNotNull($mohan->responded_at);
        $this->assertSame('attending', $swarna->rsvp_status);
        $this->assertSame('May the Triple Gem bless your union.', $swarna->wishes);
    }

    public function test_declining_marks_every_member_of_the_household_as_declined(): void
    {
        [, $party] = $this->invitation();

        $statuses = $party->guests()->pluck('id')->mapWithKeys(
            fn (int $id) => [$id => ['status' => 'attending']]
        )->all();

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'attending' => 'no',
            'guests' => $statuses,
        ])->assertRedirect();

        $this->assertSame(2, $party->guests()->where('rsvp_status', 'declined')->count());
    }

    public function test_members_belonging_to_another_invitation_are_rejected(): void
    {
        [, $party] = $this->invitation();

        $otherWedding = Wedding::factory()->create(['user_id' => User::factory()->create(['role' => 'couple'])->id]);
        $foreignGuest = $otherWedding->guests()->create([
            'guest_party_id' => $otherWedding->guestParties()->create([
                'display_name' => 'Foreign Household',
                'side' => 'groom',
                'ceremonies' => 'both',
            ])->id,
            'name' => 'Foreign Guest',
            'rsvp_status' => 'pending',
        ]);

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'attending' => 'yes',
            'guests' => [
                $foreignGuest->id => ['status' => 'attending'],
            ],
        ])->assertStatus(422);

        $this->assertSame('pending', $foreignGuest->fresh()->rsvp_status);
    }

    public function test_attendance_answer_is_required(): void
    {
        [, $party] = $this->invitation();
        $guest = $party->guests()->first();

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'guests' => [$guest->id => ['status' => 'attending']],
        ])->assertSessionHasErrors('attending');
    }
}
