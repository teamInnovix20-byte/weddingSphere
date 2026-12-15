<?php

namespace App\Invitations;

use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\InvitationDesign;
use App\Models\Wedding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reads, normalises and persists digital invitation designs.
 *
 * A wedding always has at most one `draft` row (the editable copy) and one
 * `published` row (the snapshot guests see).
 */
class InvitationDesignService
{
    public function draftFor(Wedding $wedding): InvitationDesign
    {
        $draft = $wedding->invitationDesigns()
            ->where('status', InvitationDesign::STATUS_DRAFT)
            ->first();

        if ($draft) {
            return $draft;
        }

        $preset = PresetRegistry::defaultKey();

        return $wedding->invitationDesigns()->create([
            'status' => InvitationDesign::STATUS_DRAFT,
            'preset_key' => $preset,
            'schema' => $this->normalize(
                $this->personalize(PresetRegistry::schema($preset), $wedding),
                $wedding
            ),
        ]);
    }

    public function publishedFor(Wedding $wedding): ?InvitationDesign
    {
        return $wedding->invitationDesigns()->published()->first();
    }

    /**
     * Schema the guest page should render. Never falls back to the draft.
     *
     * @return array<string, mixed>
     */
    public function schemaFor(Wedding $wedding): array
    {
        $published = $this->publishedFor($wedding);

        if ($published && $published->schema) {
            return $this->normalize($published->schema, $wedding);
        }

        $preset = PresetRegistry::defaultKey();

        return $this->personalize(PresetRegistry::schema($preset), $wedding);
    }

    /**
     * Persist the editable draft.
     *
     * @param  array<string, mixed>  $schema
     */
    public function saveDraft(Wedding $wedding, array $schema, ?string $presetKey = null): InvitationDesign
    {
        $draft = $this->draftFor($wedding);
        $normalized = $this->normalize($schema, $wedding);

        $draft->forceFill([
            'preset_key' => $presetKey ?? $draft->preset_key,
            'schema' => $normalized,
        ])->save();

        return $draft;
    }

    /**
     * Copy the draft into the live published snapshot.
     */
    public function publish(Wedding $wedding): InvitationDesign
    {
        return DB::transaction(function () use ($wedding) {
            $draft = $this->draftFor($wedding);

            $wedding->invitationDesigns()
                ->where('status', InvitationDesign::STATUS_PUBLISHED)
                ->delete();

            return $wedding->invitationDesigns()->create([
                'status' => InvitationDesign::STATUS_PUBLISHED,
                'preset_key' => $draft->preset_key,
                'schema' => $draft->schema,
                'published_at' => now(),
            ]);
        });
    }

    public function unpublish(Wedding $wedding): void
    {
        $wedding->invitationDesigns()
            ->where('status', InvitationDesign::STATUS_PUBLISHED)
            ->delete();
    }

    public function applyPreset(Wedding $wedding, string $presetKey): InvitationDesign
    {
        $schema = $this->personalize(PresetRegistry::schema($presetKey), $wedding);

        return $this->saveDraft($wedding, $schema, $presetKey);
    }

    /**
     * Append a fresh block to the draft.
     */
    public function addBlock(Wedding $wedding, string $type): InvitationDesign
    {
        $draft = $this->draftFor($wedding);
        $schema = $draft->schema;

        $block = BlockRegistry::blockDefaults($type);
        $block['id'] = $this->newBlockId();

        if ($type === 'rsvp' && $this->hasBlock($schema, 'rsvp')) {
            return $draft;
        }

        $schema['blocks'][] = $block;

        return $this->saveDraft($wedding, $schema, $draft->preset_key);
    }

    public function removeBlock(Wedding $wedding, string $blockId): InvitationDesign
    {
        $draft = $this->draftFor($wedding);
        $schema = $draft->schema;

        $schema['blocks'] = array_values(array_filter(
            $schema['blocks'] ?? [],
            fn (array $block) => ! ($block['id'] === $blockId && $block['type'] !== 'rsvp')
        ));

        return $this->saveDraft($wedding, $schema, $draft->preset_key);
    }

    public function moveBlock(Wedding $wedding, string $blockId, string $direction): InvitationDesign
    {
        $draft = $this->draftFor($wedding);
        $blocks = $draft->schema['blocks'] ?? [];

        $index = null;

        foreach ($blocks as $position => $block) {
            if ($block['id'] === $blockId) {
                $index = $position;
                break;
            }
        }

        if ($index !== null) {
            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if (isset($blocks[$target])) {
                [$blocks[$index], $blocks[$target]] = [$blocks[$target], $blocks[$index]];
            }
        }

        $schema = $draft->schema;
        $schema['blocks'] = $blocks;

        return $this->saveDraft($wedding, $schema, $draft->preset_key);
    }

    /**
     * Merge defaults into untrusted editor input so the renderer can trust it.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public function normalize(array $schema, Wedding $wedding): array
    {
        $base = PresetRegistry::schema(PresetRegistry::defaultKey());
        $theme = $schema['theme'] ?? [];

        $schema['theme'] = [
            'palette' => array_merge($base['theme']['palette'], $theme['palette'] ?? []),
            'font' => array_merge($base['theme']['font'], $theme['font'] ?? []),
            'languages' => array_merge($base['theme']['languages'], $theme['languages'] ?? []),
            'motif' => $theme['motif'] ?? $base['theme']['motif'],
            'motif_opacity' => $theme['motif_opacity'] ?? $base['theme']['motif_opacity'],
            'envelope' => array_merge($base['theme']['envelope'], $theme['envelope'] ?? []),
        ];

        $schema['rsvp'] = array_merge($base['rsvp'], $schema['rsvp'] ?? []);

        $blocks = [];
        $seenIds = [];
        $rsvpSeen = false;

        foreach ($schema['blocks'] ?? [] as $block) {
            $type = $block['type'] ?? null;

            if (! is_string($type) || ! BlockRegistry::exists($type)) {
                continue;
            }

            if ($type === 'rsvp') {
                if ($rsvpSeen) {
                    continue;
                }

                $rsvpSeen = true;
            }

            $defaults = BlockRegistry::blockDefaults($type);
            $id = (string) ($block['id'] ?? '');

            if ($id === '' || in_array($id, $seenIds, true)) {
                $id = $this->newBlockId();
            }

            $seenIds[] = $id;

            $blocks[] = [
                'id' => $id,
                'type' => $type,
                'visible' => (bool) ($block['visible'] ?? true),
                'settings' => array_merge($defaults['settings'], is_array($block['settings'] ?? null) ? $block['settings'] : []),
                'props' => $this->normalizeProps($type, is_array($block['props'] ?? null) ? $block['props'] : []),
            ];
        }

        if (! $rsvpSeen) {
            $block = BlockRegistry::blockDefaults('rsvp');
            $block['id'] = $this->newBlockId();
            $blocks[] = $block;
        }

        $limit = (int) config('invitation.limits.max_blocks', 40);
        $schema['blocks'] = array_slice($blocks, 0, $limit);

        return $schema;
    }

    /**
     * Fill the blanks with the couple's real wedding details.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public function personalize(array $schema, Wedding $wedding): array
    {
        $bride = $wedding->bride_name ?: 'The Bride';
        $groom = $wedding->groom_name ?: 'The Groom';
        $date = $wedding->wedding_date;
        $venue = $wedding->venue_name ?: '';
        $initials = mb_strtoupper(mb_substr($bride, 0, 1).' & '.mb_substr($groom, 0, 1));

        foreach ($schema['blocks'] as $index => $block) {
            $props = $block['props'] ?? [];

            switch ($block['type']) {
                case 'hero':
                    $props['names'] = $bride.' & '.$groom;
                    $props['monogram'] = $props['monogram'] ?: $initials;
                    $props['date_line'] = $props['date_line'] ?: ($date?->format('l, F j, Y') ?? '');
                    $props['venue_line'] = $props['venue_line'] ?: $venue;
                    break;

                case 'countdown':
                    $props['target_date'] = $props['target_date'] ?: $date?->toDateString();
                    break;

                case 'venue':
                    $props['name'] = $props['name'] ?: $venue;
                    $props['address'] = $props['address'] ?: $wedding->location;
                    break;

                case 'footer':
                    $props['monogram'] = $props['monogram'] ?: $initials;
                    break;
            }

            $schema['blocks'][$index]['props'] = $props;
        }

        return $schema;
    }

    /**
     * Everything the shared invitation shell needs to render.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public function viewData(Wedding $wedding, array $schema, ?GuestParty $party, bool $isPreview = false): array
    {
        if ($party && ! $party->relationLoaded('guests')) {
            $party->load(['guests' => fn ($query) => $query->with('table')->orderBy('sort_order')->orderBy('id')]);
        }

        return [
            'schema' => $schema,
            'wedding' => $wedding,
            'party' => $party,
            'guests' => $party?->guests ?? collect(),
            'assets' => $this->assetMap($wedding),
            'dietaryOptions' => Guest::DIETARY_OPTIONS,
            'transportOptions' => Guest::TRANSPORT_OPTIONS,
            'isPreview' => $isPreview,
            'googleFonts' => $this->googleFontQuery($schema['theme']),
        ];
    }

    /**
     * @return array<int, string> asset id => public URL
     */
    public function assetMap(Wedding $wedding): array
    {
        return $wedding->invitationAssets()
            ->get()
            ->mapWithKeys(fn ($asset) => [$asset->id => $asset->url()])
            ->all();
    }

    /**
     * Google Fonts families needed by a theme.
     *
     * @param  array<string, mixed>  $theme
     * @return list<string>
     */
    public function googleFontQuery(array $theme): string
    {
        $fonts = config('invitation.fonts', []);
        $selected = array_unique(array_filter([
            $theme['font']['display'] ?? null,
            $theme['font']['body'] ?? null,
            $theme['font']['script'] ?? null,
            ($theme['languages']['secondary'] ?? 'none') !== 'none' ? ($theme['font']['secondary'] ?? 'Noto Serif Sinhala') : null,
        ]));

        $families = [];

        foreach ($selected as $family) {
            if (isset($fonts[$family]['google'])) {
                $families[] = $fonts[$family]['google'];
            }
        }

        return implode('&family=', $families);
    }

    /**
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    private function normalizeProps(string $type, array $props): array
    {
        $definition = BlockRegistry::definition($type);
        $normalized = [];

        foreach ($definition['fields'] ?? [] as $name => $field) {
            $value = $props[$name] ?? BlockRegistry::fieldDefault($field);

            if (($field['type'] ?? 'text') === 'repeater') {
                $items = [];

                foreach (is_array($value) ? $value : [] as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $normalizedItem = [];

                    foreach ($field['fields'] as $childName => $child) {
                        $normalizedItem[$childName] = $item[$childName] ?? BlockRegistry::fieldDefault($child);
                    }

                    $items[] = $normalizedItem;
                }

                $value = array_slice($items, 0, (int) ($field['max'] ?? 16));
            }

            $normalized[$name] = $value;
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private function hasBlock(array $schema, string $type): bool
    {
        foreach ($schema['blocks'] ?? [] as $block) {
            if (($block['type'] ?? null) === $type) {
                return true;
            }
        }

        return false;
    }

    private function newBlockId(): string
    {
        return 'b'.Str::lower(Str::random(8));
    }
}
