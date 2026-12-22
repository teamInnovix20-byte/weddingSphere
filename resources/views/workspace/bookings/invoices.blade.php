@extends('layouts.dashboard')

@section('title', 'Invoices, Receipts & Payment History — WeddingSphere')
@section('nav', 'My Bookings')

@push('styles')
<style>
    @media print {
        #dashboard-sidebar,
        #main-content-wrapper > header,
        .no-print {
            display: none !important;
        }
        #main-content-wrapper {
            padding-left: 0 !important;
        }
        body {
            background: #fff !important;
        }
        body.printing-voucher .no-print-doc {
            display: none !important;
        }
        .print-card {
            box-shadow: none !important;
            break-inside: avoid;
        }
    }
</style>
@endpush

@section('content')
@php
    try {
        $bookingsUrl = route('workspace.bookings.index');
        $requestUrl = $bookingsUrl.'?request=1';
        $checkoutUrl = route('workspace.bookings.checkout');
        $paymentSuccessUrl = route('workspace.bookings.payment-success');
        $invoicesUrl = route('workspace.bookings.invoices');
    } catch (\Throwable $e) {
        $bookingsUrl = '/workspace/bookings';
        $requestUrl = '/workspace/bookings?request=1';
        $checkoutUrl = '/workspace/bookings/checkout';
        $paymentSuccessUrl = '/workspace/bookings/payment-success';
        $invoicesUrl = '/workspace/bookings/invoices';
    }
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="invoices-app"
     data-invoices-app
     data-bookings-url="{{ $bookingsUrl }}"
     data-request-url="{{ $requestUrl }}"
     data-checkout-url="{{ $checkoutUrl }}"
     data-payment-success-url="{{ $paymentSuccessUrl }}"
     data-invoices-url="{{ $invoicesUrl }}">

    {{-- Page header --}}
    <div class="no-print-doc flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
        <div>
            <p class="mb-1.5 flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">
                <a href="{{ $bookingsUrl }}" class="hover:text-wine">My Bookings</a>
                <span>/</span>
                <span class="text-ink">Invoices, Receipts &amp; Payment History</span>
            </p>
            <p class="mb-1.5 inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink">
                <x-ws.icon name="shield-check" :size="11" /> Booking Payment Records · Demo Mode
            </p>
            <h1 class="font-serif text-[32px] font-semibold leading-tight tracking-tight text-wine-dark">Invoices, Receipts &amp; Payment History</h1>
            <p class="mt-1.5 max-w-2xl text-[12.5px] leading-relaxed text-muted">
                Every deposit paid in this browser is shown here with its invoice, receipt and transaction record. Payments are simulated for the demo — no real money is transferred.
            </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <x-ws.btn icon="printer" size="lg" id="print-statement">Print Statement</x-ws.btn>
            <x-ws.btn icon="chevron-left" size="lg" href="{{ $bookingsUrl }}">Back to My Bookings</x-ws.btn>
        </div>
    </div>

    <div id="invoices-banners" class="no-print-doc space-y-3" aria-live="polite"></div>

    {{-- KPIs --}}
    <div class="no-print-doc grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ws.card class="p-4" hover>
            <div class="flex items-start justify-between gap-2">
                <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Invoices Issued</p>
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="file-text" :size="15" /></span>
            </div>
            <p class="mt-2 flex items-baseline gap-1.5 leading-none">
                <span id="kpi-invoice-count" class="font-serif text-[26px] font-semibold text-wine-dark">—</span>
                <span class="text-[11px] text-muted">Invoices</span>
            </p>
            <p id="kpi-invoice-sub" class="mt-1.5 text-[10.5px] font-medium text-muted">One invoice per paid deposit</p>
        </x-ws.card>

        <x-ws.card class="p-4" hover>
            <div class="flex items-start justify-between gap-2">
                <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Deposits Paid</p>
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#e0efe2] text-[#2f7544]"><x-ws.icon name="wallet" :size="15" /></span>
            </div>
            <p id="kpi-deposits-total" class="mt-2 font-serif text-[26px] font-semibold leading-none text-wine-dark">—</p>
            <p id="kpi-deposits-sub" class="mt-1.5 text-[10.5px] font-medium text-[#2f7544]">Recorded payments</p>
        </x-ws.card>

        <x-ws.card class="p-4" hover>
            <div class="flex items-start justify-between gap-2">
                <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Remaining Balance</p>
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#f6e3e0] text-wine"><x-ws.icon name="landmark" :size="15" /></span>
            </div>
            <p id="kpi-balance-total" class="mt-2 font-serif text-[26px] font-semibold leading-none text-wine-dark">—</p>
            <p class="mt-1.5 text-[10.5px] font-medium text-muted">Balance due later on paid bookings</p>
        </x-ws.card>

        <x-ws.card class="p-4" hover>
            <div class="flex items-start justify-between gap-2">
                <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Awaiting Deposit</p>
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="lock" :size="15" /></span>
            </div>
            <p class="mt-2 flex items-baseline gap-1.5 leading-none">
                <span id="kpi-awaiting-count" class="font-serif text-[26px] font-semibold text-wine-dark">—</span>
                <span class="text-[11px] text-muted">Bookings</span>
            </p>
            <p id="kpi-awaiting-sub" class="mt-1.5 text-[10.5px] font-medium text-muted">Accepted bookings ready to pay</p>
        </x-ws.card>
    </div>

    {{-- Loading skeleton --}}
    <div id="invoices-loading" class="space-y-5 no-print-doc" aria-hidden="true">
        <div class="h-96 animate-pulse rounded-2xl border border-line/70 bg-white"></div>
        <div class="h-64 animate-pulse rounded-2xl border border-line/70 bg-white"></div>
    </div>

    {{-- Empty state (no payments yet) --}}
    <div id="invoices-empty" class="no-print-doc hidden rounded-2xl border border-dashed border-line bg-white px-6 py-14 text-center">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#fbf1ef] text-wine"><x-ws.icon name="receipt" :size="20" /></span>
        <h2 class="mt-3 font-serif text-[22px] font-semibold text-wine-dark">No payments recorded yet</h2>
        <p class="mx-auto mt-1 max-w-lg text-[12px] leading-relaxed text-muted">
            When a vendor accepts your booking request and you pay the deposit, the invoice, receipt and payment history will appear here.
        </p>
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2.5">
            <a href="{{ $bookingsUrl }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-wine px-4 py-2.5 text-[12.5px] font-semibold text-white transition hover:bg-wine-hover">View My Bookings</a>
            <a href="{{ $requestUrl }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-chip-2 px-4 py-2.5 text-[12.5px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]">New Booking Request</a>
        </div>
    </div>

    {{-- Main content (shown when there is at least one paid booking) --}}
    <div id="invoices-content" class="hidden space-y-6">

        {{-- Highlighted document voucher --}}
        <section aria-labelledby="highlighted-doc-heading">
            <div class="no-print-doc mb-2 flex flex-col justify-between gap-1 sm:flex-row sm:items-end">
                <h2 id="highlighted-doc-heading" class="inline-flex items-center gap-2 font-serif text-[18px] font-semibold text-wine-dark">
                    <x-ws.icon name="circle-check" :size="15" /> <span id="voucher-section-title">Highlighted Invoice</span>
                </h2>
                <p class="text-[10.5px] text-muted" id="voucher-section-note">Simulated payment record saved in this browser</p>
            </div>
            <div id="invoice-voucher"></div>
        </section>

        {{-- Filters --}}
        <x-ws.card class="no-print-doc space-y-3 p-4">
            <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
                <div id="invoice-tabs" class="flex flex-wrap gap-2" role="tablist" aria-label="Filter payments by method"></div>
                <p class="inline-flex items-center gap-1.5 text-[11px] text-muted">
                    <x-ws.icon name="shield-check" :size="13" /> All records use the same booking and transaction references as My Bookings
                </p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <label class="relative flex-1">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="14" /></span>
                    <input id="invoice-search" type="search" placeholder="Search invoice number, transaction reference, vendor or package..."
                           class="h-10 w-full rounded-lg bg-field pl-9 pr-3 text-[12px] outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15">
                </label>
                <button type="button" id="invoice-reset"
                        class="hidden h-10 items-center justify-center rounded-lg bg-chip-2 px-4 text-[11.5px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]">
                    Clear filters
                </button>
            </div>
            <p id="invoice-count" class="text-[10.5px] text-muted"></p>
        </x-ws.card>

        {{-- No matches --}}
        <div id="invoice-no-results" class="no-print-doc hidden rounded-2xl border border-dashed border-line bg-white px-6 py-10 text-center">
            <span class="mx-auto flex size-11 items-center justify-center rounded-full bg-[#fbf1ef] text-wine"><x-ws.icon name="search" :size="18" /></span>
            <h2 class="mt-2.5 font-serif text-[19px] font-semibold text-wine-dark">No payment records match your filters</h2>
            <p class="mx-auto mt-1 max-w-md text-[12px] leading-relaxed text-muted">Try another payment method, a different search word or clear the filters.</p>
        </div>

        {{-- Invoices & receipts list --}}
        <x-ws.card id="documents-section" class="no-print-doc overflow-hidden">
            <div class="flex flex-col justify-between gap-2 border-b border-line/60 p-5 sm:flex-row sm:items-end sm:p-6">
                <div>
                    <h2 class="font-serif text-[19px] font-semibold text-wine-dark">Invoices &amp; Receipts</h2>
                    <p class="mt-0.5 text-[11px] text-muted">Open the invoice or payment receipt for each paid deposit.</p>
                </div>
                <span id="documents-count" class="rounded-full bg-chip px-2.5 py-1 text-[10.5px] font-semibold text-muted"></span>
            </div>
            <div id="documents-list" class="divide-y divide-line/60"></div>
        </x-ws.card>

        {{-- Payment history --}}
        <x-ws.card id="history-section" class="no-print-doc overflow-hidden">
            <div class="flex flex-col justify-between gap-2 p-5 sm:flex-row sm:items-end sm:p-6">
                <div>
                    <h2 class="font-serif text-[19px] font-semibold text-wine-dark">Payment History</h2>
                    <p class="mt-0.5 text-[11px] text-muted">Complete record of simulated deposit payments, newest first.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 text-[10.5px] font-medium text-[#2f7544]">
                    <span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> Demo ledger · saved in this browser
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[920px] text-left text-[11.5px]">
                    <thead class="bg-[#fbf1ef] text-[9px] font-bold uppercase tracking-[.08em] text-muted">
                        <tr>
                            <th class="px-6 py-3">Transaction ID</th>
                            <th class="px-3 py-3">Date &amp; Time</th>
                            <th class="px-3 py-3">Vendor &amp; Package</th>
                            <th class="px-3 py-3">Paid By &amp; Method</th>
                            <th class="px-3 py-3 text-right">Amount (LKR)</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-6 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60" id="history-list"></tbody>
                </table>
            </div>
        </x-ws.card>
    </div>
</div>
@endsection
