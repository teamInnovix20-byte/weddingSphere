<?php

namespace Tests\Feature;

use App\Models\GuestParty;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GuestCsvTest extends TestCase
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

    public function test_import_builds_households_members_dietary_tags_and_seating(): void
    {
        [$user, $wedding] = $this->couple();

        $wedding->guestTables()->create([
            'number' => 5,
            'name' => 'Kandyan Kin',
            'capacity' => 10,
            'sort_order' => 5,
        ]);

        $csv = implode("\n", [
            'party,guest_name,side,vip,ceremonies,email,phone,role,age_group,rsvp_status,dietary,table',
            'Silva Household,Nimal Silva,bride,1,both,nimal@example.lk,+94 77 111 2222,primary,adult,attending,jain|vegan,5',
            'Silva Household,Anoma Silva,bride,1,both,,,companion,adult,pending,,5',
            'Fernando Household,Natasha Fernando,groom,0,gala,natasha@example.lk,,primary,adult,pending,nut_allergy,',
        ]);

        $file = UploadedFile::fake()->createWithContent('guests.csv', $csv);

        $this->actingAs($user)
            ->post(route('workspace.guests.import'), ['csv' => $file])
            ->assertRedirect(route('workspace.guests'));

        $silva = GuestParty::where('display_name', 'Silva Household')->firstOrFail();
        $this->assertSame('bride', $silva->side);
        $this->assertTrue($silva->is_vip);
        $this->assertCount(2, $silva->guests);
        $this->assertSame(['jain', 'vegan'], $silva->guests->firstWhere('name', 'Nimal Silva')->dietary_requirements);
        $this->assertNotNull($silva->guests->firstWhere('name', 'Nimal Silva')->guest_table_id);

        $fernando = GuestParty::where('display_name', 'Fernando Household')->firstOrFail();
        $this->assertSame('gala', $fernando->ceremonies);
        $this->assertSame(['nut_allergy'], $fernando->guests->first()->dietary_requirements);
        $this->assertNull($fernando->guests->first()->guest_table_id);
    }

    public function test_import_requires_the_party_and_guest_name_columns(): void
    {
        [$user] = $this->couple();

        $file = UploadedFile::fake()->createWithContent('guests.csv', "name,email\nSomeone,someone@example.lk\n");

        $this->actingAs($user)
            ->post(route('workspace.guests.import'), ['csv' => $file])
            ->assertSessionHasErrors('csv');
    }

    public function test_import_rejects_unreadable_files(): void
    {
        [$user] = $this->couple();

        $this->actingAs($user)
            ->post(route('workspace.guests.import'), [])
            ->assertSessionHasErrors('csv');
    }

    public function test_export_streams_the_filtered_guest_list(): void
    {
        [$user, $wedding] = $this->couple();

        $party = $wedding->guestParties()->create([
            'display_name' => 'Export Household',
            'side' => 'bride',
            'ceremonies' => 'both',
            'primary_email' => 'export@example.lk',
        ]);

        $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Export Guest',
            'role' => 'primary',
            'age_group' => 'adult',
            'rsvp_status' => 'attending',
            'dietary_requirements' => ['jain'],
        ]);

        $response = $this->actingAs($user)->get(route('workspace.guests.export'));

        $response->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString('party,side,vip,ceremonies', $csv);
        $this->assertStringContainsString('Export Household', $csv);
        $this->assertStringContainsString('Export Guest', $csv);
        $this->assertStringContainsString('jain', $csv);
    }

    public function test_export_only_includes_the_authenticated_couples_guests(): void
    {
        [$user] = $this->couple();

        $otherUser = User::factory()->create(['role' => 'couple']);
        $otherWedding = Wedding::factory()->create(['user_id' => $otherUser->id]);
        $foreign = $otherWedding->guestParties()->create([
            'display_name' => 'Foreign Export Household',
            'side' => 'groom',
            'ceremonies' => 'both',
        ]);
        $foreign->guests()->create([
            'wedding_id' => $otherWedding->id,
            'name' => 'Foreign Export Guest',
            'rsvp_status' => 'pending',
        ]);

        $csv = $this->actingAs($user)
            ->get(route('workspace.guests.export'))
            ->streamedContent();

        $this->assertStringNotContainsString('Foreign Export Household', $csv);
    }
}
