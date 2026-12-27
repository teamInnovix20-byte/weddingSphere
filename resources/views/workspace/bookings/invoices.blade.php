@extends('layouts.dashboard')

@section('title', 'Invoices, Receipts & Payment History — WeddingSphere')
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
    $lkr = fn (float|int|string|null $n) => 'LKR '.number_format((float) ($n ?? 0));
@endphp

<div class="mx-auto max-w-[1400px] space-y-6">
    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
        <div>
            <p class="mb-1.5 flex items-center gap-1.5 text-[10.5px] text-muted-2">
                <a href="{{ route('workspace.bookings.index') }}" class="hover:text-wine">My Bookings</a>
                <span>/</span>
                <span class="text-ink">Invoices, Receipts &amp; Payment History</span>
            </p>
            <h1 class="font-serif text-[32px] font-semibold leading-tight text-wine-dark">Invoices, Receipts &amp; Payment History</h1>
            <p class="mt-1.5 max-w-2xl text-[12.5px] text-muted">
                Every recorded booking deposit is shown here with its invoice, receipt, and transaction history. Payments are recorded locally until a payment gateway is connected.
            </p>
        </div>
        <div class="no-print flex flex-wrap gap-2.5">
            @if ($allPaymentsCount > 0)
                <x-ws.btn icon="download" :href="route('workspace.bookings.invoices.export')">Export CSV</x-ws.btn>
            @endif
            <x-ws.btn icon="chevron-left" :href="route('workspace.bookings.index')">Back to My Bookings</x-ws.btn>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ws.stat-card label="Invoices Issued" :value="(string) $stats['invoice_count']" suffix="invoices" icon="file-text" iconTone="gold"
            sub="One invoice per recorded deposit" />
        <x-ws.stat-card label="Deposits Recorded" :value="$lkr($stats['deposits_total'])" icon="wallet" iconTone="green" valueTone="green"
            sub="Core workflow records" />
        <x-ws.stat-card label="Remaining Balance" :value="$lkr($stats['balance_total'])" icon="landmark" iconTone="rose"
            sub="Balance due later on booked vendors" />
        <x-ws.stat-card label="Awaiting Deposit" :value="(string) $stats['awaiting_count']" suffix="bookings" icon="lock" iconTone="gold"
            sub="Accepted bookings ready to record" />
    </div>

    @if ($allPaymentsCount === 0)
        <x-ws.card class="px-6 py-14 text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#fbf1ef] text-wine"><x-ws.icon name="receipt" :size="20" /></span>
            <h2 class="mt-3 font-serif text-[22px] font-semibold text-wine-dark">No payments recorded yet</h2>
            <p class="mx-auto mt-1 max-w-lg text-[12px] text-muted">
                When a vendor accepts your booking request and you record the 20% deposit, the invoice, receipt, and payment history will appear here.
            </p>
            <div class="mt-5 flex justify-center gap-2.5">
                <x-ws.btn variant="primary" :href="route('workspace.bookings.index')">View My Bookings</x-ws.btn>
                <x-ws.btn variant="outline" :href="route('workspace.bookings.request')">New Booking Request</x-ws.btn>
            </div>
        </x-ws.card>
    @else
        {{-- Highlighted Invoice Voucher --}}
        @if ($highlightedPayment && $highlightedPayment->booking)
            @php $hb = $highlightedPayment->booking; @endphp
            <x-ws.card class="overflow-hidden border-wine/20">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line/70 bg-[#fbf3f1] px-6 py-4">
                    <div>
                        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Highlighted Invoice</p>
                        <h2 class="font-serif text-[23px] font-semibold text-wine-dark">{{ $highlightedPayment->invoice_number }}</h2>
                        <p class="font-mono text-[11px] text-muted">Booking {{ $hb->reference_code }} • Txn {{ $highlightedPayment->transaction_reference }}</p>
                    </div>
                    <div class="no-print flex flex-wrap gap-2">
                        <x-ws.btn variant="outline" size="sm" icon="printer" :href="route('workspace.bookings.invoices.print', $highlightedPayment)" target="_blank">Print Invoice</x-ws.btn>
                        <x-ws.btn variant="primary" size="sm" icon="receipt" :href="route('workspace.bookings.payment-success', ['ref' => $hb->reference_code, 'txn' => $highlightedPayment->transaction_reference])">View Receipt</x-ws.btn>
                    </div>
                </div>
                <div class="grid gap-6 p-6 md:grid-cols-2">
                    <div class="space-y-2 text-[12px]">
                        <p><span class="text-muted">Vendor:</span> <b class="text-ink">{{ $hb->vendor_name_snapshot }}</b></p>
                        <p><span class="text-muted">Package:</span> <b class="text-ink">{{ $hb->package_name_snapshot }}</b></p>
                        <p><span class="text-muted">Couple / Payer:</span> <b class="text-ink">{{ $highlightedPayment->payer_name }}</b></p>
                        <p><span class="text-muted">Event Date:</span> <b class="text-ink">{{ $hb->event_date?->format('M j, Y') }}</b></p>
                        <p><span class="text-muted">Method:</span> <b class="text-ink">{{ $highlightedPayment->methodLabel() }}</b></p>
                    </div>
                    <dl class="space-y-1.5 rounded-xl bg-[#fbf3f1] p-4 text-[12px]">
                        <div class="flex justify-between"><dt class="text-muted">Package Price</dt><dd class="font-semibold text-ink">{{ $lkr($hb->package_price_snapshot) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Add-ons</dt><dd class="font-semibold text-ink">{{ $lkr($hb->addons_total) }}</dd></div>
                        <div class="flex justify-between border-t border-line pt-2 font-bold"><dt>Total Amount</dt><dd class="text-wine-dark">{{ $lkr($hb->total_amount) }}</dd></div>
                        <div class="flex justify-between text-[#1f5a2c]"><dt>Deposit Recorded (20%)</dt><dd class="font-bold">{{ $lkr($highlightedPayment->amount) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Remaining Balance</dt><dd class="font-semibold text-ink">{{ $lkr($hb->balance_amount) }}</dd></div>
                    </dl>
                </div>
            </x-ws.card>
        @endif

        {{-- Filters --}}
        <x-ws.card class="no-print p-4">
            <form method="GET" action="{{ route('workspace.bookings.invoices') }}" class="flex flex-col gap-3 sm:flex-row">
                <input name="q" type="search" value="{{ $search }}" placeholder="Search invoice #, transaction ID, booking ref, or vendor..."
                       class="h-10 flex-1 rounded-lg bg-field px-3 text-[12px] outline-none focus:ring-2 focus:ring-wine/15">
                <select name="method" onchange="this.form.submit()" class="h-10 rounded-lg bg-field px-3 text-[11.5px] outline-none">
                    <option value="all" @selected($methodFilter === 'all')>All Methods</option>
                    @foreach ($methods as $key => $m)
                        <option value="{{ $key }}" @selected($methodFilter === $key)>{{ $m['label'] }}</option>
                    @endforeach
                </select>
                <x-ws.btn variant="primary" size="md" type="submit">Filter</x-ws.btn>
                @if ($search !== '' || $methodFilter !== 'all')
                    <x-ws.btn variant="soft" size="md" :href="route('workspace.bookings.invoices')">Clear</x-ws.btn>
                @endif
            </form>
        </x-ws.card>

        {{-- Payment History Table --}}
        <x-ws.card class="overflow-hidden">
            <div class="border-b border-line/60 px-6 py-4">
                <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Payment History</h2>
                <p class="text-[11px] text-muted">Complete record of recorded deposit payments, newest first.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[880px] text-left text-[12px]">
                    <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                        <tr>
                            <th class="px-6 py-3">Invoice / Txn</th>
                            <th class="px-3 py-3">Date</th>
                            <th class="px-3 py-3">Vendor &amp; Package</th>
                            <th class="px-3 py-3">Method</th>
                            <th class="px-3 py-3 text-right">Amount</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="no-print px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @forelse ($payments as $p)
                            @php $b = $p->booking; @endphp
                            <tr class="hover:bg-[#fff8f6]">
                                <td class="px-6 py-3.5">
                                    <p class="font-mono font-bold text-wine-dark">{{ $p->invoice_number }}</p>
                                    <p class="font-mono text-[10.5px] text-muted">{{ $p->transaction_reference }}</p>
                                </td>
                                <td class="px-3 text-muted">{{ $p->paid_at?->format('M j, Y') }}</td>
                                <td class="px-3">
                                    <p class="font-semibold text-ink">{{ $b?->vendor_name_snapshot ?? '—' }}</p>
                                    <p class="text-[10.5px] text-muted">{{ $b?->package_name_snapshot ?? '' }}</p>
                                </td>
                                <td class="px-3 text-muted">{{ $p->methodLabel() }}</td>
                                <td class="px-3 text-right font-bold text-wine-dark">{{ $lkr($p->amount) }}</td>
                                <td class="px-3"><x-ws.badge tone="gold" class="normal-case">{{ $p->statusLabel() }}</x-ws.badge></td>
                                <td class="no-print px-6 text-right">
                                    <div class="inline-flex gap-2">
                                        @if ($b)
                                            <a href="{{ route('workspace.bookings.payment-success', ['ref' => $b->reference_code, 'txn' => $p->transaction_reference]) }}" class="text-[11px] font-semibold text-wine hover:underline">Receipt</a>
                                        @endif
                                        <a href="{{ route('workspace.bookings.invoices.print', $p) }}" target="_blank" class="text-[11px] font-semibold text-wine-dark hover:underline">Print</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-8 text-center text-muted">No payment records match your filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ws.card>
    @endif
</div>
@endsection
