@extends('layouts.admin')

@section('title', 'Platform Analytics - WeddingSphere Admin')

@section('content')
@php
    $filters = $filters;
    $period = $filters['period'];
    $province = $filters['province'];
    $district = $filters['district'];
    $scopeLabel = $filters['scope_label'];
    $matrix = $matrix;
    $chart = $chart;
    $regions = $regions;
    $funnel = $funnel;
    $financial = $financial;
    $paymentOverview = $payment_overview;
    $upcoming = $upcoming;
    $generatedDate = $generated_date;

    $exportUrl = route('admin.analytics.export', $filters['query']);
    $paymentsUrl = \Illuminate\Support\Facades\Route::has('admin.payments') ? route('admin.payments') : '#';
    $bookingsUrl = \Illuminate\Support\Facades\Route::has('admin.bookings') ? route('admin.bookings') : '#';
    $payoutsUrl = \Illuminate\Support\Facades\Route::has('admin.invoices-payouts')
        ? route('admin.invoices-payouts', ['tab' => 'payouts'])
        : '#';
@endphp

<div data-admin-async>

    {{-- ====================== Page header ====================== --}}
    <x-admin.page-header
        crumb="Analytics & Intelligence"
        title="Platform Analytics & Intelligence"
        description="Explore platform performance, booking trends, vendor activity, and wedding market insights across Sri Lanka from live platform records.">
        <div class="flex w-full flex-col gap-2 xl:w-auto xl:flex-row xl:items-center xl:justify-end">
            <form method="GET" action="{{ route('admin.analytics') }}" data-async-form data-async-autosubmit
                  class="flex flex-wrap items-center gap-2 xl:flex-nowrap" aria-label="Analytics filters">
                <div class="relative w-full sm:w-[172px] sm:shrink-0">
                    <label for="analyticsPeriod" class="sr-only">Reporting period</label>
                    <select id="analyticsPeriod" name="period"
                            class="h-9 w-full rounded-lg bg-[#f2ede5] px-3 text-[11px] font-medium text-ink shadow-[0_1px_2px_rgba(92,19,46,.08)] transition hover:bg-[#ebe4d9] focus:outline-none focus:ring-2 focus:ring-wine/30">
                        @foreach ($filters['period_options'] as $value => $label)
                            <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="relative w-full sm:w-[216px] sm:shrink-0">
                    <label for="analyticsProvince" class="sr-only">Vendor province</label>
                    <select id="analyticsProvince" name="province"
                            class="h-9 w-full rounded-lg bg-[#f2ede5] px-3 text-[11px] font-medium text-ink shadow-[0_1px_2px_rgba(92,19,46,.08)] transition hover:bg-[#ebe4d9] focus:outline-none focus:ring-2 focus:ring-wine/30">
                        @foreach ($filters['province_options'] as $value => $label)
                            <option value="{{ $value }}" @selected($province === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                        class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg bg-[#f3e6e3] px-3.5 text-[11px] font-semibold text-ink transition hover:bg-[#ecdcd9] focus:outline-none focus:ring-2 focus:ring-wine/30">
                    <x-admin.icon name="list-filter" :size="12" /> Apply
                </button>
                <span data-async-region="filter-reset" data-async-links class="inline-flex items-center gap-1.5">
                    @if ($district !== null)
                        <a href="{{ route('admin.analytics', $filters['district_clear_query']) }}"
                           class="inline-flex h-9 shrink-0 items-center gap-1 rounded-lg bg-gold-bg px-2.5 text-[10.5px] font-semibold text-gold-ink transition hover:bg-[#fbd78a]"
                           title="Clear district filter">
                            {{ $filters['district_label'] }} <x-admin.icon name="x" :size="11" />
                        </a>
                    @endif
                    @if ($filters['is_filtered'])
                        <a href="{{ route('admin.analytics') }}" data-async-reset
                           class="inline-flex h-9 shrink-0 items-center rounded-lg px-2 text-[10.5px] font-semibold text-muted underline decoration-dotted underline-offset-2 transition hover:text-wine-dark">Reset</a>
                    @endif
                </span>
            </form>

            <a href="{{ $exportUrl }}" data-async-sync="export-header" data-export-link
               class="inline-flex h-9 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-wine-dark px-3.5 text-[11px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                <x-admin.icon name="download" :size="13" /> Export Matrix CSV
            </a>
        </div>
    </x-admin.page-header>

    <div data-async-error-slot hidden></div>

    {{-- ====================== KPI cards ====================== --}}
    <section data-async-region="kpis" data-async-loading class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key figures for {{ $filters['period_label'] }} and {{ $scopeLabel }}">
        @foreach ($kpis as $c)
            <article class="relative overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
                <span class="pointer-events-none absolute -bottom-8 -right-6 size-24 rounded-full blur-xl {{ $c['blob'] }}"></span>
                <div class="relative flex items-start justify-between gap-2">
                    <p class="text-[9px] font-semibold uppercase tracking-[.08em] text-muted">{{ $c['label'] }}</p>
                    <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg {{ $c['icon_cls'] }}"><x-admin.icon :name="$c['icon']" :size="14" /></span>
                </div>
                <div class="relative mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="font-serif text-[27px] font-semibold leading-none {{ $c['value_cls'] }}">{{ $c['value'] }}</span>
                    @if ($c['pill'] !== null)
                        <span class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[8.5px] font-bold {{ $c['pill_tone'] === 'red' ? 'bg-[#fde3e3] text-[#b3262f]' : 'bg-[#e6efe8] text-[#3b7a52]' }}">
                            <x-admin.icon :name="$c['pill_icon']" :size="9" :stroke="2.6" />
                            {{ $c['pill'] }}
                        </span>
                    @endif
                </div>
                <p class="relative mt-2 flex items-center gap-1.5 text-[9.5px] text-muted"><x-admin.icon :name="$c['sub_icon']" :size="10" class="text-[#735a22]" /><span>{{ $c['sub'] }}</span></p>
                <div class="relative mt-2 h-[3px] overflow-hidden rounded-full bg-[#f3e6e3]"><div class="h-full rounded-full transition-[width] duration-500 {{ $c['bar'] }}" style="width: {{ $c['bar_percent'] }}%"></div></div>
            </article>
        @endforeach
    </section>

    {{-- ====================== Booking value trend + upcoming event + collection ====================== --}}
    <div data-async-region="trend-row" data-async-loading class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,2.04fr)_minmax(0,1fr)]">

        <section class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Monthly booking value trends chart">
            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
                <div class="min-w-0 max-w-[460px]">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Monthly Booking Value Trends</h2>
                        <span class="rounded bg-[#fdd98f] px-1.5 py-0.5 text-[8.5px] font-bold text-[#8a5a10]">{{ $chart['window_badge'] }} &middot; {{ $chart['window_label'] }}</span>
                    </div>
                    <p class="mt-1 text-[10px] leading-snug text-muted">
                        Monthly booking value, vendor payouts and recorded deposits in LKR for {{ $chart['window_label'] }}.
                        @if ($chart['is_independent_window'])
                            Shown as an independent 6-month trend window so monthly patterns stay readable while KPI cards follow {{ $filters['period_label'] }}.
                        @endif
                        Values are actual recorded totals &mdash; no forecast series is shown.
                    </p>
                </div>
                <div class="flex flex-wrap items-start gap-4 text-[9.5px] font-semibold text-ink" aria-label="Chart legend">
                    <span class="flex items-start gap-1.5 leading-tight"><i class="mt-0.5 size-2.5 shrink-0 rounded-[3px] bg-[#5c132e]"></i>Booking<br>Value</span>
                    <span class="flex items-start gap-1.5 leading-tight"><i class="mt-0.5 size-2.5 shrink-0 rounded-[3px] bg-[#732f46]"></i>Vendor<br>Payouts</span>
                    <span class="flex items-start gap-1.5 leading-tight"><i class="mt-0.5 size-2.5 shrink-0 rounded-[3px] bg-[#735a22]"></i>Recorded<br>Deposits</span>
                </div>
            </div>

            @if ($chart['has_data'])
                @php
                    $cw = 820;
                    $ch = 280;
                    $cl = 68;
                    $cr = 16;
                    $ct = 14;
                    $cb = 44;
                    $plotW = $cw - $cl - $cr;
                    $plotH = $ch - $ct - $cb;
                    $monthCount = max(1, count($chart['months']));
                    $slot = $plotW / $monthCount;
                    $barW = max(6, min(14, $slot * 0.16));
                    $maxVal = max(0.0001, (float) $chart['max']);
                    $yFor = function (float $v) use ($ct, $plotH, $maxVal): float {
                        return $ct + $plotH * (1 - max(0.0, min($v, $maxVal)) / $maxVal);
                    };
                    $xCenter = function (int $i) use ($cl, $slot): float {
                        return $cl + $slot * ($i + 0.5);
                    };
                    $linePoints = [];
                    foreach ($chart['months'] as $i => $month) {
                        $linePoints[] = round($xCenter($i), 1).','.round($yFor((float) $chart['series']['booking_value'][$i]), 1);
                    }
                    $linePointsStr = implode(' ', $linePoints);
                    $areaPointsStr = $linePointsStr.' '.round($xCenter($monthCount - 1), 1).','.round($yFor(0), 1).' '.round($xCenter(0), 1).','.round($yFor(0), 1);
                    $hasLine = max($chart['series']['booking_value']) > 0;
                @endphp
                <div class="mt-3 w-full overflow-hidden">
                    <svg viewBox="0 0 {{ $cw }} {{ $ch }}" class="h-[270px] w-full" role="img" aria-label="Monthly booking value, vendor payouts and recorded deposits for {{ $chart['window_label'] }}">
                        <title>Monthly booking value, vendor payouts and recorded deposits for {{ $chart['window_label'] }}</title>

                        @foreach ($chart['ticks'] as $tick)
                            @php $ty = round($yFor((float) $tick['value']), 1); @endphp
                            <line x1="{{ $cl }}" x2="{{ $cw - $cr }}" y1="{{ $ty }}" y2="{{ $ty }}" stroke="#e6dfd8" stroke-dasharray="3 4"/>
                            <text x="{{ $cl - 8 }}" y="{{ $ty + 4 }}" text-anchor="end" fill="#8a7a80" font-size="10.5">{{ $tick['label'] }}</text>
                        @endforeach
                        <line x1="{{ $cl }}" x2="{{ $cw - $cr }}" y1="{{ round($yFor(0), 1) }}" y2="{{ round($yFor(0), 1) }}" stroke="#cfc7c0"/>

                        @foreach ($chart['months'] as $i => $month)
                            @php
                                $cx = round($xCenter($i), 1);
                                $payout = (float) $chart['series']['vendor_payouts'][$i];
                                $deposit = (float) $chart['series']['recorded_deposits'][$i];
                            @endphp
                            @if ($payout > 0)
                                <rect x="{{ round($cx - $barW - 1.5, 1) }}" y="{{ round($yFor($payout), 1) }}" width="{{ round($barW, 1) }}" height="{{ round(max(0, $yFor(0) - $yFor($payout)), 1) }}" rx="2" fill="#732f46">
                                    <title>{{ $month['full'] }} · Vendor payouts (gross): LKR {{ number_format($payout, 2) }}</title>
                                </rect>
                            @endif
                            @if ($deposit > 0)
                                <rect x="{{ round($cx + 1.5, 1) }}" y="{{ round($yFor($deposit), 1) }}" width="{{ round($barW, 1) }}" height="{{ round(max(0, $yFor(0) - $yFor($deposit)), 1) }}" rx="2" fill="#735a22">
                                    <title>{{ $month['full'] }} · Recorded deposits: LKR {{ number_format($deposit, 2) }}</title>
                                </rect>
                            @endif
                        @endforeach

                        @if ($hasLine)
                            <polygon points="{{ $areaPointsStr }}" fill="#732f46" opacity="0.08"/>
                            <polyline points="{{ $linePointsStr }}" fill="none" stroke="#5c132e" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/>
                        @endif

                        @foreach ($chart['months'] as $i => $month)
                            @php
                                $cx = $xCenter($i);
                                $bookingValue = (float) $chart['series']['booking_value'][$i];
                            @endphp
                            @if ($bookingValue > 0)
                                <circle cx="{{ round($cx, 1) }}" cy="{{ round($yFor($bookingValue), 1) }}" r="4" fill="#5c132e" stroke="#fff" stroke-width="2">
                                    <title>{{ $month['full'] }} · Booking value: LKR {{ number_format($bookingValue, 2) }}</title>
                                </circle>
                            @endif
                            <text x="{{ round($cx, 1) }}" y="{{ $ch - 16 }}" text-anchor="middle" font-size="{{ $monthCount > 9 ? 9.5 : 10.5 }}" font-weight="500" fill="#6c5f63">{{ $month['label'] }}</text>
                        @endforeach
                    </svg>
                </div>
            @else
                <div class="mt-3 flex h-[270px] flex-col items-center justify-center rounded-lg bg-bg-soft px-6 text-center">
                    <span class="inline-flex size-10 items-center justify-center rounded-full bg-[#f3e6e3] text-wine-dark"><x-admin.icon name="trending-up" :size="18" /></span>
                    <p class="mt-3 text-[11px] font-semibold text-ink">No monthly activity in {{ $chart['window_label'] }}</p>
                    <p class="mt-1 max-w-sm text-[10px] leading-relaxed text-muted">No eligible bookings, vendor payouts or recorded deposits fall inside this chart window for the selected province. The summary cards above reflect the chosen period and province.</p>
                </div>
            @endif

            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                <div class="flex items-center justify-between gap-2 rounded-md bg-bg-soft px-2.5 py-1.5 text-[9.5px] text-muted"><span>Recorded Deposits</span><strong class="font-bold text-ink">{{ $financial['items'][1]['value'] }}</strong></div>
                <div class="flex items-center justify-between gap-2 rounded-md bg-bg-soft px-2.5 py-1.5 text-[9.5px] text-muted"><span>Vendor Payouts (gross)</span><strong class="font-bold text-ink">{{ $financial['items'][2]['value'] }}</strong></div>
                <div class="flex items-center justify-between gap-2 rounded-md bg-bg-soft px-2.5 py-1.5 text-[9.5px] text-muted"><span>Platform Fees</span><strong class="font-bold text-[#735a22]">{{ $kpis[1]['value'] }}</strong></div>
            </div>
            <p class="mt-2 text-[9px] text-muted">Summary pills show totals for {{ $filters['period_label'] }} &middot; {{ $scopeLabel }}. Chart series cover {{ $chart['window_label'] }}.</p>
        </section>

        <div class="flex min-w-0 flex-col gap-4">
            {{-- upcoming event activity --}}
            <article class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#5c132e] via-[#5c132e] to-[#6e2440] p-4 text-white shadow-[0_6px_18px_rgba(92,19,46,.25)]">
                <span class="pointer-events-none absolute -bottom-10 -right-8 size-32 rounded-full bg-[#d9a0a8]/25 blur-2xl"></span>
                <div class="relative flex items-start justify-between gap-2">
                    <span class="rounded bg-[#735a22] px-2 py-0.5 text-[8px] font-bold uppercase tracking-[.08em] text-[#fbe5b0]">Upcoming Event Activity</span>
                    <x-admin.icon name="sparkles" :size="15" class="text-[#fbd78a]" />
                </div>
                @if ($upcoming !== null)
                    <p class="relative mt-2.5 text-[9px] font-semibold uppercase tracking-[.06em] text-[#f1c3cb]">Busiest Upcoming Event Date</p>
                    <p class="relative mt-1.5 font-serif text-[22px] font-semibold leading-none">{{ $upcoming['date_label'] }}</p>
                    <p class="relative mt-2 text-[10px] leading-relaxed text-white/80">{{ number_format($upcoming['booking_count']) }} active {{ \Illuminate\Support\Str::plural('booking', $upcoming['booking_count']) }} scheduled on this date ({{ number_format($upcoming['confirmed_count']) }} confirmed) with a combined booking value of <strong class="font-bold text-white">{{ $upcoming['value_label'] }}</strong>.</p>
                    <div class="relative mt-3 space-y-1 text-[9px] font-semibold">
                        <div class="flex items-center justify-between"><span class="text-[#f1c3cb]">Booking Value</span><span class="font-bold text-[#fbd78a]">{{ $upcoming['value_label'] }}</span></div>
                        <div class="flex items-center justify-between"><span class="text-[#f1c3cb]">Confirmed Bookings</span><span class="font-bold text-white">{{ number_format($upcoming['confirmed_count']) }} of {{ number_format($upcoming['booking_count']) }}</span></div>
                    </div>
                @else
                    <p class="relative mt-2.5 text-[9px] font-semibold uppercase tracking-[.06em] text-[#f1c3cb]">Upcoming Event Date</p>
                    <p class="relative mt-1.5 font-serif text-[20px] font-semibold leading-tight">No upcoming event dates</p>
                    <p class="relative mt-2 text-[10px] leading-relaxed text-white/80">No active booking with an event date on or after {{ $generatedDate }} matches {{ $scopeLabel }}. Future eligible bookings will appear here automatically.</p>
                @endif
            </article>

            {{-- payment & collection overview --}}
            <article class="flex flex-1 flex-col rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="flex items-center gap-2 font-serif text-[15px] font-semibold text-wine-dark"><x-admin.icon name="badge-check" :size="15" class="text-[#735a22]" /> Payment &amp; Collection Overview</h2>
                    <span class="rounded-full bg-gold-bg px-2 py-0.5 text-[8.5px] font-bold text-gold-ink">Recorded Ledger</span>
                </div>
                @if ($paymentOverview['has_data'])
                    <div class="my-3 flex items-center gap-3">
                        <span class="relative inline-flex size-[54px] shrink-0 items-center justify-center" role="img" aria-label="{{ $paymentOverview['collection_rate'] !== null ? number_format($paymentOverview['collection_rate'], 1).' percent of expected deposits recorded against active bookings' : 'Deposit coverage unavailable' }}">
                            <svg viewBox="0 0 36 36" class="absolute inset-0 size-full -rotate-90"><circle cx="18" cy="18" r="15" fill="none" stroke="#e9e2dc" stroke-width="3.6"/><circle cx="18" cy="18" r="15" fill="none" stroke="#735a22" stroke-width="3.6" stroke-linecap="round" stroke-dasharray="{{ $paymentOverview['ring_dash'] }} 94.25"/></svg>
                            <span class="relative text-[10px] font-bold text-ink">{{ $paymentOverview['collection_rate'] !== null ? number_format($paymentOverview['collection_rate'], 1).'%' : '—' }}</span>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10.5px] font-bold text-ink">Deposit Coverage on Active Bookings</p>
                            <p class="mt-0.5 text-[9.5px] leading-snug text-muted">
                                {{ number_format($paymentOverview['payments_count']) }} recorded deposit {{ \Illuminate\Support\Str::plural('payment', $paymentOverview['payments_count']) }} totalling LKR {{ number_format($paymentOverview['recorded_deposits'], 2) }}.
                                @if ($paymentOverview['expected_deposits'] > 0)
                                    LKR {{ number_format($paymentOverview['expected_deposits'], 2) }} expected on active bookings.
                                @endif
                            </p>
                        </div>
                    </div>
                    <p class="text-[9.5px] leading-snug text-muted">Deposits are recorded through the booking workflow. No live payment gateway or external reconciliation is connected.</p>
                @else
                    <p class="my-3 rounded-lg bg-bg-soft px-3 py-4 text-[10px] leading-relaxed text-muted">No recorded deposits or active booking deposit expectations exist for {{ $filters['period_label'] }} &middot; {{ $scopeLabel }}.</p>
                @endif
                <div class="mt-auto flex items-center justify-between gap-2 pt-3 text-[9px]">
                    <span class="font-semibold text-muted">Recorded payment ledger only</span>
                    <a href="{{ $paymentsUrl }}" class="inline-flex items-center gap-1 font-bold text-wine-dark transition hover:underline">View Payments <x-admin.icon name="external-link" :size="10" /></a>
                </div>
            </article>
        </div>
    </div>

    {{-- ====================== Category matrix ====================== --}}
    <section data-async-region="matrix" data-async-links data-async-loading class="mt-4 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Wedding category performance">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Wedding Category Performance</h2>
                <p class="mt-0.5 text-[10px] text-muted">Booking value, market share, active vendor supply and period growth across registered wedding service categories. Total active booking value in scope: <strong class="font-semibold text-ink">{{ $matrix['total_value_label'] }}</strong>.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <span class="text-[9px] font-semibold text-muted">{{ $matrix['count'] }} category {{ \Illuminate\Support\Str::plural('row', $matrix['count']) }} shown</span>
                <a href="{{ $exportUrl }}" data-async-sync="export-matrix" data-export-link class="inline-flex h-7 items-center gap-1.5 whitespace-nowrap rounded-md bg-[#f3e6e3] px-2.5 text-[9.5px] font-bold text-ink transition hover:bg-[#ecdcd9]"><x-admin.icon name="download" :size="12" /> Export Matrix CSV</a>
            </div>
        </div>

        <div class="mt-3 max-h-[420px] overflow-auto rounded-md">
            <table class="w-full min-w-[880px] border-collapse text-left">
                <thead>
                    <tr class="bg-bg-soft text-[8.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63]">
                        <th class="sticky top-0 z-10 bg-bg-soft px-3 py-2 font-bold">Wedding Category</th>
                        @foreach ([
                            'gmv' => ['label' => 'Booking Value', 'align' => 'text-right'],
                            'share' => ['label' => 'Market Share', 'align' => 'text-left'],
                            'vendors' => ['label' => 'Vendors', 'align' => 'text-center'],
                            'avg' => ['label' => 'Average Booking Value', 'align' => 'text-right'],
                            'fees' => ['label' => 'Platform Fees', 'align' => 'text-center'],
                            'growth' => ['label' => 'Period Growth', 'align' => 'text-right'],
                        ] as $sortKey => $meta)
                            <th class="sticky top-0 z-10 bg-bg-soft px-2 py-2 font-bold {{ $meta['align'] }}">
                                @if ($sortKey === 'growth' && ! $matrix['growth_available'])
                                    <span class="inline-flex items-center gap-1 uppercase tracking-[.1em]">{{ $meta['label'] }}</span>
                                @else
                                    <a href="{{ $matrix['sort_links'][$sortKey] }}" class="inline-flex items-center gap-1 uppercase tracking-[.1em] transition hover:text-wine" title="Sort by {{ $meta['label'] }}">
                                        {{ $meta['label'] }}
                                        @if ($filters['sort'] === $sortKey)
                                            <span aria-hidden="true">{{ $filters['dir'] === 'asc' ? '↑' : '↓' }}</span>
                                        @endif
                                    </a>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($matrix['rows'] as $row)
                        <tr class="transition-colors hover:bg-[#fffaf8]">
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg {{ $row['tile'] }}"><x-admin.icon :name="$row['icon']" :size="15" /></span>
                                    <div class="min-w-0">
                                        <p class="text-[11.5px] font-semibold leading-tight text-ink">{{ $row['name'] }}</p>
                                        <p class="mt-0.5 text-[9px] text-muted">{{ $row['description'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-2 py-2.5 text-right text-[11px] font-bold text-wine-dark">{{ $row['value_label'] ?? '—' }}</td>
                            <td class="px-3 py-2.5">
                                @if ($row['share_label'] !== null)
                                    <div class="flex items-center gap-2">
                                        <div class="h-[5px] w-[90px] overflow-hidden rounded-full bg-[#f6e8e6]"><div class="h-full rounded-full" style="width: {{ $row['share_bar'] }}%; background: {{ $row['bar'] }}"></div></div>
                                        <span class="text-[9.5px] font-bold text-ink">{{ $row['share_label'] }}</span>
                                    </div>
                                @else
                                    <span class="text-[10px] text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-2 py-2.5 text-center">
                                <span class="whitespace-nowrap rounded bg-[#f3e6e3] px-2 py-0.5 text-[9px] font-semibold text-ink">{{ number_format($row['vendors']) }} {{ $row['vendors'] === 1 ? 'vendor' : 'vendors' }}</span>
                            </td>
                            <td class="px-2 py-2.5 text-right text-[11px] font-semibold text-ink">{{ $row['avg_label'] ?? '—' }}</td>
                            <td class="px-2 py-2.5 text-center">
                                @if ($row['fees_label'] !== null)
                                    <span class="rounded-full bg-[#fdf0d6] px-2 py-0.5 text-[9px] font-bold text-[#735a22]">{{ $row['fees_label'] }}</span>
                                @else
                                    <span class="text-[10px] text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right text-[9.5px] font-bold {{ $row['growth'] !== null ? ($row['growth'] < 0 ? 'text-[#b3262f]' : 'text-[#2f7a4b]') : 'text-muted' }}">{{ $row['growth_label'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-[9px] text-muted">— indicates no recorded amount in this selection. Active vendors count approved storefronts in the central category registry. Period growth compares with the preceding equivalent period and appears only for bounded periods.</p>
    </section>

    {{-- ====================== Regional market ====================== --}}
    <section data-async-region="regions" data-async-links data-async-loading class="mt-5" aria-label="Regional wedding market">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Regional Wedding Market Overview</h2>
                    @if ($regions['selected_label'] !== null && $regions['clear_href'] !== null)
                        <a href="{{ $regions['clear_href'] }}"
                           class="inline-flex items-center gap-1 rounded-full bg-gold-bg px-2 py-0.5 text-[9px] font-bold text-gold-ink transition hover:bg-[#fbd78a]"
                           title="Remove district filter">
                            District: {{ $regions['selected_label'] }} <x-admin.icon name="x" :size="10" />
                        </a>
                    @endif
                </div>
                <p class="mt-0.5 text-[10px] text-muted">
                    @if ($regions['mode'] === 'district')
                        District breakdown inside {{ $filters['province_label'] }} by vendor base location. Select a district card to filter all Analytics sections.
                    @else
                        Booking value by province based on approved vendor locations. Select a province card to inspect its districts.
                    @endif
                    Showing {{ min($regions['initial_limit'], $regions['total_count']) }} of {{ $regions['total_count'] }} active {{ $regions['mode'] === 'district' ? \Illuminate\Support\Str::plural('district', $regions['total_count']) : \Illuminate\Support\Str::plural('region', $regions['total_count']) }} for {{ $filters['period_label'] }}.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-[9px] font-semibold text-[#735a22]">Coverage: {{ $regions['coverage']['district_count'] }} of {{ $regions['coverage']['total_districts'] }} districts represented by approved vendor locations ({{ number_format($regions['coverage']['approved_vendors']) }} approved {{ \Illuminate\Support\Str::plural('vendor', $regions['coverage']['approved_vendors']) }})</p>
                @if ($regions['has_more'])
                    <button type="button"
                            data-regions-toggle
                            data-label-expand="{{ $regions['mode'] === 'district' ? 'View All Districts ('.$regions['total_count'].')' : 'View All Regions ('.$regions['total_count'].')' }}"
                            data-label-collapse="Show Less"
                            aria-expanded="{{ $regions['default_expanded'] ? 'true' : 'false' }}"
                            aria-controls="regionGrid"
                            class="inline-flex h-7 items-center gap-1 rounded-md bg-[#f2ede5] px-2.5 text-[9.5px] font-bold text-wine-dark transition hover:bg-[#ebe4d9] focus:outline-none focus:ring-2 focus:ring-wine/30">
                        <span data-regions-toggle-label>{{ $regions['default_expanded'] ? 'Show Less' : ($regions['mode'] === 'district' ? 'View All Districts ('.$regions['total_count'].')' : 'View All Regions ('.$regions['total_count'].')') }}</span>
                    </button>
                @endif
            </div>
        </div>
        <div id="regionGrid" class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @forelse ($regions['cards'] as $r)
                @php
                    $isExtra = $loop->index >= $regions['initial_limit'];
                    $cardHidden = $isExtra && ! $regions['default_expanded'];
                    $cardClasses = 'block overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.12)] focus:outline-none focus:ring-2 focus:ring-wine/35'
                        .($r['is_selected'] ? ' ring-2 ring-wine' : '')
                        .($cardHidden ? ' hidden' : '');
                @endphp
                @if ($r['href'] !== null)
                    <a href="{{ $r['href'] }}"
                       data-region="{{ $r['key'] }}"
                       @if ($isExtra) data-region-extra @endif
                       @if ($r['is_selected']) aria-current="true" @endif
                       class="{{ $cardClasses }}">
                        <div class="relative h-[118px] overflow-hidden bg-gradient-to-br {{ $r['gradient'] }}">
                            <span class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/10 to-black/10"></span>
                            <span class="absolute left-2.5 top-2.5 rounded px-1.5 py-0.5 text-[7.5px] font-bold uppercase tracking-[.08em] {{ $r['tag_classes'] }}">{{ $r['tag'] }}</span>
                            <div class="absolute inset-x-3 bottom-2.5">
                                <p class="text-[8px] font-bold uppercase tracking-[.08em] text-[#fbd78a]">{{ $r['area'] }}</p>
                                <p class="text-[13px] font-semibold leading-tight text-white">{{ $r['name'] }}</p>
                            </div>
                        </div>
                        <div class="p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-serif text-[19px] font-semibold leading-none text-wine-dark">{{ $r['gmv_label'] }}</span>
                                <span class="rounded-full bg-[#f3e6e3] px-2 py-0.5 text-[8.5px] font-bold text-ink">{{ $r['bookings_label'] }}</span>
                            </div>
                            <p class="mt-2 min-h-[30px] text-[9.5px] leading-snug text-muted">{{ $r['description'] }}</p>
                            <div class="mt-2.5 flex items-center justify-between text-[9px]">
                                <span class="font-semibold text-muted">{{ $r['avg_label'] }}</span>
                                <span class="font-bold text-wine-dark">{{ number_format($r['share_pct'], 1) }}% share</span>
                            </div>
                        </div>
                    </a>
                @else
                    <article data-region="{{ $r['key'] }}"
                             @if ($isExtra) data-region-extra @endif
                             class="{{ $cardClasses }}">
                        <div class="relative h-[118px] overflow-hidden bg-gradient-to-br {{ $r['gradient'] }}">
                            <span class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/10 to-black/10"></span>
                            <span class="absolute left-2.5 top-2.5 rounded px-1.5 py-0.5 text-[7.5px] font-bold uppercase tracking-[.08em] {{ $r['tag_classes'] }}">{{ $r['tag'] }}</span>
                            <div class="absolute inset-x-3 bottom-2.5">
                                <p class="text-[8px] font-bold uppercase tracking-[.08em] text-[#fbd78a]">{{ $r['area'] }}</p>
                                <p class="text-[13px] font-semibold leading-tight text-white">{{ $r['name'] }}</p>
                            </div>
                        </div>
                        <div class="p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-serif text-[19px] font-semibold leading-none text-wine-dark">{{ $r['gmv_label'] }}</span>
                                <span class="rounded-full bg-[#f3e6e3] px-2 py-0.5 text-[8.5px] font-bold text-ink">{{ $r['bookings_label'] }}</span>
                            </div>
                            <p class="mt-2 min-h-[30px] text-[9.5px] leading-snug text-muted">{{ $r['description'] }}</p>
                            <div class="mt-2.5 flex items-center justify-between text-[9px]">
                                <span class="font-semibold text-muted">{{ $r['avg_label'] }}</span>
                                <span class="font-bold text-wine-dark">{{ number_format($r['share_pct'], 1) }}% share</span>
                            </div>
                        </div>
                    </article>
                @endif
            @empty
                <article class="col-span-full rounded-xl bg-white px-4 py-10 text-center text-[11.5px] text-muted shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                    No active bookings matched the selected period and province. Regional cards appear automatically once eligible bookings are recorded.
                </article>
            @endforelse
        </div>
        <p class="mt-2 text-[9px] text-muted">
            Regions are based on the vendor&rsquo;s stored base location, not the wedding venue (bookings do not store a venue district). Approved vendors with islandwide or untagged locations are excluded from district counts.
            @if ($regions['coverage']['has_unassigned'] && $filters['province'] === 'all')
                Bookings from those vendors appear in the separate untagged coverage card.
            @endif
        </p>
    </section>

    {{-- ====================== Journey + financial overview ====================== --}}
    <div data-async-region="bottom-row" data-async-loading class="mt-5 grid gap-4 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
        <section class="min-w-0 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Couple booking journey">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Couple Booking Journey</h2>
                <span class="text-[9px] font-semibold text-muted">{{ $funnel['period_label'] }} · {{ $scopeLabel }}</span>
            </div>
            <p class="mt-0.5 text-[10px] text-muted">{{ $funnel['subtitle'] }}</p>

            <ol class="mt-3 space-y-2.5">
                @foreach ($funnel['stages'] as $stage)
                    <li class="group" title="{{ $stage['label'] }}: {{ number_format($stage['count']) }} — {{ $stage['note'] }}">
                        <div class="flex items-center justify-between gap-3 text-[9.5px]">
                            <span class="flex min-w-0 items-center gap-2 font-semibold text-ink">
                                <i class="inline-flex size-4 shrink-0 items-center justify-center rounded-full bg-[#f3e6e3] text-[8px] font-bold not-italic text-muted">{{ $stage['number'] }}</i>
                                <span class="truncate">{{ $stage['label'] }}</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2">
                                @if ($stage['change_label'] !== null)
                                    <span class="font-medium {{ $stage['change_tone'] }}">{{ $stage['change_label'] }}</span>
                                @endif
                                <strong class="font-bold {{ $stage['number'] === 4 ? 'font-mono text-[#735a22]' : 'text-ink' }}">{{ $stage['value_label'] }}</strong>
                            </span>
                        </div>
                        <div class="mt-1 h-[6px] overflow-hidden rounded-full bg-[#f6e8e6]"><div class="h-full rounded-full {{ $stage['bar_class'] }} transition duration-300 group-hover:brightness-110" style="width: {{ $stage['bar_percent'] }}%"></div></div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-md bg-bg-soft px-2.5 py-1.5 text-[9px]">
                <span class="text-muted">{{ $funnel['bars_note'] }} {{ $funnel['drop_summary'] }}</span>
                <a href="{{ $bookingsUrl }}" class="font-bold text-wine-dark transition hover:underline">View Bookings Oversight</a>
            </div>
        </section>

        <section class="flex min-w-0 flex-col rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Payment and financial overview">
            <div class="flex items-start justify-between gap-2">
                <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Payment &amp; Financial Overview</h2>
                <i class="mt-1.5 size-2 rounded-full bg-[#3b7a52]" title="Derived from recorded platform tables"></i>
            </div>
            <p class="mt-0.5 text-[10px] text-muted">Recorded booking value, deposit collections and vendor payout snapshots &middot; {{ $financial['scope_label'] }}.</p>

            <ul class="mt-4 space-y-1.5">
                @foreach ($financial['items'] as $item)
                    <li class="flex w-full items-center gap-2.5 rounded-lg bg-bg-soft px-2.5 py-2">
                        <x-admin.icon :name="$item['icon']" :size="14" class="shrink-0 text-[#735a22]" />
                        <span class="min-w-0 flex-1">
                            <strong class="block text-[10px] font-bold leading-tight text-ink">{{ $item['title'] }}</strong>
                            <span class="block text-[9px] leading-snug text-muted">{{ $item['subtitle'] }}</span>
                        </span>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[8.5px] font-bold {{ $item['tone'] }}">{{ $item['value'] }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-auto grid grid-cols-2 gap-2.5 pt-5">
                <a href="{{ $exportUrl }}" data-async-sync="export-financial" data-export-link class="inline-flex h-9 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-[#f3e6e3] px-2 text-[10px] font-semibold text-ink transition hover:bg-[#ecdcd9]"><x-admin.icon name="download" :size="12" /> Export Matrix CSV</a>
                <a href="{{ $payoutsUrl }}" class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-2 text-[10px] font-semibold text-white transition hover:bg-wine hover:shadow-lg hover:shadow-wine/25"><x-admin.icon name="landmark" :size="12" /> View Payout Ledger</a>
            </div>
        </section>
    </div>

    {{-- ====================== Footer status bar ====================== --}}
    <footer data-async-region="analytics-footer" class="mt-4 flex flex-col gap-1.5 rounded-xl bg-white px-4 py-2.5 text-[9px] text-muted shadow-[0_1px_3px_rgba(92,19,46,.06)] md:flex-row md:items-center md:justify-between">
        <span class="flex items-center gap-2"><x-admin.icon name="shield" :size="12" class="text-[#735a22]" /> WeddingSphere Analytics &middot; Calculated from recorded platform tables on request</span>
        <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5 font-semibold">
            Filters: {{ $filters['period_label'] }} &middot; {{ $scopeLabel }}
            <i class="size-[3px] rounded-full bg-muted-2"></i>
            Generated: <strong class="font-bold text-wine">{{ $generated_at }} Colombo (UTC+05:30)</strong>
        </span>
    </footer>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-regions-toggle]');
        if (!btn) return;
        var section = btn.closest('[aria-label="Regional wedding market"]');
        if (!section) return;
        var expanded = btn.getAttribute('aria-expanded') === 'true';
        var next = !expanded;
        section.querySelectorAll('[data-region-extra]').forEach(function (card) {
            card.classList.toggle('hidden', !next);
        });
        btn.setAttribute('aria-expanded', String(next));
        var label = btn.querySelector('[data-regions-toggle-label]');
        if (label) {
            label.textContent = next ? btn.dataset.labelCollapse : btn.dataset.labelExpand;
        }
    });
})();
</script>
@endpush
