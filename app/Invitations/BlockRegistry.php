<?php

namespace App\Invitations;

use Illuminate\Validation\Rule;

/**
 * Central catalogue of every invitation block: editor metadata, defaults,
 * validation rules and the Blade partial that renders it.
 */
class BlockRegistry
{
    /**
     * Settings shared by every block.
     */
    public static function settingsDefaults(): array
    {
        return [
            'width' => 'contained',
            'background' => 'none',
            'padding' => 'md',
            'align' => 'center',
        ];
    }

    /**
     * Rules shared by every block.
     *
     * @return array<string, mixed>
     */
    public static function settingsRules(string $prefix): array
    {
        return [
            $prefix.'.width' => ['required', Rule::in(['contained', 'full'])],
            $prefix.'.background' => ['required', Rule::in(['none', 'soft', 'theme'])],
            $prefix.'.padding' => ['required', Rule::in(['none', 'sm', 'md', 'lg'])],
            $prefix.'.align' => ['required', Rule::in(['left', 'center', 'right'])],
        ];
    }

    /**
     * Every block definition keyed by type.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'hero' => [
                'label' => 'Hero & Couple Names',
                'icon' => 'sparkles',
                'description' => 'Monogram, names, families, date and venue.',
                'settings' => ['width' => 'full', 'background' => 'none', 'padding' => 'lg', 'align' => 'center'],
                'fields' => [
                    'eyebrow' => ['label' => 'Eyebrow line', 'type' => 'text', 'default' => 'Auspicious Nuptials', 'max' => 120],
                    'names' => ['label' => 'Display names', 'type' => 'text', 'default' => '', 'max' => 120],
                    'names_secondary' => ['label' => 'Display names (second language)', 'type' => 'text', 'default' => '', 'max' => 120],
                    'families' => ['label' => 'Family names', 'type' => 'text', 'default' => '', 'max' => 160],
                    'families_secondary' => ['label' => 'Family names (second language)', 'type' => 'text', 'default' => '', 'max' => 160],
                    'date_line' => ['label' => 'Date line', 'type' => 'text', 'default' => '', 'max' => 90],
                    'venue_line' => ['label' => 'Venue line', 'type' => 'text', 'default' => '', 'max' => 160],
                    'monogram' => ['label' => 'Monogram', 'type' => 'text', 'default' => '', 'max' => 12],
                    'background_asset_id' => ['label' => 'Background image', 'type' => 'asset', 'default' => null],
                    'overlay' => ['label' => 'Image overlay strength', 'type' => 'range', 'default' => 30, 'min' => 0, 'max' => 90],
                ],
            ],

            'blessing' => [
                'label' => 'Blessing Line',
                'icon' => 'heart',
                'description' => 'A short blessing or welcome line.',
                'fields' => [
                    'text' => ['label' => 'Blessing', 'type' => 'textarea', 'default' => 'Under the blessings of our parents, elders, and the Triple Gem.', 'max' => 500],
                    'text_secondary' => ['label' => 'Blessing (second language)', 'type' => 'textarea', 'default' => '', 'max' => 500],
                    'style' => ['label' => 'Type style', 'type' => 'select', 'default' => 'italic', 'options' => ['serif' => 'Serif', 'italic' => 'Italic serif', 'script' => 'Script']],
                ],
            ],

            'verse' => [
                'label' => 'Invitation Verse',
                'icon' => 'quote',
                'description' => 'The main invitation paragraph.',
                'fields' => [
                    'text' => ['label' => 'Verse', 'type' => 'textarea', 'default' => 'Together with our families, we request the honour of your presence as we celebrate our marriage.', 'max' => 2000],
                    'text_secondary' => ['label' => 'Verse (second language)', 'type' => 'textarea', 'default' => '', 'max' => 2000],
                    'max_width' => ['label' => 'Text width', 'type' => 'select', 'default' => 'md', 'options' => ['sm' => 'Narrow', 'md' => 'Medium', 'lg' => 'Wide']],
                ],
            ],

            'countdown' => [
                'label' => 'Countdown',
                'icon' => 'clock',
                'description' => 'Live countdown to the wedding day.',
                'fields' => [
                    'label' => ['label' => 'Label', 'type' => 'text', 'default' => 'Counting down to our forever', 'max' => 90],
                    'target_date' => ['label' => 'Target date', 'type' => 'date', 'default' => null],
                ],
            ],

            'itinerary' => [
                'label' => 'Ceremony Itinerary',
                'icon' => 'list-checks',
                'description' => 'Timeline of the day with times and highlights.',
                'fields' => [
                    'title' => ['label' => 'Section title', 'type' => 'text', 'default' => 'Sacred Schedule of Events', 'max' => 120],
                    'items' => [
                        'label' => 'Schedule items',
                        'type' => 'repeater',
                        'max' => 16,
                        'item_label' => 'item',
                        'fields' => [
                            'icon' => ['label' => 'Icon', 'type' => 'select', 'default' => 'sparkles', 'options' => [
                                'sparkles' => 'Sparkles', 'music' => 'Music', 'utensils' => 'Feast', 'cake' => 'Cake',
                                'clock' => 'Clock', 'map-pin' => 'Location', 'heart' => 'Heart', 'star' => 'Star',
                            ]],
                            'time' => ['label' => 'Time', 'type' => 'text', 'default' => '', 'max' => 24],
                            'title' => ['label' => 'Title', 'type' => 'text', 'default' => '', 'max' => 120],
                            'description' => ['label' => 'Description', 'type' => 'textarea', 'default' => '', 'max' => 300],
                            'highlight' => ['label' => 'Highlight this moment', 'type' => 'toggle', 'default' => false],
                        ],
                    ],
                ],
            ],

            'venue' => [
                'label' => 'Venue & Directions',
                'icon' => 'map-pin',
                'description' => 'Location card with an optional map link.',
                'fields' => [
                    'name' => ['label' => 'Venue name', 'type' => 'text', 'default' => '', 'max' => 160],
                    'address' => ['label' => 'Address', 'type' => 'text', 'default' => '', 'max' => 255],
                    'map_url' => ['label' => 'Map link', 'type' => 'text', 'default' => null, 'max' => 500],
                    'button_label' => ['label' => 'Button label', 'type' => 'text', 'default' => 'View Map & Directions', 'max' => 60],
                    'image_asset_id' => ['label' => 'Venue image', 'type' => 'asset', 'default' => null],
                ],
            ],

            'dress_code' => [
                'label' => 'Dress Code',
                'icon' => 'palette',
                'description' => 'Attire note with a colour palette.',
                'fields' => [
                    'note' => ['label' => 'Dress code note', 'type' => 'textarea', 'default' => 'Traditional Sri Lankan formal or black tie.', 'max' => 500],
                    'swatches' => ['label' => 'Palette swatches', 'type' => 'swatches', 'default' => ['#732f46', '#c9a24a', '#fff8f6'], 'max' => 6],
                ],
            ],

            'image' => [
                'label' => 'Image',
                'icon' => 'images',
                'description' => 'A single photo with an optional caption.',
                'settings' => ['width' => 'contained', 'background' => 'none', 'padding' => 'md', 'align' => 'center'],
                'fields' => [
                    'asset_id' => ['label' => 'Image', 'type' => 'asset', 'default' => null],
                    'caption' => ['label' => 'Caption', 'type' => 'text', 'default' => '', 'max' => 160],
                    'full_bleed' => ['label' => 'Full width', 'type' => 'toggle', 'default' => false],
                ],
            ],

            'divider' => [
                'label' => 'Divider',
                'icon' => 'minus',
                'description' => 'A decorative separator.',
                'settings' => ['width' => 'contained', 'background' => 'none', 'padding' => 'sm', 'align' => 'center'],
                'fields' => [
                    'style' => ['label' => 'Style', 'type' => 'select', 'default' => 'ornament', 'options' => ['line' => 'Thin line', 'ornament' => 'Ornament', 'dots' => 'Dots']],
                ],
            ],

            'spacer' => [
                'label' => 'Spacer',
                'icon' => 'arrow-up-down',
                'description' => 'Vertical breathing room.',
                'settings' => ['width' => 'contained', 'background' => 'none', 'padding' => 'none', 'align' => 'center'],
                'fields' => [
                    'height' => ['label' => 'Height', 'type' => 'select', 'default' => 'md', 'options' => ['sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large']],
                ],
            ],

            'rsvp' => [
                'label' => 'RSVP Form',
                'icon' => 'list-checks',
                'description' => 'The guest attendance form. Required once.',
                'settings' => ['width' => 'contained', 'background' => 'soft', 'padding' => 'lg', 'align' => 'left'],
                'fields' => [
                    'title' => ['label' => 'Heading', 'type' => 'text', 'default' => 'Confirm Your Attendance', 'max' => 120],
                    'note' => ['label' => 'Intro note', 'type' => 'textarea', 'default' => '', 'max' => 400],
                ],
            ],

            'footer' => [
                'label' => 'Footer',
                'icon' => 'mail',
                'description' => 'Closing line, monogram and hashtag.',
                'settings' => ['width' => 'full', 'background' => 'soft', 'padding' => 'lg', 'align' => 'center'],
                'fields' => [
                    'text' => ['label' => 'Closing line', 'type' => 'textarea', 'default' => 'With love and gratitude, we cannot wait to celebrate with you.', 'max' => 500],
                    'text_secondary' => ['label' => 'Closing line (second language)', 'type' => 'textarea', 'default' => '', 'max' => 500],
                    'monogram' => ['label' => 'Monogram', 'type' => 'text', 'default' => '', 'max' => 12],
                    'hashtag' => ['label' => 'Hashtag', 'type' => 'text', 'default' => '', 'max' => 60],
                ],
            ],
        ];
    }

    /**
     * Block types in editor order.
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::definitions());
    }

    public static function exists(string $type): bool
    {
        return array_key_exists($type, self::definitions());
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function definition(string $type): ?array
    {
        return self::definitions()[$type] ?? null;
    }

    /**
     * Editor palette metadata (no validation internals).
     *
     * @return list<array{key: string, label: string, icon: string, description: string}>
     */
    public static function catalog(): array
    {
        $catalog = [];

        foreach (self::definitions() as $key => $definition) {
            $catalog[] = [
                'key' => $key,
                'label' => $definition['label'],
                'icon' => $definition['icon'],
                'description' => $definition['description'],
            ];
        }

        return $catalog;
    }

    /**
     * Complete default block payload for a type.
     *
     * @return array<string, mixed>
     */
    public static function blockDefaults(string $type): array
    {
        $definition = self::definition($type) ?? ['fields' => []];

        $props = [];

        foreach ($definition['fields'] ?? [] as $name => $field) {
            $props[$name] = self::fieldDefault($field);
        }

        return [
            'id' => null,
            'type' => $type,
            'visible' => true,
            'settings' => array_merge(self::settingsDefaults(), $definition['settings'] ?? []),
            'props' => $props,
        ];
    }

    /**
     * Default value for one field definition.
     */
    public static function fieldDefault(array $field): mixed
    {
        $default = $field['default'] ?? null;

        if (($field['type'] ?? 'text') === 'repeater') {
            return [];
        }

        return $default;
    }

    /**
     * Validation rules for one block's props, scoped under a prefix.
     *
     * @return array<string, mixed>
     */
    public static function rules(string $type, string $prefix): array
    {
        $definition = self::definition($type);

        if (! $definition) {
            return [];
        }

        $rules = [];

        foreach ($definition['fields'] as $name => $field) {
            $rules = array_merge($rules, self::fieldRules($field, $prefix.'.'.$name));
        }

        return $rules;
    }

    /**
     * Rules for a single field definition.
     *
     * @return array<string, mixed>
     */
    public static function fieldRules(array $field, string $path): array
    {
        $type = $field['type'] ?? 'text';
        $max = $field['max'] ?? 255;

        return match ($type) {
            'textarea' => [$path => ['nullable', 'string', 'max:'.($field['max'] ?? 5000)]],
            'date' => [$path => ['nullable', 'date_format:Y-m-d']],
            'select' => [$path => ['nullable', 'string', Rule::in(array_keys($field['options'] ?? []))]],
            'asset' => [$path => ['nullable', 'integer', 'min:1']],
            'toggle' => [$path => ['boolean']],
            'range' => [$path => ['nullable', 'numeric', 'min:'.($field['min'] ?? 0), 'max:'.($field['max'] ?? 100)]],
            'repeater' => self::repeaterRules($field, $path),
            'swatches' => [
                $path => ['nullable', 'array', 'max:'.($field['max'] ?? 6)],
                $path.'.*' => ['string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            ],
            default => [$path => ['nullable', 'string', 'max:'.$max]],
        };
    }

    /**
     * Nested rules for a repeatable list field.
     *
     * @return array<string, mixed>
     */
    private static function repeaterRules(array $field, string $path): array
    {
        $rules = [
            $path => ['nullable', 'array', 'max:'.($field['max'] ?? 16)],
        ];

        foreach ($field['fields'] ?? [] as $name => $child) {
            $rules = array_merge($rules, self::fieldRules($child, $path.'.*.'.$name));
        }

        return $rules;
    }
}
