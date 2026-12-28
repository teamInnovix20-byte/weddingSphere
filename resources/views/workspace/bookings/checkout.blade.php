@extends('layouts.dashboard')

@section('title', 'Pay Reservation Deposit — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    $currency = $booking?->currency ?: 'LKR';
    $lkr = fn (float|int|string|null $n) => $currency.' '.number_format((float) ($n ?? 0));
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">
    @if ($guardState !== null)
        <x-ws.card class="mx-auto max-w-xl px-6 py-12 text-center">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full {{ $guardState === 'already_paid' ? 'bg-[#dcf3dc] text-[#1f5a2c]' : 'bg-[#fdeef0] text-[#9c2b2e]' }}">
                <x-ws.icon :name="$guardState === 'already_paid' ? 'circle-check' : 'lock'" :size="24" />
            </span>

            @if ($guardState === 'not_found')
                <h1 class="mt-4 font-serif text-[26px] font-semibold text-wine-dark">Booking Not Found</h1>
                <p class="mt-2 text-[12.5px] text-muted">
                    We could not find booking reference <b class="font-mono">{{ $ref ?: '—' }}</b> under your account.
                </p>
            @elseif ($guardState === 'pending')
                <h1 class="mt-4 font-serif text-[26px] font-semibold text-wine-dark">Waiting for Vendor Approval</h1>
                <p class="mt-2 text-[12.5px] text-muted">
                    Payment is not available until the vendor accepts booking <b class="font-mono">{{ $booking->reference_code }}</b>.
                </p>
            @elseif ($guardState === 'rejected')
                <h1 class="mt-4 font-serif text-[26px] font-semibold text-wine-dark">Booking Request Declined</h1>
                <p class="mt-2 text-[12.5px] text-muted">
                    This request was declined and cannot be paid.
                    @if ($booking->rejection_reason)
                        <br><b class="text-[#9c2b2e]">Reason:</b> {{ $booking->rejection_reason }}
                    @endif
                </p>
            @elseif ($guardState === 'already_paid')
                <h1 class="mt-4 font-serif text-[26px] font-semibold text-wine-dark">Deposit Already Recorded</h1>
                <p class="mt-2 text-[12.5px] text-muted">
                    The 20% deposit for <b class="font-mono">{{ $booking->reference_code }}</b> has already been recorded. Duplicate payments are blocked.
                </p>
            @else
                <h1 class="mt-4 font-serif text-[26px] font-semibold text-wine-dark">Payment Unavailable</h1>
                <p class="mt-2 text-[12.5px] text-muted">This booking is not currently eligible for deposit payment.</p>
            @endif

            <div class="mt-6 flex flex-wrap justify-center gap-2.5">
                @if ($guardState === 'already_paid' && $booking?->depositPayment)
                    <x-ws.btn variant="primary" icon="receipt" :href="route('workspace.bookings.payment-success', ['ref' => $booking->reference_code, 'txn' => $booking->depositPayment->transaction_reference])">
                        View Receipt
                    </x-ws.btn>
                    <x-ws.btn variant="outline" :href="route('workspace.bookings.invoices', ['ref' => $booking->reference_code])">View Invoice</x-ws.btn>
                @endif
                <x-ws.btn :variant="$guardState === 'already_paid' ? 'soft' : 'primary'" :href="route('workspace.bookings.index')">Back to My Bookings</x-ws.btn>
            </div>
        </x-ws.card>
    @else
        {{-- Accepted unpaid booking checkout --}}
        <x-ws.card class="relative overflow-hidden bg-gradient-to-r from-white via-white to-[#fdf0d4] p-5 sm:p-6">
            <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">
                <a href="{{ route('workspace.bookings.index') }}" class="hover:text-wine">My Bookings</a>
                <span>/</span>
                <span class="font-mono font-semibold text-wine">{{ $booking->reference_code }}</span>
                <span>/</span>
                <span class="text-ink">Record Deposit</span>
            </p>
            <div class="mt-2 flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                <div>
                    <x-ws.badge tone="gold" icon="shield-check" class="normal-case">Core workflow record · No real money is charged</x-ws.badge>
                    <h1 class="mt-2 font-serif text-[27px] font-semibold leading-tight text-wine-dark sm:text-[32px]">Record Reservation Deposit (20%)</h1>
                    <p class="mt-1 text-[12px] text-muted">
                        Couple: <b class="text-ink">{{ $booking->customer_name }}</b> · Event: <b class="text-ink">{{ $booking->event_name }}</b> ({{ $booking->event_date?->format('M j, Y') }})
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-3 rounded-xl bg-[#fbf3f1] px-4 py-3">
                    <span class="flex size-9 items-center justify-center rounded-full bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="lock" :size="17" /></span>
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Deposit Due (20%)</p>
                        <p class="font-serif text-[22px] font-semibold text-wine-dark">{{ $lkr($booking->deposit_amount) }}</p>
                    </div>
                </div>
            </div>
        </x-ws.card>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-[#f2c6c9] bg-[#fdeef0] px-4 py-3 text-[12px] font-medium text-[#9c2b2e]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('workspace.bookings.deposit.store', $booking) }}" class="grid items-start gap-5 xl:grid-cols-[minmax(0,420px)_1fr]">
            @csrf

            {{-- Left column summary --}}
            <div class="space-y-4">
                <x-ws.card class="p-5">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-[#8a6410]">{{ $booking->vendor_category_snapshot }}</p>
                    <h2 class="mt-1 font-serif text-[20px] font-semibold text-wine-dark">{{ $booking->vendor_name_snapshot }}</h2>
                    <p class="mt-1 text-[12px] font-medium text-ink">{{ $booking->package_name_snapshot }}</p>
                    <p class="mt-1 font-mono text-[11px] text-muted">Ref: {{ $booking->reference_code }}</p>

                    <dl class="mt-4 space-y-2 border-t border-line/70 pt-3 text-[12px]">
                        <div class="flex justify-between"><dt class="text-muted">Event Date</dt><dd class="font-semibold text-ink">{{ $booking->event_date?->format('M j, Y') }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Venue</dt><dd class="font-semibold text-ink">{{ $booking->venue_name }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Total Amount</dt><dd class="font-semibold text-ink">{{ $lkr($booking->total_amount) }}</dd></div>
                        <div class="flex justify-between rounded-lg bg-[#fff5f3] px-3 py-2 font-bold text-wine-dark"><dt>Deposit Due Now (20%)</dt><dd>{{ $lkr($booking->deposit_amount) }}</dd></div>
                        <div class="flex justify-between text-[11.5px]"><dt class="text-muted">Remaining Balance (80%)</dt><dd class="font-semibold text-ink">{{ $lkr($booking->balance_amount) }}</dd></div>
                    </dl>
                </x-ws.card>
            </div>

            {{-- Right column form --}}
            <x-ws.card class="space-y-5 p-5 sm:p-6">
                <x-ws.section-title title="Select Payment Method" sub="Core demo mode — no card numbers or CVV are ever collected or stored." />

                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($methods as $key => $m)
                        <label class="cursor-pointer rounded-xl border border-line/80 bg-[#fbf1ef] p-4 transition has-[:checked]:border-wine has-[:checked]:bg-[#fff5f3] has-[:checked]:ring-1 has-[:checked]:ring-wine/20">
                            <input type="radio" name="method" value="{{ $key }}" @checked(old('method', 'bank_transfer') === $key) class="sr-only">
                            <div class="flex items-start justify-between gap-2">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-wine-dark text-white"><x-ws.icon :name="$m['icon']" :size="15" /></span>
                                <x-ws.badge tone="gray" class="normal-case">{{ $m['tag'] }}</x-ws.badge>
                            </div>
                            <p class="mt-3 text-[12.5px] font-bold text-ink">{{ $m['label'] }}</p>
                            <p class="mt-1 text-[10.5px] leading-relaxed text-muted">{{ $m['sub'] }}</p>
                        </label>
                    @endforeach
                </div>

                <div class="rounded-xl bg-[#fdf1d6] p-4 text-[11.5px] leading-relaxed text-[#7a5a14]">
                    <b>Honest demo notice:</b> Online payment gateway integration is deferred. Submitting this form records your 20% deposit locally in the database so you can complete the confirmation, invoice, and vendor confirmation workflow. No real charge occurs.
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block text-[12px]">
                        <span class="mb-1 block font-semibold text-ink">Payer Name *</span>
                        <input name="payer_name" required value="{{ old('payer_name', $booking->customer_name) }}"
                               class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                    </label>
                    <label class="block text-[12px]">
                        <span class="mb-1 block font-semibold text-ink">Email for Receipt *</span>
                        <input name="payer_email" type="email" required value="{{ old('payer_email', $booking->customer_email) }}"
                               class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                    </label>
                    <label class="block text-[12px]">
                        <span class="mb-1 block font-semibold text-ink">Phone Number *</span>
                        <input name="payer_phone" required value="{{ old('payer_phone', $booking->customer_phone) }}"
                               class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                    </label>
                    <label class="block text-[12px]">
                        <span class="mb-1 block font-semibold text-ink">Bank / Slip Reference (optional)</span>
                        <input name="payer_reference" value="{{ old('payer_reference') }}" placeholder="e.g. CEFT-20261227"
                               class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                    </label>
                </div>

                <label class="flex cursor-pointer items-start gap-2.5 text-[11.5px] text-muted">
                    <input type="checkbox" name="terms_accepted" value="1" required class="mt-0.5 size-4 accent-wine-dark">
                    <span>I confirm recording the deposit of <b class="text-ink">{{ $lkr($booking->deposit_amount) }}</b> for <b class="text-ink">{{ $booking->reference_code }}</b>. I understand no real payment gateway charge is performed in this core workflow.</span>
                </label>

                <div class="flex flex-col gap-3 sm:flex-row">
                    <button type="submit" class="flex h-12 flex-1 items-center justify-center gap-2 rounded-lg bg-wine-dark px-4 text-[13px] font-semibold text-white transition hover:bg-wine-hover cursor-pointer">
                        <x-ws.icon name="lock" :size="14" /> Confirm Deposit Record ({{ $lkr($booking->deposit_amount) }})
                    </button>
                    <a href="{{ route('workspace.bookings.index') }}" class="flex h-12 items-center justify-center rounded-lg bg-chip-2 px-6 text-[13px] font-semibold text-ink hover:bg-[#efdfdc]">
                        Cancel &amp; Return
                    </a>
                </div>
            </x-ws.card>
        </form>
    @endif
</div>
@endsection
