<?php

/*
|--------------------------------------------------------------------------
| Digital Invitation Studio
|--------------------------------------------------------------------------
| Whitelisted fonts, curated palettes, motif options and the starter presets
| used by the no-code invitation editor. Everything here is intentionally
| static so a couple can never inject an arbitrary font URL or colour value.
*/

return [

    'fonts' => [
        'Playfair Display' => [
            'label' => 'Playfair Display',
            'stack' => "'Playfair Display', Georgia, 'Times New Roman', serif",
            'google' => 'Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600',
            'script' => false,
        ],
        'Cormorant Garamond' => [
            'label' => 'Cormorant Garamond',
            'stack' => "'Cormorant Garamond', Georgia, serif",
            'google' => 'Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500',
            'script' => false,
        ],
        'Marcellus' => [
            'label' => 'Marcellus',
            'stack' => "'Marcellus', Georgia, serif",
            'google' => 'Marcellus',
            'script' => false,
        ],
        'Lora' => [
            'label' => 'Lora',
            'stack' => "'Lora', Georgia, serif",
            'google' => 'Lora:ital,wght@0,400;0,600;1,400',
            'script' => false,
        ],
        'Cinzel' => [
            'label' => 'Cinzel',
            'stack' => "'Cinzel', Georgia, serif",
            'google' => 'Cinzel:wght@500;600;700',
            'script' => false,
        ],
        'Great Vibes' => [
            'label' => 'Great Vibes',
            'stack' => "'Great Vibes', cursive",
            'google' => 'Great+Vibes',
            'script' => true,
        ],
        'Inter' => [
            'label' => 'Inter',
            'stack' => "'Inter', ui-sans-serif, system-ui, sans-serif",
            'google' => 'Inter:wght@400;500;600;700',
            'script' => false,
        ],
        'Noto Serif Sinhala' => [
            'label' => 'Noto Serif Sinhala',
            'stack' => "'Noto Serif Sinhala', 'Playfair Display', serif",
            'google' => 'Noto+Serif+Sinhala:wght@400;500;600;700',
            'script' => false,
            'language' => 'si',
        ],
        'Noto Sans Tamil' => [
            'label' => 'Noto Sans Tamil',
            'stack' => "'Noto Sans Tamil', 'Inter', sans-serif",
            'google' => 'Noto+Sans+Tamil:wght@400;500;600;700',
            'script' => false,
            'language' => 'ta',
        ],
    ],

    'default_fonts' => [
        'display' => 'Playfair Display',
        'body' => 'Inter',
        'script' => null,
        'secondary' => 'Noto Serif Sinhala',
    ],

    'palettes' => [
        'kandyan' => [
            'label' => 'Royal Kandyan',
            'accent' => '#732f46', 'ink' => '#2a1a1f', 'background' => '#fff8f6',
            'soft' => '#f3e7e4', 'metallic' => '#c9a24a',
        ],
        'emerald' => [
            'label' => 'Ceylon Emerald',
            'accent' => '#1f5a2c', 'ink' => '#1d2a21', 'background' => '#f7faf6',
            'soft' => '#e8f0e8', 'metallic' => '#b98a2a',
        ],
        'ivory' => [
            'label' => 'Warm Ivory',
            'accent' => '#8a6a4a', 'ink' => '#2c2620', 'background' => '#fdfaf4',
            'soft' => '#f2ebdf', 'metallic' => '#c2a36b',
        ],
        'twilight' => [
            'label' => 'Coastal Twilight',
            'accent' => '#2b2b30', 'ink' => '#1d1d22', 'background' => '#f6f5f3',
            'soft' => '#e8e4ee', 'metallic' => '#c98f7a',
        ],
        'lotus' => [
            'label' => 'Temple Lotus',
            'accent' => '#8c2f39', 'ink' => '#2a1a1f', 'background' => '#fff7f2',
            'soft' => '#f7e5df', 'metallic' => '#d4a24a',
        ],
        'modern' => [
            'label' => 'Minimal Modern',
            'accent' => '#3d3d3d', 'ink' => '#1a1a1a', 'background' => '#fafafa',
            'soft' => '#f0f0f0', 'metallic' => '#b0a89a',
        ],
    ],

    'default_palette' => 'kandyan',

    /*
     | Curated colours offered by the studio colour picker. A couple can still
     | type any hex or use the native picker, but these keep custom edits on
     | brand and stop the palette drifting into neon or low-contrast pairs.
     */
    'swatches' => [
        '#5c132e', '#732f46', '#8c2f39', '#a53648', '#c47b86', '#f3d9d9',
        '#7a5a14', '#b98a2a', '#c9a24a', '#e6c877', '#fdebc9', '#fdf6e8',
        '#1f5a2c', '#2f7544', '#4f6f58', '#7f9c86', '#cfe0d2', '#e8f0e8',
        '#1f2a44', '#2b3a5b', '#4a5f8a', '#8a9bbd', '#dfe6f2', '#eef2f8',
        '#1a1a1a', '#2c2620', '#3d3d3d', '#6c5f63', '#8d7f83', '#c9bfc1',
        '#efe8e5', '#fbf1ef', '#fdfaf4', '#ffffff', '#8a5a3a', '#c98f7a',
    ],

    'motifs' => [
        'none' => 'No motif',
        'lotus' => 'Lotus bloom',
        'jasmine' => 'Temple jasmine',
        'fern' => 'Tea fern',
        'geometric' => 'Geometric lattice',
    ],

    'languages' => [
        'en' => 'English',
        'si' => 'Sinhala',
        'ta' => 'Tamil',
    ],

    'presets' => [
        'kandyan' => [
            'label' => 'Royal Kandyan Gold Foil',
            'description' => 'Burgundy, temple jasmine motifs and champagne foil.',
            'palette' => 'kandyan',
            'font' => ['display' => 'Playfair Display', 'body' => 'Inter', 'script' => 'Great Vibes'],
            'eyebrow' => 'Auspicious Nuptials & Sacred Poruwa Union',
            'blessing' => 'Under the auspicious blessings of our parents, elders, and the Triple Gem.',
            'verse' => 'Together with our families, we request the honour of your presence as we ascend the sacred Poruwa and unite our lives in marriage under the auspicious blessings of the Triple Gem and the joyful harmony of ancient traditions.',
            'motif' => 'lotus',
        ],
        'ceylon' => [
            'label' => 'Ceylon Botanical Estate',
            'description' => 'Muted emerald, tea ferns and highland calm.',
            'palette' => 'emerald',
            'font' => ['display' => 'Cormorant Garamond', 'body' => 'Inter', 'script' => 'Great Vibes'],
            'eyebrow' => 'A Celebration Among The Tea Hills',
            'blessing' => 'With grateful hearts, surrounded by the people we love most.',
            'verse' => 'Two families, one joyful beginning. Join us among the misty hills and quiet gardens as we exchange our vows and begin our forever together.',
            'motif' => 'fern',
        ],
        'ivory' => [
            'label' => 'Warm Ivory Wax Seal',
            'description' => 'Blind deboss, quiet luxury and timeless serif type.',
            'palette' => 'ivory',
            'font' => ['display' => 'Marcellus', 'body' => 'Inter', 'script' => 'Cormorant Garamond'],
            'eyebrow' => 'An Intimate Invitation',
            'blessing' => 'The pleasure of your company is requested.',
            'verse' => 'With joy in our hearts, we invite you to share in the beginning of our married life. Your presence would make our celebration complete.',
            'motif' => 'jasmine',
        ],
        'twilight' => [
            'label' => 'Coastal Twilight Poruwa',
            'description' => 'Midnight indigo, rose gold and an evening gala.',
            'palette' => 'twilight',
            'font' => ['display' => 'Cinzel', 'body' => 'Inter', 'script' => 'Great Vibes'],
            'eyebrow' => 'An Evening Of Vows & Starlight',
            'blessing' => 'As the sun sets, we begin our forever.',
            'verse' => 'Beneath a twilight sky and surrounded by the sea breeze, we invite you to witness our vows and dance with us into the night.',
            'motif' => 'geometric',
        ],
        'lotus' => [
            'label' => 'Temple Lotus',
            'description' => 'Saffron maroon, lotus motifs and traditional warmth.',
            'palette' => 'lotus',
            'font' => ['display' => 'Playfair Display', 'body' => 'Inter', 'script' => 'Great Vibes'],
            'eyebrow' => 'Shubha Mangalam',
            'blessing' => 'May the blessings of the Triple Gem and our elders surround this union.',
            'verse' => 'With the blessings of our parents and the sacred traditions of our heritage, we invite you to share in the joy of our wedding and the beginning of our life together.',
            'motif' => 'lotus',
        ],
        'modern' => [
            'label' => 'Minimal Modern',
            'description' => 'Off-white, charcoal and clean contemporary type.',
            'palette' => 'modern',
            'font' => ['display' => 'Inter', 'body' => 'Inter', 'script' => null],
            'eyebrow' => 'Save The Date',
            'blessing' => 'Join us as we say “I do”.',
            'verse' => 'A simple invitation to a joyful day. We would love for you to be there as we celebrate our marriage with family and friends.',
            'motif' => 'none',
        ],
    ],

    'default_preset' => 'kandyan',

    'limits' => [
        'max_blocks' => 40,
        'max_repeater_items' => 16,
        'max_upload_kb' => 6144,
    ],

];
