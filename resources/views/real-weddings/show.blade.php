@extends('layouts.app')

@section('title', "Ashan & Thilini's Royal Kandyan Poruwa — Real Weddings | WeddingSphere")

@push('styles')
<style>
    @media print {
        header, footer, .rw-no-print { display: none !important; }
        body { background: #fff !important; }
    }
    @keyframes rwToastIn {
        from { transform: translateY(16px) scale(0.96); opacity: 0; }
        to { transform: translateY(0) scale(1); opacity: 1; }
    }
    .rw-toast { animation: rwToastIn .22s ease-out forwards; }
</style>
@endpush

@section('content')
@php
    $highlights = [
        ['icon' => 'sparkles', 'label' => 'Aesthetic', 'value' => 'Kandyan & Highland'],
        ['icon' => 'wallet', 'label' => 'Total Investment', 'value' => 'LKR 3,420,000'],
        ['icon' => 'users', 'label' => 'Guest Count', 'value' => '260 Pax'],
        ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Nuwara Eliya'],
        ['icon' => 'calendar', 'label' => 'Season', 'value' => 'December Dry-Cool'],
    ];

    $galleryRight = [
        [
            'img' => 'images/vendors/bridal-makeup-jewellery.jpg',
            'title' => 'Heirloom 7-Piece Gold',
            'credit' => 'Studio Purna Bridal',
        ],
        [
            'img' => 'images/vendors/photo-tea-highlands.jpg',
            'title' => 'Highland Mist Portraits',
            'credit' => 'Golden Moments Cinema',
        ],
        [
            'img' => 'images/vendors/wedding-cake-luxury.jpg',
            'title' => '5-Tier Ceylon Spiced Cake',
            'credit' => 'Royal Confectionery Kandy',
        ],
        [
            'img' => 'images/vendors/venue-grand-ballroom.jpg',
            'title' => 'Heritance Grand Ballroom',
            'credit' => 'Brass Lamps & Fine Dining',
        ],
    ];

    $budgetSegments = [
        ['label' => 'Venue (45.6%)', 'pct' => 45.6, 'color' => 'bg-wine-dark'],
        ['label' => 'Photography (14%)', 'pct' => 14.0, 'color' => 'bg-[#a46a7d]'],
        ['label' => 'Poruwa Decor (12.9%)', 'pct' => 12.9, 'color' => 'bg-[#c99b3b]'],
        ['label' => 'Bridal & MUA (9.4%)', 'pct' => 9.4, 'color' => 'bg-[#d9b39c]'],
        ['label' => 'Bera & Troupe (7%)', 'pct' => 7.0, 'color' => 'bg-[#4f8660]'],
        ['label' => 'Cakes (3.8%)', 'pct' => 3.8, 'color' => 'bg-[#b35c6b]'],
        ['label' => 'Nekath & Buffer (7.3%)', 'pct' => 7.3, 'color' => 'bg-[#d6c8c4]'],
    ];

    $budgetItems = [
        [
            'icon' => 'building',
            'iconTone' => 'bg-[#f8e7ec] text-wine',
            'pct' => '45.6%',
            'badgeTone' => 'gray',
            'title' => 'Venue & Banqueting',
            'amount' => 'LKR 1,560,000',
            'desc' => '260 attendees at LKR 6,000 net per head. Includes morning welcome high tea, 7-course buffet, and heated hall till midnight.',
        ],
        [
            'icon' => 'camera',
            'iconTone' => 'bg-[#f5e6e8] text-[#8a3a55]',
            'pct' => '14.0%',
            'badgeTone' => 'gray',
            'title' => 'Photography & Drone',
            'amount' => 'LKR 480,000',
            'desc' => '2-day Poruwa and mist portrait shoots, 3 primary shooters, drone cinematography, and two leatherbound keepsake albums.',
        ],
        [
            'icon' => 'flower',
            'iconTone' => 'bg-[#fdebc9] text-[#8a6410]',
            'pct' => '12.9%',
            'badgeTone' => 'gold',
            'title' => 'Poruwa & Floral Architecture',
            'amount' => 'LKR 440,000',
            'desc' => 'Hand-carved reclaimed timber Poruwa, 800+ fresh white local lotus stalks, suspended jasmine curtains, and table runners.',
        ],
        [
            'icon' => 'sparkles',
            'iconTone' => 'bg-[#fbeee4] text-[#8a5a1d]',
            'pct' => '9.4%',
            'badgeTone' => 'gold',
            'title' => 'Bridal Kandyan Attire & MUA',
            'amount' => 'LKR 320,000',
            'desc' => 'Full Kandyan Osariya styling, rental of authentic 7-strand heirloom gold jewelry, groom’s Mul Anduma, and mother-of-bride styling.',
        ],
        [
            'icon' => 'music',
            'iconTone' => 'bg-[#e0efe2] text-[#2f7544]',
            'pct' => '7.0%',
            'badgeTone' => 'green',
            'title' => 'Magul Bera & Troupe',
            'amount' => 'LKR 240,000',
            'desc' => 'Traditional 8-member Kandyan percussion ensemble, Jayamangala Gatha choir girls, and acoustic live violin duo during dining.',
        ],
        [
            'icon' => 'cake',
            'iconTone' => 'bg-[#fae6e6] text-[#9c2b2e]',
            'pct' => '3.8%',
            'badgeTone' => 'red',
            'title' => 'Cakes & Sweetmeats Table',
            'amount' => 'LKR 130,000',
            'desc' => 'Tiered spiced fruit cake, 260 individually packaged cake structures with custom seal, plus Kavum, Kokis, and Aluwa sweetmeat buffet.',
        ],
    ];

    $vendorCollective = [
        [
            'img' => 'images/vendors/photo-tea-highlands.jpg',
            'name' => 'Golden Moments Photography',
            'role' => 'Photography & Drone Cinema',
            'rating' => '4.92',
            'reviews' => '128 verified reviews',
            'cost' => 'LKR 480,000',
            'quote' => '“Captured 14 hours across Poruwa and highland mist portrait sessions. Delivered 4K teaser in 10 days and complete master cut within 4 weeks.”',
            'chips' => ['4K Aerial Cinema', 'Same-Day Edit', 'Nuwara Eliya Based'],
            'linkLabel' => 'View Profile',
            'linkUrl' => route('vendors.explore', ['category' => 'photography']),
            'ctaLabel' => 'Inquire for My Date',
            'ctaTone' => 'primary',
        ],
        [
            'img' => 'images/vendors/venue-heritage-courtyard.jpg',
            'name' => 'Heritance Tea Factory',
            'role' => 'Luxury Heritage Mountain Resort',
            'rating' => '4.96',
            'reviews' => '210 verified reviews',
            'cost' => 'LKR 1,560,000',
            'quote' => '“Highland tea estate ballroom & manicured lawn for the morning Poruwa ceremony. Temperature-controlled hall accommodating 300 seated banquet seats.”',
            'chips' => ['Heated Ballroom', 'Lawn Poruwa', 'Bridal Suite Included'],
            'linkLabel' => 'View Venue Details',
            'linkUrl' => route('vendors.explore', ['category' => 'wedding-halls']),
            'ctaLabel' => 'Check Dec 18 Availability',
            'ctaTone' => 'gold',
        ],
        [
            'img' => 'images/vendors/floral-poruwa-decor.jpg',
            'name' => 'Mayura Botanical Floral Architects',
            'role' => 'Poruwa, Mandap & Floral Design',
            'rating' => '4.89',
            'reviews' => '94 verified reviews',
            'cost' => 'LKR 440,000',
            'quote' => '“Hand-crafted timber poruwa framed with local lotus buds, coconut flowers (Pun Kalas), and white jasmine. Fully eco-conscious zero-foam setup.”',
            'chips' => ['Sustainable Foam-Free', 'Carved Poruwa Roster', 'Brass Pahana'],
            'linkLabel' => 'View Floral Portfolio',
            'linkUrl' => route('vendors.explore', ['category' => 'floral-decorations']),
            'ctaLabel' => 'Inquire',
            'ctaTone' => 'primary',
        ],
        [
            'img' => 'images/vendors/bridal-makeup-jewellery.jpg',
            'name' => 'Studio Purna Bridal',
            'role' => 'Bridal Osariya & Mul Anduma Dressing',
            'rating' => '4.97',
            'reviews' => '185 verified reviews',
            'cost' => 'LKR 320,000',
            'quote' => '“Authentic ceremonial dressing and royal jewelry preservation. Complete wedding-day dressing assistance on-site in Nuwara Eliya with 4 attendants.”',
            'chips' => ['Heirloom Agasti Mala', 'Groom Mul Anduma', 'On-Location Team'],
            'linkLabel' => 'View Bridal Packages',
            'linkUrl' => route('vendors.explore', ['category' => 'bridal-dressing']),
            'ctaLabel' => 'Book Consultation',
            'ctaTone' => 'primary',
        ],
    ];
@endphp

<div class="ws-container py-6 sm:py-8 space-y-8 sm:space-y-10">

    {{-- Sub-breadcrumb strip --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/70 pb-3 text-[11px] text-muted">
        <p class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1 hover:text-wine">
                <x-ws.icon name="house" :size="12" /> Home
            </a>
            <x-ws.icon name="chevron-right" :size="11" class="text-muted-2" />
            <span>Real Weddings</span>
            <x-ws.icon name="chevron-right" :size="11" class="text-muted-2" />
            <span class="font-semibold text-wine-dark">Ashan &amp; Thilini — Nuwara Eliya</span>
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <x-ws.badge tone="gold" icon="sparkles" class="normal-case">22 Specialist Categories</x-ws.badge>
            <span class="inline-flex items-center gap-1 text-[10.5px] font-medium text-[#2f7544]">
                <span class="size-1.5 rounded-full bg-[#2f9e5b]"></span>
                Sri Lanka Islandwide Coverage
            </span>
        </div>
    </div>

    {{-- Hero Heading & Actions --}}
    <section class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-3xl">
            <x-ws.badge tone="gold" icon="circle-check" class="tracking-[.06em]">Verified Real Wedding Breakdown</x-ws.badge>
            <h1 class="mt-3 font-serif text-[32px] font-semibold leading-[1.12] tracking-tight text-wine-dark sm:text-[42px] lg:text-[46px]">
                Ashan &amp; Thilini’s Royal Kandyan Poruwa &amp; Mist-Covered Reception
            </h1>
            <p class="mt-3 max-w-2xl text-[13.5px] leading-relaxed text-muted sm:text-[14.5px]">
                Explore the authentic visual moodboard, verified vendor collective, and exact budget allocation of this LKR 3.42M celebration at Heritance Tea Factory.
            </p>
        </div>

        <div class="rw-no-print flex flex-wrap gap-2.5 lg:max-w-[340px] lg:justify-end">
            <button type="button" data-rw-save
                    class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 py-2 text-[12px] font-semibold text-ink shadow-2xs transition hover:border-wine/30 hover:text-wine cursor-pointer">
                <x-ws.icon name="heart" :size="14" />
                <span>Save to Wishlist</span>
            </button>
            <button type="button" data-rw-share
                    class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 py-2 text-[12px] font-semibold text-ink shadow-2xs transition hover:border-wine/30 hover:text-wine cursor-pointer">
                <x-ws.icon name="share" :size="14" />
                <span>Share</span>
            </button>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-wine-dark px-4 py-2 text-[12px] font-semibold text-white shadow-sm transition hover:bg-wine-hover cursor-pointer">
                <x-ws.icon name="download" :size="14" />
                <span>Download Cost Spec</span>
            </button>
        </div>
    </section>

    {{-- 5 Quick Spec Chips --}}
    <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($highlights as $h)
            <div class="flex items-center gap-3 rounded-xl border border-line/80 bg-white px-3.5 py-3 shadow-2xs">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#fbf0e7] text-[#8a6410]">
                    <x-ws.icon :name="$h['icon']" :size="16" />
                </span>
                <div class="min-w-0">
                    <p class="text-[10px] font-medium text-muted">{{ $h['label'] }}</p>
                    <p class="truncate text-[12.5px] font-bold text-ink">{{ $h['value'] }}</p>
                </div>
            </div>
        @endforeach
    </section>

    {{-- Visual Moodboard Mosaic --}}
    <section class="grid gap-3.5 lg:grid-cols-[1.5fr_1fr]">
        {{-- Large Featured Photo --}}
        <figure class="group relative min-h-[340px] overflow-hidden rounded-2xl bg-gradient-to-br from-[#6e3447] to-[#3b1220] shadow-sm sm:min-h-[430px]">
            <img src="{{ asset('images/vendors/photo-kandyan-poruwa.jpg') }}"
                 alt="The Auspicious Morning Poruwa Ritual"
                 class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#1f0d14]/85 via-[#1f0d14]/15 to-transparent"></div>
            <figcaption class="absolute inset-x-5 bottom-5 text-white sm:inset-x-6 sm:bottom-6">
                <p class="text-[9.5px] font-bold uppercase tracking-[.12em] text-[#f6d98a]">The Sacred Poruwa</p>
                <h2 class="mt-1 font-serif text-[22px] font-semibold leading-snug sm:text-[26px]">
                    The Auspicious Morning Poruwa Ritual
                </h2>
                <p class="mt-1 max-w-lg text-[11.5px] leading-relaxed text-white/85">
                    Carved teak wood backdrop layered with aromatic white jasmine, coconut flower pots (Pun Kalas), and Ceylon lotus buds facing the mountain ridge.
                </p>
            </figcaption>
        </figure>

        {{-- 2x2 Right Photo Grid --}}
        <div class="grid grid-cols-2 gap-3.5">
            @foreach ($galleryRight as $photo)
                <figure class="group relative aspect-[4/3] overflow-hidden rounded-2xl bg-gradient-to-br from-[#8a6a4a] to-[#3d2a1c] shadow-sm lg:aspect-auto">
                    <img src="{{ asset($photo['img']) }}"
                         alt="{{ $photo['title'] }}"
                         class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#1f0d14]/80 via-[#1f0d14]/15 to-transparent"></div>
                    <figcaption class="absolute inset-x-3 bottom-3 text-white">
                        <p class="text-[11.5px] font-bold leading-tight">{{ $photo['title'] }}</p>
                        <p class="mt-0.5 text-[10px] text-white/80">{{ $photo['credit'] }}</p>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </section>

    {{-- Financial Breakdown / Budget Architecture --}}
    <x-ws.card class="p-5 sm:p-8 space-y-6">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-start">
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-gold-ink">Financial Breakdown</p>
                <h2 class="mt-1 font-serif text-[26px] font-semibold leading-tight text-wine-dark sm:text-[30px]">
                    The LKR 3.42M Budget Architecture
                </h2>
                <p class="mt-1 text-[12px] text-muted">
                    Itemized line-item expenditures verified with vendor invoices for 260 hosted attendees.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2.5">
                <div class="rounded-xl border border-line/80 bg-[#fbf3f1] px-4 py-2.5 text-center">
                    <p class="text-[9.5px] font-semibold uppercase tracking-[.06em] text-muted">Spend Per Guest</p>
                    <p class="font-serif text-[19px] font-semibold text-wine-dark">LKR 13,153</p>
                </div>
                <div class="rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-2.5 text-center">
                    <p class="text-[9.5px] font-semibold uppercase tracking-[.06em] text-[#2f7544]">Budget Accuracy</p>
                    <p class="font-serif text-[19px] font-semibold text-[#1f5a2c]">98.4% On Plan</p>
                </div>
            </div>
        </div>

        {{-- Stacked Utilization Bar --}}
        <div>
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                <span class="font-semibold text-ink">Budget Utilization Spectrum</span>
                <span class="text-muted">100% of LKR 3,420,000 Allocated</span>
            </div>
            <div class="flex h-3 w-full overflow-hidden rounded-full bg-[#f1e4e1]">
                @foreach ($budgetSegments as $seg)
                    <div class="{{ $seg['color'] }} h-full" style="width: {{ $seg['pct'] }}%" title="{{ $seg['label'] }}"></div>
                @endforeach
            </div>
            <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-[10.5px] text-muted">
                @foreach ($budgetSegments as $seg)
                    <li class="inline-flex items-center gap-1.5">
                        <span class="size-2 rounded-full {{ $seg['color'] }}"></span>
                        <span>{{ $seg['label'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- 6 Category Cards --}}
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($budgetItems as $item)
                <div class="flex flex-col rounded-xl border border-line/70 bg-[#fffaf9] p-4 transition hover:border-wine/25 hover:shadow-xs">
                    <div class="flex items-start justify-between gap-2">
                        <span class="flex size-9 items-center justify-center rounded-lg {{ $item['iconTone'] }}">
                            <x-ws.icon :name="$item['icon']" :size="16" />
                        </span>
                        <x-ws.badge :tone="$item['badgeTone']" class="normal-case">{{ $item['pct'] }}</x-ws.badge>
                    </div>
                    <h3 class="mt-3 text-[13.5px] font-bold text-ink">{{ $item['title'] }}</h3>
                    <p class="mt-0.5 font-serif text-[18px] font-semibold text-wine-dark">{{ $item['amount'] }}</p>
                    <p class="mt-2 text-[11px] leading-relaxed text-muted">{{ $item['desc'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Contingency Footer Row --}}
        <div class="flex flex-col justify-between gap-3 rounded-xl border border-line/70 bg-[#fbf3f1] px-4 py-3.5 sm:flex-row sm:items-center">
            <div class="flex items-start gap-2.5">
                <span class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full bg-[#fdebc9] text-[#8a6410]">
                    <x-ws.icon name="shield-check" :size="14" />
                </span>
                <div>
                    <p class="text-[12px] font-bold text-ink">Nekath Astrological Coordination &amp; Operational Contingency</p>
                    <p class="text-[11px] text-muted">Auspicious timing verification by temple guru, outdoor tent rain canopy contingency, and service tipping pool.</p>
                </div>
            </div>
            <div class="shrink-0 sm:text-right">
                <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Allocated Buffer (7.3%)</p>
                <p class="font-serif text-[17px] font-semibold text-wine-dark">LKR 250,000</p>
            </div>
        </div>
    </x-ws.card>

    {{-- The Verified Vendor Collective --}}
    <section class="space-y-4">
        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-gold-ink">Curated Roster</p>
                <h2 class="mt-0.5 font-serif text-[26px] font-semibold text-wine-dark sm:text-[30px]">The Verified Vendor Collective</h2>
                <p class="text-[12px] text-muted">Book the exact artistic team responsible for executing this celebration.</p>
            </div>
            <p class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#2f7544]">
                <span class="size-1.5 rounded-full bg-[#2f9e5b]"></span>
                All 4 vendors actively taking 2025/2026 bookings
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($vendorCollective as $v)
                <x-ws.card class="flex flex-col gap-3.5 p-5" hover>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <img src="{{ asset($v['img']) }}" alt="{{ $v['name'] }}"
                                 class="size-14 shrink-0 rounded-xl object-cover ring-1 ring-line">
                            <div class="min-w-0">
                                <h3 class="flex items-center gap-1.5 truncate text-[14px] font-bold text-ink">
                                    <span class="truncate">{{ $v['name'] }}</span>
                                    <x-ws.icon name="badge-check" :size="14" class="shrink-0 text-[#c08628]" />
                                </h3>
                                <p class="truncate text-[11px] text-muted">{{ $v['role'] }}</p>
                                <p class="mt-0.5 inline-flex items-center gap-1 text-[10.5px] font-semibold text-ink">
                                    <x-ws.icon name="star" :size="11" class="fill-[#e0a030] text-[#e0a030]" />
                                    {{ $v['rating'] }}
                                    <span class="font-normal text-muted">({{ $v['reviews'] }})</span>
                                </p>
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-[9.5px] font-medium text-muted">In this wedding</p>
                            <p class="font-serif text-[16px] font-semibold text-wine-dark">{{ $v['cost'] }}</p>
                        </div>
                    </div>

                    <p class="text-[11.5px] italic leading-relaxed text-muted">{{ $v['quote'] }}</p>

                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($v['chips'] as $chip)
                            <span class="rounded-full border border-line/80 bg-[#fbf3f1] px-2.5 py-0.5 text-[10px] font-medium text-[#4a3a3f]">{{ $chip }}</span>
                        @endforeach
                    </div>

                    <div class="rw-no-print mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-line/60 pt-3">
                        <a href="{{ $v['linkUrl'] }}" class="inline-flex items-center gap-1 text-[11.5px] font-semibold text-wine hover:underline">
                            {{ $v['linkLabel'] }}
                            <x-ws.icon name="chevron-right" :size="13" />
                        </a>
                        <div class="flex items-center gap-2">
                            <button type="button" data-rw-save
                                    class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-wine/30 hover:text-wine cursor-pointer"
                                    aria-label="Save {{ $v['name'] }}">
                                <x-ws.icon name="heart" :size="13" />
                            </button>
                            <a href="{{ route('real-weddings.customizer') }}"
                               class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-[11px] font-semibold transition {{ $v['ctaTone'] === 'gold' ? 'bg-[#8a6410] text-white hover:bg-[#704f0b]' : 'bg-wine-dark text-white hover:bg-wine-hover' }}">
                                {{ $v['ctaLabel'] }}
                            </a>
                        </div>
                    </div>
                </x-ws.card>
            @endforeach
        </div>
    </section>

    {{-- Couple's First-Hand Insight --}}
    <section class="rounded-2xl border border-[#edd5c3] bg-gradient-to-br from-[#fffaf5] via-[#fdf3e7] to-[#f8ead7] p-6 sm:p-8">
        <div class="flex items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#e8c27a] text-wine-dark">
                <x-ws.icon name="quote" :size="18" />
            </span>
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Couple’s First-Hand Insight</p>
                <h2 class="font-serif text-[20px] font-semibold text-wine-dark sm:text-[22px]">Advice from Ashan &amp; Thilini</h2>
            </div>
        </div>

        <blockquote class="mt-4 font-serif text-[18px] italic leading-relaxed text-ink sm:text-[21px]">
            “Because Nuwara Eliya weather shifts rapidly in December, having the morning Poruwa outdoors on the lawn and transitioning to the heated ballroom by 1:00 PM kept all our 260 guests comfortable. Booking Golden Moments and Mayura Florals as a familiar team saved us countless coordination hours!”
        </blockquote>

        <div class="mt-6 grid gap-4 border-t border-[#e5d0b8] pt-5 sm:grid-cols-3">
            <div class="flex gap-2.5">
                <x-ws.icon name="crown" :size="15" class="mt-0.5 shrink-0 text-[#8a6410]" />
                <div>
                    <p class="text-[11.5px] font-bold text-ink">Nekath Schedule</p>
                    <p class="mt-0.5 text-[11px] leading-relaxed text-muted">Auspicious Poruwa climb at 09:14 AM, tying of nuptial thread at 09:28 AM.</p>
                </div>
            </div>
            <div class="flex gap-2.5">
                <x-ws.icon name="sun" :size="15" class="mt-0.5 shrink-0 text-[#8a6410]" />
                <div>
                    <p class="text-[11.5px] font-bold text-ink">Climate Management</p>
                    <p class="mt-0.5 text-[11px] leading-relaxed text-muted">Highland temperatures 14°C – 19°C. Hotel indoor heaters kept banqueting cozy.</p>
                </div>
            </div>
            <div class="flex gap-2.5">
                <x-ws.icon name="truck" :size="15" class="mt-0.5 shrink-0 text-[#8a6410]" />
                <div>
                    <p class="text-[11.5px] font-bold text-ink">Logistics Note</p>
                    <p class="mt-0.5 text-[11px] leading-relaxed text-muted">Flower team arrived 18 hours prior from Kandy to protect fresh lotus freshness.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Bottom Dark Wine Blueprint CTA --}}
    <section class="rw-no-print relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#5d152f] via-[#4a1026] to-[#340a1a] px-6 py-8 text-white shadow-xl sm:px-10 sm:py-10">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
            <div class="max-w-xl">
                <p class="text-[9.5px] font-bold uppercase tracking-[.12em] text-[#f6d98a]">One-Click Wedding Blueprint</p>
                <h2 class="mt-2 font-serif text-[28px] font-semibold leading-tight sm:text-[34px]">
                    Love this Nuwara Eliya blueprint?
                </h2>
                <p class="mt-2 text-[12.5px] leading-relaxed text-white/80">
                    Duplicate Ashan &amp; Thilini’s exact cost breakdown, vendor matrix, and poruwa timeline into a customizable package tailored to your guest count and budget.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('real-weddings.customizer') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-[#f3d38b] px-5 py-3 text-[12.5px] font-bold text-[#3d1122] shadow-sm transition hover:bg-[#f8df9f]">
                    <x-ws.icon name="layers" :size="15" />
                    <span>Clone as Customizable Package</span>
                </a>
                <button type="button" data-rw-concierge
                        class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-5 py-3 text-[12.5px] font-semibold text-white transition hover:bg-white/20 cursor-pointer">
                    <span>Schedule Concierge Review</span>
                </button>
            </div>
        </div>
    </section>
</div>

<div id="rw-toast-host" class="pointer-events-none fixed bottom-5 right-5 z-50 flex flex-col gap-2"></div>
@endsection

@push('scripts')
<script>
(() => {
    const host = document.getElementById('rw-toast-host');
    function toast(msg) {
        if (!host) return;
        const el = document.createElement('div');
        el.className = 'rw-toast pointer-events-auto rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-2.5 text-[12px] font-semibold text-[#1f5a2c] shadow-lg';
        el.textContent = msg;
        host.appendChild(el);
        setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .25s'; setTimeout(() => el.remove(), 260); }, 2800);
    }

    document.querySelectorAll('[data-rw-save]').forEach(btn => {
        btn.addEventListener('click', () => toast('Preview UI: saved to your inspiration shortlist.'));
    });
    document.querySelectorAll('[data-rw-share]').forEach(btn => {
        btn.addEventListener('click', async () => {
            try { await navigator.clipboard.writeText(window.location.href); toast('Link copied to clipboard.'); }
            catch { toast('Share link ready in your address bar.'); }
        });
    });
    document.querySelectorAll('[data-rw-concierge]').forEach(btn => {
        btn.addEventListener('click', () => toast('Preview UI: concierge review scheduling will connect once enabled.'));
    });
})();
</script>
@endpush
