@extends('layouts.dashboard')

@section('title', 'My Wishlist — WeddingSphere')
@section('nav', 'Wishlist')
@section('hide-topbar', '1')

@section('content')
@php
    /*
    |--------------------------------------------------------------------------
    | UI Preview Data (Branch: feature/m3-wishlist-ui)
    |--------------------------------------------------------------------------
    | Replaced with real database records from WishlistController@index on the
    | backend branch (feature/m3-wishlist-backend).
    */
    $authUser = auth()->user();
    $coupleLabel = $coupleLabel ?? ($authUser?->name ?: 'Your Wedding');
    $weddingDate = $weddingDate ?? null;
    $activeTab = $tab ?? request()->query('tab', 'all');
    if (! in_array($activeTab, ['all', 'vendors', 'venues', 'inspirations'], true)) {
        $activeTab = 'all';
    }
    $activeSort = $sort ?? request()->query('sort', 'recent');

    $items = $items ?? [
        [
            'id' => 1,
            'vendor_id' => 101,
            'slug' => 'golden-moments-photography',
            'type' => 'vendor',
            'category' => 'Photography',
            'category_icon' => 'camera',
            'name' => 'Golden Moments Photography & Films',
            'location' => 'Colombo 07 • Islandwide Travel',
            'image' => asset('images/vendors/photo-kandyan-poruwa.jpg'),
            'rating' => 4.92,
            'reviews_count' => 128,
            'price' => 85000,
            'price_unit' => '/ Day',
            'available' => true,
            'description' => 'Traditional Poruwa storytelling, editorial couple portraits, and full-day film coverage.',
            'note' => 'Loved their Kandyan Poruwa album. Quick reply on availability.',
            'url' => route('vendors.explore'),
            'saved_at' => '2026-12-26',
        ],
        [
            'id' => 2,
            'vendor_id' => 102,
            'slug' => 'mayura-floral-architects',
            'type' => 'vendor',
            'category' => 'Floral Decor',
            'category_icon' => 'flower',
            'name' => 'Mayura Botanical Floral Architects',
            'location' => 'Colombo & Kandy',
            'image' => asset('images/vendors/floral-poruwa-decor.jpg'),
            'rating' => 4.89,
            'reviews_count' => 74,
            'price' => 240000,
            'price_unit' => '/ Setup',
            'available' => true,
            'description' => 'Fresh floral Poruwa canopies, table centerpieces, and custom reception styling.',
            'note' => 'Ask about white lotus and jasmine canopy package.',
            'url' => route('vendors.explore'),
            'saved_at' => '2026-12-25',
        ],
        [
            'id' => 3,
            'vendor_id' => 103,
            'slug' => 'studio-purna-bridal',
            'type' => 'vendor',
            'category' => 'Bridal Dressing',
            'category_icon' => 'sparkles',
            'name' => 'Studio Purna Bridal & Kandyan Dressing',
            'location' => 'Colombo 03 (Kollupitiya)',
            'image' => asset('images/vendors/bridal-makeup-jewellery.jpg'),
            'rating' => 4.97,
            'reviews_count' => 110,
            'price' => 65000,
            'price_unit' => '/ Dressing',
            'available' => true,
            'description' => 'Kandyan Osariya draping, bridal jewellery styling, and long-wear HD makeup.',
            'note' => '',
            'url' => route('vendors.explore'),
            'saved_at' => '2026-12-24',
        ],
        [
            'id' => 4,
            'vendor_id' => 104,
            'slug' => 'sweet-elegance-cakes',
            'type' => 'vendor',
            'category' => 'Wedding Cakes',
            'category_icon' => 'cake',
            'name' => 'Sweet Elegance Wedding Cakes',
            'location' => 'Dehiwala • Colombo Delivery',
            'image' => asset('images/vendors/wedding-cake-luxury.jpg'),
            'rating' => 4.90,
            'reviews_count' => 115,
            'price' => 45000,
            'price_unit' => '/ Structure',
            'available' => true,
            'description' => 'Classic Sri Lankan rich cake structures and personalised favour boxes.',
            'note' => '',
            'url' => route('vendors.explore'),
            'saved_at' => '2026-12-23',
        ],
        [
            'id' => 5,
            'vendor_id' => 105,
            'slug' => 'heritance-grand-ballroom',
            'type' => 'venue',
            'category' => 'Wedding Halls',
            'category_icon' => 'building',
            'name' => 'Heritance Tea Factory Grand Ballroom',
            'location' => 'Nuwara Eliya',
            'image' => asset('images/vendors/venue-grand-ballroom.jpg'),
            'rating' => 4.88,
            'reviews_count' => 96,
            'price' => 8500,
            'price_unit' => '/ Plate',
            'available' => true,
            'description' => 'Hill-country heritage estate with landscaped lawns for Poruwa and evening receptions.',
            'note' => 'Ideal for up to 260 guests.',
            'url' => route('vendors.explore'),
            'saved_at' => '2026-12-22',
        ],
        [
            'id' => 6,
            'vendor_id' => 106,
            'slug' => 'cinnamon-heritage-courtyard',
            'type' => 'venue',
            'category' => 'Wedding Halls',
            'category_icon' => 'building',
            'name' => 'Heritage Courtyard Pavilion',
            'location' => 'Galle Fort',
            'image' => asset('images/vendors/venue-heritage-courtyard.jpg'),
            'rating' => 4.82,
            'reviews_count' => 58,
            'price' => 9200,
            'price_unit' => '/ Plate',
            'available' => false,
            'description' => 'Intimate colonial courtyard venue suited for twilight ceremonies and dinners.',
            'note' => 'Check alternative weekend dates.',
            'url' => route('vendors.explore'),
            'saved_at' => '2026-12-21',
        ],
    ];

    $vendorsList = array_values(array_filter($items, fn ($i) => ($i['type'] ?? 'vendor') === 'vendor'));
    $venuesList = array_values(array_filter($items, fn ($i) => ($i['type'] ?? 'vendor') === 'venue'));

    $stats = $stats ?? [
        'total' => count($items),
        'vendors' => count($vendorsList),
        'venues' => count($venuesList),
        'estimated_total' => array_sum(array_map(fn ($i) => (float) ($i['price'] ?? 0), $items)),
        'available' => count(array_filter($items, fn ($i) => (bool) ($i['available'] ?? true))),
    ];

    $dateBadgeLabel = $weddingDate
        ? \Carbon\Carbon::parse($weddingDate)->format('M j, Y')
        : 'Date not set';

    $formattedEst = $stats['estimated_total'] >= 1000000
        ? number_format($stats['estimated_total'] / 1000000, 2).'M'
        : number_format($stats['estimated_total']);

    $inspirationsList = $inspirationsList ?? [
        [
            'id' => 201,
            'tag' => 'Kandyan Heritage',
            'meta' => 'Real Wedding • Kandy',
            'title' => "Ashan & Thilini's Royal Poruwa Ceremony",
            'image' => asset('images/vendors/photo-kandyan-poruwa.jpg'),
            'suppliers' => ['Studio Purna', 'Mayura Botanicals'],
        ],
        [
            'id' => 202,
            'tag' => 'Tropical Beachfront',
            'meta' => 'Real Wedding • Bentota',
            'title' => "Devinda & Natasha's Coastal Sunset Reception",
            'image' => asset('images/vendors/photo-beach-sunset.jpg'),
            'suppliers' => ['Golden Moments Films', 'Bentota Beach By Cinnamon'],
        ],
        [
            'id' => 203,
            'tag' => 'Poruwa Architecture',
            'meta' => 'Design Concept',
            'title' => 'Minimalist White Lotus Canopy',
            'image' => asset('images/vendors/floral-poruwa-decor.jpg'),
            'suppliers' => ['Mayura Botanicals', 'Colombo Event Stylists'],
        ],
    ];
@endphp

<div id="wishlist-app" class="mx-auto max-w-[1400px] space-y-5 pb-20">

    {{-- Mobile-only sidebar trigger (since upper navigation bar is hidden on Wishlist) --}}
    <div class="flex items-center justify-between lg:hidden">
        <button type="button" data-sidebar-open
                class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-3 py-1.5 text-[12px] font-semibold text-ink shadow-2xs hover:border-wine/30 hover:text-wine cursor-pointer"
                aria-label="Open menu">
            <x-ws.icon name="menu" :size="15" />
            <span>Menu</span>
        </button>
        <span class="text-[11px] font-medium text-muted">Wishlist</span>
    </div>

    {{-- Page Header --}}
    <x-ws.page-header
        eyebrow="Saved Shortlist"
        title="My Wishlist"
        subtitle="Save, compare, and organise your favourite vendors and venues for {{ $coupleLabel }}."
    >
        <x-ws.btn variant="outline" size="md" icon="download" id="wl-export-btn">
            Export List
        </x-ws.btn>
        <x-ws.btn variant="primary" size="md" icon="search" :href="route('vendors.explore')">
            Explore Vendors
        </x-ws.btn>
    </x-ws.page-header>

    {{-- Preview notice (removed automatically when wired to backend in Branch 2) --}}
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#edd5c3] bg-[#fbf0e7]/80 px-4 py-2.5 text-[11.5px] text-[#7a5a14]">
        <span class="inline-flex items-center gap-2">
            <x-ws.icon name="info" :size="14" class="shrink-0" />
            <span>Showing UI preview items. Live database saving will be connected in the backend branch.</span>
        </span>
        <button type="button" id="wl-toggle-empty" class="font-semibold underline underline-offset-2 hover:text-wine-dark cursor-pointer">
            Preview empty state
        </button>
    </div>

    {{-- KPI Summary Strip --}}
    <div id="wl-stats-grid" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ws.stat-card
            label="Total Saved"
            :value="(string) $stats['total']"
            suffix="items"
            icon="heart"
            iconTone="rose"
            :sub="$stats['vendors'].' vendors • '.$stats['venues'].' venues'"
        />
        <x-ws.stat-card
            label="Est. Starting Total"
            prefix="LKR"
            :value="$formattedEst"
            icon="wallet"
            iconTone="gold"
            sub="Based on saved starting rates"
        />
        <x-ws.stat-card
            label="Date Availability"
            :value="(string) $stats['available']"
            :suffix="'/ '.$stats['total']"
            icon="calendar"
            iconTone="green"
            subTone="green"
            :sub="$weddingDate ? 'Checked for '.$dateBadgeLabel : 'Add wedding date in Profile'"
        />
    </div>

    {{-- Category Tabs & Wedding Date Badge --}}
    <div class="flex flex-col gap-3 rounded-xl border border-line/80 bg-white p-2.5 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Wishlist categories">
            @foreach ([
                ['key' => 'all', 'label' => 'All Saved', 'count' => $stats['total'], 'icon' => 'heart'],
                ['key' => 'vendors', 'label' => 'Saved Vendors', 'count' => $stats['vendors'], 'icon' => 'store'],
                ['key' => 'venues', 'label' => 'Saved Venues', 'count' => $stats['venues'], 'icon' => 'building'],
                ['key' => 'inspirations', 'label' => 'Inspirations', 'count' => count($inspirationsList), 'icon' => 'images'],
            ] as $t)
                <button type="button"
                        role="tab"
                        data-wl-tab="{{ $t['key'] }}"
                        aria-selected="{{ $activeTab === $t['key'] ? 'true' : 'false' }}"
                        class="wl-tab inline-flex items-center gap-2 rounded-lg px-3 py-2 text-[12px] font-semibold transition cursor-pointer {{ $activeTab === $t['key'] ? 'bg-wine-dark text-white shadow-xs' : 'text-[#4e3c42] hover:bg-bg-soft hover:text-wine' }}">
                    <x-ws.icon :name="$t['icon']" :size="14" />
                    <span>{{ $t['label'] }}</span>
                    @if ($t['count'] !== null)
                        <span class="wl-tab-count inline-flex min-w-[20px] items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $activeTab === $t['key'] ? 'bg-white/20 text-white' : 'bg-chip text-wine-dark' }}"
                              data-count-for="{{ $t['key'] }}">{{ $t['count'] }}</span>
                    @else
                        <span class="rounded-full bg-[#fdebc9] px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#7a5a14]">Soon</span>
                    @endif
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-2 px-1.5 text-[11px] text-muted sm:shrink-0">
            <x-ws.icon name="calendar" :size="13" class="text-wine" />
            <span>Wedding Date:</span>
            <span class="rounded-full bg-[#fdebc9] px-2.5 py-0.5 text-[10.5px] font-semibold text-[#7a5a14]">
                {{ $dateBadgeLabel }}
            </span>
        </div>
    </div>

    {{-- Toolbar: Select All, Compare, Sort --}}
    <div id="wl-toolbar" class="flex flex-col gap-3 rounded-xl border border-line/70 bg-white/80 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-3">
            <label class="inline-flex cursor-pointer items-center gap-2 text-[12px] font-medium text-ink">
                <input type="checkbox" id="wl-select-all" class="size-4 rounded border-line accent-wine-dark cursor-pointer">
                <span>Select All (<span id="wl-visible-count">{{ count($items) }}</span>)</span>
            </label>

            <x-ws.btn variant="soft" size="sm" icon="scale" id="wl-compare-btn" disabled class="opacity-50 cursor-not-allowed">
                Compare Selected (<span id="wl-selected-count">0</span>)
            </x-ws.btn>
        </div>

        <div class="flex items-center gap-2">
            <label for="wl-sort" class="text-[11.5px] font-medium text-muted whitespace-nowrap">Sort by:</label>
            <div class="relative">
                <select id="wl-sort"
                        class="h-8 cursor-pointer appearance-none rounded-lg border border-line bg-white pl-3 pr-8 text-[12px] font-medium text-ink outline-none transition focus:border-wine/40 focus:ring-2 focus:ring-wine/10">
                    <option value="recent" @selected($activeSort === 'recent')>Recently Added</option>
                    <option value="price-asc" @selected($activeSort === 'price-asc')>Price: Low to High</option>
                    <option value="price-desc" @selected($activeSort === 'price-desc')>Price: High to Low</option>
                    <option value="rating" @selected($activeSort === 'rating')>Highest Rated</option>
                </select>
                <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
        </div>
    </div>

    {{-- Main Saved Items Grid --}}
    <div id="wl-cards-grid" class="grid grid-cols-1 gap-5 md:grid-cols-2">
        @foreach ($items as $item)
            <article class="wl-card group flex flex-col overflow-hidden rounded-2xl border border-line/80 bg-white shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-wine/30 hover:shadow-md"
                     data-id="{{ $item['id'] }}"
                     data-vendor-id="{{ $item['vendor_id'] }}"
                     data-type="{{ $item['type'] }}"
                     data-name="{{ $item['name'] }}"
                     data-category="{{ $item['category'] }}"
                     data-location="{{ $item['location'] }}"
                     data-rating="{{ $item['rating'] }}"
                     data-reviews="{{ $item['reviews_count'] }}"
                     data-price="{{ $item['price'] }}"
                     data-price-unit="{{ $item['price_unit'] }}"
                     data-available="{{ $item['available'] ? '1' : '0' }}"
                     data-saved-at="{{ $item['saved_at'] }}">

                {{-- Cover Photo --}}
                <div class="relative aspect-[16/9] w-full overflow-hidden bg-gradient-to-br from-[#a9808a] to-[#5c132e]">
                    <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}"
                         class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                         onerror="this.style.display='none'">
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#2a1a1f]/80 via-[#2a1a1f]/20 to-transparent"></div>

                    {{-- Top-left badges --}}
                    <div class="absolute left-3 top-3 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-semibold text-ink shadow-xs">
                            <x-ws.icon :name="$item['category_icon']" :size="11" class="text-wine" />
                            {{ $item['category'] }}
                        </span>
                        @if ($item['available'])
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#dcf3dc]/95 px-2.5 py-1 text-[10px] font-bold text-[#1f5a2c]">
                                <span class="size-1.5 rounded-full bg-[#1f5a2c]"></span>
                                Available
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#fde3e3]/95 px-2.5 py-1 text-[10px] font-bold text-[#b3262f]">
                                <span class="size-1.5 rounded-full bg-[#b3262f]"></span>
                                Unavailable
                            </span>
                        @endif
                    </div>

                    {{-- Top-right controls: Compare checkbox + Remove --}}
                    <div class="absolute right-3 top-3 flex items-center gap-1.5">
                        <label class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg bg-white/95 shadow-xs transition hover:bg-white"
                               title="Select to compare">
                            <input type="checkbox" class="wl-select size-4 rounded accent-wine-dark cursor-pointer"
                                   value="{{ $item['id'] }}"
                                   aria-label="Select {{ $item['name'] }} to compare">
                        </label>
                        <button type="button"
                                class="wl-remove-btn inline-flex size-8 items-center justify-center rounded-lg bg-white/95 text-muted shadow-xs transition hover:bg-[#fde3e3] hover:text-[#b3262f] cursor-pointer"
                                data-id="{{ $item['id'] }}"
                                data-name="{{ $item['name'] }}"
                                aria-label="Remove {{ $item['name'] }} from wishlist"
                                title="Remove from wishlist">
                            <x-ws.icon name="trash" :size="14" />
                        </button>
                    </div>

                    {{-- Bottom overlay title & rating --}}
                    <div class="absolute inset-x-3.5 bottom-3 flex items-end justify-between gap-3 text-white">
                        <div class="min-w-0">
                            <h2 class="truncate font-serif text-[18px] font-semibold leading-snug sm:text-[19px]">
                                {{ $item['name'] }}
                            </h2>
                            <p class="mt-0.5 flex items-center gap-1 truncate text-[11px] text-white/90">
                                <x-ws.icon name="map-pin" :size="11" />
                                <span class="truncate">{{ $item['location'] }}</span>
                            </p>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-[#2a1a1f]/70 px-2.5 py-1 text-[11px] font-semibold backdrop-blur-xs">
                            <x-ws.icon name="star" :size="11" class="text-[#f6d98a]" />
                            {{ number_format((float) $item['rating'], 2) }}
                            <span class="text-white/75">({{ $item['reviews_count'] }})</span>
                        </span>
                    </div>
                </div>

                {{-- Card Body --}}
                <div class="flex flex-1 flex-col gap-3 p-4">
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="text-[11px] font-medium text-muted">Starting Rate</span>
                        <p class="font-serif text-[17px] font-semibold text-wine-dark">
                            LKR {{ number_format((float) $item['price']) }}
                            <span class="font-sans text-[11px] font-normal text-muted">{{ $item['price_unit'] }}</span>
                        </p>
                    </div>

                    @if (! empty($item['description']))
                        <p class="text-[12px] leading-relaxed text-muted">{{ $item['description'] }}</p>
                    @endif

                    {{-- Private Note Box --}}
                    <div class="mt-auto rounded-xl border border-line/60 bg-[#fbf3f1]/70 px-3 py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-[9.5px] font-bold uppercase tracking-[.07em] text-muted">
                                <x-ws.icon name="edit" :size="11" class="text-wine" />
                                Private Note
                            </span>
                            <button type="button"
                                    class="wl-note-btn text-[10.5px] font-semibold text-wine hover:underline cursor-pointer"
                                    data-id="{{ $item['id'] }}"
                                    data-name="{{ $item['name'] }}">
                                {{ ! empty($item['note']) ? 'Edit' : '+ Add note' }}
                            </button>
                        </div>
                        <p class="wl-note-text mt-1 text-[11.5px] leading-snug {{ ! empty($item['note']) ? 'text-ink' : 'italic text-muted-2' }}"
                           data-note-for="{{ $item['id'] }}">
                            {{ ! empty($item['note']) ? $item['note'] : 'No private note added yet.' }}
                        </p>
                    </div>

                    {{-- Card Actions --}}
                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <x-ws.btn variant="outline" size="md" icon="scale" class="wl-card-compare w-full"
                                  data-id="{{ $item['id'] }}">
                            Compare
                        </x-ws.btn>

                        @if ($item['available'])
                            <x-ws.btn variant="primary" size="md" icon="mail" class="w-full" :href="$item['url']">
                                View &amp; Book
                            </x-ws.btn>
                        @else
                            <x-ws.btn variant="gold" size="md" icon="calendar" class="w-full" :href="$item['url']">
                                Check Dates
                            </x-ws.btn>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Quick Look: Saved Venues Strip --}}
    @if (count($venuesList) > 0)
        <section id="wl-venues-strip" class="space-y-3 pt-2">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <p class="text-[9.5px] font-bold uppercase tracking-[.09em] text-gold-ink">Shortlisted Venues</p>
                    <h2 class="font-serif text-[21px] font-semibold text-wine-dark">Quick Look: Saved Venues</h2>
                    <p class="text-[11.5px] text-muted">{{ count($venuesList) }} shortlisted {{ \Illuminate\Support\Str::plural('venue', count($venuesList)) }} ready to compare.</p>
                </div>
                <x-ws.btn variant="primary" size="sm" iconRight="arrow-right" data-jump-venues>
                    View Saved Venues ({{ count($venuesList) }})
                </x-ws.btn>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($venuesList as $venue)
                    <x-ws.card class="flex flex-col gap-3 p-3 sm:flex-row sm:items-center" hover>
                        <div class="relative h-28 w-full shrink-0 overflow-hidden rounded-xl bg-bg-soft sm:h-24 sm:w-32">
                            <img src="{{ $venue['image'] }}" alt="{{ $venue['name'] }}" class="h-full w-full object-cover" onerror="this.style.display='none'">
                            <span class="absolute left-2 top-2 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $venue['available'] ? 'bg-[#dcf3dc] text-[#1f5a2c]' : 'bg-[#fde3e3] text-[#b3262f]' }}">
                                {{ $venue['available'] ? 'Available' : 'Unavailable' }}
                            </span>
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Wedding Hall</span>
                                <span class="shrink-0 text-[11px] font-semibold text-wine-dark">
                                    LKR {{ number_format((float) $venue['price']) }}
                                    <span class="font-normal text-muted">{{ $venue['price_unit'] }}</span>
                                </span>
                            </div>
                            <h3 class="truncate font-serif text-[16px] font-semibold text-ink">{{ $venue['name'] }}</h3>
                            <p class="flex items-center gap-1 truncate text-[11px] text-muted">
                                <x-ws.icon name="map-pin" :size="11" class="text-wine" />
                                {{ $venue['location'] }}
                            </p>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <x-ws.btn variant="primary" size="sm" :href="$venue['url']">View Venue</x-ws.btn>
                                <x-ws.btn variant="outline" size="sm" class="wl-remove-btn"
                                          data-id="{{ $venue['id'] }}" data-name="{{ $venue['name'] }}">Remove</x-ws.btn>
                            </div>
                        </div>
                    </x-ws.card>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Aesthetic Inspiration: Saved Real Weddings & Moodboard Pins --}}
    <section id="wl-inspirations-strip" class="space-y-3.5 pt-2">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="inline-flex items-center gap-1.5 text-[9.5px] font-bold uppercase tracking-[.09em] text-gold-ink">
                    <x-ws.icon name="images" :size="12" />
                    Aesthetic Inspiration
                </p>
                <h2 class="mt-0.5 font-serif text-[21px] font-semibold text-wine-dark sm:text-[23px]">
                    Saved Real Weddings &amp; Moodboard Pins
                </h2>
                <p class="text-[11.5px] text-muted">
                    Direct visual references tagged with discoverable local suppliers
                </p>
            </div>
            <button type="button" data-wl-tab="inspirations"
                    class="inline-flex items-center gap-1 text-[11.5px] font-semibold text-wine-dark transition hover:gap-1.5 hover:text-wine cursor-pointer">
                <span>View All Moodboards ({{ count($inspirationsList) }})</span>
                <x-ws.icon name="arrow-right" :size="13" />
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($inspirationsList as $pin)
                <article class="group overflow-hidden rounded-2xl border border-line/80 bg-white shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-wine/30 hover:shadow-md">
                    <div class="relative aspect-[16/10] w-full overflow-hidden bg-gradient-to-br from-[#a9808a] to-[#5c132e]">
                        <img src="{{ $pin['image'] }}" alt="{{ $pin['title'] }}"
                             class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                             onerror="this.style.display='none'">
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#2a1a1f]/85 via-[#2a1a1f]/20 to-transparent"></div>

                        <span class="absolute left-3 top-3 rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-semibold text-ink shadow-xs">
                            {{ $pin['tag'] }}
                        </span>

                        <div class="absolute inset-x-3.5 bottom-3 text-white">
                            <p class="text-[10.5px] font-medium text-white/85">{{ $pin['meta'] }}</p>
                            <h3 class="mt-0.5 font-serif text-[16px] font-semibold leading-snug">
                                {{ $pin['title'] }}
                            </h3>
                        </div>
                    </div>

                    <div class="p-3.5">
                        <p class="text-[9px] font-bold uppercase tracking-[.07em] text-muted-2">Tagged Suppliers:</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($pin['suppliers'] as $supplier)
                                <a href="{{ route('vendors.explore', ['q' => $supplier]) }}"
                                   class="rounded-full border border-line/80 bg-bg-soft/70 px-2.5 py-1 text-[10.5px] font-semibold text-ink transition hover:border-wine/30 hover:bg-chip hover:text-wine-dark">
                                    {{ $supplier }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Empty State --}}
    <section id="wl-empty-state" class="hidden">
        <x-ws.card class="mx-auto max-w-xl px-6 py-12 text-center">
            <span class="mx-auto inline-flex size-14 items-center justify-center rounded-full bg-[#fae8e6] text-wine">
                <x-ws.icon name="heart" :size="24" />
            </span>
            <h2 class="mt-4 font-serif text-[24px] font-semibold text-wine-dark">Your Wishlist is Empty</h2>
            <p class="mx-auto mt-2 max-w-md text-[12.5px] leading-relaxed text-muted">
                You have not saved any vendors or venues yet. Browse our directory to shortlist your favourites and compare them side by side.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-2.5">
                <x-ws.btn variant="primary" size="md" icon="search" :href="route('vendors.explore')">
                    Explore Vendors
                </x-ws.btn>
                <x-ws.btn variant="outline" size="md" id="wl-restore-preview" class="hidden">
                    Show Preview Items
                </x-ws.btn>
            </div>
        </x-ws.card>
    </section>
</div>

{{-- Sticky Bottom Comparison Bar (shown when 2–4 items are selected) --}}
<div id="wl-compare-bar"
     class="fixed bottom-5 left-1/2 z-40 hidden w-[min(640px,calc(100%-24px))] -translate-x-1/2 items-center justify-between gap-3 rounded-2xl border border-white/15 bg-[#3d1122] px-4 py-3 text-white shadow-2xl">
    <div class="flex min-w-0 items-center gap-3">
        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/15 text-[#f6d98a]">
            <x-ws.icon name="scale" :size="16" />
        </span>
        <div class="min-w-0">
            <p class="text-[12.5px] font-semibold leading-tight">
                <span id="wl-bar-count">0</span> Items Selected for Comparison
            </p>
            <p id="wl-bar-names" class="truncate text-[10.5px] text-white/75"></p>
        </div>
    </div>
    <div class="flex shrink-0 items-center gap-2">
        <button type="button" id="wl-bar-clear" class="rounded-lg px-2.5 py-1.5 text-[11.5px] font-medium text-white/80 hover:bg-white/10 hover:text-white cursor-pointer">
            Clear
        </button>
        <button type="button" id="wl-bar-launch" class="inline-flex items-center gap-1.5 rounded-lg bg-[#f6d98a] px-3.5 py-1.5 text-[11.5px] font-bold text-[#3d1122] transition hover:bg-[#fae2a5] cursor-pointer">
            <span>Compare Now</span>
            <x-ws.icon name="external-link" :size="12" />
        </button>
    </div>
</div>

{{-- Compare Modal --}}
<dialog id="wl-compare-dialog" class="m-auto w-[min(860px,calc(100%-24px))] max-h-[90vh] overflow-y-auto rounded-2xl border border-line bg-white p-0 text-ink shadow-2xl backdrop:bg-[#2a1a1f]/55 backdrop:backdrop-blur-xs">
    <div class="flex items-start justify-between gap-3 border-b border-line/70 px-5 py-4">
        <div>
            <h2 class="font-serif text-[21px] font-semibold text-wine-dark">Compare Selected Items</h2>
            <p class="text-[11.5px] text-muted">Side-by-side summary of your selected shortlisted vendors.</p>
        </div>
        <button type="button" data-close-modal="wl-compare-dialog" class="inline-flex size-8 items-center justify-center rounded-full text-muted hover:bg-chip hover:text-wine cursor-pointer" aria-label="Close">
            <x-ws.icon name="x" :size="16" />
        </button>
    </div>
    <div class="overflow-x-auto p-5">
        <table class="w-full min-w-[560px] border-collapse text-left text-[12px]">
            <thead id="wl-compare-head"></thead>
            <tbody id="wl-compare-body" class="divide-y divide-line/60"></tbody>
        </table>
    </div>
</dialog>

{{-- Private Note Edit Modal --}}
<dialog id="wl-note-dialog" class="m-auto w-[min(480px,calc(100%-24px))] rounded-2xl border border-line bg-white p-0 text-ink shadow-2xl backdrop:bg-[#2a1a1f]/55 backdrop:backdrop-blur-xs">
    <form id="wl-note-form" class="p-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Private Note</h2>
                <p id="wl-note-vendor-name" class="text-[11.5px] text-muted"></p>
            </div>
            <button type="button" data-close-modal="wl-note-dialog" class="inline-flex size-8 items-center justify-center rounded-full text-muted hover:bg-chip hover:text-wine cursor-pointer" aria-label="Close">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <div class="mt-4">
            <label for="wl-note-input" class="mb-1.5 block text-[11.5px] font-semibold text-ink">Note for your planning</label>
            <textarea id="wl-note-input" rows="4" maxlength="500"
                      placeholder="Write a quick reminder (e.g. package details, call follow-up, favourite feature)..."
                      class="w-full rounded-xl border border-line bg-[#fbf3f1] px-3 py-2.5 text-[12.5px] text-ink outline-none transition focus:border-wine focus:bg-white focus:ring-2 focus:ring-wine/10"></textarea>
            <p class="mt-1 text-right text-[10.5px] text-muted"><span id="wl-note-chars">0</span> / 500</p>
        </div>
        <div class="mt-4 flex justify-end gap-2">
            <x-ws.btn variant="outline" size="md" data-close-modal="wl-note-dialog">Cancel</x-ws.btn>
            <x-ws.btn variant="primary" size="md" type="submit">Save Note</x-ws.btn>
        </div>
    </form>
</dialog>

{{-- Remove Confirmation Modal --}}
<dialog id="wl-remove-dialog" class="m-auto w-[min(440px,calc(100%-24px))] rounded-2xl border border-line bg-white p-0 text-ink shadow-2xl backdrop:bg-[#2a1a1f]/55 backdrop:backdrop-blur-xs">
    <div class="p-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Remove from Wishlist?</h2>
                <p class="mt-1 text-[12px] text-muted">
                    Remove <strong id="wl-remove-name" class="text-ink"></strong> from your saved shortlist? You can always save it again later from Explore Vendors.
                </p>
            </div>
            <button type="button" data-close-modal="wl-remove-dialog" class="inline-flex size-8 items-center justify-center rounded-full text-muted hover:bg-chip hover:text-wine cursor-pointer" aria-label="Close">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <x-ws.btn variant="outline" size="md" data-close-modal="wl-remove-dialog">Keep Item</x-ws.btn>
            <button type="button" id="wl-confirm-remove"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#b3262f] px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-[#97202e] cursor-pointer">
                <x-ws.icon name="trash" :size="13" />
                Remove
            </button>
        </div>
    </div>
</dialog>
@endsection

@push('scripts')
<script>
    (function () {
        const grid = document.getElementById('wl-cards-grid');
        const toolbar = document.getElementById('wl-toolbar');
        const statsGrid = document.getElementById('wl-stats-grid');
        const venuesStrip = document.getElementById('wl-venues-strip');
        const inspirationsStrip = document.getElementById('wl-inspirations-strip');
        const emptyState = document.getElementById('wl-empty-state');
        const restoreBtn = document.getElementById('wl-restore-preview');
        const toggleEmptyBtn = document.getElementById('wl-toggle-empty');
        const selectAll = document.getElementById('wl-select-all');
        const compareBtn = document.getElementById('wl-compare-btn');
        const compareBar = document.getElementById('wl-compare-bar');
        const sortSelect = document.getElementById('wl-sort');
        const visibleCountEl = document.getElementById('wl-visible-count');
        const selectedCountEl = document.getElementById('wl-selected-count');
        const barCountEl = document.getElementById('wl-bar-count');
        const barNamesEl = document.getElementById('wl-bar-names');

        const compareDialog = document.getElementById('wl-compare-dialog');
        const noteDialog = document.getElementById('wl-note-dialog');
        const removeDialog = document.getElementById('wl-remove-dialog');

        let currentTab = '{{ $activeTab }}';
        let previewEmpty = false;
        let pendingRemoveId = null;
        let editingNoteId = null;

        const allCards = () => Array.from(grid ? grid.querySelectorAll('.wl-card') : []);
        const visibleCards = () => allCards().filter((card) => !card.classList.contains('hidden'));
        const selectedCards = () => visibleCards().filter((card) => {
            const cb = card.querySelector('.wl-select');
            return cb && cb.checked;
        });

        function formatLkr(num) {
            return 'LKR ' + Number(num || 0).toLocaleString('en-LK');
        }

        function toast(msg, type = 'success') {
            if (window.showToast) window.showToast(msg, type);
        }

        function updateCounts() {
            const cards = allCards();
            const vendors = cards.filter((c) => c.dataset.type === 'vendor');
            const venues = cards.filter((c) => c.dataset.type === 'venue');
            const visible = visibleCards();

            const setCount = (key, val) => {
                const el = document.querySelector(`[data-count-for="${key}"]`);
                if (el) el.textContent = String(val);
            };
            setCount('all', cards.length);
            setCount('vendors', vendors.length);
            setCount('venues', venues.length);
            if (visibleCountEl) visibleCountEl.textContent = String(visible.length);
        }

        function applyView() {
            document.querySelectorAll('[data-wl-tab]').forEach((btn) => {
                const active = btn.dataset.wlTab === currentTab;
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
                if (btn.classList.contains('wl-tab')) {
                    btn.classList.toggle('bg-wine-dark', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('shadow-xs', active);
                    btn.classList.toggle('text-[#4e3c42]', !active);
                    btn.classList.toggle('hover:bg-bg-soft', !active);
                    const badge = btn.querySelector('.wl-tab-count');
                    if (badge) {
                        badge.classList.toggle('bg-white/20', active);
                        badge.classList.toggle('text-white', active);
                        badge.classList.toggle('bg-chip', !active);
                        badge.classList.toggle('text-wine-dark', !active);
                    }
                }
            });

            if (currentTab === 'inspirations') {
                grid?.classList.add('hidden');
                toolbar?.classList.add('hidden');
                venuesStrip?.classList.add('hidden');
                emptyState?.classList.add('hidden');
                inspirationsStrip?.classList.toggle('hidden', previewEmpty);
                emptyState?.classList.toggle('hidden', !previewEmpty);
                restoreBtn?.classList.toggle('hidden', !previewEmpty);
                statsGrid?.classList.toggle('opacity-50', previewEmpty);
                compareBar?.classList.add('hidden');
                compareBar?.classList.remove('flex');
                return;
            }

            allCards().forEach((card) => {
                const matchesTab = currentTab === 'all'
                    || (currentTab === 'vendors' && card.dataset.type === 'vendor')
                    || (currentTab === 'venues' && card.dataset.type === 'venue');
                card.classList.toggle('hidden', previewEmpty || !matchesTab);
                if (!matchesTab || previewEmpty) {
                    const cb = card.querySelector('.wl-select');
                    if (cb) cb.checked = false;
                }
            });

            const showEmpty = previewEmpty || visibleCards().length === 0;
            grid?.classList.toggle('hidden', showEmpty);
            toolbar?.classList.toggle('hidden', showEmpty);
            venuesStrip?.classList.toggle('hidden', showEmpty || currentTab !== 'all');
            inspirationsStrip?.classList.toggle('hidden', previewEmpty || currentTab !== 'all');
            emptyState?.classList.toggle('hidden', !showEmpty);
            restoreBtn?.classList.toggle('hidden', !previewEmpty);
            statsGrid?.classList.toggle('opacity-50', previewEmpty);

            updateCounts();
            updateSelectionUI();
        }

        function updateSelectionUI() {
            const selected = selectedCards();
            const visible = visibleCards();
            const count = selected.length;

            if (selectedCountEl) selectedCountEl.textContent = String(count);
            if (selectAll) {
                selectAll.checked = visible.length > 0 && count === visible.length;
                selectAll.indeterminate = count > 0 && count < visible.length;
            }

            const canCompare = count >= 2 && count <= 4;
            if (compareBtn) {
                compareBtn.disabled = !canCompare;
                compareBtn.classList.toggle('opacity-50', !canCompare);
                compareBtn.classList.toggle('cursor-not-allowed', !canCompare);
            }

            if (compareBar) {
                compareBar.classList.toggle('hidden', !canCompare);
                compareBar.classList.toggle('flex', canCompare);
                if (barCountEl) barCountEl.textContent = String(count);
                if (barNamesEl) barNamesEl.textContent = selected.map((c) => c.dataset.name).join(' • ');
            }
        }

        function sortCards() {
            if (!grid) return;
            const mode = sortSelect?.value || 'recent';
            const cards = allCards();
            cards.sort((a, b) => {
                if (mode === 'price-asc') return Number(a.dataset.price) - Number(b.dataset.price);
                if (mode === 'price-desc') return Number(b.dataset.price) - Number(a.dataset.price);
                if (mode === 'rating') return Number(b.dataset.rating) - Number(a.dataset.rating);
                return String(b.dataset.savedAt).localeCompare(String(a.dataset.savedAt));
            });
            cards.forEach((card) => grid.appendChild(card));
        }

        function openCompareModal() {
            const selected = selectedCards().slice(0, 4);
            if (selected.length < 2) {
                toast('Select 2 to 4 items to compare.', 'warning');
                return;
            }

            const head = document.getElementById('wl-compare-head');
            const body = document.getElementById('wl-compare-body');
            if (!head || !body) return;

            head.innerHTML = `<tr class="border-b border-line text-[11px] font-semibold text-muted">
                <th class="py-2.5 pr-4">Feature</th>
                ${selected.map((c) => `<th class="px-3 py-2.5 font-serif text-[14px] text-wine-dark">${c.dataset.name}</th>`).join('')}
            </tr>`;

            const rows = [
                ['Category', (c) => c.dataset.category],
                ['Location', (c) => c.dataset.location],
                ['Starting Rate', (c) => `${formatLkr(c.dataset.price)} ${c.dataset.priceUnit}`],
                ['Rating', (c) => `${Number(c.dataset.rating).toFixed(2)} (${c.dataset.reviews} reviews)`],
                ['Availability', (c) => c.dataset.available === '1'
                    ? '<span class="font-semibold text-[#1f5a2c]">Available</span>'
                    : '<span class="font-semibold text-[#b3262f]">Unavailable</span>'],
            ];

            body.innerHTML = rows.map(([label, fn]) => `<tr>
                <td class="py-3 pr-4 font-semibold text-muted">${label}</td>
                ${selected.map((c) => `<td class="px-3 py-3 text-ink">${fn(c)}</td>`).join('')}
            </tr>`).join('');

            compareDialog?.showModal();
        }

        // Event bindings
        document.querySelectorAll('[data-wl-tab]').forEach((btn) => {
            btn.addEventListener('click', () => {
                previewEmpty = false;
                currentTab = btn.dataset.wlTab || 'all';
                applyView();
            });
        });

        document.querySelectorAll('[data-jump-venues]').forEach((btn) => {
            btn.addEventListener('click', () => {
                currentTab = 'venues';
                applyView();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });

        selectAll?.addEventListener('change', () => {
            const checked = selectAll.checked;
            let count = 0;
            visibleCards().forEach((card) => {
                const cb = card.querySelector('.wl-select');
                if (!cb) return;
                if (checked && count >= 4) {
                    cb.checked = false;
                } else {
                    cb.checked = checked;
                    if (checked) count++;
                }
            });
            if (checked && visibleCards().length > 4) {
                toast('You can compare up to 4 items at a time.', 'warning');
            }
            updateSelectionUI();
        });

        grid?.addEventListener('change', (e) => {
            const cb = e.target.closest('.wl-select');
            if (!cb) return;
            if (cb.checked && selectedCards().length > 4) {
                cb.checked = false;
                toast('You can compare up to 4 items at a time.', 'warning');
                return;
            }
            updateSelectionUI();
        });

        document.querySelectorAll('.wl-card-compare').forEach((btn) => {
            btn.addEventListener('click', () => {
                const card = grid?.querySelector(`.wl-card[data-id="${btn.dataset.id}"]`);
                const cb = card?.querySelector('.wl-select');
                if (!cb) return;
                if (!cb.checked && selectedCards().length >= 4) {
                    toast('You can compare up to 4 items at a time.', 'warning');
                    return;
                }
                cb.checked = !cb.checked;
                updateSelectionUI();
            });
        });

        compareBtn?.addEventListener('click', openCompareModal);
        document.getElementById('wl-bar-launch')?.addEventListener('click', openCompareModal);
        document.getElementById('wl-bar-clear')?.addEventListener('click', () => {
            allCards().forEach((c) => {
                const cb = c.querySelector('.wl-select');
                if (cb) cb.checked = false;
            });
            updateSelectionUI();
        });

        sortSelect?.addEventListener('change', sortCards);

        // Private note modal
        const noteInput = document.getElementById('wl-note-input');
        const noteChars = document.getElementById('wl-note-chars');
        const noteVendorName = document.getElementById('wl-note-vendor-name');

        document.querySelectorAll('.wl-note-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                editingNoteId = btn.dataset.id || null;
                if (noteVendorName) noteVendorName.textContent = btn.dataset.name || '';
                const textEl = document.querySelector(`[data-note-for="${editingNoteId}"]`);
                const current = textEl && !textEl.classList.contains('italic') ? textEl.textContent.trim() : '';
                if (noteInput) noteInput.value = current;
                if (noteChars) noteChars.textContent = String(current.length);
                noteDialog?.showModal();
            });
        });

        noteInput?.addEventListener('input', () => {
            if (noteChars) noteChars.textContent = String(noteInput.value.length);
        });

        document.getElementById('wl-note-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!editingNoteId) return;
            const value = (noteInput?.value || '').trim();
            const textEl = document.querySelector(`[data-note-for="${editingNoteId}"]`);
            const btn = document.querySelector(`.wl-note-btn[data-id="${editingNoteId}"]`);
            if (textEl) {
                textEl.textContent = value || 'No private note added yet.';
                textEl.classList.toggle('italic', !value);
                textEl.classList.toggle('text-muted-2', !value);
                textEl.classList.toggle('text-ink', Boolean(value));
            }
            if (btn) btn.textContent = value ? 'Edit' : '+ Add note';
            noteDialog?.close();
            toast('Note updated (UI preview — saved to DB in backend branch).');
        });

        // Remove confirmation modal
        const removeNameEl = document.getElementById('wl-remove-name');
        document.querySelectorAll('.wl-remove-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                pendingRemoveId = btn.dataset.id || null;
                if (removeNameEl) removeNameEl.textContent = btn.dataset.name || 'this item';
                removeDialog?.showModal();
            });
        });

        document.getElementById('wl-confirm-remove')?.addEventListener('click', () => {
            if (pendingRemoveId) {
                grid?.querySelector(`.wl-card[data-id="${pendingRemoveId}"]`)?.remove();
                toast('Removed from preview shortlist.');
            }
            pendingRemoveId = null;
            removeDialog?.close();
            applyView();
        });

        // Export preview feedback
        document.getElementById('wl-export-btn')?.addEventListener('click', () => {
            toast('CSV export will be connected in the backend branch.', 'warning');
        });

        // Empty-state preview toggle
        toggleEmptyBtn?.addEventListener('click', () => {
            previewEmpty = !previewEmpty;
            toggleEmptyBtn.textContent = previewEmpty ? 'Show preview items' : 'Preview empty state';
            applyView();
        });
        restoreBtn?.addEventListener('click', () => {
            previewEmpty = false;
            if (toggleEmptyBtn) toggleEmptyBtn.textContent = 'Preview empty state';
            applyView();
        });

        // Close modal helpers
        document.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById(btn.dataset.closeModal)?.close();
            });
        });
        [compareDialog, noteDialog, removeDialog].forEach((dlg) => {
            dlg?.addEventListener('click', (e) => {
                if (e.target === dlg) dlg.close();
            });
        });

        sortCards();
        applyView();
    })();
</script>
@endpush
