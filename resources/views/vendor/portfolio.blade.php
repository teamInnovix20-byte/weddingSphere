@extends('layouts.vendor-dashboard')

@section('title', 'Portfolio & Gallery Showcase — '.$vendor->business_name.' | WeddingSphere')
@section('nav', 'Portfolio & Gallery')

@section('content')
@php
    $heroPrimaryImage = $vendor->cover_image_url ?: asset('images/vendors/photo-kandyan-poruwa.jpg');

    $editorialItems = [
        [
            'id'         => 'ed-1',
            'title'      => 'Heritance Tea Factory Grand Poruwa',
            'meta'       => 'Poruwa • Kandyan • Nuwara Eliya',
            'collection' => 'poruwa',
            'badge'      => 'Cover Photo',
            'badgeTone'  => 'gold',
            'views'      => '1,420',
            'camera'     => 'Sony A7 IV • 35mm',
            'lens'       => '35mm f/1.4 GM',
            'exposure'   => '1/1000s • f/1.8',
            'iso'        => 'ISO 100 RAW',
            'filename'   => 'HTF_PORUWA_004_MIST.RAW',
            'size'       => '48.2 MB',
            'tags'       => ['Sinhala Poruwa', 'Kandyan Heritage', 'Highland Tea Country'],
            'release'    => 'Shenali & Dinuka (Nuwara Eliya)',
            'path'       => 'images/vendors/photo-kandyan-poruwa.jpg',
            'src'        => asset('images/vendors/photo-kandyan-poruwa.jpg'),
            'uploaded'   => false,
        ],
        [
            'id'         => 'ed-2',
            'title'      => 'Royal Osariya & 7-Necklace Gold',
            'meta'       => 'Bridal Dressing • Gold Jewelry',
            'collection' => 'poruwa',
            'badge'      => 'Featured',
            'badgeTone'  => 'gold',
            'views'      => '890',
            'camera'     => 'Sony A7 IV • 85mm',
            'lens'       => '85mm f/1.4 GM',
            'exposure'   => '1/640s • f/2.0',
            'iso'        => 'ISO 200 RAW',
            'filename'   => 'OSARIYA_GOLD_018.RAW',
            'size'       => '42.6 MB',
            'tags'       => ['Kandyan Osariya', 'Gold Jewelry', 'Bridal Portrait'],
            'release'    => 'Kavindi & Roshan (Kandy)',
            'path'       => 'images/vendors/bridal-makeup-jewellery.jpg',
            'src'        => asset('images/vendors/bridal-makeup-jewellery.jpg'),
            'uploaded'   => false,
        ],
        [
            'id'         => 'ed-3',
            'title'      => 'Magul Bera & Jayamangala Gatha',
            'meta'       => 'Cultural Rituals • Heritage',
            'collection' => 'poruwa',
            'badge'      => 'Ceremony',
            'badgeTone'  => 'gray',
            'views'      => '610',
            'camera'     => 'Canon R5 • 50mm',
            'lens'       => '50mm f/1.2 L',
            'exposure'   => '1/800s • f/2.2',
            'iso'        => 'ISO 320 RAW',
            'filename'   => 'MAGUL_BERA_042.RAW',
            'size'       => '39.4 MB',
            'tags'       => ['Magul Bera', 'Sacred Rituals', 'Heritage'],
            'release'    => 'Dilini & Ashan (Galle Fort)',
            'path'       => 'images/vendors/floral-poruwa-decor.jpg',
            'src'        => asset('images/vendors/floral-poruwa-decor.jpg'),
            'uploaded'   => false,
        ],
        [
            'id'         => 'ed-4',
            'title'      => 'Pedro Tea Estate Sunset Story',
            'meta'       => 'Pre-Shoot • Cinematic',
            'collection' => 'preshoot',
            'badge'      => null,
            'badgeTone'  => 'gray',
            'views'      => '950',
            'camera'     => 'Sony A7 IV • 24-70mm',
            'lens'       => '24-70mm f/2.8 GM II',
            'exposure'   => '1/500s • f/2.8',
            'iso'        => 'ISO 160 RAW',
            'filename'   => 'PEDRO_SUNSET_091.RAW',
            'size'       => '44.1 MB',
            'tags'       => ['Highland Mist', 'Pre-Shoot', 'Golden Hour'],
            'release'    => 'Amaya & Kavinda (Nuwara Eliya)',
            'path'       => 'images/vendors/photo-tea-highlands.jpg',
            'src'        => asset('images/vendors/photo-tea-highlands.jpg'),
            'uploaded'   => false,
        ],
        [
            'id'         => 'ed-5',
            'title'      => 'Nuwara Eliya 4K Film Teaser',
            'meta'       => 'Video Teaser • Shenali & Dinuka',
            'collection' => 'video',
            'badge'      => '4K UHD',
            'badgeTone'  => 'wine',
            'views'      => '1,120',
            'camera'     => 'Sony FX3 • 35mm',
            'lens'       => '35mm f/1.4 Cine',
            'exposure'   => '1/100s • f/2.0',
            'iso'        => 'ISO 800 S-Log3',
            'filename'   => 'NE_TEASER_4K_MASTER.MP4',
            'size'       => '96.0 MB',
            'tags'       => ['Cinematic 4K', 'Drone Aerial', 'Highlight Film'],
            'release'    => 'Shenali & Dinuka (Nuwara Eliya)',
            'path'       => 'images/vendors/photo-beach-sunset.jpg',
            'src'        => asset('images/vendors/photo-beach-sunset.jpg'),
            'uploaded'   => false,
        ],
        [
            'id'         => 'ed-6',
            'title'      => "Earl's Regency Twilight Gala",
            'meta'       => 'Reception • Lighting',
            'collection' => 'western',
            'badge'      => null,
            'badgeTone'  => 'gray',
            'views'      => '740',
            'camera'     => 'Sony FX3 • 24mm',
            'lens'       => '24mm f/1.4 GM',
            'exposure'   => '1/250s • f/1.8',
            'iso'        => 'ISO 640 RAW',
            'filename'   => 'TWILIGHT_GALA_118.RAW',
            'size'       => '38.7 MB',
            'tags'       => ['Ballroom Reception', 'Ambient Lighting', 'Kandy'],
            'release'    => 'Tharushi & Nadeesha (Kandy)',
            'path'       => 'images/vendors/venue-grand-ballroom.jpg',
            'src'        => asset('images/vendors/venue-grand-ballroom.jpg'),
            'uploaded'   => false,
        ],
        [
            'id'         => 'ed-7',
            'title'      => 'Colombo Cathedral & Sunset Portrait',
            'meta'       => 'Urban Western • Sunset',
            'collection' => 'western',
            'badge'      => null,
            'badgeTone'  => 'gray',
            'views'      => '430',
            'camera'     => 'Leica Q2 • 28mm',
            'lens'       => '28mm f/1.7 Summilux',
            'exposure'   => '1/1250s • f/2.0',
            'iso'        => 'ISO 100 DNG',
            'filename'   => 'COLOMBO_SUNSET_027.DNG',
            'size'       => '46.5 MB',
            'tags'       => ['Western Ceremony', 'Colombo', 'Editorial'],
            'release'    => 'Hashini & Kevin (Colombo)',
            'path'       => 'images/vendors/photo-church-gala.jpg',
            'src'        => asset('images/vendors/photo-church-gala.jpg'),
            'uploaded'   => false,
        ],
    ];

    $uploadedGalleryItems = [];
    foreach ($uploadedPaths as $idx => $path) {
        $isCurrentCover = $vendor->cover_image_path === $path;
        $uploadedGalleryItems[] = [
            'id'         => 'up-'.($idx + 1),
            'title'      => $vendor->business_name.' — Sample '.($idx + 1),
            'meta'       => 'Uploaded Showcase • '.$categoryLabel,
            'collection' => 'poruwa',
            'badge'      => $isCurrentCover ? 'Cover Photo' : 'Uploaded',
            'badgeTone'  => $isCurrentCover ? 'gold' : 'green',
            'views'      => 'Live',
            'camera'     => 'High-Res Upload',
            'lens'       => 'Storefront Asset',
            'exposure'   => 'Verified',
            'iso'        => 'Public Disk',
            'filename'   => basename($path),
            'size'       => 'Uploaded',
            'tags'       => ! empty($vendor->specialties) ? array_slice($vendor->specialties, 0, 3) : ['Portfolio Sample'],
            'release'    => $vendor->business_name,
            'path'       => $path,
            'src'        => asset('storage/'.$path),
            'uploaded'   => true,
        ];
    }

    $allGallery = array_merge($uploadedGalleryItems, $editorialItems);
    $firstMedia = $allGallery[0];
    $usedGb = number_format(min(48.5, 14.8 + (count($uploadedPaths) * 0.4)), 1);
    $pctUsed = min(97, (int) round(((float) $usedGb / 50) * 100));
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="portfolio-showcase-app">

    @if (session('status'))
        <div role="status" class="flex items-center gap-2 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-[12.5px] font-semibold text-success-ink">
            <x-ws.icon name="check" :size="16" /> {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-[#f5c2c7] bg-[#fde3e3] px-5 py-3.5 text-[12px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ================================================================
         1. HEADER CARD (ARTISAN CURATORIAL VAULT + CDN METER + ACTIONS)
         ================================================================ --}}
    <x-ws.card class="p-6">
        <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
            <div class="max-w-[560px]">
                <x-ws.badge tone="gold" icon="images">Artisan Curatorial Vault</x-ws.badge>
                <h1 class="mt-3 font-serif text-[30px] font-bold leading-tight text-ink sm:text-[34px]">
                    Portfolio &amp; Gallery Showcase
                </h1>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Curate high-resolution visual stories for prospective brides and grooms. Optimized for 4K displays,
                    luxury wedding lookbooks, and high-stakes client dossiers.
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:items-end">
                {{-- CDN Vault storage meter --}}
                <div class="w-full min-w-[230px] rounded-xl border border-line/70 bg-bg-soft/80 px-3.5 py-2.5 sm:w-[260px]">
                    <div class="flex items-center justify-between text-[10.5px]">
                        <span class="font-semibold text-ink">CDN Vault</span>
                        <span class="font-bold text-wine-dark">{{ $usedGb }} GB / 50 GB</span>
                    </div>
                    <x-ws.progress :value="$pctUsed" tone="wine" class="mt-1.5" />
                    <div class="mt-1 flex items-center justify-between text-[9.5px] text-muted-2">
                        <span>High-Res 4K Tier</span>
                        <span>{{ 100 - $pctUsed }}% Available</span>
                    </div>
                </div>

                {{-- Top Action Buttons --}}
                <div class="flex flex-wrap items-center gap-2">
                    <x-ws.btn variant="outline" size="md" id="newCollectionBtn" icon="plus">
                        Collection
                    </x-ws.btn>
                    <x-ws.btn variant="outline" size="md" href="{{ $isPubliclyVisible ? route('vendors.show', $vendor) : route('vendors.explore') }}" icon="eye">
                        Preview Profile
                    </x-ws.btn>
                    <x-ws.btn variant="primary" size="md" id="triggerHighResUpload" icon="upload">
                        Upload High-Res
                    </x-ws.btn>
                </div>
            </div>
        </div>
    </x-ws.card>

    {{-- ================================================================
         2. PROFILE HERO & GRAND STAGE SHOWCASE (TOP 3 SLOTS)
         ================================================================ --}}
    <x-ws.card class="p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-serif text-[19px] font-bold text-ink">Profile Hero &amp; Grand Stage Showcase</h2>
                <p class="text-[11.5px] text-muted">Top 3 primary frames presented immediately to prospective couples on your public boutique.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-bg-soft px-3 py-1 text-[10.5px] font-semibold text-muted">
                <x-ws.icon name="arrow-up-down" :size="12" /> Drag or click to set cover
            </span>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3.5 lg:grid-cols-[minmax(0,1.45fr)_minmax(0,.9fr)_minmax(0,.9fr)]">
            {{-- Slot 01: Primary Cover Photo --}}
            <article class="group relative h-[220px] overflow-hidden rounded-xl border border-line/70 bg-gradient-to-br from-[#a9808a] to-[#5c132e] shadow-sm sm:h-[240px]">
                <img src="{{ $heroPrimaryImage }}" alt="{{ $vendor->business_name }} Primary Cover"
                     class="size-full object-cover transition duration-500 group-hover:scale-105">
                <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgba(42,26,31,.2)_0%,rgba(42,26,31,.82)_100%)]"></div>
                <div class="absolute inset-x-3.5 top-3.5 flex items-center gap-2">
                    <x-ws.badge tone="gold" icon="star">Primary Cover Photo</x-ws.badge>
                    <span class="rounded-full bg-ink/75 px-2.5 py-0.5 text-[9.5px] font-bold text-white backdrop-blur-xs">Slot 01</span>
                </div>
                <div class="absolute inset-x-4 bottom-4 text-white">
                    <span class="block text-[9px] font-bold uppercase tracking-[.1em] text-gold-bg">Kandyan Sunrise Bliss</span>
                    <h3 class="mt-0.5 font-serif text-[18px] font-semibold leading-snug">Grand Poruwa Ascent &mdash; Mist Sunrise</h3>
                    <p class="mt-0.5 text-[10.5px] text-white/80">1,420 views &bull; 16:9 4K HDR</p>
                </div>
            </article>

            {{-- Slot 02 --}}
            <article class="group relative h-[220px] overflow-hidden rounded-xl border border-line/70 bg-gradient-to-br from-[#d9a37f] to-[#732f46] shadow-sm sm:h-[240px]">
                <img src="{{ isset($uploadedPaths[0]) ? asset('storage/'.$uploadedPaths[0]) : asset('images/vendors/bridal-makeup-jewellery.jpg') }}"
                     alt="Slide 02 Featured" class="size-full object-cover transition duration-500 group-hover:scale-105">
                <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgba(42,26,31,.15)_0%,rgba(42,26,31,.82)_100%)]"></div>
                <div class="absolute left-3.5 top-3.5 flex items-center gap-2">
                    <span class="rounded-full bg-ink/75 px-2.5 py-0.5 text-[9.5px] font-bold text-white backdrop-blur-xs">Slide 02 &bull; Featured</span>
                </div>
                <div class="absolute inset-x-4 bottom-4 text-white">
                    <span class="block text-[9px] font-bold uppercase tracking-[.1em] text-gold-bg">Bridal Details</span>
                    <h3 class="mt-0.5 font-serif text-[16px] font-semibold leading-snug">Royal Osariya 7-Necklace Gold Suite</h3>
                    <p class="mt-0.5 text-[10.5px] text-white/80">890 views</p>
                </div>
            </article>

            {{-- Slot 03 --}}
            <article class="group relative h-[220px] overflow-hidden rounded-xl border border-line/70 bg-gradient-to-br from-[#c9a89a] to-[#5c132e] shadow-sm sm:h-[240px]">
                <img src="{{ isset($uploadedPaths[1]) ? asset('storage/'.$uploadedPaths[1]) : asset('images/vendors/floral-poruwa-decor.jpg') }}"
                     alt="Slide 03 Ceremony" class="size-full object-cover transition duration-500 group-hover:scale-105">
                <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgba(42,26,31,.15)_0%,rgba(42,26,31,.82)_100%)]"></div>
                <div class="absolute left-3.5 top-3.5 flex items-center gap-2">
                    <span class="rounded-full bg-ink/75 px-2.5 py-0.5 text-[9.5px] font-bold text-white backdrop-blur-xs">Slide 03 &bull; Ceremony</span>
                </div>
                <div class="absolute inset-x-4 bottom-4 text-white">
                    <span class="block text-[9px] font-bold uppercase tracking-[.1em] text-gold-bg">Sacred Rituals</span>
                    <h3 class="mt-0.5 font-serif text-[16px] font-semibold leading-snug">Magul Bera &amp; Jayamangala Blessings</h3>
                    <p class="mt-0.5 text-[10.5px] text-white/80">765 views</p>
                </div>
            </article>
        </div>
    </x-ws.card>

    {{-- ================================================================
         3. COLLECTION FILTER BAR & SEARCH
         ================================================================ --}}
    <x-ws.card class="p-3.5">
        <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
            <div class="flex flex-wrap items-center gap-1.5" id="portfolioFilterTabs">
                @foreach ([
                    'all'      => 'All Media ('.count($allGallery).')',
                    'poruwa'   => 'Royal Kandyan Poruwa',
                    'western'  => 'Western Church & Ballroom',
                    'preshoot' => 'Highland Mist Pre-Shoots',
                    'video'    => 'Cinematic Teasers (4K)',
                ] as $colKey => $colLabel)
                    <button type="button" data-collection-filter="{{ $colKey }}"
                            class="rounded-full px-3 py-1.5 text-[11px] font-semibold transition cursor-pointer
                                   {{ $colKey === 'all' ? 'bg-wine text-white shadow-xs' : 'bg-bg-soft text-[#4a3a3f] hover:bg-chip hover:text-wine' }}">
                        {{ $colLabel }}
                    </button>
                @endforeach
            </div>

            <div class="flex h-9 items-center gap-2 rounded-lg border border-line bg-field px-3 focus-within:border-wine focus-within:bg-white lg:w-[270px]">
                <x-ws.icon name="search" :size="14" class="text-muted" />
                <input id="portfolioSearchInput" type="search" placeholder="Search by couple, tag or camera..."
                       class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
            </div>
        </div>
    </x-ws.card>

    {{-- ================================================================
         4. MAIN 2-COLUMN CURATORIAL WORKSPACE (MEDIA GRID + MEDIA INSPECTOR)
         ================================================================ --}}
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.55fr)_340px]">

        {{-- LEFT: MEDIA GRID + BATCH ACTION BAR + QUICK DROPZONE --}}
        <div class="space-y-4">
            {{-- Dark-Wine Batch Action Bar (appears when checkboxes are selected) --}}
            <div id="batchActionBar" class="hidden flex-wrap items-center justify-between gap-3 rounded-xl bg-wine-dark px-4 py-3 text-white shadow-lg">
                <div class="flex items-center gap-2.5 text-[12px]">
                    <span id="batchSelectedCount" class="inline-flex size-6 items-center justify-center rounded-full bg-gold-bg text-[11px] font-bold text-ink">0</span>
                    <span><strong>Items Selected</strong> &bull; Ready for batch organization</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                    <button type="button" data-batch-action="Added selected items to collection." class="rounded-lg bg-white/15 px-2.5 py-1.5 hover:bg-white/25 cursor-pointer">Add to Collection</button>
                    <button type="button" data-batch-action="Ceremony tags applied." class="rounded-lg bg-white/15 px-2.5 py-1.5 hover:bg-white/25 cursor-pointer">Tag Ceremony</button>
                    <button type="button" id="batchClearSelection" class="rounded-lg bg-[#c43d4b] px-2.5 py-1.5 text-white hover:bg-[#a92f3c] cursor-pointer">Clear</button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" id="portfolioMediaGrid">
                @foreach ($allGallery as $idx => $item)
                    <article class="group flex flex-col overflow-hidden rounded-xl border bg-white shadow-2xs transition hover:-translate-y-0.5 hover:shadow-md cursor-pointer
                                    {{ $idx === 0 ? 'border-wine ring-2 ring-wine/15' : 'border-line/80 hover:border-wine/40' }}"
                             data-media-card
                             data-collection="{{ $item['collection'] }}"
                             data-search="{{ strtolower($item['title'].' '.$item['meta'].' '.implode(' ', $item['tags']).' '.$item['camera']) }}"
                             data-payload='@json($item)'>

                        <div class="relative h-[155px] overflow-hidden bg-bg-soft">
                            <img src="{{ $item['src'] }}" alt="{{ $item['title'] }}"
                                 class="size-full object-cover transition duration-500 group-hover:scale-105">
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/55 via-transparent to-ink/20"></div>

                            <div class="absolute inset-x-2.5 top-2.5 flex items-center justify-between gap-2">
                                @if ($item['badge'])
                                    <x-ws.badge :tone="$item['badgeTone']">{{ $item['badge'] }}</x-ws.badge>
                                @else
                                    <span></span>
                                @endif

                                <input type="checkbox" data-media-select
                                       class="size-4 rounded border-white/80 accent-wine-dark cursor-pointer"
                                       aria-label="Select {{ $item['title'] }}">
                            </div>

                            <span class="absolute bottom-2 right-2.5 inline-flex items-center gap-1 rounded-full bg-ink/70 px-2 py-0.5 text-[10px] font-semibold text-white backdrop-blur-xs">
                                <x-ws.icon name="eye" :size="10" /> {{ $item['views'] }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col p-3.5">
                            <span class="text-[10px] font-medium text-muted">{{ $item['meta'] }}</span>
                            <h3 class="mt-0.5 line-clamp-1 text-[13px] font-bold text-ink group-hover:text-wine-dark">
                                {{ $item['title'] }}
                            </h3>

                            <div class="mt-auto flex items-center justify-between gap-2 border-t border-line/60 pt-2.5 mt-3 text-[10.5px] text-muted-2">
                                <span class="truncate">{{ $item['camera'] }}</span>

                                <div class="flex items-center gap-1.5" data-stop-card-click>
                                    @if ($vendor->cover_image_path !== $item['path'])
                                        <form method="POST" action="{{ route('vendor.portfolio.cover') }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="path" value="{{ $item['path'] }}">
                                            <button type="submit" class="rounded bg-chip px-2 py-0.5 text-[9.5px] font-semibold text-wine-dark hover:bg-wine hover:text-white transition cursor-pointer" title="Set as primary cover photo">
                                                Set Cover
                                            </button>
                                        </form>
                                    @endif

                                    @if ($item['uploaded'])
                                        <form method="POST" action="{{ route('vendor.portfolio.sample.destroy') }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="path" value="{{ $item['path'] }}">
                                            <button type="submit" class="rounded p-1 text-muted hover:bg-[#fde3e3] hover:text-[#b3303f] transition cursor-pointer" title="Delete uploaded photo" aria-label="Delete uploaded photo">
                                                <x-ws.icon name="trash" :size="12" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach

                {{-- Quick Dropzone Upload Card --}}
                <form method="POST"
                      action="{{ route('vendor.portfolio.upload') }}"
                      enctype="multipart/form-data"
                      id="portfolioUploadForm"
                      class="flex">
                    @csrf
                    <label for="portfolioSamplesInput"
                           class="flex w-full cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-wine/30 bg-bg-soft/75 p-5 text-center transition hover:border-wine hover:bg-bg-soft">
                        <span class="inline-flex size-10 items-center justify-center rounded-xl bg-white text-wine shadow-2xs">
                            <x-ws.icon name="images" :size="19" />
                        </span>
                        <strong class="mt-3 text-[13px] font-bold text-ink">Quick Dropzone</strong>
                        <span class="mt-1 text-[10.5px] leading-snug text-muted">
                            Upload 1&ndash;5 JPG or PNG photos (up to 5MB each)
                        </span>
                        <span class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-[11px] font-semibold text-wine-dark shadow-2xs">
                            <x-ws.icon name="upload" :size="12" /> Browse Files
                        </span>
                        <input id="portfolioSamplesInput" type="file" name="samples[]" multiple accept="image/png,image/jpeg" class="sr-only">
                    </label>
                </form>
            </div>
        </div>

        {{-- RIGHT: STICKY MEDIA INSPECTOR --}}
        <aside class="xl:sticky xl:top-20">
            <x-ws.card class="p-5" id="mediaInspector">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-[14px] font-bold text-ink">
                        <x-ws.icon name="sliders" :size="15" class="text-wine" /> Media Inspector
                    </h2>
                    <x-ws.badge tone="green">4K Ultra Synced</x-ws.badge>
                </div>

                {{-- Selected frame preview --}}
                <div class="relative mt-4 h-[155px] overflow-hidden rounded-xl border border-line bg-bg-soft">
                    <img id="inspectorPreviewImg" src="{{ $firstMedia['src'] }}" alt="{{ $firstMedia['title'] }}" class="size-full object-cover">
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/75 via-transparent to-transparent"></div>
                    <div class="absolute inset-x-3 bottom-2.5 flex items-center justify-between text-[10px] font-medium text-white">
                        <span id="inspectorFilename" class="truncate font-mono">{{ $firstMedia['filename'] }}</span>
                        <span id="inspectorFileSize" class="shrink-0">{{ $firstMedia['size'] }}</span>
                    </div>
                </div>

                {{-- Display Title --}}
                <div class="mt-4">
                    <label for="inspectorTitleInput" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                        Display Title
                    </label>
                    <input id="inspectorTitleInput" type="text" value="{{ $firstMedia['title'] }}"
                           class="mt-1.5 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12px] font-medium text-ink outline-none transition focus:border-wine focus:bg-white">
                </div>

                {{-- Ceremony Taxonomy & Cultural Filters --}}
                <div class="mt-4">
                    <span class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                        Ceremony Taxonomy &amp; Cultural Filters
                    </span>
                    <div id="inspectorTags" class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($firstMedia['tags'] as $tag)
                            <span class="inline-flex items-center gap-1 rounded-full bg-chip px-2.5 py-1 text-[10.5px] font-semibold text-wine-dark">
                                {{ $tag }}
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- Attached Packages --}}
                <div class="mt-4">
                    <span class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                        Attached Packages
                    </span>
                    <div class="mt-1.5 flex items-center gap-2 rounded-lg border border-line/70 bg-bg-soft/75 px-3 py-2 text-[11.5px] font-semibold text-ink">
                        <x-ws.icon name="tag" :size="13" class="text-wine" />
                        <span>Signature Royal {{ $categoryLabel }} Package</span>
                    </div>
                </div>

                {{-- Camera Hardware & EXIF Profile --}}
                <div class="mt-4">
                    <span class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                        Camera Hardware &amp; EXIF Profile
                    </span>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <div class="rounded-lg bg-bg-soft/75 p-2.5">
                            <span class="block text-[9px] font-bold uppercase text-muted-2">Camera Body</span>
                            <strong id="inspectorCamera" class="block truncate text-[11px] font-semibold text-ink">{{ $firstMedia['camera'] }}</strong>
                        </div>
                        <div class="rounded-lg bg-bg-soft/75 p-2.5">
                            <span class="block text-[9px] font-bold uppercase text-muted-2">Lens</span>
                            <strong id="inspectorLens" class="block truncate text-[11px] font-semibold text-ink">{{ $firstMedia['lens'] }}</strong>
                        </div>
                        <div class="rounded-lg bg-bg-soft/75 p-2.5">
                            <span class="block text-[9px] font-bold uppercase text-muted-2">Exposure</span>
                            <strong id="inspectorExposure" class="block truncate text-[11px] font-semibold text-ink">{{ $firstMedia['exposure'] }}</strong>
                        </div>
                        <div class="rounded-lg bg-bg-soft/75 p-2.5">
                            <span class="block text-[9px] font-bold uppercase text-muted-2">Sensitivity</span>
                            <strong id="inspectorIso" class="block truncate text-[11px] font-semibold text-ink">{{ $firstMedia['iso'] }}</strong>
                        </div>
                    </div>
                </div>

                {{-- Privacy Release --}}
                <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-success-ink/20 bg-success-bg/75 px-3 py-2.5 text-[11px] text-success-ink">
                    <x-ws.icon name="shield-check" :size="15" class="mt-0.5 shrink-0" />
                    <div>
                        <strong class="block font-bold">Couple Privacy Release Signed</strong>
                        <span id="inspectorRelease" class="block text-[10.5px]">{{ $firstMedia['release'] }}</span>
                    </div>
                </div>

                <x-ws.btn variant="primary" size="lg" id="inspectorSaveBtn" class="mt-4 w-full">
                    Update Media Profile
                </x-ws.btn>
            </x-ws.card>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var uploadForm = document.getElementById('portfolioUploadForm');
        var uploadInput = document.getElementById('portfolioSamplesInput');
        var uploadTrigger = document.getElementById('triggerHighResUpload');
        var newCollectionBtn = document.getElementById('newCollectionBtn');

        if (uploadTrigger && uploadInput) {
            uploadTrigger.addEventListener('click', function () {
                uploadInput.click();
            });
        }

        if (uploadInput && uploadForm) {
            uploadInput.addEventListener('change', function () {
                if (uploadInput.files && uploadInput.files.length > 0) {
                    uploadForm.submit();
                }
            });
        }

        if (newCollectionBtn) {
            newCollectionBtn.addEventListener('click', function () {
                if (window.showToast) {
                    window.showToast('Collection organizer ready — filter or select photos below to group.', 'success');
                }
            });
        }

        // Collection tabs + search filtering
        var activeCol = 'all';
        var searchInput = document.getElementById('portfolioSearchInput');
        var cards = Array.prototype.slice.call(document.querySelectorAll('[data-media-card]'));
        var filterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-collection-filter]'));

        function applyFilters() {
            var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
            cards.forEach(function (card) {
                var colOk = activeCol === 'all' || card.getAttribute('data-collection') === activeCol;
                var textOk = q === '' || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
                card.classList.toggle('hidden', !(colOk && textOk));
            });
        }

        filterBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeCol = btn.getAttribute('data-collection-filter') || 'all';
                filterBtns.forEach(function (b) {
                    var on = b === btn;
                    b.className = 'rounded-full px-3 py-1.5 text-[11px] font-semibold transition cursor-pointer ' +
                        (on ? 'bg-wine text-white shadow-xs' : 'bg-bg-soft text-[#4a3a3f] hover:bg-chip hover:text-wine');
                });
                applyFilters();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        // Prevent form/checkbox clicks inside cards from triggering Inspector switch
        document.querySelectorAll('[data-stop-card-click], [data-media-select]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.stopPropagation();
            });
        });

        // Media Inspector switching
        var previewImg = document.getElementById('inspectorPreviewImg');
        var filenameEl = document.getElementById('inspectorFilename');
        var sizeEl = document.getElementById('inspectorFileSize');
        var titleInput = document.getElementById('inspectorTitleInput');
        var tagsWrap = document.getElementById('inspectorTags');
        var camEl = document.getElementById('inspectorCamera');
        var lensEl = document.getElementById('inspectorLens');
        var expEl = document.getElementById('inspectorExposure');
        var isoEl = document.getElementById('inspectorIso');
        var relEl = document.getElementById('inspectorRelease');
        var activeCard = cards[0] || null;

        cards.forEach(function (card) {
            card.addEventListener('click', function () {
                activeCard = card;
                cards.forEach(function (c) {
                    c.classList.remove('border-wine', 'ring-2', 'ring-wine/15');
                    c.classList.add('border-line/80');
                });
                card.classList.remove('border-line/80');
                card.classList.add('border-wine', 'ring-2', 'ring-wine/15');

                var data = JSON.parse(card.getAttribute('data-payload') || '{}');
                if (previewImg && data.src) previewImg.src = data.src;
                if (filenameEl) filenameEl.textContent = data.filename || '';
                if (sizeEl) sizeEl.textContent = data.size || '';
                if (titleInput) titleInput.value = data.title || '';
                if (camEl) camEl.textContent = data.camera || '';
                if (lensEl) lensEl.textContent = data.lens || '';
                if (expEl) expEl.textContent = data.exposure || '';
                if (isoEl) isoEl.textContent = data.iso || '';
                if (relEl) relEl.textContent = data.release || '';
                if (tagsWrap && Array.isArray(data.tags)) {
                    tagsWrap.innerHTML = data.tags.map(function (t) {
                        return '<span class="inline-flex items-center gap-1 rounded-full bg-chip px-2.5 py-1 text-[10.5px] font-semibold text-wine-dark">' + t + '</span>';
                    }).join('');
                }
            });
        });

        // Inspector Save feedback
        var saveBtn = document.getElementById('inspectorSaveBtn');
        if (saveBtn) {
            saveBtn.addEventListener('click', function () {
                if (activeCard && titleInput) {
                    var h3 = activeCard.querySelector('h3');
                    if (h3 && titleInput.value.trim()) {
                        h3.textContent = titleInput.value.trim();
                    }
                }
                if (window.showToast) {
                    window.showToast('Media profile updated in showcase preview.', 'success');
                }
            });
        }

        // Batch selection toolbar
        var checkboxes = Array.prototype.slice.call(document.querySelectorAll('[data-media-select]'));
        var batchBar = document.getElementById('batchActionBar');
        var batchCount = document.getElementById('batchSelectedCount');
        var clearBtn = document.getElementById('batchClearSelection');

        function syncBatchBar() {
            var count = checkboxes.filter(function (cb) { return cb.checked; }).length;
            if (batchCount) batchCount.textContent = String(count);
            if (batchBar) {
                batchBar.classList.toggle('hidden', count === 0);
                batchBar.classList.toggle('flex', count > 0);
            }
        }

        checkboxes.forEach(function (cb) {
            cb.addEventListener('change', syncBatchBar);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                checkboxes.forEach(function (cb) { cb.checked = false; });
                syncBatchBar();
            });
        }

        document.querySelectorAll('[data-batch-action]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (window.showToast) {
                    window.showToast(btn.getAttribute('data-batch-action'), 'success');
                }
            });
        });
    })();
</script>
@endpush
