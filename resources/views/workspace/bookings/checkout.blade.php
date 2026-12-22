@extends('layouts.dashboard')

@section('title', 'Pay Reservation Deposit — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    try {
        $bookingsUrl = route('workspace.bookings.index');
        $paymentSuccessUrl = route('workspace.bookings.payment-success');
        $invoicesUrl = route('workspace.bookings.invoices');
    } catch (\Throwable $e) {
        $bookingsUrl = '/workspace/bookings';
        $paymentSuccessUrl = '/workspace/bookings/payment-success';
        $invoicesUrl = '/workspace/bookings/invoices';
    }
@endphp

<div class="mx-auto max-w-[1400px] space-y-5" id="checkout-app"
     data-checkout-app
     data-bookings-url="{{ $bookingsUrl }}"
     data-payment-success-url="{{ $paymentSuccessUrl }}"
     data-invoices-url="{{ $invoicesUrl }}">

    {{-- Loading skeleton --}}
    <div id="checkout-loading" class="space-y-5" aria-hidden="true">
        <div class="animate-pulse rounded-2xl border border-line/70 bg-white p-6">
            <div class="h-3 w-48 rounded bg-[#f3e7e4]"></div>
            <div class="mt-4 h-8 w-2/3 rounded bg-[#f3e7e4]"></div>
            <div class="mt-2 h-3 w-1/2 rounded bg-[#f3e7e4]"></div>
        </div>
        <div class="grid gap-5 xl:grid-cols-[minmax(0,420px)_1fr]">
            <div class="h-72 animate-pulse rounded-2xl border border-line/70 bg-white"></div>
            <div class="h-96 animate-pulse rounded-2xl border border-line/70 bg-white"></div>
        </div>
    </div>

    {{-- Guard / blocked / not found state --}}
    <div id="checkout-guard" class="hidden"></div>

    {{-- Payment content (only for accepted unpaid bookings) --}}
    <div id="checkout-content" class="hidden space-y-5">
        <x-ws.card class="relative overflow-hidden bg-gradient-to-r from-white via-white to-[#fdf0d4] p-5 sm:p-6">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                <div class="min-w-0">
                    <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">
                        <a href="{{ $bookingsUrl }}" class="hover:text-wine">My Bookings</a>
                        <span>/</span>
                        <span class="font-semibold text-wine" id="co-ref-breadcrumb">WS-BK-0000</span>
                        <span>/</span>
                        <span class="text-ink">Pay Deposit</span>
                    </p>
                    <x-ws.badge tone="gold" icon="shield-check" class="mt-2 normal-case">Demo payment · No real money is taken</x-ws.badge>
                    <h1 class="mt-2 font-serif text-[27px] font-semibold leading-tight text-wine-dark sm:text-[32px]">Escrow Milestone 1: Reservation Deposit</h1>
                    <p class="mt-1 text-[12px] text-muted">
                        Couple: <b class="text-ink" id="co-customer">—</b> · Event: <b class="text-ink" id="co-event-heading">—</b> (<span id="co-date-heading">—</span>)
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-3 rounded-xl bg-[#fbf3f1] px-4 py-3">
                    <span class="flex size-9 items-center justify-center rounded-full bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="lock" :size="17" /></span>
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Deposit due now (20%)</p>
                        <p class="font-serif text-[20px] font-semibold text-wine-dark" id="co-deposit-chip">—</p>
                    </div>
                </div>
            </div>
            <ul class="mt-4 flex flex-col gap-2 rounded-lg bg-[#fbf3f1] px-4 py-2 text-[10.5px] text-muted sm:flex-row sm:items-center sm:gap-5">
                <li class="inline-flex items-center gap-1.5 font-medium text-[#2f7544]"><x-ws.icon name="circle-check" :size="12" /> Booking accepted by the vendor</li>
                <li class="inline-flex items-center gap-1.5"><x-ws.icon name="lock" :size="12" /> Payment amount matches My Bookings</li>
                <li class="inline-flex items-center gap-1.5"><x-ws.icon name="shield-check" :size="12" /> Demo only · No real charge is made</li>
            </ul>
        </x-ws.card>

        <form id="checkout-form" class="grid items-start gap-5 xl:grid-cols-[minmax(0,420px)_1fr]" novalidate>
            {{-- Left column --}}
            <div class="space-y-5">
                <x-ws.card class="p-4">
                    <div class="flex gap-3">
                        <div class="relative size-[72px] shrink-0 overflow-hidden rounded-lg bg-gradient-to-br from-[#b9803a] to-[#5c3a1a]">
                            <span class="absolute inset-0 flex items-center justify-center font-serif text-[16px] font-semibold text-white/90" id="co-vendor-initials">WS</span>
                            <img id="co-vendor-img" alt="" class="relative size-full object-cover">
                        </div>
                        <div class="min-w-0">
                            <p class="text-[9px] font-bold uppercase tracking-[.08em] text-[#8a6410]" id="co-vendor-cat">Vendor</p>
                            <h3 class="font-serif text-[16px] font-semibold leading-tight text-wine-dark" id="co-vendor-name">—</h3>
                            <p class="text-[11px] text-muted" id="co-vendor-tagline">—</p>
                        </div>
                    </div>
                    <div class="mt-3 rounded-lg bg-[#fbf3f1] p-3 text-[11px]">
                        <div class="flex justify-between gap-3">
                            <span><span class="text-muted">Selected package</span><br><b class="text-ink" id="co-package-name">—</b></span>
                            <span class="shrink-0 text-right text-muted">Ref: <b class="font-mono text-wine" id="co-ref">—</b></span>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5" id="co-addons"></div>
                    </div>
                    <dl class="mt-3 grid gap-1.5 text-[11px] sm:grid-cols-2">
                        <div class="rounded-lg border border-line/70 px-3 py-2">
                            <dt class="inline-flex items-center gap-1.5 text-[10px] text-muted"><x-ws.icon name="calendar" :size="11" /> Wedding date</dt>
                            <dd class="mt-0.5 font-semibold text-ink" id="co-date-detail">—</dd>
                        </div>
                        <div class="rounded-lg border border-line/70 px-3 py-2">
                            <dt class="inline-flex items-center gap-1.5 text-[10px] text-muted"><x-ws.icon name="map-pin" :size="11" /> Venue</dt>
                            <dd class="mt-0.5 font-semibold text-ink" id="co-venue">—</dd>
                        </div>
                    </dl>
                </x-ws.card>

                <x-ws.card class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-2">
                        <x-ws.section-title title="Payment Plan" sub="How the booking amount is split" />
                        <x-ws.badge tone="green" class="normal-case">Accepted</x-ws.badge>
                    </div>
                    <div class="mt-4 space-y-2.5">
                        <div class="rounded-xl border border-wine/15 bg-[#fff5f3] p-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <x-ws.badge tone="wine" class="normal-case">Milestone 1 · Due Now</x-ws.badge>
                                    <p class="mt-1.5 text-[13px] font-bold text-ink">Reservation deposit (20%)</p>
                                </div>
                                <p class="font-serif text-[17px] font-semibold text-wine-dark" id="co-deposit-amount">—</p>
                            </div>
                            <p class="mt-1 text-[10.5px] leading-relaxed text-muted">Paying this deposit confirms your booking with the vendor for the selected date.</p>
                        </div>
                        <div class="rounded-xl bg-[#fbf1ef] p-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <x-ws.badge tone="gray" class="normal-case">Milestone 2 · Later</x-ws.badge>
                                    <p class="mt-1.5 text-[13px] font-bold text-ink">Remaining balance (80%)</p>
                                </div>
                                <p class="font-serif text-[17px] font-semibold text-ink" id="co-balance-amount">—</p>
                            </div>
                            <p class="mt-1 text-[10.5px] leading-relaxed text-muted">Shown in your invoice and paid separately. It is not charged in this step.</p>
                        </div>
                    </div>

                    <dl class="mt-3 space-y-1.5 rounded-xl bg-[#f6ebe8] p-4 text-[11.5px]">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Total booking amount</dt><dd class="font-semibold text-ink" id="co-total-amount">—</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Balance due later</dt><dd class="font-semibold text-ink">− <span id="co-balance-detail">—</span></dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-[#2f7544]">Processing fee</dt><dd class="font-bold text-[#2f7544]">LKR 0 (waived)</dd></div>
                        <div class="flex items-end justify-between gap-3 border-t border-line pt-3">
                            <dt><span class="font-serif text-[16px] font-semibold text-wine-dark">Total payable now</span><br><span class="text-[9.5px] text-muted">Demo deposit payment</span></dt>
                            <dd class="font-serif text-[26px] font-semibold text-wine-dark" id="co-payable-amount">—</dd>
                        </div>
                    </dl>
                </x-ws.card>
            </div>

            {{-- Right column --}}
            <div class="space-y-5">
                <x-ws.card class="p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <x-ws.section-title title="Choose Payment Method" sub="Pick how you would like to pay the deposit in this demo." />
                        <span class="inline-flex shrink-0 items-center gap-1 text-[10px] font-medium text-[#2f7544]"><x-ws.icon name="lock" :size="11" /> Demo checkout</span>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Payment method" id="checkout-methods">
                        <button type="button" role="radio" data-method="card" data-tag="Card" aria-checked="true"
                                class="group rounded-xl border border-wine/25 bg-[#fff5f3] p-4 text-left ring-1 ring-wine/10 transition">
                            <div class="flex items-start justify-between gap-2">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-wine-dark text-white"><x-ws.icon name="credit-card" :size="15" /></span>
                                <span data-method-tag class="inline-flex items-center rounded-full bg-wine-dark px-2 py-[3px] text-[9.5px] font-bold uppercase text-white">Selected</span>
                            </div>
                            <p class="mt-3 text-[13px] font-bold text-ink">Visa / Mastercard</p>
                            <p class="text-[10.5px] leading-relaxed text-muted">Pay with a local or international card (simulated).</p>
                            <p class="mt-2 flex flex-wrap gap-1.5"><x-ws.badge tone="outline" class="normal-case">Visa</x-ws.badge><x-ws.badge tone="outline" class="normal-case">Mastercard</x-ws.badge></p>
                        </button>
                        <button type="button" role="radio" data-method="ceft" data-tag="Bank" aria-checked="false"
                                class="group rounded-xl border border-transparent bg-[#fbf1ef] p-4 text-left transition hover:border-wine/20">
                            <div class="flex items-start justify-between gap-2">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-wine-dark text-white"><x-ws.icon name="landmark" :size="15" /></span>
                                <span data-method-tag class="inline-flex items-center rounded-full bg-[#efe5e3] px-2 py-[3px] text-[9.5px] font-bold uppercase text-[#4a3a3f]">Bank</span>
                            </div>
                            <p class="mt-3 text-[13px] font-bold text-ink">Bank Transfer</p>
                            <p class="text-[10.5px] leading-relaxed text-muted">Direct bank transfer using your booking reference (simulated).</p>
                            <p class="mt-2 flex flex-wrap gap-1.5"><x-ws.badge tone="outline" class="normal-case">Local banks</x-ws.badge></p>
                        </button>
                        <button type="button" role="radio" data-method="qr" data-tag="QR" aria-checked="false"
                                class="group rounded-xl border border-transparent bg-[#fbf1ef] p-4 text-left transition hover:border-wine/20">
                            <div class="flex items-start justify-between gap-2">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-wine-dark text-white"><x-ws.icon name="qr-code" :size="15" /></span>
                                <span data-method-tag class="inline-flex items-center rounded-full bg-[#efe5e3] px-2 py-[3px] text-[9.5px] font-bold uppercase text-[#4a3a3f]">QR</span>
                            </div>
                            <p class="mt-3 text-[13px] font-bold text-ink">QR Payment</p>
                            <p class="text-[10.5px] leading-relaxed text-muted">Scan a QR code with a banking app (simulated).</p>
                            <p class="mt-2 flex flex-wrap gap-1.5"><x-ws.badge tone="outline" class="normal-case">Mobile banking</x-ws.badge></p>
                        </button>
                        <button type="button" role="radio" data-method="intl" data-tag="Global" aria-checked="false"
                                class="group rounded-xl border border-transparent bg-[#fbf1ef] p-4 text-left transition hover:border-wine/20">
                            <div class="flex items-start justify-between gap-2">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-wine-dark text-white"><x-ws.icon name="globe" :size="15" /></span>
                                <span data-method-tag class="inline-flex items-center rounded-full bg-[#efe5e3] px-2 py-[3px] text-[9.5px] font-bold uppercase text-[#4a3a3f]">Global</span>
                            </div>
                            <p class="mt-3 text-[13px] font-bold text-ink">International Card</p>
                            <p class="text-[10.5px] leading-relaxed text-muted">Pay from overseas with currency conversion (simulated).</p>
                            <p class="mt-2 flex flex-wrap gap-1.5"><x-ws.badge tone="outline" class="normal-case">Multi-currency</x-ws.badge></p>
                        </button>
                    </div>

                    <div class="mt-4 flex items-start gap-3 rounded-xl bg-[#fdf1d6] p-4">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fbe3a8] text-[#8a6410]"><x-ws.icon name="shield" :size="15" /></span>
                        <div>
                            <p class="text-[12.5px] font-bold text-ink">This is a demo payment</p>
                            <p class="text-[10.5px] leading-relaxed text-muted">No real card details are needed and no money is sent anywhere. Clicking confirm safely records the payment in this browser so you can see the full workflow.</p>
                        </div>
                    </div>

                    <div id="co-error-summary" role="alert" class="mt-4 hidden rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]"></div>

                    <h3 class="mt-5 text-[13px] font-bold text-ink">Payer Details</h3>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="co-payer-name" class="mb-1 block text-[10.5px] font-semibold text-muted">Full name <span class="text-[#c43d4b]">*</span></label>
                            <input id="co-payer-name" type="text" autocomplete="name"
                                   class="h-11 w-full rounded-lg bg-[#fbf1ef] px-3 text-[12.5px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                            <p data-co-error="payerName" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div>
                            <label for="co-payer-email" class="mb-1 block text-[10.5px] font-semibold text-muted">Email for receipt <span class="text-[#c43d4b]">*</span></label>
                            <input id="co-payer-email" type="email" autocomplete="email"
                                   class="h-11 w-full rounded-lg bg-[#fbf1ef] px-3 text-[12.5px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                            <p data-co-error="payerEmail" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div>
                            <label for="co-payer-phone" class="mb-1 block text-[10.5px] font-semibold text-muted">Phone number <span class="text-[#c43d4b]">*</span></label>
                            <input id="co-payer-phone" type="tel" autocomplete="tel"
                                   class="h-11 w-full rounded-lg bg-[#fbf1ef] px-3 text-[12.5px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                            <p data-co-error="payerPhone" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div>
                            <label for="co-city" class="mb-1 block text-[10.5px] font-semibold text-muted">Billing city <span class="font-normal">(optional)</span></label>
                            <input id="co-city" type="text" autocomplete="address-level2"
                                   class="h-11 w-full rounded-lg bg-[#fbf1ef] px-3 text-[12.5px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                        </div>
                    </div>

                    <label class="mt-4 flex cursor-pointer items-start gap-2.5 text-[11px] leading-relaxed text-muted">
                        <input id="co-terms" type="checkbox" class="mt-0.5 size-4 shrink-0 accent-[#732f46]">
                        <span>I confirm that I want to pay the deposit of <b class="text-ink" id="co-terms-amount">—</b> for booking <b class="text-ink" id="co-terms-ref">—</b>. I understand this is a simulated payment for this demo.</span>
                    </label>
                    <p data-co-error="terms" class="mt-1.5 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>

                    <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                        <button type="submit" id="co-pay-btn"
                                class="flex h-12 flex-1 items-center justify-center gap-2 rounded-lg bg-wine-dark px-4 text-[13px] font-semibold text-white transition hover:bg-wine-hover hover:shadow-lg hover:shadow-wine/25 disabled:cursor-not-allowed disabled:opacity-60">
                            <x-ws.icon name="lock" :size="14" /> <span id="co-pay-label">Confirm Payment</span>
                        </button>
                        <a href="{{ $bookingsUrl }}" class="flex h-12 items-center justify-center rounded-lg bg-chip-2 px-6 text-[13px] font-semibold text-ink transition hover:bg-[#efdfdc]">Cancel &amp; Return</a>
                    </div>
                </x-ws.card>
            </div>
        </form>

        <div class="grid gap-3 md:grid-cols-3">
            <x-ws.card class="flex gap-3 p-4" hover>
                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#fbf1ef] text-wine"><x-ws.icon name="circle-check" :size="16" /></span>
                <div><p class="text-[12.5px] font-bold text-ink">Booking already accepted</p><p class="text-[10.5px] leading-relaxed text-muted">Payment opens only after the vendor accepts your request.</p></div>
            </x-ws.card>
            <x-ws.card class="flex gap-3 p-4" hover>
                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#fbf1ef] text-wine"><x-ws.icon name="shield-check" :size="16" /></span>
                <div><p class="text-[12.5px] font-bold text-ink">One payment only</p><p class="text-[10.5px] leading-relaxed text-muted">Once paid, the deposit button is replaced with your receipt and invoice.</p></div>
            </x-ws.card>
            <x-ws.card class="flex gap-3 p-4" hover>
                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#fbf1ef] text-wine"><x-ws.icon name="receipt" :size="16" /></span>
                <div><p class="text-[12.5px] font-bold text-ink">Records update together</p><p class="text-[10.5px] leading-relaxed text-muted">My Bookings, the confirmation page and invoices all use the same reference.</p></div>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection
