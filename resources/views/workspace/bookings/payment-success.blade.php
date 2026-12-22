@extends('layouts.dashboard')

@section('title', 'Deposit Paid — WeddingSphere')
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
        $checkoutUrl = route('workspace.bookings.checkout');
        $paymentSuccessUrl = route('workspace.bookings.payment-success');
        $invoicesUrl = route('workspace.bookings.invoices');
    } catch (\Throwable $e) {
        $bookingsUrl = '/workspace/bookings';
        $checkoutUrl = '/workspace/bookings/checkout';
        $paymentSuccessUrl = '/workspace/bookings/payment-success';
        $invoicesUrl = '/workspace/bookings/invoices';
    }
@endphp

<div class="mx-auto max-w-[1400px] space-y-5" id="confirmation-app"
     data-confirmation-app
     data-bookings-url="{{ $bookingsUrl }}"
     data-checkout-url="{{ $checkoutUrl }}"
     data-payment-success-url="{{ $paymentSuccessUrl }}"
     data-invoices-url="{{ $invoicesUrl }}">

    {{-- Loading skeleton --}}
    <div id="confirmation-loading" class="space-y-5" aria-hidden="true">
        <div class="animate-pulse rounded-2xl border border-line/70 bg-white p-6">
            <div class="h-4 w-44 rounded bg-[#f3e7e4]"></div>
            <div class="mt-4 h-8 w-2/3 rounded bg-[#f3e7e4]"></div>
            <div class="mt-2 h-3 w-1/2 rounded bg-[#f3e7e4]"></div>
        </div>
        <div class="grid gap-5 lg:grid-cols-[1.55fr_1fr]">
            <div class="h-80 animate-pulse rounded-2xl border border-line/70 bg-white"></div>
            <div class="h-80 animate-pulse rounded-2xl border border-line/70 bg-white"></div>
        </div>
    </div>

    {{-- Guard state --}}
    <div id="confirmation-guard" class="hidden"></div>

    {{-- Confirmation content --}}
    <div id="confirmation-content" class="hidden space-y-5">
        <x-ws.card class="print-card relative overflow-hidden bg-gradient-to-r from-white via-white to-[#fdf0d4] p-5">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div class="flex items-center gap-4">
                    <span class="relative flex size-14 shrink-0 items-center justify-center rounded-full bg-wine-dark text-white ring-4 ring-[#f3dfdc]">
                        <x-ws.icon name="badge-check" :size="26" />
                        <span class="absolute -bottom-1 -right-1 flex size-5 items-center justify-center rounded-full bg-[#2f7544] ring-2 ring-white"><x-ws.icon name="lock" :size="10" /></span>
                    </span>
                    <div>
                        <p class="flex flex-wrap gap-1.5">
                            <x-ws.badge tone="green" dot class="normal-case">Payment Complete</x-ws.badge>
                            <x-ws.badge tone="gold" class="normal-case">Demo Payment</x-ws.badge>
                        </p>
                        <h1 class="mt-1.5 font-serif text-[26px] font-semibold leading-tight text-wine-dark sm:text-[30px]">Deposit Paid — Booking Confirmed</h1>
                        <p class="text-[12px] text-muted" id="cf-subtitle">Your reservation deposit has been recorded and the booking is confirmed.</p>
                    </div>
                </div>
                <div class="no-print flex shrink-0 flex-wrap gap-2">
                    <x-ws.btn icon="printer" id="cf-print">Print Receipt</x-ws.btn>
                    <x-ws.btn variant="primary" icon="receipt" id="cf-invoice-top">View Invoice &amp; Payment History</x-ws.btn>
                </div>
            </div>
        </x-ws.card>

        <div class="grid items-start gap-5 lg:grid-cols-[1.55fr_1fr]">
            <div class="space-y-4">
                <x-ws.card class="print-card relative overflow-hidden p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3 rounded-xl bg-[#fbf3f1] px-4 py-3">
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Transaction Reference</p>
                            <p class="font-mono text-[16px] font-semibold text-wine-dark" id="cf-txn-ref">—</p>
                        </div>
                        <div class="sm:text-right">
                            <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Booking Reference</p>
                            <p class="font-mono text-[16px] font-semibold text-wine-dark" id="cf-booking-ref">—</p>
                        </div>
                    </div>

                    <div class="mt-4 rounded-xl bg-[#f6ebe8] px-4 py-6 text-center">
                        <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Deposit Paid (20%)</p>
                        <p class="mt-1 font-serif leading-none text-wine-dark">
                            <span class="mr-1 text-lg text-muted">LKR</span><span class="text-[40px] font-semibold" id="cf-amount">0.00</span>
                        </p>
                        <p class="mx-auto mt-2 max-w-md text-[10.5px] leading-relaxed text-muted" id="cf-amount-note">
                            Reservation deposit recorded for your booking.
                        </p>
                        <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[10px] font-bold uppercase text-ink shadow-2xs">
                            <x-ws.icon name="circle-check" :size="11" class="text-[#2f7544]" /> Payment status: Deposit paid
                        </span>
                    </div>

                    <p class="mt-5 text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Payment Details</p>
                    <dl class="mt-2 overflow-hidden rounded-lg text-[11.5px]" id="cf-details">
                        <div class="flex items-center justify-between gap-4 bg-[#fbf1ef] px-3 py-2.5">
                            <dt class="text-muted">Payment date</dt>
                            <dd class="text-right font-semibold text-ink" id="cf-paid-at">—</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-3 py-2.5">
                            <dt class="text-muted">Payment method</dt>
                            <dd class="text-right font-semibold text-ink" id="cf-method">—</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 bg-[#fbf1ef] px-3 py-2.5">
                            <dt class="text-muted">Paid by</dt>
                            <dd class="text-right font-semibold text-ink" id="cf-payer">—</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 px-3 py-2.5">
                            <dt class="text-muted">Invoice number</dt>
                            <dd class="text-right font-mono text-[11px] font-semibold text-wine-dark" id="cf-invoice-no">—</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 bg-[#fbf1ef] px-3 py-2.5">
                            <dt class="text-muted">Booking status</dt>
                            <dd class="text-right"><span class="inline-flex items-center gap-1 rounded-full bg-[#dcf3dc] px-2 py-[3px] text-[9.5px] font-bold uppercase leading-none tracking-[.03em] text-[#1f5a2c]">Deposit Paid</span></dd>
                        </div>
                    </dl>

                    <p class="mt-4 flex items-start gap-2 rounded-lg bg-[#fdf1d6] px-3 py-2.5 text-[11px] leading-relaxed text-[#7a5a14]">
                        <x-ws.icon name="shield" :size="14" class="mt-0.5 shrink-0" />
                        <span><b>Demo note:</b> this payment was simulated in your browser. No real money was transferred. The booking record, receipt and invoice are updated so you can review the full workflow.</span>
                    </p>
                </x-ws.card>

                <x-ws.card class="no-print flex flex-col justify-between gap-3 px-5 py-4 text-[11.5px] sm:flex-row sm:items-center">
                    <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Quick Actions</span>
                    <span class="flex flex-wrap items-center gap-2">
                        <a href="{{ $bookingsUrl }}" class="inline-flex items-center gap-1.5 rounded-lg bg-chip-2 px-3 py-2 font-semibold text-wine-dark transition hover:bg-[#efdfdc]">
                            <x-ws.icon name="chevron-left" :size="12" /> Back to My Bookings
                        </a>
                        <a href="{{ $invoicesUrl }}" class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-3 py-2 font-semibold text-ink transition hover:border-wine/30 hover:text-wine" id="cf-invoice-bottom">
                            <x-ws.icon name="receipt" :size="12" /> View Invoices &amp; Payment History
                        </a>
                    </span>
                </x-ws.card>
            </div>

            <div class="space-y-4">
                <x-ws.card class="print-card p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Booked Vendor</p>
                        <x-ws.badge tone="green" class="normal-case">Confirmed</x-ws.badge>
                    </div>
                    <div class="mt-3 flex gap-3">
                        <div class="relative size-16 shrink-0 overflow-hidden rounded-lg bg-gradient-to-br from-[#b9803a] to-[#5c3a1a]">
                            <span class="absolute inset-0 flex items-center justify-center font-serif text-[14px] font-semibold text-white/90" id="cf-vendor-initials">WS</span>
                            <img id="cf-vendor-img" alt="" class="relative size-full object-cover">
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-serif text-[18px] font-semibold leading-tight text-wine-dark" id="cf-vendor-name">—</h3>
                            <p class="text-[11px] text-muted" id="cf-vendor-cat">—</p>
                            <p class="mt-0.5 text-[11px] font-medium text-ink" id="cf-package">—</p>
                        </div>
                    </div>
                    <div class="mt-3 rounded-xl bg-[#f6ebe8] p-3.5">
                        <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Booked Event Date &amp; Venue</p>
                        <p class="mt-1 flex items-center gap-2 text-[13.5px] font-bold text-ink">
                            <x-ws.icon name="calendar" :size="15" class="text-wine" /> <span id="cf-date">—</span>
                        </p>
                        <p class="mt-0.5 flex items-center gap-2 text-[11px] text-muted">
                            <x-ws.icon name="map-pin" :size="12" /> <span id="cf-venue">—</span>
                        </p>
                        <p class="mt-1 text-[10.5px] text-muted" id="cf-event-line">—</p>
                    </div>
                </x-ws.card>

                <x-ws.card class="print-card p-5">
                    <h2 class="flex items-center gap-2 font-serif text-[18px] font-semibold text-wine-dark">
                        <x-ws.icon name="clipboard-check" :size="16" /> What Happens Next
                    </h2>
                    <ul class="mt-4 space-y-4">
                        <li class="flex gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#2f7544] text-white"><x-ws.icon name="check" :size="14" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[12.5px] font-bold text-ink">Deposit recorded</p>
                                <p class="text-[10.5px] leading-relaxed text-muted">Your payment reference is saved and can be viewed again in Payment History.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#2f7544] text-white"><x-ws.icon name="check" :size="14" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[12.5px] font-bold text-ink">Booking confirmed</p>
                                <p class="text-[10.5px] leading-relaxed text-muted">My Bookings now shows this booking as Deposit Paid so you can see the updated status.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#8a5a1d] text-white"><x-ws.icon name="clock" :size="14" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[12.5px] font-bold text-ink">Remaining balance</p>
                                <p class="text-[10.5px] leading-relaxed text-muted"><b class="text-ink" id="cf-balance">—</b> is shown on your invoice as the balance to pay later. It is not charged now.</p>
                            </div>
                        </li>
                    </ul>
                    <a href="{{ $bookingsUrl }}" class="no-print mt-4 flex h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-chip-2 px-4 text-[12px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]">
                        <x-ws.icon name="chevron-left" :size="13" /> Return to My Bookings
                    </a>
                </x-ws.card>
            </div>
        </div>
    </div>
</div>
@endsection
