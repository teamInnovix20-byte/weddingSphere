@extends('layouts.app')

@section('title', 'Royal Heritage Kandyan Nuptials Package — Customizer | WeddingSphere')

@push('styles')
<style>
    /* Allow sticky summary card inside layouts.app <main> */
    main { overflow-x: clip !important; overflow-y: visible !important; }
    @keyframes rwToastIn {
        from { transform: translateY(16px) scale(0.96); opacity: 0; }
        to { transform: translateY(0) scale(1); opacity: 1; }
    }
    .rw-toast { animation: rwToastIn .22s ease-out forwards; }
    input[type="range"].rw-slider {
        -webkit-appearance: none;
        appearance: none;
        height: 6px;
        border-radius: 999px;
        background: linear-gradient(90deg, #5c132e 0%, #5c132e var(--pct, 53%), #eadcd8 var(--pct, 53%), #eadcd8 100%);
    }
    input[type="range"].rw-slider::-webkit-slider-thumb {
        -webkit-appearance: none;
        width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #5c132e;
        border: 3px solid #fff;
        box-shadow: 0 2px 6px rgba(92, 19, 46, .35);
        cursor: pointer;
    }
    input[type="range"].rw-slider::-moz-range-thumb {
        width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #5c132e;
        border: 3px solid #fff;
        box-shadow: 0 2px 6px rgba(92, 19, 46, .35);
        cursor: pointer;
    }
</style>
@endpush

@section('content')
<div class="ws-container py-6 sm:py-8 space-y-6">

    {{-- Top Breadcrumb & Pill --}}
    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted">
        <p class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('home') }}" class="hover:text-wine">Home</a>
            <x-ws.icon name="chevron-right" :size="11" class="text-muted-2" />
            <a href="{{ route('real-weddings.show') }}" class="hover:text-wine">Real Weddings</a>
            <x-ws.icon name="chevron-right" :size="11" class="text-muted-2" />
            <span>Royal Heritage Kandyan Nuptials</span>
            <x-ws.icon name="chevron-right" :size="11" class="text-muted-2" />
            <span class="font-semibold text-wine-dark">Customizer &amp; Pricing Engine</span>
        </p>
        <x-ws.badge tone="gold" icon="sparkles" class="tracking-[.05em]">Curated Package Customizer &amp; Price Engine</x-ws.badge>
    </div>

    {{-- Hero Card --}}
    <section class="relative overflow-hidden rounded-2xl border border-line/80 bg-gradient-to-br from-white via-[#fffaf8] to-[#f8ebe4] p-6 shadow-2xs sm:p-8">
        {{-- Decorative subtle Poruwa line icon --}}
        <div class="pointer-events-none absolute -right-4 top-1/2 hidden -translate-y-1/2 text-wine/8 lg:block" aria-hidden="true">
            <x-ws.icon name="landmark" :size="200" />
        </div>

        <div class="relative max-w-3xl">
            <div class="flex flex-wrap items-center gap-2 text-[10.5px]">
                <span class="rounded-full bg-[#fbf3f1] px-2.5 py-1 font-semibold text-muted">Verified Ensemble • Nuwara Eliya &amp; Hill Country</span>
                <span class="inline-flex items-center gap-1 font-medium text-[#2f7544]">
                    <span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> All 5 Artisans Available for Dec 18, 2025
                </span>
            </div>

            <h1 class="mt-3 font-serif text-[30px] font-semibold leading-tight text-wine-dark sm:text-[40px]">
                Royal Heritage Kandyan Nuptials Package
            </h1>
            <p class="mt-2 max-w-2xl text-[13px] leading-relaxed text-muted">
                A hand-picked luxury collective designed for 250–300 guests with complete cultural Nekath readiness. Swap suppliers, adjust optional add-ons, and watch your itemized price update dynamically.
            </p>

            <div class="mt-6 grid gap-4 border-t border-line/60 pt-5 sm:grid-cols-3">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-[#fbf0e7] text-[#8a6410]"><x-ws.icon name="users" :size="15" /></span>
                    <div>
                        <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Target Scale</p>
                        <p class="text-[12.5px] font-bold text-ink" id="hero-pax-label">280 Guests Configured</p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-[#f8e7ec] text-wine"><x-ws.icon name="crown" :size="15" /></span>
                    <div>
                        <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Ritual Inclusions</p>
                        <p class="text-[12.5px] font-bold text-ink">Poruwa, Mangalam &amp; Magul Bera</p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-[#e0efe2] text-[#2f7544]"><x-ws.icon name="shield-check" :size="15" /></span>
                    <div>
                        <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Escrow Guarantee</p>
                        <p class="text-[12.5px] font-bold text-ink">100% Date Delivery Covered</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Main Two-Column Customizer --}}
    <div class="grid items-start gap-6 lg:grid-cols-[1fr_360px] xl:grid-cols-[1fr_390px]">

        {{-- LEFT: 5 Curated Modules --}}
        <div class="min-w-0 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 font-serif text-[20px] font-semibold text-wine-dark">
                    <span class="size-2 rounded-full bg-wine-dark"></span>
                    Master Curated Modules (5)
                </h2>
                <span class="text-[10px] font-bold uppercase tracking-[.08em] text-muted">Tap add-ons to recalculate</span>
            </div>

            {{-- Module 1: Venue & Grand Ballroom --}}
            <x-ws.card class="p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#f8e7ec] text-wine">
                            <x-ws.icon name="building" :size="18" />
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ws.badge tone="red" class="normal-case">Mandatory Core</x-ws.badge>
                                <span class="text-[10.5px] text-muted">Hill Country Heritage</span>
                            </div>
                            <h3 class="mt-1 font-serif text-[21px] font-semibold leading-snug text-wine-dark">Venue &amp; Grand Ballroom</h3>
                            <p class="text-[12px] font-medium text-muted">Heritance Tea Factory &amp; Highland Lawn (Nuwara Eliya)</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-[9.5px] font-semibold uppercase tracking-[.06em] text-muted">Base Allocation</p>
                        <p class="font-serif text-[19px] font-semibold text-wine-dark" id="mod-venue-total">LKR 1,540,000</p>
                    </div>
                </div>

                <div class="grid gap-4 rounded-xl bg-[#fbf3f1] p-3.5 sm:grid-cols-[190px_1fr] sm:items-center">
                    <div class="relative aspect-[16/10] overflow-hidden rounded-lg">
                        <img src="{{ asset('images/vendors/venue-heritage-courtyard.jpg') }}" alt="Highland Lawn" class="h-full w-full object-cover">
                        <span class="absolute bottom-2 left-2 rounded-full bg-white/95 px-2 py-0.5 text-[9.5px] font-bold text-ink">Highland Lawn</span>
                    </div>
                    <div class="space-y-1.5">
                        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Package Specification</p>
                        <p class="text-[12px] leading-relaxed text-ink">
                            Colonial ballroom seating + mist-view outdoor terrace, dedicated Poruwa platform area, sound engineering acoustic limit exemption until 11:30 PM.
                        </p>
                        <div class="flex flex-wrap gap-3 pt-1 text-[10.5px] font-semibold text-[#2f7544]">
                            <span class="inline-flex items-center gap-1"><x-ws.icon name="circle-check" :size="12" /> Corkage 100% Waived</span>
                            <span class="inline-flex items-center gap-1"><x-ws.icon name="circle-check" :size="12" /> Bridal Dressing Suite Included</span>
                        </div>
                    </div>
                </div>

                {{-- Guest Count Slider --}}
                <div class="space-y-3 rounded-xl border border-line/70 bg-white p-4">
                    <div class="flex items-center justify-between gap-2">
                        <label for="pz-guests" class="inline-flex items-center gap-1.5 text-[12px] font-bold text-ink">
                            <x-ws.icon name="users" :size="14" class="text-wine" />
                            Custom Guest Count (Min: 200, Max: 350)
                        </label>
                        <span class="rounded-full bg-wine-dark px-3 py-1 text-[11px] font-bold text-white" id="pz-guests-badge">280 Guests</span>
                    </div>
                    <input type="range" id="pz-guests" min="200" max="350" step="10" value="280" class="rw-slider w-full cursor-pointer">
                    <div class="flex justify-between text-[10px] font-medium text-muted">
                        <span>200 Pax</span>
                        <span>250 Pax</span>
                        <span class="font-semibold text-wine">280 Pax (Baseline)</span>
                        <span>350 Pax</span>
                    </div>

                    <div class="pt-2">
                        <p class="mb-2 text-[11px] font-bold text-ink">Banqueting Menu Selection</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="cursor-pointer rounded-xl border border-line/80 bg-[#fbf3f1]/60 p-3.5 transition has-[:checked]:border-wine has-[:checked]:bg-[#fff5f3] has-[:checked]:ring-1 has-[:checked]:ring-wine/15">
                                <span class="flex items-center gap-2 text-[12px] font-bold text-ink">
                                    <input type="radio" name="pz-menu" value="5500" data-label="Royal Ceylon Buffet" checked class="accent-wine-dark">
                                    Royal Ceylon Buffet
                                </span>
                                <span class="mt-1 block text-[10.5px] leading-relaxed text-muted">
                                    LKR 5,500 / plate • Included baseline standard. 18 traditional &amp; continental curries, dessert island.
                                </span>
                            </label>
                            <label class="cursor-pointer rounded-xl border border-line/80 bg-[#fbf3f1]/60 p-3.5 transition has-[:checked]:border-wine has-[:checked]:bg-[#fff5f3] has-[:checked]:ring-1 has-[:checked]:ring-wine/15">
                                <span class="flex items-center justify-between gap-2 text-[12px] font-bold text-ink">
                                    <span class="inline-flex items-center gap-2">
                                        <input type="radio" name="pz-menu" value="7200" data-label="Connoisseur 7-Course" class="accent-wine-dark">
                                        Connoisseur 7-Course
                                    </span>
                                    <x-ws.badge tone="gold" class="normal-case">Premium</x-ws.badge>
                                </span>
                                <span class="mt-1 block text-[10.5px] leading-relaxed text-muted">
                                    LKR 7,200 / plate (+LKR 1,700/pax upgrade). Plated gourmet courses, live lobster station.
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-[#fbf3f1] px-3.5 py-2.5 text-[11px]">
                        <div>
                            <p class="font-bold text-ink">Unlimited Corkage Exemption</p>
                            <p class="text-[10.5px] text-muted">Complimentary bar service staff &amp; glassware setup included at no extra cost.</p>
                        </div>
                        <x-ws.badge tone="green" class="normal-case">+ LKR 0 (Included)</x-ws.badge>
                    </div>
                </div>
            </x-ws.card>

            {{-- Module 2: Photography & Drone Cinema --}}
            <x-ws.card class="p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#fdebc9] text-[#8a6410]">
                            <x-ws.icon name="camera" :size="18" />
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2 text-[10.5px]">
                                <span class="font-bold uppercase tracking-[.06em] text-muted">Category Partner</span>
                                <span class="inline-flex items-center gap-1 font-semibold text-ink"><x-ws.icon name="star" :size="11" class="fill-[#e0a030] text-[#e0a030]" /> 4.9 (84 reviews)</span>
                            </div>
                            <h3 class="mt-0.5 font-serif text-[21px] font-semibold text-wine-dark">Photography &amp; Drone Cinema</h3>
                            <p class="text-[12px] font-medium text-muted">Golden Moments Photography &amp; Films</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-[9.5px] font-semibold uppercase tracking-[.06em] text-muted">Module Baseline</p>
                        <p class="font-serif text-[19px] font-semibold text-wine-dark">LKR 185,000</p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 rounded-xl bg-[#fbf3f1] p-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/vendors/photo-tea-highlands.jpg') }}" alt="Golden Moments" class="size-14 shrink-0 rounded-lg object-cover">
                        <div class="text-[11px] leading-relaxed">
                            <p class="font-bold text-ink">Included Core Package:</p>
                            <p class="text-muted">Signature 2-Day Poruwa &amp; Western Reception Coverage • 2 Senior Cinematographers + 2 Senior Stills Photographers • 40-page bespoke Italian leather-bound Magazine Album.</p>
                        </div>
                    </div>
                    <button type="button" data-rw-swap="Photography"
                            class="shrink-0 inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-3 py-1.5 text-[11px] font-semibold text-ink hover:border-wine/30 hover:text-wine cursor-pointer">
                        <x-ws.icon name="swap" :size="12" /> Swap Vendor
                    </button>
                </div>

                <div class="space-y-2">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Photography Add-Ons &amp; Aerial Upgrades</p>
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line/70 bg-[#fffaf9] px-4 py-3 transition hover:border-wine/30">
                        <span class="flex items-start gap-2.5">
                            <input type="checkbox" class="pz-addon mt-0.5 size-4 accent-wine-dark" value="45000" data-label="Pre-Wedding Storyboard Shoot" checked>
                            <span>
                                <span class="block text-[12px] font-bold text-ink">Add Pre-Wedding Storyboard Shoot</span>
                                <span class="block text-[10.5px] text-muted">1 Full Day at Tea Plantation trails with 15 master retouched canvas proofs.</span>
                            </span>
                        </span>
                        <span class="shrink-0 text-[12px] font-bold text-wine-dark">+LKR 45,000</span>
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line/70 bg-[#fffaf9] px-4 py-3 transition hover:border-wine/30">
                        <span class="flex items-start gap-2.5">
                            <input type="checkbox" class="pz-addon mt-0.5 size-4 accent-wine-dark" value="30000" data-label="Dual Drone Flyover Coverage" checked>
                            <span>
                                <span class="block text-[12px] font-bold text-ink">Add Dual CAA Certified Drone Operator</span>
                                <span class="block text-[10.5px] text-muted">4K Cinematic aerial sweep of the arrival motorcade and highland garden vows.</span>
                            </span>
                        </span>
                        <span class="shrink-0 text-[12px] font-bold text-wine-dark">+LKR 30,000</span>
                    </label>
                </div>
            </x-ws.card>

            {{-- Module 3: Poruwa Architecture & Floral Decor --}}
            <x-ws.card class="p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#f5e6e8] text-[#8a3a55]">
                            <x-ws.icon name="flower" :size="18" />
                        </span>
                        <div>
                            <p class="text-[10.5px] font-medium text-muted"><b class="uppercase tracking-[.06em]">Category Partner</b> • Award-Winning Floral Architect</p>
                            <h3 class="mt-0.5 font-serif text-[21px] font-semibold text-wine-dark">Poruwa Architecture &amp; Floral Decor</h3>
                            <p class="text-[12px] font-medium text-muted">Mayura Botanical Floral Architects</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-[9.5px] font-semibold uppercase tracking-[.06em] text-muted">Poruwa Baseline</p>
                        <p class="font-serif text-[19px] font-semibold text-wine-dark">LKR 420,000</p>
                    </div>
                </div>

                <div class="rounded-xl bg-[#fbf3f1] px-4 py-3 text-[11.5px]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-ink">Master Poruwa Structure Included</span>
                        <span class="text-[10.5px] font-semibold text-[#8a6410]">Handcrafted Solid Teak</span>
                    </div>
                    <p class="mt-1 text-muted">Traditional Timber Poruwa with Fresh White Lotus, Jasmine Garlands, 4 Carved Wooden Pun Kalas, and 2 Traditional Brass Oil Lamps (Pahana) with live flame wicks.</p>
                </div>

                <div class="space-y-2">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Grandeur Enhancements</p>
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line/70 bg-[#fffaf9] px-4 py-3 transition hover:border-wine/30">
                        <span class="flex items-start gap-2.5">
                            <input type="checkbox" class="pz-addon mt-0.5 size-4 accent-wine-dark" value="80000" data-label="Ballroom Hanging Floral Canopy">
                            <span>
                                <span class="block text-[12px] font-bold text-ink">Add Ballroom Hanging Floral Canopy</span>
                                <span class="block text-[10.5px] text-muted">Suspended 24-foot ceiling cloud composed of white hydrangeas and baby’s breath.</span>
                            </span>
                        </span>
                        <span class="shrink-0 text-[12px] font-bold text-wine-dark">+LKR 80,000</span>
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line/70 bg-[#fffaf9] px-4 py-3 transition hover:border-wine/30">
                        <span class="flex items-start gap-2.5">
                            <input type="checkbox" class="pz-addon mt-0.5 size-4 accent-wine-dark" value="45000" data-label="Entrance Oil Lamp Floral Arch" checked>
                            <span>
                                <span class="block text-[12px] font-bold text-ink">Add Entrance Oil Lamp Floral Arch</span>
                                <span class="block text-[10.5px] text-muted">Twin-arch entryway with fragrant jasmine and illuminated brass pedestals.</span>
                            </span>
                        </span>
                        <span class="shrink-0 text-[12px] font-bold text-wine-dark">+LKR 45,000</span>
                    </label>
                </div>
            </x-ws.card>

            {{-- Module 4: Bridal Osariya Dressing & Groom's Mul Anduma --}}
            <x-ws.card class="p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#fbeee4] text-[#8a5a1d]">
                            <x-ws.icon name="sparkles" :size="18" />
                        </span>
                        <div>
                            <p class="text-[10.5px] font-medium text-muted"><b class="uppercase tracking-[.06em]">Kandyan Couturier</b> • Includes 7-Piece Nalalpatiya Set</p>
                            <h3 class="mt-0.5 font-serif text-[21px] font-semibold text-wine-dark">Bridal Osariya Dressing &amp; Groom’s Mul Anduma</h3>
                            <p class="text-[12px] font-medium text-muted">Studio Purna Bridal (Kandy &amp; Colombo)</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-[9.5px] font-semibold uppercase tracking-[.06em] text-muted">Module Baseline</p>
                        <p class="font-serif text-[19px] font-semibold text-wine-dark">LKR 165,000</p>
                    </div>
                </div>

                <p class="text-[12px] leading-relaxed text-muted">
                    Master Kandyan Osariya draping with authentic gold-plated Agasti jewellery set, headpiece positioning for bride, and ceremonial Mul Anduma dressing with authentic ceremonial dagger (kastane) for the groom.
                </p>

                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line/70 bg-[#fffaf9] px-4 py-3 transition hover:border-wine/30">
                    <span class="flex items-start gap-2.5">
                        <input type="checkbox" class="pz-addon mt-0.5 size-4 accent-wine-dark" value="40000" data-label="4 Bridesmaids Sari Draping" checked>
                        <span>
                            <span class="block text-[12px] font-bold text-ink">Add 4 Bridesmaids Kandyan Sari Draping</span>
                            <span class="block text-[10.5px] text-muted">Includes hair styling and coordinating neckpieces for bridal retinue.</span>
                        </span>
                    </span>
                    <span class="shrink-0 text-[12px] font-bold text-wine-dark">+LKR 40,000</span>
                </label>
            </x-ws.card>

            {{-- Module 5: Optional Cultural Troupe --}}
            <x-ws.card class="p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#f3e5e2] text-wine">
                            <x-ws.icon name="music" :size="18" />
                        </span>
                        <div>
                            <p class="text-[10.5px] font-medium text-muted"><b class="uppercase tracking-[.06em]">Optional Service</b> • Heritage Ritual Troupe</p>
                            <h3 class="mt-0.5 font-serif text-[21px] font-semibold text-wine-dark">Cultural Jayamangala Gatha &amp; Magul Bera Troupe</h3>
                            <p class="text-[12px] font-medium text-muted">Serendib Beats &amp; Cultural Troupe</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-[9.5px] font-semibold uppercase tracking-[.06em] text-muted">Cultural Allocation</p>
                        <p class="font-serif text-[19px] font-semibold text-wine-dark">LKR 120,000</p>
                    </div>
                </div>

                <p class="text-[12px] leading-relaxed text-muted">
                    Includes 6 Traditional Ves Dancers in full ceremonial regalia, 4 Magul Bera Drummers for the auspicious entrance procession, and 4 Jayamangala Choirs for the blessing ceremony atop the Poruwa.
                </p>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#fbf3f1] px-4 py-3">
                    <div>
                        <p class="text-[12px] font-bold text-ink">Keep Service in Curated Package</p>
                        <p class="text-[10.5px] text-muted">Removing this item deducts LKR 120,000 if bringing your own temple troupe.</p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-2">
                        <input type="checkbox" id="pz-troupe" checked class="peer sr-only">
                        <span class="relative h-6 w-11 rounded-full bg-[#d6c8c4] transition peer-checked:bg-wine-dark after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-5"></span>
                        <span id="pz-troupe-label" class="text-[11.5px] font-semibold text-ink">Retained</span>
                    </label>
                </div>
            </x-ws.card>
        </div>

        {{-- RIGHT: Sticky Live Package Summary --}}
        <aside class="space-y-4 lg:sticky lg:top-20">
            <x-ws.card class="p-5 sm:p-6 space-y-4 shadow-md">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-gold-ink">Dynamic Engine</p>
                        <h2 class="mt-0.5 font-serif text-[21px] font-semibold leading-tight text-wine-dark">Customized Package Summary</h2>
                    </div>
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fbf0e7] text-wine">
                        <x-ws.icon name="layers" :size="15" />
                    </span>
                </div>

                <dl class="space-y-1.5 border-y border-line/60 py-3 text-[11.5px]">
                    <div class="flex justify-between gap-2"><dt class="text-muted">Base Package Starting Point:</dt><dd class="font-bold text-ink">LKR 2,430,000</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Configured for:</dt><dd class="font-bold text-ink" id="sum-pax">280 Pax</dd></div>
                </dl>

                <div>
                    <p class="mb-2 text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Live Itemized Adjustments</p>
                    <ul id="sum-lines" class="space-y-1.5 text-[11.5px]"></ul>
                </div>

                <div class="border-t border-line/70 pt-3">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Current Customized Total (Estimated)</p>
                    <div class="mt-1 flex items-end justify-between gap-2">
                        <p class="font-serif text-[30px] font-semibold leading-none text-wine-dark" id="sum-total">LKR 2,590,000</p>
                        <span class="text-[10px] text-muted">incl. service taxes</span>
                    </div>

                    <div class="mt-3">
                        <div class="mb-1 flex justify-between text-[10.5px]">
                            <span class="font-semibold text-ink">Target Budget: LKR 3,500,000</span>
                            <span class="font-bold text-wine-dark" id="sum-pct">74.0% of Budget</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-[#f1e4e1]">
                            <div id="sum-bar" class="h-full rounded-full bg-wine-dark transition-all duration-300" style="width: 74%"></div>
                        </div>
                    </div>

                    <div id="sum-cushion-box" class="mt-3 flex items-center justify-between gap-2 rounded-xl bg-[#e7f3ea] px-3.5 py-2.5">
                        <div>
                            <p class="text-[9.5px] font-semibold text-[#2f7544]" id="sum-cushion-label">Remaining Contingency Cushion</p>
                            <p class="font-serif text-[16px] font-semibold text-[#1f5a2c]" id="sum-cushion-amt">LKR 910,000</p>
                        </div>
                        <span id="sum-cushion-pill" class="rounded-full bg-[#2f7544] px-2.5 py-1 text-[10px] font-bold text-white">Within Comfort Zone</span>
                    </div>
                </div>

                <div class="space-y-2.5 text-[11px] leading-relaxed">
                    <div id="sum-status-note" class="rounded-xl bg-[#f2f9f3] px-3.5 py-2.5 text-[#1f5a2c]">
                        <p class="font-bold">Safe Budget Status</p>
                        <p class="mt-0.5 text-[10.5px]" id="sum-status-text">Your configuration remains within your LKR 3.5M ceiling.</p>
                    </div>
                    <div class="rounded-xl bg-[#fbf3f1] px-3.5 py-2.5 text-muted">
                        <p class="font-bold text-ink">Commercial Transparency</p>
                        <p class="mt-0.5 text-[10.5px]">Pricing shown is a UI preview estimate based on sample partner rates. Final quotes are confirmed upon vendor inquiry.</p>
                    </div>
                </div>

                <div class="space-y-2 pt-1">
                    <button type="button" id="pz-proceed"
                            class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-wine-dark px-4 text-[12px] font-semibold text-white shadow-sm transition hover:bg-wine-hover cursor-pointer">
                        <span id="pz-proceed-label">Proceed to Package Reservation</span>
                        <x-ws.icon name="arrow-right" :size="14" />
                    </button>
                    <button type="button" id="pz-save"
                            class="flex h-10 w-full items-center justify-center gap-1.5 rounded-xl border border-line bg-white px-4 text-[11.5px] font-semibold text-ink transition hover:border-wine/30 hover:text-wine cursor-pointer">
                        <x-ws.icon name="heart" :size="13" />
                        Save Customized Configuration to Wishlist
                    </button>
                    <a href="{{ route('vendors.explore') }}" class="block pt-1 text-center text-[11px] font-medium text-muted underline hover:text-wine">
                        Book vendors individually instead
                    </a>
                </div>
            </x-ws.card>

            {{-- Concierge Mini Card --}}
            <x-ws.card class="flex items-start gap-3 p-4">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#fdebc9] text-[#8a6410]">
                    <x-ws.icon name="headset" :size="16" />
                </span>
                <div>
                    <p class="text-[12px] font-bold text-ink">Dedicated Nuptials Concierge</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">
                        A dedicated Sri Lankan wedding coordinator verifies Nekath astrological timing across all 5 artisans.
                    </p>
                </div>
            </x-ws.card>
        </aside>
    </div>
</div>

<div id="rw-toast-host" class="pointer-events-none fixed bottom-5 right-5 z-50 flex flex-col gap-2"></div>
@endsection

@push('scripts')
<script>
(() => {
    const TARGET_BUDGET = 3500000;
    const BASE_PHOTO = 185000;
    const BASE_PORUWA = 420000;
    const BASE_BRIDAL = 165000;
    const BASE_TROUPE = 120000;

    const guestInput = document.getElementById('pz-guests');
    const guestBadge = document.getElementById('pz-guests-badge');
    const heroPaxLabel = document.getElementById('hero-pax-label');
    const sumPax = document.getElementById('sum-pax');
    const venueModTotal = document.getElementById('mod-venue-total');
    const troupeCheck = document.getElementById('pz-troupe');
    const troupeLabel = document.getElementById('pz-troupe-label');
    const linesEl = document.getElementById('sum-lines');
    const totalEl = document.getElementById('sum-total');
    const pctEl = document.getElementById('sum-pct');
    const barEl = document.getElementById('sum-bar');
    const cushionBox = document.getElementById('sum-cushion-box');
    const cushionLabel = document.getElementById('sum-cushion-label');
    const cushionAmt = document.getElementById('sum-cushion-amt');
    const cushionPill = document.getElementById('sum-cushion-pill');
    const statusNote = document.getElementById('sum-status-note');
    const statusText = document.getElementById('sum-status-text');
    const proceedLabel = document.getElementById('pz-proceed-label');

    const lkr = (n) => 'LKR ' + Math.round(Number(n || 0)).toLocaleString('en-US');

    function recalculate() {
        const pax = Number(guestInput?.value || 280);
        const pctSlider = ((pax - 200) / (350 - 200)) * 100;
        guestInput?.style.setProperty('--pct', pctSlider + '%');
        if (guestBadge) guestBadge.textContent = `${pax} Guests`;
        if (heroPaxLabel) heroPaxLabel.textContent = `${pax} Guests Configured`;
        if (sumPax) sumPax.textContent = `${pax} Pax`;

        const selectedMenu = document.querySelector('input[name="pz-menu"]:checked');
        const perPlate = Number(selectedMenu?.value || 5500);
        const venueTotal = pax * perPlate;
        if (venueModTotal) venueModTotal.textContent = lkr(venueTotal);

        const lines = [
            { label: `Venue & Catering (${pax} pax)`, val: lkr(venueTotal), bold: true },
            { label: 'Golden Moments Cinema', val: lkr(BASE_PHOTO) },
            { label: 'Poruwa & Floral Decor', val: lkr(BASE_PORUWA) },
            { label: 'Bridal & Groom Dressing', val: lkr(BASE_BRIDAL) },
        ];

        let total = venueTotal + BASE_PHOTO + BASE_PORUWA + BASE_BRIDAL;

        document.querySelectorAll('.pz-addon:checked').forEach(cb => {
            const price = Number(cb.value || 0);
            total += price;
            lines.push({ label: '+ ' + (cb.dataset.label || 'Add-on'), val: '+' + lkr(price), addon: true });
        });

        const keepTroupe = !!troupeCheck?.checked;
        if (troupeLabel) troupeLabel.textContent = keepTroupe ? 'Retained' : 'Removed';
        if (keepTroupe) {
            total += BASE_TROUPE;
            lines.push({ label: 'Magul Bera & Jayamangala', val: lkr(BASE_TROUPE) });
        }

        if (linesEl) {
            linesEl.innerHTML = lines.map(l => `
                <li class="flex justify-between gap-2">
                    <span class="${l.addon ? 'text-muted' : 'text-ink'}">${l.label}</span>
                    <span class="shrink-0 font-semibold ${l.addon ? 'text-wine' : 'text-ink'}">${l.val}</span>
                </li>
            `).join('');
        }

        if (totalEl) totalEl.textContent = lkr(total);
        if (proceedLabel) proceedLabel.textContent = `Proceed to Reservation (${lkr(total)})`;

        const ratio = (total / TARGET_BUDGET) * 100;
        if (pctEl) pctEl.textContent = `${ratio.toFixed(1)}% of Budget`;
        if (barEl) {
            barEl.style.width = `${Math.min(100, ratio).toFixed(1)}%`;
            barEl.className = `h-full rounded-full transition-all duration-300 ${total > TARGET_BUDGET ? 'bg-[#b3262f]' : 'bg-wine-dark'}`;
        }

        const diff = TARGET_BUDGET - total;
        const under = diff >= 0;
        if (cushionBox && cushionLabel && cushionAmt && cushionPill) {
            cushionBox.className = `mt-3 flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 ${under ? 'bg-[#e7f3ea]' : 'bg-[#fdeef0]'}`;
            cushionLabel.className = `text-[9.5px] font-semibold ${under ? 'text-[#2f7544]' : 'text-[#9c2b2e]'}`;
            cushionLabel.textContent = under ? 'Remaining Contingency Cushion' : 'Over Target Budget By';
            cushionAmt.className = `font-serif text-[16px] font-semibold ${under ? 'text-[#1f5a2c]' : 'text-[#9c2b2e]'}`;
            cushionAmt.textContent = lkr(Math.abs(diff));
            cushionPill.className = `rounded-full px-2.5 py-1 text-[10px] font-bold text-white ${under ? 'bg-[#2f7544]' : 'bg-[#b3262f]'}`;
            cushionPill.textContent = under ? 'Within Comfort Zone' : 'Over Ceiling';
        }

        if (statusNote && statusText) {
            statusNote.className = `rounded-xl px-3.5 py-2.5 ${under ? 'bg-[#f2f9f3] text-[#1f5a2c]' : 'bg-[#fdeef0] text-[#9c2b2e]'}`;
            statusText.textContent = under
                ? `Your configuration remains ${lkr(diff)} below your LKR 3.5M ceiling.`
                : `Your selection exceeds the LKR 3.5M ceiling by ${lkr(Math.abs(diff))}. Remove optional add-ons or adjust guest count.`;
        }
    }

    const host = document.getElementById('rw-toast-host');
    function toast(msg) {
        if (!host) return;
        const el = document.createElement('div');
        el.className = 'rw-toast pointer-events-auto rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-2.5 text-[12px] font-semibold text-[#1f5a2c] shadow-lg';
        el.textContent = msg;
        host.appendChild(el);
        setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .25s'; setTimeout(() => el.remove(), 260); }, 2800);
    }

    guestInput?.addEventListener('input', recalculate);
    document.querySelectorAll('input[name="pz-menu"], .pz-addon').forEach(el => el.addEventListener('change', recalculate));
    troupeCheck?.addEventListener('change', recalculate);
    document.querySelectorAll('[data-rw-swap]').forEach(btn => {
        btn.addEventListener('click', () => toast(`Preview UI: vendor swap picker for ${btn.dataset.rwSwap} coming soon.`));
    });
    document.getElementById('pz-save')?.addEventListener('click', () => toast('Preview UI: customized configuration saved locally.'));
    document.getElementById('pz-proceed')?.addEventListener('click', () => toast('Preview UI: booking reservation flow is disabled on UI-only preview.'));

    recalculate();
})();
</script>
@endpush
