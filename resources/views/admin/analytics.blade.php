@extends('layouts.admin')

@section('title', 'Platform Analytics - WeddingSphere Admin')

{{-- ============================================================
     FRONTEND-ONLY PAGE: all figures are hard-coded sample data.
     The GMV chart is drawn in the browser (SVG) - no chart
     library, controller, model, API or database is used.
     ============================================================ --}}
@section('content')
@php
    // ---- KPI cards (values are filled / updated by JS from PERIODS) -------------------------
    $kpis = [
        ['k' => 'gmv',  'label' => 'Total Booking Value', 'icon' => 'banknote',  'iconCls' => 'bg-[#f1e4e2] text-wine-dark', 'valCls' => 'text-wine-dark', 'pillIcon' => 'trending-up', 'pillCls' => 'bg-[#e6efe8] text-[#3b7a52]', 'subIcon' => 'shield',  'bar' => 'bg-wine-dark', 'blob' => 'bg-wine/10'],
        ['k' => 'take', 'label' => 'Platform Revenue',    'icon' => 'landmark',  'iconCls' => 'bg-[#efe6d6] text-[#735a22]', 'valCls' => 'text-ink',       'pillIcon' => 'arrow-up',    'pillCls' => 'bg-[#e6efe8] text-[#3b7a52]', 'subIcon' => 'percent', 'bar' => 'bg-[#735a22]',  'blob' => 'bg-[#735a22]/10'],
        ['k' => 'book', 'label' => 'Booking Rate',        'icon' => 'armchair',  'iconCls' => 'bg-[#f1e4e2] text-wine-dark', 'valCls' => 'text-wine-dark', 'pillIcon' => null,          'pillCls' => 'bg-[#fdf0d6] text-[#d08a1a]', 'subIcon' => 'target',  'bar' => 'bg-[#d98f1f]',  'blob' => 'bg-[#732f46]/10'],
        ['k' => 'coup', 'label' => 'New Registered Couples', 'icon' => 'heart',   'iconCls' => 'bg-[#fbd78a] text-[#8a4a10]', 'valCls' => 'text-ink',       'pillIcon' => null,          'pillCls' => 'bg-[#e6efe8] text-[#3b7a52]', 'subIcon' => 'gem',     'bar' => 'bg-[#3b7a52]',  'blob' => 'bg-[#fbd78a]/50'],
    ];

    // ---- wedding service categories (sample; 22 platform categories) ------------------------
    // Figures exist for the categories the sample dataset covers; the rest show an em dash.
    $matrix = [
        ['name' => 'Photography',            'desc' => 'Editorial wedding photography, albums & pre-shoots',    'icon' => 'camera',       'tile' => 'bg-[#f3e6e3] text-wine-dark', 'gmv' => 32.2, 'share' => 19.8, 'bar' => '#735a22', 'supply' => '312 Artisans',   'ticket' => 380000,  'take' => 10.0, 'qoq' => 24.1],
        ['name' => 'Videography',            'desc' => 'Cinematic films, highlight reels & drone coverage',     'icon' => 'video',        'tile' => 'bg-[#ece4d8] text-[#735a22]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Makeup Artists',         'desc' => 'Bridal makeup, hair styling & trial sessions',         'icon' => 'star',         'tile' => 'bg-[#fcd6e3] text-[#b3305f]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Bridal Dressing',        'desc' => 'Handcrafted Osariya, sarees & custom gowns',            'icon' => 'shirt',        'tile' => 'bg-[#fdd98f] text-[#735a22]', 'gmv' => 16.8, 'share' => 10.3, 'bar' => '#fdd98f', 'supply' => '220 Designers',  'ticket' => 420000,  'take' => 11.0, 'qoq' => 21.7],
        ['name' => 'Wedding Cakes',          'desc' => 'Tiered cakes, dessert tables & personalised designs',    'icon' => 'cake',         'tile' => 'bg-[#f3e6e3] text-wine-dark', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Decorations',            'desc' => 'Stage setups, backdrops & reception styling',            'icon' => 'layout-grid',  'tile' => 'bg-[#ece4d8] text-[#735a22]', 'gmv' => 14.2, 'share' => 8.7,  'bar' => '#f7c6d6', 'supply' => '195 Stylists',   'ticket' => 550000,  'take' => 9.5,  'qoq' => 14.2],
        ['name' => 'Floral Decorations',     'desc' => 'Lotus canopies, bouquets & floral installations',       'icon' => 'flower',       'tile' => 'bg-[#fcd6e3] text-[#b3305f]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Wedding Halls',          'desc' => 'Hotel ballrooms, banquet halls & reception venues',     'icon' => 'castle',       'tile' => 'bg-wine text-white',           'gmv' => 68.4, 'share' => 42.0, 'bar' => '#5c132e', 'supply' => '250 Venues',     'ticket' => 1650000, 'take' => 8.5,  'qoq' => 32.4],
        ['name' => 'Luxury Cars',            'desc' => 'Bridal cars, vintage classics & chauffeur service',     'icon' => 'car',          'tile' => 'bg-[#fdd98f] text-[#735a22]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Poruwa Suppliers',       'desc' => 'Poruwa platforms, ceremonial items & officiants',       'icon' => 'pagoda',       'tile' => 'bg-[#f3e6e3] text-wine-dark', 'gmv' => 11.7, 'share' => 7.2,  'bar' => '#735a22', 'supply' => '82 Astrologers', 'ticket' => 45000,   'take' => 12.0, 'qoq' => 29.5],
        ['name' => 'Honeymoon Packages',     'desc' => 'Local and overseas honeymoon itineraries',              'icon' => 'plane',        'tile' => 'bg-[#fdd98f] text-[#735a22]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'DJs',                    'desc' => 'Reception DJs, mixers & dance-floor sound',             'icon' => 'sliders',      'tile' => 'bg-[#ece4d8] text-[#735a22]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Music Bands',            'desc' => 'Live bands, drummers & ceremonial ensembles',            'icon' => 'music',        'tile' => 'bg-wine text-white',           'gmv' => 19.5, 'share' => 12.0, 'bar' => '#732f46', 'supply' => '184 Masters',    'ticket' => 115000,  'take' => 7.5,  'qoq' => 18.9],
        ['name' => 'Dance Groups',           'desc' => 'Traditional and modern dance troupes',                  'icon' => 'users',        'tile' => 'bg-[#fcd6e3] text-[#b3305f]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Event Hosts',            'desc' => 'Wedding announcers, MCs & day coordinators',             'icon' => 'presentation', 'tile' => 'bg-[#f3e6e3] text-wine-dark', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Catering',               'desc' => 'Buffet, plated and traditional wedding menus',           'icon' => 'utensils',     'tile' => 'bg-[#fdd98f] text-[#735a22]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Security Services',      'desc' => 'Guest safety, crowd control & parking teams',            'icon' => 'shield',       'tile' => 'bg-[#ece4d8] text-[#735a22]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Sound Systems',          'desc' => 'PA systems, microphones & audio setup',                  'icon' => 'nodes',        'tile' => 'bg-[#f3e6e3] text-wine-dark', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Lighting',               'desc' => 'Ambient, stage and fairy-light arrangements',             'icon' => 'star',         'tile' => 'bg-[#fdd98f] text-[#735a22]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Tent Rental',            'desc' => 'Marquee tents, canopies & outdoor structures',           'icon' => 'store',        'tile' => 'bg-[#fcd6e3] text-[#b3305f]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Furniture Rental',       'desc' => 'Chairs, tables, lounges & draping',                     'icon' => 'armchair',     'tile' => 'bg-[#ece4d8] text-[#735a22]', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
        ['name' => 'Generator Rental',       'desc' => 'Backup power units and distribution',                   'icon' => 'rotate',       'tile' => 'bg-[#f3e6e3] text-wine-dark', 'gmv' => null, 'share' => null, 'bar' => null,      'supply' => null,             'ticket' => null,    'take' => null, 'qoq' => null],
    ];

    // ---- regional hotspots (sample) --------------------------------------------------------------
    $regions = [
        ['prov' => 'western',  'tag' => 'Highest Booking Activity',  'tagCls' => 'bg-wine-dark text-white',  'area' => 'Western Province',          'name' => 'Colombo & Suburbs',    'img' => 'images/analytics/colombo.jpg',  'tint' => 'from-[#8c6b4a] to-[#3a2a22]', 'gmv' => 'LKR 78.4M', 'bk' => '620 Bookings', 'desc' => 'Five-star hotel ballrooms, high-end bridal couture studios & rooftop floral mandaps.', 'avg' => 'Avg Booking: LKR 1.26M', 'g' => '+22%'],
        ['prov' => 'southern', 'tag' => 'Popular Wedding Destination', 'tagCls' => 'bg-[#735a22] text-white',  'area' => 'Southern Coastal Belt',     'name' => 'Galle, Bentota & Mirissa', 'img' => 'images/analytics/galle.jpg', 'tint' => 'from-[#d9a273] to-[#6b4a3a]', 'gmv' => 'LKR 44.2M', 'bk' => '310 Bookings', 'desc' => 'Destination beachfront pavilions, Dutch Fort colonial villas & oceanfront fireworks.', 'avg' => 'Avg Booking: LKR 1.42M', 'g' => '+39%'],
        ['prov' => 'central',  'tag' => 'Heritage Wedding Destination', 'tagCls' => 'bg-wine-dark text-white',  'area' => 'Central Highlands',         'name' => 'Kandy & Nuwara Eliya', 'img' => 'images/analytics/kandy.jpg',    'tint' => 'from-[#8fa58a] to-[#3f5a45]', 'gmv' => 'LKR 31.8M', 'bk' => '240 Bookings', 'desc' => 'Heritage tea sanctuaries, grand Kandyan royal ensembles & master Magul Bera drummers.', 'avg' => 'Avg Booking: LKR 1.32M', 'g' => '+19%'],
        ['prov' => 'north-central', 'tag' => 'Nature Wedding Destination',  'tagCls' => 'bg-[#fbeeee] text-ink',    'area' => 'Cultural Triangle & Wayamba','name' => 'Dambulla & Kurunegala','img' => 'images/analytics/dambulla.jpg', 'tint' => 'from-[#b98a5a] to-[#4a3a2a]', 'gmv' => 'LKR 8.4M',  'bk' => '70 Bookings',  'desc' => 'Ancient lakefront sanctuaries, authentic organic eco-poruwas & nature retreat celebrations.', 'avg' => 'Avg Booking: LKR 1.20M', 'g' => '+41%'],
    ];

    // ---- booking funnel (sample) -------------------------------------------------------------------
    $funnel = [
        ['Couple Registration & Budget Setup',            '12,450 (100%)', null,            null,           100,  'bg-wine-dark'],
        ['Vendor Search & Enquiries',                     '8,901 (71.5%)', '-28.5% drop',   'text-muted',   71.5, 'bg-wine'],
        ['Booking Confirmed',                             '5,678 (45.6%)', '-36.2% drop',   'text-muted',   45.6, 'bg-[#735a22]'],
        ['Initial Booking Payment',                       '4,820 (38.7%)', '-15.1% drop',   'text-muted',   38.7, 'bg-[#e5c383]'],
        ['Wedding Completed & Payment Settled',           '4,740 (38.1%)', '98.3% completion', 'text-[#2f7a4b]', 38.1, 'bg-wine-dark'],
    ];

    $auditUrl = \Illuminate\Support\Facades\Route::has('admin.audit') ? route('admin.audit') : '#';
@endphp

<div class="mx-auto max-w-[1090px]">

    {{-- ====================== Header ====================== --}}
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-[10px] font-medium text-muted">
        <a href="{{ route('admin.overview') }}" class="transition hover:text-wine">Admin</a><x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
        <strong class="font-semibold text-wine">Analytics</strong>
    </nav>

    <div class="mt-2 flex flex-col gap-4 min-[1400px]:flex-row min-[1400px]:items-start min-[1400px]:justify-between">
        <div class="max-w-[560px]">
            <h1 class="font-serif text-[25px] font-semibold leading-[1.2] text-wine-dark sm:text-[27px]">Platform Analytics &amp; Intelligence</h1>
            <p class="mt-2 max-w-[540px] text-[11.5px] leading-relaxed text-muted">Explore platform performance, booking trends, vendor activity, and wedding market insights across Sri Lanka.</p>
        </div>

        <div class="flex flex-col gap-2 min-[1400px]:w-[480px] min-[1400px]:shrink-0 min-[1400px]:pt-8">
            <div class="flex flex-wrap items-center gap-2">
                {{-- period selector --}}
                <div class="relative w-full sm:w-[222px] sm:shrink-0">
                    <button type="button" id="periodBtn" aria-haspopup="listbox" aria-expanded="false" class="flex h-8 w-full whitespace-nowrap items-center justify-between gap-2 rounded-lg bg-white px-3 text-[10.5px] font-medium text-ink shadow-[0_1px_2px_rgba(92,19,46,.08)] transition hover:shadow-md">
                        <span id="periodLabel">Q4 2025 High Season</span><x-admin.icon name="calendar" :size="13" class="text-muted" />
                    </button>
                    <ul id="periodMenu" role="listbox" hidden class="absolute left-0 z-30 mt-1.5 w-[250px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.16)] ring-1 ring-line/60">
                        @foreach ([['q4', 'Q4 2025 High Season'], ['q3', 'Q3 2025 Shoulder Season'], ['fy', 'Full Year 2025']] as [$pv, $pl])
                            <li><button type="button" role="option" data-period="{{ $pv }}" data-label="{{ $pl }}" class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-[11px] font-medium text-ink transition hover:bg-chip">{{ $pl }} <x-admin.icon name="check" :size="12" :class="$loop->first ? 'text-wine' : 'hidden text-wine'" data-tick /></button></li>
                        @endforeach
                    </ul>
                </div>

                {{-- province selector --}}
                <div class="relative w-full sm:min-w-0 sm:flex-1">
                    <button type="button" id="provBtn" aria-haspopup="listbox" aria-expanded="false" class="flex h-8 w-full whitespace-nowrap items-center justify-between gap-2 rounded-lg bg-white px-3 text-[10.5px] font-medium text-ink shadow-[0_1px_2px_rgba(92,19,46,.08)] transition hover:shadow-md">
                        <span id="provLabel" class="truncate">All 9 Provinces (25 Districts)</span><x-admin.icon name="map-pin" :size="13" class="text-muted" />
                    </button>
                    <ul id="provMenu" role="listbox" hidden class="absolute left-0 z-30 mt-1.5 w-full min-w-[250px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.16)] ring-1 ring-line/60">
                        @foreach ([['all', 'All 9 Provinces (25 Districts)'], ['western', 'Western Province'], ['central', 'Central Province'], ['southern', 'Southern Province'], ['northern', 'Northern Province'], ['eastern', 'Eastern Province'], ['north-western', 'North Western Province'], ['north-central', 'North Central Province'], ['uva', 'Uva Province'], ['sabaragamuwa', 'Sabaragamuwa Province']] as [$vv, $vl])
                            <li><button type="button" role="option" data-prov="{{ $vv }}" data-label="{{ $vl }}" class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-[11px] font-medium text-ink transition hover:bg-chip">{{ $vl }} <x-admin.icon name="check" :size="12" :class="$loop->first ? 'text-wine' : 'hidden text-wine'" data-tick /></button></li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <button type="button" id="pdfBtn" class="inline-flex h-8 items-center gap-2 rounded-lg bg-wine-dark px-3 text-[10.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                    <x-admin.icon name="presentation" :size="13" /> Export Report
                </button>
                <button type="button" id="digestBtn" class="inline-flex h-8 items-center gap-2 rounded-lg bg-[#fedb9b] px-3 text-[10.5px] font-semibold text-[#8a5a10] transition hover:-translate-y-0.5 hover:bg-[#fdd07f] hover:shadow-md">
                    <x-admin.icon name="calendar-clock" :size="13" /> Schedule Report
                </button>
            </div>
        </div>
    </div>

    {{-- ====================== KPI cards ====================== --}}
    <section class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key figures">
        @foreach ($kpis as $c)
            <article class="relative overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
                <span class="pointer-events-none absolute -bottom-8 -right-6 size-24 rounded-full blur-xl {{ $c['blob'] }}"></span>
                <div class="relative flex items-start justify-between gap-2">
                    <p class="text-[9px] font-semibold uppercase tracking-[.08em] text-muted">{{ $c['label'] }}</p>
                    <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg {{ $c['iconCls'] }}"><x-admin.icon :name="$c['icon']" :size="14" /></span>
                </div>
                <div class="relative mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span data-k="{{ $c['k'] }}Val" class="font-serif text-[27px] font-semibold leading-none {{ $c['valCls'] }}"></span>
                    <span class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[8.5px] font-bold {{ $c['pillCls'] }}">
                        @if ($c['pillIcon']) <x-admin.icon :name="$c['pillIcon']" :size="9" :stroke="2.6" /> @endif
                        <span data-k="{{ $c['k'] }}Pill"></span>
                    </span>
                </div>
                <p class="relative mt-2 flex items-center gap-1.5 text-[9.5px] text-muted"><x-admin.icon :name="$c['subIcon']" :size="10" class="text-[#735a22]" /><span data-k="{{ $c['k'] }}Sub"></span></p>
                <div class="relative mt-2 h-[3px] overflow-hidden rounded-full bg-[#f3e6e3]"><div data-bar="{{ $c['k'] }}" class="h-full rounded-full transition-[width] duration-500 {{ $c['bar'] }}" style="width:0%"></div></div>
            </article>
        @endforeach
    </section>

    {{-- ====================== GMV chart + event + risk ====================== --}}
    <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,2.04fr)_minmax(0,1fr)]">

        <section class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Monthly booking value trends chart">
            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
                <div class="min-w-0 max-w-[430px]">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Monthly Booking Value Trends</h2>
                        <span id="chartBadge" class="rounded bg-[#fdd98f] px-1.5 py-0.5 text-[8.5px] font-bold text-[#8a5a10]">Q4 Peak</span>
                    </div>
                    <p class="mt-1 text-[10px] leading-snug text-muted">Monthly booking value compared with vendor payouts and funds held for bookings (in millions LKR).</p>
                </div>
                <div class="flex items-start gap-4 text-[9.5px] font-semibold text-ink" role="group" aria-label="Chart legend (click to show or hide a series)">
                    <button type="button" data-legend="payouts" aria-pressed="true" class="flex items-start gap-1.5 text-left leading-tight transition aria-[pressed=false]:opacity-40"><i class="mt-0.5 size-2.5 shrink-0 rounded-[3px] bg-[#732f46]"></i>Vendor<br>Payouts</button>
                    <button type="button" data-legend="escrow" aria-pressed="true" class="flex items-start gap-1.5 text-left leading-tight transition aria-[pressed=false]:opacity-40"><i class="mt-0.5 size-2.5 shrink-0 rounded-[3px] bg-[#735a22]"></i>Funds<br>Held</button>
                    <button type="button" data-legend="projected" aria-pressed="true" class="flex items-start gap-1.5 text-left leading-tight transition aria-[pressed=false]:opacity-40"><i class="mt-0.5 size-2.5 shrink-0 rounded-[3px] bg-[#fedb9b]"></i>Forecast</button>
                </div>
            </div>

            <div id="chartWrap" class="relative mt-3 h-[270px] w-full">
                <svg id="gmvChart" class="absolute inset-0 size-full" role="img" aria-label="Bar and line chart of monthly booking value, vendor payouts and funds held"></svg>
                <div id="chartTip" hidden class="pointer-events-none absolute z-10 min-w-[150px] rounded-lg bg-wine-dark px-3 py-2 text-[10px] leading-relaxed text-white shadow-xl"></div>
            </div>

            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                @foreach ([['pillA', 'Funds Held for Bookings'], ['pillB', 'Vendor Payouts'], ['pillC', 'Platform Revenue']] as [$pk, $pl])
                    <div class="flex items-center justify-between gap-2 rounded-md bg-bg-soft px-2.5 py-1.5 text-[9.5px] text-muted"><span>{{ $pl }}</span><strong data-k="{{ $pk }}" class="font-bold {{ $loop->last ? 'text-[#735a22]' : 'text-ink' }}"></strong></div>
                @endforeach
            </div>
        </section>

        <div class="flex min-w-0 flex-col gap-4">
            {{-- special event --}}
            <article class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#5c132e] via-[#5c132e] to-[#6e2440] p-4 text-white shadow-[0_6px_18px_rgba(92,19,46,.25)]">
                <span class="pointer-events-none absolute -bottom-10 -right-8 size-32 rounded-full bg-[#d9a0a8]/25 blur-2xl"></span>
                <div class="relative flex items-start justify-between gap-2">
                    <span class="rounded bg-[#735a22] px-2 py-0.5 text-[8px] font-bold uppercase tracking-[.08em] text-[#fbe5b0]">Upcoming Wedding Season Highlights</span>
                    <x-admin.icon name="sparkles" :size="15" class="text-[#fbd78a]" />
                </div>
                <p class="relative mt-2.5 text-[9px] font-semibold uppercase tracking-[.06em] text-[#f1c3cb]">Auspicious Astro Timing (Nekath)</p>
                <p class="relative mt-1.5 font-serif text-[22px] font-semibold leading-none">Dec 18, 2025</p>
                <p class="relative mt-2 text-[10px] leading-relaxed text-white/80">Highest single-day wedding density in Sri Lanka. <strong class="font-bold text-white">412 ceremonies</strong> scheduled concurrently islandwide, with 94.8% of available Kandyan drummers &amp; Poruwa masters chartered.</p>
                <div class="relative mt-3 space-y-1 text-[9px] font-semibold">
                    <div class="flex items-center justify-between"><span class="text-[#f1c3cb]">Funds Held for Bookings</span><span class="font-bold text-[#fbd78a]">LKR 28.40M</span></div>
                    <div class="flex items-center justify-between"><span class="text-[#f1c3cb]">Support Team Available</span><span class="font-bold text-[#4f9a6c]">100% Staffed</span></div>
                </div>
            </article>

            {{-- payment & compliance overview --}}
            <article class="flex flex-1 flex-col rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="flex items-center gap-2 font-serif text-[15px] font-semibold text-wine-dark"><x-admin.icon name="badge-check" :size="15" class="text-[#735a22]" /> Payment &amp; Compliance Overview</h2>
                    <span class="rounded-full bg-[#e6efe8] px-2 py-0.5 text-[8.5px] font-bold text-[#3b7a52]">Optimal</span>
                </div>
                <div class="my-3 flex items-center gap-3">
                    <span class="relative inline-flex size-[54px] shrink-0 items-center justify-center" role="img" aria-label="99.7 percent">
                        <svg viewBox="0 0 36 36" class="absolute inset-0 size-full -rotate-90"><circle cx="18" cy="18" r="15" fill="none" stroke="#e1ece4" stroke-width="3.6"/><circle cx="18" cy="18" r="15" fill="none" stroke="#3b7a52" stroke-width="3.6" stroke-linecap="round" stroke-dasharray="93.9 94.2"/></svg>
                        <span class="relative text-[10px] font-bold text-ink">99.7%</span>
                    </span>
                    <div class="min-w-0"><p class="text-[10.5px] font-bold text-ink">Payment Compliance</p><p class="mt-0.5 text-[9.5px] leading-snug text-muted">Vendor dispute rate at 0.24% (island benchmark below 2.5%).</p></div>
                </div>
                <div class="mt-auto flex items-center justify-between gap-2 text-[9px]"><span class="font-semibold text-muted">All payment records reconciled</span><button type="button" id="verifyBtn" class="inline-flex items-center gap-1 font-bold text-wine-dark transition hover:underline">View Details <x-admin.icon name="external-link" :size="10" /></button></div>
            </article>
        </div>
    </div>

    {{-- ====================== Category matrix ====================== --}}
    <section class="mt-4 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Wedding category performance">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Wedding Category Performance</h2>
                <p class="mt-0.5 text-[10px] text-muted">Booking value, market share, vendor supply and quarterly growth across all 22 wedding service categories.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="text-[9px] font-semibold text-muted">Showing all 22 wedding service categories</span>
                <button type="button" id="csvBtn" class="inline-flex h-7 items-center gap-1.5 rounded-md bg-[#f3e6e3] px-2.5 text-[9.5px] font-bold text-ink transition hover:bg-[#ecdcd9]"><x-admin.icon name="download" :size="12" /> Export CSV</button>
            </div>
        </div>

        <div class="mt-3 max-h-[420px] overflow-auto rounded-md">
            <table class="w-full min-w-[880px] border-collapse text-left">
                <thead>
                    <tr class="bg-bg-soft text-[8.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63]">
                        <th class="sticky top-0 z-10 bg-bg-soft px-3 py-2 font-bold">Wedding Category</th>
                        <th class="sticky top-0 z-10 bg-bg-soft px-2 py-2 text-right font-bold"><button type="button" data-sort="gmv" class="inline-flex items-center gap-1 uppercase tracking-[.1em] transition hover:text-wine">Booking Value <span data-arrow></span></button></th>
                        <th class="sticky top-0 z-10 bg-bg-soft px-3 py-2 font-bold"><button type="button" data-sort="share" class="inline-flex items-center gap-1 uppercase tracking-[.1em] transition hover:text-wine">Market Share <span data-arrow></span></button></th>
                        <th class="sticky top-0 z-10 bg-bg-soft px-2 py-2 text-center font-bold">Vendors</th>
                        <th class="sticky top-0 z-10 bg-bg-soft px-2 py-2 text-right font-bold"><button type="button" data-sort="ticket" class="inline-flex items-center gap-1 uppercase tracking-[.1em] transition hover:text-wine">Average Booking Value <span data-arrow></span></button></th>
                        <th class="sticky top-0 z-10 bg-bg-soft px-2 py-2 text-center font-bold"><button type="button" data-sort="take" class="inline-flex items-center gap-1 uppercase tracking-[.1em] transition hover:text-wine">Platform Fee <span data-arrow></span></button></th>
                        <th class="sticky top-0 z-10 bg-bg-soft px-3 py-2 text-right font-bold"><button type="button" data-sort="qoq" class="inline-flex items-center gap-1 uppercase tracking-[.1em] transition hover:text-wine">Quarterly Growth <span data-arrow></span></button></th>
                    </tr>
                </thead>
                <tbody id="matrixBody"></tbody>
            </table>
        </div>
        <p class="mt-2 text-[9px] text-muted">&mdash; Not yet available in the current sample data.</p>
    </section>

    {{-- ====================== Regional hotspots ====================== --}}
    <section class="mt-5" aria-label="Regional wedding market">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Regional Wedding Market Overview</h2>
                <p class="mt-0.5 text-[10px] text-muted">Booking value, demand and growth across Sri Lanka's key wedding regions</p>
            </div>
            <p class="text-[9px] font-semibold text-[#735a22]">Coverage: 100% of registered districts</p>
        </div>
        <div id="regionGrid" class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($regions as $r)
                <article data-region="{{ $r['prov'] }}" class="overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.12)]">
                    <div class="relative h-[118px] overflow-hidden bg-gradient-to-br {{ $r['tint'] }}">
                        {{-- optional photo: put it in public/images/analytics/ (gradient stays if missing) --}}
                        <img src="{{ asset($r['img']) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover" onerror="this.remove()">
                        <span class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/10 to-black/10"></span>
                        <span class="absolute left-2.5 top-2.5 rounded px-1.5 py-0.5 text-[7.5px] font-bold uppercase tracking-[.08em] {{ $r['tagCls'] }}">{{ $r['tag'] }}</span>
                        <div class="absolute inset-x-3 bottom-2.5"><p class="text-[8px] font-bold uppercase tracking-[.08em] text-[#fbd78a]">{{ $r['area'] }}</p><p class="text-[13px] font-semibold leading-tight text-white">{{ $r['name'] }}</p></div>
                    </div>
                    <div class="p-3.5">
                        <div class="flex items-center justify-between gap-2"><span class="font-serif text-[19px] font-semibold leading-none text-wine-dark">{{ $r['gmv'] }}</span><span class="rounded-full bg-[#f3e6e3] px-2 py-0.5 text-[8.5px] font-bold text-ink">{{ $r['bk'] }}</span></div>
                        <p class="mt-2 min-h-[30px] text-[9.5px] leading-snug text-muted">{{ $r['desc'] }}</p>
                        <div class="mt-2.5 flex items-center justify-between text-[9px]"><span class="font-semibold text-muted">{{ $r['avg'] }}</span><span class="inline-flex items-center gap-0.5 font-bold text-[#2f7a4b]"><x-admin.icon name="arrow-up-right" :size="10" :stroke="2.4" />{{ $r['g'] }}</span></div>
                    </div>
                </article>
            @endforeach
        </div>
        <p id="regionEmpty" hidden class="mt-3 rounded-xl bg-white px-4 py-10 text-center text-[11.5px] text-muted shadow-[0_1px_3px_rgba(92,19,46,.06)]">No regional data in the sample set for this selection.</p>
    </section>

    {{-- ====================== Journey + financial overview ====================== --}}
    <div class="mt-5 grid gap-4 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
        <section class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Couple booking journey">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Couple Booking Journey</h2>
                <span class="text-[9px] font-semibold text-muted">Q4 Booking Journey</span>
            </div>
            <p class="mt-0.5 text-[10px] text-muted">End-to-end conversion from couple registration to final payment settlement</p>

            <ol class="mt-3 space-y-2.5">
                @foreach ($funnel as $i => [$fl, $fv, $fd, $fdc, $fp, $fc])
                    <li class="group" title="{{ $fl }}: {{ $fv }}">
                        <div class="flex items-center justify-between gap-3 text-[9.5px]">
                            <span class="flex min-w-0 items-center gap-2 font-semibold text-ink"><i class="inline-flex size-4 shrink-0 items-center justify-center rounded-full bg-[#f3e6e3] text-[8px] font-bold not-italic text-muted">{{ $i + 1 }}</i><span class="truncate">{{ $fl }}</span></span>
                            <span class="flex shrink-0 items-center gap-2">@if ($fd)<span class="font-medium {{ $fdc }}">{{ $fd }}</span>@endif<strong class="font-bold {{ $i === 3 ? 'font-mono text-[#735a22]' : 'text-ink' }}">{{ $fv }}</strong></span>
                        </div>
                        <div class="mt-1 h-[6px] overflow-hidden rounded-full bg-[#f6e8e6]"><div class="h-full rounded-full {{ $fc }} transition duration-300 group-hover:brightness-110" style="width: {{ $fp }}%"></div></div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-md bg-bg-soft px-2.5 py-1.5 text-[9px]">
                <span class="text-muted">Main Drop-off Reason: Date unavailability during auspicious December Nekath hours.</span>
                <a href="{{ $auditUrl }}" @if($auditUrl === '#') data-soon-link @endif class="font-bold text-wine-dark transition hover:underline">View Detailed Report</a>
            </div>
        </section>

        <section class="flex min-w-0 flex-col rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Payment and financial overview">
            <div class="flex items-start justify-between gap-2">
                <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Payment &amp; Financial Overview</h2>
                <i class="mt-1.5 size-2 rounded-full bg-[#3b7a52]" title="All systems operational"></i>
            </div>
            <p class="mt-0.5 text-[10px] text-muted">Current status of payment collection, tax compliance and vendor payouts.</p>

            <ul class="mt-6 space-y-1.5">
                @foreach ([
                    ['wallet', 'Payment Collection Activity', 'Average LKR 4.8M collected per day at peak', 'Nominal', 'bg-[#e1eee6] text-[#3b7a52]'],
                    ['receipt', 'Tax Compliance', 'Automatic tax withholding active', '100% Tax Compliant', 'bg-[#f3e6e3] text-wine-dark'],
                    ['gavel', 'Vendor Dispute Rate', '4 disputes under mediation out of 1,640', '0.24%', 'bg-[#e1eee6] text-[#3b7a52]'],
                ] as [$gi, $gt, $gs, $gp, $gc])
                    <li><button type="button" data-gov="{{ $gt }}|{{ $gs }}|{{ $gp }}" class="flex w-full items-center gap-2.5 rounded-lg bg-bg-soft px-2.5 py-2 text-left transition hover:bg-[#f8e8e5]">
                        <x-admin.icon :name="$gi" :size="14" class="shrink-0 text-[#735a22]" />
                        <span class="min-w-0 flex-1"><strong class="block text-[10px] font-bold leading-tight text-ink">{{ $gt }}</strong><span class="block text-[9px] leading-snug text-muted">{{ $gs }}</span></span>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[8.5px] font-bold {{ $gc }}">{{ $gp }}</span>
                    </button></li>
                @endforeach
            </ul>

            <div class="mt-auto grid grid-cols-2 gap-2.5 pt-6">
                <button type="button" id="hashBtn" class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-[#f3e6e3] px-2 text-[10px] font-semibold text-ink transition hover:bg-[#ecdcd9]"><x-admin.icon name="download" :size="12" /> Export Activity Report</button>
                <button type="button" id="briefBtn" class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-2 text-[10px] font-semibold text-white transition hover:bg-wine hover:shadow-lg hover:shadow-wine/25"><x-admin.icon name="download" :size="12" /> Generate Report</button>
            </div>
        </section>
    </div>

    {{-- ====================== Footer status bar ====================== --}}
    <footer class="mt-4 flex flex-col gap-1.5 rounded-xl bg-white px-4 py-2.5 text-[9px] text-muted shadow-[0_1px_3px_rgba(92,19,46,.06)] md:flex-row md:items-center md:justify-between">
        <span class="flex items-center gap-2"><x-admin.icon name="shield" :size="12" class="text-[#735a22]" /> WeddingSphere Analytics</span>
        <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5 font-semibold">Payment Compliance: Level 4 (CBSL) <i class="size-[3px] rounded-full bg-muted-2"></i> Last Updated: <strong class="font-bold text-wine">14:48 Colombo (UTC+05:30)</strong></span>
    </footer>
</div>

{{-- ====================== Frontend-only dialog + toast ====================== --}}
<dialog id="anDialog" class="m-auto w-[min(92vw,430px)] rounded-2xl bg-white p-0 text-ink shadow-[0_24px_60px_rgba(92,19,46,.30)] backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]">
    <div class="p-5 sm:p-6">
        <h2 id="dlgTitle" class="font-serif text-[20px] font-semibold text-wine-dark">Details</h2>
        <div id="dlgBody" class="mt-2 text-[12px] leading-relaxed text-muted"></div>
        <p class="mt-3 rounded-lg bg-chip px-3 py-2 text-[10.5px] text-[#5d4a50]">Demo preview &mdash; no data is saved or sent anywhere.</p>
        <div id="dlgBtns" class="mt-5 grid grid-cols-2 gap-2.5">
            <button type="button" id="dlgCancel" class="btn btn-soft">Close</button>
            <button type="button" id="dlgConfirm" class="btn btn-primary">Confirm</button>
        </div>
    </div>
</dialog>
<div id="toast" role="status" aria-live="polite" class="pointer-events-none fixed bottom-4 left-1/2 z-[60] max-w-[92vw] -translate-x-1/2 translate-y-3 rounded-lg bg-wine-dark px-4 py-2.5 text-[12px] font-medium text-white opacity-0 shadow-xl shadow-wine/30 transition duration-300"></div>
@endsection

@push('scripts')
<script>
(function () {
    // =================== sample data (frontend only) ===================
    var PERIODS = {
        q4: { badge: 'Q4 Peak', realized: 3, max: 70, ticks: [10, 30, 50, 70], labels: ['Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
              gmv: [18, 24, 36, 48, 62], payouts: [14, 19.5, 31, 42, 58], escrow: [11, 15, 24, 37, 52],
              gmvVal: 'LKR 162.8M', gmvPill: '+28.4%', gmvSub: 'Across all 22 wedding service categories', gmvBar: 80,
              takeVal: 'LKR 14.85M', takePill: '+3.1% bps', takeSub: '9.12% average fee across 22 categories', takeBar: 70,
              bookVal: '84.6%', bookPill: 'High Season', bookSub: 'Dec 12\u201328 at 98.2% booked capacity', bookBar: 84,
              coupVal: '1,840', coupPill: 'Q4 2025', coupSub: '12,450 registered couples overall', coupBar: 90,
              pillA: 'LKR 84.65M (52%)', pillB: 'LKR 63.30M (39%)', pillC: 'LKR 14.85M (9%)' },
        q3: { badge: 'Shoulder Season', realized: 5, max: 20, ticks: [5, 10, 15, 20], labels: ['Apr', 'May', 'Jun', 'Jul', 'Aug'],
              gmv: [8, 9.5, 12, 15, 18], payouts: [6.5, 7.5, 10, 12.5, 14], escrow: [4.5, 5.5, 7.5, 9.5, 11],
              gmvVal: 'LKR 98.4M', gmvPill: '+11.2%', gmvSub: 'Across all 22 wedding service categories', gmvBar: 62,
              takeVal: 'LKR 8.96M', takePill: '+1.2% bps', takeSub: '9.10% average fee across 22 categories', takeBar: 55,
              bookVal: '61.3%', bookPill: 'Shoulder', bookSub: 'Aug 04\u201318 at 74.0% booked capacity', bookBar: 61,
              coupVal: '920', coupPill: 'Q3 2025', coupSub: '10,610 registered couples overall', coupBar: 78,
              pillA: 'LKR 52.10M (53%)', pillB: 'LKR 37.34M (38%)', pillC: 'LKR 8.96M (9%)' },
        fy: { badge: 'FY 2025', realized: 3, max: 200, ticks: [50, 100, 150, 200], labels: ['Q1', 'Q2', 'Q3', 'Q4'],
              gmv: [64, 78, 108, 162], payouts: [50, 61, 86, 130], escrow: [38, 47, 66, 98],
              gmvVal: 'LKR 412.6M', gmvPill: '+34.7%', gmvSub: 'Across all 22 wedding service categories', gmvBar: 88,
              takeVal: 'LKR 37.64M', takePill: '+2.8% bps', takeSub: '9.12% average fee across 22 categories', takeBar: 76,
              bookVal: '72.8%', bookPill: 'Full Year', bookSub: 'Peak week Dec 12\u201328 at 98.2% capacity', bookBar: 73,
              coupVal: '4,310', coupPill: 'FY 2025', coupSub: '12,450 registered couples overall', coupBar: 90,
              pillA: 'LKR 84.65M (21%)', pillB: 'LKR 290.30M (70%)', pillC: 'LKR 37.64M (9%)' }
    };
    var MATRIX = {{ Illuminate\Support\Js::from(array_map(fn ($m) => [
        'name' => $m['name'], 'desc' => $m['desc'], 'gmv' => $m['gmv'], 'share' => $m['share'], 'bar' => $m['bar'], 'supply' => $m['supply'],
        'ticket' => $m['ticket'], 'take' => $m['take'], 'qoq' => $m['qoq'], 'icon' => $m['icon'], 'tile' => $m['tile'],
    ], $matrix)) }};
    var TILE_ICON = {
        'castle': '<path d="M22 20v-9H2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2Z"/><path d="M18 11V4H6v7"/><path d="M15 22v-4a3 3 0 0 0-6 0v4"/><path d="M22 11V9M2 11V9M6 4V2M18 4V2M10 4V2M14 4V2"/>',
        'video': '<path d="m16 13 5.2 3.5a.5.5 0 0 0 .8-.4V7.9a.5.5 0 0 0-.8-.4L16 10.5"/><rect x="2" y="6" width="14" height="12" rx="2"/>',
        'music': '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
        'shirt': '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
        'flower': '<circle cx="12" cy="12" r="3"/><path d="M12 9a4.5 4.5 0 1 0-4.5-4.5M12 9a4.5 4.5 0 1 1 4.5-4.5M12 15a4.5 4.5 0 1 0 4.5 4.5M12 15a4.5 4.5 0 1 1-4.5 4.5"/>',
        'circle-star': '<circle cx="12" cy="12" r="10"/><path d="m12 8 1.3 2.7 2.9.4-2.1 2 .5 2.9-2.6-1.4-2.6 1.4.5-2.9-2.1-2 2.9-.4z"/>',
        'camera': '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3z"/><circle cx="12" cy="13" r="3"/>',
        'cake': '<path d="M20 21v-8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8"/><path d="M4 16s.5-1 2-1 2.5 2 4 2 2.5-2 4-2 2.5 2 4 2 2-1 2-1"/><path d="M2 21h20"/><path d="M7 8v3M12 8v3M17 8v3"/><path d="M7 4h.01M12 4h.01M17 4h.01"/>',
        'car': '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
        'pagoda': '<path d="M12 2v2"/><path d="m3 8.5 9-4.5 9 4.5z"/><path d="M6 12h12"/><path d="m4 12.5-1 3.5h18l-1-3.5"/><path d="M6 16v5M18 16v5"/><path d="M10 21v-3h4v3"/>',
        'plane': '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
        'sliders': '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
        'users': '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'presentation': '<path d="M2 3h20"/><path d="M21 3v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V3"/><path d="m7 21 5-5 5 5"/>',
        'utensils': '<path d="m16 2-2.3 2.3a3 3 0 0 0 0 4.2l1.8 1.8a3 3 0 0 0 4.2 0L22 8"/><path d="M15 15 3.3 3.3a4.2 4.2 0 0 0 0 6l7.3 7.3c.7.7 2 .7 2.8 0L15 15Zm0 0 7 7"/><path d="m2.1 21.8 6.4-6.3"/><path d="m19 5-7 7"/>',
        'shield': '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
        'layout-grid': '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
        'nodes': '<circle cx="12" cy="12" r="2.2"/><circle cx="5" cy="5" r="1.8"/><circle cx="19" cy="5" r="1.8"/><circle cx="5" cy="19" r="1.8"/><circle cx="19" cy="19" r="1.8"/><path d="m6.3 6.3 4 4M17.7 6.3l-4 4M6.3 17.7l4-4M17.7 17.7l-4-4"/>',
        'star': '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'store': '<path d="m2 7 4.4-4.4A2 2 0 0 1 7.8 2h8.4a2 2 0 0 1 1.4.6L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20v3a2 2 0 0 1-2 2 2.7 2.7 0 0 1-2-.8 2.7 2.7 0 0 1-4 0 2.7 2.7 0 0 1-4 0 2.7 2.7 0 0 1-4 0A2.7 2.7 0 0 1 4 12a2 2 0 0 1-2-2Z"/>',
        'armchair': '<path d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3"/><path d="M3 16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v1.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V11a2 2 0 0 0-4 0z"/><path d="M5 18v2M19 18v2"/>',
        'rotate': '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>'
    };

    // =================== helpers ===================
    function $(s, r) { return (r || document).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
    function esc(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    function money(n) { return Number(n).toLocaleString('en-US'); }

    var toastEl = $('#toast'), toastTimer;
    function toast(msg) {
        toastEl.textContent = msg;
        toastEl.classList.remove('opacity-0', 'translate-y-3');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastEl.classList.add('opacity-0', 'translate-y-3'); }, 2800);
    }
    $$('[data-soon-link]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); toast('Detailed report page is built in a later feature.'); }); });

    var dlg = $('#anDialog'), onConfirm = null;
    function openDialog(o) {
        $('#dlgTitle').textContent = o.title;
        $('#dlgBody').innerHTML = o.body;
        var c = $('#dlgConfirm'); c.hidden = !o.confirm; c.textContent = o.confirm || '';
        $('#dlgBtns').className = 'mt-5 grid gap-2.5 ' + (o.confirm ? 'grid-cols-2' : 'grid-cols-1');
        onConfirm = o.onConfirm || null;
        dlg.showModal();
    }
    $('#dlgCancel').addEventListener('click', function () { dlg.close(); });
    $('#dlgConfirm').addEventListener('click', function () { dlg.close(); if (onConfirm) onConfirm(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });

    var openMenus = [];
    function dropdown(btn, menu) {
        function close() { menu.hidden = true; btn.setAttribute('aria-expanded', 'false'); }
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var willOpen = menu.hidden;
            openMenus.forEach(function (m) { m(); });
            if (willOpen) { menu.hidden = false; btn.setAttribute('aria-expanded', 'true'); }
        });
        menu.addEventListener('click', function (e) { e.stopPropagation(); });
        openMenus.push(close);
        return close;
    }
    document.addEventListener('click', function () { openMenus.forEach(function (m) { m(); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') openMenus.forEach(function (m) { m(); }); });

    // =================== GMV chart (inline SVG, drawn in the browser) ===================
    var NS = 'http://www.w3.org/2000/svg';
    var chartEl = $('#gmvChart'), wrap = $('#chartWrap'), tip = $('#chartTip');
    var cur = 'q4', hidden = { payouts: false, escrow: false, projected: false };
    function node(name, attrs, parent) {
        var n = document.createElementNS(NS, name);
        for (var k in attrs) n.setAttribute(k, attrs[k]);
        if (parent) parent.appendChild(n);
        return n;
    }
    function drawChart() {
        var P = PERIODS[cur], W = wrap.clientWidth, H = wrap.clientHeight;
        if (!W) return;
        chartEl.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
        chartEl.innerHTML = '';
        var L = 62, R = 10, T = 12, B = 36, pw = W - L - R, ph = H - T - B, n = P.labels.length;
        function Y(v) { return T + ph * (1 - v / P.max); }
        function CX(i) { return L + pw * (i + 0.5) / n; }
        var last = P.realized - 1;
        var defs = node('defs', {}, chartEl);
        var g1 = node('linearGradient', { id: 'gradReal', x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
        node('stop', { offset: '0%', 'stop-color': '#732f46', 'stop-opacity': '.38' }, g1); node('stop', { offset: '100%', 'stop-color': '#732f46', 'stop-opacity': '0' }, g1);
        var g2 = node('linearGradient', { id: 'gradProj', x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
        node('stop', { offset: '0%', 'stop-color': '#fedb9b', 'stop-opacity': '.65' }, g2); node('stop', { offset: '100%', 'stop-color': '#fedb9b', 'stop-opacity': '.05' }, g2);

        // grid + y labels
        P.ticks.forEach(function (t) {
            node('line', { x1: L, x2: W - R, y1: Y(t), y2: Y(t), stroke: '#e6dfd8', 'stroke-dasharray': '3 4' }, chartEl);
            var tx = node('text', { x: 0, y: Y(t) + 4, fill: '#8a7a80', 'font-size': 10.5 }, chartEl); tx.textContent = 'LKR ' + t + 'M';
        });
        node('line', { x1: L, x2: W - R, y1: Y(0), y2: Y(0), stroke: '#cfc7c0' }, chartEl);

        // area + line
        var hasProj = last < n - 1 && !hidden.projected;
        var realPts = [], projPts = [];
        for (var i = 0; i < n; i++) { if (i <= last) realPts.push([CX(i), Y(P.gmv[i])]); }
        for (var j = last; j < n; j++) projPts.push([CX(j), Y(P.gmv[j])]);
        function poly(pts) { return pts.map(function (p) { return p[0] + ',' + p[1]; }).join(' '); }
        if (realPts.length > 1) {
            node('polygon', { points: poly(realPts) + ' ' + realPts[realPts.length - 1][0] + ',' + Y(0) + ' ' + realPts[0][0] + ',' + Y(0), fill: 'url(#gradReal)' }, chartEl);
        }
        if (hasProj) node('polygon', { points: poly(projPts) + ' ' + projPts[projPts.length - 1][0] + ',' + Y(0) + ' ' + projPts[0][0] + ',' + Y(0), fill: 'url(#gradProj)' }, chartEl);

        // bars
        var bw = Math.max(8, Math.min(22, pw / n * 0.17));
        for (var b = 0; b < n; b++) {
            var proj = b > last;
            if (proj && hidden.projected) continue;
            var cx = CX(b);
            if (!hidden.payouts) node('rect', { x: cx - bw - 2, y: Y(P.payouts[b]), width: bw, height: Y(0) - Y(P.payouts[b]), rx: 2, fill: proj ? '#b99aa3' : '#732f46' }, chartEl);
            if (!hidden.escrow)  node('rect', { x: cx + 2,      y: Y(P.escrow[b]),  width: bw, height: Y(0) - Y(P.escrow[b]),  rx: 2, fill: proj ? '#fedb9b' : '#735a22' }, chartEl);
        }

        // lines + dots
        if (realPts.length > 1) node('polyline', { points: poly(realPts), fill: 'none', stroke: '#5c132e', 'stroke-width': 2.4, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }, chartEl);
        if (hasProj) node('polyline', { points: poly(projPts), fill: 'none', stroke: '#735a22', 'stroke-width': 2.2, 'stroke-dasharray': '5 4', 'stroke-linecap': 'round' }, chartEl);
        for (var d = 0; d < n; d++) {
            var projD = d > last;
            if (projD && hidden.projected) continue;
            var px = CX(d), py = Y(P.gmv[d]);
            if (d === last && last < n - 1) { node('circle', { cx: px, cy: py, r: 6.5, fill: '#fedb9b', stroke: '#5c132e', 'stroke-width': 2.2 }, chartEl); }
            else node('circle', { cx: px, cy: py, r: projD ? 4.5 : 4, fill: projD ? (d === n - 1 ? '#732f46' : '#735a22') : '#5c132e', stroke: '#fff', 'stroke-width': 2 }, chartEl);
        }

        // x labels
        var showValues = pw / n >= 78;
        for (var x = 0; x < n; x++) {
            var pr = x > last, isCur = x === last && last < n - 1, isEnd = x === n - 1 && pr;
            var txt = showValues ? P.labels[x] + ' (' + (pr ? 'Forecast ' : 'LKR ') + P.gmv[x] + 'M)' : P.labels[x];
            var t = node('text', { x: CX(x), y: H - 10, 'text-anchor': 'middle', 'font-size': 11.5, 'font-weight': (isCur || isEnd) ? 700 : 500, fill: isEnd ? '#735a22' : isCur ? '#5c132e' : pr ? '#8a7a80' : '#4a3a3f' }, chartEl);
            t.textContent = txt;
        }

        // hover columns + tooltip
        for (var h = 0; h < n; h++) (function (idx) {
            var col = node('rect', { x: L + pw * idx / n, y: T, width: pw / n, height: ph + 6, fill: 'transparent', style: 'cursor:pointer' }, chartEl);
            function show() {
                var pr = idx > last;
                tip.innerHTML = '<p class="font-bold text-[#fbd78a]">' + esc(P.labels[idx]) + ' &middot; ' + (pr ? 'Forecast' : 'Actual') + '</p>' +
                    '<p>Booking value: <strong>LKR ' + P.gmv[idx] + 'M</strong></p><p>Vendor payouts: <strong>LKR ' + P.payouts[idx] + 'M</strong></p><p>Funds held: <strong>LKR ' + P.escrow[idx] + 'M</strong></p>';
                tip.hidden = false;
                var left = CX(idx) + 16;
                if (left + 170 > W) left = CX(idx) - 170;
                tip.style.left = Math.max(4, left) + 'px'; tip.style.top = Math.max(0, Y(P.gmv[idx]) - 6) + 'px';
            }
            col.addEventListener('mouseenter', show); col.addEventListener('mousemove', show); col.addEventListener('click', show);
            col.addEventListener('mouseleave', function () { tip.hidden = true; });
        })(h);
    }
    if (window.ResizeObserver) new ResizeObserver(function () { drawChart(); }).observe(wrap); else window.addEventListener('resize', drawChart);
    $$('[data-legend]').forEach(function (b) {
        b.addEventListener('click', function () {
            var k = b.dataset.legend; hidden[k] = !hidden[k];
            b.setAttribute('aria-pressed', String(!hidden[k])); drawChart();
        });
    });

    // =================== KPI + period ===================
    function applyPeriod(key) {
        cur = key; var P = PERIODS[key];
        $$('[data-k]').forEach(function (el) { if (P[el.dataset.k] !== undefined) el.textContent = P[el.dataset.k]; });
        $$('[data-bar]').forEach(function (el) { el.style.width = P[el.dataset.bar + 'Bar'] + '%'; });
        $('#chartBadge').textContent = P.badge;
        drawChart();
    }
    var closePeriod = dropdown($('#periodBtn'), $('#periodMenu'));
    $$('#periodMenu [data-period]').forEach(function (b) {
        b.addEventListener('click', function () {
            $('#periodLabel').textContent = b.dataset.label;
            $$('#periodMenu [data-period]').forEach(function (x) { $('[data-tick]', x).classList.toggle('hidden', x !== b); });
            closePeriod(); applyPeriod(b.dataset.period); toast('Showing ' + b.dataset.label + ' (sample figures).');
        });
    });

    // =================== province filter ===================
    var closeProv = dropdown($('#provBtn'), $('#provMenu'));
    $$('#provMenu [data-prov]').forEach(function (b) {
        b.addEventListener('click', function () {
            var p = b.dataset.prov, shown = 0;
            $('#provLabel').textContent = b.dataset.label;
            $$('#provMenu [data-prov]').forEach(function (x) { $('[data-tick]', x).classList.toggle('hidden', x !== b); });
            $$('[data-region]').forEach(function (r) { var ok = p === 'all' || r.dataset.region === p; r.hidden = !ok; if (ok) shown++; });
            $('#regionEmpty').hidden = shown > 0;
            closeProv(); toast(p === 'all' ? 'Showing all provinces.' : 'Filtered regions: ' + b.dataset.label + '.');
        });
    });

    // =================== category matrix (sort + CSV) ===================
    var sort = { key: 'gmv', dir: -1 };
    var DASH = '<span class="text-muted">\u2014</span>';
    function has(v) { return v !== null && v !== undefined; }
    function renderMatrix() {
        var rows = MATRIX.slice().sort(function (a, b) {
            var av = a[sort.key], bv = b[sort.key], an = !has(av), bn = !has(bv);
            if (an && bn) return 0;
            if (an) return 1;
            if (bn) return -1;
            return (av - bv) * sort.dir;
        });
        $('#matrixBody').innerHTML = rows.map(function (m) {
            return '<tr class="transition-colors hover:bg-[#fffaf8]">' +
                '<td class="px-3 py-2.5"><div class="flex items-center gap-3"><span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg ' + m.tile + '"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + TILE_ICON[m.icon] + '</svg></span>' +
                    '<div class="min-w-0"><p class="text-[11.5px] font-semibold leading-tight text-ink">' + esc(m.name) + '</p><p class="mt-0.5 text-[9px] text-muted">' + esc(m.desc) + '</p></div></div></td>' +
                '<td class="px-2 py-2.5 text-right text-[11px] font-bold text-wine-dark">' + (has(m.gmv) ? 'LKR ' + m.gmv.toFixed(1) + 'M' : DASH) + '</td>' +
                '<td class="px-3 py-2.5">' + (has(m.share) ? '<div class="flex items-center gap-2"><div class="h-[5px] w-[90px] overflow-hidden rounded-full bg-[#f6e8e6]"><div class="h-full rounded-full" style="width:' + Math.max(8, m.share * 2.2) + '%;background:' + m.bar + '"></div></div><span class="text-[9.5px] font-bold text-ink">' + m.share.toFixed(1) + '%</span></div>' : DASH) + '</td>' +
                '<td class="px-2 py-2.5 text-center">' + (has(m.supply) ? '<span class="whitespace-nowrap rounded bg-[#f3e6e3] px-2 py-0.5 text-[9px] font-semibold text-ink">' + esc(m.supply) + '</span>' : DASH) + '</td>' +
                '<td class="px-2 py-2.5 text-right text-[11px] font-semibold text-ink">' + (has(m.ticket) ? 'LKR ' + money(m.ticket) : DASH) + '</td>' +
                '<td class="px-2 py-2.5 text-center">' + (has(m.take) ? '<span class="rounded-full bg-[#fdf0d6] px-2 py-0.5 text-[9px] font-bold text-[#735a22]">' + m.take.toFixed(1) + '%</span>' : DASH) + '</td>' +
                '<td class="px-3 py-2.5 text-right text-[9.5px] font-bold text-[#2f7a4b]">' + (has(m.qoq) ? '&uarr; +' + m.qoq.toFixed(1) + '%' : DASH) + '</td></tr>';
        }).join('');
        $$('[data-sort]').forEach(function (b) { $('[data-arrow]', b).textContent = b.dataset.sort === sort.key ? (sort.dir === -1 ? '\u2193' : '\u2191') : ''; });
    }
    $$('[data-sort]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (sort.key === b.dataset.sort) sort.dir = -sort.dir; else { sort.key = b.dataset.sort; sort.dir = -1; }
            renderMatrix();
        });
    });
    $('#csvBtn').addEventListener('click', function () {
        var lines = ['Wedding Category,Booking Value (LKR M),Market Share %,Vendors,Average Booking Value (LKR),Platform Fee %,Quarterly Growth %'];
        function csv(v) { return v === null || v === undefined ? '' : v; }
        MATRIX.forEach(function (m) { lines.push(['"' + m.name + '"', csv(m.gmv), csv(m.share), '"' + (m.supply || '') + '"', csv(m.ticket), csv(m.take), csv(m.qoq)].join(',')); });
        var url = URL.createObjectURL(new Blob([lines.join('\n')], { type: 'text/csv' }));
        var a = document.createElement('a'); a.href = url; a.download = 'wedding-category-performance-sample.csv';
        document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
        toast('CSV downloaded (sample data only).');
    });

    // =================== buttons ===================
    $('#pdfBtn').addEventListener('click', function () { toast('Export Report - demo only, no file was created.'); });
    $('#briefBtn').addEventListener('click', function () { toast('Generate Report - demo only, no file was created.'); });
    $('#hashBtn').addEventListener('click', function () { toast('Activity report export - demo only, nothing was generated.'); });
    $('#verifyBtn').addEventListener('click', function () {
        openDialog({ title: 'Payment & Compliance Details', body: '<p>Payment compliance is at <strong class="text-ink">99.7%</strong>, with the vendor dispute rate at <strong class="text-ink">0.24%</strong> and all payment records reconciled.</p><p class="mt-1.5">Sample status only - no live verification is performed.</p>' });
    });
    $('#digestBtn').addEventListener('click', function () {
        openDialog({
            title: 'Schedule analytics report',
            body: '<fieldset class="space-y-2 text-[12px] text-ink"><label class="flex items-center gap-2"><input type="radio" name="freq" value="daily 08:00" class="accent-wine-dark" checked> Daily at 08:00 (Colombo)</label>' +
                  '<label class="flex items-center gap-2"><input type="radio" name="freq" value="weekly (Monday)" class="accent-wine-dark"> Weekly, every Monday</label>' +
                  '<label class="flex items-center gap-2"><input type="radio" name="freq" value="monthly (1st)" class="accent-wine-dark"> Monthly, on the 1st</label></fieldset>',
            confirm: 'Schedule Report',
            onConfirm: function () { var r = $('input[name="freq"]:checked'); toast('Report scheduled: ' + (r ? r.value : '') + ' (demo only, nothing saved).'); }
        });
    });
    $$('[data-gov]').forEach(function (b) {
        b.addEventListener('click', function () {
            var p = b.dataset.gov.split('|');
            openDialog({ title: p[0], body: '<p>' + esc(p[1]) + '</p><p class="mt-1.5">Status: <strong class="text-ink">' + esc(p[2]) + '</strong></p>' });
        });
    });

    // =================== init ===================
    renderMatrix();
    applyPeriod('q4');
})();
</script>
@endpush
