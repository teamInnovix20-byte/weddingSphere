@extends('layouts.admin')

@section('title', 'Tax Invoices & Payouts - WeddingSphere Admin')

@section('content')
@php
    $isInvoices = $activeTab === 'invoices';

    $invoiceStatusBadges = [
        'paid' => ['label' => 'Paid', 'cls' => 'bg-[#e4efe6] text-[#2f7544]'],
        'due' => ['label' => 'Due', 'cls' => 'bg-gold-bg text-gold-ink'],
        'void' => ['label' => 'Void', 'cls' => 'bg-[#fde3e3] text-[#b3303f]'],
        'draft' => ['label' => 'Draft', 'cls' => 'bg-chip text-muted'],
    ];

    $payoutStatusBadges = [
        'settled' => ['label' => 'Settled', 'cls' => 'bg-[#e4efe6] text-[#2f7544]'],
        'processing' => ['label' => 'Processing', 'cls' => 'bg-gold-bg text-gold-ink'],
    ];

    $currentExportUrl = $isInvoices
        ? route('admin.invoices-payouts.invoices.export', $invoiceExportQuery)
        : route('admin.invoices-payouts.payouts.export', $payoutExportQuery);
@endphp

<div data-admin-async>

    {{-- ============ Page header ============ --}}
    <x-admin.page-header
        crumb="Commerce & Transactions / Tax Invoices & Payouts"
        title="Tax Invoices & Payouts"
        description="Monitor account VAT invoices and vendor payout settlement records separately. WeddingSphere does not execute automated bank transfers or statutory tax filings.">
        <a href="{{ $currentExportUrl }}"
           data-export-link
           data-async-sync="export"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" />
            <span data-async-sync="export-label" data-async-sync-text>{{ $isInvoices ? 'Export Invoices CSV' : 'Export Payouts CSV' }}</span>
        </a>
        <a href="{{ route('admin.payments') }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            <x-admin.icon name="landmark" :size="14" /> Payment Management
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

    {{-- ============ Top-Level Internal Tabs ============ --}}
    <div data-async-region="tabs" data-async-links
         class="mt-5 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)]"
         role="tablist" aria-label="Tax invoices and vendor payouts sections">
        <div class="flex gap-1.5 overflow-x-auto">
            <a href="{{ route('admin.invoices-payouts', ['tab' => 'invoices']) }}"
               role="tab"
               data-tab="invoices"
               aria-selected="{{ $isInvoices ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 text-[12px] font-medium text-[#4a3a3f] transition hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20">
                <x-admin.icon name="receipt" :size="14" />
                Tax Invoices
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $invoiceTotalCount }}</span>
            </a>
            <a href="{{ route('admin.invoices-payouts', ['tab' => 'payouts']) }}"
               role="tab"
               data-tab="payouts"
               aria-selected="{{ ! $isInvoices ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 text-[12px] font-medium text-[#4a3a3f] transition hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20">
                <x-admin.icon name="wallet" :size="14" />
                Vendor Payouts
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $payoutTotalCount }}</span>
            </a>
        </div>

        <a href="{{ route('admin.payments') }}" class="inline-flex items-center gap-1.5 px-2.5 text-[11px] font-semibold text-wine hover:text-wine-dark">
            Booking Deposit Receipts ({{ number_format($bookingReceiptsCount) }}) <x-admin.icon name="arrow-right" :size="12" />
        </a>
    </div>

    {{-- ============ Dynamic KPI Cards (swapped per tab) ============ --}}
    <section data-async-region="kpis" class="mt-4 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Module summary">
        @if ($isInvoices)
            <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Total Invoices</p>
                <p class="mt-3 font-serif text-[32px] font-semibold leading-none text-wine-dark">{{ number_format($invoiceKpis['total_count']) }}</p>
                <p class="mt-2.5 text-[10px] text-muted">{{ number_format($invoiceKpis['paid_count']) }} paid &middot; Account VAT invoices</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="receipt" :size="16" /></span>
            </article>

            <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-3 right-0 h-11 w-28 rounded-tl-[70px] bg-bg-soft"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Total Invoiced Value</p>
                <p class="mt-3 font-serif text-[28px] font-semibold leading-none text-ink">LKR {{ number_format($invoiceKpis['total_value'], 2) }}</p>
                <p class="mt-2.5 text-[10px] text-muted">Sum of stored invoice totals</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-bg-soft text-wine"><x-admin.icon name="banknote" :size="16" /></span>
            </article>

            <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-[#e4ece6]"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Recorded VAT</p>
                <p class="mt-3 font-serif text-[28px] font-semibold leading-none text-ink">LKR {{ number_format($invoiceKpis['vat_total'], 2) }}</p>
                <p class="mt-2.5 text-[10px] text-muted">Paid VAT: LKR {{ number_format($invoiceKpis['vat_paid'], 2) }}</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#e4efe6] text-[#2f7544]"><x-admin.icon name="percent" :size="16" /></span>
            </article>

            <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-gold-bg/70"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Outstanding Invoices</p>
                <p class="mt-3 font-serif text-[32px] font-semibold leading-none text-ink">{{ number_format($invoiceKpis['due_count']) }}</p>
                <p class="mt-2.5 text-[10px] text-muted">Due: LKR {{ number_format($invoiceKpis['due_total'], 2) }}</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="clock" :size="16" /></span>
            </article>
        @else
            <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Total Payouts Recorded</p>
                <p class="mt-3 font-serif text-[32px] font-semibold leading-none text-wine-dark">{{ number_format($payoutKpis['total_count']) }}</p>
                <p class="mt-2.5 text-[10px] text-muted">Gross: LKR {{ number_format($payoutKpis['gross_total'], 2) }}</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="wallet" :size="16" /></span>
            </article>

            <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-3 right-0 h-11 w-28 rounded-tl-[70px] bg-[#e4ece6]"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Settled Net Payouts</p>
                <p class="mt-3 font-serif text-[28px] font-semibold leading-none text-ink">LKR {{ number_format($payoutKpis['settled_net'], 2) }}</p>
                <p class="mt-2.5 text-[10px] text-muted">{{ number_format($payoutKpis['settled_count']) }} settled record(s)</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#e4efe6] text-[#2f7544]"><x-admin.icon name="circle-check" :size="16" /></span>
            </article>

            <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-gold-bg/70"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Processing Payouts</p>
                <p class="mt-3 font-serif text-[32px] font-semibold leading-none text-ink">{{ number_format($payoutKpis['processing_count']) }}</p>
                <p class="mt-2.5 text-[10px] text-muted">Net: LKR {{ number_format($payoutKpis['processing_net'], 2) }}</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="clock" :size="16" /></span>
            </article>

            <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-bg-soft"></span>
                <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Recorded Platform Fees</p>
                <p class="mt-3 font-serif text-[28px] font-semibold leading-none text-ink">LKR {{ number_format($payoutKpis['platform_fees'], 2) }}</p>
                <p class="mt-2.5 text-[10px] text-muted">Historical payout fee snapshots</p>
                <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-bg-soft text-wine"><x-admin.icon name="percent" :size="16" /></span>
            </article>
        @endif
    </section>

    {{-- ============ Search + Filter Bar (synced per active tab) ============ --}}
    <div data-async-region="filter-bar" data-async-links>
        <form id="financeFilters" method="GET" action="{{ route('admin.invoices-payouts') }}" data-async-form data-async-autosubmit
              class="mt-4 flex flex-col gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
                <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10">
                    <x-admin.icon name="search" :size="15" class="text-muted" />
                    <input id="financeSearch" name="q" value="{{ $filters['q'] }}" type="search" data-async-debounce="400"
                           placeholder="{{ $isInvoices ? 'Search invoice #, description, account name, email, or VAT number...' : 'Search payout ref, vendor, couple, inquiry ref, bank, or masked account...' }}"
                           class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
                </label>

                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                    <div class="relative sm:w-[152px]">
                        <select name="status" aria-label="Filter by status"
                                class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                            @foreach ($isInvoices ? $invoiceStatusOptions : $payoutStatusOptions as $stKey => $stLabel)
                                <option value="{{ $stKey }}" @selected($filters['status'] === $stKey)>{{ $stLabel }}</option>
                            @endforeach
                        </select>
                        <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                    </div>

                    <div class="relative sm:w-[162px]">
                        <select name="sort" aria-label="Sort records"
                                class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                            @foreach ($sortOptions as $sVal => $sLabel)
                                <option value="{{ $sVal }}" @selected($filters['sort'] === $sVal)>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                        <x-admin.icon name="list-filter" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                    </div>

                    <div class="relative sm:w-[86px]">
                        <select name="per_page" aria-label="Rows per page"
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
                    <a href="{{ route('admin.invoices-payouts', ['tab' => $activeTab]) }}" data-async-link data-async-reset
                       class="inline-flex h-8 items-center gap-1 rounded-lg bg-[#f2ede5] px-2.5 text-[11px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                        <x-admin.icon name="rotate" :size="12" class="text-muted" /> Reset Filters
                    </a>
                </div>
                <p class="text-[10px] text-muted">
                    {{ $isInvoices
                        ? 'Account VAT invoices only · Booking deposit receipts live in Payment Management'
                        : 'Settlement records only · Bank account numbers are masked · No bank transfers executed here' }}
                </p>
            </div>
            <button type="submit" class="sr-only">Apply filters</button>
        </form>
    </div>

    {{-- ============ Results Table ============ --}}
    <section data-async-region="results" data-async-links
             class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]"
             aria-label="{{ $isInvoices ? 'Tax invoices directory' : 'Vendor payouts directory' }}">
        @if ($isInvoices)
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                <p class="text-[11px] font-semibold text-ink">
                    {{ number_format($invoices->total()) }} {{ $invoices->total() === 1 ? 'invoice' : 'invoices' }}
                    @if ($hasActiveFilters) <span class="font-normal text-muted">matching current filters</span> @endif
                </p>
                <p class="text-[10px] text-muted">VAT verification reflects internal Admin review only — not IRD/RAMIS confirmation</p>
            </div>

            <div class="overflow-x-auto bg-white">
                <table class="w-full min-w-[980px] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-line/70 bg-bg-soft/60 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63]">
                            <th class="px-4 py-3">Invoice # &amp; Issued</th>
                            <th class="px-3 py-3">Account / Billing Name</th>
                            <th class="px-3 py-3">VAT Number &amp; Status</th>
                            <th class="px-3 py-3">Description</th>
                            <th class="px-3 py-3 text-right">Subtotal</th>
                            <th class="px-3 py-3 text-right">VAT</th>
                            <th class="px-3 py-3 text-right">Total</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/70">
                        @forelse ($invoices as $invoice)
                            @php
                                $profile = $invoice->user?->billingProfile;
                                $badge = $invoiceStatusBadges[$invoice->status] ?? ['label' => $invoice->statusLabel(), 'cls' => 'bg-chip text-muted'];
                            @endphp
                            <tr class="transition-colors hover:bg-[#fffaf8]">
                                <td class="px-4 py-3.5 align-top">
                                    <a href="{{ route('admin.invoices-payouts.invoices.show', $invoice->number) }}"
                                       class="font-mono text-[11.5px] font-bold text-wine-dark hover:text-wine">{{ $invoice->number }}</a>
                                    <p class="mt-0.5 text-[10px] text-muted">{{ $invoice->issued_at?->timezone('Asia/Colombo')->format('M j, Y') ?? '—' }}</p>
                                </td>
                                <td class="px-3 py-3.5 align-top">
                                    <p class="text-[11.5px] font-semibold text-ink">{{ $profile?->billing_name ?: ($invoice->user?->name ?? '—') }}</p>
                                    <p class="mt-0.5 text-[10px] text-muted">{{ $invoice->user?->email ?? '' }}</p>
                                </td>
                                <td class="px-3 py-3.5 align-top">
                                    @if ($profile?->hasVatNumber())
                                        <p class="font-mono text-[10.5px] text-ink">{{ $profile->vat_number }}</p>
                                        <span class="mt-0.5 inline-flex rounded-full px-2 py-px text-[8.5px] font-bold {{ $profile->hasVerifiedVat() ? 'bg-[#e4efe6] text-[#2f7544]' : 'bg-gold-bg text-gold-ink' }}">
                                            {{ $profile->hasVerifiedVat() ? 'Internally Verified' : 'Pending Review' }}
                                        </span>
                                    @else
                                        <span class="text-[10.5px] text-muted-2">Not provided</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 align-top text-[11px] text-ink">{{ $invoice->description }}</td>
                                <td class="px-3 py-3.5 text-right align-top text-[11px] text-ink">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</td>
                                <td class="px-3 py-3.5 text-right align-top text-[11px] text-muted">
                                    {{ number_format((float) $invoice->vat_amount, 2) }}
                                    <span class="block text-[9px]">{{ number_format((float) $invoice->vat_rate, 0) }}%</span>
                                </td>
                                <td class="px-3 py-3.5 text-right align-top font-semibold text-ink">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                                <td class="px-3 py-3.5 align-top">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[9.5px] font-bold {{ $badge['cls'] }}">{{ $badge['label'] }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-right align-top">
                                    <a href="{{ route('admin.invoices-payouts.invoices.show', $invoice->number) }}"
                                       class="inline-flex h-7 items-center rounded-md bg-wine-dark px-2.5 text-[10px] font-semibold text-white transition hover:bg-wine">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-16 text-center">
                                    <span class="mx-auto inline-flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                                        <x-admin.icon name="receipt" :size="20" />
                                    </span>
                                    <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">
                                        {{ $hasActiveFilters ? 'No invoices match your filters' : 'No account VAT invoices issued yet' }}
                                    </h3>
                                    <p class="mx-auto mt-1 max-w-[460px] text-[12px] text-muted">
                                        {{ $hasActiveFilters
                                            ? 'Try clearing your search or resetting the filters.'
                                            : 'Account billing invoices appear here automatically when accounts select a billing plan. Booking deposit receipts are listed separately under Payment Management.' }}
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 px-4 py-4 text-[10.5px] text-muted lg:flex-row lg:items-center lg:justify-between">
                <span class="font-semibold">
                    @if ($invoices->total() > 0)
                        Showing {{ $invoices->firstItem() }}&ndash;{{ $invoices->lastItem() }} of {{ number_format($invoices->total()) }} invoices
                    @else
                        Showing 0 of 0 invoices
                    @endif
                </span>
                @if ($invoices->lastPage() > 1)
                    <nav aria-label="Pagination" class="flex flex-wrap items-center gap-1">
                        @if ($invoices->onFirstPage())
                            <span class="inline-flex h-7 items-center rounded-md px-2 text-muted-2">&laquo;</span>
                        @else
                            <a href="{{ $invoices->previousPageUrl() }}" class="inline-flex h-7 items-center rounded-md bg-white px-2.5 text-ink ring-1 ring-line/60 hover:bg-chip">&laquo;</a>
                        @endif
                        @foreach ($invoices->getUrlRange(max(1, $invoices->currentPage() - 2), min($invoices->lastPage(), $invoices->currentPage() + 2)) as $pageNum => $pageUrl)
                            @if ($pageNum === $invoices->currentPage())
                                <span aria-current="page" class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-md bg-wine-dark px-2 font-bold text-white">{{ $pageNum }}</span>
                            @else
                                <a href="{{ $pageUrl }}" class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-md bg-white px-2 text-ink ring-1 ring-line/60 hover:bg-chip">{{ $pageNum }}</a>
                            @endif
                        @endforeach
                        @if ($invoices->hasMorePages())
                            <a href="{{ $invoices->nextPageUrl() }}" class="inline-flex h-7 items-center rounded-md bg-white px-2.5 text-ink ring-1 ring-line/60 hover:bg-chip">&raquo;</a>
                        @else
                            <span class="inline-flex h-7 items-center rounded-md px-2 text-muted-2">&raquo;</span>
                        @endif
                    </nav>
                @endif
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                <p class="text-[11px] font-semibold text-ink">
                    {{ number_format($payouts->total()) }} {{ $payouts->total() === 1 ? 'payout record' : 'payout records' }}
                    @if ($hasActiveFilters) <span class="font-normal text-muted">matching current filters</span> @endif
                </p>
                <p class="text-[10px] text-muted">Existing vendor payout/settlement records (linked to inquiries where set; no bank execution)</p>
            </div>

            <div class="overflow-x-auto bg-white">
                <table class="w-full min-w-[980px] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-line/70 bg-bg-soft/60 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63]">
                            <th class="px-4 py-3">Payout Ref &amp; Date</th>
                            <th class="px-3 py-3">Vendor</th>
                            <th class="px-3 py-3">Couple / Linked Inquiry</th>
                            <th class="px-3 py-3 text-right">Gross Amount</th>
                            <th class="px-3 py-3 text-right">Platform Fee</th>
                            <th class="px-3 py-3 text-right">Net Payout</th>
                            <th class="px-3 py-3">Bank &amp; Masked Account</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/70">
                        @forelse ($payouts as $payout)
                            @php
                                $badge = $payoutStatusBadges[$payout->status] ?? ['label' => $payout->statusLabel(), 'cls' => 'bg-chip text-muted'];
                            @endphp
                            <tr class="transition-colors hover:bg-[#fffaf8]">
                                <td class="px-4 py-3.5 align-top">
                                    <a href="{{ route('admin.invoices-payouts.payouts.show', $payout->payout_reference) }}"
                                       class="font-mono text-[11.5px] font-bold text-wine-dark hover:text-wine">{{ $payout->payout_reference }}</a>
                                    <p class="mt-0.5 text-[10px] text-muted">
                                        {{ ($payout->transferred_at ?: $payout->created_at)?->timezone('Asia/Colombo')->format('M j, Y') ?? '—' }}
                                    </p>
                                </td>
                                <td class="px-3 py-3.5 align-top">
                                    <p class="text-[11.5px] font-semibold text-ink">{{ $payout->vendor?->business_name ?? '—' }}</p>
                                </td>
                                <td class="px-3 py-3.5 align-top">
                                    <p class="text-[11px] text-ink">{{ $payout->couple_name }}</p>
                                    @if ($payout->inquiry?->reference_code)
                                        <p class="mt-0.5 font-mono text-[9.5px] text-muted">{{ $payout->inquiry->reference_code }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-right align-top text-[11px] text-ink">LKR {{ number_format((float) $payout->gross_amount, 2) }}</td>
                                <td class="px-3 py-3.5 text-right align-top text-[11px] text-muted">LKR {{ number_format((float) $payout->platform_fee, 2) }}</td>
                                <td class="px-3 py-3.5 text-right align-top font-semibold text-ink">LKR {{ number_format((float) $payout->net_amount, 2) }}</td>
                                <td class="px-3 py-3.5 align-top">
                                    <p class="text-[11px] font-medium text-ink">{{ $payout->bank_name }}</p>
                                    <p class="mt-0.5 font-mono text-[10px] text-muted">{{ $payout->account_mask }}</p>
                                </td>
                                <td class="px-3 py-3.5 align-top">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[9.5px] font-bold {{ $badge['cls'] }}">{{ $badge['label'] }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right align-top">
                                    <a href="{{ route('admin.invoices-payouts.payouts.show', $payout->payout_reference) }}"
                                       class="inline-flex h-7 shrink-0 items-center whitespace-nowrap rounded-md bg-wine-dark px-3 text-[10px] font-semibold text-white transition hover:bg-wine">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-16 text-center">
                                    <span class="mx-auto inline-flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                                        <x-admin.icon name="wallet" :size="20" />
                                    </span>
                                    <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">
                                        {{ $hasActiveFilters ? 'No payouts match your filters' : 'No vendor payout records yet' }}
                                    </h3>
                                    <p class="mx-auto mt-1 max-w-[460px] text-[12px] text-muted">
                                        {{ $hasActiveFilters
                                            ? 'Try clearing your search or resetting the filters.'
                                            : 'Vendor payout and settlement records appear here automatically as they are recorded.' }}
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 px-4 py-4 text-[10.5px] text-muted lg:flex-row lg:items-center lg:justify-between">
                <span class="font-semibold">
                    @if ($payouts->total() > 0)
                        Showing {{ $payouts->firstItem() }}&ndash;{{ $payouts->lastItem() }} of {{ number_format($payouts->total()) }} payouts
                    @else
                        Showing 0 of 0 payouts
                    @endif
                </span>
                @if ($payouts->lastPage() > 1)
                    <nav aria-label="Pagination" class="flex flex-wrap items-center gap-1">
                        @if ($payouts->onFirstPage())
                            <span class="inline-flex h-7 items-center rounded-md px-2 text-muted-2">&laquo;</span>
                        @else
                            <a href="{{ $payouts->previousPageUrl() }}" class="inline-flex h-7 items-center rounded-md bg-white px-2.5 text-ink ring-1 ring-line/60 hover:bg-chip">&laquo;</a>
                        @endif
                        @foreach ($payouts->getUrlRange(max(1, $payouts->currentPage() - 2), min($payouts->lastPage(), $payouts->currentPage() + 2)) as $pageNum => $pageUrl)
                            @if ($pageNum === $payouts->currentPage())
                                <span aria-current="page" class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-md bg-wine-dark px-2 font-bold text-white">{{ $pageNum }}</span>
                            @else
                                <a href="{{ $pageUrl }}" class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-md bg-white px-2 text-ink ring-1 ring-line/60 hover:bg-chip">{{ $pageNum }}</a>
                            @endif
                        @endforeach
                        @if ($payouts->hasMorePages())
                            <a href="{{ $payouts->nextPageUrl() }}" class="inline-flex h-7 items-center rounded-md bg-white px-2.5 text-ink ring-1 ring-line/60 hover:bg-chip">&raquo;</a>
                        @else
                            <span class="inline-flex h-7 items-center rounded-md px-2 text-muted-2">&raquo;</span>
                        @endif
                    </nav>
                @endif
            </div>
        @endif
    </section>

    <p class="mt-4 text-[10.5px] text-muted">
        <strong>Scope note:</strong>
        Invoice paid/void transitions and manual payout creation are intentionally deferred until global fee rules and duplicate-proof database constraints are established.
    </p>
</div>
@endsection
