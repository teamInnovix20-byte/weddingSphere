@extends('layouts.app')

@section('title', $vendor->business_name.' - WeddingSphere')

@php
    $authUser = auth()->user();
    $defaultPackage = $packages[0] ?? null;
    $initialTotal = $defaultPackage['price'] ?? (float) $vendor->starting_price;
    $initialDeposit = round($initialTotal * 0.20);
    $hasBudgetLimit = isset($budgetSummary) && (float) ($budgetSummary['total_budget'] ?? 0) > 0;
    $remainingBudget = $hasBudgetLimit ? (float) $budgetSummary['remaining_budget'] : 0.0;
    $initialOverBudget = $hasBudgetLimit && $initialTotal > $remainingBudget;
    $initialOverBy = $initialOverBudget ? max(0, $initialTotal - $remainingBudget) : 0;
@endphp

@section('content')
<div data-vendor-profile
     data-vendor-name="{{ $vendor->business_name }}"
     data-locked-dates='@json($lockedDates)'
     data-pending-dates='@json($pendingDates)'
     data-packages='@json($packages)'
     data-gallery='@json($gallery)'
     data-has-budget-limit="{{ $hasBudgetLimit ? '1' : '0' }}"
     data-remaining-budget="{{ $remainingBudget }}"
     class="pb-16 pt-6 sm:pt-8">

    <div class="ws-container">

        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-[11px] text-muted">
            <a href="{{ route('home') }}" class="transition hover:text-wine">Home</a>
            <x-icon name="chevron-right" :size="11" class="text-muted-2" />
            <a href="{{ route('vendors.explore') }}" class="transition hover:text-wine">Explore Vendors</a>
            <x-icon name="chevron-right" :size="11" class="text-muted-2" />
            <a href="{{ route('vendors.explore', ['category' => $vendor->canonical_category]) }}" class="transition hover:text-wine">
                {{ $vendor->category_label }}
            </a>
            <x-icon name="chevron-right" :size="11" class="text-muted-2" />
            <span class="font-semibold text-ink" aria-current="page">{{ $vendor->business_name }}</span>
        </nav>

        {{-- Vendor Hero Header --}}
        <header class="mt-4 flex flex-col justify-between gap-5 lg:flex-row lg:items-end">
            <div class="min-w-0 max-w-[660px]">
                {{-- Verification & award pills --}}
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-chip px-2.5 py-1 text-[10px] font-bold text-wine-dark">
                        <x-icon name="shield-check" :size="11" /> Verified Partner
                    </span>
                    @if ((float) $vendor->rating >= 4.8 || $vendor->is_featured)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-bg px-2.5 py-1 text-[10px] font-bold text-gold-ink">
                            <x-icon name="award" :size="11" /> Super Vendor {{ now()->year }}
                        </span>
                    @endif
                    @if ($vendor->island_wide)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#efe8e6] px-2.5 py-1 text-[10px] font-semibold text-[#5b4a4f]">
                            <x-icon name="plane" :size="11" /> Destination Ready
                        </span>
                    @endif
                </div>

                <h1 class="mt-3 font-serif text-[32px] font-bold leading-[1.12] tracking-tight text-ink sm:text-[40px]">
                    {{ $vendor->business_name }}
                </h1>

                <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[12.5px] text-muted">
                    <span class="inline-flex items-center gap-1.5 font-medium text-ink">
                        <x-icon name="map-pin" :size="13" class="text-wine" />
                        {{ $vendor->location_label }}
                    </span>
                    <span class="text-muted-2">&bull;</span>
                    <span>{{ $vendor->island_wide ? 'Available Island-wide & Destination Weddings' : $vendor->category_label.' Specialist' }}</span>
                </p>

                {{-- Rating + quick stats --}}
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[11.5px] text-muted">
                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-gold-ink/15 bg-gold-bg/65 px-2.5 py-1 font-bold text-ink">
                        <x-icon name="star" :size="12" class="fill-current text-[#d29b1f]" />
                        {{ number_format((float) $vendor->rating, 2) }}
                        <span class="font-normal text-muted">({{ $vendor->reviews_count }} verified couple reviews)</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="check" :size="12" class="text-success-ink" />
                        {{ max($vendor->reviews_count, 12) }}+ Weddings Completed
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="clock" :size="12" class="text-wine" />
                        98% On-time delivery
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="sparkles" :size="12" class="text-gold-ink" />
                        Sinhala, Tamil &amp; English
                    </span>
                </div>
            </div>

            {{-- Right action buttons --}}
            <div class="flex flex-wrap items-center gap-2.5 lg:shrink-0">
                <button type="button"
                        data-profile-save
                        data-save-url="{{ route('vendors.save.toggle', $vendor) }}"
                        aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                        aria-label="Save {{ $vendor->business_name }}"
                        class="group inline-flex size-10 items-center justify-center rounded-lg border border-line bg-white text-wine shadow-2xs transition hover:border-wine/40 hover:bg-chip aria-pressed:border-wine aria-pressed:bg-wine aria-pressed:text-white">
                    <x-icon name="heart" :size="16" class="group-aria-pressed:fill-current" />
                </button>

                <button type="button"
                        data-profile-share
                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-line bg-white px-4 text-[12px] font-semibold text-ink shadow-2xs transition hover:border-wine/40 hover:bg-bg-soft">
                    <x-icon name="share" :size="14" class="text-muted" />
                    Share
                </button>

                <button type="button"
                        data-open-lightbox="0"
                        class="inline-flex h-10 items-center gap-2 rounded-lg bg-wine-dark px-4 text-[12px] font-semibold text-white shadow-sm transition hover:bg-wine hover:shadow-md hover:shadow-wine/25">
                    <x-icon name="image" :size="14" />
                    View Master Portfolio
                </button>
            </div>
        </header>

        {{-- Main Two-Column Content Grid --}}
        <div class="mt-7 grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_336px]">

            {{-- ======================== LEFT COLUMN ======================== --}}
            <div class="min-w-0 space-y-6">

                {{-- 1. FEATURED IMAGERY — Curated Nuptial Visuals --}}
                <section id="gallery" aria-labelledby="gallery-heading">
                    <div class="mb-3 flex items-end justify-between gap-3">
                        <div>
                            <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Featured Imagery</span>
                            <h2 id="gallery-heading" class="mt-0.5 font-serif text-[21px] font-bold text-ink">Curated Nuptial Visuals</h2>
                        </div>
                        <span class="text-[11px] font-medium text-muted">{{ count($gallery) }} Works in Archive</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        @foreach ($gallery as $idx => $photo)
                            @if ($idx === 0)
                                <button type="button"
                                        data-open-lightbox="0"
                                        class="group relative col-span-2 row-span-2 h-[280px] overflow-hidden rounded-2xl bg-wine-dark/15 text-left shadow-sm sm:h-[360px]">
                                    <img src="{{ $photo['url'] }}" alt="{{ $photo['subtitle'] }}"
                                         class="size-full object-cover object-center transition duration-700 group-hover:scale-105">
                                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/80 via-ink/15 to-transparent"></div>
                                    <div class="absolute inset-x-4 bottom-4">
                                        <span class="inline-block rounded-full bg-white/20 px-2.5 py-0.5 text-[9.5px] font-semibold text-white backdrop-blur-xs">
                                            {{ $photo['label'] }}
                                        </span>
                                        <p class="mt-1.5 font-serif text-[17px] font-semibold leading-snug text-white drop-shadow-xs">
                                            {{ $photo['subtitle'] }}
                                        </p>
                                    </div>
                                </button>
                            @else
                                <button type="button"
                                        data-open-lightbox="{{ $idx }}"
                                        class="group relative h-[136px] overflow-hidden rounded-xl bg-wine-dark/10 text-left shadow-xs sm:h-[175px]">
                                    <img src="{{ $photo['url'] }}" alt="{{ $photo['label'] }}" loading="lazy"
                                         class="size-full object-cover object-center transition duration-700 group-hover:scale-105">
                                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/70 via-transparent to-transparent"></div>
                                    @if ($loop->last)
                                        <span class="absolute inset-0 flex items-center justify-center bg-ink/35 transition group-hover:bg-ink/45">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1.5 text-[11px] font-bold text-wine-dark shadow-md">
                                                <x-icon name="eye" :size="12" /> View Gallery
                                            </span>
                                        </span>
                                    @else
                                        <span class="absolute bottom-2.5 left-2.5 rounded-md bg-ink/55 px-2 py-0.5 text-[10px] font-semibold text-white backdrop-blur-xs">
                                            {{ $photo['label'] }}
                                        </span>
                                    @endif
                                </button>
                            @endif
                        @endforeach
                    </div>
                </section>

                {{-- 2. STUDIO OVERVIEW — About Vendor --}}
                <section class="rounded-2xl border border-line/70 bg-white p-6 shadow-[0_10px_28px_rgba(92,19,46,.05)]" aria-labelledby="about-heading">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Studio Overview</span>
                            <h2 id="about-heading" class="mt-0.5 font-serif text-[21px] font-bold text-ink">About {{ $vendor->business_name }}</h2>
                        </div>
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-chip text-wine">
                            <x-icon name="compass" :size="15" />
                        </span>
                    </div>

                    <div class="mt-3.5 space-y-3 text-[13px] leading-[1.7] text-muted">
                        <p>{{ $vendor->description }}</p>
                        @if ($vendor->service_specs)
                            <p>{{ $vendor->service_specs }}</p>
                        @else
                            <p>
                                Serving couples across {{ $vendor->location_label }} with tailored {{ strtolower($vendor->category_label) }} solutions designed around Sri Lankan cultural ceremonies, Nekath schedules, and modern reception standards.
                            </p>
                        @endif
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @foreach ($featureHighlights as $highlight)
                            <div class="rounded-xl border border-line/70 bg-[#fbf8f6] p-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-md bg-white text-wine shadow-2xs">
                                        <x-icon :name="$highlight['icon']" :size="13" />
                                    </span>
                                    <h3 class="text-[12px] font-bold text-ink">{{ $highlight['title'] }}</h3>
                                </div>
                                <p class="mt-2 text-[11px] leading-[1.55] text-muted">{{ $highlight['desc'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- 3. INVESTMENT — Coverage Packages & Tiers --}}
                <section id="packages" aria-labelledby="packages-heading">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Investment</span>
                            <h2 id="packages-heading" class="mt-0.5 font-serif text-[22px] font-bold text-ink">Coverage Packages &amp; Tiers</h2>
                        </div>
                        <span class="text-[11px] text-muted">Custom additions available upon booking request</span>
                    </div>

                    {{-- Package Filter Tabs --}}
                    <div class="mt-3.5 flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter package tiers">
                        <button type="button" data-tier-tab="all" aria-pressed="true"
                                class="rounded-full border border-wine-dark bg-wine-dark px-4 py-1.5 text-[11.5px] font-semibold text-white transition aria-pressed:bg-wine-dark aria-pressed:text-white">
                            All Packages
                        </button>
                        @foreach ($packages as $pkg)
                            <button type="button" data-tier-tab="{{ $pkg['key'] }}" aria-pressed="false"
                                    class="rounded-full border border-line bg-white px-4 py-1.5 text-[11.5px] font-semibold text-ink transition hover:border-wine/40 hover:text-wine aria-pressed:border-wine-dark aria-pressed:bg-wine-dark aria-pressed:text-white">
                                {{ $pkg['tier'] }} Tier
                            </button>
                        @endforeach
                    </div>

                    {{-- Package Cards --}}
                    <div class="mt-4 space-y-4">
                        @foreach ($packages as $pkg)
                            <article data-package-card="{{ $pkg['key'] }}"
                                     class="rounded-2xl border bg-white p-5 shadow-[0_10px_28px_rgba(92,19,46,.05)] transition duration-200 hover:shadow-[0_14px_34px_rgba(92,19,46,.10)] {{ $pkg['featured'] ? 'border-wine/35 ring-1 ring-wine/15' : 'border-line/80' }}">
                                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($pkg['badge_tone'] === 'gold')
                                                <span class="rounded-full bg-gold-bg px-2.5 py-0.5 text-[9.5px] font-bold uppercase tracking-[.06em] text-gold-ink">{{ $pkg['badge'] }}</span>
                                            @elseif ($pkg['badge_tone'] === 'wine')
                                                <span class="rounded-full bg-chip px-2.5 py-0.5 text-[9.5px] font-bold uppercase tracking-[.06em] text-wine-dark">{{ $pkg['badge'] }}</span>
                                            @else
                                                <span class="rounded-full bg-[#f3efe9] px-2.5 py-0.5 text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">{{ $pkg['badge'] }}</span>
                                            @endif
                                            <span class="text-[11px] font-medium text-muted">{{ $pkg['duration'] }}</span>
                                        </div>
                                        <h3 class="mt-2 font-serif text-[19px] font-bold text-ink">{{ $pkg['name'] }}</h3>
                                        <p class="mt-1 text-[12px] leading-relaxed text-muted">{{ $pkg['summary'] }}</p>
                                    </div>

                                    <div class="shrink-0 sm:text-right">
                                        <span class="block text-[9.5px] font-bold uppercase tracking-[.06em] text-muted-2">Starting at</span>
                                        <strong class="mt-0.5 block font-serif text-[22px] font-bold leading-tight text-wine-dark">
                                            LKR {{ number_format($pkg['price']) }}
                                        </strong>
                                        <span class="block text-[10.5px] text-muted-2">Net total inclusive</span>
                                    </div>
                                </div>

                                <ul class="mt-4 grid grid-cols-1 gap-x-6 gap-y-2 border-t border-line/70 pt-4 sm:grid-cols-2">
                                    @foreach ($pkg['features'] as $feature)
                                        <li class="flex items-start gap-2 text-[12px] text-[#4a3a3f]">
                                            <x-icon name="check" :size="13" class="mt-0.5 shrink-0 text-success-ink" />
                                            <span>{{ $feature }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line/70 pt-3.5">
                                    <span class="text-[11px] text-muted">Turnaround: <strong class="font-semibold text-ink">{{ $pkg['turnaround'] }}</strong></span>
                                    <button type="button"
                                            data-select-package="{{ $pkg['key'] }}"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[12px] font-semibold text-white transition hover:bg-wine hover:shadow-md hover:shadow-wine/25">
                                        Select Package
                                    </button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>

                {{-- 4. LIVE BOOKING SCHEDULE — Real-Time Availability Calendar --}}
                <section id="availability" class="rounded-2xl border border-line/70 bg-white p-6 shadow-[0_10px_28px_rgba(92,19,46,.05)]" aria-labelledby="calendar-heading">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Live Booking Schedule</span>
                            <h2 id="calendar-heading" class="mt-0.5 font-serif text-[21px] font-bold text-ink">Real-Time Availability Calendar</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-muted">
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-[#2f7544]"></span> Available</span>
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-wine-dark"></span> Locked Booked</span>
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-[#d99a2b]"></span> Pending Hold</span>
                        </div>
                    </div>

                    {{-- Calendar widget rendered by resources/js/vendor-profile.js --}}
                    <div class="mt-4 rounded-xl border border-line/80 bg-[#fffdfb] p-4" data-availability-calendar>
                        <div class="mb-3 flex items-center justify-between">
                            <strong data-cal-month class="font-serif text-[16px] font-bold text-ink"></strong>
                            <div class="flex items-center gap-1.5">
                                <button type="button" data-cal-prev aria-label="Previous month"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-ink transition hover:bg-chip">
                                    <x-icon name="chevron-left" :size="14" />
                                </button>
                                <button type="button" data-cal-next aria-label="Next month"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-ink transition hover:bg-chip">
                                    <x-icon name="chevron-right" :size="14" />
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-7 gap-1.5 text-center text-[10.5px] font-semibold uppercase tracking-[.04em] text-muted-2">
                            <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
                        </div>
                        <div data-cal-days class="mt-2 grid grid-cols-7 gap-1.5"></div>
                    </div>
                </section>

                {{-- 5. COUPLE FEEDBACK — Verified Couple Testimonials --}}
                <section id="reviews" class="rounded-2xl border border-line/70 bg-white p-6 shadow-[0_10px_28px_rgba(92,19,46,.05)]" aria-labelledby="reviews-heading">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Couple Feedback</span>
                            <h2 id="reviews-heading" class="mt-0.5 font-serif text-[21px] font-bold text-ink">Verified Couple Testimonials</h2>
                        </div>
                        <span class="text-[11px] font-medium text-muted">100% Verified Bookings via Escrow</span>
                    </div>

                    {{-- Rating summary box --}}
                    <div class="mt-4 grid grid-cols-1 items-center gap-5 rounded-xl border border-line/70 bg-[#fbf8f6] p-5 sm:grid-cols-[175px_minmax(0,1fr)]">
                        <div class="text-center sm:border-r sm:border-line sm:pr-5">
                            <p class="font-serif text-[38px] font-bold leading-none text-wine-dark">
                                {{ number_format((float) $vendor->rating, 2) }}
                            </p>
                            <div class="mt-2 flex items-center justify-center gap-0.5 text-[#d29b1f]" aria-label="{{ number_format((float) $vendor->rating, 2) }} out of 5 stars">
                                @for ($s = 0; $s < 5; $s++)
                                    <x-icon name="star" :size="13" class="fill-current" />
                                @endfor
                            </div>
                            <p class="mt-1.5 text-[10.5px] text-muted">Based on {{ $vendor->reviews_count }} authenticated reviews</p>
                        </div>

                        <div class="space-y-2.5">
                            @foreach ($ratingBreakdown as $metric)
                                @php $widthPct = min(100, max(20, ($metric['score'] / 5) * 100)); @endphp
                                <div>
                                    <div class="flex items-center justify-between text-[11.5px]">
                                        <span class="font-medium text-ink">{{ $metric['label'] }}</span>
                                        <strong class="font-bold text-wine-dark">{{ number_format($metric['score'], 1) }} / 5.0</strong>
                                    </div>
                                    <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-line">
                                        <div class="h-full rounded-full bg-wine-dark" style="width: {{ $widthPct }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Individual reviews from vendor_reviews table --}}
                    <div class="mt-4 space-y-3.5">
                        @forelse ($reviews as $review)
                            <article class="rounded-xl border border-line/70 bg-white p-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#d9a37f] to-[#732f46] text-[11px] font-bold text-white">
                                            {{ strtoupper(substr($review->couple_name, 0, 2)) }}
                                        </span>
                                        <div>
                                            <h3 class="text-[13px] font-bold text-ink">{{ $review->couple_name }}</h3>
                                            @if ($review->event_meta)
                                                <p class="text-[11px] text-muted">{{ $review->event_meta }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($review->is_verified)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-success-bg px-2.5 py-0.5 text-[10px] font-semibold text-success-ink">
                                            <x-icon name="shield-check" :size="10" /> Verified Couple
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-2.5 flex items-center gap-2">
                                    <div class="flex items-center gap-0.5 text-[#d29b1f]">
                                        @for ($s = 0; $s < (int) round((float) $review->rating); $s++)
                                            <x-icon name="star" :size="11" class="fill-current" />
                                        @endfor
                                    </div>
                                    <strong class="text-[12px] font-bold text-ink">{{ $review->title }}</strong>
                                </div>

                                <p class="mt-1.5 text-[12.5px] leading-[1.65] text-muted">&ldquo;{{ $review->body }}&rdquo;</p>
                            </article>
                        @empty
                            <p class="rounded-xl border border-dashed border-line bg-[#fbf8f6] px-4 py-6 text-center text-[12.5px] text-muted">
                                No written couple reviews yet. Reviews appear automatically after verified WeddingSphere Escrow bookings.
                            </p>
                        @endforelse
                    </div>
                </section>
            </div>

            {{-- ======================== RIGHT STICKY SIDEBAR ======================== --}}
            <aside class="space-y-5 lg:sticky lg:top-20">

                {{-- Direct Studio Inquiries & Booking Request Card --}}
                <div class="overflow-hidden rounded-2xl border border-line/80 border-t-[3px] border-t-wine-dark bg-white p-5 shadow-[0_16px_40px_rgba(92,19,46,.10)]">
                    <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Direct Studio Inquiries</span>
                    <h2 class="mt-1 font-serif text-[20px] font-bold leading-snug text-ink">Check Availability &amp; Request Booking</h2>

                    @if (session('inquiry_success'))
                        <div role="status" class="mt-3.5 rounded-lg border border-success-ink/20 bg-success-bg px-3.5 py-2.5 text-[12px] text-success-ink">
                            @if (session('inquiry_reference'))
                                <span class="mb-1 inline-block rounded bg-white/80 px-2 py-0.5 font-mono text-[10.5px] font-bold tracking-wide text-success-ink">
                                    {{ session('inquiry_reference') }}
                                </span>
                            @endif
                            <p class="font-medium">{{ session('inquiry_success') }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('vendors.inquire', $vendor) }}" data-booking-form class="mt-4 space-y-3">
                        @csrf

                        <div data-booking-error hidden class="rounded-lg bg-[#fde3e3] px-3 py-2 text-[11.5px] font-medium text-[#b3303f]"></div>
                        <div data-booking-success hidden class="rounded-lg border border-success-ink/20 bg-success-bg px-3.5 py-3 text-[11.5px] text-success-ink"></div>

                        {{-- Wedding / Event Date --}}
                        <div>
                            <label for="booking-date" class="mb-1 block text-[11px] font-semibold text-ink">Wedding / Event Date</label>
                            <input id="booking-date" type="date" name="wedding_date" data-booking-date
                                   value="{{ old('wedding_date', $selectedDate) }}" min="{{ now()->toDateString() }}"
                                   class="h-10 w-full rounded-lg border border-line bg-[#fbf8f6] px-3 text-[12.5px] text-ink outline-none transition focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">
                            @error('wedding_date')
                                <p class="mt-1 text-[10.5px] font-medium text-[#b3303f]">{{ $message }}</p>
                            @enderror
                            <p data-date-status class="mt-1 flex items-center gap-1 text-[10.5px] font-medium {{ $isAvailableOnSelectedDate ? 'text-success-ink' : 'text-[#b3303f]' }}">
                                @if ($selectedDate)
                                    {{ $isAvailableOnSelectedDate ? '✓ Date currently open on studio calendar' : '✕ Date is locked/booked — choose another date' }}
                                @else
                                    Select a date or pick from the live calendar
                                @endif
                            </p>
                        </div>

                        {{-- Select Desired Package --}}
                        <div>
                            <label for="booking-package" class="mb-1 block text-[11px] font-semibold text-ink">Select Desired Package</label>
                            <div class="relative">
                                <select id="booking-package" name="package_tier" data-booking-package
                                        class="h-10 w-full cursor-pointer appearance-none rounded-lg border border-line bg-[#fbf8f6] pl-3 pr-8 text-[12px] font-medium text-ink outline-none transition focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">
                                    @php $selectedTier = old('package_tier', $packages[0]['tier'] ?? 'Signature'); @endphp
                                    @foreach ($packages as $pkg)
                                        <option value="{{ $pkg['tier'] }}" data-key="{{ $pkg['key'] }}" data-price="{{ $pkg['price'] }}" @selected($selectedTier === $pkg['tier'])>
                                            {{ $pkg['name'] }} &mdash; LKR {{ number_format($pkg['price']) }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" :size="13" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-muted" />
                            </div>
                            @error('package_tier')
                                <p class="mt-1 text-[10.5px] font-medium text-[#b3303f]">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Event Venue / City --}}
                        <div>
                            <label for="booking-venue" class="mb-1 block text-[11px] font-semibold text-ink">Event Venue / City</label>
                            <input id="booking-venue" type="text" name="event_venue" value="{{ old('event_venue', $defaultVenue) }}"
                                   placeholder="e.g. Cinnamon Grand Colombo"
                                   class="h-10 w-full rounded-lg border border-line bg-[#fbf8f6] px-3 text-[12.5px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">
                            @error('event_venue')
                                <p class="mt-1 text-[10.5px] font-medium text-[#b3303f]">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Contact details --}}
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-1">
                            <div>
                                <label for="booking-name" class="mb-1 block text-[11px] font-semibold text-ink">Couple / Contact Name <span class="text-[#c43d4b]">*</span></label>
                                <input id="booking-name" type="text" name="couple_name" required
                                       value="{{ old('couple_name', $authUser?->name ?? '') }}"
                                       placeholder="e.g. Amaya & Kavinda"
                                       class="h-10 w-full rounded-lg border border-line bg-[#fbf8f6] px-3 text-[12.5px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">
                                @error('couple_name')
                                    <p class="mt-1 text-[10.5px] font-medium text-[#b3303f]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="booking-email" class="mb-1 block text-[11px] font-semibold text-ink">Email <span class="text-[#c43d4b]">*</span></label>
                                    <input id="booking-email" type="email" name="email" required
                                           value="{{ old('email', $authUser?->email ?? '') }}"
                                           placeholder="you@example.lk"
                                           class="h-10 w-full rounded-lg border border-line bg-[#fbf8f6] px-2.5 text-[12px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">
                                    @error('email')
                                        <p class="mt-1 text-[10.5px] font-medium text-[#b3303f]">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="booking-phone" class="mb-1 block text-[11px] font-semibold text-ink">Phone <span class="text-[#c43d4b]">*</span></label>
                                    <input id="booking-phone" type="tel" name="phone" required
                                           value="{{ old('phone', $authUser?->phone ?? '') }}"
                                           placeholder="+94 77 ..."
                                           class="h-10 w-full rounded-lg border border-line bg-[#fbf8f6] px-2.5 text-[12px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">
                                    @error('phone')
                                        <p class="mt-1 text-[10.5px] font-medium text-[#b3303f]">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Special Nuptial Details --}}
                        <div>
                            <label for="booking-message" class="mb-1 block text-[11px] font-semibold text-ink">Special Nuptial Details (Optional)</label>
                            <textarea id="booking-message" name="message" rows="3" data-booking-message
                                      placeholder="Mention Nekath Poruwa timings, estimated guest count, special requirements..."
                                      class="w-full rounded-lg border border-line bg-[#fbf8f6] p-3 text-[12px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">{{ old('message') }}</textarea>
                            @error('message')
                                <p class="mt-1 text-[10.5px] font-medium text-[#b3303f]">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Live Package Total & 20% Deposit Summary --}}
                        <div class="rounded-xl bg-[#fbf8f6] p-3.5 text-[11.5px]">
                            <div class="flex items-center justify-between text-ink">
                                <span class="text-muted">Selected Package Total</span>
                                <strong data-summary-total class="font-bold text-ink">LKR {{ number_format($initialTotal) }}</strong>
                            </div>
                            <div class="mt-1.5 flex items-center justify-between text-wine-dark">
                                <span class="text-muted">Reservation Deposit (20%)</span>
                                <strong data-summary-deposit class="font-bold">LKR {{ number_format($initialDeposit) }}</strong>
                            </div>
                            @if ($hasBudgetLimit)
                                <div class="mt-1.5 flex items-center justify-between border-t border-line/60 pt-1.5 {{ $remainingBudget < 0 ? 'text-[#9c2b2e]' : 'text-ink' }}">
                                    <span class="text-muted">Remaining Wedding Budget</span>
                                    <strong data-budget-remaining class="font-bold">
                                        {{ $remainingBudget < 0 ? '- LKR '.number_format(abs($remainingBudget)) : 'LKR '.number_format($remainingBudget) }}
                                    </strong>
                                </div>
                            @endif
                            <p class="mt-2 border-t border-line/70 pt-2 text-[10px] leading-snug text-muted-2">
                                Remaining 80% split into pre-wedding milestone &amp; final delivery approval.
                            </p>
                        </div>

                        @if (auth()->check() && auth()->user()?->role === 'couple')
                            <p class="text-[10.5px] leading-snug text-muted">
                                Your request will be tracked in
                                <a href="{{ route('workspace.bookings.index') }}" class="font-semibold text-wine-dark hover:underline">My Bookings</a>
                                where you can pay the deposit after the vendor accepts.
                            </p>
                        @endif

                        @if ($hasBudgetLimit)
                            <div data-budget-warning
                                 role="alert"
                                 @if (! $initialOverBudget) hidden @endif
                                 class="rounded-xl border border-[#f0c78b] bg-[#fdf5e6] px-3.5 py-2.5 text-[11px] leading-snug text-[#7a4b10]">
                                <div class="flex items-start gap-2">
                                    <x-ws.icon name="circle-alert" :size="14" class="mt-0.5 shrink-0 text-[#9b6114]" />
                                    <div>
                                        <p class="font-semibold text-[#6e420b]">Exceeds Remaining Wedding Budget</p>
                                        <p class="mt-0.5" data-budget-warning-text>
                                            This package (LKR {{ number_format($initialTotal) }}) exceeds your remaining budget ({{ $remainingBudget < 0 ? '-LKR '.number_format(abs($remainingBudget)) : 'LKR '.number_format($remainingBudget) }}) by LKR {{ number_format($initialOverBy) }}. You can still send a request or <a href="{{ route('workspace.weddings') }}" class="font-semibold underline">update your limit</a>.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if (auth()->check() && auth()->user()?->role === 'couple')
                            <p class="text-[10.5px] leading-snug text-muted">
                                Your request will be tracked in
                                <a href="{{ route('workspace.bookings.index') }}" class="font-semibold text-wine-dark hover:underline">My Bookings</a>
                                where you can pay the deposit after the vendor accepts.
                            </p>
                        @endif

                        @if ($authUser && ! in_array((string) ($authUser->role ?? ''), ['vendor', 'admin'], true))
                            <button type="submit" data-booking-submit
                                    class="btn btn-primary h-11 rounded-lg text-[12.5px] shadow-sm">
                                <x-icon name="send" :size="14" /> Send Direct Booking Request
                            </button>
                        @elseif (! $authUser)
                            <a href="{{ route('login') }}" data-booking-submit
                               class="btn btn-primary inline-flex h-11 items-center justify-center gap-2 rounded-lg text-[12.5px] shadow-sm">
                                <x-icon name="send" :size="14" /> Sign in to send a booking request
                            </a>
                            <p class="text-[10.5px] leading-snug text-muted">
                                Booking requests are tracked in My Bookings, so please sign in as a couple first.
                            </p>
                        @else
                            <p class="rounded-xl border border-line/70 bg-[#fbf8f6] px-3.5 py-2.5 text-[11px] leading-snug text-muted">
                                Only couple accounts can send booking requests from a vendor profile.
                            </p>
                        @endif

                        @if (! auth()->check() || auth()->user()?->role === 'couple')
                            <a href="{{ route('workspace.messages', ['vendor' => $vendor->slug]) }}"
                               data-chat-open-vendor="{{ $vendor->slug }}"
                               class="btn btn-soft h-10 rounded-lg border border-line/80 bg-white text-[12px] text-ink hover:bg-chip">
                                <x-ws.icon name="message" :size="14" class="text-wine" /> Message Artisan
                            </a>
                        @endif
                    </form>

                    {{-- Escrow & SLA guarantees --}}
                    <ul class="mt-4 space-y-2 border-t border-line/70 pt-4 text-[10.5px] leading-snug text-muted">
                        <li class="flex items-start gap-2">
                            <x-icon name="shield-check" :size="13" class="mt-0.5 shrink-0 text-success-ink" />
                            <span><strong class="font-semibold text-ink">WeddingSphere Escrow:</strong> 100% deposit protected until contract signature</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <x-icon name="calendar" :size="13" class="mt-0.5 shrink-0 text-gold-ink" />
                            <span><strong class="font-semibold text-ink">Free Rescheduling:</strong> Flexible date moves if wedding venue shifts</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <x-icon name="zap" :size="13" class="mt-0.5 shrink-0 text-wine" />
                            <span><strong class="font-semibold text-ink">Fast Response:</strong> Studio typically responds within 4 hours</span>
                        </li>
                    </ul>
                </div>

                {{-- Saved Booking Requests for This Studio (persisted Booking records) --}}
                <div data-recent-inquiries-section
<<<<<<< HEAD
                     @if (($recentBookings ?? collect())->isEmpty()) hidden @endif
=======
                     @if ($recentInquiries->isEmpty() && ($recentBookings ?? collect())->isEmpty()) hidden @endif
>>>>>>> main
                     class="rounded-2xl border border-line/70 bg-white p-5 shadow-[0_10px_28px_rgba(92,19,46,.05)]">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-[9px] font-bold uppercase tracking-[.08em] text-wine-dark/80">Saved to Database</span>
                            <h3 class="mt-0.5 text-[13.5px] font-bold text-ink">Your Recent Requests</h3>
                        </div>
                        <span class="rounded-full bg-chip px-2 py-0.5 text-[10px] font-bold text-wine-dark" data-recent-inquiries-count>
<<<<<<< HEAD
                            {{ ($recentBookings ?? collect())->count() }}
=======
                            {{ $recentInquiries->count() + ($recentBookings ?? collect())->count() }}
>>>>>>> main
                        </span>
                    </div>

                    <div data-recent-inquiries-list class="mt-3 space-y-2.5">
                        @foreach (($recentBookings ?? collect()) as $bk)
<<<<<<< HEAD
=======
                            @php
                                $bkMeta = $bk->statusMeta();
                                $bkCls = match ($bkMeta['tone']) {
                                    'green' => 'bg-success-bg text-success-ink',
                                    'red' => 'bg-[#fde3e3] text-[#b3303f]',
                                    'wine' => 'bg-wine text-white',
                                    default => 'bg-gold-bg text-gold-ink',
                                };
                            @endphp
                            <div class="rounded-xl border border-line/70 bg-[#fbf8f6] p-3 text-[11px]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-[10.5px] font-bold text-wine-dark">
                                        {{ $bk->reference_code }}
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold {{ $bkCls }}">
                                        {{ $bkMeta['label'] }}
                                    </span>
                                </div>
                                <p class="mt-1.5 font-semibold text-ink">{{ $bk->package_name_snapshot }}</p>
                                <p class="mt-0.5 text-muted">
                                    {{ $bk->event_date?->format('M d, Y') ?: 'Date flexible' }}
                                    @if ($bk->venue_name)
                                        &bull; {{ $bk->venue_name }}
                                    @endif
                                </p>
                                <div class="mt-1.5 flex items-center justify-between border-t border-line/60 pt-1.5 text-[10.5px]">
                                    <span class="font-semibold text-ink">LKR {{ number_format((float) $bk->total_amount) }}</span>
                                    <span class="text-muted">Deposit: LKR {{ number_format((float) $bk->deposit_amount) }}</span>
                                </div>
                                <a href="{{ route('workspace.bookings.index', ['highlight' => $bk->reference_code]) }}" class="mt-2 inline-block font-semibold text-wine-dark hover:underline">
                                    Track in My Bookings
                                </a>
                            </div>
                        @endforeach
                        @foreach ($recentInquiries as $inq)
>>>>>>> main
                            @php
                                $bkMeta = $bk->statusMeta();
                                $bkCls = match ($bkMeta['tone']) {
                                    'green' => 'bg-success-bg text-success-ink',
                                    'red' => 'bg-[#fde3e3] text-[#b3303f]',
                                    'wine' => 'bg-wine text-white',
                                    default => 'bg-gold-bg text-gold-ink',
                                };
                            @endphp
                            <div class="rounded-xl border border-line/70 bg-[#fbf8f6] p-3 text-[11px]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-[10.5px] font-bold text-wine-dark">
                                        {{ $bk->reference_code }}
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold {{ $bkCls }}">
                                        {{ $bkMeta['label'] }}
                                    </span>
                                </div>
                                <p class="mt-1.5 font-semibold text-ink">{{ $bk->package_name_snapshot }}</p>
                                <p class="mt-0.5 text-muted">
                                    {{ $bk->event_date?->format('M d, Y') ?: 'Date flexible' }}
                                    @if ($bk->venue_name)
                                        &bull; {{ $bk->venue_name }}
                                    @endif
                                </p>
                                <div class="mt-1.5 flex items-center justify-between border-t border-line/60 pt-1.5 text-[10.5px]">
                                    <span class="font-semibold text-ink">LKR {{ number_format((float) $bk->total_amount) }}</span>
                                    <span class="text-muted">Deposit: LKR {{ number_format((float) $bk->deposit_amount) }}</span>
                                </div>
                                <a href="{{ route('workspace.bookings.index', ['highlight' => $bk->reference_code]) }}" class="mt-2 inline-block font-semibold text-wine-dark hover:underline">
                                    Track in My Bookings
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Studio Location Card --}}
                <div class="rounded-2xl border border-line/70 bg-white p-5 shadow-[0_10px_28px_rgba(92,19,46,.05)]">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-[13px] font-bold text-ink">Studio Location</h3>
                        <span class="text-[11px] font-semibold text-gold-ink">{{ $vendor->location_label }}</span>
                    </div>
                    <p class="mt-1 text-[11px] text-muted">
                        {{ $vendor->contact_phone ?: '+94 11 750 2025' }}
                        @if ($vendor->contact_email)
                            &bull; {{ $vendor->contact_email }}
                        @endif
                    </p>

                    {{-- Clean stylized map card matching the mockup --}}
                    <div class="relative mt-3 h-[140px] overflow-hidden rounded-xl border border-line/70 bg-[#eef4f2]">
                        <svg viewBox="0 0 360 150" class="size-full" aria-hidden="true">
                            <rect width="360" height="150" fill="#eaf1ef"/>
                            <path d="M0 110 C60 100, 95 135, 165 115 C235 95, 290 130, 360 105 L360 150 L0 150 Z" fill="#d4e6ea"/>
                            <path d="M-10 35 L370 55 M-10 85 L370 72 M110 -10 L90 160 M230 -10 L255 160" stroke="#ffffff" stroke-width="6" fill="none"/>
                            <path d="M35 15 L325 135 M295 10 L70 140" stroke="#f7ece8" stroke-width="3" fill="none"/>
                            <circle cx="180" cy="64" r="18" fill="#732f46" fill-opacity="0.16"/>
                            <circle cx="180" cy="64" r="6" fill="#5c132e" stroke="#ffffff" stroke-width="2.5"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center pt-10">
                            <button type="button" data-book-appointment
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-white/95 px-3 py-1.5 text-[11px] font-semibold text-ink shadow-md backdrop-blur-xs transition hover:bg-wine-dark hover:text-white">
                                <x-icon name="map-pin" :size="12" /> Visit Studio By Appointment
                            </button>
                        </div>
                    </div>
                </div>

            </aside>
        </div>
    </div>
</div>

{{-- Portfolio Fullscreen Lightbox --}}
<div data-lightbox hidden class="ux-modal-backdrop" role="dialog" aria-modal="true" aria-label="Vendor portfolio gallery">
    <div class="relative w-full max-w-[920px] overflow-hidden rounded-2xl bg-ink text-white shadow-2xl">
        <button type="button" data-lightbox-close aria-label="Close gallery"
                class="absolute right-4 top-4 z-10 inline-flex size-9 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur-xs transition hover:bg-white/30">
            <x-icon name="x" :size="16" />
        </button>

        <div class="relative flex aspect-[16/10] items-center justify-center bg-black/50">
            <img data-lightbox-img src="" alt="" class="size-full object-cover">
            <button type="button" data-lightbox-prev aria-label="Previous photo"
                    class="absolute left-3 top-1/2 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/20 text-white backdrop-blur-xs transition hover:bg-white/35">
                <x-icon name="chevron-left" :size="18" />
            </button>
            <button type="button" data-lightbox-next aria-label="Next photo"
                    class="absolute right-3 top-1/2 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/20 text-white backdrop-blur-xs transition hover:bg-white/35">
                <x-icon name="chevron-right" :size="18" />
            </button>
        </div>

        <div class="flex items-center justify-between gap-3 px-5 py-3.5 text-[12px]">
            <div>
                <strong data-lightbox-label class="block font-serif text-[16px] text-white"></strong>
                <span data-lightbox-sub class="text-white/75"></span>
            </div>
            <span data-lightbox-counter class="rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold"></span>
        </div>
    </div>
</div>

{{-- Toast feedback --}}
<div data-toast role="status" aria-live="polite" class="ux-toast"></div>
@endsection
