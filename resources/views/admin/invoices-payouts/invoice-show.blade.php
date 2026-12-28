@extends('layouts.admin')

@section('title', 'Invoice Details - '.$invoice->number.' - WeddingSphere Admin')

@section('content')
@php
    $badgeMap = [
        'paid' => 'bg-[#e4efe6] text-[#2f7544]',
        'due' => 'bg-gold-bg text-gold-ink',
        'void' => 'bg-[#fde3e3] text-[#b3303f]',
        'draft' => 'bg-chip text-muted',
    ];
@endphp

<div>
    <x-admin.page-header
        crumb="Tax Invoices & Payouts / {{ $invoice->number }}"
        title="Invoice Details"
        :description="'Account VAT invoice '.$invoice->number.' · Source: '.$invoice->source">
        <x-slot:badge>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $badgeMap[$invoice->status] ?? 'bg-chip text-muted' }}">
                {{ $invoice->statusLabel() }}
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.invoices-payouts', ['tab' => 'invoices']) }}"
           class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
            &larr; Back to Invoices
        </a>
        <a href="{{ route('admin.invoices-payouts.invoices.download', $invoice->number) }}"
           class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
            <x-admin.icon name="download" :size="14" /> Download Invoice HTML
        </a>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" class="mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mt-5 grid gap-5 lg:grid-cols-[1.4fr_1fr]">
        <div class="space-y-5">
            <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Invoice Summary</h2>
                <dl class="mt-4 grid gap-3 text-[12px] sm:grid-cols-2">
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Invoice Number</dt>
                        <dd class="mt-0.5 font-mono font-semibold text-ink">{{ $invoice->number }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Currency &amp; Source</dt>
                        <dd class="mt-0.5 text-ink">{{ $invoice->currency }} &middot; {{ $invoice->source }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Issued Date</dt>
                        <dd class="mt-0.5 text-ink">{{ $invoice->issued_at?->timezone('Asia/Colombo')->format('M j, Y · g:i A') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Due Date</dt>
                        <dd class="mt-0.5 text-ink">{{ $invoice->due_at?->timezone('Asia/Colombo')->format('M j, Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Paid Date</dt>
                        <dd class="mt-0.5 text-ink">{{ $invoice->paid_at?->timezone('Asia/Colombo')->format('M j, Y · g:i A') ?? 'Not paid' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Description</dt>
                        <dd class="mt-0.5 text-ink">{{ $invoice->description }}</dd>
                    </div>
                </dl>
            </section>

            <section class="overflow-hidden rounded-2xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <div class="border-b border-line/60 px-5 py-3.5">
                    <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Line Items</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[520px] border-collapse text-left text-[11.5px]">
                        <thead>
                            <tr class="bg-bg-soft/60 text-[9.5px] font-bold uppercase tracking-[.08em] text-[#6c5f63]">
                                <th class="px-4 py-2.5">Description</th>
                                <th class="px-3 py-2.5 text-right">Qty</th>
                                <th class="px-3 py-2.5 text-right">Unit Price</th>
                                <th class="px-3 py-2.5 text-right">VAT Rate</th>
                                <th class="px-4 py-2.5 text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line/60">
                            @forelse ($invoice->items as $item)
                                <tr>
                                    <td class="px-4 py-3 text-ink">{{ $item->description }}</td>
                                    <td class="px-3 py-3 text-right text-ink">{{ $item->quantity }}</td>
                                    <td class="px-3 py-3 text-right text-ink">{{ $invoice->currency }} {{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td class="px-3 py-3 text-right text-muted">{{ number_format((float) $item->vat_rate, 2) }}%</td>
                                    <td class="px-4 py-3 text-right font-semibold text-ink">{{ $invoice->currency }} {{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-muted">No line items recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line/60 bg-bg-soft/40 px-5 py-3.5 text-[12px]">
                    <div class="ml-auto max-w-[260px] space-y-1">
                        <div class="flex justify-between"><span class="text-muted">Subtotal</span><span class="text-ink">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</span></div>
                        <div class="flex justify-between"><span class="text-muted">VAT ({{ number_format((float) $invoice->vat_rate, 2) }}%)</span><span class="text-ink">{{ $invoice->currency }} {{ number_format((float) $invoice->vat_amount, 2) }}</span></div>
                        <div class="flex justify-between border-t border-line pt-1.5 font-bold text-wine-dark"><span>Total</span><span>{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</span></div>
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-5">
            <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Billing Account &amp; VAT</h2>
                <dl class="mt-4 space-y-2.5 text-[11.5px]">
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Account Name</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $account?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Email</dt>
                        <dd class="mt-0.5 text-ink">{{ $profile?->invoice_email ?: ($account?->email ?? '—') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Billing Name</dt>
                        <dd class="mt-0.5 text-ink">{{ $profile?->billing_name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Saved VAT Number</dt>
                        <dd class="mt-0.5 font-mono text-ink">{{ $profile?->vat_number ?: 'Not provided' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Internal VAT Verification</dt>
                        <dd class="mt-0.5">
                            @if ($profile?->hasVerifiedVat())
                                <span class="inline-flex rounded-full bg-[#e4efe6] px-2.5 py-0.5 text-[10px] font-bold text-[#2f7544]">
                                    Internally Verified ({{ $profile->vat_verified_at?->format('M j, Y') }})
                                </span>
                            @elseif ($profile?->hasVatNumber())
                                <span class="inline-flex rounded-full bg-gold-bg px-2.5 py-0.5 text-[10px] font-bold text-gold-ink">
                                    Pending Internal Review
                                </span>
                            @else
                                <span class="text-muted-2">No VAT number saved</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                @if ($account && $profile?->hasVatNumber())
                    <div class="mt-4 border-t border-line/60 pt-4">
                        <p class="text-[10.5px] text-muted">
                            Manual internal review only. This does <strong>not</strong> verify registration with IRD or RAMIS.
                        </p>
                        @if (! $profile->hasVerifiedVat())
                            <form method="POST" action="{{ route('admin.invoices-payouts.vat-verify', $account->id) }}" class="mt-2.5">
                                @csrf
                                <input type="hidden" name="action" value="verify">
                                <button type="submit"
                                        class="inline-flex h-9 w-full items-center justify-center rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
                                    Mark VAT Verified (Internal Review)
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.invoices-payouts.vat-verify', $account->id) }}" class="mt-2.5">
                                @csrf
                                <input type="hidden" name="action" value="clear">
                                <button type="submit"
                                        class="inline-flex h-9 w-full items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                                    Clear Internal VAT Verification
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </section>

            <section class="rounded-2xl bg-bg-soft/80 p-4 text-[11px] text-muted">
                <strong class="font-semibold text-ink">Deferred actions:</strong> Manual paid/void transitions are omitted because no payment gateway or subscription settlement flow is connected to account invoices yet.
            </section>
        </div>
    </div>
</div>
@endsection
