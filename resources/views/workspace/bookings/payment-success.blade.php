@extends('layouts.dashboard')

@section('title', 'Deposit Confirmation — WeddingSphere')
@section('nav', 'My Bookings')

@push('styles')
<style>
    @media print {
        #dashboard-sidebar, #main-content-wrapper > header, .no-print { display: none !important; }
        #main-content-wrapper { padding-left: 0 !important; }
        body { background: #fff !important; }
    }
</style>
@endpush

@section('content')
@php
    $currency = $payment?->currency ?: ($booking?->currency ?: 'LKR');
    $lkr = fn (float|int|string|null $n) => $currency.' '.number_format((float) ($n ?? 0));
@endphp

<div class="mx-auto max-w-[1100px] space-y-5">
    @if (! $booking || ! $payment)
        <x-ws.card class="mx-auto max-w-xl px-6 py-12 text-center">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-[#fdeef0] text-[#9c2b2e]">
                <x-ws.icon name="circle-alert" :size="24" />
            </span>
            <h1 class="mt-4 font-serif text-[26px] font-semibold text-wine-dark">Payment Record Not Found</h1>
            <p class="mt-2 text-[12.5px] text-muted">
                We could not verify a recorded deposit matching booking <b class="font-mono">{{ $ref ?: '—' }}</b> and transaction <b class="font-mono">{{ $txn ?: '—' }}</b>.
            </p>
            <div class="mt-6 flex justify-center gap-2.5">
                <x-ws.btn variant="primary" :href="route('workspace.bookings.index')">Back to My Bookings</x-ws.btn>
                <x-ws.btn variant="outline" :href="route('workspace.bookings.invoices')">Invoices &amp; History</x-ws.btn>
            </div>
        </x-ws.card>
    @else
        <x-ws.card class="relative overflow-hidden bg-gradient-to-r from-white via-white to-[#fdf0d4] p-6">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div class="flex items-center gap-4">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-wine-dark text-white ring-4 ring-[#f3dfdc]">
                        <x-ws.icon name="badge-check" :size="26" />
                    </span>
                    <div>
                        <div class="flex flex-wrap gap-1.5">
                            <x-ws.badge tone="green" dot class="normal-case">Deposit Recorded</x-ws.badge>
                            <x-ws.badge tone="gold" class="normal-case">Core Demo Record</x-ws.badge>
                        </div>
                        <h1 class="mt-1.5 font-serif text-[28px] font-semibold text-wine-dark">Reservation Deposit Recorded</h1>
                        <p class="text-[12px] text-muted">Refreshing this page is read-only and will never create another payment.</p>
                    </div>
                </div>
                <div class="no-print flex flex-wrap gap-2">
                    <x-ws.btn icon="printer" onclick="window.print()">Print Receipt</x-ws.btn>
                    <x-ws.btn variant="primary" icon="receipt" :href="route('workspace.bookings.invoices', ['ref' => $booking->reference_code])">View Invoice</x-ws.btn>
                </div>
            </div>
        </x-ws.card>

        <div class="grid gap-5 lg:grid-cols-[1.5fr_1fr]">
            <x-ws.card class="space-y-5 p-6">
                <div class="grid gap-3 rounded-xl bg-[#fbf3f1] p-4 sm:grid-cols-2">
                    <div>
                        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Transaction Reference</p>
                        <p class="font-mono text-[16px] font-bold text-wine-dark">{{ $payment->transaction_reference }}</p>
                    </div>
                    <div class="sm:text-right">
                        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Booking Reference</p>
                        <p class="font-mono text-[16px] font-bold text-wine-dark">{{ $booking->reference_code }}</p>
                    </div>
                </div>

                <div class="rounded-xl bg-[#f6ebe8] px-4 py-6 text-center">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Deposit Amount Recorded (20%)</p>
                    <p class="mt-1 font-serif text-[38px] font-semibold text-wine-dark">{{ $lkr($payment->amount) }}</p>
                    <p class="mt-1 text-[11px] text-muted">Invoice <b class="font-mono text-ink">{{ $payment->invoice_number }}</b></p>
                </div>

                <dl class="divide-y divide-line/60 text-[12px]">
                    <div class="flex justify-between py-2.5"><dt class="text-muted">Payment Date</dt><dd class="font-semibold text-ink">{{ $payment->paid_at?->format('M j, Y g:i A') }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-muted">Payment Method</dt><dd class="font-semibold text-ink">{{ $payment->methodLabel() }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-muted">Paid By</dt><dd class="font-semibold text-ink">{{ $payment->payer_name }} ({{ $payment->payer_email }})</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-muted">Status</dt><dd class="font-semibold text-[#1f5a2c]">{{ $booking->statusLabel() }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-muted">Remaining Balance (80%)</dt><dd class="font-semibold text-wine-dark">{{ $lkr($booking->balance_amount) }}</dd></div>
                </dl>

                <p class="rounded-lg bg-[#fdf1d6] px-3 py-2.5 text-[11px] text-[#7a5a14]">
                    <b>Core workflow note:</b> No real money was charged by an external payment gateway. This receipt reflects the verified database record.
                </p>
            </x-ws.card>

            <x-ws.card class="space-y-4 p-6">
                <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Booked Vendor</p>
                <h2 class="font-serif text-[21px] font-semibold text-wine-dark">{{ $booking->vendor_name_snapshot }}</h2>
                <p class="text-[12px] font-medium text-ink">{{ $booking->package_name_snapshot }}</p>
                <div class="rounded-xl bg-[#f6ebe8] p-4 text-[12px]">
                    <p class="font-semibold text-ink">{{ $booking->event_date?->format('M j, Y') }}</p>
                    <p class="text-muted">{{ $booking->venue_name }}</p>
                </div>
                <div class="no-print space-y-2 pt-2">
                    <x-ws.btn variant="primary" class="w-full" :href="route('workspace.bookings.invoices.print', $payment)">Open Printable Invoice</x-ws.btn>
                    <x-ws.btn variant="soft" class="w-full" :href="route('workspace.bookings.index')">Back to My Bookings</x-ws.btn>
                </div>
            </x-ws.card>
        </div>
    @endif
</div>
@endsection
