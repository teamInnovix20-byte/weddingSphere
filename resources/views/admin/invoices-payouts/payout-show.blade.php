@extends('layouts.admin')

@section('title', 'Payout Details - '.$payout->payout_reference.' - WeddingSphere Admin')

@section('content')
@php
    $isSettled = $payout->status === \App\Models\VendorPayout::STATUS_SETTLED;
@endphp

<div>
    <x-admin.page-header
        crumb="Tax Invoices & Payouts / {{ $payout->payout_reference }}"
        title="Payout Details"
        :description="'Vendor settlement record '.$payout->payout_reference.' · WeddingSphere does not execute bank transfers.'">
        <x-slot:badge>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $isSettled ? 'bg-[#e4efe6] text-[#2f7544]' : 'bg-gold-bg text-gold-ink' }}">
                {{ $payout->statusLabel() }}
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.invoices-payouts', ['tab' => 'payouts']) }}"
           class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
            &larr; Back to Payouts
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

    <div class="mt-5 grid gap-5 lg:grid-cols-[1.35fr_1fr]">
        <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Settlement Breakdown</h2>
            <dl class="mt-4 grid gap-3.5 text-[12px] sm:grid-cols-2">
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Payout Reference</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-ink">{{ $payout->payout_reference }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Vendor</dt>
                    <dd class="mt-0.5 font-semibold text-ink">{{ $vendor?->business_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Couple Name</dt>
                    <dd class="mt-0.5 text-ink">{{ $payout->couple_name }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Linked Legacy Inquiry</dt>
                    <dd class="mt-0.5 font-mono text-ink">{{ $inquiry?->reference_code ?: 'None linked' }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Gross Amount (Snapshot)</dt>
                    <dd class="mt-0.5 font-semibold text-ink">LKR {{ number_format((float) $payout->gross_amount, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Platform Fee (Snapshot)</dt>
                    <dd class="mt-0.5 text-muted">LKR {{ number_format((float) $payout->platform_fee, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Net Payout</dt>
                    <dd class="mt-0.5 font-serif text-[22px] font-semibold text-wine-dark">LKR {{ number_format((float) $payout->net_amount, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Settled / Transferred At</dt>
                    <dd class="mt-0.5 text-ink">{{ $payout->transferred_at?->timezone('Asia/Colombo')->format('M j, Y · g:i A') ?? 'Not yet settled' }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Bank Name</dt>
                    <dd class="mt-0.5 text-ink">{{ $payout->bank_name }}</dd>
                </div>
                <div>
                    <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Masked Account Number</dt>
                    <dd class="mt-0.5 font-mono text-ink">{{ $payout->account_mask }}</dd>
                </div>
                @if ($payout->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Settlement Note</dt>
                        <dd class="mt-0.5 rounded-lg bg-bg-soft/70 px-3 py-2 text-[11.5px] text-ink">{{ $payout->notes }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        <div class="space-y-5">
            @if (! $isSettled)
                <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                    <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Record Settlement</h2>
                    <p class="mt-1 text-[11px] text-muted">
                        Record an <strong>already completed external bank transfer</strong> for this processing payout. WeddingSphere does <strong>not</strong> execute bank transfers.
                    </p>
                    <form method="POST" action="{{ route('admin.invoices-payouts.payouts.settle', $payout->payout_reference) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label for="settledDate" class="block text-[10.5px] font-semibold text-ink">External Transfer Date *</label>
                            <input id="settledDate" name="settled_date" type="date" required max="{{ today()->toDateString() }}"
                                   value="{{ old('settled_date', today()->toDateString()) }}"
                                   class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        </div>
                        <div>
                            <label for="settleNote" class="block text-[10.5px] font-semibold text-ink">Short Reference Note (optional)</label>
                            <input id="settleNote" name="note" type="text" maxlength="120" value="{{ old('note') }}"
                                   placeholder="e.g. Verified bank transfer reference"
                                   class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        </div>
                        <button type="submit"
                                class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
                            Record Settlement
                        </button>
                    </form>
                </section>
            @else
                <section class="rounded-2xl bg-[#e8efe9] p-5 text-[11.5px] text-[#2f7544]">
                    <p class="font-bold">Settlement Recorded</p>
                    <p class="mt-1">
                        This payout is marked settled as of {{ $payout->transferred_at?->timezone('Asia/Colombo')->format('M j, Y') ?? '—' }}. No further status transition is permitted.
                    </p>
                </section>
            @endif

            <section class="rounded-2xl bg-bg-soft/80 p-4 text-[11px] text-muted">
                <strong class="font-semibold text-ink">Privacy notice:</strong> Full vendor bank account numbers are never rendered, exported, or written into audit logs.
            </section>
        </div>
    </div>
</div>
@endsection
