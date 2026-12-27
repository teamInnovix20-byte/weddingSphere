{{--
    WeddingSphere Landing Page (Member 1).
    Built with Tailwind CSS v4 + Blade using the shared layouts.app shell (header + footer)
    and Member 2's <x-vendor-search-form> component.
--}}
@extends('layouts.app')

@section('title', 'WeddingSphere - Your Dream Wedding, Beautifully Organised')

@section('content')
@php
    $categoryCounts ??= [];
    $countFor = fn (string $slug): int => (int) ($categoryCounts[\App\Models\Vendor::normalizeCategory($slug) ?? $slug] ?? 0);

    $specialties = [
        [
            'title' => 'Wedding Halls',
            'desc'  => 'Colonial ballrooms, beach resorts & heritage estates',
            'count' => $countFor('wedding-halls').' Available',
            'icon'  => 'building',
            'slug'  => 'wedding-halls',
        ],
        [
            'title' => 'Photography & Film',
            'desc'  => 'Editorial storytelling, drone shots & highlight films',
            'count' => $countFor('photography').' Available',
            'icon'  => 'camera',
            'slug'  => 'photography',
        ],
        [
            'title' => 'Poruwa & Rituals',
            'desc'  => 'Handcrafted wood poruwa sets, ashtaka & jayamangala',
            'count' => $countFor('poruwa-suppliers').' Available',
            'icon'  => 'flame',
            'slug'  => 'poruwa-suppliers',
        ],
        [
            'title' => 'Bridal Styling & MUA',
            'desc'  => 'Kandyan, Indian & Western couture dressing and jewelry',
            'count' => $countFor('makeup-artists').' Available',
            'icon'  => 'crown',
            'slug'  => 'makeup-artists',
        ],
        [
            'title' => 'Floral & Décor',
            'desc'  => 'Lotus chandeliers, entrance arches & table centerpieces',
            'count' => $countFor('floral-decorations').' Available',
            'icon'  => 'flower',
            'slug'  => 'floral-decorations',
        ],
        [
            'title' => 'Catering & Wedding Cakes',
            'desc'  => 'Multi-cuisine banquets, tier cakes & sweet tables',
            'count' => $countFor('catering').' Available',
            'icon'  => 'utensils',
            'slug'  => 'catering',
        ],
        [
            'title' => 'Live Bands & DJs',
            'desc'  => 'Acoustic quartets, papare bands & evening dance party sets',
            'count' => $countFor('music-bands').' Available',
            'icon'  => 'music',
            'slug'  => 'music-bands',
        ],
        [
            'title' => 'Luxury Wedding Cars',
            'desc'  => 'Vintage Rolls-Royces, Mercedes limousines & convertibles',
            'count' => $countFor('luxury-cars').' Available',
            'icon'  => 'car',
            'slug'  => 'luxury-cars',
        ],
    ];

    $ecosystem = [
        [
            'step'       => '01 • ORGANIZATION',
            'title'      => 'Plan & Schedule',
            'desc'       => 'Customizable step-by-step master checklists tailored to Sri Lankan cultural ceremonies, smart budget allocation in LKR, and real-time WhatsApp RSVP sync.',
            'icon'       => 'list-checks',
            'iconTone'   => 'bg-[#f8e7ec] text-wine',
            'footIcon'   => 'wallet',
            'footTitle'  => 'Budget Guard',
            'footSub'    => 'Forecast expenses & stay within your target',
        ],
        [
            'step'       => '02 • TRUST & TRANSPARENCY',
            'title'      => 'Discover & Connect',
            'desc'       => '100% verified portfolios with high-res galleries, authentic client testimonials, direct messaging, and transparent package costs without hidden charges.',
            'icon'       => 'shield-check',
            'iconTone'   => 'bg-gold-bg text-gold-ink',
            'footIcon'   => 'badge',
            'footTitle'  => 'Upfront Pricing',
            'footSub'    => 'Compare quotes directly without endless calls',
        ],
        [
            'step'       => '03 • COORDINATION',
            'title'      => 'Celebrate Seamlessly',
            'desc'       => 'Automated calendar blocking, digital contract execution, milestone payment escrow protection, and day-of minute-by-minute itinerary dispatch for coordinators.',
            'icon'       => 'sparkles',
            'iconTone'   => 'bg-success-bg text-success-ink',
            'footIcon'   => 'clock',
            'footTitle'  => 'Nekath Timing Sync',
            'footSub'    => 'Auspicious timestamps synced to vendor teams',
        ],
    ];

    $featuredVendors = [
        [
            'badge'    => 'Photography & Cinema',
            'name'     => 'Golden Moments Studio',
            'rating'   => '4.9',
            'reviews'  => '(98)',
            'location' => 'Colombo • Destination Availability',
            'price'    => 'LKR 180,000',
            'image'    => 'images/vendors/golden-moments.jpg',
            'gradient' => 'from-[#dfd0c2] via-[#b08976] to-[#6a3645]',
            'category' => 'photography',
            'icon'     => 'camera',
        ],
        [
            'badge'    => 'Luxury Ballroom & Lawn',
            'name'     => 'Lotus Grand Estate',
            'rating'   => '5.0',
            'reviews'  => '(142)',
            'location' => 'Kandy • Up to 500 Guests',
            'price'    => 'LKR 450,000',
            'image'    => 'images/vendors/lotus-grand.jpg',
            'gradient' => 'from-[#f0dfc8] via-[#b88b61] to-[#6f3a43]',
            'category' => 'venues',
            'icon'     => 'building',
        ],
        [
            'badge'    => 'Poruwa & Rituals',
            'name'     => 'Heritage Poruwa Masters',
            'rating'   => '4.9',
            'reviews'  => '(76)',
            'location' => 'Galle • Custom Woodcraft & Ritual Team',
            'price'    => 'LKR 120,000',
            'image'    => 'images/vendors/poruwa-masters.jpg',
            'gradient' => 'from-[#e9cfb2] via-[#a35a4b] to-[#5c132e]',
            'category' => 'decoration',
            'icon'     => 'flame',
        ],
    ];

    $howSteps = [
        [
            'num'   => '1',
            'title' => 'Create Your Event',
            'desc'  => 'Input your estimated wedding date, preferred province, guest target, and preliminary budget limits in LKR.',
        ],
        [
            'num'   => '2',
            'title' => 'Browse & Compare',
            'desc'  => 'Filter through vetted Sri Lankan professionals, inspect real ceremony portfolios, read verified reviews, and request itemized quotes.',
        ],
        [
            'num'   => '3',
            'title' => 'Book with Confidence',
            'desc'  => 'Lock in dates with digital agreements, automated calendar blocks, and transparent milestone payment schedules.',
        ],
        [
            'num'   => '4',
            'title' => 'Manage Guests & Timeline',
            'desc'  => 'Distribute digital invites, track RSVPs, assign table arrangements, and share your auspicious nekath run-sheet with all vendors.',
        ],
    ];
@endphp

{{-- ================================================================
     1. HERO SECTION
     ================================================================ --}}
<section class="pb-12 pt-8 sm:pb-16 sm:pt-10 lg:pt-10">
    <div class="ws-container grid items-center gap-10 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,.8fr)] lg:gap-12">

        {{-- Left: headline & portal entry --}}
        <div class="min-w-0">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-bg px-3.5 py-1.5 text-[10.5px] font-semibold text-gold-ink shadow-xs">
                <x-icon name="badge" :size="12" /> 1,200+ Verified Sri Lankan Vendors &bull; 4.9/5 Couple Rating
            </span>

            <h1 class="mt-5 font-serif text-[34px] font-bold leading-[1.12] tracking-tight text-ink sm:text-[44px] lg:text-[48px]">
                Your Dream Wedding,
                <em class="mt-0.5 block font-semibold italic text-wine">Beautifully Organised.</em>
            </h1>

            <p class="mt-5 max-w-[600px] text-[14px] leading-[1.7] text-muted">
                Plan your perfect wedding, discover trusted island-wide vendors, manage bookings, and bring every
                sacred ritual and celebration together in one timeless canvas.
            </p>

            {{-- Portal Gateway Card (Couple / Vendor entry) --}}
            <div class="mt-7 max-w-[680px] rounded-2xl border border-line bg-white/95 p-5
                        shadow-[0_12px_32px_rgba(92,19,46,.08),0_1px_3px_rgba(92,19,46,.05)] backdrop-blur-sm sm:p-6">
                <h2 class="font-serif text-[20px] font-semibold leading-snug text-ink sm:text-[22px]">
                    Begin as a <span class="italic text-wine">Couple</span> or Showcase Your Craft as a <span class="italic text-wine">Vendor</span>
                </h2>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Choose your WeddingSphere portal to start planning your celebration or receive qualified couple inquiries.
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('portal.choose', 'couple') }}" class="btn btn-primary w-full px-5 sm:w-auto">
                        <x-icon name="heart" :size="14" /> Start Planning as a Couple
                    </a>
                    <a href="{{ route('portal.choose', 'vendor') }}" class="btn btn-soft w-full px-5 sm:w-auto">
                        Are you a Vendor? Join Collective <x-icon name="arrow-right" :size="13" />
                    </a>
                </div>
            </div>
        </div>

        {{-- Right: clean hero photo card (drop public/images/hero-couple.jpg to replace placeholder) --}}
        <div class="group relative mx-auto aspect-[4/5] w-full max-w-[400px] overflow-hidden rounded-[18px]
                    bg-[linear-gradient(160deg,#c9a89a_0%,#7d3b50_55%,#5c132e_100%)]
                    shadow-[0_24px_56px_rgba(92,19,46,.22)] lg:mx-0 lg:max-w-[460px] lg:justify-self-end">
            <x-bg-image src="images/hero-couple.jpg" />
            <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,transparent_50%,rgba(92,19,46,.82)_100%)]"></div>
            <p class="absolute inset-x-6 bottom-6 font-serif text-[19px] font-semibold tracking-wide text-white drop-shadow-sm">
                Poruwa Ceremony, Galle Fort
            </p>
        </div>
    </div>
</section>

{{-- ================================================================
     2. EXPLORE BY SPECIALTY
     ================================================================ --}}
<section class="border-y border-line/70 bg-bg-soft/80 py-14 sm:py-16">
    <div class="ws-container">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Island-Wide Directory</span>
                <h2 class="mt-1.5 font-serif text-[27px] font-bold leading-[1.15] text-ink sm:text-[32px]">
                    Explore by Specialty
                </h2>
            </div>
            <p class="max-w-[360px] text-[12px] leading-[1.6] text-muted md:text-right">
                Carefully vetted suppliers across every domain of traditional, contemporary, and fusion wedding celebrations.
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($specialties as $item)
                <a href="{{ route('vendors.explore', ['category' => $item['slug']]) }}"
                   class="group flex flex-col rounded-xl border border-line/70 bg-white p-5
                          shadow-[0_6px_20px_rgba(92,19,46,.05)] transition duration-200
                          hover:-translate-y-1 hover:border-wine/30 hover:shadow-[0_14px_32px_rgba(92,19,46,.12)]">
                    <span class="inline-flex size-10 items-center justify-center rounded-lg bg-chip text-wine transition duration-200 group-hover:bg-wine group-hover:text-white">
                        <x-icon :name="$item['icon']" :size="18" />
                    </span>
                    <h3 class="mt-4 text-[14px] font-bold text-ink transition group-hover:text-wine-dark">
                        {{ $item['title'] }}
                    </h3>
                    <p class="mt-1.5 flex-1 text-[11.5px] leading-[1.55] text-muted">
                        {{ $item['desc'] }}
                    </p>
                    <span class="mt-4 inline-flex items-center gap-1 text-[11px] font-semibold text-wine-dark">
                        {{ $item['count'] }} <x-icon name="arrow-right" :size="11" class="transition duration-200 group-hover:translate-x-0.5" />
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ================================================================
     3. THE WEDDINGSPHERE ECOSYSTEM
     ================================================================ --}}
<section class="py-14 sm:py-18">
    <div class="ws-container">
        <div class="mx-auto max-w-[580px] text-center">
            <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">The WeddingSphere Ecosystem</span>
            <h2 class="mt-2 font-serif text-[27px] font-bold leading-[1.18] text-ink sm:text-[32px]">
                Everything in Harmony for Your Big Day
            </h2>
            <p class="mt-2.5 text-[12.5px] leading-[1.65] text-muted">
                Bridging high-stakes event coordination with genuine joy. We replace disjointed spreadsheets and
                WhatsApp chains with an intuitive, unified suite.
            </p>
        </div>

        <div class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-3">
            @foreach ($ecosystem as $pillar)
                <article class="flex flex-col rounded-2xl border border-line/70 bg-white p-6
                                shadow-[0_10px_28px_rgba(92,19,46,.06)] transition duration-200 hover:-translate-y-1 hover:shadow-[0_18px_40px_rgba(92,19,46,.11)]">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl {{ $pillar['iconTone'] }}">
                        <x-icon :name="$pillar['icon']" :size="18" />
                    </span>

                    <span class="mt-5 text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">
                        {{ $pillar['step'] }}
                    </span>
                    <h3 class="mt-1 font-serif text-[20px] font-bold text-ink">
                        {{ $pillar['title'] }}
                    </h3>
                    <p class="mt-2.5 flex-1 text-[12px] leading-[1.65] text-muted">
                        {{ $pillar['desc'] }}
                    </p>

                    <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-line/70 bg-bg-soft px-3.5 py-3">
                        <span class="mt-0.5 inline-flex size-6 shrink-0 items-center justify-center rounded-md bg-white text-wine shadow-2xs">
                            <x-icon :name="$pillar['footIcon']" :size="13" />
                        </span>
                        <div class="min-w-0">
                            <strong class="block text-[11px] font-semibold text-ink">{{ $pillar['footTitle'] }}</strong>
                            <span class="block text-[10.5px] leading-snug text-muted">{{ $pillar['footSub'] }}</span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ================================================================
     4. FEATURED TOP VENDORS
     ================================================================ --}}
<section class="border-y border-line/70 bg-bg-soft/80 py-14 sm:py-16">
    <div class="ws-container">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
            <div>
                <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Hand-Picked Excellence</span>
                <h2 class="mt-1.5 font-serif text-[27px] font-bold leading-[1.15] text-ink sm:text-[32px]">
                    Featured Top Vendors
                </h2>
            </div>
            <a href="{{ route('vendors.explore') }}"
               class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-wine-dark transition hover:text-wine hover:underline">
                View All 1,200+ Vendors <x-icon name="arrow-right" :size="12" />
            </a>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
            @foreach ($featuredVendors as $vendor)
                <article class="group flex flex-col overflow-hidden rounded-2xl border border-line/70 bg-white
                                shadow-[0_10px_28px_rgba(92,19,46,.07)] transition duration-200 hover:-translate-y-1 hover:shadow-[0_18px_40px_rgba(92,19,46,.14)]">
                    <div class="relative h-[190px] overflow-hidden bg-gradient-to-br {{ $vendor['gradient'] }}">
                        <x-bg-image :src="$vendor['image']" />
                        <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgba(42,26,31,.15)_0%,rgba(42,26,31,.35)_100%)]"></div>

                        {{-- Subtle centre emblem when photo placeholder is active --}}
                        <span class="pointer-events-none absolute inset-0 flex items-center justify-center text-white/25">
                            <x-icon :name="$vendor['icon']" :size="44" />
                        </span>

                        <span class="relative z-10 m-3.5 inline-flex items-center rounded-full bg-white/92 px-2.5 py-1 text-[9.5px] font-semibold text-ink shadow-xs backdrop-blur-xs">
                            {{ $vendor['badge'] }}
                        </span>

                        <a href="{{ route('vendors.explore', ['category' => $vendor['category']]) }}"
                           aria-label="Explore {{ $vendor['name'] }}"
                           class="absolute right-3.5 top-3.5 z-10 inline-flex size-8 items-center justify-center rounded-full bg-white/92 text-wine shadow-xs transition hover:scale-105 hover:bg-white">
                            <x-icon name="heart" :size="14" />
                        </a>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-serif text-[17px] font-bold leading-snug text-ink">
                                {{ $vendor['name'] }}
                            </h3>
                            <span class="inline-flex shrink-0 items-center gap-1 text-[11.5px] font-bold text-ink">
                                <x-icon name="star" :size="12" class="fill-current text-[#d29b1f]" />
                                {{ $vendor['rating'] }}
                                <span class="font-normal text-muted-2">{{ $vendor['reviews'] }}</span>
                            </span>
                        </div>

                        <p class="mt-1.5 inline-flex items-center gap-1.5 text-[11.5px] text-muted">
                            <x-icon name="map-pin" :size="12" class="shrink-0 text-muted-2" />
                            <span>{{ $vendor['location'] }}</span>
                        </p>

                        <div class="mt-5 flex items-end justify-between gap-3 border-t border-line/70 pt-4">
                            <div>
                                <span class="block text-[9.5px] uppercase tracking-[.05em] text-muted-2">Starting from</span>
                                <strong class="text-[14px] font-bold text-ink">{{ $vendor['price'] }}</strong>
                            </div>
                            <a href="{{ route('vendors.explore', ['category' => $vendor['category']]) }}"
                               class="btn-sm px-3.5 py-2 text-[11px]">
                                View Profile
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ================================================================
     5. HOW WEDDINGSPHERE WORKS
     ================================================================ --}}
<section id="how-it-works" class="py-14 sm:py-16">
    <div class="ws-container">
        <div class="mx-auto max-w-[540px] text-center">
            <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Effortless Journey</span>
            <h2 class="mt-2 font-serif text-[27px] font-bold leading-[1.18] text-ink sm:text-[32px]">
                How WeddingSphere Works
            </h2>
            <p class="mt-2 text-[12.5px] leading-[1.6] text-muted">
                From your initial proposal announcement to the final sparkler send-off, follow our guided four-step planning flow.
            </p>
        </div>

        <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($howSteps as $step)
                <article class="rounded-2xl border border-line/70 bg-bg-soft/75 p-5 transition duration-200 hover:-translate-y-0.5 hover:bg-white hover:shadow-[0_12px_28px_rgba(92,19,46,.08)]">
                    <span class="inline-flex size-8 items-center justify-center rounded-lg bg-wine text-[12px] font-bold text-white shadow-xs shadow-wine/25">
                        {{ $step['num'] }}
                    </span>
                    <h3 class="mt-4 text-[14px] font-bold text-ink">
                        {{ $step['title'] }}
                    </h3>
                    <p class="mt-1.5 text-[11.5px] leading-[1.6] text-muted">
                        {{ $step['desc'] }}
                    </p>
                </article>
            @endforeach
        </div>

        <div class="mt-8 text-center">
            <a href="{{ route('how-it-works') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-5 py-2.5 text-[12px] font-semibold text-wine shadow-2xs transition hover:border-wine/40 hover:bg-bg-soft">
                View Full Walkthrough for Couples &amp; Vendors <x-icon name="arrow-right" :size="13" />
            </a>
        </div>
    </div>
</section>

{{-- ================================================================
     6. COUPLE TESTIMONIAL
     ================================================================ --}}
<section class="border-t border-line/70 bg-bg-soft/70 py-14 sm:py-16">
    <div class="ws-container">
        <div class="mx-auto grid max-w-[920px] grid-cols-1 items-center gap-7 rounded-2xl border border-line/70 bg-white p-5
                    shadow-[0_18px_48px_rgba(92,19,46,.08)] sm:p-8 md:grid-cols-[260px_minmax(0,1fr)] md:gap-9">

            {{-- Couple photo box (drop public/images/testimonial-couple.jpg to replace gradient) --}}
            <div class="group relative aspect-square w-full overflow-hidden rounded-xl bg-[linear-gradient(155deg,#d8b39a_0%,#8e4c5c_55%,#5c132e_100%)] shadow-md">
                <x-bg-image src="images/testimonial-couple.jpg" />
                <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,transparent_50%,rgba(42,26,31,.55)_100%)]"></div>
                <span class="absolute bottom-3 right-3 rounded-lg bg-gold-bg/95 px-3 py-1.5 text-right shadow-sm backdrop-blur-xs">
                    <strong class="block text-[12px] font-bold leading-tight text-gold-ink">100%</strong>
                    <span class="block text-[9.5px] font-medium text-gold-ink/90">Stress-Free Day</span>
                </span>
            </div>

            <div class="min-w-0">
                <div class="flex items-center gap-1 text-[#d29b1f]" aria-label="5 out of 5 stars">
                    @for ($i = 0; $i < 5; $i++)
                        <x-icon name="star" :size="14" class="fill-current" />
                    @endfor
                </div>

                <blockquote class="mt-4 font-serif text-[20px] font-semibold leading-[1.35] text-ink sm:text-[23px]">
                    &ldquo;WeddingSphere made coordinating our 350-guest Poruwa &amp; Reception in Bentota feel
                    completely effortless. Booking our hall, astaka, and band on one platform saved us weeks of
                    chaos.&rdquo;
                </blockquote>

                <div class="mt-5">
                    <strong class="block text-[12.5px] font-bold text-ink">Dinithi &amp; Kasun Wickramasinghe</strong>
                    <span class="block text-[11px] text-muted">Married at Taj Samudra &bull; November 2024</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ================================================================
     7. BEGIN YOUR CHAPTER (DARK WINE CTA SECTION)
     ================================================================ --}}
<section class="relative overflow-hidden bg-wine-dark py-16 text-center text-white sm:py-20">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(520px_280px_at_20%_30%,rgba(210,130,150,.18),transparent_70%),radial-gradient(480px_260px_at_85%_70%,rgba(253,235,201,.10),transparent_70%)]"></div>

    <div class="ws-container relative z-10">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3.5 py-1.5 text-[9.5px] font-bold uppercase tracking-[.1em] text-gold-bg backdrop-blur-xs">
            <x-icon name="heart" :size="11" /> Begin Your Chapter
        </span>

        <h2 class="mx-auto mt-4 max-w-[540px] font-serif text-[30px] font-bold leading-[1.15] sm:text-[38px]">
            Ready to Design Your Unforgettable Celebration?
        </h2>

        <p class="mx-auto mt-3.5 max-w-[520px] text-[13px] leading-[1.65] text-white/80">
            Join thousands of couples creating seamless, sacred memories. Whether you are planning an intimate
            ceremony or a grand hotel gala, we have you covered.
        </p>

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('portal.choose', 'couple') }}"
               class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-white px-6 text-[12.5px] font-semibold text-wine-dark shadow-lg transition duration-200 hover:-translate-y-0.5 hover:bg-bg">
                Start Planning as a Couple
            </a>
            <a href="{{ route('portal.choose', 'vendor') }}"
               class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-white/25 bg-white/10 px-6 text-[12.5px] font-semibold text-white backdrop-blur-xs transition duration-200 hover:-translate-y-0.5 hover:bg-white/20">
                Are you a Vendor? Join Collective <x-icon name="arrow-right" :size="13" />
            </a>
        </div>
    </div>
</section>
@endsection
