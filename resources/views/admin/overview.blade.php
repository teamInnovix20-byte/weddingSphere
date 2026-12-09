@extends('layouts.admin')

@section('title', 'Executive Administration - WeddingSphere Admin')

{{-- ============================================================
     FRONTEND-ONLY PAGE: all figures below are hard-coded sample
     data. No controller, model, API or database is used.
     ============================================================ --}}
@section('content')
@php
    // ---- Vendor KYC queue (sample) ---------------------------------------------
    $kyc = [
        ['name' => 'Araliya Nuptial Mandaps & Decor', 'place' => 'Galle Fort', 'applied' => '3h ago',
         'tag' => 'Poruwa Florals', 'tagCls' => 'text-ink',
         'checks' => [['ok', 'BR Cert'], ['ok', 'CAA Drone Flight Permit (Southern Coastal)']],
         'cta' => 'Quick Approve', 'ctaCls' => 'bg-wine-dark hover:bg-wine'],
        ['name' => 'Symphony Strings String Quartet', 'place' => 'Colombo 07', 'applied' => '8h ago',
         'tag' => 'Entertainment', 'tagCls' => 'text-gold-ink',
         'checks' => [['ok', 'NIC Biometric Verified'], ['wait', 'IRD Inland Revenue Tax PIN']],
         'cta' => 'Request Tax PIN', 'ctaCls' => 'bg-[#735a22] hover:bg-[#5f4a1b]'],
        ['name' => 'Master Somapala Astrological Services', 'place' => 'Kandy Central', 'applied' => '14h ago',
         'tag' => 'Nekath & Horoscope', 'tagCls' => 'text-[#2f7a4b]',
         'checks' => [['ok', 'Heritage Traditional Lineage Affidavit'], ['ok', 'Grama Niladhari Cert']],
         'cta' => 'Quick Approve', 'ctaCls' => 'bg-wine-dark hover:bg-wine'],
    ];

    // ---- GMV allocation (sample) -------------------------------------------------
    $gmv = [
        ['Heritage Venues & Luxury Beach Estates (Bentota, Galle, Kandy)', 'LKR 48.2M (36%)', 36, 'bg-[#5c132e]'],
        ['Nuptial Photography & Cinematography', 'LKR 24.6M (19%)', 19, 'bg-[#735a22]'],
        ['Kandyan Poruwa Rites, Astrologers & Traditional Drummers', 'LKR 14.1M (11%)', 11, 'bg-[#732f46]'],
        ['Bespoke Floral Architecture & Mandap Construction', 'LKR 12.8M (10%)', 10, 'bg-[#e5c383]'],
        ['Designer Bridalwear, Osariya Silk Weaving & Groom Attire', 'LKR 9.5M (7%)', 7, 'bg-[#85737a]'],
    ];

    // ---- Microservices telemetry (sample) ------------------------------------------
    $telemetry = [
        ['SafeHaven Escrow Node', '99.99%', 'text-[#2f7a4b]', '24ms Latency', 'LankaPay CBSL Direct Link'],
        ['WhatsApp / SMS Node', '99.7%', 'text-[#2f7a4b]', 'Dialog / Mobitel', 'Nekath Alert Delivery'],
        ['CAA Drone API', 'Connected', 'text-[#2f7a4b]', 'Airspace Sync', 'Real-time No-Fly Zone verification'],
        ['PostgreSQL Cluster', '52.5% Cap', 'text-gold-ink', '4.2TB / 8.0TB', 'Colombo & Singapore Multi-Region'],
    ];
@endphp

{{-- ====================== Page header band (full width) ====================== --}}
<div class="-mx-4 -mt-5 border-b border-line/60 bg-[#fdfcfb] px-4 pb-5 pt-4 sm:-mx-6 sm:px-6">
    <div class="mx-auto max-w-[1130px]">

        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-[10px] font-medium text-muted">
                <span>Sovereign Cluster</span><span class="text-muted-2">/</span>
                <a href="{{ route('admin.overview') }}" class="font-semibold text-gold-ink transition hover:text-wine">SuperAdmin Master Nexus</a><span class="text-muted-2">/</span>
                <strong class="font-semibold text-ink">Q4 High Nuptial Command</strong>
            </nav>
            <p class="flex items-center gap-1.5 text-[10px] text-muted">
                <i class="relative inline-flex size-1.5"><span class="absolute inset-0 animate-ping rounded-full bg-[#2f8f5b]/50"></span><span class="relative size-1.5 rounded-full bg-[#2f8f5b]"></span></i>
                Telemetry Heartbeat: 14ms latency to LankaPay Gateway
            </p>
        </div>

        <div class="mt-3 flex flex-col gap-4 min-[1500px]:flex-row min-[1500px]:items-center min-[1500px]:justify-center">
            <div>
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 lg:flex-nowrap">
                    <h1 class="font-serif text-[24px] font-semibold leading-[1.2] text-wine-dark sm:text-[26px] lg:whitespace-nowrap lg:text-[25px]">Executive Administration &amp; Platform Command</h1>
                    <span id="livePill" class="shrink-0 whitespace-nowrap rounded-md bg-[#fbd78a] px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-[#8a5a10]">Live 2025</span>
                </div>
                <p class="mt-1.5 max-w-[560px] text-[11.5px] leading-relaxed text-muted">Real-time ecosystem oversight: GMV transactions, SafeHaven Escrow locks, artisan applications, and active dispute monitoring across the island.</p>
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
                    <x-admin.icon name="lock" :size="13" /> <span id="pauseLabel">Emergency Escrow Pause</span>
                </button>

                <button type="button" id="auditBtn"
                        class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-3.5 text-[10.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                    <x-admin.icon name="circle-arrow-down" :size="13" /> Generate Audit (PDF)
                </button>
            </div>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1090px] space-y-5 pt-5 sm:pt-6">

    {{-- ====================== KPI cards ====================== --}}
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Platform key figures">

        <article class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[9px] font-semibold uppercase tracking-[.08em] text-muted">Total Platform Users</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2">
                        <span data-kpi="users" class="font-serif text-[34px] font-semibold leading-none text-wine-dark">14,820</span>
                        <span class="inline-flex items-center gap-0.5 rounded-md bg-[#e6efe8] px-1.5 py-0.5 text-[9px] font-bold text-[#3b7a52]"><x-admin.icon name="arrow-up" :size="9" :stroke="3" /><span data-kpi="usersDelta">12.4%</span></span>
                    </div>
                </div>
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-chip text-wine-dark"><x-admin.icon name="users" :size="16" /></span>
            </div>
            <div class="mt-3.5 rounded-lg bg-bg-soft p-2">
                <div class="flex items-center justify-between text-[9.5px]"><strong class="font-semibold text-ink">Couples Enrolled</strong><strong data-kpi="couples" class="font-bold text-ink">12,450 (84%)</strong></div>
                <div class="mt-1.5 h-[5px] overflow-hidden rounded-full bg-white"><div id="couplesBar" class="h-full rounded-full bg-wine-dark transition-[width] duration-500" style="width:84%"></div></div>
                <div class="mt-1.5 flex items-center justify-between text-[9.5px] text-muted"><span data-kpi="vendors">2,120 Verified Vendors</span><span data-kpi="venues">250 Venues</span></div>
            </div>
        </article>

        <article class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[9px] font-semibold uppercase tracking-[.08em] text-muted">SafeHaven Escrow Vault</p>
                    <div class="mt-1.5 flex items-baseline gap-1.5">
                        <span class="text-[10px] font-bold text-[#735a22]">LKR</span>
                        <span data-kpi="vault" class="font-serif text-[34px] font-semibold leading-none text-wine-dark">84.65M</span>
                    </div>
                </div>
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="landmark" :size="16" /></span>
            </div>
            <div class="mt-3.5 rounded-lg bg-bg-soft p-2 text-[9.5px]">
                <div class="flex items-center justify-between"><span class="inline-flex items-center gap-1 font-semibold text-[#2f7a4b]"><x-admin.icon name="shield-check" :size="11" /> 100% Solvency</span><span data-kpi="contracts" class="text-muted">382 Contracts</span></div>
                <div class="mt-1.5 flex items-center justify-between"><span class="text-muted">LankaPay Escrow Pool</span><strong class="font-bold text-[#2f7a4b]">0 Failed Drops</strong></div>
            </div>
        </article>

        <article class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[9px] font-semibold uppercase tracking-[.08em] text-muted">Artisan &amp; Venue Vetting</p>
                    <div class="mt-1.5 flex items-baseline gap-1.5">
                        <span data-kpi="queue" class="font-serif text-[34px] font-semibold leading-none text-[#735a22]">14</span>
                        <span class="text-[9.5px] font-semibold text-muted">In Queue</span>
                    </div>
                </div>
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-[#efe6e3] text-[#5b4a3a]"><x-admin.icon name="clipboard-check" :size="16" /></span>
            </div>
            <div class="mt-3.5 rounded-lg bg-bg-soft p-2 text-[9.5px]">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('admin.vendor-applications') }}" class="inline-flex items-center gap-1.5 rounded-full bg-[#fddcdc] px-2 py-0.5 font-bold text-[#b3303f] transition hover:bg-[#fbcaca]"><i class="size-1.5 rounded-full bg-[#c43d4b]"></i><span data-kpi="urgent">6 Urgent (&lt; 24h SLA)</span></a>
                    <span data-kpi="std" class="text-muted">8 Standard KYC</span>
                </div>
                <p class="mt-1.5 text-muted">Peak Poruwa demand protocol active</p>
            </div>
        </article>

        <article class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[9px] font-semibold uppercase tracking-[.08em] text-muted">Nuptial SLA &amp; Volume</p>
                    <div class="mt-1.5 flex items-baseline gap-1.5">
                        <span data-kpi="volume" class="font-serif text-[34px] font-semibold leading-none text-wine-dark">1,240</span>
                        <span class="text-[9.5px] font-semibold text-muted">Active</span>
                    </div>
                </div>
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-[#efeadf] text-[#2f7a4b]"><x-admin.icon name="clock" :size="16" /></span>
            </div>
            <div class="mt-3.5 rounded-lg bg-bg-soft p-2 text-[9.5px]">
                <div class="flex items-center justify-between"><span class="text-muted">Nekath Punctuality</span><strong data-kpi="punct" class="font-bold text-[#2f7a4b]">99.8% On Time</strong></div>
                <div class="mt-1.5 flex items-center justify-between"><span data-kpi="gmv" class="text-muted">GMV: LKR 162.8M YTD</span><strong data-kpi="disputes" class="font-bold text-[#d08a1a]">3 Active Disputes</strong></div>
            </div>
        </article>
    </section>

    {{-- ====================== Alerts ====================== --}}
    <section id="alerts" class="grid gap-4 lg:grid-cols-2" aria-label="Priority alerts">
        <article data-alert class="relative overflow-hidden rounded-xl bg-gradient-to-r from-[#fcecea] via-[#fdf4f3] to-[#fffafa] p-3.5 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition-all duration-300">
            <div class="flex items-start gap-3">
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-[#fbd5d5] text-[#c43d4b]"><x-admin.icon name="triangle-alert" :size="15" /></span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-3"><p class="text-[9px] font-bold uppercase tracking-[.06em] text-[#c43d4b]">High Priority Mediation Alert</p><span class="shrink-0 text-[9.5px] text-muted-2">18 mins ago</span></div>
                    <p class="mt-1 text-[12px] leading-relaxed text-ink"><strong class="font-bold">Booking #WS-BK-9104:</strong> Weather Force Majeure reported for Bentota Coastal Poruwa. High monsoon swell requires immediate deposit redirection or indoor pavilion approval.</p>
                    <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[9.5px]">
                        <button type="button" data-toast="Mediation workspace for #WS-BK-9104 - demo only." class="inline-flex items-center gap-1 font-bold text-wine-dark transition hover:underline">Open Mediation Workspace <x-admin.icon name="arrow-right" :size="10" :stroke="2.5" /></button>
                        <span class="text-muted-2">&bull;</span>
                        <button type="button" data-dismiss class="font-medium text-muted transition hover:text-wine-dark hover:underline">Dismiss to Duty Manager</button>
                    </p>
                </div>
            </div>
        </article>

        <article data-alert class="relative overflow-hidden rounded-xl bg-gradient-to-r from-white via-[#fffaf1] to-[#fff3dc] p-3.5 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition-all duration-300">
            <div class="flex items-start gap-3">
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="bell" :size="15" /></span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-3"><p class="text-[9px] font-bold uppercase tracking-[.06em] text-gold-ink">KYC Compliance Bottleneck</p><span class="shrink-0 text-[9.5px] text-muted-2">32 mins ago</span></div>
                    <p class="mt-1 text-[12px] leading-relaxed text-ink"><strong class="font-bold">High-Season Artisan Surge:</strong> 6 Traditional Kandyan Troupe applications awaiting Business Registration &amp; Police Clearance verification ahead of the upcoming Auspicious Nekath weekend.</p>
                    <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[9.5px]">
                        <a href="{{ route('admin.vendor-applications') }}" class="inline-flex items-center gap-1 font-bold text-wine-dark transition hover:underline">Batch Verify Credentials <x-admin.icon name="shield-check" :size="11" /></a>
                        <span class="text-muted-2">&bull;</span>
                        <button type="button" data-dismiss class="font-semibold text-gold-ink transition hover:underline">Priority SLA: 4.5h remaining</button>
                    </p>
                </div>
            </div>
        </article>
    </section>

    {{-- ====================== Escrow table + KYC queue + GMV / telemetry / audit ====================== --}}
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.42fr)_minmax(0,1fr)]">

        {{-- High-Value Escrow Operations --}}
        <section class="min-w-0 overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="High-value escrow operations">
            <div class="flex flex-wrap items-start justify-between gap-3 px-4 pb-3 pt-4">
                <div>
                    <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">High-Value Escrow Operations</h2>
                    <p class="mt-0.5 text-[10px] text-muted">Real-time status of protected funds deposited via Central Bank linked nodes</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <button type="button" id="filterBtn" aria-haspopup="menu" aria-expanded="false" class="inline-flex h-7 items-center gap-1.5 rounded-md bg-[#f4efe8] px-2.5 text-[10px] font-semibold text-ink transition hover:bg-[#eee7dd]">
                            <x-admin.icon name="sliders-h" :size="12" /> <span id="filterLabel">Filters</span>
                        </button>
                        <ul id="filterMenu" role="menu" hidden class="absolute right-0 z-30 mt-1.5 w-[190px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.16)] ring-1 ring-line/60">
                            @foreach ([['all', 'All statuses'], ['dispute', 'Disputes only'], ['released', 'Milestone Released'], ['hold', 'Pre-Auth Hold'], ['settled', 'Settled'], ['locked', 'Nekath Locked']] as [$fv, $fl])
                                <li><button type="button" role="menuitemradio" data-filter="{{ $fv }}" data-label="{{ $fl }}" class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-[10.5px] font-medium text-ink transition hover:bg-chip">{{ $fl }} <x-admin.icon name="check" :size="11" :class="$loop->first ? 'text-wine' : 'hidden text-wine'" data-tick /></button></li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" data-toast="Export Ledger - demo only, no file was created." class="text-[10px] font-bold text-wine-dark transition hover:underline">Export Ledger</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[660px] border-collapse text-left">
                    <thead>
                        <tr class="bg-bg-soft text-[8.5px] font-bold uppercase tracking-[.1em] text-muted">
                            <th class="px-4 py-2.5 font-bold">Booking Ref &amp; Couple</th>
                            <th class="px-2 py-2.5 font-bold">Artisan / Venue</th>
                            <th class="px-2 py-2.5 font-bold">Nuptial Date</th>
                            <th class="px-2 py-2.5 text-center font-bold">Escrow Held</th>
                            <th class="px-2 py-2.5 font-bold">Lifecycle Status</th>
                            <th class="px-4 py-2.5 text-right font-bold">Ledger Action</th>
                        </tr>
                    </thead>
                    <tbody id="escrowBody" class="divide-y divide-line/60"></tbody>
                </table>
            </div>
            <p id="escrowEmpty" hidden class="px-4 py-10 text-center text-[11.5px] text-muted">No transactions match this filter.</p>

            <div class="flex flex-wrap items-center justify-between gap-3 bg-bg-soft px-4 py-2.5">
                <p id="escrowShowing" class="text-[9.5px] font-semibold text-muted">Showing 4 of 382 active transactions</p>
                <nav id="escrowPager" class="flex items-center gap-1" aria-label="Escrow pagination"></nav>
            </div>
        </section>

        {{-- Vendor KYC Queue --}}
        <section class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Vendor KYC queue">
            <div class="flex items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold leading-tight text-wine-dark"><x-admin.icon name="badge-check" :size="16" class="text-[#735a22]" /> Vendor KYC Queue</h2>
                <a href="{{ route('admin.vendor-applications') }}" class="rounded-full bg-[#fddcdc] px-2 py-0.5 text-[9px] font-bold text-[#b3303f] transition hover:bg-[#fbcaca]">6 Urgent SLA</a>
            </div>
            <p class="mt-1 text-[10px] leading-snug text-muted">Peak high-season credential auditing: Sri Lankan Business Registration &amp; Police Clearances.</p>

            <div class="mt-3 space-y-2.5">
                @foreach ($kyc as $k)
                    <article data-kyc data-name="{{ $k['name'] }}" data-cta="{{ $k['cta'] }}" class="rounded-lg bg-bg-soft p-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-[11.5px] font-semibold leading-tight text-ink">{{ $k['name'] }}</h3>
                            <span class="shrink-0 rounded bg-white px-1.5 py-0.5 text-[7.5px] font-bold uppercase tracking-[.04em] {{ $k['tagCls'] }}">{{ $k['tag'] }}</span>
                        </div>
                        <p class="mt-1 flex items-center gap-1 text-[9.5px] text-muted"><x-admin.icon name="map-pin" :size="10" class="text-muted-2" /> {{ $k['place'] }} <i class="mx-0.5 size-[3px] rounded-full bg-muted-2"></i> Applied <span class="font-medium text-wine">{{ $k['applied'] }}</span></p>
                        <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 rounded-md bg-white px-2 py-1.5 text-[9.5px] font-medium text-[#4a3a3f]">
                            @foreach ($k['checks'] as $c)
                                <span class="inline-flex items-center gap-1.5">
                                    @if ($c[0] === 'ok') <x-admin.icon name="circle-check" :size="12" class="text-[#2f7a4b]" /> @else <x-admin.icon name="circle-dots" :size="12" class="text-[#d08a1a]" /> @endif
                                    {{ $c[1] }}
                                </span>
                                @if (! $loop->last) <span class="text-line">|</span> @endif
                            @endforeach
                        </div>
                        <div data-kyc-actions class="mt-2 flex flex-wrap justify-end gap-1.5">
                            <button type="button" data-review class="rounded bg-white px-2 py-1 text-[9px] font-bold text-ink shadow-sm transition hover:bg-chip">Review Dossier</button>
                            <button type="button" data-approve class="rounded px-2 py-1 text-[9px] font-bold text-white transition {{ $k['ctaCls'] }}">{{ $k['cta'] }}</button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Category GMV Allocation --}}
        <section class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] xl:self-start" aria-label="Category GMV allocation">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Sri Lankan Nuptial Category GMV Allocation</h2>
                    <p class="mt-0.5 text-[10px] text-muted">Gross Transaction Volume breakdown across High Season Q4 2025</p>
                </div>
                <span class="rounded-md bg-[#f3eee3] px-2 py-1 text-[9px] font-bold text-gold-ink">Total GMV: LKR 109.2M</span>
            </div>

            <ul class="mt-3 space-y-2">
                @foreach ($gmv as [$gl, $gv, $gp, $gc])
                    <li class="group" title="{{ $gl }} - {{ $gv }}">
                        <div class="flex items-center justify-between gap-3 text-[10px]"><span class="min-w-0 truncate font-semibold text-ink">{{ $gl }}</span><span class="shrink-0 text-muted">{{ $gv }}</span></div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-[#f3efe9]"><div class="h-full rounded-full {{ $gc }} transition duration-300 group-hover:brightness-110" style="width: {{ $gp }}%"></div></div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-3.5 grid gap-2.5 sm:grid-cols-2">
                <div class="flex items-center gap-2.5 rounded-lg bg-bg-soft p-2">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-white text-wine-dark"><x-admin.icon name="compass" :size="16" /></span>
                    <div class="min-w-0"><p class="text-[8px] font-bold uppercase tracking-[.08em] text-muted">Top Growth Region</p><p class="text-[11.5px] font-semibold leading-tight text-ink">Galle &amp; Mirissa (+34%)</p><p class="text-[9px] text-gold-ink">Destination Beach Pavilions</p></div>
                </div>
                <div class="flex items-center gap-2.5 rounded-lg bg-bg-soft p-2">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-white text-[#735a22]"><x-admin.icon name="dollar" :size="16" /></span>
                    <div class="min-w-0"><p class="text-[8px] font-bold uppercase tracking-[.08em] text-muted">Platform Take-Rate</p><p class="text-[11.5px] font-semibold leading-tight text-ink">8.5% Commission</p><p class="text-[9px] text-[#2f7a4b]">LKR 9.28M Net Escrow Revenue</p></div>
                </div>
            </div>
        </section>

        {{-- Telemetry + Audit trail --}}
        <div class="min-w-0 space-y-5">
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Microservices telemetry">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold leading-tight text-wine-dark"><x-admin.icon name="server" :size="16" /> Microservices Telemetry</h2>
                    <span class="inline-flex items-center gap-1.5 text-[9px] font-semibold text-[#2f7a4b]"><i class="size-1.5 rounded-full bg-[#2f8f5b]"></i> Global Healthy</span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    @foreach ($telemetry as [$tl, $ts, $tc, $tv, $tn])
                        <div class="rounded-lg bg-bg-soft p-2.5 transition duration-300 hover:-translate-y-0.5 hover:shadow-md hover:shadow-wine/10">
                            <div class="flex items-center justify-between gap-1 text-[8.5px] font-semibold"><span class="truncate text-muted">{{ $tl }}</span><span class="shrink-0 {{ $tc }}">{{ $ts }}</span></div>
                            <p class="mt-1.5 text-[11.5px] font-semibold leading-tight text-ink">{{ $tv }}</p>
                            <p class="mt-0.5 text-[8.5px] leading-snug text-muted">{{ $tn }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Immutable audit trail">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold leading-tight text-wine-dark"><x-admin.icon name="scroll" :size="16" /> Immutable Audit Trail</h2>
                    <span class="text-[8.5px] font-semibold text-muted">AES-256 Verified</span>
                </div>
                <ul class="mt-3 space-y-2.5">
                    <li class="flex gap-3 text-[10px] leading-relaxed text-ink"><time class="w-[50px] shrink-0 pt-px font-mono text-[8px] font-bold text-gold-ink">10:42 AM</time><p><strong class="font-bold">Admin Dr. L. Alwis</strong> manually released Milestone 1 for booking <strong class="font-bold text-wine-dark">#WS-BK-8921</strong> after couple approval confirmation.</p></li>
                    <li class="flex gap-3 text-[10px] leading-relaxed text-ink"><time class="w-[50px] shrink-0 pt-px font-mono text-[8px] font-bold text-gold-ink">09:15 AM</time><p><strong class="font-bold">Compliance Officer S. Perera</strong> flagged Review <code class="font-mono text-[8.5px] font-bold text-[#d08a1a]">#REV-482</code> for tone moderation and vendor rebuttal.</p></li>
                    <li class="flex gap-3 text-[10px] leading-relaxed text-ink"><time class="w-[50px] shrink-0 pt-px font-mono text-[8px] font-bold text-gold-ink">08:30 AM</time><p><strong class="font-bold">SafeHaven Daemon</strong> triggered automated escrow pre-authorization hold for <strong class="font-bold text-wine-dark">#WS-BK-9104</strong> (LKR 420,000).</p></li>
                    <li class="flex gap-3 text-[10px] leading-relaxed text-ink"><time class="w-[50px] shrink-0 pt-px font-mono text-[8px] font-bold text-gold-ink">07:45 AM</time><p><strong class="font-bold">Security Gateway</strong> validated SHA-256 integrity hash for Colombo Central Bank Escrow daily reconciliation.</p></li>
                </ul>
                @php $auditUrl = \Illuminate\Support\Facades\Route::has('admin.audit') ? route('admin.audit') : '#'; @endphp
                <a href="{{ $auditUrl }}" @if($auditUrl === '#') data-soon-link @endif class="mt-3.5 flex items-center justify-between border-t border-line/60 pt-3 text-[9.5px] font-bold text-wine-dark transition hover:text-wine">
                    View complete system event logs (2,840 records today) <x-admin.icon name="chevron-right" :size="12" />
                </a>
            </section>
        </div>
    </div>

    {{-- ====================== SLA standard footer card ====================== --}}
    <section class="flex flex-col gap-4 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:flex-row sm:items-center sm:justify-between" aria-label="Season SLA standard">
        <div class="flex items-center gap-3.5">
            <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-[#f3eee6] text-wine-dark"><x-admin.icon name="pagoda" :size="22" /></span>
            <div>
                <h2 class="font-serif text-[18px] font-semibold leading-tight text-wine-dark">Sri Lanka Nuptial Season SLA Standard (Q4-Q1)</h2>
                <p class="mt-0.5 text-[10px] text-muted">Auspicious Nekath precision guaranteed through certified astrology &amp; Master Poruwa artisan oversight.</p>
            </div>
        </div>
        <div class="flex items-center gap-4 sm:shrink-0">
            <div class="sm:text-right"><p class="text-[8.5px] font-semibold text-muted">Platform Escrow Reserve</p><p class="text-[14px] font-bold leading-tight text-gold-ink">LKR 250,000,000 Guaranteed</p></div>
            <span class="h-8 w-px bg-line"></span>
            <div><p class="text-[8.5px] font-semibold text-muted">Audit Jurisdiction</p><p class="text-[14px] font-bold leading-tight text-ink">CBSL Compliant</p></div>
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
        q4: { label: 'Nuptial High Season (Q4 2025)', pill: 'Live 2025', users: '14,820', usersDelta: '12.4%', couples: '12,450 (84%)', couplesPct: 84,
              vendors: '2,120 Verified Vendors', venues: '250 Venues', vault: '84.65M', contracts: '382 Contracts', queue: '14',
              urgent: '6 Urgent (< 24h SLA)', std: '8 Standard KYC', volume: '1,240', punct: '99.8% On Time', gmv: 'GMV: LKR 162.8M YTD', disputes: '3 Active Disputes' },
        q1: { label: 'Off-Season (Q1 2026)', pill: 'Q1 2026', users: '15,310', usersDelta: '3.3%', couples: '12,880 (84%)', couplesPct: 84,
              vendors: '2,184 Verified Vendors', venues: '254 Venues', vault: '41.20M', contracts: '176 Contracts', queue: '6',
              urgent: '1 Urgent (< 24h SLA)', std: '5 Standard KYC', volume: '620', punct: '99.1% On Time', gmv: 'GMV: LKR 71.4M YTD', disputes: '1 Active Dispute' },
        fy: { label: 'Full Year 2025', pill: 'FY 2025', users: '14,820', usersDelta: '27.9%', couples: '12,450 (84%)', couplesPct: 84,
              vendors: '2,120 Verified Vendors', venues: '250 Venues', vault: '84.65M', contracts: '1,204 Contracts', queue: '14',
              urgent: '6 Urgent (< 24h SLA)', std: '8 Standard KYC', volume: '3,860', punct: '98.9% On Time', gmv: 'GMV: LKR 412.6M YTD', disputes: '9 Active Disputes' }
    };

    var ESCROW = [
        { ref: '#WS-BK-8921', dispute: false, couple: 'Claire & Julian Jayawardena', artisan: 'Golden Moments Cinema', role: 'Master Videographer', date: 'Dec 18, 2025', sub: '10:14 AM Nekath', subTone: 'green', amt: '350,000', amtTone: 'wine', cap: '30% in Escrow', status: 'released', statusLabel: 'Milestone 1 Released', action: 'Inspect' },
        { ref: '#WS-BK-9104', dispute: true,  couple: 'Dr. Tashya & Shehan Aluthge', artisan: 'Saman Villas Bentota', role: 'Coastal Pavilion', date: 'Feb 14, 2026', sub: 'Sunset Auspicious', subTone: 'amber', amt: '420,000', amtTone: 'wine', cap: 'Vault Frozen', status: 'hold', statusLabel: 'Pre-Auth Hold (30%)', action: 'Mediate' },
        { ref: '#WS-BK-8840', dispute: false, couple: 'Shenali & Dinuka Wickramaratne', artisan: 'Serendib Floral Artistry', role: 'Poruwa Floral Suite', date: 'Nov 28, 2025', sub: 'Completed Rites', subTone: 'muted', amt: '280,000', amtTone: 'green', cap: 'Settled 100%', status: 'settled', statusLabel: 'Settled (5.0\u2605)', action: 'Receipt' },
        { ref: '#WS-BK-8755', dispute: false, couple: 'Ruwan & Nilmini De Silva', artisan: 'Master Chinthaka Bera', role: 'Kandyan Magul Bera', date: 'Dec 04, 2025', sub: '08:44 AM Nekath', subTone: 'green', amt: '95,000', amtTone: 'wine', cap: 'Locked in Vault', status: 'locked', statusLabel: 'Nekath Locked', action: 'Inspect' },
        { ref: '#WS-BK-8712', dispute: false, couple: 'Amaya & Kavinda Rajapaksa', artisan: 'Lagoon Lights Photography', role: 'Wedding Photographer', date: 'Dec 21, 2025', sub: '09:30 AM Nekath', subTone: 'green', amt: '185,000', amtTone: 'wine', cap: '25% in Escrow', status: 'released', statusLabel: 'Milestone 1 Released', action: 'Inspect' },
        { ref: '#WS-BK-8698', dispute: false, couple: 'Nethmi & Sanjaya Perera', artisan: 'Cinnamon Crest Ballroom', role: 'Heritage Ballroom', date: 'Jan 10, 2026', sub: 'Evening Auspicious', subTone: 'amber', amt: '640,000', amtTone: 'wine', cap: '30% in Escrow', status: 'hold', statusLabel: 'Pre-Auth Hold (30%)', action: 'Inspect' },
        { ref: '#WS-BK-8671', dispute: false, couple: 'Dilani & Harsha Gunawardena', artisan: 'Kandyan Dance Collective', role: 'Traditional Dancers', date: 'Nov 22, 2025', sub: 'Completed Rites', subTone: 'muted', amt: '120,000', amtTone: 'green', cap: 'Settled 100%', status: 'settled', statusLabel: 'Settled (4.9\u2605)', action: 'Receipt' },
        { ref: '#WS-BK-8644', dispute: false, couple: 'Ishara & Tharaka Bandara', artisan: 'Ceylon Bridal Atelier', role: 'Haute Couture', date: 'Dec 12, 2025', sub: '11:05 AM Nekath', subTone: 'green', amt: '230,000', amtTone: 'wine', cap: 'Locked in Vault', status: 'locked', statusLabel: 'Nekath Locked', action: 'Inspect' },
        { ref: '#WS-BK-8620', dispute: true,  couple: 'Sachini & Ravindu Herath', artisan: 'Galle Fort Catering Co.', role: 'Banquet Catering', date: 'Dec 27, 2025', sub: 'Morning Auspicious', subTone: 'amber', amt: '510,000', amtTone: 'wine', cap: 'Vault Frozen', status: 'hold', statusLabel: 'Pre-Auth Hold (30%)', action: 'Mediate' },
        { ref: '#WS-BK-8598', dispute: false, couple: 'Piumi & Lakshan Senanayake', artisan: 'Sigiri Sound & Light', role: 'Live Music', date: 'Nov 30, 2025', sub: 'Completed Rites', subTone: 'muted', amt: '96,000', amtTone: 'green', cap: 'Settled 100%', status: 'settled', statusLabel: 'Settled (5.0\u2605)', action: 'Receipt' },
        { ref: '#WS-BK-8575', dispute: false, couple: 'Hasini & Chamara Weerasinghe', artisan: 'Pearl Coast Decor', role: 'Mandap Artisan', date: 'Jan 03, 2026', sub: '07:55 AM Nekath', subTone: 'green', amt: '310,000', amtTone: 'wine', cap: '30% in Escrow', status: 'released', statusLabel: 'Milestone 1 Released', action: 'Inspect' },
        { ref: '#WS-BK-8541', dispute: false, couple: 'Anjali & Nuwan Fonseka', artisan: 'Royal Ratnapura Gems', role: 'Bridal Jewellery', date: 'Feb 01, 2026', sub: '10:40 AM Nekath', subTone: 'green', amt: '275,000', amtTone: 'wine', cap: 'Locked in Vault', status: 'locked', statusLabel: 'Nekath Locked', action: 'Inspect' }
    ];
    var STATUS_STYLE = {
        released: ['bg-[#f3eee4] text-[#5b4a3a]', '<i class="size-1.5 shrink-0 rounded-full bg-[#b0701a]"></i>'],
        hold:     ['bg-[#fdd98f] text-[#7a4a0c]', '<i class="size-1.5 shrink-0 rounded-full bg-[#b0701a]"></i>'],
        settled:  ['bg-[#e6efe8] text-[#3b7a52]', '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>'],
        locked:   ['bg-[#efe6e3] text-ink', '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>']
    };
    var SUB_TONE = { green: 'text-[#2f7a4b]', amber: 'text-[#d08a1a]', muted: 'text-muted' };
    var AMT_TONE = { wine: 'text-wine-dark', green: 'text-[#2f7a4b]' };
    var ACTION_STYLE = { Inspect: 'bg-chip text-wine-dark hover:bg-[#ecdcd9]', Receipt: 'bg-chip text-wine-dark hover:bg-[#ecdcd9]', Mediate: 'bg-wine-dark text-white hover:bg-wine' };
    var PAGE_SIZE = 4;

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
        a.addEventListener('click', function (e) { e.preventDefault(); toast('Audit page is built in a later feature.'); });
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
        $('#couplesBar').style.width = p.couplesPct + '%';
        $$('#periodMenu [data-period]').forEach(function (b) { $('[data-tick]', b).classList.toggle('hidden', b.dataset.period !== key); });
    }
    $$('#periodMenu [data-period]').forEach(function (b) {
        b.addEventListener('click', function () { applyPeriod(b.dataset.period); closePeriod(); toast('Showing ' + PERIODS[b.dataset.period].label + ' (sample figures).'); });
    });

    // =================== header buttons ===================
    $('#auditBtn').addEventListener('click', function () { toast('Generating audit PDF - demo only, no file was created.'); });
    var paused = false;
    $('#pauseBtn').addEventListener('click', function () {
        openDialog({
            title: paused ? 'Resume escrow releases?' : 'Pause all escrow releases?',
            body: paused ? 'Milestone releases and settlements would resume across SafeHaven.' : 'All milestone releases and settlements across SafeHaven would be frozen until an administrator resumes them.',
            confirm: paused ? 'Resume Escrow' : 'Pause Escrow',
            onConfirm: function () {
                paused = !paused;
                $('#pauseBtn').setAttribute('aria-pressed', String(paused));
                $('#pauseLabel').textContent = paused ? 'Escrow Pause Active' : 'Emergency Escrow Pause';
                $('#pauseBtn').classList.toggle('bg-[#c43d4b]', paused);
                $('#pauseBtn').classList.toggle('text-white', paused);
                $('#pauseBtn').classList.toggle('bg-[#f6dede]', !paused);
                $('#pauseBtn').classList.toggle('text-[#c43d4b]', !paused);
                toast(paused ? 'Escrow pause shown as active (demo only).' : 'Escrow pause cleared (demo only).');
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
            toast('Alert sent to the duty manager (demo only).');
        });
    });

    // =================== escrow table (filter + pagination) ===================
    var state = { filter: 'all', page: 1 };
    var closeFilter = dropdown($('#filterBtn'), $('#filterMenu'));
    function filtered() {
        return ESCROW.filter(function (r) {
            if (state.filter === 'all') return true;
            if (state.filter === 'dispute') return r.dispute;
            return r.status === state.filter;
        });
    }
    function rowHtml(r, i) {
        var st = STATUS_STYLE[r.status];
        return '<tr class="' + (r.dispute ? 'bg-[#fffaf6]' : '') + ' transition-colors hover:bg-[#fffaf8]">' +
            '<td class="px-4 py-3 align-middle"><p class="text-[10.5px] font-bold text-ink">' + esc(r.ref) +
              (r.dispute ? ' <span class="ml-1 rounded bg-[#fddcdc] px-1 py-px text-[7.5px] font-bold text-[#b3303f]">DISPUTE</span>' : '') + '</p>' +
              '<p class="mt-0.5 max-w-[150px] text-[9.5px] leading-snug text-muted">' + esc(r.couple) + '</p></td>' +
            '<td class="px-2 py-3 align-middle"><p class="max-w-[120px] text-[10px] font-semibold leading-snug text-ink">' + esc(r.artisan) + '</p>' +
              '<p class="mt-0.5 max-w-[120px] text-[9px] font-semibold leading-snug text-gold-ink">' + esc(r.role) + '</p></td>' +
            '<td class="px-2 py-3 align-middle"><p class="text-[10px] font-medium text-ink">' + esc(r.date) + '</p>' +
              '<p class="mt-0.5 max-w-[90px] text-[9px] font-semibold leading-snug ' + SUB_TONE[r.subTone] + '">' + esc(r.sub) + '</p></td>' +
            '<td class="px-2 py-3 text-center align-middle"><p class="text-[9.5px] font-bold leading-none ' + AMT_TONE[r.amtTone] + '">LKR</p>' +
              '<p class="mt-0.5 text-[13px] font-bold leading-tight ' + AMT_TONE[r.amtTone] + '">' + esc(r.amt) + '</p>' +
              '<p class="mt-0.5 text-[8.5px] text-muted">' + esc(r.cap) + '</p></td>' +
            '<td class="px-2 py-3 align-middle"><span class="inline-flex max-w-[130px] items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-semibold leading-tight ' + st[0] + '">' + st[1] + esc(r.statusLabel) + '</span></td>' +
            '<td class="px-4 py-3 text-right align-middle"><button type="button" data-escrow="' + r._i + '" class="rounded px-2.5 py-1.5 text-[9px] font-bold transition ' + ACTION_STYLE[r.action] + '">' + esc(r.action) + '</button></td>' +
            '</tr>';
    }
    function pageBtn(label, page, o) {
        o = o || {};
        var cls = 'inline-flex h-6 min-w-6 items-center justify-center rounded px-1.5 text-[9.5px] font-bold transition ' +
            (o.active ? 'bg-wine-dark text-white shadow-sm shadow-wine/25' : o.disabled ? 'cursor-not-allowed text-muted-2/60' : 'bg-white text-ink shadow-sm hover:bg-chip');
        return '<button type="button" ' + (o.disabled ? 'disabled ' : '') + 'data-page="' + page + '" class="' + cls + '"' + (o.active ? ' aria-current="page"' : '') + '>' + label + '</button>';
    }
    ESCROW.forEach(function (r, i) { r._i = i; });
    function renderEscrow() {
        var f = filtered(), pages = Math.max(1, Math.ceil(f.length / PAGE_SIZE));
        if (state.page > pages) state.page = pages;
        var slice = f.slice((state.page - 1) * PAGE_SIZE, state.page * PAGE_SIZE);
        $('#escrowBody').innerHTML = slice.map(rowHtml).join('');
        $('#escrowEmpty').hidden = f.length > 0;
        $('#escrowShowing').textContent = state.filter === 'all'
            ? 'Showing ' + slice.length + ' of 382 active transactions'
            : 'Showing ' + slice.length + ' of ' + f.length + ' matching transactions';
        var h = pageBtn('Prev', state.page - 1, { disabled: state.page === 1 });
        for (var p = 1; p <= pages; p++) h += pageBtn(p, p, { active: p === state.page });
        h += pageBtn('Next', state.page + 1, { disabled: state.page === pages });
        $('#escrowPager').innerHTML = h;
    }
    $('#escrowPager').addEventListener('click', function (e) {
        var b = e.target.closest('[data-page]');
        if (!b || b.disabled) return;
        state.page = parseInt(b.dataset.page, 10); renderEscrow();
    });
    $$('#filterMenu [data-filter]').forEach(function (b) {
        b.addEventListener('click', function () {
            state.filter = b.dataset.filter; state.page = 1;
            $('#filterLabel').textContent = state.filter === 'all' ? 'Filters' : b.dataset.label;
            $$('#filterMenu [data-filter]').forEach(function (x) { $('[data-tick]', x).classList.toggle('hidden', x !== b); });
            closeFilter(); renderEscrow();
        });
    });
    $('#escrowBody').addEventListener('click', function (e) {
        var b = e.target.closest('[data-escrow]');
        if (!b) return;
        var r = ESCROW[parseInt(b.dataset.escrow, 10)];
        var body = '<dl class="grid grid-cols-[110px_1fr] gap-x-3 gap-y-1.5 text-[11.5px]">' +
            '<dt class="text-muted">Booking</dt><dd class="font-semibold text-ink">' + esc(r.ref) + '</dd>' +
            '<dt class="text-muted">Couple</dt><dd class="font-semibold text-ink">' + esc(r.couple) + '</dd>' +
            '<dt class="text-muted">Artisan / Venue</dt><dd class="font-semibold text-ink">' + esc(r.artisan) + ' (' + esc(r.role) + ')</dd>' +
            '<dt class="text-muted">Nuptial date</dt><dd class="font-semibold text-ink">' + esc(r.date) + ' - ' + esc(r.sub) + '</dd>' +
            '<dt class="text-muted">Escrow held</dt><dd class="font-semibold text-ink">LKR ' + esc(r.amt) + ' (' + esc(r.cap) + ')</dd>' +
            '<dt class="text-muted">Lifecycle</dt><dd class="font-semibold text-ink">' + esc(r.statusLabel) + (r.dispute ? ' - dispute open' : '') + '</dd></dl>';
        if (r.action === 'Mediate') openDialog({ title: 'Mediate ' + r.ref, body: body, confirm: 'Open Mediation', onConfirm: function () { toast('Mediation workspace for ' + r.ref + ' - demo only.'); } });
        else if (r.action === 'Receipt') openDialog({ title: 'Receipt ' + r.ref, body: body, confirm: 'Download Receipt', onConfirm: function () { toast('Receipt download - demo only, no file created.'); } });
        else openDialog({ title: 'Inspect ' + r.ref, body: body });
    });
    renderEscrow();

    // =================== vendor KYC queue ===================
    $$('[data-kyc]').forEach(function (card) {
        var name = card.dataset.name, cta = card.dataset.cta;
        $('[data-review]', card).addEventListener('click', function () {
            openDialog({ title: 'Review Dossier', body: '<p class="font-semibold text-ink">' + esc(name) + '</p><p class="mt-1.5">Registration, identity and compliance documents would open here for review.</p>' });
        });
        $('[data-approve]', card).addEventListener('click', function () {
            openDialog({
                title: cta + '?', body: esc(cta) + ' for <strong class="text-ink">' + esc(name) + '</strong>.',
                confirm: cta,
                onConfirm: function () {
                    $('[data-kyc-actions]', card).innerHTML = '<span class="inline-flex items-center gap-1 rounded bg-[#e6efe8] px-2 py-1 text-[9px] font-bold text-[#3b7a52]">' +
                        (cta === 'Quick Approve' ? 'Approved' : 'Tax PIN requested') + ' (demo only)</span>';
                    toast(name + ' - ' + (cta === 'Quick Approve' ? 'approved' : 'tax PIN requested') + ' (demo only, nothing saved).');
                }
            });
        });
    });
})();
</script>
@endpush
