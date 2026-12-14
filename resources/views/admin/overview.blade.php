@extends('layouts.admin')

@section('title', 'Executive Administration - WeddingSphere Admin')

{{-- ============================================================
     FRONTEND-ONLY PAGE: all figures below are hard-coded sample
     data. No controller, model, API or database is used.
     ============================================================ --}}
@section('content')
@php
    // ---- KPI cards (sample figures, refreshed by the period selector) ----------
    $kpis = [
        ['label' => 'Total Registered Couples', 'key' => 'users', 'value' => '14,820', 'prefix' => null,
         'icon' => 'users', 'iconCls' => 'bg-chip text-wine-dark',
         'subIcon' => 'heart', 'subKey' => 'usersSub', 'sub' => 'Couples registered on WeddingSphere',
         'deltaKey' => 'usersDelta', 'delta' => '12.4%'],

        ['label' => 'Total Vendors', 'key' => 'vendors', 'value' => '2,120', 'prefix' => null,
         'icon' => 'store', 'iconCls' => 'bg-gold-bg text-gold-ink',
         'subIcon' => 'map-pin', 'subKey' => 'vendorsSub', 'sub' => '250 venues · 1,870 service vendors',
         'deltaKey' => null, 'delta' => null],

        ['label' => 'Active Bookings', 'key' => 'bookings', 'value' => '1,240', 'prefix' => null,
         'icon' => 'calendar-check', 'iconCls' => 'bg-[#efe6e3] text-[#5b4a3a]',
         'subIcon' => 'receipt', 'subKey' => 'bookingsSub', 'sub' => '382 contracts · 3 in dispute',
         'deltaKey' => null, 'delta' => null],

        ['label' => 'Total Booking Value (LKR)', 'key' => 'value', 'value' => '162.8M', 'prefix' => 'LKR',
         'icon' => 'banknote', 'iconCls' => 'bg-[#efeadf] text-[#2f7a4b]',
         'subIcon' => 'shield-check', 'subKey' => 'valueSub', 'sub' => 'LKR 84.65M in funds held for bookings',
         'deltaKey' => null, 'delta' => null],
    ];

    // ---- Priority alerts (sample) ----------------------------------------------
    $alerts = [
        ['priority' => 'High', 'badge' => 'bg-[#fddcdc] text-[#b3303f]',
         'card' => 'bg-gradient-to-r from-[#fcecea] via-[#fdf4f3] to-[#fffafa]',
         'icon' => 'triangle-alert', 'iconCls' => 'bg-[#fbd5d5] text-[#c43d4b]',
         'title' => 'Coastal booking affected by weather',
         'body' => '<strong class="font-bold">#WS-BK-9104:</strong> Strong monsoon swell at the Bentota coastal venue. The couple and the vendor need a decision on an indoor pavilion.',
         'time' => '18 mins ago', 'action' => 'Review Booking',
         'href' => null, 'toast' => 'Booking #WS-BK-9104 - the review screen is a demo only.'],

        ['priority' => 'Medium', 'badge' => 'bg-gold-bg text-gold-ink',
         'card' => 'bg-gradient-to-r from-white via-[#fffaf1] to-[#fff3dc]',
         'icon' => 'bell', 'iconCls' => 'bg-gold-bg text-gold-ink',
         'title' => 'Vendor verification is falling behind',
         'body' => '<strong class="font-bold">6 applications</strong> are still waiting for business registration and clearance documents ahead of the next wedding weekend.',
         'time' => '32 mins ago', 'action' => 'Review Application',
         'href' => route('admin.vendor-applications'), 'toast' => null],

        ['priority' => 'Low', 'badge' => 'bg-chip text-muted',
         'card' => 'bg-gradient-to-r from-[#fdfcfb] via-[#fbf8f5] to-[#f8f4f0]',
         'icon' => 'message-alert', 'iconCls' => 'bg-[#efe6e3] text-[#5b4a3a]',
         'title' => 'Vendor review needs moderation',
         'body' => '<strong class="font-bold">Review #REV-482</strong> was flagged for tone moderation and is waiting for a decision before it is published.',
         'time' => '1 hour ago', 'action' => 'View Details',
         'href' => null, 'toast' => 'Review #REV-482 - the moderation screen is a demo only.'],
    ];

    // ---- Vendor verification queue (sample) -------------------------------------
    $vendors = [
        ['name' => 'Araliya Nuptial Mandaps & Decor', 'category' => 'Decorations & Floral', 'place' => 'Galle Fort',
         'applied' => '08 Dec 2025', 'ago' => '3h ago',
         'status' => 'Pending Review', 'statusCls' => 'bg-gold-bg text-gold-ink'],

        ['name' => 'Symphony Strings String Quartet', 'category' => 'Entertainment & Music', 'place' => 'Colombo 07',
         'applied' => '08 Dec 2025', 'ago' => '8h ago',
         'status' => 'Documents Missing', 'statusCls' => 'bg-[#fddcdc] text-[#b3303f]'],

        ['name' => 'Master Somapala Astrological Services', 'category' => 'Poruwa & Nekath', 'place' => 'Kandy Central',
         'applied' => '07 Dec 2025', 'ago' => '14h ago',
         'status' => 'Ready for Review', 'statusCls' => 'bg-[#e6efe8] text-[#3b7a52]'],
    ];

    // ---- Wedding market overview: category performance (sample) ------------------
    $categories = [
        ['Wedding Venues', 'LKR 44.0M', '40%', 40, 'bg-[#5c132e]'],
        ['Photography & Videography', 'LKR 22.6M', '21%', 21, 'bg-[#735a22]'],
        ['Catering', 'LKR 16.4M', '15%', 15, 'bg-[#732f46]'],
        ['Decorations & Floral', 'LKR 12.0M', '11%', 11, 'bg-[#e5c383]'],
        ['Bridal Wear & Jewellery', 'LKR 8.7M', '8%', 8, 'bg-[#85737a]'],
        ['Entertainment & Music', 'LKR 5.5M', '5%', 5, 'bg-[#c9a86a]'],
    ];

    // ---- Wedding market overview: regional performance (sample) ------------------
    $regions = [
        ['Colombo', 'LKR 46.8M', '43%'],
        ['Galle', 'LKR 31.4M', '29%'],
        ['Kandy', 'LKR 19.2M', '17%'],
        ['Negombo', 'LKR 11.8M', '11%'],
    ];

    // ---- System health indicators (static sample, no live checks) ----------------
    $systems = [
        ['Database Connection', 'Operational', 'text-[#2f7a4b]', 'bg-[#2f8f5b]',
         '4.2TB of 8.0TB storage in use', 'server'],
        ['Platform Availability', 'Operational', 'text-[#2f7a4b]', 'bg-[#2f8f5b]',
         '99.98% uptime this month', 'cloud-check'],
        ['Payment Service', 'Attention Required', 'text-gold-ink', 'bg-[#d9a63a]',
         'Payouts delayed for one partner bank', 'wallet'],
        ['Notification Service', 'Operational', 'text-[#2f7a4b]', 'bg-[#2f8f5b]',
         'Email and SMS delivered on time', 'bell'],
    ];

    // ---- Recent admin activity (sample) -----------------------------------------
    $activity = [
        ['admin' => 'Dr. L. Alwis', 'role' => 'Lead Administrator',
         'action' => 'Approved vendor application', 'target' => 'Araliya Nuptial Mandaps & Decor',
         'time' => '11 Dec 2025, 10:42 AM'],
        ['admin' => 'S. Perera', 'role' => 'Compliance Officer',
         'action' => 'Flagged a vendor review for moderation', 'target' => 'Review #REV-482',
         'time' => '11 Dec 2025, 09:15 AM'],
        ['admin' => 'M. Fernando', 'role' => 'Operations Administrator',
         'action' => 'Reviewed a booking dispute', 'target' => 'Booking #WS-BK-9104',
         'time' => '11 Dec 2025, 08:30 AM'],
        ['admin' => 'Dr. L. Alwis', 'role' => 'Lead Administrator',
         'action' => 'Updated platform settings', 'target' => 'Payment & notification settings',
         'time' => '11 Dec 2025, 07:45 AM'],
    ];
@endphp

{{-- ====================== Page header band (full width) ====================== --}}
<div class="-mx-4 -mt-5 border-b border-line/60 bg-[#fdfcfb] px-4 pb-5 pt-4 sm:-mx-6 sm:px-6">
    <div class="mx-auto max-w-[1130px]">

        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-[10px] font-medium text-muted">
                <a href="{{ route('admin.overview') }}" class="transition hover:text-wine">Admin</a>
                <span class="text-muted-2">/</span>
                <strong class="font-semibold text-ink">Overview</strong>
            </nav>
            <p class="flex items-center gap-1.5 text-[10px] text-muted">
                <i class="relative inline-flex size-1.5"><span class="absolute inset-0 animate-ping rounded-full bg-[#2f8f5b]/50"></span><span class="relative size-1.5 rounded-full bg-[#2f8f5b]"></span></i>
                Platform status: Operational
            </p>
        </div>

        <div class="mt-3 flex flex-col gap-4 min-[1500px]:flex-row min-[1500px]:items-center min-[1500px]:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 lg:flex-nowrap">
                    <h1 class="font-serif text-[24px] font-semibold leading-[1.2] text-wine-dark sm:text-[26px] lg:whitespace-nowrap lg:text-[25px]">Executive Administration &amp; Platform</h1>
                    <span id="livePill" class="shrink-0 whitespace-nowrap rounded-md bg-[#fbd78a] px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-[#8a5a10]">Live 2025</span>
                </div>
                <p class="mt-1.5 max-w-[560px] text-[11.5px] leading-relaxed text-muted">Monitor platform activity, manage important operations, and oversee the WeddingSphere platform.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 min-[1400px]:shrink-0">
                {{-- period selector --}}
                <div class="relative">
                    <button type="button" id="periodBtn" aria-haspopup="listbox" aria-expanded="false"
                            class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f4efe8] px-3 text-[10.5px] font-semibold text-ink transition hover:bg-[#eee7dd]">
                        <x-admin.icon name="calendar" :size="13" class="text-muted" />
                        <span id="periodLabel">Nuptial High Season (Q4 2025)</span>
                        <x-admin.icon name="chevron-down" :size="12" class="text-muted" />
                    </button>
                    <ul id="periodMenu" role="listbox" hidden
                        class="absolute left-0 z-30 mt-1.5 w-[236px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.16)] ring-1 ring-line/60 sm:left-auto sm:right-0">
                        <li><button type="button" role="option" data-period="q4" class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-[11px] font-medium text-ink transition hover:bg-chip">Nuptial High Season (Q4 2025) <x-admin.icon name="check" :size="12" class="text-wine" data-tick /></button></li>
                        <li><button type="button" role="option" data-period="q1" class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-[11px] font-medium text-ink transition hover:bg-chip">Off-Season (Q1 2026) <x-admin.icon name="check" :size="12" class="hidden text-wine" data-tick /></button></li>
                        <li><button type="button" role="option" data-period="fy" class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-[11px] font-medium text-ink transition hover:bg-chip">Full Year 2025 <x-admin.icon name="check" :size="12" class="hidden text-wine" data-tick /></button></li>
                    </ul>
                </div>

                <button type="button" id="pauseBtn" aria-pressed="false"
                        class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f6dede] px-3 text-[10.5px] font-semibold text-[#c43d4b] transition hover:bg-[#f2cfcf]">
                    <x-admin.icon name="lock" :size="13" /> <span id="pauseLabel">Pause Payments</span>
                </button>

                <button type="button" id="auditBtn"
                        class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-3.5 text-[10.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                    <x-admin.icon name="download" :size="13" /> Download Report (PDF)
                </button>
            </div>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1090px] space-y-5 pt-5 sm:pt-6">

    {{-- ====================== KPI cards ====================== --}}
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Platform key figures">
        @foreach ($kpis as $c)
            <article class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[9px] font-semibold uppercase tracking-[.08em] text-muted">{{ $c['label'] }}</p>
                        <div class="mt-1.5 flex flex-wrap items-baseline gap-x-1.5 gap-y-1">
                            @if ($c['prefix'])
                                <span class="text-[10px] font-bold text-[#735a22]">{{ $c['prefix'] }}</span>
                            @endif
                            <span data-kpi="{{ $c['key'] }}" class="font-serif text-[34px] font-semibold leading-none text-wine-dark">{{ $c['value'] }}</span>
                            @if ($c['delta'])
                                <span class="inline-flex items-center gap-0.5 rounded-md bg-[#e6efe8] px-1.5 py-0.5 text-[9px] font-bold text-[#3b7a52]"><x-admin.icon name="arrow-up" :size="9" :stroke="3" /><span data-kpi="{{ $c['deltaKey'] }}">{{ $c['delta'] }}</span></span>
                            @endif
                        </div>
                    </div>
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full {{ $c['iconCls'] }}"><x-admin.icon :name="$c['icon']" :size="16" /></span>
                </div>
                <p class="mt-3.5 flex items-center gap-1.5 rounded-lg bg-bg-soft px-2 py-1.5 text-[9.5px] text-muted">
                    <x-admin.icon :name="$c['subIcon']" :size="11" class="text-muted-2" />
                    <span data-kpi="{{ $c['subKey'] }}" class="truncate">{{ $c['sub'] }}</span>
                </p>
            </article>
        @endforeach
    </section>

    {{-- ====================== High-priority alerts ====================== --}}
    <section id="alerts" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" aria-label="High-priority alerts">
        @foreach ($alerts as $a)
            <article data-alert class="relative overflow-hidden rounded-xl {{ $a['card'] }} p-3.5 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition-all duration-300 {{ $loop->last ? 'md:col-span-2 xl:col-span-1' : '' }}">
                <div class="flex items-start gap-3">
                    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full {{ $a['iconCls'] }}"><x-admin.icon :name="$a['icon']" :size="15" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-3">
                            <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-[.06em] {{ $a['badge'] }}">{{ $a['priority'] }} priority</span>
                            <span class="shrink-0 text-[9.5px] text-muted-2">{{ $a['time'] }}</span>
                        </div>
                        <h3 class="mt-1.5 text-[12px] font-semibold leading-snug text-ink">{{ $a['title'] }}</h3>
                        <p class="mt-1 text-[11px] leading-relaxed text-muted">{!! $a['body'] !!}</p>
                        <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[9.5px]">
                            @if ($a['href'])
                                <a href="{{ $a['href'] }}" class="inline-flex items-center gap-1 font-bold text-wine-dark transition hover:underline">{{ $a['action'] }} <x-admin.icon name="arrow-right" :size="10" :stroke="2.5" /></a>
                            @else
                                <button type="button" data-toast="{{ $a['toast'] }}" class="inline-flex items-center gap-1 font-bold text-wine-dark transition hover:underline">{{ $a['action'] }} <x-admin.icon name="arrow-right" :size="10" :stroke="2.5" /></button>
                            @endif
                            <span class="text-muted-2">&bull;</span>
                            <button type="button" data-dismiss class="font-medium text-muted transition hover:text-wine-dark hover:underline">Dismiss</button>
                        </p>
                    </div>
                </div>
            </article>
        @endforeach
    </section>

    {{-- ====================== Recent bookings + vendor verification ====================== --}}
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.62fr)_minmax(0,1fr)] xl:items-start">

        {{-- Recent Bookings & Payments --}}
        <section class="min-w-0 overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Recent bookings and payments">
            <div class="flex flex-wrap items-start justify-between gap-3 px-4 pb-3 pt-4">
                <div>
                    <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Recent Bookings &amp; Payments</h2>
                    <p class="mt-0.5 text-[10px] text-muted">Latest reservations and the payment status of each booking</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <button type="button" id="filterBtn" aria-haspopup="menu" aria-expanded="false" class="inline-flex h-7 items-center gap-1.5 rounded-md bg-[#f4efe8] px-2.5 text-[10px] font-semibold text-ink transition hover:bg-[#eee7dd]">
                            <x-admin.icon name="sliders-h" :size="12" /> <span id="filterLabel">All statuses</span>
                        </button>
                        <ul id="filterMenu" role="menu" hidden class="absolute right-0 z-30 mt-1.5 w-[190px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.16)] ring-1 ring-line/60">
                            @foreach ([['all', 'All statuses'], ['paid', 'Paid'], ['pending', 'Pending'], ['partial', 'Partially Paid'], ['review', 'Under Review'], ['disputed', 'Disputed']] as [$fv, $fl])
                                <li><button type="button" role="menuitemradio" data-filter="{{ $fv }}" data-label="{{ $fl }}" class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-[10.5px] font-medium text-ink transition hover:bg-chip">{{ $fl }} <x-admin.icon name="check" :size="11" :class="$loop->first ? 'text-wine' : 'hidden text-wine'" data-tick /></button></li>
                            @endforeach
                        </ul>
                    </div>
                    @php $bookingsUrl = \Illuminate\Support\Facades\Route::has('admin.bookings') ? route('admin.bookings') : '#'; @endphp
                    <a href="{{ $bookingsUrl }}" @if ($bookingsUrl === '#') data-soon-link @endif class="inline-flex h-7 items-center gap-1.5 rounded-md bg-wine-dark px-2.5 text-[10px] font-semibold text-white transition hover:bg-wine">View All Bookings <x-admin.icon name="arrow-right" :size="11" /></a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] border-collapse text-left">
                    <thead>
                        <tr class="bg-bg-soft text-[8.5px] font-bold uppercase tracking-[.1em] text-muted">
                            <th class="px-4 py-2.5 font-bold">Booking Reference</th>
                            <th class="px-2 py-2.5 font-bold">Couple Name</th>
                            <th class="px-2 py-2.5 font-bold">Vendor Name</th>
                            <th class="px-2 py-2.5 font-bold">Wedding Date</th>
                            <th class="px-2 py-2.5 text-right font-bold">Booking Amount (LKR)</th>
                            <th class="px-2 py-2.5 font-bold">Payment Status</th>
                            <th class="px-4 py-2.5 text-right font-bold">Action</th>
                        </tr>
                    </thead>
                    <tbody id="bookingsBody" class="divide-y divide-line/60"></tbody>
                </table>
            </div>
            <p id="bookingsEmpty" hidden class="px-4 py-10 text-center text-[11.5px] text-muted">No bookings match this status.</p>

            <div class="flex flex-wrap items-center justify-between gap-3 bg-bg-soft px-4 py-2.5">
                <p id="bookingsShowing" class="text-[9.5px] font-semibold text-muted">Showing 1&ndash;6 of 12 recent bookings</p>
                <nav id="bookingsPager" class="flex items-center gap-1" aria-label="Bookings pagination"></nav>
            </div>
        </section>

        {{-- Vendor Verification --}}
        <section class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Vendor verification queue">
            <div class="flex items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold leading-tight text-wine-dark"><x-admin.icon name="badge-check" :size="16" class="text-[#735a22]" /> Vendor Verification</h2>
                <a href="{{ route('admin.vendor-applications') }}" class="rounded-full bg-gold-bg px-2 py-0.5 text-[9px] font-bold text-gold-ink transition hover:bg-[#fbd78a]">6 Pending Review</a>
            </div>
            <p class="mt-1 text-[10px] leading-snug text-muted">New vendor applications and their verification status.</p>

            <div class="mt-3 space-y-2.5">
                @foreach ($vendors as $v)
                    <article data-vendor data-name="{{ $v['name'] }}" class="rounded-lg bg-bg-soft p-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[8px] font-bold uppercase tracking-[.06em] text-muted-2">Vendor/Business Name</p>
                                <h3 class="mt-0.5 text-[11.5px] font-semibold leading-tight text-ink">{{ $v['name'] }}</h3>
                                <p class="mt-0.5 flex items-center gap-1 text-[9.5px] text-muted"><x-admin.icon name="map-pin" :size="10" class="text-muted-2" /> {{ $v['place'] }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-[8px] font-bold uppercase tracking-[.06em] text-muted-2">Verification Status</p>
                                <span class="mt-0.5 inline-block rounded px-1.5 py-0.5 text-[8px] font-bold {{ $v['statusCls'] }}">{{ $v['status'] }}</span>
                            </div>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 rounded-md bg-white px-2 py-1.5">
                            <div class="min-w-0">
                                <p class="text-[8px] font-bold uppercase tracking-[.06em] text-muted-2">Vendor Category</p>
                                <p class="mt-0.5 truncate text-[9.5px] font-semibold text-ink">{{ $v['category'] }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[8px] font-bold uppercase tracking-[.06em] text-muted-2">Application Date</p>
                                <p class="mt-0.5 truncate text-[9.5px] font-medium text-ink">{{ $v['applied'] }} <span class="text-muted-2">&bull;</span> {{ $v['ago'] }}</p>
                            </div>
                        </div>
                        <div data-vendor-actions class="mt-2 flex flex-wrap items-center justify-end gap-1.5">
                            <button type="button" data-review class="rounded bg-white px-2 py-1 text-[9px] font-bold text-ink shadow-sm transition hover:bg-chip">Review Application</button>
                            <button type="button" data-reject class="rounded px-2 py-1 text-[9px] font-bold text-[#b3303f] transition hover:bg-[#fddcdc]">Reject</button>
                            <button type="button" data-approve class="rounded bg-wine-dark px-2 py-1 text-[9px] font-bold text-white transition hover:bg-wine">Approve</button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </div>

    {{-- ====================== Wedding market overview + system health ====================== --}}
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.42fr)_minmax(0,1fr)]">

        {{-- Wedding Market Overview --}}
        <section class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Wedding market overview">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Wedding Market Overview</h2>
                    <p class="mt-0.5 text-[10px] text-muted">Category and regional performance for the Q4 2025 season</p>
                </div>
                <span class="rounded-md bg-[#f3eee3] px-2 py-1 text-[9px] font-bold text-gold-ink">Q4 2025</span>
            </div>

            <ul class="mt-3 space-y-2">
                @foreach ($categories as [$name, $amount, $share, $pct, $bar])
                    <li class="group" title="{{ $name }} - {{ $amount }}">
                        <div class="flex items-center justify-between gap-3 text-[10px]">
                            <span class="min-w-0 truncate font-semibold text-ink">{{ $name }}</span>
                            <span class="shrink-0 tabular-nums text-muted">{{ $share }} <span class="text-muted-2">&middot;</span> {{ $amount }}</span>
                        </div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-[#f3efe9]"><div class="h-full rounded-full {{ $bar }} transition duration-300 group-hover:brightness-110" style="width: {{ $pct }}%"></div></div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-3.5">
                <p class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted">Top Regions</p>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($regions as [$region, $value, $share])
                        <div class="rounded-lg bg-bg-soft p-2">
                            <p class="flex items-center gap-1 text-[9.5px] font-semibold text-ink"><x-admin.icon name="map-pin" :size="10" class="text-[#735a22]" /> {{ $region }}</p>
                            <p class="mt-1 text-[12px] font-bold leading-none text-wine-dark">{{ $value }}</p>
                            <p class="mt-1 text-[8.5px] text-muted">{{ $share }} of bookings</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- System Health --}}
        <section class="flex min-w-0 flex-col rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="System health">
            <div class="flex items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold leading-tight text-wine-dark"><x-admin.icon name="server" :size="16" /> System Health</h2>
                <span class="inline-flex items-center gap-1.5 text-[9px] font-semibold text-gold-ink"><i class="size-1.5 rounded-full bg-[#d08a1a]"></i> 1 needs attention</span>
            </div>
            <div class="mt-3 grid flex-1 grid-cols-1 gap-2">
                @foreach ($systems as [$name, $status, $tone, $dot, $detail, $icon])
                    <div class="flex flex-col justify-center rounded-lg bg-bg-soft px-2.5 py-2 transition duration-300 hover:-translate-y-0.5 hover:shadow-md hover:shadow-wine/10">
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex min-w-0 items-center gap-1.5 text-[10px] font-semibold text-ink"><x-admin.icon :name="$icon" :size="11" class="text-muted" /><span class="truncate">{{ $name }}</span></span>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-white px-1.5 py-0.5 text-[8px] font-bold {{ $tone }}"><i class="size-1 rounded-full {{ $dot }}"></i>{{ $status }}</span>
                        </div>
                        <p class="mt-1 pl-[18px] text-[9px] leading-snug text-muted">{{ $detail }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- ====================== Recent admin activity ====================== --}}
    <section class="min-w-0 overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Recent admin activity">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 pb-3 pt-4">
            <h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold leading-tight text-wine-dark"><x-admin.icon name="scroll" :size="16" /> Recent Admin Activity</h2>
            <a href="{{ route('admin.audit') }}" class="inline-flex items-center gap-1 text-[9.5px] font-bold text-wine-dark transition hover:text-wine hover:underline">View All Activity <x-admin.icon name="chevron-right" :size="12" /></a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] border-collapse text-left">
                <thead>
                    <tr class="bg-bg-soft text-[8.5px] font-bold uppercase tracking-[.1em] text-muted">
                        <th class="px-4 py-2.5 font-bold">Administrator</th>
                        <th class="px-2 py-2.5 font-bold">Action Performed</th>
                        <th class="px-2 py-2.5 font-bold">Affected User or Record</th>
                        <th class="px-4 py-2.5 text-right font-bold">Date and Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/60">
                    @foreach ($activity as $a)
                        <tr class="transition-colors hover:bg-[#fffaf8]">
                            <td class="px-4 py-2.5 align-middle">
                                <p class="text-[10.5px] font-bold text-ink">{{ $a['admin'] }}</p>
                                <p class="mt-0.5 text-[9px] text-muted">{{ $a['role'] }}</p>
                            </td>
                            <td class="px-2 py-2.5 align-middle"><p class="text-[10px] font-medium text-ink">{{ $a['action'] }}</p></td>
                            <td class="px-2 py-2.5 align-middle"><p class="text-[10px] text-muted">{{ $a['target'] }}</p></td>
                            <td class="px-4 py-2.5 text-right align-middle"><p class="whitespace-nowrap text-[9.5px] text-muted">{{ $a['time'] }}</p></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- ====================== Frontend-only dialog + toast ====================== --}}
<dialog id="ovDialog" class="m-auto w-[min(92vw,430px)] rounded-2xl bg-white p-0 text-ink shadow-[0_24px_60px_rgba(92,19,46,.30)] backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]">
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

<div id="toast" role="status" aria-live="polite"
     class="pointer-events-none fixed bottom-4 left-1/2 z-[60] max-w-[92vw] -translate-x-1/2 translate-y-3 rounded-lg bg-wine-dark px-4 py-2.5 text-[12px] font-medium text-white opacity-0 shadow-xl shadow-wine/30 transition duration-300"></div>
@endsection

@push('scripts')
<script>
(function () {
    // =================== sample data (frontend only) ===================
    var PERIODS = {
        q4: { label: 'Nuptial High Season (Q4 2025)', pill: 'Live 2025',
              users: '14,820', usersDelta: '12.4%', usersSub: 'Couples registered on WeddingSphere',
              vendors: '2,120', vendorsSub: '250 venues · 1,870 service vendors',
              bookings: '1,240', bookingsSub: '382 contracts · 3 in dispute',
              value: '162.8M', valueSub: 'LKR 84.65M in funds held for bookings' },
        q1: { label: 'Off-Season (Q1 2026)', pill: 'Q1 2026',
              users: '15,310', usersDelta: '3.3%', usersSub: 'Couples registered on WeddingSphere',
              vendors: '2,184', vendorsSub: '254 venues · 1,930 service vendors',
              bookings: '620', bookingsSub: '176 contracts · 1 in dispute',
              value: '71.4M', valueSub: 'LKR 41.20M in funds held for bookings' },
        fy: { label: 'Full Year 2025', pill: 'FY 2025',
              users: '14,820', usersDelta: '27.9%', usersSub: 'Couples registered on WeddingSphere',
              vendors: '2,120', vendorsSub: '250 venues · 1,870 service vendors',
              bookings: '3,860', bookingsSub: '1,204 contracts · 9 in dispute',
              value: '412.6M', valueSub: 'LKR 214.80M in funds held for bookings' }
    };

    var BOOKINGS = [
        { ref: '#WS-BK-8921', couple: 'Claire & Julian Jayawardena', vendor: 'Golden Moments Cinema', date: 'Dec 18, 2025', amount: '350,000', status: 'partial', action: 'View Details' },
        { ref: '#WS-BK-9104', couple: 'Dr. Tashya & Shehan Aluthge', vendor: 'Saman Villas Bentota', date: 'Feb 14, 2026', amount: '420,000', status: 'disputed', action: 'View Details' },
        { ref: '#WS-BK-8840', couple: 'Shenali & Dinuka Wickramaratne', vendor: 'Serendib Floral Artistry', date: 'Nov 28, 2025', amount: '280,000', status: 'paid', action: 'View Details' },
        { ref: '#WS-BK-8755', couple: 'Ruwan & Nilmini De Silva', vendor: 'Master Chinthaka Bera', date: 'Dec 04, 2025', amount: '95,000', status: 'pending', action: 'View Details' },
        { ref: '#WS-BK-8712', couple: 'Amaya & Kavinda Rajapaksa', vendor: 'Lagoon Lights Photography', date: 'Dec 21, 2025', amount: '185,000', status: 'partial', action: 'View Details' },
        { ref: '#WS-BK-8698', couple: 'Nethmi & Sanjaya Perera', vendor: 'Cinnamon Crest Ballroom', date: 'Jan 10, 2026', amount: '640,000', status: 'review', action: 'View Details' },
        { ref: '#WS-BK-8671', couple: 'Dilani & Harsha Gunawardena', vendor: 'Kandyan Dance Collective', date: 'Nov 22, 2025', amount: '120,000', status: 'paid', action: 'View Details' },
        { ref: '#WS-BK-8644', couple: 'Ishara & Tharaka Bandara', vendor: 'Ceylon Bridal Atelier', date: 'Dec 12, 2025', amount: '230,000', status: 'pending', action: 'View Details' },
        { ref: '#WS-BK-8620', couple: 'Sachini & Ravindu Herath', vendor: 'Galle Fort Catering Co.', date: 'Dec 27, 2025', amount: '510,000', status: 'disputed', action: 'View Details' },
        { ref: '#WS-BK-8598', couple: 'Piumi & Lakshan Senanayake', vendor: 'Sigiri Sound & Light', date: 'Nov 30, 2025', amount: '96,000', status: 'paid', action: 'View Details' },
        { ref: '#WS-BK-8575', couple: 'Hasini & Chamara Weerasinghe', vendor: 'Pearl Coast Decor', date: 'Jan 03, 2026', amount: '310,000', status: 'partial', action: 'View Details' },
        { ref: '#WS-BK-8541', couple: 'Anjali & Nuwan Fonseka', vendor: 'Royal Ratnapura Gems', date: 'Feb 01, 2026', amount: '275,000', status: 'pending', action: 'View Details' }
    ];

    var PAYMENT_STYLE = {
        paid:     ['bg-[#e6efe8] text-[#3b7a52]', '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>', 'Paid'],
        pending:  ['bg-gold-bg text-gold-ink', '<i class="size-1.5 shrink-0 rounded-full bg-[#b0701a]"></i>', 'Pending'],
        partial:  ['bg-[#f3eee4] text-[#5b4a3a]', '<i class="size-1.5 shrink-0 rounded-full bg-[#735a22]"></i>', 'Partially Paid'],
        review:   ['bg-[#efe6e3] text-ink', '<i class="size-1.5 shrink-0 rounded-full bg-[#8d7f83]"></i>', 'Under Review'],
        disputed: ['bg-[#fddcdc] text-[#b3303f]', '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>', 'Disputed']
    };
    var ACTION_STYLE = { 'View Details': 'bg-chip text-wine-dark hover:bg-[#ecdcd9]' };
    var PAGE_SIZE = 6;

    // =================== helpers ===================
    function $(s, r) { return (r || document).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
    function esc(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

    var toastEl = $('#toast'), toastTimer;
    function toast(msg) {
        toastEl.textContent = msg;
        toastEl.classList.remove('opacity-0', 'translate-y-3');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastEl.classList.add('opacity-0', 'translate-y-3'); }, 2800);
    }
    $$('[data-toast]').forEach(function (b) { b.addEventListener('click', function () { toast(b.dataset.toast); }); });
    $$('[data-soon-link]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); toast('This list is built in a later feature.'); });
    });

    // ---- dialog ----
    var dlg = $('#ovDialog'), onConfirm = null;
    function openDialog(o) {
        $('#dlgTitle').textContent = o.title;
        $('#dlgBody').innerHTML = o.body;
        var c = $('#dlgConfirm');
        c.hidden = !o.confirm; c.textContent = o.confirm || '';
        $('#dlgBtns').className = 'mt-5 grid gap-2.5 ' + (o.confirm ? 'grid-cols-2' : 'grid-cols-1');
        onConfirm = o.onConfirm || null;
        dlg.showModal();
    }
    $('#dlgCancel').addEventListener('click', function () { dlg.close(); });
    $('#dlgConfirm').addEventListener('click', function () { dlg.close(); if (onConfirm) onConfirm(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });

    // ---- generic dropdown (open / close, outside click, Escape) ----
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

    // =================== period selector ===================
    var closePeriod = dropdown($('#periodBtn'), $('#periodMenu'));
    function applyPeriod(key) {
        var p = PERIODS[key];
        $('#periodLabel').textContent = p.label;
        $('#livePill').textContent = p.pill;
        $$('[data-kpi]').forEach(function (el) { if (p[el.dataset.kpi] !== undefined) el.textContent = p[el.dataset.kpi]; });
        $$('#periodMenu [data-period]').forEach(function (b) { $('[data-tick]', b).classList.toggle('hidden', b.dataset.period !== key); });
    }
    $$('#periodMenu [data-period]').forEach(function (b) {
        b.addEventListener('click', function () { applyPeriod(b.dataset.period); closePeriod(); toast('Showing ' + PERIODS[b.dataset.period].label + ' (sample figures).'); });
    });

    // =================== header buttons ===================
    $('#auditBtn').addEventListener('click', function () { toast('Preparing the report - demo only, no file was created.'); });
    var paused = false;
    $('#pauseBtn').addEventListener('click', function () {
        openDialog({
            title: paused ? 'Resume payments?' : 'Pause all payments?',
            body: paused ? 'New payments and payout releases would start again across the platform.' : 'New payments and payout releases would be paused across the platform until an administrator resumes them.',
            confirm: paused ? 'Resume Payments' : 'Pause Payments',
            onConfirm: function () {
                paused = !paused;
                $('#pauseBtn').setAttribute('aria-pressed', String(paused));
                $('#pauseLabel').textContent = paused ? 'Payments Paused' : 'Pause Payments';
                $('#pauseBtn').classList.toggle('bg-[#c43d4b]', paused);
                $('#pauseBtn').classList.toggle('text-white', paused);
                $('#pauseBtn').classList.toggle('bg-[#f6dede]', !paused);
                $('#pauseBtn').classList.toggle('text-[#c43d4b]', !paused);
                toast(paused ? 'Payments shown as paused (demo only).' : 'Payments resumed (demo only).');
            }
        });
    });

    // =================== alerts ===================
    $$('[data-dismiss]').forEach(function (b) {
        b.addEventListener('click', function () {
            var card = b.closest('[data-alert]');
            card.style.opacity = '0'; card.style.transform = 'scale(.97)';
            setTimeout(function () {
                card.remove();
                if (!$$('[data-alert]').length) $('#alerts').remove();
            }, 280);
            toast('Alert moved to the duty manager (demo only).');
        });
    });

    // =================== recent bookings table (filter + pagination) ===================
    var state = { filter: 'all', page: 1 };
    var closeFilter = dropdown($('#filterBtn'), $('#filterMenu'));
    function filtered() {
        return BOOKINGS.filter(function (r) {
            return state.filter === 'all' ? true : r.status === state.filter;
        });
    }
    function rowHtml(r) {
        var st = PAYMENT_STYLE[r.status];
        return '<tr class="' + (r.status === 'disputed' ? 'bg-[#fffaf6]' : '') + ' transition-colors hover:bg-[#fffaf8]">' +
            '<td class="px-4 py-3 align-middle"><p class="whitespace-nowrap text-[10.5px] font-bold text-ink">' + esc(r.ref) + '</p></td>' +
            '<td class="px-2 py-3 align-middle"><p class="max-w-[150px] text-[10px] font-medium leading-snug text-ink">' + esc(r.couple) + '</p></td>' +
            '<td class="px-2 py-3 align-middle"><p class="max-w-[140px] text-[10px] font-medium leading-snug text-ink">' + esc(r.vendor) + '</p></td>' +
            '<td class="px-2 py-3 align-middle"><p class="whitespace-nowrap text-[10px] text-ink">' + esc(r.date) + '</p></td>' +
            '<td class="px-2 py-3 text-right align-middle"><p class="whitespace-nowrap text-[11px] font-bold tabular-nums text-wine-dark">LKR ' + esc(r.amount) + '</p></td>' +
            '<td class="px-2 py-3 align-middle"><span class="inline-flex max-w-[130px] items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[9px] font-semibold leading-tight ' + st[0] + '">' + st[1] + esc(st[2]) + '</span></td>' +
            '<td class="px-4 py-3 text-right align-middle"><button type="button" data-booking="' + r._i + '" class="whitespace-nowrap rounded px-2.5 py-1.5 text-[9px] font-bold transition ' + ACTION_STYLE[r.action] + '">' + esc(r.action) + '</button></td>' +
            '</tr>';
    }
    function pageBtn(label, page, o) {
        o = o || {};
        var cls = 'inline-flex h-6 min-w-6 items-center justify-center rounded px-1.5 text-[9.5px] font-bold transition ' +
            (o.active ? 'bg-wine-dark text-white shadow-sm shadow-wine/25' : o.disabled ? 'cursor-not-allowed text-muted-2/60' : 'bg-white text-ink shadow-sm hover:bg-chip');
        return '<button type="button" ' + (o.disabled ? 'disabled ' : '') + 'data-page="' + page + '" class="' + cls + '"' + (o.active ? ' aria-current="page"' : '') + '>' + label + '</button>';
    }
    BOOKINGS.forEach(function (r, i) { r._i = i; });
    function renderBookings() {
        var f = filtered(), pages = Math.max(1, Math.ceil(f.length / PAGE_SIZE));
        if (state.page > pages) state.page = pages;
        var slice = f.slice((state.page - 1) * PAGE_SIZE, state.page * PAGE_SIZE);
        $('#bookingsBody').innerHTML = slice.map(rowHtml).join('');
        $('#bookingsEmpty').hidden = f.length > 0;
        var first = (state.page - 1) * PAGE_SIZE + 1;
        var last = first + slice.length - 1;
        $('#bookingsShowing').textContent = state.filter === 'all'
            ? 'Showing ' + first + '\u2013' + last + ' of ' + BOOKINGS.length + ' recent bookings'
            : 'Showing ' + first + '\u2013' + last + ' of ' + f.length + ' matching bookings';
        var h = pageBtn('Prev', state.page - 1, { disabled: state.page === 1 });
        for (var p = 1; p <= pages; p++) h += pageBtn(p, p, { active: p === state.page });
        h += pageBtn('Next', state.page + 1, { disabled: state.page === pages });
        $('#bookingsPager').innerHTML = h;
    }
    $('#bookingsPager').addEventListener('click', function (e) {
        var b = e.target.closest('[data-page]');
        if (!b || b.disabled) return;
        state.page = parseInt(b.dataset.page, 10); renderBookings();
    });
    $$('#filterMenu [data-filter]').forEach(function (b) {
        b.addEventListener('click', function () {
            state.filter = b.dataset.filter; state.page = 1;
            $('#filterLabel').textContent = b.dataset.label;
            $$('#filterMenu [data-filter]').forEach(function (x) { $('[data-tick]', x).classList.toggle('hidden', x !== b); });
            closeFilter(); renderBookings();
        });
    });
    $('#bookingsBody').addEventListener('click', function (e) {
        var b = e.target.closest('[data-booking]');
        if (!b) return;
        var r = BOOKINGS[parseInt(b.dataset.booking, 10)];
        var body = '<dl class="grid grid-cols-[120px_1fr] gap-x-3 gap-y-1.5 text-[11.5px]">' +
            '<dt class="text-muted">Booking reference</dt><dd class="font-semibold text-ink">' + esc(r.ref) + '</dd>' +
            '<dt class="text-muted">Couple</dt><dd class="font-semibold text-ink">' + esc(r.couple) + '</dd>' +
            '<dt class="text-muted">Vendor</dt><dd class="font-semibold text-ink">' + esc(r.vendor) + '</dd>' +
            '<dt class="text-muted">Wedding date</dt><dd class="font-semibold text-ink">' + esc(r.date) + '</dd>' +
            '<dt class="text-muted">Booking amount</dt><dd class="font-semibold text-ink">LKR ' + esc(r.amount) + '</dd>' +
            '<dt class="text-muted">Payment status</dt><dd class="font-semibold text-ink">' + esc(PAYMENT_STYLE[r.status][2]) + '</dd></dl>';
        if (r.status === 'disputed') openDialog({ title: 'Review Booking ' + r.ref, body: body, confirm: 'Open Dispute Review', onConfirm: function () { toast('Dispute review for ' + r.ref + ' - demo only.'); } });
        else openDialog({ title: 'Booking ' + r.ref, body: body });
    });
    renderBookings();

    // =================== vendor verification ===================
    $$('[data-vendor]').forEach(function (card) {
        var name = card.dataset.name;

        $('[data-review]', card).addEventListener('click', function () {
            openDialog({ title: 'Review Application', body: '<p class="font-semibold text-ink">' + esc(name) + '</p><p class="mt-1.5">Business details and uploaded documents would open here for verification.</p>' });
        });

        $('[data-approve]', card).addEventListener('click', function () {
            openDialog({
                title: 'Approve this vendor?',
                body: 'Approve <strong class="text-ink">' + esc(name) + '</strong> and let them receive bookings on WeddingSphere.',
                confirm: 'Approve',
                onConfirm: function () {
                    $('[data-vendor-actions]', card).innerHTML = '<span class="inline-flex items-center gap-1 rounded bg-[#e6efe8] px-2 py-1 text-[9px] font-bold text-[#3b7a52]">Approved (demo only)</span>';
                    toast(name + ' approved (demo only, nothing saved).');
                }
            });
        });

        $('[data-reject]', card).addEventListener('click', function () {
            openDialog({
                title: 'Reject this application?',
                body: 'Reject <strong class="text-ink">' + esc(name) + '</strong>. The vendor would be asked to submit corrected documents.',
                confirm: 'Reject',
                onConfirm: function () {
                    $('[data-vendor-actions]', card).innerHTML = '<span class="inline-flex items-center gap-1 rounded bg-[#fddcdc] px-2 py-1 text-[9px] font-bold text-[#b3303f]">Rejected (demo only)</span>';
                    toast(name + ' rejected (demo only, nothing saved).');
                }
            });
        });
    });
})();
</script>
@endpush
