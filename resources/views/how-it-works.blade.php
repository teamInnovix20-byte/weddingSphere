{{--
    Dedicated "How It Works" Walkthrough Page (Member 1).
    Built with layouts.app and existing <x-icon> components to match WeddingSphere's theme.
--}}
@extends('layouts.app')

@section('title', 'How It Works - WeddingSphere')

@section('content')
@php
    $coupleSteps = [
        [
            'num'   => '01',
            'icon'  => 'calendar',
            'badge' => 'Wedding Setup',
            'title' => 'Create Your Celebration Profile',
            'desc'  => 'Set your target wedding date, preferred district, guest capacity, estimated LKR budget, and auspicious Nekath ceremony timings in minutes.',
            'points' => ['Single or multi-day Poruwa & Gala itinerary', 'Sync Nekath timings across all vendors'],
        ],
        [
            'num'   => '02',
            'icon'  => 'search',
            'badge' => 'Curated Discovery',
            'title' => 'Browse, Filter & Compare Vendors',
            'desc'  => 'Search verified Sri Lankan professionals across 22 wedding categories by province, LKR budget, live date availability, and verified couple reviews.',
            'points' => ['Real-time calendar availability filtering', 'Side-by-side vendor shortlist comparison'],
        ],
        [
            'num'   => '03',
            'icon'  => 'shield-check',
            'badge' => 'Milestone Escrow',
            'title' => 'Request Quotes & Lock Your Date',
            'desc'  => 'Send structured inquiries, finalize custom packages, lock your date on the vendor calendar, and protect deposits under transparent escrow milestones.',
            'points' => ['Automated date lock upon confirmation', 'Direct couple-to-artisan messaging'],
        ],
        [
            'num'   => '04',
            'icon'  => 'users',
            'badge' => 'Guests & Invites',
            'title' => 'Send Digital Invites & Track RSVPs',
            'desc'  => 'Design bespoke block-based invitations in English, Sinhala, or Tamil, track household RSVPs and dietary preferences, and assign seating tables effortlessly.',
            'points' => ['Unique per-household RSVP portal links', 'CSV guest import, export & dispatch monitor'],
        ],
    ];

    $vendorSteps = [
        [
            'num'   => '01',
            'icon'  => 'store',
            'badge' => 'Role-Matched Onboarding',
            'title' => 'Join as Portfolio, Service, or Rental',
            'desc'  => 'Select your business classification—Portfolio-Based, Performance & Service, or Equipment & Rental—so your portal loads the exact tools your craft needs.',
            'points' => ['Tailored dashboards per vendor classification', 'Submit BR / NIC verification once'],
        ],
        [
            'num'   => '02',
            'icon'  => 'award',
            'badge' => 'Quality Assurance',
            'title' => 'Complete Verification & Storefront',
            'desc'  => 'Upload your showcase gallery, packages & deliverables, or rental inventory quantities. Approved profiles go live in the island-wide directory.',
            'points' => ['Custom LKR packages & deliverable lists', 'Live storefront preview & reviews showcase'],
        ],
        [
            'num'   => '03',
            'icon'  => 'clock',
            'badge' => 'Calendar & Chat',
            'title' => 'Manage Inquiries & Master Calendar',
            'desc'  => 'Accept or decline booking requests in one click, chat directly with engaged couples, and block peak Nekath dates on your Master Booking Calendar.',
            'points' => ['Zero double-bookings with date locks', 'Instant inquiry alerts & response tracking'],
        ],
        [
            'num'   => '04',
            'icon'  => 'landmark',
            'badge' => 'Escrow Settlements',
            'title' => 'Track Invoices & Bank Payouts',
            'desc'  => 'Monitor every confirmed contract, view deposits secured in escrow, print itemized LKR invoices, and receive milestone transfers directly to your Sri Lankan bank.',
            'points' => ['Transparent fee & settlement breakdown', 'Downloadable CSV ledger & print receipts'],
        ],
    ];

    $escrowPillars = [
        [
            'icon'  => 'lock',
            'tone'  => 'bg-[#f8e7ec] text-wine',
            'title' => '1. Advance Secured Upfront',
            'desc'  => 'When a vendor confirms your wedding date, the agreed booking deposit is recorded safely in milestone escrow—protecting both couple and artisan.',
        ],
        [
            'icon'  => 'clock',
            'tone'  => 'bg-gold-bg text-gold-ink',
            'title' => '2. Protected Until Milestones',
            'desc'  => 'Funds remain tracked against clear wedding milestones and auspicious ceremony dates so expectations stay crystal clear on both sides.',
        ],
        [
            'icon'  => 'landmark',
            'tone'  => 'bg-success-bg text-success-ink',
            'title' => '3. Direct LKR Bank Settlement',
            'desc'  => 'Once milestones complete, net payouts (Gross minus transparent platform fee) settle directly into the vendor’s linked Commercial, Sampath, or HNB account.',
        ],
    ];
@endphp

{{-- ================================================================
     1. HERO SECTION
     ================================================================ --}}
<section class="pb-12 pt-8 sm:pb-16 sm:pt-12">
    <div class="ws-container">
        <div class="mx-auto max-w-[780px] text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-bg px-3.5 py-1.5 text-[10.5px] font-semibold text-gold-ink shadow-xs">
                <x-icon name="sparkles" :size="12" /> Step-by-Step Platform Walkthrough
            </span>

            <h1 class="mt-4 font-serif text-[34px] font-bold leading-[1.12] tracking-tight text-ink sm:text-[44px] lg:text-[48px]">
                From First Search to
                <em class="font-semibold italic text-wine">Sacred Celebration.</em>
            </h1>

            <p class="mx-auto mt-4 max-w-[620px] text-[14px] leading-[1.7] text-muted">
                Whether you are a bride and groom orchestrating a multi-day Poruwa &amp; Gala wedding or a Sri Lankan artisan
                managing bookings and escrow payouts, here is how WeddingSphere connects every step in one place.
            </p>

            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('portal.choose', 'couple') }}" class="btn btn-primary w-full px-6 sm:w-auto">
                    <x-icon name="heart" :size="14" /> Start Planning as a Couple
                </a>
                <a href="{{ route('portal.choose', 'vendor') }}" class="btn btn-soft w-full px-6 sm:w-auto">
                    <x-icon name="store" :size="14" /> Join as a Vendor
                </a>
                <a href="{{ route('vendors.explore') }}" class="inline-flex h-[42px] items-center justify-center gap-1.5 rounded-md px-4 text-[12.5px] font-semibold text-wine transition hover:bg-chip">
                    <x-icon name="compass" :size="14" /> Browse Vendors
                </a>
            </div>
        </div>
    </div>
</section>

{{-- ================================================================
     2. FOR COUPLES — 4-STEP PLANNING FLOW
     ================================================================ --}}
<section id="for-couples" class="border-y border-line/70 bg-bg-soft/80 py-14 sm:py-16">
    <div class="ws-container">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">For Couples &amp; Planners</span>
                <h2 class="mt-1.5 font-serif text-[28px] font-bold leading-[1.15] text-ink sm:text-[32px]">
                    How Couples Plan on WeddingSphere
                </h2>
            </div>
            <p class="max-w-[380px] text-[12px] leading-[1.6] text-muted md:text-right">
                Four connected stages covering vendor discovery, booking locks, digital invitations, and guest seating.
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
            @foreach ($coupleSteps as $step)
                <article class="flex flex-col rounded-2xl border border-line/70 bg-white p-6 shadow-[0_10px_28px_rgba(92,19,46,.05)] transition duration-200 hover:-translate-y-1 hover:shadow-[0_16px_36px_rgba(92,19,46,.1)]">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-wine text-[12px] font-bold text-white shadow-xs">
                                {{ $step['num'] }}
                            </span>
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-bg-soft text-wine">
                                <x-icon :name="$step['icon']" :size="17" />
                            </span>
                        </div>
                        <span class="rounded-full bg-chip px-2.5 py-1 text-[10px] font-semibold text-wine">
                            {{ $step['badge'] }}
                        </span>
                    </div>

                    <h3 class="mt-5 text-[15px] font-bold text-ink">
                        {{ $step['title'] }}
                    </h3>
                    <p class="mt-2 flex-1 text-[12px] leading-[1.65] text-muted">
                        {{ $step['desc'] }}
                    </p>

                    <ul class="mt-4 space-y-1.5 border-t border-line/70 pt-3.5 text-[11px] font-medium text-ink">
                        @foreach ($step['points'] as $point)
                            <li class="flex items-start gap-1.5">
                                <x-icon name="check" :size="13" class="mt-0.5 shrink-0 text-success-ink" />
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ================================================================
     3. FOR VENDORS — 4-STEP ARTISAN FLOW
     ================================================================ --}}
<section id="for-vendors" class="py-14 sm:py-16">
    <div class="ws-container">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">For Businesses &amp; Artisans</span>
                <h2 class="mt-1.5 font-serif text-[28px] font-bold leading-[1.15] text-ink sm:text-[32px]">
                    How Vendors Grow on WeddingSphere
                </h2>
            </div>
            <p class="max-w-[380px] text-[12px] leading-[1.6] text-muted md:text-right">
                Tailored dashboards for Portfolio-Based creatives, Performance teams, and Equipment Rental suppliers.
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
            @foreach ($vendorSteps as $step)
                <article class="flex flex-col rounded-2xl border border-line/70 bg-bg-soft/65 p-6 transition duration-200 hover:-translate-y-1 hover:bg-white hover:shadow-[0_16px_36px_rgba(92,19,46,.08)]">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-wine-dark text-[12px] font-bold text-white shadow-xs">
                                {{ $step['num'] }}
                            </span>
                            <span class="inline-flex size-9 items-center justify-center rounded-lg bg-white text-wine shadow-2xs">
                                <x-icon :name="$step['icon']" :size="17" />
                            </span>
                        </div>
                        <span class="rounded-full bg-gold-bg px-2.5 py-1 text-[10px] font-semibold text-gold-ink">
                            {{ $step['badge'] }}
                        </span>
                    </div>

                    <h3 class="mt-5 text-[15px] font-bold text-ink">
                        {{ $step['title'] }}
                    </h3>
                    <p class="mt-2 flex-1 text-[12px] leading-[1.65] text-muted">
                        {{ $step['desc'] }}
                    </p>

                    <ul class="mt-4 space-y-1.5 border-t border-line/70 pt-3.5 text-[11px] font-medium text-ink">
                        @foreach ($step['points'] as $point)
                            <li class="flex items-start gap-1.5">
                                <x-icon name="check" :size="13" class="mt-0.5 shrink-0 text-wine" />
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ================================================================
     4. MILESTONE ESCROW OVERVIEW
     ================================================================ --}}
<section class="border-t border-line/70 bg-bg-soft/80 py-14 sm:py-16">
    <div class="ws-container">
        <div class="mx-auto max-w-[560px] text-center">
            <span class="block text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">SafeHaven™ Trust</span>
            <h2 class="mt-2 font-serif text-[27px] font-bold leading-[1.18] text-ink sm:text-[32px]">
                Transparent LKR Milestone Protection
            </h2>
            <p class="mt-2 text-[12.5px] leading-[1.6] text-muted">
                Every booking inquiry moves through verified calendar locks and clear LKR payout milestones.
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
            @foreach ($escrowPillars as $pillar)
                <article class="rounded-2xl border border-line/70 bg-white p-6 shadow-[0_8px_24px_rgba(92,19,46,.05)]">
                    <span class="inline-flex size-10 items-center justify-center rounded-lg {{ $pillar['tone'] }}">
                        <x-icon :name="$pillar['icon']" :size="18" />
                    </span>
                    <h3 class="mt-4 text-[15px] font-bold text-ink">{{ $pillar['title'] }}</h3>
                    <p class="mt-2 text-[12px] leading-[1.65] text-muted">{{ $pillar['desc'] }}</p>
                </article>
            @endforeach
        </div>

        {{-- Bottom CTA Banner --}}
        <div class="mt-10 flex flex-col items-start justify-between gap-5 rounded-2xl border border-line bg-white p-6 shadow-[0_14px_34px_rgba(92,19,46,.07)] sm:flex-row sm:items-center sm:p-8">
            <div class="max-w-[540px]">
                <h3 class="font-serif text-[22px] font-bold text-wine-dark sm:text-[25px]">
                    Ready to Begin Your WeddingSphere Journey?
                </h3>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Choose your couple planning workspace or register your wedding business, or browse our FAQ for quick answers.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('portal.index') }}" class="btn btn-primary w-full px-5 sm:w-auto">
                    Get Started <x-icon name="arrow-right" :size="14" />
                </a>
                <a href="{{ route('faq') }}" class="btn btn-soft w-full px-5 sm:w-auto">
                    Help &amp; FAQ
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
