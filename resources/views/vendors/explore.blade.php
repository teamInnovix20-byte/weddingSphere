{{--
    Curated Wedding Directory (Explore Vendors) - Frontend Prototype.
    Styled with Tailwind CSS v4 + resources/css/vendor-directory.css.
    Interactive filtering, sorting, saved shortlist, compare tray/modal,
    and quick-view packages modal are powered by resources/js/explore-vendors.js.
--}}
@extends('layouts.directory')

@section('title', 'Curated Wedding Directory - WeddingSphere')

@php
    $regions = [
        'all' => 'All Sri Lanka',
        'colombo' => 'Colombo & Suburbs',
        'kandy' => 'Kandy & Central Province',
        'galle' => 'Galle & Southern Coast',
        'nuwara-eliya' => 'Nuwara Eliya & Highlands',
        'negombo' => 'Negombo & North-West',
    ];

    $budgetPresets = [
        ['value' => 250000, 'label' => 'Any Budget', 'active' => true],
        ['value' => 100000, 'label' => 'Under 100K', 'active' => false],
        ['value' => 130000, 'label' => 'Under 130K', 'active' => false],
        ['value' => 150000, 'label' => 'Under 150K', 'active' => false],
    ];

    $categories = [
        ['slug' => 'halls', 'label' => 'Wedding Halls', 'title' => 'Wedding Hall', 'count' => 142, 'sub' => '142 venues', 'icon' => 'building', 'extra' => false],
        ['slug' => 'photography', 'label' => 'Photography', 'title' => 'Photography', 'count' => 218, 'sub' => '218 studios', 'icon' => 'camera', 'extra' => false, 'active' => true],
        ['slug' => 'videography', 'label' => 'Videography', 'title' => 'Videography', 'count' => 135, 'sub' => '135 creators', 'icon' => 'video', 'extra' => false],
        ['slug' => 'catering', 'label' => 'Catering', 'title' => 'Catering', 'count' => 88, 'sub' => '88 suppliers', 'icon' => 'utensils', 'extra' => false],
        ['slug' => 'floral', 'label' => 'Floral Decor', 'title' => 'Floral Decor', 'count' => 112, 'sub' => '112 florists', 'icon' => 'flower', 'extra' => false],
        ['slug' => 'makeup', 'label' => 'Makeup & Hair', 'title' => 'Makeup & Hair', 'count' => 164, 'sub' => '164 artists', 'icon' => 'brush', 'extra' => false],
        ['slug' => 'dressing', 'label' => 'Bridal Dressing', 'title' => 'Bridal Dressing', 'count' => 120, 'sub' => '120 stylists', 'icon' => 'user', 'extra' => false],
        ['slug' => 'poruwa', 'label' => 'Poruwa Decor', 'title' => 'Poruwa Decor', 'count' => 86, 'sub' => '86 artisans', 'icon' => 'landmark', 'extra' => false],

        ['slug' => 'decorations', 'label' => 'Decorations', 'title' => 'Decoration', 'count' => 94, 'sub' => '94 designers', 'icon' => 'sparkles', 'extra' => true],
        ['slug' => 'cake', 'label' => 'Wedding Cake', 'title' => 'Wedding Cake', 'count' => 95, 'sub' => '95 bakers', 'icon' => 'cake', 'extra' => true],
        ['slug' => 'djs', 'label' => 'Wedding DJs', 'title' => 'Wedding DJ', 'count' => 78, 'sub' => '78 artists', 'icon' => 'headphones', 'extra' => true],
        ['slug' => 'bands', 'label' => 'Music Bands', 'title' => 'Music Band', 'count' => 65, 'sub' => '65 live', 'icon' => 'music', 'extra' => true],
        ['slug' => 'dance', 'label' => 'Dance Troupes', 'title' => 'Dance Troupe', 'count' => 42, 'sub' => '42 troupes', 'icon' => 'users', 'extra' => true],
        ['slug' => 'sound', 'label' => 'Sound System', 'title' => 'Sound System', 'count' => 54, 'sub' => '54 sound', 'icon' => 'volume-2', 'extra' => true],
        ['slug' => 'lighting', 'label' => 'Lighting Sets', 'title' => 'Lighting', 'count' => 48, 'sub' => '48 ambience', 'icon' => 'sun', 'extra' => true],
        ['slug' => 'cars', 'label' => 'Luxury Cars', 'title' => 'Luxury Car', 'count' => 45, 'sub' => '45 fleets', 'icon' => 'car', 'extra' => true],
        ['slug' => 'marquees', 'label' => 'Marquees / Tents', 'title' => 'Marquee & Tent', 'count' => 38, 'sub' => '38 setups', 'icon' => 'tent', 'extra' => true],
        ['slug' => 'furniture', 'label' => 'Furniture Hire', 'title' => 'Furniture Hire', 'count' => 62, 'sub' => '62 sets', 'icon' => 'armchair', 'extra' => true],
        ['slug' => 'generators', 'label' => 'Generators', 'title' => 'Generator', 'count' => 30, 'sub' => '30 backup', 'icon' => 'plug', 'extra' => true],
        ['slug' => 'security', 'label' => 'VIP Security', 'title' => 'VIP Security', 'count' => 24, 'sub' => '24 firms', 'icon' => 'shield-check', 'extra' => true],
        ['slug' => 'hosts', 'label' => 'Hosts & MCs', 'title' => 'Host & MC', 'count' => 36, 'sub' => '36 MCs', 'icon' => 'mic', 'extra' => true],
        ['slug' => 'honeymoon', 'label' => 'Honeymoon', 'title' => 'Honeymoon', 'count' => 52, 'sub' => '52 tours', 'icon' => 'plane', 'extra' => true],
    ];

    $specialties = [
        ['slug' => 'kandyan', 'label' => 'Traditional Kandyan & Poruwa', 'category' => 'photography'],
        ['slug' => 'drone', 'label' => 'Drone & 4K Cinema', 'category' => 'photography'],
        ['slug' => 'editorial', 'label' => 'Fine Art & Modern', 'category' => 'photography'],
        ['slug' => 'destination', 'label' => 'Beach & Highlands', 'category' => 'photography'],
    ];

    $vendors = [
        [
            'id' => 'v1',
            'name' => 'Golden Moments Photography & Films',
            'location' => 'Colombo 07 & Islandwide',
            'regions' => 'all,colombo,kandy,galle',
            'specs' => 'kandyan,drone',
            'price' => 85000,
            'rating' => '4.92',
            'reviews' => 128,
            'available' => true,
            'badge' => ['type' => 'top', 'label' => 'Top Rated'],
            'gradient' => 'linear-gradient(160deg,#d9a37f 0%,#8a4a5e 60%,#5c132e 100%)',
            'image' => 'images/vendors/golden-moments.jpg',
            'desc' => 'Pioneers in high-end Poruwa ceremony captures, heritage Kandyan attire portraits, and 4K aerial cinema for destination weddings.',
            'tags' => ['Kandyan Nuptials', 'CAA Drone Pilot', 'Escrow Protected'],
            'primaryCta' => true,
        ],
        [
            'id' => 'v2',
            'name' => 'Serendib Heritage Cinematography',
            'location' => 'Kandy & Central Province',
            'regions' => 'kandy',
            'specs' => 'kandyan,drone',
            'price' => 110000,
            'rating' => '4.88',
            'reviews' => 94,
            'available' => true,
            'badge' => null,
            'gradient' => 'linear-gradient(160deg,#d8be98 0%,#8c6958 100%)',
            'image' => 'images/vendors/serendib.jpg',
            'desc' => 'Masters of ancient cultural customs, precise auspicious Nekath time-bound coverage, and heirloom wedding films.',
            'tags' => ['Nekath Ceremony Specialist', 'Heritage Albums'],
            'primaryCta' => false,
        ],
        [
            'id' => 'v3',
            'name' => 'Lumière Weddings Sri Lanka',
            'location' => 'Mount Lavinia & Galle',
            'regions' => 'colombo,galle',
            'specs' => 'editorial,destination',
            'price' => 145000,
            'rating' => '4.95',
            'reviews' => 142,
            'available' => false,
            'badge' => ['type' => 'limited', 'label' => 'Limited — 1 Slot Left'],
            'gradient' => 'linear-gradient(160deg,#ffd9a0 0%,#e8896b 100%)',
            'image' => 'images/vendors/lumiere.jpg',
            'desc' => "Featured in Vogue Weddings and Harper's Bazaar. Specializes in luminous editorial daylight imagery and fine-art albums.",
            'tags' => ['Fine Art Editorial', 'Vogue Weddings'],
            'primaryCta' => false,
        ],
        [
            'id' => 'v4',
            'name' => 'Ceylon Nuptial Frames',
            'location' => 'Negombo & Colombo',
            'regions' => 'negombo,colombo',
            'specs' => 'editorial',
            'price' => 75000,
            'rating' => '4.79',
            'reviews' => 62,
            'available' => true,
            'badge' => null,
            'gradient' => 'linear-gradient(160deg,#b9a38d 0%,#5b4a4f 100%)',
            'image' => 'images/vendors/ceylon-frames.jpg',
            'desc' => 'Contemporary Western-style wedding specialist with 24-hour teaser delivery and live same-day highlights.',
            'tags' => ['Contemporary Western', 'Same-Day Highlights'],
            'primaryCta' => false,
        ],
        [
            'id' => 'v5',
            'name' => 'Mayura Visual Arts',
            'location' => 'Nuwara Eliya & Badulla',
            'regions' => 'nuwara-eliya,kandy',
            'specs' => 'kandyan,drone,destination',
            'price' => 95000,
            'rating' => '4.85',
            'reviews' => 51,
            'available' => true,
            'badge' => null,
            'gradient' => 'linear-gradient(160deg,#d2b8a8 0%,#7a5360 100%)',
            'image' => 'images/vendors/mayura.jpg',
            'desc' => 'Signature highland mist landscapes, traditional oil-lamp lighting photography, and multi-angle ceremony films.',
            'tags' => ['Highland Pre-shoot', 'Poruwa Drone'],
            'primaryCta' => false,
        ],
        [
            'id' => 'v6',
            'name' => 'Aura Nuptial Cinema',
            'location' => 'Bentota & Southern Beach',
            'regions' => 'galle',
            'specs' => 'drone,destination',
            'price' => 130000,
            'rating' => '4.90',
            'reviews' => 89,
            'available' => true,
            'badge' => null,
            'gradient' => 'linear-gradient(160deg,#f3b58a 0%,#b3566f 100%)',
            'image' => 'images/vendors/aura.jpg',
            'desc' => 'Southern coastline sunset specialists providing live 4K streaming for diaspora relatives overseas.',
            'tags' => ['Seaside Golden Hour', 'Live 4K Broadcast'],
            'primaryCta' => false,
        ],
    ];
@endphp

@section('content')
<div data-directory data-date-fmt class="bg-[#f8f6f1] pb-28 pt-8">
    <div class="ws-container">

        {{-- Page heading --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-serif text-[30px] font-bold leading-tight text-wine-dark sm:text-[34px]">Find Wedding Vendors</h1>
                <p class="mt-1.5 text-[13.5px] text-muted">Search, filter, and compare trusted wedding professionals across Sri Lanka.</p>
            </div>
            <p class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-[12px] font-semibold text-wine-dark shadow-sm">
                <x-icon name="shield-check" :size="14" class="text-gold-ink" />
                1,783 Verified Vendors
            </p>
        </div>

        {{-- Search & filter bar --}}
        <form action="{{ route('vendors.explore') }}" method="GET" data-search-form
              class="mt-6 rounded-2xl bg-white p-5 shadow-[0_12px_32px_rgba(92,19,46,.07),0_1px_3px_rgba(92,19,46,.05)] sm:p-6">
            <div class="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-[1.5fr_1.1fr_1.2fr_auto]">

                {{-- Keyword search --}}
                <div class="min-w-0">
                    <label for="vendor-search-q" class="mb-2 flex items-center gap-1.5 text-[12px] font-semibold text-ink">
                        <x-icon name="search" :size="13" class="text-gold-ink" /> Search by Name or Style
                    </label>
                    <div class="flex h-11 items-center gap-2 rounded-lg bg-[#f6f2ee] px-3 text-[13px] text-ink transition duration-200 focus-within:ring-[3px] focus-within:ring-wine/15 hover:bg-[#f1ebe6]">
                        <x-icon name="search" :size="15" class="shrink-0 text-muted" />
                        <input id="vendor-search-q" type="text" name="q" data-query-input value="{{ request('q', '') }}"
                               placeholder="e.g. Kandyan, drone, Lumière..."
                               class="w-full min-w-0 bg-transparent text-[13px] outline-none placeholder:text-muted-2">
                        <button type="button" data-query-clear hidden aria-label="Clear search"
                                class="inline-flex size-6 shrink-0 items-center justify-center rounded-full text-muted transition hover:bg-white hover:text-wine">
                            <x-icon name="x" :size="12" />
                        </button>
                    </div>
                </div>

                {{-- District / Region --}}
                <div class="min-w-0">
                    <label for="vendor-region" class="mb-2 flex items-center gap-1.5 text-[12px] font-semibold text-ink">
                        <x-icon name="map-pin" :size="13" class="text-gold-ink" /> District / Region
                    </label>
                    <div class="flex h-11 items-center gap-2 rounded-lg bg-[#f6f2ee] px-3 text-[13px] text-ink transition duration-200 focus-within:ring-[3px] focus-within:ring-wine/15 hover:bg-[#f1ebe6]">
                        <x-icon name="compass" :size="15" class="shrink-0 text-muted" />
                        <select id="vendor-region" name="location" data-region-select aria-label="District / Region"
                                class="w-full cursor-pointer appearance-none truncate bg-transparent pr-6 text-[13px] font-medium text-ink outline-none">
                            @foreach ($regions as $value => $label)
                                <option value="{{ $value }}" @selected(request('location', 'all') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" :size="14" class="pointer-events-none -ml-6 shrink-0 text-muted" />
                    </div>
                </div>

                {{-- Wedding Date --}}
                <div class="min-w-0">
                    <label for="vendor-date" class="mb-2 flex items-center gap-1.5 text-[12px] font-semibold text-ink">
                        <x-icon name="calendar" :size="13" class="text-gold-ink" /> Wedding Date
                    </label>
                    <div class="flex h-11 items-center gap-2 rounded-lg bg-[#f6f2ee] px-3 text-[13px] text-ink transition duration-200 focus-within:ring-[3px] focus-within:ring-wine/15 hover:bg-[#f1ebe6]">
                        <input id="vendor-date" type="date" name="date" data-date-input
                               value="{{ request('date', '2027-01-23') }}" min="{{ now()->toDateString() }}"
                               aria-label="Wedding date"
                               class="min-w-0 flex-1 bg-transparent text-[13px] outline-none">
                    </div>
                </div>

                <button type="submit"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-wine-dark px-5 text-[13px] font-semibold text-white transition duration-200
                               hover:bg-wine hover:shadow-lg hover:shadow-wine/25 active:translate-y-px sm:col-span-2 lg:col-span-1">
                    <x-icon name="search" :size="14" /> Search Vendors
                </button>
            </div>

            {{-- Budget slider & availability toggle --}}
            <div class="mt-5 grid items-center gap-5 border-t border-line pt-5 lg:grid-cols-[minmax(0,1fr)_260px]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="budget-range" class="text-[12px] font-semibold text-ink">Maximum Budget (LKR)</label>
                        <strong data-budget-readout class="whitespace-nowrap font-serif text-[16px] font-semibold text-wine-dark">Any Budget (Up to LKR 250,000+)</strong>
                    </div>
                    <div class="mt-2.5">
                        <input id="budget-range" type="range" data-budget-slider class="ux-range" min="75000" max="250000" step="5000" value="250000" aria-label="Maximum budget in LKR">
                    </div>
                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                        @foreach ($budgetPresets as $preset)
                            <button type="button" class="ux-preset" data-budget-preset="{{ $preset['value'] }}" aria-pressed="{{ $preset['active'] ? 'true' : 'false' }}">
                                {{ $preset['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div data-avail-toggle class="flex items-center gap-3 rounded-xl bg-[#f6f2ee] px-4 py-3.5">
                    <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                        <input type="checkbox" name="available_only" class="peer sr-only" aria-label="Only show vendors open on my wedding date">
                        <span class="h-[22px] w-10 rounded-full bg-[#dccfcc] transition duration-200 hover:brightness-95
                                     peer-checked:bg-wine peer-focus-visible:ring-[3px] peer-focus-visible:ring-wine/25
                                     after:absolute after:left-[3px] after:top-[3px] after:size-4 after:rounded-full after:bg-white
                                     after:shadow after:transition after:duration-200 peer-checked:after:translate-x-[18px]"></span>
                    </label>
                    <span class="leading-snug">
                        <strong class="block text-[12px] font-semibold text-ink">Open on <span data-date-label>Jan 23, 2027</span></strong>
                        <span class="block text-[11px] text-muted">Hide vendors with limited slots</span>
                    </span>
                </div>
            </div>
        </form>

        {{-- Browse by Category --}}
        <section class="mt-9" aria-labelledby="cat-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="cat-title" class="font-serif text-[22px] font-semibold text-wine-dark">Browse by Category</h2>
                    <p class="mt-0.5 text-[12.5px] text-muted">Choose a wedding service to filter listings and specialties.</p>
                </div>
                <button type="button" data-toggle-cats aria-expanded="false"
                        class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-[12px] font-semibold text-wine-dark shadow-sm transition hover:bg-chip">
                    <span data-toggle-cats-label>Show all 22 categories</span>
                    <x-icon name="chevron-down" :size="14" />
                </button>
            </div>

            <div class="ux-cat-grid mt-4">
                @foreach ($categories as $cat)
                    <button type="button"
                            data-cat="{{ $cat['slug'] }}"
                            @if ($cat['extra']) data-cat-extra hidden @endif
                            data-label="{{ $cat['label'] }}"
                            data-title="{{ $cat['title'] }}"
                            data-count="{{ $cat['count'] }}"
                            aria-pressed="{{ !empty($cat['active']) ? 'true' : 'false' }}"
                            class="ux-cat-tile">
                        <span class="ux-cat-icon"><x-icon :name="$cat['icon']" :size="17" /></span>
                        <span class="ux-cat-name">{{ $cat['label'] }}</span>
                        <span class="ux-cat-count">{{ $cat['sub'] }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- Specialties bar --}}
        <div class="mt-6 flex flex-wrap items-center gap-3">
            <span class="shrink-0 text-[11px] font-bold uppercase tracking-[.06em] text-muted">Specialties:</span>
            <div class="flex min-w-0 flex-wrap gap-2" role="group" aria-label="Specialties">
                <button type="button" data-spec="all" aria-pressed="true"
                        class="h-9 shrink-0 whitespace-nowrap rounded-full bg-white px-4 text-[12px] font-semibold text-ink shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md aria-pressed:bg-wine-dark aria-pressed:text-white">
                    <span data-spec-all>All Photography (218)</span>
                </button>
                @foreach ($specialties as $spec)
                    <button type="button" data-spec="{{ $spec['slug'] }}" data-spec-only="{{ $spec['category'] }}" aria-pressed="false"
                            class="h-9 shrink-0 whitespace-nowrap rounded-full bg-white px-4 text-[12px] font-semibold text-ink shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md aria-pressed:bg-wine-dark aria-pressed:text-white">
                        {{ $spec['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Results toolbar --}}
        <div id="vendor-results" class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-xl bg-white px-4 py-3.5 shadow-sm">
            <h2 data-result-title class="font-serif text-[18px] font-semibold text-wine-dark">218 Photography Vendors</h2>
            <span class="hidden h-5 w-px bg-line sm:block"></span>

            <div class="flex flex-wrap items-center gap-2" data-chips hidden></div>

            <div class="ml-auto flex flex-wrap items-center gap-2.5">
                <button type="button" data-rating-filter aria-pressed="false" class="ux-quick-pill" title="Show vendors rated 4.8 or higher">
                    <x-icon name="star" :size="12" class="fill-current text-[#d29b1f]" />
                    4.8+ Rated
                </button>

                <label class="flex items-center gap-2 text-[12px] text-muted">
                    <span class="hidden sm:inline">Sort:</span>
                    <span class="relative">
                        <select data-sort aria-label="Sort vendors"
                                class="h-9 cursor-pointer appearance-none rounded-lg bg-[#f3efe9] pl-3 pr-8 text-[12px] font-semibold text-ink outline-none transition hover:bg-[#ebe4db] focus:ring-[3px] focus:ring-wine/15">
                            <option value="recommended">Recommended</option>
                            <option value="price-asc">Price: Low to High</option>
                            <option value="price-desc">Price: High to Low</option>
                            <option value="rating">Highest Rated</option>
                        </select>
                        <x-icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                    </span>
                </label>

                <div class="flex gap-0.5 rounded-lg bg-[#f3efe9] p-0.5" role="group" aria-label="View layout">
                    <button type="button" data-view="grid" aria-pressed="true" aria-label="Grid view"
                            class="inline-flex size-8 items-center justify-center rounded-md text-muted transition aria-pressed:bg-white aria-pressed:text-wine-dark aria-pressed:shadow-sm">
                        <x-icon name="layout-grid" :size="15" />
                    </button>
                    <button type="button" data-view="list" aria-pressed="false" aria-label="List view"
                            class="inline-flex size-8 items-center justify-center rounded-md text-muted transition aria-pressed:bg-white aria-pressed:text-wine-dark aria-pressed:shadow-sm">
                        <x-icon name="list" :size="15" />
                    </button>
                </div>
            </div>
        </div>

        {{-- Vendor cards grid --}}
        <div data-grid data-view="grid"
             class="group/grid mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 sm:data-[view=list]:grid-cols-1 lg:data-[view=list]:grid-cols-1">
            @foreach ($vendors as $vendor)
                <article data-card
                         data-price="{{ $vendor['price'] }}"
                         data-rating="{{ $vendor['rating'] }}"
                         data-reviews="{{ $vendor['reviews'] }}"
                         data-name="{{ $vendor['name'] }}"
                         data-location="{{ $vendor['location'] }}"
                         data-regions="{{ $vendor['regions'] }}"
                         data-specs="{{ $vendor['specs'] }}"
                         data-available="{{ $vendor['available'] ? 'true' : 'false' }}"
                         data-desc="{{ $vendor['desc'] }}"
                         data-tags="{{ implode(',', $vendor['tags']) }}"
                         class="group/card flex flex-col overflow-hidden rounded-2xl bg-white shadow-[0_10px_30px_rgba(92,19,46,.07),0_1px_3px_rgba(92,19,46,.05)]
                                transition duration-300 hover:-translate-y-1 hover:shadow-[0_18px_44px_rgba(92,19,46,.14),0_1px_3px_rgba(92,19,46,.06)]
                                group-data-[view=list]/grid:sm:flex-row">
                    <div class="group relative h-[190px] shrink-0 overflow-hidden group-data-[view=list]/grid:sm:h-auto group-data-[view=list]/grid:sm:w-[270px]"
                         style="background: {{ $vendor['gradient'] }}">
                        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                            <img src="{{ asset($vendor['image']) }}" alt="" loading="lazy"
                                 class="size-full object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                                 onerror="this.parentElement.remove()">
                        </div>
                        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-white to-transparent group-data-[view=list]/grid:sm:hidden"></div>

                        @if ($vendor['badge'])
                            <div class="absolute left-3 top-3 flex flex-wrap items-center gap-1.5">
                                @if ($vendor['badge']['type'] === 'top')
                                    <span class="rounded-full bg-ink/55 px-2.5 py-1 text-[10px] font-bold uppercase tracking-[.05em] text-white backdrop-blur-sm">
                                        {{ $vendor['badge']['label'] }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#d99a2b] px-2.5 py-1 text-[10px] font-bold text-white shadow-sm">
                                        <x-icon name="clock" :size="11" />
                                        {{ $vendor['badge']['label'] }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        <button type="button" data-save aria-pressed="false" aria-label="Save {{ $vendor['name'] }}"
                                class="group absolute right-3 top-3 inline-flex size-9 items-center justify-center rounded-full bg-white/95 text-wine shadow-sm transition duration-200 hover:scale-110 hover:shadow-md aria-pressed:bg-wine aria-pressed:text-white">
                            <x-icon name="heart" :size="15" class="group-aria-pressed:fill-current" />
                        </button>

                        <div class="absolute bottom-3 right-3 rounded-xl bg-white px-3 py-1.5 text-right shadow-md group-data-[view=list]/grid:sm:bottom-3">
                            <span class="block text-[10px] text-muted">Starting from</span>
                            <strong class="block font-serif text-[17px] font-bold leading-tight text-wine-dark">LKR {{ number_format($vendor['price']) }}</strong>
                        </div>
                    </div>

                    <div class="flex min-w-0 flex-1 flex-col p-5 pt-4">
                        <div class="flex items-center justify-between gap-2 text-[11.5px] text-muted">
                            <span class="inline-flex min-w-0 items-center gap-1.5">
                                <x-icon name="map-pin" :size="13" class="shrink-0 text-gold-ink" />
                                <span class="truncate">{{ $vendor['location'] }}</span>
                            </span>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-md bg-gold-bg/60 px-2 py-1 text-[11.5px] font-bold text-ink">
                                <x-icon name="star" :size="12" class="fill-current text-[#d29b1f]" />
                                {{ $vendor['rating'] }} <span class="font-medium text-muted">({{ $vendor['reviews'] }})</span>
                            </span>
                        </div>

                        <h3 class="mt-2.5 font-serif text-[18px] font-semibold leading-[1.25] text-wine-dark">{{ $vendor['name'] }}</h3>
                        <p class="mt-1.5 line-clamp-2 text-[12.5px] leading-[1.55] text-muted">{{ $vendor['desc'] }}</p>

                        <ul class="mb-4 mt-3.5 flex flex-wrap gap-1.5">
                            @foreach ($vendor['tags'] as $tag)
                                <li class="rounded-md bg-[#f3efe9] px-2.5 py-1 text-[10.5px] font-medium text-[#5b4a4f]">{{ $tag }}</li>
                            @endforeach
                        </ul>

                        <div class="mt-auto flex items-center justify-between gap-3 border-t border-line pt-3.5">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-[12px] font-semibold text-muted transition hover:text-wine-dark">
                                <input type="checkbox"
                                       data-compare="{{ $vendor['id'] }}"
                                       data-name="{{ $vendor['name'] }}"
                                       data-bg="{{ $vendor['gradient'] }}"
                                       class="peer sr-only">
                                <span class="inline-flex size-4 items-center justify-center rounded-[4px] border-[1.5px] border-[#b9aaa7] bg-white text-white transition peer-checked:border-wine-dark peer-checked:bg-wine-dark peer-focus-visible:ring-[3px] peer-focus-visible:ring-wine/25 [&_svg]:opacity-0 peer-checked:[&_svg]:opacity-100">
                                    <x-icon name="check" :size="11" />
                                </span>
                                Compare
                            </label>
                            <button type="button" data-view-vendor class="ux-card-cta {{ $vendor['primaryCta'] ? 'ux-card-cta--primary' : '' }}">
                                View Packages
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Empty state --}}
        <div data-empty-state hidden class="ux-empty">
            <h3 class="font-serif text-[20px] font-semibold text-wine-dark">No vendors match your filters</h3>
            <p class="mt-1.5 text-[13px] text-muted">Try widening your budget, selecting All Sri Lanka, or clearing your search keywords.</p>
            <button type="button" data-reset-all
                    class="mt-4 inline-flex h-10 items-center rounded-full bg-wine-dark px-5 text-[12.5px] font-semibold text-white transition hover:bg-wine">
                Reset all filters
            </button>
        </div>

        {{-- Pagination --}}
        <div class="mt-8 flex flex-wrap items-center justify-between gap-3 text-[12px] text-muted">
            <p>Showing <strong data-shown-count class="text-ink">1 - 6</strong> of <strong data-total class="text-ink">218</strong> Verified <span data-total-noun>Photography</span> Partners</p>
            <nav aria-label="Pagination" class="flex items-center gap-1.5" data-pager>
                <button type="button" data-prev disabled aria-label="Previous page"
                        class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-muted shadow-sm disabled:opacity-40">
                    <x-icon name="chevron-left" :size="14" />
                </button>
                <button type="button" data-page="1" aria-pressed="true"
                        class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-[12px] font-semibold text-ink shadow-sm transition hover:-translate-y-0.5 hover:shadow-md aria-pressed:bg-wine-dark aria-pressed:text-white">1</button>
                <button type="button" data-page="2" aria-pressed="false"
                        class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-[12px] font-semibold text-ink shadow-sm transition hover:-translate-y-0.5 hover:shadow-md aria-pressed:bg-wine-dark aria-pressed:text-white">2</button>
                <button type="button" data-page="3" aria-pressed="false"
                        class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-[12px] font-semibold text-ink shadow-sm transition hover:-translate-y-0.5 hover:shadow-md aria-pressed:bg-wine-dark aria-pressed:text-white">3</button>
                <span class="px-1 text-muted">&hellip;</span>
                <button type="button" data-page="22" aria-pressed="false"
                        class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-[12px] font-semibold text-ink shadow-sm transition hover:-translate-y-0.5 hover:shadow-md aria-pressed:bg-wine-dark aria-pressed:text-white">22</button>
                <button type="button" data-next aria-label="Next page"
                        class="inline-flex size-8 items-center justify-center rounded-lg bg-white text-ink shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <x-icon name="chevron-right" :size="14" />
                </button>
            </nav>
        </div>
    </div>

    {{-- Floating Compare Tray --}}
    <div data-compare-tray data-noun="Vendors" hidden role="region" aria-label="Compare selection"
         class="fixed inset-x-3 bottom-4 z-30 mx-auto flex max-w-[640px] items-center gap-3 rounded-2xl bg-white px-4 py-3
                shadow-[0_16px_44px_rgba(92,19,46,.22),0_1px_3px_rgba(92,19,46,.1)]">
        <div data-tray-avatars class="flex shrink-0 -space-x-2"></div>
        <div class="min-w-0 flex-1 leading-tight">
            <div class="flex min-w-0 items-center gap-2">
                <strong data-tray-title class="min-w-0 truncate font-serif text-[14px] font-semibold text-wine-dark"></strong>
                <span data-tray-count class="hidden rounded-full bg-gold-bg px-2 py-0.5 text-[10px] font-bold text-gold-ink sm:inline"></span>
            </div>
            <p data-tray-names class="mt-0.5 truncate text-[11px] font-medium text-muted"></p>
        </div>
        <button type="button" data-tray-clear class="hidden whitespace-nowrap text-[12px] font-medium text-muted transition hover:text-wine sm:block">Clear</button>
        <button type="button" data-tray-go
                class="inline-flex h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded-lg bg-wine-dark px-4 text-[12px] font-semibold text-white transition duration-200
                       hover:bg-wine hover:shadow-md hover:shadow-wine/30 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:shadow-none">
            <x-icon name="scale" :size="13" />
            <span>Compare (<span data-tray-n>0</span>/4)</span>
        </button>
    </div>
</div>
@endsection

@section('modals')
    {{-- Compare Side-by-Side Modal --}}
    <div data-compare-modal hidden class="ux-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="compare-modal-title">
        <div class="ux-modal">
            <div class="flex items-center justify-between gap-3 border-b border-line pb-3">
                <div>
                    <h3 id="compare-modal-title" class="font-serif text-[21px] font-bold text-wine-dark">Compare Vendors Side-by-Side</h3>
                    <p class="text-[12px] text-muted">Review pricing, ratings, coverage, and specialties at a glance.</p>
                </div>
                <button type="button" data-modal-close aria-label="Close comparison" class="ux-modal-close ux-modal-close--static">
                    <x-icon name="x" :size="16" />
                </button>
            </div>
            <div data-compare-body class="mt-4"></div>
        </div>
    </div>

    {{-- Vendor Quick-View Packages Modal --}}
    <div data-preview-modal hidden class="ux-modal-backdrop" role="dialog" aria-modal="true" aria-label="Vendor packages preview">
        <div class="ux-modal ux-modal--narrow relative">
            <button type="button" data-modal-close aria-label="Close preview" class="ux-modal-close">
                <x-icon name="x" :size="16" />
            </button>
            <div data-preview-body class="pr-6"></div>
        </div>
    </div>

    {{-- Toast feedback --}}
    <div data-toast role="status" aria-live="polite" class="ux-toast"></div>
@endsection
