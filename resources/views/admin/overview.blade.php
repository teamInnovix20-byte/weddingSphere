@extends('layouts.admin')

@section('title', 'Executive Administration - WeddingSphere Admin')

@section('content')
@php
    $couples = $kpis['couples'];
    $vendorsKpi = $kpis['vendors'];
    $bookingsKpi = $kpis['bookings'];
    $bookingValueKpi = $kpis['booking_value'];

    $formatCompactLkr = static function (float $amount): string {
        $abs = abs($amount);
        if ($abs >= 1_000_000) {
            return number_format($amount / 1_000_000, 2).'M';
        }

        return number_format($amount, 2);
    };

    $kpiCards = [
        [
            'label' => $couples['is_period_scoped'] ? 'Registered Couples ('.$periodLabel.')' : 'Total Registered Couples',
            'value' => number_format($couples['value']),
            'prefix' => null,
            'icon' => 'users',
            'iconCls' => 'bg-chip text-wine-dark',
            'subIcon' => 'heart',
            'sub' => number_format($couples['active_all']).' active of '.number_format($couples['total_all']).' total couples',
            'delta' => $couples['delta'],
            'href' => route('admin.couples'),
            'title' => 'Open Couple Management',
        ],
        [
            'label' => 'Total Vendors (All Time)',
            'value' => number_format($vendorsKpi['value']),
            'prefix' => null,
            'icon' => 'store',
            'iconCls' => 'bg-gold-bg text-gold-ink',
            'subIcon' => 'map-pin',
            'sub' => number_format($vendorsKpi['public']).' public · '.number_format($vendorsKpi['pending']).' pending · '.number_format($vendorsKpi['portfolio']).' portfolio / '.number_format($vendorsKpi['service']).' service / '.number_format($vendorsKpi['rental']).' rental',
            'delta' => null,
            'href' => route('admin.vendors'),
            'title' => 'Open Vendor Management',
        ],
        [
            'label' => $bookingsKpi['is_period_scoped'] ? 'Active Bookings ('.$periodLabel.')' : 'Active Bookings',
            'value' => number_format($bookingsKpi['value']),
            'prefix' => null,
            'icon' => 'calendar-check',
            'iconCls' => 'bg-[#efe6e3] text-[#5b4a3a]',
            'subIcon' => 'receipt',
            'sub' => number_format($bookingsKpi['confirmed']).' confirmed · '.number_format($bookingsKpi['pending']).' pending approval · '.number_format($bookingsKpi['flagged']).' flagged',
            'delta' => null,
            'href' => route('admin.bookings'),
            'title' => 'Open Bookings Oversight',
        ],
        [
            'label' => $bookingValueKpi['is_period_scoped'] ? 'Booking Value ('.$periodLabel.')' : 'Total Booking Value (LKR)',
            'value' => $formatCompactLkr((float) $bookingValueKpi['value']),
            'prefix' => 'LKR',
            'icon' => 'banknote',
            'iconCls' => 'bg-[#efeadf] text-[#2f7a4b]',
            'subIcon' => 'shield-check',
            'sub' => $bookingValueKpi['deposits_count'] > 0
                ? 'LKR '.number_format((float) $bookingValueKpi['deposits_total'], 2).' recorded deposits ('.number_format($bookingValueKpi['deposits_count']).')'
                : 'LKR 0.00 recorded deposits (0 payments)',
            'delta' => null,
            'href' => route('admin.payments'),
            'title' => 'Open Payment Management',
        ],
    ];

    $statusToneClass = static function (string $tone): string {
        return match ($tone) {
            'green' => 'bg-[#e6efe8] text-[#3b7a52]',
            'gold' => 'bg-gold-bg text-gold-ink',
            'wine' => 'bg-[#f3eee4] text-[#5b4a3a]',
            'red' => 'bg-[#fddcdc] text-[#b3303f]',
            default => 'bg-chip text-muted',
        };
    };

    $appStatusClass = static function (string $status): string {
        return match ($status) {
            'pending' => 'bg-gold-bg text-gold-ink',
            'documents_requested' => 'bg-[#fddcdc] text-[#b3303f]',
            default => 'bg-chip text-muted',
        };
    };

    $appStatusText = static function (\App\Models\VendorApplication $app): string {
        return match ((string) $app->status) {
            'pending' => 'Pending Review',
            'documents_requested' => 'Documents Requested',
            default => $app->statusLabel(),
        };
    };

    $periodBaseParams = $bookingStatus !== 'all' ? ['booking_status' => $bookingStatus] : [];
    $filterBaseParams = $period !== 'all' ? ['period' => $period] : [];
@endphp

<div data-admin-async>
{{-- ====================== Page header ====================== --}}
<x-admin.page-header
    crumb="Overview"
    title="Executive Administration & Platform"
    description="Monitor live platform activity, operational queues, and bookings across WeddingSphere.">
    <x-slot:status>
        <p class="flex items-center gap-1.5 text-[10px] text-muted">
            @if ($dbHealth['ok'])
                <i class="relative inline-flex size-1.5"><span class="absolute inset-0 animate-ping rounded-full bg-[#2f8f5b]/50"></span><span class="relative size-1.5 rounded-full bg-[#2f8f5b]"></span></i>
                Database: Reachable
            @else
                <i class="relative inline-flex size-1.5"><span class="relative size-1.5 rounded-full bg-[#b3303f]"></span></i>
                Database: Unavailable
            @endif
        </p>
    </x-slot:status>

    <x-slot:badge>
        <span id="livePill" class="shrink-0 whitespace-nowrap rounded-md bg-[#fbd78a] px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-[#8a5a10]">Live {{ $currentYear }}</span>
    </x-slot:badge>

    {{-- period selector (server-side GET links, progressively enhanced by shared admin-async) --}}
    <div class="relative">
        <button type="button" id="periodBtn" aria-haspopup="menu" aria-expanded="false" aria-controls="periodMenu"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f4efe8] px-3 text-[10.5px] font-semibold text-ink transition hover:bg-[#eee7dd]">
            <x-admin.icon name="calendar" :size="13" class="text-muted" />
            <span id="periodLabel" data-async-sync="period-label" data-async-sync-text>{{ $periodLabel }}</span>
            <x-admin.icon name="chevron-down" :size="12" class="text-muted" />
        </button>
        <ul id="periodMenu" role="menu" hidden
            data-async-region="period-menu"
            data-async-links
            data-async-no-window-scroll
            data-async-scroll-reset
            data-async-focus="#periodBtn"
            data-async-targets="period-menu,period-label,kpis,market,bookings-filter-menu,bookings-table,bookings-footer"
            class="absolute left-0 z-30 mt-1.5 w-[236px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.16)] ring-1 ring-line/60 sm:left-auto sm:right-0">
            @foreach ($periodOptions as $optKey => $optLabel)
                @php
                    $optParams = $periodBaseParams;
                    if ($optKey !== 'all') {
                        $optParams['period'] = $optKey;
                    }
                @endphp
                <li>
                    <a href="{{ route('admin.overview', $optParams) }}" role="menuitem"
                       class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-[11px] font-medium text-ink transition hover:bg-chip {{ $period === $optKey ? 'bg-bg-soft font-semibold text-wine-dark' : '' }}">
                        <span>{{ $optLabel }}</span>
                        @if ($period === $optKey)
                            <x-admin.icon name="check" :size="12" class="text-wine" />
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <a href="{{ route('admin.bookings.export') }}"
       class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-3.5 text-[10.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
        <x-admin.icon name="download" :size="13" /> Export All Bookings (CSV)
    </a>
</x-admin.page-header>

<div data-async-error-slot hidden></div>

<noscript>
    <nav aria-label="Overview filters" class="mt-4 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 text-[10px] shadow-[0_1px_3px_rgba(92,19,46,.06)]">
        <span class="font-bold uppercase tracking-[.06em] text-muted">Period:</span>
        @foreach ($periodOptions as $optKey => $optLabel)
            @php
                $noScriptPeriodParams = $periodBaseParams;
                if ($optKey !== 'all') {
                    $noScriptPeriodParams['period'] = $optKey;
                }
            @endphp
            <a href="{{ route('admin.overview', $noScriptPeriodParams) }}"
               class="rounded-md px-2 py-1 font-semibold transition {{ $period === $optKey ? 'bg-wine-dark text-white' : 'bg-bg-soft text-ink hover:bg-chip' }}">{{ $optLabel }}</a>
        @endforeach
        <span class="ml-2 font-bold uppercase tracking-[.06em] text-muted">Booking status:</span>
        @foreach ($bookingStatusFilters as $fv => $fl)
            @php
                $noScriptStatusParams = $filterBaseParams;
                if ($fv !== 'all') {
                    $noScriptStatusParams['booking_status'] = $fv;
                }
            @endphp
            <a href="{{ route('admin.overview', $noScriptStatusParams) }}"
               class="rounded-md px-2 py-1 font-semibold transition {{ $bookingStatus === $fv ? 'bg-wine-dark text-white' : 'bg-bg-soft text-ink hover:bg-chip' }}">{{ $fl }}</a>
        @endforeach
    </nav>
</noscript>

<div class="space-y-5 pt-5 sm:pt-6">

    {{-- ====================== KPI cards ====================== --}}
    <section data-async-region="kpis" data-async-loading class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Platform key figures">
        @foreach ($kpiCards as $c)
            <a href="{{ $c['href'] }}" title="{{ $c['title'] }}"
               class="group block rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[9px] font-semibold uppercase tracking-[.08em] text-muted">{{ $c['label'] }}</p>
                        <div class="mt-1.5 flex flex-wrap items-baseline gap-x-1.5 gap-y-1">
                            @if ($c['prefix'])
                                <span class="text-[10px] font-bold text-[#735a22]">{{ $c['prefix'] }}</span>
                            @endif
                            <span class="font-serif text-[34px] font-semibold leading-none text-wine-dark tabular-nums">{{ $c['value'] }}</span>
                            @if ($c['delta'] !== null)
                                @php $isPositive = $c['delta'] >= 0; @endphp
                                <span class="inline-flex items-center gap-0.5 rounded-md px-1.5 py-0.5 text-[9px] font-bold {{ $isPositive ? 'bg-[#e6efe8] text-[#3b7a52]' : 'bg-[#fddcdc] text-[#b3303f]' }}">
                                    <x-admin.icon :name="$isPositive ? 'arrow-up' : 'arrow-down'" :size="9" :stroke="3" />
                                    <span>{{ ($isPositive ? '+' : '').number_format($c['delta'], 1) }}%</span>
                                </span>
                            @endif
                        </div>
                    </div>
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full {{ $c['iconCls'] }}"><x-admin.icon :name="$c['icon']" :size="16" /></span>
                </div>
                <p class="mt-3.5 flex items-center gap-1.5 rounded-lg bg-bg-soft px-2 py-1.5 text-[9.5px] text-muted" title="{{ $c['sub'] }}">
                    <x-admin.icon :name="$c['subIcon']" :size="11" class="shrink-0 text-muted-2" />
                    <span class="truncate">{{ $c['sub'] }}</span>
                </p>
            </a>
        @endforeach
    </section>

    {{-- ====================== Priority alerts ====================== --}}
    <section id="alerts" aria-label="Operational priority alerts">
        @if (count($alerts) > 0)
            <div class="grid gap-4 md:grid-cols-2 {{ count($alerts) >= 3 ? 'xl:grid-cols-3' : (count($alerts) === 2 ? 'xl:grid-cols-2' : 'xl:grid-cols-1') }}">
                @foreach ($alerts as $a)
                    <article class="relative overflow-hidden rounded-xl {{ $a['card'] }} p-3.5 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition-all duration-300 {{ count($alerts) === 3 && $loop->last ? 'md:col-span-2 xl:col-span-1' : '' }}">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full {{ $a['iconCls'] }}"><x-admin.icon :name="$a['icon']" :size="15" /></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-[.06em] {{ $a['badge'] }}">{{ $a['priority'] }} priority</span>
                                    <span class="shrink-0 text-[9.5px] text-muted-2">{{ $a['time'] }}</span>
                                </div>
                                <h3 class="mt-1.5 text-[12px] font-semibold leading-snug text-ink">{{ $a['title'] }}</h3>
                                <p class="mt-1 text-[11px] leading-relaxed text-muted">
                                    <strong class="font-bold text-ink">{{ $a['highlight'] }}</strong> {{ $a['detail'] }}
                                </p>
                                <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[9.5px]">
                                    <a href="{{ $a['href'] }}" class="inline-flex items-center gap-1 font-bold text-wine-dark transition hover:underline">
                                        {{ $a['action'] }} <x-admin.icon name="arrow-right" :size="10" :stroke="2.5" />
                                    </a>
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="flex items-center gap-3 rounded-xl bg-white px-4 py-3 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-[#e6efe8] text-[#3b7a52]">
                    <x-admin.icon name="circle-check" :size="15" />
                </span>
                <div>
                    <p class="text-[12px] font-semibold text-ink">All clear &mdash; no pending priority alerts</p>
                    <p class="text-[10.5px] text-muted">Flagged bookings, pending vendor applications, and processing vendor payouts will appear here automatically.</p>
                </div>
            </div>
        @endif
    </section>

    {{-- ====================== Recent bookings + vendor verification ====================== --}}
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.62fr)_minmax(0,1fr)] xl:items-stretch">

        {{-- Recent Bookings & Payments --}}
        <section class="flex h-full min-w-0 flex-col overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Recent bookings and payments">
            <div class="flex shrink-0 flex-wrap items-start justify-between gap-3 px-4 pb-3 pt-4">
                <div>
                    <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Recent Bookings &amp; Payments</h2>
                    <p class="mt-0.5 text-[10px] text-muted">Latest reservations and recorded deposit status across WeddingSphere</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <button type="button" id="filterBtn" aria-haspopup="menu" aria-expanded="false" aria-controls="filterMenu"
                                class="inline-flex h-7 items-center gap-1.5 rounded-md bg-[#f4efe8] px-2.5 text-[10px] font-semibold text-ink transition hover:bg-[#eee7dd]">
                            <x-admin.icon name="sliders-h" :size="12" />
                            <span data-async-sync="bookings-filter-label" data-async-sync-text>{{ $bookingStatusFilters[$bookingStatus] ?? 'All statuses' }}</span>
                        </button>
                        <ul id="filterMenu" role="menu" hidden
                            data-async-region="bookings-filter-menu"
                            data-async-links
                            data-async-no-window-scroll
                            data-async-scroll-reset
                            data-async-focus="#filterBtn"
                            data-async-targets="bookings-filter-menu,bookings-filter-label,bookings-table,bookings-footer,period-menu"
                            class="absolute right-0 z-30 mt-1.5 w-[210px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.16)] ring-1 ring-line/60">
                            @foreach ($bookingStatusFilters as $fv => $fl)
                                @php
                                    $fParams = $filterBaseParams;
                                    if ($fv !== 'all') {
                                        $fParams['booking_status'] = $fv;
                                    }
                                @endphp
                                <li>
                                    <a href="{{ route('admin.overview', $fParams) }}" role="menuitem"
                                       class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-[10.5px] font-medium text-ink transition hover:bg-chip {{ $bookingStatus === $fv ? 'bg-bg-soft font-semibold text-wine-dark' : '' }}">
                                        <span>{{ $fl }}</span>
                                        @if ($bookingStatus === $fv)
                                            <x-admin.icon name="check" :size="11" class="text-wine" />
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <a href="{{ route('admin.bookings') }}" class="inline-flex h-7 items-center gap-1.5 rounded-md bg-wine-dark px-2.5 text-[10px] font-semibold text-white transition hover:bg-wine">
                        View All Bookings <x-admin.icon name="arrow-right" :size="11" />
                    </a>
                </div>
            </div>

            <div id="overviewBookingsResults" role="region" aria-label="Recent bookings results" tabindex="-1"
                 data-async-region="bookings-table" data-async-loading data-async-scroll-reset
                 class="min-h-0 flex-1 overflow-auto max-h-[420px] xl:max-h-[460px] focus:outline-none">
                <table class="w-full min-w-[660px] border-collapse text-left">
                    <thead class="sticky top-0 z-10">
                        <tr class="bg-bg-soft text-[8.5px] font-bold uppercase tracking-[.1em] text-muted">
                            <th class="px-4 py-2.5 font-bold">Booking Reference</th>
                            <th class="px-2 py-2.5 font-bold">Couple Name</th>
                            <th class="px-2 py-2.5 font-bold">Vendor Name</th>
                            <th class="px-2 py-2.5 font-bold">Wedding Date</th>
                            <th class="px-2 py-2.5 text-right font-bold">Booking Amount (LKR)</th>
                            <th class="px-2 py-2.5 font-bold">Status</th>
                            <th class="px-4 py-2.5 text-right font-bold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @forelse ($recentBookings as $b)
                            @php
                                $meta = \App\Models\Booking::STATUS_META[$b->status] ?? [
                                    'label' => ucfirst(str_replace('_', ' ', (string) $b->status)),
                                    'tone' => 'gray',
                                ];
                                $isFlagged = isset($flaggedBookingIds[$b->id]);
                                $deposit = $b->depositPayment;
                            @endphp
                            <tr class="{{ $isFlagged ? 'bg-[#fffaf6]' : '' }} transition-colors hover:bg-[#fffaf8]">
                                <td class="px-4 py-3 align-middle">
                                    <p class="whitespace-nowrap text-[10.5px] font-bold text-ink">{{ $b->reference_code }}</p>
                                </td>
                                <td class="px-2 py-3 align-middle">
                                    <p class="max-w-[150px] text-[10px] font-medium leading-snug text-ink">{{ $b->customer_name ?: '—' }}</p>
                                </td>
                                <td class="px-2 py-3 align-middle">
                                    <p class="max-w-[140px] text-[10px] font-medium leading-snug text-ink">{{ $b->vendor_name_snapshot ?: ($b->vendor?->business_name ?? '—') }}</p>
                                </td>
                                <td class="px-2 py-3 align-middle">
                                    <p class="whitespace-nowrap text-[10px] text-ink">{{ $b->event_date ? $b->event_date->format('M d, Y') : '—' }}</p>
                                </td>
                                <td class="px-2 py-3 text-right align-middle">
                                    <p class="whitespace-nowrap text-[11px] font-bold tabular-nums text-wine-dark">LKR {{ number_format((float) $b->total_amount, 2) }}</p>
                                    @if ($deposit)
                                        <p class="mt-0.5 whitespace-nowrap text-[8.5px] text-muted">Deposit: LKR {{ number_format((float) $deposit->amount, 2) }}</p>
                                    @else
                                        <p class="mt-0.5 whitespace-nowrap text-[8.5px] text-muted-2">No deposit recorded</p>
                                    @endif
                                </td>
                                <td class="px-2 py-3 align-middle">
                                    <div class="flex flex-wrap items-center gap-1">
                                        <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-1 text-[9px] font-semibold leading-tight {{ $statusToneClass($meta['tone']) }}">
                                            {{ $meta['label'] }}
                                        </span>
                                        @if ($isFlagged)
                                            <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-[#fddcdc] px-2 py-0.5 text-[8.5px] font-bold text-[#b3303f]">
                                                <x-admin.icon name="triangle-alert" :size="9" /> Flagged
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right align-middle">
                                    <a href="{{ route('admin.bookings.show', $b->reference_code) }}"
                                       class="inline-flex whitespace-nowrap rounded bg-chip px-2.5 py-1.5 text-[9px] font-bold text-wine-dark transition hover:bg-[#ecdcd9]">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-[11.5px] text-muted">
                                    {{ $bookingStatus === 'all' ? 'No bookings recorded yet.' : 'No bookings match this status filter.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div data-async-region="bookings-footer"
                 data-async-links
                 data-async-no-window-scroll
                 data-async-scroll-reset
                 data-async-focus="#overviewBookingsResults"
                 data-async-targets="bookings-table,bookings-footer"
                 class="mt-auto flex shrink-0 flex-wrap items-center justify-between gap-3 bg-bg-soft px-4 py-2.5">
                <p class="text-[9.5px] font-semibold text-muted">
                    @if ($recentBookings->total() > 0)
                        Showing {{ $recentBookings->firstItem() }}&ndash;{{ $recentBookings->lastItem() }} of {{ number_format($recentBookings->total()) }} {{ $bookingStatus === 'all' ? 'bookings' : 'matching bookings' }}
                    @else
                        Showing 0 bookings
                    @endif
                </p>

                @if ($recentBookings->hasPages())
                    @php
                        $currentPage = $recentBookings->currentPage();
                        $lastPage = $recentBookings->lastPage();
                        $rangeStart = max(1, $currentPage - 2);
                        $rangeEnd = min($lastPage, $currentPage + 2);
                    @endphp
                    <nav class="flex items-center gap-1" aria-label="Bookings pagination">
                        @if ($recentBookings->onFirstPage())
                            <span class="inline-flex h-6 min-w-6 cursor-not-allowed items-center justify-center rounded px-1.5 text-[9.5px] font-bold text-muted-2/60">Prev</span>
                        @else
                            <a href="{{ $recentBookings->previousPageUrl() }}" class="inline-flex h-6 min-w-6 items-center justify-center rounded bg-white px-1.5 text-[9.5px] font-bold text-ink shadow-sm transition hover:bg-chip">Prev</a>
                        @endif

                        @if ($rangeStart > 1)
                            <a href="{{ $recentBookings->url(1) }}" class="inline-flex h-6 min-w-6 items-center justify-center rounded bg-white px-1.5 text-[9.5px] font-bold text-ink shadow-sm transition hover:bg-chip">1</a>
                            @if ($rangeStart > 2)
                                <span class="px-1 text-[9.5px] text-muted-2">&hellip;</span>
                            @endif
                        @endif

                        @foreach ($recentBookings->getUrlRange($rangeStart, $rangeEnd) as $page => $url)
                            @if ($page === $currentPage)
                                <span aria-current="page" class="inline-flex h-6 min-w-6 items-center justify-center rounded bg-wine-dark px-1.5 text-[9.5px] font-bold text-white shadow-sm shadow-wine/25">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex h-6 min-w-6 items-center justify-center rounded bg-white px-1.5 text-[9.5px] font-bold text-ink shadow-sm transition hover:bg-chip">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if ($rangeEnd < $lastPage)
                            @if ($rangeEnd < $lastPage - 1)
                                <span class="px-1 text-[9.5px] text-muted-2">&hellip;</span>
                            @endif
                            <a href="{{ $recentBookings->url($lastPage) }}" class="inline-flex h-6 min-w-6 items-center justify-center rounded bg-white px-1.5 text-[9.5px] font-bold text-ink shadow-sm transition hover:bg-chip">{{ $lastPage }}</a>
                        @endif

                        @if ($recentBookings->hasMorePages())
                            <a href="{{ $recentBookings->nextPageUrl() }}" class="inline-flex h-6 min-w-6 items-center justify-center rounded bg-white px-1.5 text-[9.5px] font-bold text-ink shadow-sm transition hover:bg-chip">Next</a>
                        @else
                            <span class="inline-flex h-6 min-w-6 cursor-not-allowed items-center justify-center rounded px-1.5 text-[9.5px] font-bold text-muted-2/60">Next</span>
                        @endif
                    </nav>
                @endif
            </div>
        </section>

        {{-- Vendor Verification --}}
        <section class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Vendor verification queue">
            <div class="flex items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold leading-tight text-wine-dark"><x-admin.icon name="badge-check" :size="16" class="text-[#735a22]" /> Vendor Verification</h2>
                <a href="{{ route('admin.vendor-applications') }}" class="shrink-0 whitespace-nowrap rounded-full bg-gold-bg px-2 py-0.5 text-[9px] font-bold text-gold-ink transition hover:bg-[#fbd78a]">{{ number_format($pendingApplicationsTotal) }} Pending Review</a>
            </div>
            <p class="mt-1 text-[10px] leading-snug text-muted">Pending and documents-requested applications awaiting review.</p>

            <div class="mt-3 space-y-2.5">
                @forelse ($verificationQueue as $app)
                    @php
                        $rawLoc = $app->location ?: $app->vendor?->location;
                        $placeLabel = \App\Support\SriLankanRegions::districtLabel($rawLoc)
                            ?? ($app->location_label ?: ($rawLoc ? ucwords(str_replace('-', ' ', (string) $rawLoc)) : 'Location not specified'));
                        $categoryLabel = $app->category_label ?: ($app->category ? ucwords(str_replace(['-', '_'], ' ', (string) $app->category)) : 'Uncategorized');
                    @endphp
                    <article class="rounded-lg bg-bg-soft p-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[8px] font-bold uppercase tracking-[.06em] text-muted-2">Vendor/Business Name</p>
                                <h3 class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11.5px] font-semibold leading-tight text-ink">
                                    <span>{{ $app->business_name ?: ($app->vendor?->business_name ?? 'Untitled Application') }}</span>
                                    @if ($app->isDemo())
                                        <span class="rounded bg-chip px-1.5 py-0.5 text-[7.5px] font-bold uppercase tracking-[.05em] text-muted">Demo</span>
                                    @endif
                                </h3>
                                <p class="mt-0.5 flex items-center gap-1 text-[9.5px] text-muted"><x-admin.icon name="map-pin" :size="10" class="shrink-0 text-muted-2" /> {{ $placeLabel }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-[8px] font-bold uppercase tracking-[.06em] text-muted-2">Verification Status</p>
                                <span class="mt-0.5 inline-block rounded px-1.5 py-0.5 text-[8px] font-bold {{ $appStatusClass((string) $app->status) }}">{{ $appStatusText($app) }}</span>
                            </div>
                        </div>
                        <div class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 rounded-md bg-white px-2 py-1.5">
                            <div class="min-w-0">
                                <p class="text-[8px] font-bold uppercase tracking-[.06em] text-muted-2">Vendor Category</p>
                                <p class="mt-0.5 truncate text-[9.5px] font-semibold text-ink">{{ $categoryLabel }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[8px] font-bold uppercase tracking-[.06em] text-muted-2">Application Date</p>
                                <p class="mt-0.5 truncate text-[9.5px] font-medium text-ink">
                                    @if ($app->created_at)
                                        {{ $app->created_at->timezone('Asia/Colombo')->format('d M Y') }} <span class="text-muted-2">&bull;</span> {{ $app->created_at->timezone('Asia/Colombo')->diffForHumans() }}
                                    @else
                                        &mdash;
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center justify-end gap-1.5">
                            <a href="{{ route('admin.vendor-applications.show', $app->id) }}"
                               class="inline-flex items-center gap-1 rounded bg-wine-dark px-2.5 py-1 text-[9px] font-bold text-white transition hover:bg-wine">
                                Review Application <x-admin.icon name="arrow-right" :size="10" :stroke="2.5" />
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg bg-bg-soft px-3 py-6 text-center">
                        <p class="text-[11px] font-semibold text-ink">No applications awaiting review</p>
                        <p class="mt-1 text-[9.5px] text-muted">New vendor submissions and document re-uploads will appear here.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- ====================== Wedding market overview + system health ====================== --}}
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.42fr)_minmax(0,1fr)]">

        {{-- Wedding Market Overview --}}
        <section data-async-region="market" data-async-loading class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Wedding market overview">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Wedding Market Overview</h2>
                    <p class="mt-0.5 text-[10px] text-muted">Category and district performance from active bookings ({{ $periodLabel }})</p>
                </div>
                <span class="rounded-md bg-[#f3eee3] px-2 py-1 text-[9px] font-bold text-gold-ink">{{ $periodLabel }}</span>
            </div>

            @if ($market['total_value'] > 0 && count($market['categories']) > 0)
                <ul class="mt-3 space-y-2">
                    @foreach ($market['categories'] as $cat)
                        <li class="group" title="{{ $cat['label'] }} - LKR {{ number_format($cat['amount'], 2) }} ({{ $cat['count'] }} {{ $cat['count'] === 1 ? 'booking' : 'bookings' }})">
                            <div class="flex items-center justify-between gap-3 text-[10px]">
                                <span class="min-w-0 truncate font-semibold text-ink">{{ $cat['label'] }}</span>
                                <span class="shrink-0 tabular-nums text-muted">{{ number_format($cat['share'], 1) }}% <span class="text-muted-2">&middot;</span> LKR {{ $formatCompactLkr($cat['amount']) }}</span>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-[#f3efe9]">
                                <div class="h-full rounded-full {{ $cat['bar'] }} transition duration-300 group-hover:brightness-110" style="width: {{ min(100, max(2, $cat['share'])) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if (count($market['regions']) > 0)
                    <div class="mt-3.5">
                        <p class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted">Top Regions</p>
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ($market['regions'] as $region)
                                <div class="rounded-lg bg-bg-soft p-2">
                                    <p class="flex items-center gap-1 text-[9.5px] font-semibold text-ink"><x-admin.icon name="map-pin" :size="10" class="shrink-0 text-[#735a22]" /> <span class="truncate">{{ $region['label'] }}</span></p>
                                    <p class="mt-1 text-[12px] font-bold leading-none text-wine-dark tabular-nums">LKR {{ $formatCompactLkr($region['amount']) }}</p>
                                    <p class="mt-1 text-[8.5px] text-muted">{{ number_format($region['share'], 1) }}% of bookings</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <div class="mt-4 rounded-lg bg-bg-soft px-4 py-8 text-center">
                    <p class="text-[11.5px] font-semibold text-ink">No active booking market data for this period</p>
                    <p class="mt-1 text-[10px] text-muted">Category and district shares are calculated automatically from non-cancelled, non-rejected bookings.</p>
                </div>
            @endif
        </section>

        {{-- System Health --}}
        <section class="flex min-w-0 flex-col rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="System health">
            <div class="flex items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold leading-tight text-wine-dark"><x-admin.icon name="server" :size="16" /> System Health</h2>
                <span class="inline-flex items-center gap-1.5 text-[9px] font-semibold text-muted">
                    <i class="size-1.5 rounded-full {{ $dbHealth['ok'] ? 'bg-[#2f8f5b]' : 'bg-[#b3303f]' }}"></i>
                    Runtime &amp; configuration summary
                </span>
            </div>
            <div class="mt-3 grid flex-1 grid-cols-1 gap-2">
                @foreach ($systems as $sys)
                    @if ($sys['href'])
                        <a href="{{ $sys['href'] }}" class="flex flex-col justify-center rounded-lg bg-bg-soft px-2.5 py-2 transition duration-300 hover:-translate-y-0.5 hover:shadow-md hover:shadow-wine/10">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex min-w-0 items-center gap-1.5 text-[10px] font-semibold text-ink"><x-admin.icon :name="$sys['icon']" :size="11" class="shrink-0 text-muted" /><span class="truncate">{{ $sys['name'] }}</span></span>
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-white px-1.5 py-0.5 text-[8px] font-bold {{ $sys['tone'] }}"><i class="size-1 rounded-full {{ $sys['dot'] }}"></i>{{ $sys['status'] }}</span>
                            </div>
                            <p class="mt-1 pl-[18px] text-[9px] leading-snug text-muted">{{ $sys['detail'] }}</p>
                        </a>
                    @else
                        <div class="flex flex-col justify-center rounded-lg bg-bg-soft px-2.5 py-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex min-w-0 items-center gap-1.5 text-[10px] font-semibold text-ink"><x-admin.icon :name="$sys['icon']" :size="11" class="shrink-0 text-muted" /><span class="truncate">{{ $sys['name'] }}</span></span>
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-white px-1.5 py-0.5 text-[8px] font-bold {{ $sys['tone'] }}"><i class="size-1 rounded-full {{ $sys['dot'] }}"></i>{{ $sys['status'] }}</span>
                            </div>
                            <p class="mt-1 pl-[18px] text-[9px] leading-snug text-muted">{{ $sys['detail'] }}</p>
                        </div>
                    @endif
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
                        <th class="px-4 py-2.5 font-bold">Actor</th>
                        <th class="px-2 py-2.5 font-bold">Action Performed</th>
                        <th class="px-2 py-2.5 font-bold">Affected User or Record</th>
                        <th class="px-4 py-2.5 text-right font-bold">Date and Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/60">
                    @forelse ($recentActivity as $log)
                        @php
                            $isDemoAudit = is_string($log->metadata['demo_batch'] ?? null) && $log->metadata['demo_batch'] !== '';
                            $actorName = $log->actor_name ?: 'System';
                            $actorRole = $log->actor_role ? ucfirst(str_replace('_', ' ', (string) $log->actor_role)) : ucfirst(str_replace('_', ' ', (string) ($log->actor_type ?: 'system')));
                            $targetLabel = $log->subject_label ?: ($log->subject_type ? class_basename((string) $log->subject_type) : '—');
                        @endphp
                        <tr class="transition-colors hover:bg-[#fffaf8]">
                            <td class="px-4 py-2.5 align-middle">
                                <p class="text-[10.5px] font-bold text-ink">{{ $actorName }}</p>
                                <p class="mt-0.5 text-[9px] text-muted">{{ $actorRole }}</p>
                            </td>
                            <td class="px-2 py-2.5 align-middle">
                                <p class="flex flex-wrap items-center gap-1.5 text-[10px] font-medium text-ink">
                                    <span>{{ $log->title ?: $log->action }}</span>
                                    @if ($isDemoAudit)
                                        <span class="rounded bg-chip px-1.5 py-0.5 text-[7.5px] font-bold uppercase tracking-[.05em] text-muted">Demo</span>
                                    @endif
                                </p>
                            </td>
                            <td class="px-2 py-2.5 align-middle">
                                <p class="text-[10px] text-muted">{{ $targetLabel }}</p>
                            </td>
                            <td class="px-4 py-2.5 text-right align-middle">
                                <p class="whitespace-nowrap text-[9.5px] text-muted">
                                    {{ $log->occurred_at ? $log->occurred_at->timezone('Asia/Colombo')->format('d M Y, h:i A') : '—' }}
                                </p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-[11.5px] text-muted">
                                No admin activity recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var openMenus = [];
    function dropdown(btn, menu) {
        if (!btn || !menu) return function () {};
        function close() { menu.hidden = true; btn.setAttribute('aria-expanded', 'false'); }
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var willOpen = menu.hidden;
            openMenus.forEach(function (m) { m(); });
            if (willOpen) { menu.hidden = false; btn.setAttribute('aria-expanded', 'true'); }
        });
        menu.addEventListener('click', function (e) {
            if (e.target.closest('a')) {
                close();
            }
        });
        openMenus.push(close);
        return close;
    }

    dropdown(document.getElementById('periodBtn'), document.getElementById('periodMenu'));
    dropdown(document.getElementById('filterBtn'), document.getElementById('filterMenu'));

    document.addEventListener('click', function (e) {
        openMenus.forEach(function (m) { m(); });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') openMenus.forEach(function (m) { m(); }); });
})();
</script>
@endpush
