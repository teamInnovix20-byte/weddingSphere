@extends('layouts.dashboard')

@section('title', 'My Bookings & Reservations — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    $user = auth()->user();
    try {
        $bookingsUrl = route('workspace.bookings.index');
        $checkoutUrl = route('workspace.bookings.checkout');
        $paymentSuccessUrl = route('workspace.bookings.payment-success');
        $invoicesUrl = route('workspace.bookings.invoices');
        $vendorsUrl = route('vendors.explore');
    } catch (\Throwable $e) {
        $bookingsUrl = '/workspace/bookings';
        $checkoutUrl = '/workspace/bookings/checkout';
        $paymentSuccessUrl = '/workspace/bookings/payment-success';
        $invoicesUrl = '/workspace/bookings/invoices';
        $vendorsUrl = '/vendors';
    }
    $requestUrl = $bookingsUrl.'?request=1';
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="bookings-app"
     data-bookings-app
     data-bookings-url="{{ $bookingsUrl }}"
     data-request-url="{{ $requestUrl }}"
     data-checkout-url="{{ $checkoutUrl }}"
     data-payment-success-url="{{ $paymentSuccessUrl }}"
     data-invoices-url="{{ $invoicesUrl }}"
     data-vendors-url="{{ $vendorsUrl }}">

    {{-- ============================================================
         MY BOOKINGS
         ============================================================ --}}
    <div id="bookings-list-view" class="space-y-6" data-bookings-list-view>
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
            <div>
                <p class="mb-1.5 flex flex-wrap items-center gap-2 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink">
                    <span class="size-1.5 rounded-full bg-[#8a5a1d]"></span> Your Wedding Bookings
                </p>
                <h1 class="font-serif text-[32px] font-semibold leading-tight tracking-tight text-wine-dark">My Bookings &amp; Reservations</h1>
                <p class="mt-1.5 max-w-2xl text-[12.5px] leading-relaxed text-muted">
                    Track your booking requests, vendor approvals, deposit payments and receipts in one place.
                </p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <x-ws.btn icon="printer" size="lg" id="print-bookings">Print Summary</x-ws.btn>
                <x-ws.btn variant="primary" icon="plus" size="lg" href="{{ $requestUrl }}">New Booking Request</x-ws.btn>
            </div>
        </div>

        <div id="bookings-banners" class="space-y-3" aria-live="polite"></div>

        {{-- KPIs --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ws.card class="p-4" hover>
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Total Bookings</p>
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="layers" :size="15" /></span>
                </div>
                <p class="mt-2 flex items-baseline gap-1.5 leading-none">
                    <span id="kpi-total" class="font-serif text-[26px] font-semibold text-wine-dark">—</span>
                    <span class="text-[11px] text-muted">Bookings</span>
                </p>
                <p id="kpi-total-sub" class="mt-1.5 text-[10.5px] font-medium text-muted">Loading your bookings…</p>
            </x-ws.card>

            <x-ws.card class="p-4" hover>
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Committed Amount</p>
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#f6e3e0] text-wine"><x-ws.icon name="wallet" :size="15" /></span>
                </div>
                <p id="kpi-committed" class="mt-2 font-serif text-[26px] font-semibold leading-none text-wine-dark">—</p>
                <p id="kpi-committed-sub" class="mt-1.5 text-[10.5px] font-medium text-muted">Accepted and confirmed bookings</p>
            </x-ws.card>

            <x-ws.card class="p-4" hover>
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Deposits Paid</p>
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#e0efe2] text-[#2f7544]"><x-ws.icon name="shield-check" :size="15" /></span>
                </div>
                <p id="kpi-paid" class="mt-2 font-serif text-[26px] font-semibold leading-none text-wine-dark">—</p>
                <p id="kpi-paid-sub" class="mt-1.5 text-[10.5px] font-medium text-[#2f7544]">Payments recorded</p>
            </x-ws.card>

            <x-ws.card class="p-4" hover>
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Action Required</p>
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="bell" :size="15" /></span>
                </div>
                <p id="kpi-action" class="mt-2 flex items-center gap-2 text-[15px] font-bold text-ink">
                    <span class="size-2.5 rounded-full bg-[#e0a030]"></span>
                    <span>—</span>
                </p>
                <p id="kpi-action-sub" class="mt-1.5 text-[10.5px] font-medium text-muted">Loading…</p>
            </x-ws.card>
        </div>

        {{-- Filters --}}
        <x-ws.card class="space-y-3 p-4">
            <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
                <div id="booking-tabs" class="flex flex-wrap gap-2" role="tablist" aria-label="Filter bookings by status"></div>
                <p class="inline-flex items-center gap-1.5 text-[11px] text-muted">
                    <x-ws.icon name="shield-check" :size="13" /> Booking data is saved in this browser for the demo
                </p>
            </div>
            <div class="grid gap-3 md:grid-cols-[1fr_auto_auto]">
                <label class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="14" /></span>
                    <input id="booking-search" type="search" placeholder="Search by vendor, package or booking reference..."
                           class="h-10 w-full rounded-lg bg-field pl-9 pr-3 text-[12px] outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15">
                </label>
                <button type="button" id="sort-btn"
                        class="inline-flex h-10 items-center justify-between gap-3 rounded-lg bg-field px-3 text-[11.5px] font-medium text-ink md:min-w-52">
                    <span id="sort-label">Sort: Nearest event date</span>
                    <x-ws.icon name="arrow-up-down" :size="12" class="text-muted" />
                </button>
                <button type="button" id="reset-filters"
                        class="hidden h-10 items-center justify-center rounded-lg bg-chip-2 px-4 text-[11.5px] font-semibold text-wine-dark transition hover:bg-[#efdfdc]">
                    Clear filters
                </button>
            </div>
            <p id="booking-count" class="text-[10.5px] text-muted"></p>
        </x-ws.card>

        {{-- Loading skeleton --}}
        <div id="booking-loading" class="space-y-4" aria-hidden="true">
            @for ($i = 0; $i < 2; $i++)
                <div class="flex animate-pulse flex-col gap-4 rounded-xl border border-line/80 bg-white p-4 md:flex-row md:items-center md:gap-5 md:p-5">
                    <div class="h-32 w-full rounded-lg bg-[#f3e7e4] md:w-[180px]"></div>
                    <div class="flex-1 space-y-2.5">
                        <div class="h-3 w-40 rounded bg-[#f3e7e4]"></div>
                        <div class="h-4 w-2/3 rounded bg-[#f3e7e4]"></div>
                        <div class="h-3 w-1/2 rounded bg-[#f3e7e4]"></div>
                    </div>
                    <div class="h-16 w-full rounded-lg bg-[#f3e7e4] md:w-[220px]"></div>
                </div>
            @endfor
        </div>

        {{-- Booking cards --}}
        <div id="booking-list" class="hidden space-y-4" data-booking-list></div>

        {{-- Empty state --}}
        <div id="booking-empty" class="hidden rounded-2xl border border-dashed border-line bg-white px-6 py-14 text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#fbf1ef] text-wine"><x-ws.icon name="calendar" :size="20" /></span>
            <h2 class="mt-3 font-serif text-[20px] font-semibold text-wine-dark">No bookings match your search</h2>
            <p class="mx-auto mt-1 max-w-md text-[12px] leading-relaxed text-muted">Try another status, search word or clear the filters to see all of your bookings.</p>
        </div>

        {{-- CTA --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-wine-dark via-wine to-[#8a3a55] p-6 text-white sm:p-7">
            <div class="relative flex flex-col items-start justify-between gap-5 sm:flex-row sm:items-center">
                <div class="max-w-2xl">
                    <p class="inline-flex items-center gap-2 text-[10px] font-bold uppercase tracking-[.1em] text-[#f0cf8a]"><x-ws.icon name="sparkles" :size="14" /> Book another wedding service</p>
                    <h2 class="mt-2 font-serif text-[24px] font-semibold leading-snug">Need to book your remaining wedding categories?</h2>
                    <p class="mt-1 text-[12px] leading-relaxed text-white/70">Browse verified vendors, choose a package and send a new booking request. You can track every update here.</p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2.5">
                    <x-ws.btn size="lg" href="{{ $vendorsUrl }}">Explore Vendors</x-ws.btn>
                    <x-ws.btn size="lg" iconRight="arrow-right" class="!bg-[#8a5a1d] !text-white shadow-lg hover:!bg-[#744a16]" href="{{ $requestUrl }}">New Booking Request</x-ws.btn>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================
         NEW BOOKING REQUEST (rendered in the same page, ?request=1)
         ============================================================ --}}
    <section id="booking-request-view" class="hidden space-y-5" data-booking-request-view aria-labelledby="request-heading">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
            <div>
                <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">
                    <a href="{{ $bookingsUrl }}" class="hover:text-wine">My Bookings</a>
                    <span>/</span>
                    <span class="text-ink">New Booking Request</span>
                </p>
                <h1 id="request-heading" class="mt-1.5 font-serif text-[30px] font-semibold leading-tight tracking-tight text-wine-dark sm:text-[34px]">Submit Booking Request</h1>
                <p class="mt-1.5 max-w-2xl text-[12.5px] leading-relaxed text-muted">
                    Choose a vendor and package, add your wedding details and send the request. The vendor will accept or reject it before any payment is available.
                </p>
            </div>
            <a href="{{ $bookingsUrl }}" class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-wine-dark hover:underline">
                <x-ws.icon name="chevron-left" :size="14" /> Back to My Bookings
            </a>
        </div>

        <form id="booking-request-form" class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_380px]" novalidate>
            <div class="space-y-5">
                <div id="request-error-summary" role="alert" class="hidden rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]"></div>

                {{-- 1. Vendor & package --}}
                <x-ws.card class="p-5 sm:p-6">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-[#f6e3e0] text-[11px] font-bold text-wine">1</span>
                        <div>
                            <h2 class="font-serif text-[19px] font-semibold text-wine-dark">Vendor &amp; Package</h2>
                            <p class="text-[11px] text-muted">Choose who you want to book and the package you need.</p>
                        </div>
                    </div>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="req-vendor" class="mb-1 block text-[11px] font-semibold text-ink">Vendor <span class="text-[#c43d4b]">*</span></label>
                            <select id="req-vendor" name="vendor"
                                    class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                                <option value="">Choose a vendor</option>
                            </select>
                            <p data-error-for="vendor" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div>
                            <label for="req-package" class="mb-1 block text-[11px] font-semibold text-ink">Package <span class="text-[#c43d4b]">*</span></label>
                            <select id="req-package" name="package"
                                    class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                                <option value="">Choose a vendor first</option>
                            </select>
                            <p data-error-for="package" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                    </div>
                    <div id="req-vendor-preview" class="mt-3"></div>
                    <div id="req-package-preview" class="mt-2.5"></div>
                </x-ws.card>

                {{-- 2. Wedding details --}}
                <x-ws.card class="p-5 sm:p-6">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-[#f6e3e0] text-[11px] font-bold text-wine">2</span>
                        <div>
                            <h2 class="font-serif text-[19px] font-semibold text-wine-dark">Wedding Date &amp; Event Details</h2>
                            <p class="text-[11px] text-muted">Tell the vendor when and where the event will take place.</p>
                        </div>
                    </div>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="req-date" class="mb-1 block text-[11px] font-semibold text-ink">Wedding date <span class="text-[#c43d4b]">*</span></label>
                            <input id="req-date" name="wedding_date" type="date"
                                   class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                            <p data-error-for="weddingDate" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div>
                            <label for="req-start-time" class="mb-1 block text-[11px] font-semibold text-ink">Start time <span class="text-[#c43d4b]">*</span></label>
                            <input id="req-start-time" name="start_time" type="time" value="09:00"
                                   class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                            <p data-error-for="startTime" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div>
                            <label for="req-event-name" class="mb-1 block text-[11px] font-semibold text-ink">Event name <span class="text-[#c43d4b]">*</span></label>
                            <input id="req-event-name" name="event_name" type="text" placeholder="e.g. Main Poruwa Ceremony &amp; Reception"
                                   class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15">
                            <p data-error-for="eventName" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div>
                            <label for="req-guests" class="mb-1 block text-[11px] font-semibold text-ink">Expected guests <span class="text-[#c43d4b]">*</span></label>
                            <input id="req-guests" name="guests" type="number" min="1" max="5000" value="120"
                                   class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                            <p data-error-for="guests" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="req-venue" class="mb-1 block text-[11px] font-semibold text-ink">Venue or city <span class="text-[#c43d4b]">*</span></label>
                            <input id="req-venue" name="venue" type="text" placeholder="e.g. Heritage Tea Estate, Nuwara Eliya"
                                   class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15">
                            <p data-error-for="venue" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                    </div>
                </x-ws.card>

                {{-- 3. Add-ons --}}
                <x-ws.card class="p-5 sm:p-6">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-[#f6e3e0] text-[11px] font-bold text-wine">3</span>
                        <div>
                            <h2 class="font-serif text-[19px] font-semibold text-wine-dark">Optional Add-ons</h2>
                            <p class="text-[11px] text-muted">Tick any extras you want. The package total and deposit will update below.</p>
                        </div>
                    </div>
                    <div id="req-addons" class="mt-4 grid gap-2.5 sm:grid-cols-2"></div>
                </x-ws.card>

                {{-- 4. Customer details --}}
                <x-ws.card class="p-5 sm:p-6">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-[#f6e3e0] text-[11px] font-bold text-wine">4</span>
                        <div>
                            <h2 class="font-serif text-[19px] font-semibold text-wine-dark">Your Details &amp; Notes</h2>
                            <p class="text-[11px] text-muted">The vendor will use these details to contact you about the request.</p>
                        </div>
                    </div>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="req-name" class="mb-1 block text-[11px] font-semibold text-ink">Full name <span class="text-[#c43d4b]">*</span></label>
                            <input id="req-name" name="name" type="text" value="{{ old('name', $user->name ?? '') }}" autocomplete="name"
                                   class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                            <p data-error-for="name" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div>
                            <label for="req-email" class="mb-1 block text-[11px] font-semibold text-ink">Email <span class="text-[#c43d4b]">*</span></label>
                            <input id="req-email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" autocomplete="email"
                                   class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                            <p data-error-for="email" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="req-phone" class="mb-1 block text-[11px] font-semibold text-ink">Phone <span class="text-[#c43d4b]">*</span></label>
                            <input id="req-phone" name="phone" type="tel" value="{{ old('phone', '') }}" placeholder="+94 77 123 4567" autocomplete="tel"
                                   class="h-11 w-full rounded-lg bg-field px-3 text-[12px] font-medium text-ink outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15">
                            <p data-error-for="phone" class="mt-1 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="req-notes" class="mb-1 block text-[11px] font-semibold text-ink">Notes for the vendor <span class="font-normal text-muted">(optional)</span></label>
                            <textarea id="req-notes" name="notes" rows="3" placeholder="Share any event details, timing needs or special requests."
                                      class="w-full rounded-lg bg-field px-3 py-2.5 text-[12px] font-medium text-ink outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15"></textarea>
                        </div>
                    </div>
                </x-ws.card>

                {{-- Confirmation --}}
                <x-ws.card class="p-5">
                    <label class="flex cursor-pointer items-start gap-2.5 text-[11.5px] leading-relaxed text-muted">
                        <input id="req-terms" type="checkbox" class="mt-0.5 size-4 shrink-0 accent-[#732f46]">
                        <span>I understand this is a booking request. The vendor must accept it first, and no payment is taken until I pay the deposit from My Bookings.</span>
                    </label>
                    <p data-error-for="terms" class="mt-1.5 hidden text-[10.5px] font-medium text-[#c43d4b]"></p>
                </x-ws.card>
            </div>

            {{-- Sticky summary --}}
            <div class="space-y-4 xl:sticky xl:top-6">
                <x-ws.card class="border-[#f0d9a8] bg-gradient-to-br from-[#fffaf0] to-[#fff4df] p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="hourglass" :size="17" /></span>
                        <div>
                            <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-gold-ink">Status after submission</p>
                            <p class="font-serif text-[17px] font-semibold text-wine-dark">Pending Approval</p>
                            <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">The vendor will review your request. You can pay the 20% deposit only after it is accepted.</p>
                        </div>
                    </div>
                </x-ws.card>

                <x-ws.card class="p-5">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Price Breakdown</h2>
                        <span class="text-[9.5px] font-medium text-muted">Currency: LKR</span>
                    </div>
                    <dl class="mt-3 space-y-2 text-[11.5px]">
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">Package</dt>
                            <dd id="summary-package" class="font-semibold text-ink">—</dd>
                        </div>
                        <div class="space-y-1.5" id="summary-addons"></div>
                        <div class="flex justify-between gap-3 border-t border-line/70 pt-2">
                            <dt class="text-muted">Total booking amount</dt>
                            <dd id="summary-total" class="font-bold text-ink">—</dd>
                        </div>
                    </dl>
                    <div class="mt-3 rounded-xl bg-[#fbf1ef] p-3.5">
                        <div class="flex items-end justify-between gap-3">
                            <div>
                                <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Deposit after approval (20%)</p>
                                <p class="text-[10px] text-muted">Balance later: <span id="summary-balance" class="font-semibold text-ink">—</span></p>
                            </div>
                            <p id="summary-deposit" class="font-serif text-[22px] font-semibold leading-none text-wine-dark">—</p>
                        </div>
                        <p class="mt-2 flex items-start gap-1.5 text-[10px] leading-relaxed text-[#7a5a14]">
                            <span class="mt-0.5"><x-ws.icon name="lock" :size="11" /></span>
                            Due now: LKR 0. No payment is taken when you submit this request.
                        </p>
                    </div>

                    <button type="submit" id="req-submit"
                            class="mt-4 flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-wine-dark px-4 text-[12.5px] font-semibold text-white transition hover:bg-wine-hover hover:shadow-lg hover:shadow-wine/20 disabled:cursor-not-allowed">
                        <x-ws.icon name="send" :size="14" />
                        <span id="req-submit-label">Submit Booking Request</span>
                    </button>
                    <a href="{{ $bookingsUrl }}" class="mt-2.5 flex h-10 w-full items-center justify-center rounded-lg bg-chip-2 px-4 text-[12px] font-semibold text-ink transition hover:bg-[#efdfdc]">Cancel and go back</a>
                    <p class="mt-3 text-center text-[10px] leading-relaxed text-muted">You will be taken to My Bookings after submitting.</p>
                </x-ws.card>

                <div class="rounded-xl border border-line/70 bg-white p-4 text-[10.5px] leading-relaxed text-muted">
                    <p class="flex items-center gap-1.5 font-bold text-ink"><x-ws.icon name="shield-check" :size="13" class="text-wine" /> What happens next?</p>
                    <ol class="mt-2 list-decimal space-y-1 pl-4">
                        <li>Your request appears in My Bookings as Pending Approval.</li>
                        <li>The vendor accepts or rejects it from their dashboard.</li>
                        <li>If accepted, you can pay the deposit and view the receipt.</li>
                    </ol>
                </div>
            </div>
        </form>
    </section>
</div>
@endsection
