<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\GuestTable;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Wedding}
     */
    private function couple(): array
    {
        $user = User::factory()->create(['role' => 'couple']);
        $wedding = Wedding::factory()->create(['user_id' => $user->id]);

        return [$user, $wedding];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function party(Wedding $wedding, array $overrides = []): GuestParty
    {
        $party = $wedding->guestParties()->create(array_merge([
            'display_name' => 'Test Household',
            'side' => 'bride',
            'ceremonies' => 'both',
            'primary_email' => 'household@example.lk',
            'primary_phone' => '+94 77 000 0000',
            'dispatch_status' => 'delivered',
            'sent_at' => now()->subDays(3),
        ], $overrides));

        $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Primary Guest',
            'role' => 'primary',
            'age_group' => 'adult',
            'is_primary_contact' => true,
            'rsvp_status' => 'attending',
            'dietary_requirements' => ['jain'],
            'sort_order' => 0,
        ]);

        return $party;
    }

    public function test_guests_page_requires_authentication(): void
    {
        $this->get(route('workspace.guests'))->assertRedirect(route('login'));
    }

    public function test_guests_page_renders_the_authenticated_couples_households(): void
    {
        [$user, $wedding] = $this->couple();
        $this->party($wedding, ['display_name' => 'Ratnayake Household']);

        $this->actingAs($user)
            ->get(route('workspace.guests'))
            ->assertOk()
            ->assertSee('Ratnayake Household')
            ->assertSee('1 Invitations / Households', false)
            ->assertSee('Primary Guest');
    }

    public function test_store_creates_a_household_with_its_members(): void
    {
        [$user, $wedding] = $this->couple();

        $response = $this->actingAs($user)->post(route('workspace.guests.store'), [
            'display_name' => 'Perera Residence',
            'side' => 'groom',
            'ceremonies' => 'gala',
            'is_vip' => '1',
            'primary_email' => 'perera@example.lk',
            'guests' => [
                ['name' => 'Roshan Perera', 'role' => 'primary', 'age_group' => 'adult', 'rsvp_status' => 'attending', 'dietary_requirements' => ['jain', 'vegan']],
                ['name' => 'Niluka Perera', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'pending'],
            ],
        ]);

        $response->assertRedirect(route('workspace.guests'));

        $party = GuestParty::where('display_name', 'Perera Residence')->firstOrFail();

        $this->assertSame($wedding->id, $party->wedding_id);
        $this->assertTrue($party->is_vip);
        $this->assertSame('gala', $party->ceremonies);
        $this->assertCount(2, $party->guests);
        $this->assertSame(['jain', 'vegan'], $party->guests->firstWhere('name', 'Roshan Perera')->dietary_requirements);
    }

    public function test_update_reconciles_members_removing_ones_left_out(): void
    {
        [$user, $wedding] = $this->couple();
        $party = $this->party($wedding);

        $keep = $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Kept Guest',
            'role' => 'companion',
            'age_group' => 'adult',
            'rsvp_status' => 'pending',
            'sort_order' => 1,
        ]);

        $this->actingAs($user)->put(route('workspace.guests.update', $party), [
            'display_name' => 'Renamed Household',
            'side' => 'bride',
            'ceremonies' => 'poruwa',
            'guests' => [
                ['id' => $keep->id, 'name' => 'Kept Guest', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'declined'],
                ['name' => 'Brand New Guest', 'role' => 'primary', 'age_group' => 'adult', 'rsvp_status' => 'pending'],
            ],
        ])->assertRedirect(route('workspace.guests'));

        $party->refresh();

        $this->assertSame('Renamed Household', $party->display_name);
        $this->assertSame('poruwa', $party->ceremonies);
        $this->assertSame(2, $party->guests()->count());
        $this->assertDatabaseMissing('guests', ['name' => 'Primary Guest']);
        $this->assertDatabaseHas('guests', ['name' => 'Brand New Guest', 'guest_party_id' => $party->id]);
        $this->assertDatabaseHas('guests', ['name' => 'Kept Guest', 'rsvp_status' => 'declined']);
    }

    public function test_destroy_removes_the_household_and_its_members(): void
    {
        [$user, $wedding] = $this->couple();
        $party = $this->party($wedding);

        $this->actingAs($user)
            ->delete(route('workspace.guests.destroy', $party))
            ->assertRedirect(route('workspace.guests'));

        $this->assertDatabaseMissing('guest_parties', ['id' => $party->id]);
        $this->assertDatabaseMissing('guests', ['guest_party_id' => $party->id]);
    }

    public function test_bulk_actions_mark_attending_assign_tables_and_resend(): void
    {
        [$user, $wedding] = $this->couple();
        $party = $this->party($wedding, ['dispatch_status' => 'bounced', 'bounce_type' => 'hard']);
        $party->guests()->update(['rsvp_status' => 'pending']);
        $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Second Guest',
            'role' => 'companion',
            'age_group' => 'adult',
            'rsvp_status' => 'pending',
            'sort_order' => 1,
        ]);

        $table = $wedding->guestTables()->create([
            'number' => 1,
            'name' => 'Presidential',
            'capacity' => 10,
            'sort_order' => 1,
        ]);

        $this->actingAs($user)->patch(route('workspace.guests.bulk.attending'), [
            'party_ids' => [$party->id],
        ])->assertRedirect();

        $this->assertSame(2, $party->guests()->where('rsvp_status', 'attending')->count());

        $this->actingAs($user)->patch(route('workspace.guests.bulk.table'), [
            'party_ids' => [$party->id],
            'guest_table_id' => $table->id,
        ])->assertRedirect();

        $this->assertSame(2, Guest::where('guest_party_id', $party->id)->where('guest_table_id', $table->id)->count());

        $this->actingAs($user)->patch(route('workspace.guests.bulk.resend'), [
            'party_ids' => [$party->id],
        ])->assertRedirect();

        $party->refresh();
        $this->assertSame('sent', $party->dispatch_status);
        $this->assertNull($party->bounce_type);
    }

    public function test_table_capacity_is_enforced_on_bulk_assignment(): void
    {
        [$user, $wedding] = $this->couple();
        $party = $this->party($wedding);
        $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Second Guest',
            'role' => 'companion',
            'age_group' => 'adult',
            'rsvp_status' => 'pending',
            'sort_order' => 1,
        ]);

        $table = $wedding->guestTables()->create([
            'number' => 2,
            'name' => 'Tiny Table',
            'capacity' => 1,
            'sort_order' => 2,
        ]);

        $this->actingAs($user)
            ->patch(route('workspace.guests.bulk.table'), [
                'party_ids' => [$party->id],
                'guest_table_id' => $table->id,
            ])
            ->assertSessionHasErrors('guest_table_id');

        $this->assertSame(0, Guest::where('guest_table_id', $table->id)->count());
    }

    public function test_household_can_be_created_and_edited_for_its_own_wedding_only(): void
    {
        [$owner, $wedding] = $this->couple();
        $party = $this->party($wedding);

        $stranger = User::factory()->create(['role' => 'couple']);
        Wedding::factory()->create(['user_id' => $stranger->id]);

        $this->actingAs($stranger)
            ->put(route('workspace.guests.update', $party), [
                'display_name' => 'Hijacked',
                'side' => 'bride',
                'ceremonies' => 'both',
                'guests' => [['name' => 'Injected']],
            ])
            ->assertForbidden();

        $this->actingAs($stranger)
            ->delete(route('workspace.guests.destroy', $party))
            ->assertForbidden();
    }

    public function test_filters_narrow_the_guest_list_server_side(): void
    {
        [$user, $wedding] = $this->couple();

        $brideVip = $this->party($wedding, ['display_name' => 'Bride Vip Household', 'side' => 'bride', 'is_vip' => true]);
        $groomAwaiting = $this->party($wedding, ['display_name' => 'Groom Awaiting Household', 'side' => 'groom']);
        $groomAwaiting->guests()->update(['rsvp_status' => 'pending', 'dietary_requirements' => null]);

        $declined = $this->party($wedding, ['display_name' => 'Declined Household', 'side' => 'groom']);
        $declined->guests()->update(['rsvp_status' => 'declined', 'dietary_requirements' => null]);

        // Seat everyone so the global "unseated guests" panel stays empty and
        // cannot leak a filtered-out household name into the response.
        $table = $wedding->guestTables()->create([
            'number' => 1,
            'name' => 'Test Table',
            'capacity' => 50,
            'sort_order' => 1,
        ]);
        Guest::where('wedding_id', $wedding->id)->update(['guest_table_id' => $table->id]);

        $this->actingAs($user)
            ->get(route('workspace.guests', ['side' => 'bride']))
            ->assertSee('Bride Vip Household')
            ->assertDontSee('Groom Awaiting Household');

        $this->actingAs($user)
            ->get(route('workspace.guests', ['vip' => '1']))
            ->assertSee('Bride Vip Household')
            ->assertDontSee('Declined Household');

        $this->actingAs($user)
            ->get(route('workspace.guests', ['rsvp' => 'awaiting']))
            ->assertSee('Groom Awaiting Household')
            ->assertDontSee('Declined Household');

        $this->actingAs($user)
            ->get(route('workspace.guests', ['dietary' => 'jain']))
            ->assertSee('Bride Vip Household')
            ->assertDontSee('Groom Awaiting Household');

        $this->actingAs($user)
            ->get(route('workspace.guests', ['q' => 'Declined']))
            ->assertSee('Declined Household')
            ->assertDontSee('Bride Vip Household');
    }

    public function test_seating_tables_can_be_managed(): void
    {
        [$user, $wedding] = $this->couple();

        $this->actingAs($user)->post(route('workspace.guest-tables.store'), [
            'number' => 7,
            'name' => 'Bridal Party',
            'capacity' => 12,
            'zone' => 'Grand Heritage Pavilion',
            'sightline_note' => 'Poruwa sightline',
            'sort_order' => 7,
        ])->assertRedirect();

        $table = GuestTable::where('wedding_id', $wedding->id)->where('number', 7)->firstOrFail();
        $this->assertSame(12, $table->capacity);

        $this->actingAs($user)->put(route('workspace.guest-tables.update', $table), [
            'number' => 7,
            'name' => 'Bridal Party Renamed',
            'capacity' => 8,
        ])->assertRedirect();

        $this->assertSame('Bridal Party Renamed', $table->fresh()->name);

        $this->actingAs($user)
            ->delete(route('workspace.guest-tables.destroy', $table))
            ->assertRedirect();

        $this->assertDatabaseMissing('guest_tables', ['id' => $table->id]);
    }

    public function test_dispatch_monitor_and_export_are_reachable(): void
    {
        [$user, $wedding] = $this->couple();
        $this->party($wedding, ['display_name' => 'Dispatch Household', 'dispatch_status' => 'bounced', 'bounce_type' => 'hard', 'bounce_reason' => 'Mailbox unavailable']);

        $this->actingAs($user)
            ->get(route('workspace.guests.dispatch'))
            ->assertOk()
            ->assertSee('Dispatch Household')
            ->assertSee('Mailbox unavailable');

        $response = $this->actingAs($user)->get(route('workspace.guests.export'));

        $response->assertOk();
        $this->assertStringContainsString('Dispatch Household', $response->streamedContent());
    }
}
