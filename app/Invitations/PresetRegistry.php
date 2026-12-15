<?php

namespace App\Invitations;

/**
 * Turns the static preset definitions in config/invitation.php into complete
 * invitation schemas (theme + ordered blocks).
 */
class PresetRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return config('invitation.presets', []);
    }

    public static function exists(string $key): bool
    {
        return array_key_exists($key, self::all());
    }

    public static function defaultKey(): string
    {
        return (string) config('invitation.default_preset', 'kandyan');
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /**
     * Build a full invitation schema for a preset.
     *
     * @return array<string, mixed>
     */
    public static function schema(string $key): array
    {
        $preset = self::get($key) ?? self::get(self::defaultKey()) ?? [];

        $paletteKey = $preset['palette'] ?? config('invitation.default_palette', 'kandyan');
        $palette = config('invitation.palettes.'.$paletteKey, config('invitation.palettes.kandyan'));

        $blocks = [
            self::block('hero', ['eyebrow' => $preset['eyebrow'] ?? 'Auspicious Nuptials']),
            self::block('blessing', ['text' => $preset['blessing'] ?? '']),
            self::block('countdown'),
            self::block('verse', ['text' => $preset['verse'] ?? '']),
            self::block('itinerary', [
                'title' => 'Sacred Schedule of Events',
                'items' => self::sampleItinerary(),
            ]),
            self::block('venue'),
            self::block('dress_code'),
            self::block('rsvp'),
            self::block('footer'),
        ];

        return [
            'theme' => [
                'palette' => [
                    'accent' => $palette['accent'],
                    'ink' => $palette['ink'],
                    'background' => $palette['background'],
                    'soft' => $palette['soft'],
                    'metallic' => $palette['metallic'],
                ],
                'font' => array_merge(config('invitation.default_fonts', []), $preset['font'] ?? []),
                'languages' => [
                    'primary' => 'en',
                    'secondary' => 'si',
                ],
                'motif' => $preset['motif'] ?? 'none',
                'motif_opacity' => 0.06,
                'envelope' => [
                    'enabled' => true,
                    'seal' => 'gold',
                    'liner' => 'botanical',
                ],
            ],
            'blocks' => $blocks,
            'rsvp' => [
                'deadline' => null,
                'allow_decline' => true,
                'show_dietary' => true,
                'show_accessibility' => true,
                'show_wishes' => true,
            ],
        ];
    }

    /**
     * A pre-built block with preset overrides.
     *
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    public static function block(string $type, array $props = []): array
    {
        $block = BlockRegistry::blockDefaults($type);
        $block['props'] = array_merge($block['props'], $props);

        return $block;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function sampleItinerary(): array
    {
        return [
            ['icon' => 'music', 'time' => '08:45 AM', 'title' => 'Guest Reception', 'description' => 'Ceremonial welcome with traditional drummers and Ceylon tea.', 'highlight' => false],
            ['icon' => 'sparkles', 'time' => '09:24 AM', 'title' => 'Poruwa Rituals', 'description' => 'Auspicious Nekath, Jayamangala Gatha and the tying of the sacred thread.', 'highlight' => true],
            ['icon' => 'utensils', 'time' => '11:30 AM', 'title' => 'Nuptial Feast', 'description' => 'A royal Sri Lankan banquet with traditional sweetmeats.', 'highlight' => false],
            ['icon' => 'cake', 'time' => '06:30 PM', 'title' => 'Evening Gala', 'description' => 'Cocktails, string quartet and dancing into the night.', 'highlight' => false],
        ];
    }
}
