@extends('layouts.admin')

@section('title', 'Payment Management - WeddingSphere Admin')

@section('content')
@php
    $tabs = [
        ['all', 'All Payments', $tabCounts['all']],
        ['bank_transfer', 'Bank Transfer', $tabCounts['bank_transfer']],
        ['card_demo', 'Card (Demo)', $tabCounts['card_demo']],
        ['qr_demo', 'QR (Demo)', $tabCounts['qr_demo']],
        ['flagged', 'Flagged', $tabCounts['flagged']],
    ];

    $bookingTone = [
        'gold' => 'bg-gold-bg text-gold-ink',
        'wine' => 'bg-chip text-wine-dark',
        'green' => 'bg-[#e4efe6] text-[#2f7544]',
        'red' => 'bg-[#fde3e3] text-[#b3303f]',
        'gray' => 'bg-bg-soft text-muted',
    ];
@endphp

<div data-admin-async>

    {{-- ============ Page header ============ --}}
    <x-admin.page-header
        crumb="Payment Management"
        title="Payment Management"
        description="Monitor recorded booking deposit payments, payment methods, invoices, and flagged bookings. No live payment gateway is connected.">
        <x-slot:badge>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-bg px-2.5 py-0.5 text-[10px] font-bold text-gold-ink">
                <span class="size-1.5 rounded-full bg-[#b37b16]"></span> No Live Gateway
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.payments.export', $exportQuery) }}"
           data-export-link
           data-async-sync="export"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> Export Ledger CSV
        </a>
        <a href="{{ route('admin.invoices-payouts') }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            <x-admin.icon name="receipt" :size="14" /> Tax Invoices &amp; Payouts
        </a>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" data-async-flash class="mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    <div data-async-region="date-alert">
        @if (! empty($dateRangeError))
            <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
                {{ $dateRangeError }}
            </div>
        @endif
    </div>

    {{-- ============ 4 Dynamic KPI Cards ============ --}}
    <section data-async-region="kpis" class="mt-5 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Payment summary">
        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Total Recorded Deposits</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[30px] font-semibold leading-none text-wine-dark">LKR {{ number_format($kpis['total_amount'], 2) }}</span>
            </div>
            <p class="mt-2.5 text-[10px] text-muted">
                {{ number_format($kpis['total_count']) }} {{ $kpis['total_count'] === 1 ? 'recorded payment' : 'recorded payments' }}
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-chip text-wine">
                <x-admin.icon name="landmark" :size="16" />
            </span>
        </article>

        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-3 right-0 h-11 w-28 rounded-tl-[70px] bg-[#e4ece6]"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Recorded This Month</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[30px] font-semibold leading-none text-ink">LKR {{ number_format($kpis['month_amount'], 2) }}</span>
            </div>
            <p class="mt-2.5 text-[10px] text-muted">
                {{ number_format($kpis['month_count']) }} in {{ now()->format('F Y') }}
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#e4efe6] text-[#2f7544]">
                <x-admin.icon name="banknote" :size="16" />
            </span>
        </article>

        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-gold-bg/70"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Awaiting Deposit</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[30px] font-semibold leading-none text-ink">{{ number_format($kpis['awaiting_count']) }}</span>
            </div>
            <p class="mt-2.5 text-[10px] text-muted">
                Expected: LKR {{ number_format($kpis['awaiting_expected'], 2) }} (accepted unpaid)
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-gold-bg text-gold-ink">
                <x-admin.icon name="clock" :size="16" />
            </span>
        </article>

        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-[#fde3e3]/55"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Flagged Payment Bookings</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[30px] font-semibold leading-none text-[#b3303f]">{{ number_format($kpis['flagged_count']) }}</span>
            </div>
            <p class="mt-2.5 text-[10px] text-muted">
                Payments linked to flagged bookings
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#fde3e3] text-[#b3303f]">
                <x-admin.icon name="shield-alert" :size="16" />
            </span>
        </article>
    </section>

    {{-- ============ Classification Tabs ============ --}}
    <div data-async-region="tabs" data-async-links
         class="mt-5 flex gap-1.5 overflow-x-auto rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
         role="tablist" aria-label="Payment method filter">
        @foreach ($tabs as [$key, $label, $count])
            @php
                $tabQuery = array_filter([
                    'q' => $filters['q'] !== '' ? $filters['q'] : null,
                    'booking_status' => $filters['booking_status'] !== 'all' ? $filters['booking_status'] : null,
                    'date_from' => $filters['date_from'] !== '' ? $filters['date_from'] : null,
                    'date_to' => $filters['date_to'] !== '' ? $filters['date_to'] : null,
                    'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
                    'per_page' => $filters['per_page'] !== 15 ? $filters['per_page'] : null,
                    'tab' => $key !== 'all' ? $key : null,
                ], static fn ($v) => $v !== null && $v !== '');
            @endphp
            <a href="{{ route('admin.payments', $tabQuery) }}"
               role="tab"
               data-tab="{{ $key }}"
               aria-selected="{{ $filters['tab'] === $key ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-[11.5px] font-medium text-[#4a3a3f] transition hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20">
                @if ($key === 'flagged')
                    <span class="size-1.5 rounded-full bg-[#b3303f] group-aria-selected:bg-[#fde3e3]"></span>
                @endif
                {{ $label }}
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    {{-- ============ Search + Filter Form ============ --}}
    <form id="paymentFilters" method="GET" action="{{ route('admin.payments') }}" data-async-form data-async-autosubmit
          class="mt-4 flex flex-col gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
        <span data-async-region="tab-input" class="hidden">
            @if ($filters['tab'] !== 'all')
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
            @endif
        </span>

        <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
            <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10">
                <x-admin.icon name="search" :size="15" class="text-muted" />
                <input id="paymentSearch" name="q" value="{{ $filters['q'] }}" type="search" data-async-debounce="400"
                       placeholder="Search transaction ref, invoice #, booking ref, couple, payer email, or vendor..."
                       class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
            </label>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                <div class="relative sm:w-[162px]">
                    <select id="payMethod" name="method" aria-label="Filter by payment method"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="all" @selected($filters['method'] === 'all')>All Methods</option>
                        @foreach ($methods as $mKey => $mMeta)
                            <option value="{{ $mKey }}" @selected($filters['method'] === $mKey)>{{ $mMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative sm:w-[168px]">
                    <select id="payBookingStatus" name="booking_status" aria-label="Filter by booking status"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="all" @selected($filters['booking_status'] === 'all')>All Booking Statuses</option>
                        @foreach ($bookingStatusOptions as $bsKey => $bsLabel)
                            <option value="{{ $bsKey }}" @selected($filters['booking_status'] === $bsKey)>{{ $bsLabel }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative sm:w-[152px]">
                    <select id="paySort" name="sort" aria-label="Sort payments"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        @foreach ($sortOptions as $sVal => $sLabel)
                            <option value="{{ $sVal }}" @selected($filters['sort'] === $sVal)>{{ $sLabel }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="list-filter" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative sm:w-[86px]">
                    <select id="payPerPage" name="per_page" aria-label="Rows per page"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-7 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        @foreach ($perPageOptions as $size)
                            <option value="{{ $size }}" @selected($filters['per_page'] === $size)>{{ $size }}/pg</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="12" class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-muted" />
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line/50 pt-2">
            <div class="flex flex-wrap items-center gap-2 text-[11px] text-muted">
                <label class="inline-flex items-center gap-1.5">
                    <span>From</span>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}"
                           class="h-8 rounded-lg bg-[#f6f3ec] px-2.5 text-[11px] text-ink outline-none focus:ring-[3px] focus:ring-wine/15">
                </label>
                <label class="inline-flex items-center gap-1.5">
                    <span>To</span>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}"
                           class="h-8 rounded-lg bg-[#f6f3ec] px-2.5 text-[11px] text-ink outline-none focus:ring-[3px] focus:ring-wine/15">
                </label>
                <a href="{{ route('admin.payments') }}" data-async-link data-async-reset
                   class="inline-flex h-8 items-center gap-1 rounded-lg bg-[#f2ede5] px-2.5 text-[11px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                    <x-admin.icon name="rotate" :size="12" class="text-muted" /> Reset Filters
                </a>
            </div>
            <p class="text-[10px] text-muted">
                Single 20% deposit records per booking &middot; No automated gateway settlement
            </p>
        </div>
        <button type="submit" class="sr-only">Apply filters</button>
    </form>

    {{-- ============ Payments Ledger Table ============ --}}
    <section data-async-region="results" data-async-links
             class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]"
             aria-label="Recorded booking payments">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
            <p class="text-[11px] font-semibold text-ink">
                {{ number_format($payments->total()) }} {{ $payments->total() === 1 ? 'recorded payment' : 'recorded payments' }}
                @if ($hasActiveFilters)
                    <span class="font-normal text-muted">matching current filters</span>
                @endif
            </p>
            <p class="text-[10px] text-muted">Source: Authoritative booking deposits</p>
        </div>

        <div class="overflow-x-auto bg-white">
            <table class="w-full min-w-[1080px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-line/70 bg-bg-soft/60 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63]">
                        <th class="px-4 py-3">Transaction Ref &amp; Date</th>
                        <th class="px-3 py-3">Booking Ref &amp; Couple</th>
                        <th class="px-3 py-3">Vendor</th>
                        <th class="px-3 py-3">Payment Method</th>
                        <th class="px-3 py-3 text-right">Deposit Recorded</th>
                        <th class="px-3 py-3 text-right">Total / Balance</th>
                        <th class="px-3 py-3">Status / Flag</th>
                        <th class="px-3 py-3">Invoice Ref</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/70">
                    @forelse ($payments as $payment)
                        @php
                            $booking = $payment->booking;
                            $isFlagged = $flaggedOversights->has($payment->booking_id);
                            $statusMeta = $booking !== null
                                ? (\App\Models\Booking::STATUS_META[$booking->status] ?? ['label' => ucfirst(str_replace('_', ' ', (string) $booking->status)), 'tone' => 'gray'])
                                : ['label' => 'Unknown', 'tone' => 'gray'];
                        @endphp
                        <tr class="transition-colors hover:bg-[#fffaf8] {{ $isFlagged ? 'bg-[#fff7f7]' : '' }}">
                            <td class="px-4 py-3.5 align-top">
                                <a href="{{ route('admin.payments.show', $payment->transaction_reference) }}"
                                   class="font-mono text-[11.5px] font-bold text-wine-dark hover:text-wine">
                                    {{ $payment->transaction_reference }}
                                </a>
                                <p class="mt-0.5 text-[10px] text-muted">
                                    {{ $payment->paid_at?->timezone('Asia/Colombo')->format('M j, Y · g:i A') ?? '—' }}
                                </p>
                                @if ($payment->payer_reference)
                                    <p class="mt-0.5 font-mono text-[9.5px] text-muted-2">Ref: {{ $payment->payer_reference }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                @if ($booking)
                                    <a href="{{ route('admin.bookings.show', $booking->reference_code) }}"
                                       class="font-mono text-[11px] font-semibold text-ink hover:text-wine">
                                        {{ $booking->reference_code }}
                                    </a>
                                    <p class="mt-0.5 text-[11px] text-ink">{{ $booking->customer_name }}</p>
                                    <p class="mt-0.5 text-[9.5px] text-muted">{{ $payment->payer_email }}</p>
                                @else
                                    <span class="text-[11px] text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                <p class="text-[11.5px] font-semibold text-ink">{{ $booking?->vendor_name_snapshot ?: '—' }}</p>
                                <p class="mt-0.5 text-[10px] text-muted">{{ $booking?->vendor_category_snapshot ?: '' }}</p>
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                <span class="inline-flex items-center rounded-full bg-bg-soft px-2.5 py-0.5 text-[9.5px] font-semibold text-[#4a3a3f]">
                                    {{ $payment->methodLabel() }}
                                </span>
                                <p class="mt-1 text-[9.5px] text-muted">{{ $payment->statusLabel() }}</p>
                            </td>
                            <td class="px-3 py-3.5 text-right align-top">
                                <p class="font-semibold text-ink">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</p>
                                <p class="mt-0.5 text-[9.5px] text-muted">20% deposit</p>
                            </td>
                            <td class="px-3 py-3.5 text-right align-top text-[10.5px]">
                                @if ($booking)
                                    <p class="font-medium text-ink">{{ $booking->currency }} {{ number_format((float) $booking->total_amount, 2) }}</p>
                                    <p class="mt-0.5 text-muted">Bal: {{ number_format((float) $booking->balance_amount, 2) }}</p>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[9.5px] font-bold {{ $bookingTone[$statusMeta['tone']] ?? $bookingTone['gray'] }}">
                                    {{ $statusMeta['label'] }}
                                </span>
                                @if ($isFlagged)
                                    <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-[#fde3e3] px-2 py-0.5 text-[9px] font-bold text-[#b3303f]">
                                        <x-admin.icon name="shield-alert" :size="10" /> Flagged
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                <span class="font-mono text-[10.5px] font-semibold text-[#4a3a3f]">{{ $payment->invoice_number }}</span>
                                <p class="mt-0.5 text-[9px] text-muted">Deposit receipt</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right align-top">
                                <a href="{{ route('admin.payments.show', $payment->transaction_reference) }}"
                                   class="inline-flex h-7 shrink-0 items-center whitespace-nowrap rounded-md bg-wine-dark px-3 text-[10px] font-semibold text-white transition hover:bg-wine">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-16 text-center">
                                <span class="mx-auto inline-flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                                    <x-admin.icon name="landmark" :size="20" />
                                </span>
                                <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">
                                    {{ $hasActiveFilters ? 'No payments match your filters' : 'No recorded booking payments yet' }}
                                </h3>
                                <p class="mx-auto mt-1 max-w-[460px] text-[12px] text-muted">
                                    {{ $hasActiveFilters
                                        ? 'Try clearing your search term, switching tabs, or resetting the date range.'
                                        : 'Recorded booking deposit payments appear here automatically once couples record deposits on accepted bookings.' }}
                                </p>
                                @if ($hasActiveFilters)
                                    <a href="{{ route('admin.payments') }}" data-async-reset
                                       class="mt-4 inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                                        <x-admin.icon name="rotate" :size="13" /> Reset Filters
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer + pagination --}}
        <div class="flex flex-col gap-3 px-4 py-4 text-[10.5px] text-muted lg:flex-row lg:items-center lg:justify-between">
            <span class="font-semibold">
                @if ($payments->total() > 0)
                    Showing {{ $payments->firstItem() }}&ndash;{{ $payments->lastItem() }} of {{ number_format($payments->total()) }} payments
                @else
                    Showing 0 of 0 payments
                @endif
            </span>
            @if ($payments->lastPage() > 1)
                <nav aria-label="Pagination" class="flex flex-wrap items-center gap-1">
                    @if ($payments->onFirstPage())
                        <span class="inline-flex h-7 items-center rounded-md px-2 text-muted-2">&laquo;</span>
                    @else
                        <a href="{{ $payments->previousPageUrl() }}" class="inline-flex h-7 items-center rounded-md bg-white px-2.5 text-ink ring-1 ring-line/60 hover:bg-chip">&laquo;</a>
                    @endif
                    @foreach ($payments->getUrlRange(max(1, $payments->currentPage() - 2), min($payments->lastPage(), $payments->currentPage() + 2)) as $pageNum => $pageUrl)
                        @if ($pageNum === $payments->currentPage())
                            <span aria-current="page" class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-md bg-wine-dark px-2 font-bold text-white">{{ $pageNum }}</span>
                        @else
                            <a href="{{ $pageUrl }}" class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-md bg-white px-2 text-ink ring-1 ring-line/60 hover:bg-chip">{{ $pageNum }}</a>
                        @endif
                    @endforeach
                    @if ($payments->hasMorePages())
                        <a href="{{ $payments->nextPageUrl() }}" class="inline-flex h-7 items-center rounded-md bg-white px-2.5 text-ink ring-1 ring-line/60 hover:bg-chip">&raquo;</a>
                    @else
                        <span class="inline-flex h-7 items-center rounded-md px-2 text-muted-2">&raquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>

    {{-- ============ Compact Honest Payment Method Breakdown ============ --}}
    <section class="mt-5 rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Payment method summary">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Recorded Payment Methods &amp; Gateway Notice</h2>
                <p class="mt-0.5 text-[11px] text-muted">
                    No live payment gateway is connected. Bank transfer entries store references locally, and card/QR entries are simulated demo confirmations with no card details stored.
                </p>
            </div>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            @foreach ($methodSummary as $method)
                <div class="rounded-xl bg-bg-soft/70 p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11.5px] font-semibold text-ink">{{ $method['label'] }}</p>
                        <span class="rounded-full bg-white px-2 py-0.5 text-[9px] font-bold uppercase tracking-[.04em] text-muted">{{ $method['tag'] }}</span>
                    </div>
                    <p class="mt-2 font-serif text-[22px] font-semibold leading-none text-wine-dark">
                        LKR {{ number_format($method['amount'], 2) }}
                    </p>
                    <p class="mt-1 text-[10px] text-muted">
                        {{ number_format($method['count']) }} {{ $method['count'] === 1 ? 'record' : 'records' }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
