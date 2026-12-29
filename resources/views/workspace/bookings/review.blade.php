@extends('layouts.dashboard')

@section('title', 'Submit Verified Artisan Review - WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    $lkr = fn ($n) => 'LKR '.number_format((float) ($n ?? 0));
@endphp

<div class="mx-auto max-w-[1180px] space-y-6" id="review-app">

    <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">
        Bride &amp; Groom Workspace <x-ws.icon name="chevron-right" :size="9" />
        <a href="{{ route('workspace.bookings.index') }}" class="hover:text-wine">My Bookings</a>
        <x-ws.icon name="chevron-right" :size="9" />
        @if ($booking)
            <span class="font-mono font-semibold text-wine">#{{ $booking->reference_code }}</span>
            <x-ws.icon name="chevron-right" :size="9" />
        @endif
        <span class="text-ink">Submit Verified Review</span>
    </p>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-3 text-[12px] font-medium text-[#1f5a2c]">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-[#f2c6c9] bg-[#fdeef0] px-4 py-3 text-[12px] font-medium text-[#9c2b2e]">
            {{ $errors->first() }}
        </div>
    @endif

    @if ($booking)
        <x-ws.page-header eyebrow="Verified Booking Review" title="Submit Verified Artisan Review"
            subtitle="Share your genuine experience with {{ $booking->vendor_name_snapshot }} from booking {{ $booking->reference_code }}. Your review is saved against this verified booking.">
            <x-ws.badge tone="green" dot class="normal-case">Booking Verified</x-ws.badge>
            <x-ws.badge tone="gold" class="normal-case">{{ $booking->statusMeta()['label'] }}</x-ws.badge>
        </x-ws.page-header>

        {{-- Artisan / booking summary --}}
        <x-ws.card class="flex flex-col justify-between gap-4 p-5 lg:flex-row lg:items-center">
            <div class="flex items-center gap-4">
                <div class="relative flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-[#b9803a] to-[#5c3a1a] font-serif text-[20px] font-semibold text-white/90">
                    <span>{{ strtoupper(mb_substr($booking->vendor_name_snapshot, 0, 1)) }}</span>
                    @if ($booking->vendor?->cover_image_url)
                        <img src="{{ $booking->vendor->cover_image_url }}" alt="" class="absolute inset-0 size-full object-cover" onerror="this.style.display='none'">
                    @endif
                </div>
                <div>
                    <p class="flex flex-wrap items-center gap-2"><span class="font-serif text-[20px] font-semibold text-wine-dark">{{ $booking->vendor_name_snapshot }}</span><x-ws.badge tone="gray" class="normal-case font-medium">{{ $booking->vendor_category_snapshot }}</x-ws.badge></p>
                    <p class="text-[11.5px] text-muted">Package: <b class="text-ink">{{ $booking->package_name_snapshot }}</b></p>
                    <p class="mt-0.5 flex flex-wrap gap-x-4 gap-y-1 text-[10.5px] text-muted">
                        <span class="inline-flex items-center gap-1"><x-ws.icon name="calendar" :size="11" class="text-wine" /> {{ $booking->event_date?->format('M j, Y') }}</span>
                        <span class="inline-flex items-center gap-1"><x-ws.icon name="map-pin" :size="11" class="text-wine" /> {{ $booking->venue_name }}</span>
                        <span class="inline-flex items-center gap-1"><x-ws.icon name="receipt" :size="11" class="text-wine" /> Ref: <b class="font-mono text-ink">{{ $booking->reference_code }}</b></span>
                    </p>
                </div>
            </div>
            <div class="lg:text-right">
                <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Booking Total</p>
                <p class="font-serif text-[24px] font-semibold text-wine-dark">{{ $lkr($booking->total_amount) }}</p>
                <p class="text-[10.5px] text-[#2f7544]">{{ $lkr($booking->deposit_amount) }} deposit recorded</p>
                <x-ws.badge tone="gold" icon="badge-check" class="mt-1 normal-case">Verified Couple Review Eligible</x-ws.badge>
            </div>
        </x-ws.card>

        <div class="grid items-start gap-5 lg:grid-cols-[1fr_300px]">
            <form method="POST" action="{{ route('workspace.bookings.review.store') }}" class="space-y-5" id="review-form">
                @csrf
                <input type="hidden" name="reference_code" value="{{ $booking->reference_code }}">
                <input type="hidden" name="rating" id="rating-input" value="{{ old('rating', 5) }}">

                <x-ws.card class="p-6">
                    <div class="flex items-start justify-between"><div><p class="text-[9.5px] font-bold uppercase tracking-[.09em] text-gold-ink">Criterion 01</p><h2 class="font-serif text-[22px] font-semibold text-wine-dark">Overall Experience</h2><p class="mt-1 max-w-lg text-[11.5px] text-muted">Reflect on the artisan's overall professionalism, punctuality, and quality of service for this booking.</p></div></div>
                    <div class="mt-4 flex items-center justify-between rounded-xl bg-[#fbf3f1] px-5 py-4">
                        <div class="flex gap-1" data-stars="overall" role="radiogroup" aria-label="Overall rating">@for ($i = 1; $i <= 5; $i++)<button type="button" data-star="{{ $i }}" aria-label="{{ $i }} stars"><x-ws.icon name="star" :size="28" class="fill-[#e0a030] text-[#e0a030]" /></button>@endfor</div>
                        <div class="text-right"><p class="font-serif text-[28px] font-semibold text-wine-dark"><span id="overall-score">5.0</span> <span class="text-base text-muted">/ 5.0</span></p><p class="mt-1 text-[10px] font-bold uppercase tracking-[.04em] text-[#8a6410]" id="overall-label">Exceptional &amp; Flawless Heritage Execution</p></div>
                    </div>
                    @error('rating')<p class="mt-2 text-[11px] font-medium text-[#b3262f]">{{ $message }}</p>@enderror
                </x-ws.card>

                <x-ws.card class="p-6">
                    <div class="flex items-start justify-between"><div><p class="text-[9.5px] font-bold uppercase tracking-[.09em] text-gold-ink">Criterion 02</p><h2 class="font-serif text-[22px] font-semibold text-wine-dark">Written Testimonial</h2></div><x-ws.badge tone="green" class="normal-case">Verified Badge Eligible</x-ws.badge></div>
                    <label class="mt-4 block"><span class="text-[11px] font-bold text-ink">Review Title</span><input id="r-title" name="title" value="{{ old('title') }}" required maxlength="180" class="mt-1.5 h-11 w-full rounded-lg bg-[#fbf3f1] px-3 text-[12.5px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15" placeholder="Summarize your experience"></label>
                    @error('title')<p class="mt-1 text-[11px] font-medium text-[#b3262f]">{{ $message }}</p>@enderror
                    <div class="mt-4 flex items-center justify-between"><span class="text-[11px] font-bold text-ink">Your Review</span><span class="text-[10px] font-bold text-[#8a6410]"><span id="word-count">0</span> words</span></div>
                    <textarea id="r-body" name="body" rows="7" required minlength="10" maxlength="5000" class="mt-1.5 w-full resize-y rounded-lg bg-[#fbf3f1] px-3 py-3 text-[12.5px] leading-relaxed text-ink outline-none focus:ring-2 focus:ring-wine/15" placeholder="Tell future couples what stood out, what went well, and anything to know before booking.">{{ old('body') }}</textarea>
                    @error('body')<p class="mt-1 text-[11px] font-medium text-[#b3262f]">{{ $message }}</p>@enderror
                </x-ws.card>

                <x-ws.card class="p-6">
                    <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Authenticity Certification</h2>
                    <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-xl bg-[#fff5f3] px-4 py-3 ring-1 ring-wine/10">
                        <input type="checkbox" name="certify" value="1" required class="mt-0.5 size-4 shrink-0 accent-[#732f46]" @checked(old('certify'))>
                        <span class="text-[11.5px] leading-relaxed text-[#6b4c0a]">I certify that this review reflects my genuine experience with <b>{{ $booking->vendor_name_snapshot }}</b> for booking <b>{{ $booking->reference_code }}</b>@if ($booking->event_date) on {{ $booking->event_date->format('M j, Y') }}@endif at {{ $booking->venue_name }}.</span>
                    </label>
                    @error('certify')<p class="mt-1 text-[11px] font-medium text-[#b3262f]">{{ $message }}</p>@enderror
                    <p class="mt-3 flex items-start gap-2 rounded-lg bg-[#fdf1d6] px-3 py-2.5 text-[10.5px] text-[#7a5a14]"><x-ws.icon name="shield" :size="13" class="mt-0.5 shrink-0" /><span>One verified review is allowed per couple per vendor, and it is linked to this booking.</span></p>
                </x-ws.card>

                <div class="flex flex-col items-stretch justify-between gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('workspace.bookings.index', ['highlight' => $booking->reference_code]) }}" class="inline-flex items-center gap-1.5 text-[12px] font-medium text-muted hover:text-wine"><x-ws.icon name="arrow-left" :size="13" /> Cancel &amp; Return to Bookings</a>
                    <x-ws.btn variant="primary" size="lg" icon="circle-check" type="submit" id="submit-review">Submit Verified Review</x-ws.btn>
                </div>
            </form>

            <aside class="space-y-4 lg:sticky lg:top-20">
                <x-ws.card class="p-4">
                    <div class="flex items-center justify-between"><p class="inline-flex items-center gap-1.5 text-[9.5px] font-bold uppercase tracking-[.08em] text-gold-ink"><x-ws.icon name="eye" :size="12" /> Public Preview</p><x-ws.badge tone="green" class="normal-case">Verified Couple</x-ws.badge></div>
                    <div class="mt-3 rounded-xl bg-[#fbf3f1] p-4">
                        <div class="flex items-center justify-between"><p class="flex items-center gap-2 text-[12px] font-bold text-ink"><x-ws.avatar :name="$booking->customer_name ?: 'Couple'" size="8" tone="rose" /><span>{{ $booking->customer_name ?: 'Couple' }}<br><span class="text-[9.5px] font-normal text-muted">{{ $booking->event_date?->format('M Y') }} &bull; {{ $booking->venue_name }}</span></span></p><x-ws.badge tone="green" icon="badge-check" class="normal-case">Verified Couple</x-ws.badge></div>
                        <p class="mt-3 flex items-center gap-1 text-[12px] font-bold text-ink"><span id="pv-stars" class="flex">@for ($i = 0; $i < 5; $i++)<x-ws.icon name="star" :size="12" class="fill-[#e0a030] text-[#e0a030]" />@endfor</span> <span id="pv-score">5.0</span></p>
                        <p class="mt-1.5 font-serif text-[15px] font-semibold leading-snug text-wine-dark" id="pv-title">Your title will appear here</p>
                        <p class="mt-1.5 line-clamp-4 text-[10.5px] leading-relaxed text-muted" id="pv-body"></p>
                    </div>
                </x-ws.card>
            </aside>
        </div>
    @else
        <x-ws.page-header eyebrow="Verified Booking Review" title="Submit Verified Artisan Review"
            subtitle="Choose a deposit-paid or confirmed booking to review its vendor.">
        </x-ws.page-header>

        @if ($refInvalid)
            <div role="alert" class="rounded-xl border border-[#e8c87a] bg-[#fdf6e0] px-4 py-3 text-[12px] font-medium text-[#7a5a14]">
                That booking reference is not eligible for a review under your account. Choose one of your eligible bookings below.
            </div>
        @endif

        @if ($eligibleBookings->isEmpty())
            <x-ws.card class="px-6 py-14 text-center">
                <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#fbf1ef] text-wine"><x-ws.icon name="star" :size="20" /></span>
                <h2 class="mt-3 font-serif text-[22px] font-semibold text-wine-dark">No bookings eligible for review yet</h2>
                <p class="mx-auto mt-1 max-w-md text-[12px] text-muted">Reviews open after a vendor accepts your booking and your deposit is recorded. Book a vendor from Explore Vendors to get started.</p>
                <div class="mt-5 flex justify-center gap-2.5">
                    <x-ws.btn variant="primary" icon="search" :href="route('vendors.explore')">Explore Vendors</x-ws.btn>
                    <x-ws.btn variant="outline" :href="route('workspace.bookings.index')">My Bookings</x-ws.btn>
                </div>
            </x-ws.card>
        @else
            <div class="space-y-3">
                @foreach ($eligibleBookings as $eligible)
                    <x-ws.card class="flex flex-col justify-between gap-3 p-5 lg:flex-row lg:items-center">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-[12px] font-bold text-wine-dark">{{ $eligible->reference_code }}</span>
                                <x-ws.badge :tone="$eligible->statusMeta()['tone']" class="normal-case">{{ $eligible->statusMeta()['label'] }}</x-ws.badge>
                            </div>
                            <h2 class="mt-1 font-serif text-[18px] font-semibold text-wine-dark">{{ $eligible->vendor_name_snapshot }}</h2>
                            <p class="text-[11.5px] text-muted">{{ $eligible->package_name_snapshot }} &bull; {{ $eligible->event_date?->format('M j, Y') }} &bull; {{ $eligible->venue_name }}</p>
                        </div>
                        <x-ws.btn variant="primary" size="md" icon="star" :href="route('workspace.bookings.review', ['ref' => $eligible->reference_code])">Write Review</x-ws.btn>
                    </x-ws.card>
                @endforeach
            </div>
        @endif
    @endif
</div>
@endsection

@if ($booking)
@push('scripts')
<script>
(() => {
    const labels = {1: 'Needs Improvement', 2: 'Below Expectations', 3: 'Good, With Room to Grow', 4: 'Excellent Heritage Service', 5: 'Exceptional & Flawless Heritage Execution'};
    const group = document.querySelector('[data-stars="overall"]');
    const ratingInput = document.getElementById('rating-input');

    function paint(value) {
        group.querySelectorAll('[data-star] svg').forEach((svg, i) => {
            const on = i < value;
            svg.classList.toggle('fill-[#e0a030]', on); svg.classList.toggle('text-[#e0a030]', on);
            svg.classList.toggle('fill-transparent', !on); svg.classList.toggle('text-[#d9c8b0]', !on);
        });
        document.querySelectorAll('#pv-stars svg').forEach((s, i) => {
            const on = i < value;
            s.classList.toggle('fill-[#e0a030]', on); s.classList.toggle('text-[#e0a030]', on);
            s.classList.toggle('fill-transparent', !on); s.classList.toggle('text-[#d9c8b0]', !on);
        });
    }

    function setRating(value) {
        value = Math.min(5, Math.max(1, Number(value || 5)));
        if (ratingInput) ratingInput.value = value;
        document.getElementById('overall-score').textContent = value.toFixed(1);
        document.getElementById('overall-label').textContent = labels[value];
        document.getElementById('pv-score').textContent = value.toFixed(1);
        paint(value);
    }

    group.addEventListener('click', (e) => {
        const b = e.target.closest('[data-star]');
        if (!b) return;
        setRating(Number(b.dataset.star));
    });
    setRating(Number(ratingInput?.value || 5));

    const title = document.getElementById('r-title'), body = document.getElementById('r-body');
    function sync() {
        document.getElementById('pv-title').textContent = title.value.trim() || 'Your title will appear here';
        document.getElementById('pv-body').textContent = body.value.trim();
        document.getElementById('word-count').textContent = body.value.trim().split(/\s+/).filter(Boolean).length;
    }
    title.addEventListener('input', sync); body.addEventListener('input', sync); sync();
})();
</script>
@endpush
@endif
