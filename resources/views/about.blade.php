{{--
    About Us page (Member 1).
    Built with layouts.app (shared header + footer) and existing <x-ws.*>, <x-icon>, and <x-bg-image> components.
--}}
@extends('layouts.app')

@section('title', 'About Us - WeddingSphere')

@section('content')
@php
    $stats = [
        ['value' => '2,120+',    'label' => 'Vetted Artisans',    'sub' => 'Strict background verified'],
        ['value' => 'LKR 162M+', 'label' => 'Escrow Protected',   'sub' => 'CBSL-compliant custody'],
        ['value' => '99.8%',     'label' => 'Nekath Punctuality', 'sub' => 'Auspicious minute alignment'],
        ['value' => '25',        'label' => 'Districts Covered',  'sub' => 'From Jaffna to Galle Fort'],
    ];

    $coupleBenefits = [
        [
            'title' => 'Transparent LKR Pricing Without Diaspora Inflation',
            'desc'  => 'Guaranteed standardized rates locked in sovereign contracts with no hidden markups.',
        ],
        [
            'title' => 'Poruwa Astrological Timing Compliance',
            'desc'  => 'Live coordinator sync with certified Poruwa Gurunanses ensuring exact auspicious Nekath minute execution.',
        ],
        [
            'title' => 'Multilingual Digital Letterpress RSVPs',
            'desc'  => 'Bespoke guest portal supporting English, Sinhala, and Tamil with dietary and accommodation logistics.',
        ],
        [
            'title' => 'CBSL-Supervised Milestone Disbursements',
            'desc'  => 'Funds are held safely in verified escrow until you personally approve stage completions.',
        ],
    ];

    $vendorBenefits = [
        [
            'title' => 'Guaranteed Payment Security via SafeHaven™ Escrow',
            'desc'  => '100% deposit locked upfront into licensed institutional custody before rehearsals commence.',
        ],
        [
            'title' => 'Zero Payment Chasing Post-Ceremony',
            'desc'  => 'Direct CBSL CEFT electronic wire to your account within 24 hours of milestone sign-off.',
        ],
        [
            'title' => 'Global Diaspora Exposure & Direct Inquiries',
            'desc'  => 'Verified profiles accessed by qualified high-intent couples across UK, Australia, UAE, and North America.',
        ],
        [
            'title' => 'Curated Portfolios & Verified Nuptial Reviews',
            'desc'  => 'Showcase high-resolution media dossiers with verified client attestations.',
        ],
    ];

    $guardians = [
        [
            'icon'   => 'music',
            'title'  => 'Magul Bera & Vannam',
            'desc'   => 'Preserving hereditary Kandyan and Ruhunu drumming clans. Every percussive cadence honors divine invocations precisely synchronised with the Nekath minute.',
            'footer' => '34 Verified Drumming Clans',
        ],
        [
            'icon'   => 'building',
            'title'  => 'Poruwa Gurunanses',
            'desc'   => 'We certify traditional officiants who conduct Ashtaka chants, pirith chanting, and holy thread rites strictly in authentic ancestral cadence.',
            'footer' => 'Pedigreed Lineages',
        ],
        [
            'icon'   => 'crown',
            'title'  => 'Gold-Thread Osariya',
            'desc'   => 'Direct connections to Dumbara handloom weavers and Nilame regalia gold-thread embroiderers, reviving traditional bridal craft without synthetic shortcuts.',
            'footer' => 'Dumbara Handcraft Master',
        ],
        [
            'icon'   => 'flower',
            'title'  => 'Eco-Conscious Mandaps',
            'desc'   => 'Sustainable floral architecture using indigenous wet-zone lotus flowers, coconut palms (Gokkola), and naturally biodegradable ceremonial decor.',
            'footer' => 'Zero Floral Foam Mandate',
        ],
    ];

    $escrowPhases = [
        [
            'phase'  => 'Phase 01',
            'num'    => '1',
            'title'  => 'Deposit Locked in Vault',
            'desc'   => 'Your booking commitment is safely held in designated escrow client accounts with Commercial Bank of Ceylon & Hatton National Bank (HNB). Vendors see confirmed funds without holding access.',
            'icon'   => 'landmark',
            'footer' => 'Bank-Grade Escrow Vault',
        ],
        [
            'phase'  => 'Phase 02',
            'num'    => '2',
            'title'  => 'Milestone Sign-Off',
            'desc'   => 'Payments release only upon milestone criteria: e.g., Outfit Trial Approved (30%), Mandap Setup Completed on-site (40%), and Post-Wedding Delivery of Final Albums (30%).',
            'icon'   => 'file-lock',
            'footer' => 'Dual Digital Authentication',
        ],
        [
            'phase'  => 'Phase 03',
            'num'    => '3',
            'title'  => '100% Guaranteed Relief',
            'desc'   => 'In the rare event of vendor non-performance or weather displacement, our concierge immediate dispatch steps in or your escrow capital is refunded without bureaucratic delay.',
            'icon'   => 'shield-check',
            'footer' => 'Sovereign Consumer Shield',
        ],
    ];

    $certifications = [
        ['icon' => 'landmark',     'title' => 'CBSL Fintech Regulated',  'sub' => 'Central Bank Framework #WS-2024'],
        ['icon' => 'globe',        'title' => 'SLTDA Partner',           'sub' => 'Sri Lanka Tourism Development Authority'],
        ['icon' => 'plane',        'title' => 'CAA Drone Certified',     'sub' => 'Civil Aviation Authority Aerial Media Guild'],
    ];
@endphp

{{-- ================================================================
     1. HERO + 3-PHOTO EDITORIAL GALLERY + STATS BAR
     ================================================================ --}}
<section class="pb-14 pt-10 sm:pt-14">
    <div class="ws-container text-center">
        <x-ws.badge tone="gold" icon="sparkles" class="px-3.5 py-1.5">
            Crafting Sacred Celebrations Across Sri Lanka
        </x-ws.badge>

        <h1 class="mx-auto mt-5 max-w-[660px] font-serif text-[34px] font-bold leading-[1.12] tracking-tight text-ink sm:text-[46px]">
            Where Sacred Tradition Meets Modern
            <em class="font-semibold italic text-wine">Elegance</em>
        </h1>

        <p class="mx-auto mt-4 max-w-[560px] text-[13.5px] leading-[1.7] text-muted">
            WeddingSphere is Sri Lanka&rsquo;s pioneering nuptial ecosystem&mdash;connecting discerning couples with
            verified heritage artisans, colonial estates, and sacred ceremonial masters under an uncompromised escrow trust framework.
        </p>

        {{-- Action buttons matching existing site naming --}}
        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <x-ws.btn variant="primary" size="lg" href="{{ route('vendors.explore') }}" iconRight="arrow-right" class="px-6">
                Explore Vendors
            </x-ws.btn>
            <x-ws.btn variant="outline" size="lg" href="#escrow-security" icon="shield-check" class="px-5">
                Our Escrow Security Promise
            </x-ws.btn>
        </div>

        {{-- 3-Photo Editorial Collage --}}
        <div class="mt-10 grid grid-cols-1 items-end gap-4 md:grid-cols-[1fr_1.45fr_1fr] md:gap-5">
            <div class="group relative hidden h-[200px] overflow-hidden rounded-2xl border border-line/70 bg-gradient-to-br from-[#c9a27e] to-[#5c132e] shadow-md md:block">
                <x-bg-image src="images/vendors/floral-poruwa-decor.jpg" />
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/35 via-transparent to-transparent"></div>
            </div>

            <div class="group relative h-[250px] overflow-hidden rounded-2xl border border-line/70 bg-gradient-to-br from-[#9e5b68] to-[#5c132e] shadow-[0_20px_48px_rgba(92,19,46,.22)] sm:h-[280px]">
                <x-bg-image src="images/vendors/photo-kandyan-poruwa.jpg" />
                <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,transparent_40%,rgba(42,26,31,.82)_100%)]"></div>
                <div class="relative z-10 flex h-full flex-col justify-end p-5 text-left text-white">
                    <span class="text-[9px] font-bold uppercase tracking-[.12em] text-gold-bg">Sacred Sanctuary</span>
                    <p class="mt-1 font-serif text-[19px] font-semibold leading-snug sm:text-[21px]">
                        Preserving 2,500 Years of Ceremonial Grace
                    </p>
                </div>
            </div>

            <div class="group relative hidden h-[200px] overflow-hidden rounded-2xl border border-line/70 bg-gradient-to-br from-[#d2b48c] to-[#732f46] shadow-md md:block">
                <x-bg-image src="images/vendors/photo-tea-highlands.jpg" />
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/35 via-transparent to-transparent"></div>
            </div>
        </div>

        {{-- 4-Stat Strip --}}
        <x-ws.card class="mt-6 grid grid-cols-2 divide-y divide-line/70 p-2 sm:grid-cols-4 sm:divide-x sm:divide-y-0">
            @foreach ($stats as $stat)
                <div class="px-4 py-4 text-center">
                    <strong class="block font-serif text-[23px] font-bold text-ink sm:text-[26px]">{{ $stat['value'] }}</strong>
                    <span class="mt-1 block text-[9.5px] font-bold uppercase tracking-[.08em] text-wine-dark">{{ $stat['label'] }}</span>
                    <span class="mt-0.5 block text-[10.5px] text-muted-2">{{ $stat['sub'] }}</span>
                </div>
            @endforeach
        </x-ws.card>
    </div>
</section>

{{-- ================================================================
     2. EQUITABLE NUPTIAL ARCHITECTURE (COUPLES VS ARTISANS)
     ================================================================ --}}
<section class="border-y border-line/70 bg-bg-soft/75 py-14 sm:py-16">
    <div class="ws-container">
        <div class="mx-auto max-w-[600px] text-center">
            <span class="text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Equitable Nuptial Architecture</span>
            <h2 class="mt-2 font-serif text-[28px] font-bold leading-[1.18] text-ink sm:text-[34px]">
                Harmonizing Milestone Joy with Artisan Prosperity
            </h2>
            <p class="mt-2.5 text-[12.5px] leading-[1.65] text-muted">
                Our dual-sided ecosystem guarantees seamless logistical serenity for couples worldwide, while empowering
                Sri Lankan craftsmen with instant financial sovereign dignity.
            </p>
        </div>

        <div class="mt-10 grid grid-cols-1 gap-5 lg:grid-cols-2">
            {{-- Left: For Couples & Diaspora --}}
            <x-ws.card hover class="flex flex-col p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-chip text-wine">
                            <x-ws.icon name="heart" :size="18" />
                        </span>
                        <div>
                            <h3 class="font-serif text-[19px] font-bold text-ink">For Couples &amp; Diaspora</h3>
                            <span class="block text-[9.5px] font-bold uppercase tracking-[.07em] text-muted-2">Effortless Destination Mastery</span>
                        </div>
                    </div>
                    <x-ws.badge tone="gray">Couple Suite</x-ws.badge>
                </div>

                <p class="mt-4 text-[12px] leading-[1.65] text-muted">
                    Planning from London, Melbourne, or Colombo? Experience absolute transparency without distance anxiety.
                    Your sacred ceremonies unfold with mathematical and astrological precision.
                </p>

                <ul class="mt-5 flex-1 space-y-3.5">
                    @foreach ($coupleBenefits as $item)
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 inline-flex size-4 shrink-0 items-center justify-center rounded-full bg-success-bg text-success-ink">
                                <x-icon name="check" :size="10" />
                            </span>
                            <div>
                                <strong class="block text-[12px] font-semibold text-ink">{{ $item['title'] }}</strong>
                                <span class="block text-[11px] leading-snug text-muted">{{ $item['desc'] }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6 flex items-center justify-between rounded-xl bg-bg-soft px-4 py-3">
                    <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Avg. Planning Time Saved</span>
                    <strong class="font-serif text-[18px] font-bold text-wine-dark">140+ Hours</strong>
                </div>
            </x-ws.card>

            {{-- Right: For Wedding Artisans & Venues --}}
            <x-ws.card hover class="flex flex-col p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-gold-bg text-gold-ink">
                            <x-ws.icon name="award" :size="18" />
                        </span>
                        <div>
                            <h3 class="font-serif text-[19px] font-bold text-ink">For Wedding Artisans &amp; Venues</h3>
                            <span class="block text-[9.5px] font-bold uppercase tracking-[.07em] text-muted-2">Mastery Without Compromise</span>
                        </div>
                    </div>
                    <x-ws.badge tone="gold">Guild Suite</x-ws.badge>
                </div>

                <p class="mt-4 text-[12px] leading-[1.65] text-muted">
                    We eradicate the dishonor of payment chasing and arbitrary cancellations. True masters can concentrate
                    entirely on their ceremonial artistry with guaranteed liquid security.
                </p>

                <ul class="mt-5 flex-1 space-y-3.5">
                    @foreach ($vendorBenefits as $item)
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 inline-flex size-4 shrink-0 items-center justify-center rounded-full bg-gold-bg text-gold-ink">
                                <x-icon name="check" :size="10" />
                            </span>
                            <div>
                                <strong class="block text-[12px] font-semibold text-ink">{{ $item['title'] }}</strong>
                                <span class="block text-[11px] leading-snug text-muted">{{ $item['desc'] }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6 flex items-center justify-between rounded-xl bg-bg-soft px-4 py-3">
                    <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Artisan Payout Timeliness</span>
                    <strong class="font-serif text-[18px] font-bold text-wine-dark">100% On-Schedule</strong>
                </div>
            </x-ws.card>
        </div>
    </div>
</section>

{{-- ================================================================
     3. GUARDIANS OF SACRED CEREMONIAL ARTISTRY
     ================================================================ --}}
<section class="bg-[#f3e6e4]/85 py-14 sm:py-16">
    <div class="ws-container">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div class="max-w-[460px]">
                <span class="text-[9.5px] font-bold uppercase tracking-[.1em] text-wine-dark/80">Living Nuptial Antiquities</span>
                <h2 class="mt-1.5 font-serif text-[27px] font-bold leading-[1.18] text-ink sm:text-[32px]">
                    Guardians of Sacred Ceremonial Artistry
                </h2>
            </div>
            <p class="max-w-[360px] text-[12px] leading-[1.6] text-muted">
                Sri Lankan weddings are tapestries woven from centuries of royal and village devotion. We actively patronize
                and protect lineage traditions facing extinction.
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($guardians as $card)
                <x-ws.card hover class="flex flex-col bg-white/95 p-5">
                    <span class="inline-flex size-9 items-center justify-center rounded-lg bg-chip text-wine">
                        <x-ws.icon :name="$card['icon']" :size="17" />
                    </span>
                    <h3 class="mt-4 font-serif text-[16px] font-bold text-ink">{{ $card['title'] }}</h3>
                    <p class="mt-2 flex-1 text-[11.5px] leading-[1.6] text-muted">{{ $card['desc'] }}</p>
                    <div class="mt-4 border-t border-line/70 pt-3">
                        <span class="text-[9px] font-bold uppercase tracking-[.08em] text-wine-dark/80">{{ $card['footer'] }}</span>
                    </div>
                </x-ws.card>
            @endforeach
        </div>

        {{-- Dark wine cultural quote banner --}}
        <div class="mt-6 flex flex-col items-start gap-4 rounded-2xl bg-wine-dark p-6 text-white shadow-[0_14px_36px_rgba(92,19,46,.22)] sm:flex-row sm:items-center sm:px-8">
            <span class="inline-flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-gold-bg/60 bg-white/15">
                <img src="{{ asset('images/profile/julian.jpg') }}" alt="Deshabandhu Dr. Sarath Wickremasinghe" class="size-full object-cover">
            </span>
            <div class="min-w-0">
                <blockquote class="font-serif text-[17px] italic leading-snug sm:text-[20px]">
                    &ldquo;Every Poruwa is an altar of ancestral memory; our technology exists to honor that solemnity.&rdquo;
                </blockquote>
                <p class="mt-1.5 text-[11px] text-white/80">
                    Deshabandhu Dr. Sarath Wickremasinghe &bull; Chief Cultural Officer &amp; Royal Anthropologist
                </p>
            </div>
        </div>
    </div>
</section>

{{-- ================================================================
     4. SAFEHAVEN™ ESCROW SECURITY ARCHITECTURE
     ================================================================ --}}
<section id="escrow-security" class="py-14 sm:py-16">
    <div class="ws-container">
        <div class="mx-auto max-w-[600px] text-center">
            <x-ws.badge tone="wine" icon="shield-check" class="px-3 py-1">
                SafeHaven&trade; Escrow Security Architecture
            </x-ws.badge>
            <h2 class="mt-3 font-serif text-[28px] font-bold leading-[1.18] text-ink sm:text-[34px]">
                Absolute Financial Peace of Mind
            </h2>
            <p class="mt-2.5 text-[12.5px] leading-[1.65] text-muted">
                Never wire irreversible direct deposits to unverified bank accounts. WeddingSphere segregates client funds
                in Tier-1 institutional vaults, disbursing solely upon mutual satisfaction.
            </p>
        </div>

        <div class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-3">
            @foreach ($escrowPhases as $phase)
                <x-ws.card hover class="flex flex-col p-6">
                    <div class="flex items-center justify-between">
                        <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">{{ $phase['phase'] }}</span>
                        <span class="inline-flex size-6 items-center justify-center rounded-full bg-chip text-[11px] font-bold text-wine-dark">
                            {{ $phase['num'] }}
                        </span>
                    </div>
                    <h3 class="mt-3 font-serif text-[18px] font-bold text-ink">{{ $phase['title'] }}</h3>
                    <p class="mt-2 flex-1 text-[12px] leading-[1.65] text-muted">{{ $phase['desc'] }}</p>
                    <div class="mt-5 flex items-center gap-2 border-t border-line/70 pt-3.5 text-[11px] font-semibold text-wine-dark">
                        <x-ws.icon :name="$phase['icon']" :size="14" class="text-wine" />
                        {{ $phase['footer'] }}
                    </div>
                </x-ws.card>
            @endforeach
        </div>

        {{-- 3 Regulatory / Partner Badges --}}
        <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ($certifications as $cert)
                <x-ws.card class="flex items-center gap-3 px-4 py-3.5">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-bg-soft text-wine-dark">
                        <x-ws.icon :name="$cert['icon']" :size="16" />
                    </span>
                    <div class="min-w-0">
                        <strong class="block text-[10px] font-bold uppercase tracking-[.06em] text-ink">{{ $cert['title'] }}</strong>
                        <span class="block truncate text-[10.5px] text-muted">{{ $cert['sub'] }}</span>
                    </div>
                </x-ws.card>
            @endforeach
        </div>
    </div>
</section>

{{-- ================================================================
     5. BEGIN YOUR WEDDING JOURNEY TODAY (CTA BANNER)
     ================================================================ --}}
<section class="pb-16 pt-4">
    <div class="ws-container">
        <div class="relative overflow-hidden rounded-[22px] bg-wine-dark px-6 py-14 text-center text-white shadow-[0_24px_56px_rgba(92,19,46,.26)] sm:px-12 sm:py-16">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(480px_240px_at_20%_20%,rgba(210,130,150,.18),transparent_70%),radial-gradient(460px_240px_at_85%_80%,rgba(253,235,201,.12),transparent_70%)]"></div>

            <div class="relative z-10 mx-auto max-w-[560px]">
                <span class="mx-auto inline-flex size-10 items-center justify-center rounded-full bg-gold-bg/20 text-gold-bg">
                    <x-icon name="sparkles" :size="18" />
                </span>

                <span class="mt-4 block text-[9.5px] font-bold uppercase tracking-[.12em] text-gold-bg">
                    Your Nuptial Odyssey Commences
                </span>

                <h2 class="mt-2 font-serif text-[29px] font-bold leading-[1.15] sm:text-[36px]">
                    Begin Your Wedding Journey Today
                </h2>

                <p class="mt-3 text-[13px] leading-[1.65] text-white/80">
                    Whether you are celebrating on the sunlit ramps of Galle Fort or amidst the misty tea valleys of Nuwara Eliya,
                    our vetted masters and financial security ensure your day remains timeless.
                </p>

                {{-- Matching button names & routes from home.blade.php / portal.blade.php --}}
                <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                    <x-ws.btn variant="gold" size="lg" href="{{ route('register') }}" icon="heart" class="px-6 text-ink">
                        Start Planning as a Couple
                    </x-ws.btn>
                    <a href="{{ route('vendor.register') }}"
                       class="inline-flex h-[42px] items-center justify-center gap-2 rounded-lg border border-white/25 bg-white/10 px-6 text-[13px] font-semibold text-white backdrop-blur-xs transition duration-200 hover:-translate-y-0.5 hover:bg-white/20">
                        Are you a Vendor? Join Collective <x-icon name="arrow-right" :size="13" />
                    </a>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-[10.5px] text-white/75">
                    <span class="inline-flex items-center gap-1.5"><x-icon name="lock" :size="11" /> No Hidden Fees</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="shield-check" :size="11" /> 100% Escrow Protected</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="clock" :size="11" /> Nekath Astrological Precision</span>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
