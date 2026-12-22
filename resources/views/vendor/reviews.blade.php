@extends('layouts.vendor-dashboard')

@section('title', 'Reviews & Reputation — '.$vendor->business_name.' | WeddingSphere')
@section('nav', 'Reviews & Reputation')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-6" id="vendor-reviews-page">

    {{-- Header Card --}}
    <x-ws.card class="p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="max-w-[600px]">
                <x-ws.badge tone="gold" icon="star">Verified Couple Trust</x-ws.badge>
                <h1 class="mt-3 font-serif text-[30px] font-bold leading-tight text-ink sm:text-[34px]">
                    Reviews &amp; Reputation
                </h1>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Monitor verified couple feedback, star ratings, and service reliability scores across <strong>{{ $vendor->business_name }}</strong>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ws.btn variant="outline" size="md" href="{{ $isPubliclyVisible ? route('vendors.show', $vendor) : route('vendors.explore') }}" icon="eye">
                    Preview Storefront Reviews
                </x-ws.btn>
                <x-ws.btn variant="primary" size="md" href="{{ route('vendor.bookings') }}" icon="calendar-check">
                    View Confirmed Bookings
                </x-ws.btn>
            </div>
        </div>
    </x-ws.card>

    {{-- Reputation Score & Breakdown Grid --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[360px_minmax(0,1fr)]">

        {{-- Left Column: Rating Summary & Distribution --}}
        <x-ws.card class="p-6 space-y-5">
            <div>
                <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Artisan Trust Index</span>
                <div class="mt-2 flex items-baseline gap-3">
                    <span class="font-serif text-[44px] font-bold leading-none text-wine-dark">
                        {{ number_format((float) $vendor->rating, 2) }}
                    </span>
                    <div>
                        <div class="flex items-center gap-1 text-[#d29b1f]">
                            @for ($i = 0; $i < 5; $i++)
                                <x-ws.icon name="star" :size="14" class="fill-current" />
                            @endfor
                        </div>
                        <p class="mt-1 text-[11.5px] text-muted">
                            Based on {{ max($reviews->count(), (int) $vendor->reviews_count) }} couple review(s)
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-2.5 border-t border-line/60 pt-4">
                @foreach ([5, 4, 3, 2, 1] as $star)
                    @php
                        $row = $ratingBreakdown[$star] ?? ['count' => 0, 'percent' => 0];
                    @endphp
                    <div class="flex items-center gap-3 text-[11.5px]">
                        <span class="w-10 font-semibold text-ink">{{ $star }} &#9733;</span>
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-bg-soft">
                            <div class="h-full rounded-full bg-[#d29b1f]" style="width: {{ $row['percent'] }}%"></div>
                        </div>
                        <span class="w-8 text-right font-medium text-muted">{{ $row['count'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-line/60 pt-4">
                <div class="rounded-xl bg-bg-soft/80 p-3">
                    <span class="block text-[9.5px] font-bold uppercase tracking-[.06em] text-muted-2">Verified Feed</span>
                    <strong class="mt-0.5 block font-serif text-[20px] font-bold text-ink">{{ $reviews->count() }}</strong>
                </div>
                <div class="rounded-xl bg-bg-soft/80 p-3">
                    <span class="block text-[9.5px] font-bold uppercase tracking-[.06em] text-muted-2">Confirmed Events</span>
                    <strong class="mt-0.5 block font-serif text-[20px] font-bold text-ink">{{ $inquiryStats['confirmed'] }}</strong>
                </div>
            </div>
        </x-ws.card>

        {{-- Right Column: Full Verified Couple Testimonials --}}
        <x-ws.card class="p-6">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-serif text-[21px] font-bold text-ink">Verified Couple Testimonials</h2>
                <x-ws.badge tone="green" icon="shield-check">100% Verified</x-ws.badge>
            </div>

            <div class="mt-5 space-y-4">
                @forelse ($reviews as $review)
                    <article class="rounded-xl border border-line/80 bg-[#fffdfb] p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gold-bg px-2.5 py-0.5 text-[11px] font-bold text-gold-ink">
                                        {{ number_format((float) $review->rating, 1) }} &#9733;
                                    </span>
                                    @if ($review->title)
                                        <h3 class="text-[14.5px] font-bold text-ink">{{ $review->title }}</h3>
                                    @endif
                                </div>
                                <p class="mt-1 text-[11px] font-medium text-muted">
                                    &mdash; <strong class="text-ink">{{ $review->couple_name }}</strong>
                                    @if ($review->event_meta)
                                        &bull; {{ $review->event_meta }}
                                    @endif
                                </p>
                            </div>
                            <span class="text-[10.5px] text-muted-2">{{ $review->created_at?->diffForHumans() }}</span>
                        </div>

                        <p class="mt-3 rounded-lg bg-bg-soft/75 px-4 py-3 text-[12.5px] italic leading-relaxed text-[#4a3a3f]">
                            &ldquo;{{ $review->body }}&rdquo;
                        </p>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-line bg-[#fbf8f6] px-6 py-12 text-center">
                        <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-gold-bg text-gold-ink">
                            <x-ws.icon name="star" :size="18" />
                        </span>
                        <h3 class="mt-3 font-serif text-[18px] font-bold text-ink">No verified couple reviews yet</h3>
                        <p class="mx-auto mt-1 max-w-[400px] text-[12px] text-muted">
                            Once couples complete their celebration booked through WeddingSphere, their verified ratings and testimonials will appear here automatically.
                        </p>
                    </div>
                @endforelse
            </div>
        </x-ws.card>
    </div>
</div>
@endsection
