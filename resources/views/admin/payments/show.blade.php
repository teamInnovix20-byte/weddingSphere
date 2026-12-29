@extends('layouts.admin')

@section('title', 'Transaction Details - '.$payment->transaction_reference.' - WeddingSphere Admin')

@section('content')
<div>
    <x-admin.page-header
        crumb="Payment Management / {{ $payment->transaction_reference }}"
        title="Transaction Details"
        :description="'Recorded deposit receipt '.$payment->invoice_number.' · No live gateway charge was executed.'">
        <x-slot:badge>
            <span class="inline-flex items-center rounded-full bg-chip px-2.5 py-0.5 text-[10px] font-bold text-wine-dark">
                {{ $payment->statusLabel() }}
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.payments') }}"
           class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
            &larr; Back to Payments
        </a>
        @if ($booking)
            <a href="{{ route('admin.bookings.show', $booking->reference_code) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                Booking Details
            </a>
            <a href="{{ route('admin.bookings.invoice', $booking->reference_code) }}" target="_blank" rel="noopener"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
                <x-admin.icon name="receipt" :size="14" /> View Receipt
            </a>
        @endif
    </x-admin.page-header>

    @if ($oversight?->is_flagged)
        <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] text-[#b3303f]">
            <strong class="font-bold">Oversight Flag Active ({{ $oversight->flagCategoryLabel() }}):</strong>
            {{ $oversight->flag_reason }}
        </div>
    @endif

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Payment Facts</h2>
            <dl class="mt-4 grid gap-3.5 text-[12px] sm:grid-cols-2">
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Transaction Reference</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-ink">{{ $payment->transaction_reference }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Invoice / Receipt Number</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-ink">{{ $payment->invoice_number }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Recorded At</dt>
                    <dd class="mt-0.5 text-ink">{{ $payment->paid_at?->timezone('Asia/Colombo')->format('M j, Y · g:i A') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Payment Method</dt>
                    <dd class="mt-0.5 text-ink">{{ $payment->methodLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Recorded Deposit</dt>
                    <dd class="mt-0.5 font-serif text-[20px] font-semibold text-wine-dark">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Payment Type</dt>
                    <dd class="mt-0.5 text-ink">{{ ucfirst((string) $payment->payment_type) }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Payer Reference</dt>
                    <dd class="mt-0.5 font-mono text-ink">{{ $payment->payer_reference ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Terms Accepted</dt>
                    <dd class="mt-0.5 text-ink">{{ $payment->terms_accepted_at?->timezone('Asia/Colombo')->format('M j, Y · g:i A') ?? '—' }}</dd>
                </div>
            </dl>
            <div class="mt-4 rounded-xl bg-bg-soft/70 px-3.5 py-2.5 text-[11px] text-muted">
                This is a recorded booking deposit receipt (no VAT breakdown). Account VAT invoices are tracked separately under
                <a href="{{ route('admin.invoices-payouts', ['tab' => 'invoices']) }}" class="font-semibold text-wine hover:underline">Tax Invoices &amp; Payouts</a>.
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Payer &amp; Booking Context</h2>
            <dl class="mt-4 grid gap-3.5 text-[12px] sm:grid-cols-2">
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Payer Name</dt>
                    <dd class="mt-0.5 font-semibold text-ink">{{ $payment->payer_name }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Payer Email</dt>
                    <dd class="mt-0.5 text-ink">{{ $payment->payer_email }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Payer Phone</dt>
                    <dd class="mt-0.5 text-ink">{{ $payment->payer_phone ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Payer City</dt>
                    <dd class="mt-0.5 text-ink">{{ $payment->payer_city ?: '—' }}</dd>
                </div>

                @if ($booking)
                    <div class="sm:col-span-2 border-t border-line/60 pt-3">
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Linked Booking</dt>
                        <dd class="mt-1 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono font-semibold text-ink">{{ $booking->reference_code }} &middot; {{ $booking->customer_name }}</span>
                            <a href="{{ route('admin.bookings.show', $booking->reference_code) }}" class="text-[11px] font-semibold text-wine hover:underline">Open Booking Details &rarr;</a>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Vendor</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $booking->vendor_name_snapshot }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Event Date</dt>
                        <dd class="mt-0.5 text-ink">{{ $booking->event_date?->format('M j, Y') ?? 'TBD' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Booking Total</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $booking->currency }} {{ number_format((float) $booking->total_amount, 2) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Remaining Balance</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $booking->currency }} {{ number_format((float) $booking->balance_amount, 2) }}</dd>
                    </div>
                @endif
            </dl>
        </section>
    </div>
</div>
@endsection
