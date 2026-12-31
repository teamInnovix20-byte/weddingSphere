@extends('layouts.admin')

@section('title', 'Bookings Oversight - WeddingSphere Admin')

@section('content')
@php
    $tabs = [
        ['all', 'All Bookings', $tabCounts['all']],
        [\App\Models\Booking::STATUS_PENDING_APPROVAL, 'Pending Approval', $tabCounts[\App\Models\Booking::STATUS_PENDING_APPROVAL]],
        [\App\Models\Booking::STATUS_ACCEPTED, 'Awaiting Deposit', $tabCounts[\App\Models\Booking::STATUS_ACCEPTED]],
        [\App\Models\Booking::STATUS_DEPOSIT_PAID, 'Deposit Paid', $tabCounts[\App\Models\Booking::STATUS_DEPOSIT_PAID]],
        [\App\Models\Booking::STATUS_CONFIRMED, 'Confirmed', $tabCounts[\App\Models\Booking::STATUS_CONFIRMED]],
        ['rejected_cancelled', 'Rejected / Cancelled', $tabCounts['rejected_cancelled']],
        ['flagged', 'Flagged', $tabCounts['flagged']],
    ];

    $statusStyles = [
        'pending_approval' => 'bg-gold-bg text-gold-ink',
        'accepted' => 'bg-chip text-wine-dark',
        'deposit_paid' => 'bg-[#e4efe6] text-[#2f7544]',
        'confirmed' => 'bg-[#dceee2] text-[#1f5a2c]',
        'rejected' => 'bg-[#fde3e3] text-[#9c2b2e]',
        'cancelled' => 'bg-[#efeae8] text-muted',
    ];

    $exportQuery = array_filter([
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
        'tab' => $filters['tab'] !== 'all' ? $filters['tab'] : null,
        'category' => $filters['category'],
        'district' => $filters['district'],
        'payment' => $filters['payment'] !== 'all' ? $filters['payment'] : null,
        'window' => $filters['window'] !== 'all' ? $filters['window'] : null,
        'date_from' => $filters['date_from'] !== '' ? $filters['date_from'] : null,
        'date_to' => $filters['date_to'] !== '' ? $filters['date_to'] : null,
        'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
    ], fn ($value) => $value !== null && $value !== '');

    $hasActiveFilters = $filters['q'] !== ''
        || $filters['category'] !== null
        || $filters['district'] !== null
        || $filters['payment'] !== 'all'
        || $filters['window'] !== 'all'
        || $filters['date_from'] !== ''
        || $filters['date_to'] !== ''
        || $filters['sort'] !== 'newest';

    $today = \Illuminate\Support\Carbon::today();
@endphp

<div data-admin-async>
    {{-- ============ Page header ============ --}}
    <x-admin.page-header
        crumb="Bookings Oversight"
        title="Bookings Oversight"
        description="Monitor authoritative couple bookings, 20% deposit records, vendor calendar locks, and private Admin oversight flags across WeddingSphere.">
        <x-slot:badge>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#e4efe6] px-2.5 py-0.5 text-[9.5px] font-bold uppercase tracking-[.08em] text-[#2f7544]">
                <span class="size-1.5 rounded-full bg-[#2f7544]"></span> Live Database
            </span>
        </x-slot:badge>
        <a href="{{ route('admin.bookings.export', $exportQuery) }}"
           data-async-sync="export"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> Export CSV
        </a>
        <a href="{{ route('admin.bookings', ['tab' => 'flagged']) }}"
           data-async-link
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#fde3e3] px-3.5 text-[11.5px] font-semibold text-[#9c2b2e] transition hover:bg-[#f9cfcf]">
            <x-admin.icon name="shield-alert" :size="14" /> Flagged
            <span data-async-sync="flagged-badge" data-async-sync-text class="inline-flex min-w-[18px] items-center justify-center rounded-full bg-[#b3303f] px-1.5 py-px text-[9.5px] font-bold text-white">{{ $summary['flagged'] }}</span>
        </a>
        <a href="{{ route('admin.audit') }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            <x-admin.icon name="history" :size="14" /> Audit Ledger
        </a>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" data-async-flash class="mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" data-async-flash class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    <div data-async-region="date-alert">
        @if (! empty($dateRangeError))
            <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
                {{ $dateRangeError }}
            </div>
        @endif
    </div>

    {{-- ============ 4 Live Summary Cards ============ --}}
    <section data-async-region="kpis" class="mt-5 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Bookings summary">
        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Total Bookings</p>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="font-serif text-[36px] font-semibold leading-none text-wine-dark">{{ number_format($summary['total']) }}</span>
            </div>
            <p class="mt-2 text-[10px] text-muted">
                <strong class="font-semibold text-ink">+{{ number_format($summary['recent_7d']) }}</strong> last 7d &middot;
                {{ $summary['currency'] }} {{ number_format($summary['total_active_value'], 2) }} active value
            </p>
            <p class="mt-0.5 text-[9.5px] text-muted-2">Active value excludes rejected &amp; cancelled</p>
            <span class="absolute right-4 top-4 inline-flex size-9 items-center justify-center rounded-full bg-chip text-wine">
                <x-admin.icon name="calendar-check" :size="17" />
            </span>
        </article>

        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-3 right-0 h-11 w-28 rounded-tl-[70px] bg-[#e4ece6]"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Deposits Recorded</p>
            <div class="mt-2.5 flex items-baseline gap-1.5">
                <span class="text-[11px] font-semibold text-muted">{{ $summary['currency'] }}</span>
                <span class="font-serif text-[26px] font-semibold leading-none text-ink">{{ number_format($summary['deposits_recorded'], 2) }}</span>
            </div>
            <p class="mt-2 text-[10px] text-muted">
                <span class="font-semibold text-[#2f7544]">{{ number_format($summary['deposits_count']) }} paid</span> &middot;
                Balance {{ $summary['currency'] }} {{ number_format($summary['outstanding_balance'], 2) }}
            </p>
            @if ($summary['has_mixed_currencies'])
                <p class="mt-0.5 text-[9.5px] font-medium text-gold-ink">Totals include {{ $summary['currency'] }} records only</p>
            @endif
            <span class="absolute right-4 top-4 inline-flex size-9 items-center justify-center rounded-full bg-[#e4efe6] text-[#2f7544]">
                <x-admin.icon name="banknote" :size="17" />
            </span>
        </article>

        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-gold-bg/70"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Pending &amp; Awaiting Action</p>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="font-serif text-[36px] font-semibold leading-none text-[#735a22]">{{ number_format($summary['awaiting_action']) }}</span>
            </div>
            <p class="mt-2 text-[10px] text-muted">
                {{ number_format($summary['pending_approval']) }} pending approval &middot;
                {{ number_format($summary['awaiting_deposit']) }} awaiting deposit
            </p>
            <span class="absolute right-4 top-4 inline-flex size-9 items-center justify-center rounded-full bg-gold-bg text-gold-ink">
                <x-admin.icon name="clock" :size="17" />
            </span>
        </article>

        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-[#fdeaea]/70"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Confirmed &amp; Flagged</p>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="font-serif text-[36px] font-semibold leading-none text-ink">{{ number_format($summary['confirmed']) }}</span>
                <span class="text-[11px] font-semibold text-muted">confirmed</span>
            </div>
            <p class="mt-2 text-[10px]">
                @if ($summary['flagged'] > 0)
                    <span class="font-semibold text-[#9c2b2e]">{{ number_format($summary['flagged']) }} flagged for oversight</span>
                @else
                    <span class="text-muted">0 active oversight flags</span>
                @endif
            </p>
            <span class="absolute right-4 top-4 inline-flex size-9 items-center justify-center rounded-full {{ $summary['flagged'] > 0 ? 'bg-[#fde3e3] text-[#9c2b2e]' : 'bg-bg-soft text-wine' }}">
                <x-admin.icon name="{{ $summary['flagged'] > 0 ? 'triangle-alert' : 'badge-check' }}" :size="17" />
            </span>
        </article>
    </section>

    {{-- ============ Status Tabs ============ --}}
    <div data-async-region="tabs" data-async-links class="mt-5 flex gap-1 overflow-x-auto rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
         role="tablist" aria-label="Booking status">
        @foreach ($tabs as [$key, $label, $count])
            @php
                $isActive = $filters['tab'] === $key;
                $tabQuery = array_filter([
                    'tab' => $key !== 'all' ? $key : null,
                    'q' => $filters['q'] !== '' ? $filters['q'] : null,
                    'category' => $filters['category'],
                    'district' => $filters['district'],
                    'payment' => $filters['payment'] !== 'all' ? $filters['payment'] : null,
                    'window' => $filters['window'] !== 'all' ? $filters['window'] : null,
                    'date_from' => $filters['date_from'] !== '' ? $filters['date_from'] : null,
                    'date_to' => $filters['date_to'] !== '' ? $filters['date_to'] : null,
                    'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
                    'per_page' => $filters['per_page'] !== 15 ? $filters['per_page'] : null,
                ], fn ($value) => $value !== null && $value !== '');
                $isFlagTab = $key === 'flagged';
            @endphp
            <a href="{{ route('admin.bookings', $tabQuery) }}"
               role="tab"
               aria-selected="{{ $isActive ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-[11.5px] font-medium transition
                      {{ $isFlagTab && ! $isActive ? 'text-[#9c2b2e] hover:bg-[#fdeaea]' : 'text-[#4a3a3f] hover:bg-chip' }}
                      aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20 aria-selected:hover:bg-wine-dark">
                @if ($isFlagTab)
                    <span class="size-1.5 rounded-full bg-current"></span>
                @endif
                {{ $label }}
                <span class="rounded-full px-1.5 py-px text-[9.5px] font-bold
                             {{ $isFlagTab ? 'bg-[#fde3e3] text-[#9c2b2e] group-aria-selected:bg-white/20 group-aria-selected:text-white' : 'bg-chip text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink' }}">
                    {{ number_format($count) }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- ============ Search & Filter Bar ============ --}}
    <form method="GET" action="{{ route('admin.bookings') }}" data-async-form
          class="mt-4 space-y-2.5 rounded-xl bg-white p-3.5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
        <span data-async-region="tab-input" class="hidden">
            @if ($filters['tab'] !== 'all')
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
            @endif
        </span>

        <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
            <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10">
                <x-admin.icon name="search" :size="15" class="text-muted" />
                <input name="q" value="{{ $filters['q'] }}" type="search"
                       placeholder="Search booking reference, couple name/email, vendor, package, or venue..."
                       class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
            </label>

            <div class="grid gap-2 sm:grid-cols-2 lg:flex lg:items-center">
                <div class="relative lg:w-[172px]">
                    <select name="category" aria-label="Filter by category"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="">All Categories</option>
                        @foreach ($categories as $slug => $label)
                            <option value="{{ $slug }}" @selected($filters['category'] === $slug)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative lg:w-[158px]">
                    <select name="district" aria-label="Filter by district"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="">All 25 Districts</option>
                        @foreach ($districts as $key => $label)
                            <option value="{{ $key }}" @selected($filters['district'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative lg:w-[152px]">
                    <select name="payment" aria-label="Filter by payment status"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="all" @selected($filters['payment'] === 'all')>All Payments</option>
                        <option value="unpaid" @selected($filters['payment'] === 'unpaid')>Unpaid</option>
                        <option value="deposit_paid" @selected($filters['payment'] === 'deposit_paid')>Deposit Paid</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>
            </div>
        </div>

        <div class="grid gap-2 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-center">
            <div class="relative lg:w-[168px]">
                <select name="window" aria-label="Filter by ceremony window"
                        class="h-9 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    @foreach ($windowOptions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['window'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <label class="flex h-9 items-center gap-1.5 rounded-lg bg-[#f6f3ec] px-2.5 text-[11px] text-muted">
                <span class="shrink-0">From</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}"
                       aria-label="Event date from"
                       class="min-w-0 flex-1 border-0 bg-transparent text-[11px] text-ink outline-none">
            </label>

            <label class="flex h-9 items-center gap-1.5 rounded-lg bg-[#f6f3ec] px-2.5 text-[11px] text-muted">
                <span class="shrink-0">To</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}"
                       aria-label="Event date to"
                       class="min-w-0 flex-1 border-0 bg-transparent text-[11px] text-ink outline-none">
            </label>

            <div class="relative lg:w-[178px]">
                <select name="sort" aria-label="Sort bookings"
                        class="h-9 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    @foreach ($sortOptions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['sort'] === $key)>Sort: {{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <div class="relative lg:w-[112px]">
                <select name="per_page" aria-label="Rows per page"
                        class="h-9 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    @foreach ($perPageOptions as $size)
                        <option value="{{ $size }}" @selected($filters['per_page'] === $size)>Rows: {{ $size }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <div class="flex items-center gap-2 lg:ml-auto">
                <button type="submit"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-3.5 text-[11.5px] font-semibold text-white transition hover:bg-wine">
                    Apply
                </button>
                <span data-async-region="reset-slot">
                    @if ($hasActiveFilters || $filters['tab'] !== 'all')
                        <a href="{{ route('admin.bookings') }}" data-async-link data-async-reset
                           class="inline-flex h-9 items-center gap-1 rounded-lg bg-[#f2ede5] px-3 text-[11px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                            <x-admin.icon name="rotate" :size="12" class="text-muted" /> Reset
                        </a>
                    @endif
                </span>
            </div>
        </div>
    </form>

    {{-- ============ Bookings Table ============ --}}
    <section data-async-region="results" data-async-links class="mt-4 overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Bookings table">
        @if ($bookings->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto inline-flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                    <x-admin.icon name="calendar-check" :size="22" />
                </span>
                @if ($summary['total'] === 0)
                    <h2 class="mt-3 font-serif text-[20px] font-semibold text-wine-dark">No bookings submitted yet</h2>
                    <p class="mx-auto mt-1.5 max-w-[520px] text-[12px] leading-relaxed text-muted">
                        Authoritative bookings appear here automatically as soon as couples submit booking requests through the
                        booking workflow. No placeholder or demo rows are displayed.
                    </p>
                @else
                    <h2 class="mt-3 font-serif text-[20px] font-semibold text-wine-dark">No bookings match your filters</h2>
                    <p class="mx-auto mt-1.5 max-w-[460px] text-[12px] leading-relaxed text-muted">
                        Try clearing your search query, switching status tabs, or broadening the ceremony date range.
                    </p>
                    <a href="{{ route('admin.bookings') }}" data-async-reset
                       class="mt-4 inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
                        <x-admin.icon name="rotate" :size="13" /> Clear All Filters
                    </a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1100px] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-line/70 bg-[#faf6f3] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                            <th class="px-4 py-3">Booking Ref &amp; Status</th>
                            <th class="px-3 py-3">Couple &amp; Event</th>
                            <th class="px-3 py-3">Vendor / Business</th>
                            <th class="px-3 py-3">Category &amp; Package</th>
                            <th class="px-3 py-3">Value &amp; Deposit</th>
                            <th class="px-3 py-3">Schedule &amp; Lock</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60 text-[11.5px]">
                        @foreach ($bookings as $booking)
                            @php
                                $oversight = $oversightsByBooking->get($booking->id);
                                $isFlagged = $oversight?->is_flagged === true;
                                $meta = $booking->statusMeta();
                                $statusCls = $statusStyles[$booking->status] ?? 'bg-chip text-muted';
                                $addonCount = is_array($booking->addons) ? count($booking->addons) : 0;
                                $totalAmount = (float) $booking->total_amount;
                                $depositPaid = $booking->payment_status === \App\Models\Booking::PAYMENT_DEPOSIT_PAID;
                                $progressPct = ($depositPaid && $totalAmount > 0)
                                    ? min(100, (int) round(((float) $booking->deposit_amount / $totalAmount) * 100))
                                    : 0;
                                $eventDate = $booking->event_date;
                                $lockKey = $eventDate ? ($booking->vendor_id.'|'.$eventDate->toDateString()) : null;
                                $isDateLocked = $lockKey !== null && isset($lockedDateKeys[$lockKey]);
                                $daysUntil = $eventDate ? (int) $today->diffInDays($eventDate->copy()->startOfDay(), false) : null;
                                $vendorLocKey = $booking->vendor?->location ? strtolower(trim($booking->vendor->location)) : '';
                                $vendorDistrict = $vendorLocKey !== '' ? ($districts[$vendorLocKey] ?? ucwords(str_replace('-', ' ', $vendorLocKey))) : null;
                            @endphp
                            <tr class="align-top transition hover:bg-[#fcf9f7] {{ $isFlagged ? 'bg-[#fff7f7]/70' : '' }}">
                                {{-- Ref & Status --}}
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('admin.bookings.show', $booking) }}"
                                       class="font-mono text-[11.5px] font-bold text-wine-dark hover:underline">
                                        {{ $booking->reference_code }}
                                    </a>
                                    <p class="mt-0.5 text-[10px] text-muted">
                                        Logged {{ $booking->created_at?->format('M j, Y') ?? '—' }}
                                    </p>
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[9.5px] font-bold {{ $statusCls }}">
                                            {{ $meta['label'] }}
                                        </span>
                                        @if ($isFlagged)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-[#fde3e3] px-2 py-0.5 text-[9.5px] font-bold text-[#9c2b2e]">
                                                <x-admin.icon name="triangle-alert" :size="10" /> Flagged
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Couple & Event --}}
                                <td class="px-3 py-3.5">
                                    <p class="font-semibold text-ink">{{ $booking->customer_name }}</p>
                                    <p class="text-[10.5px] text-muted">{{ $booking->customer_email }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[10.5px] text-muted">
                                        <span class="inline-flex items-center gap-1">
                                            <x-admin.icon name="calendar" :size="11" /> {{ $eventDate?->format('M j, Y') ?? 'TBD' }}
                                        </span>
                                        <span class="truncate max-w-[180px]" title="{{ $booking->venue_name }}">&middot; {{ $booking->venue_name }}</span>
                                    </p>
                                    <p class="mt-0.5 text-[10px] text-wine-dark/80">{{ $booking->event_name }}</p>
                                </td>

                                {{-- Vendor --}}
                                <td class="px-3 py-3.5">
                                    <p class="font-semibold text-ink">{{ $booking->vendor_name_snapshot }}</p>
                                    @if ($vendorDistrict)
                                        <p class="mt-0.5 inline-flex items-center gap-1 text-[10.5px] text-muted">
                                            <x-admin.icon name="map-pin" :size="11" /> {{ $vendorDistrict }}
                                        </p>
                                    @endif
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                        @if ($booking->vendor && ($publicVisibilityByVendor[$booking->vendor->id] ?? false))
                                            <span class="inline-flex items-center rounded bg-[#e4efe6] px-1.5 py-0.5 text-[9.5px] font-semibold text-[#2f7544]">Public Vendor</span>
                                        @elseif ($booking->vendor)
                                            <span class="inline-flex items-center rounded bg-chip px-1.5 py-0.5 text-[9.5px] font-semibold text-muted">{{ ucfirst($booking->vendor->verification_status ?? 'unverified') }}</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Category & Package --}}
                                <td class="px-3 py-3.5">
                                    <p class="text-[10.5px] font-semibold text-wine-dark">{{ $booking->vendor_category_snapshot }}</p>
                                    <p class="mt-0.5 font-medium text-ink">{{ $booking->package_name_snapshot }}</p>
                                    <p class="mt-0.5 text-[10px] text-muted">
                                        @if ($addonCount > 0)
                                            {{ $addonCount }} add-on{{ $addonCount === 1 ? '' : 's' }} selected
                                        @else
                                            No add-ons
                                        @endif
                                    </p>
                                </td>

                                {{-- Value & Deposit Progress --}}
                                <td class="px-3 py-3.5">
                                    <p class="font-semibold text-ink">{{ $booking->currency ?: 'LKR' }} {{ number_format($totalAmount, 2) }}</p>
                                    <div class="mt-1.5 h-1.5 w-36 overflow-hidden rounded-full bg-[#efe7e2]">
                                        <div class="h-full rounded-full {{ $depositPaid ? 'bg-[#2f7544]' : 'bg-gold-ink/40' }}"
                                             style="width: {{ $progressPct }}%"></div>
                                    </div>
                                    <div class="mt-1 space-y-0.5 text-[10px]">
                                        @if ($depositPaid)
                                            <p class="font-semibold text-[#2f7544]">
                                                Deposit recorded: {{ number_format((float) $booking->deposit_amount, 2) }} ({{ $progressPct }}%)
                                            </p>
                                            <p class="text-muted">Balance: {{ number_format((float) $booking->balance_amount, 2) }}</p>
                                        @else
                                            <p class="text-muted">Unpaid &middot; 20% Deposit: {{ number_format((float) $booking->deposit_amount, 2) }}</p>
                                            <p class="text-muted">Balance: {{ number_format((float) $booking->balance_amount, 2) }}</p>
                                        @endif
                                    </div>
                                </td>

                                {{-- Schedule & Calendar Lock --}}
                                <td class="px-3 py-3.5">
                                    @if ($daysUntil === null)
                                        <p class="text-[10.5px] text-muted">Date not set</p>
                                    @elseif ($daysUntil === 0)
                                        <p class="inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine-dark">
                                            <x-admin.icon name="timer" :size="12" /> Event today
                                        </p>
                                    @elseif ($daysUntil > 0)
                                        <p class="inline-flex items-center gap-1 text-[10.5px] font-medium text-ink">
                                            <x-admin.icon name="calendar-clock" :size="12" class="text-muted" /> In {{ $daysUntil }} day{{ $daysUntil === 1 ? '' : 's' }}
                                        </p>
                                    @else
                                        <p class="text-[10.5px] text-muted">{{ abs($daysUntil) }} day{{ abs($daysUntil) === 1 ? '' : 's' }} ago</p>
                                    @endif

                                    <div class="mt-1.5">
                                        @if ($isDateLocked)
                                            <span class="inline-flex items-center gap-1 rounded bg-[#e4efe6] px-1.5 py-0.5 text-[9.5px] font-semibold text-[#2f7544]">
                                                <x-admin.icon name="lock" :size="10" /> Date Locked
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded bg-chip px-1.5 py-0.5 text-[9.5px] font-medium text-muted">
                                                Date Unlocked
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Actions --}}
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-nowrap items-center justify-end gap-1.5 whitespace-nowrap">
                                        <a href="{{ route('admin.bookings.show', $booking) }}"
                                           class="inline-flex h-8 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg bg-wine-dark px-3 text-[11px] font-semibold text-white transition hover:bg-wine">
                                            <x-admin.icon name="eye" :size="12" /> Inspect
                                        </a>
                                        @if ($booking->depositPayment)
                                            <a href="{{ route('admin.bookings.invoice', $booking) }}"
                                               target="_blank" rel="noopener"
                                               class="inline-flex h-8 shrink-0 items-center gap-1 whitespace-nowrap rounded-lg bg-[#f2ede5] px-2.5 text-[11px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                                                <x-admin.icon name="receipt" :size="12" class="text-muted" /> Invoice
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <div class="flex flex-col gap-3 border-t border-line/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] text-muted">
                    Showing <strong class="font-semibold text-ink">{{ $bookings->firstItem() }}</strong>&ndash;<strong class="font-semibold text-ink">{{ $bookings->lastItem() }}</strong>
                    of <strong class="font-semibold text-ink">{{ number_format($bookings->total()) }}</strong> booking{{ $bookings->total() === 1 ? '' : 's' }}
                </p>
                <div class="text-[11.5px]">
                    {{ $bookings->links('vendor.pagination.ws') }}
                </div>
            </div>
        @endif
    </section>

    {{-- ============ Accurate Workflow Reference Card ============ --}}
    <section class="mt-5" aria-label="Booking workflow reference">
        <article class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 font-serif text-[16px] font-semibold text-wine-dark">
                    <x-admin.icon name="shield-check" :size="16" class="text-wine" />
                    Current Booking &amp; Deposit Workflow
                </h2>
                <span class="rounded-full bg-[#e4efe6] px-2 py-0.5 text-[9px] font-bold uppercase tracking-[.06em] text-[#2f7544]">Core Flow</span>
            </div>
            <p class="mt-1.5 text-[11.5px] leading-relaxed text-muted">
                Payment gateway integration, automated escrow holding, refunds, and milestone payouts are not active yet.
                Each booking records a single 20% deposit confirmation locally with the remaining 80% tracked as outstanding balance.
                Oversight flags and internal notes remain private to Administration, and Admins may cancel only unpaid bookings in Pending Approval or Accepted status.
            </p>
            <div class="mt-3 grid gap-2 sm:grid-cols-4">
                <div class="rounded-lg bg-field p-2.5 ring-1 ring-line/60">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted-2">Step 1</p>
                    <p class="mt-0.5 text-[11px] font-semibold text-ink">Request</p>
                    <p class="text-[10px] text-muted">Pending Approval</p>
                </div>
                <div class="rounded-lg bg-field p-2.5 ring-1 ring-line/60">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted-2">Step 2</p>
                    <p class="mt-0.5 text-[11px] font-semibold text-ink">Accept</p>
                    <p class="text-[10px] text-muted">Unlocks 20% Deposit</p>
                </div>
                <div class="rounded-lg bg-field p-2.5 ring-1 ring-line/60">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted-2">Step 3</p>
                    <p class="mt-0.5 text-[11px] font-semibold text-ink">Deposit</p>
                    <p class="text-[10px] text-muted">Local Demo Record</p>
                </div>
                <div class="rounded-lg bg-field p-2.5 ring-1 ring-line/60">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted-2">Step 4</p>
                    <p class="mt-0.5 text-[11px] font-semibold text-ink">Confirm</p>
                    <p class="text-[10px] text-muted">Date Locked</p>
                </div>
            </div>
        </article>
    </section>
</div>
@endsection
