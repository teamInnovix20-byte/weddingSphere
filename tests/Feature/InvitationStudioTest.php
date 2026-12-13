<?php

namespace Tests\Feature;

use App\Invitations\BlockRegistry;
use App\Invitations\InvitationDesignService;
use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\InvitationDesign;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvitationStudioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Wedding, 2: GuestParty}
     */
    private function workspace(): array
    {
        $user = User::factory()->create(['role' => 'couple']);
        $wedding = Wedding::factory()->create([
            'user_id' => $user->id,
            'bride_name' => 'Anjali Perera',
            'groom_name' => 'Dinuka Fernando',
            'wedding_date' => now()->addMonths(4)->toDateString(),
        ]);

        $party = $wedding->guestParties()->create([
            'display_name' => 'The Perera Household',
            'side' => 'bride',
            'ceremonies' => 'both',
            'dispatch_status' => 'delivered',
            'rsvp_deadline' => now()->addWeeks(2)->toDateString(),
        ]);

        $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Sunil Perera',
            'role' => 'primary',
            'age_group' => 'adult',
            'is_primary_contact' => true,
            'rsvp_status' => 'pending',
            'sort_order' => 0,
        ]);

        return [$user, $wedding, $party];
    }

    /**
     * @return array<string, mixed>
     */
    private function draftSchema(Wedding $wedding): array
    {
        return app(InvitationDesignService::class)->draftFor($wedding)->schema;
    }

    public function test_studio_requires_authentication(): void
    {
        $this->get(route('workspace.guests.studio'))->assertRedirect(route('login'));
    }

    public function test_studio_bootstraps_one_draft_from_the_default_preset(): void
    {
        [$user, $wedding] = $this->workspace();

        $this->actingAs($user)
            ->get(route('workspace.guests.studio'))
            ->assertOk()
            ->assertSee('Digital Invitation Studio')
            ->assertSee('Anjali Perera')
            ->assertSee('Dinuka Fernando');

        $designs = $wedding->invitationDesigns()->get();

        $this->assertCount(1, $designs);
        $this->assertSame(InvitationDesign::STATUS_DRAFT, $designs->first()->status);
        $this->assertSame('kandyan', $designs->first()->preset_key);
    }

    public function test_autosave_updates_the_draft_without_publishing(): void
    {
        [$user, $wedding] = $this->workspace();

        $schema = $this->draftSchema($wedding);
        $schema['blocks'][1]['props']['text'] = 'A quietly updated blessing line.';

        $this->actingAs($user)
            ->patchJson(route('workspace.guests.studio.draft'), ['schema' => $schema])
            ->assertOk()
            ->assertJsonStructure(['saved_at', 'preview_url']);

        $draft = app(InvitationDesignService::class)->draftFor($wedding);

        $this->assertSame('A quietly updated blessing line.', $draft->schema['blocks'][1]['props']['text']);
        $this->assertSame(0, $wedding->invitationDesigns()->published()->count());
    }

    public function test_guests_only_see_a_design_after_it_is_published(): void
    {
        [$user, $wedding, $party] = $this->workspace();

        $schema = $this->draftSchema($wedding);
        $schema['blocks'][3]['props']['text'] = 'Draft-only verse visible to nobody yet.';

        $this->actingAs($user)
            ->patchJson(route('workspace.guests.studio.draft'), ['schema' => $schema])
            ->assertOk();

        $guestUrl = route('guest.invitation', ['token' => $party->invitation_token]);

        $this->get($guestUrl)
            ->assertOk()
            ->assertDontSee('Draft-only verse visible to nobody yet.')
            ->assertSee('Anjali Perera');

        $this->actingAs($user)
            ->post(route('workspace.guests.studio.publish'))
            ->assertRedirect(route('workspace.guests.studio'));

        $this->assertSame(1, $wedding->invitationDesigns()->published()->count());

        $this->get($guestUrl)
            ->assertOk()
            ->assertSee('Draft-only verse visible to nobody yet.');
    }

    public function test_unpublishing_withdraws_the_live_snapshot(): void
    {
        [$user, $wedding] = $this->workspace();

        $this->actingAs($user)->post(route('workspace.guests.studio.publish'))->assertRedirect();
        $this->assertSame(1, $wedding->invitationDesigns()->published()->count());

        $this->actingAs($user)->post(route('workspace.guests.studio.unpublish'))->assertRedirect();
        $this->assertSame(0, $wedding->invitationDesigns()->published()->count());
    }

    public function test_presets_blocks_and_reordering_are_server_actions(): void
    {
        [$user, $wedding] = $this->workspace();

        $this->actingAs($user)
            ->post(route('workspace.guests.studio.preset'), ['preset' => 'modern'])
            ->assertRedirect(route('workspace.guests.studio'));

        $draft = app(InvitationDesignService::class)->draftFor($wedding);
        $this->assertSame('modern', $draft->preset_key);
        $this->assertSame('#3d3d3d', $draft->schema['theme']['palette']['accent']);

        $this->actingAs($user)
            ->post(route('workspace.guests.studio.blocks.store'), ['type' => 'image'])
            ->assertRedirect();

        $draft->refresh();
        $types = array_column($draft->schema['blocks'], 'type');
        $this->assertContains('image', $types);

        $imageId = collect($draft->schema['blocks'])->firstWhere('type', 'image')['id'];
        $previousNeighbour = collect($draft->schema['blocks'])
            ->takeWhile(fn (array $block) => $block['id'] !== $imageId)
            ->last()['id'];

        $this->actingAs($user)
            ->post(route('workspace.guests.studio.blocks.move', ['block' => $imageId]), ['direction' => 'up'])
            ->assertRedirect();

        $this->actingAs($user)
            ->delete(route('workspace.guests.studio.blocks.destroy', ['block' => $imageId]))
            ->assertRedirect();

        $draft->refresh();
        $this->assertNotContains('image', array_column($draft->schema['blocks'], 'type'));
        $this->assertTrue(BlockRegistry::exists('image'));
        $this->assertNotNull($previousNeighbour);
    }

    public function test_the_rsvp_block_cannot_be_duplicated(): void
    {
        [$user, $wedding] = $this->workspace();

        $schema = $this->draftSchema($wedding);
        $rsvp = collect($schema['blocks'])->firstWhere('type', 'rsvp');
        $rsvp['id'] = 'bduplicate';
        $schema['blocks'][] = $rsvp;

        $this->actingAs($user)
            ->patchJson(route('workspace.guests.studio.draft'), ['schema' => $schema])
            ->assertStatus(422)
            ->assertJsonValidationErrors('schema.blocks');

        $types = array_column($this->draftSchema($wedding)['blocks'], 'type');
        $this->assertSame(1, count(array_keys($types, 'rsvp')));
    }

    public function test_preview_renders_the_saved_draft_for_the_couple(): void
    {
        [$user, $wedding] = $this->workspace();

        $schema = $this->draftSchema($wedding);
        $schema['blocks'][3]['props']['text'] = 'Preview-only verse for the couple.';

        app(InvitationDesignService::class)->saveDraft($wedding, $schema);

        $this->actingAs($user)
            ->get(route('workspace.guests.studio.preview'))
            ->assertOk()
            ->assertSee('Preview-only verse for the couple.')
            ->assertSee('Preview mode — responses are disabled until the invitation is published.');
    }

    public function test_images_can_be_uploaded_for_blocks(): void
    {
        Storage::fake('public');

        [$user, $wedding] = $this->workspace();

        $response = $this->actingAs($user)
            ->postJson(route('workspace.guests.studio.assets'), [
                'image' => UploadedFile::fake()->create('invite.jpg', 100, 'image/jpeg'),
            ])
            ->assertOk()
            ->assertJsonStructure(['id', 'url', 'name']);

        $asset = $wedding->invitationAssets()->findOrFail($response->json('id'));

        $this->assertSame('invite.jpg', $asset->original_name);

        Storage::disk('public')->assertExists($asset->path);
    }

    public function test_guest_images_must_belong_to_the_wedding(): void
    {
        [$user, $wedding] = $this->workspace();
        [, , $otherParty] = $this->workspace();

        $foreignWedding = $otherParty->wedding;
        $foreignAsset = $foreignWedding->invitationAssets()->create([
            'disk' => 'public',
            'path' => 'invitations/'.$foreignWedding->id.'/photo.jpg',
            'kind' => 'block',
        ]);

        $schema = $this->draftSchema($wedding);
        $schema['blocks'][] = array_merge(
            BlockRegistry::blockDefaults('image'),
            ['id' => 'bimage', 'props' => ['asset_id' => $foreignAsset->id, 'caption' => null, 'full_bleed' => false]]
        );

        $this->actingAs($user)
            ->patchJson(route('workspace.guests.studio.draft'), ['schema' => $schema])
            ->assertStatus(422)
            ->assertJsonValidationErrors('schema.blocks');
    }

    public function test_the_public_page_falls_back_to_the_preset_before_any_design_exists(): void
    {
        [, $wedding, $party] = $this->workspace();

        $this->assertSame(0, $wedding->invitationDesigns()->count());

        $this->get(route('guest.invitation', ['token' => $party->invitation_token]))
            ->assertOk()
            ->assertSee('Anjali Perera')
            ->assertSee('Dinuka Fernando');

        $this->assertSame(0, $wedding->invitationDesigns()->count());
        $this->assertSame(1, $party->fresh()->opened_count);
    }

    public function test_contact_fields_and_guest_names_render_on_the_public_page(): void
    {
        [, , $party] = $this->workspace();

        $this->get(route('guest.invitation', ['token' => $party->invitation_token]))
            ->assertOk()
            ->assertSee('The Perera Household')
            ->assertSee('Sunil Perera');
    }

    public function test_dietary_constants_are_exposed_to_the_rsvp_block(): void
    {
        $this->assertNotEmpty(Guest::DIETARY_OPTIONS);
        $this->assertNotEmpty(Guest::TRANSPORT_OPTIONS);
    }
}
