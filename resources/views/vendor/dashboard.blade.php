@extends('layouts.app')

@section('title', $vendor->business_name.' - Vendor Portal | WeddingSphere')
@section('mode_badge', 'Vendor Portal')

@section('content')
<section class="pb-16 pt-7 sm:pt-9">
    <div class="ws-container space-y-6">

        {{-- Pending Admin Verification Banner --}}
        @if ($vendor->verification_status === 'pending')
            <div role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-gold-ink/20 bg-gold-bg/75 px-5 py-4 text-gold-ink shadow-xs sm:flex-row sm:items-center">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-gold-ink">
                        <x-icon name="clock" :size="16" />
                    </span>
                    <div>
                        <p class="text-[12.5px] font-bold">
                            Your storefront is currently Pending Admin Verification. Complete your portfolio/packages below to speed up approval.
                        </p>
                        <p class="mt-0.5 text-[11px] opacity-90">
                            BR / NIC Submitted: <strong>{{ $vendor->business_registration_no ?: 'Pending' }}</strong> &bull; Typical review time: 24–48 business hours.
                        </p>
                    </div>
                </div>
                <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-white/85 px-3 py-1 text-[10px] font-bold uppercase tracking-[.06em] text-gold-ink">
                    Pending Review
                </span>
            </div>
        @elseif ($vendor->verification_status === 'approved')
            <div role="status" class="flex items-center justify-between gap-3 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-success-ink">
                <span class="inline-flex items-center gap-2 text-[12px] font-semibold">
                    <x-icon name="shield-check" :size="16" /> Sphere Verified Artisan &mdash; Your storefront is live to couples across Sri Lanka.
                </span>
                <span class="rounded-full bg-white/80 px-3 py-1 text-[10px] font-bold uppercase tracking-[.06em]">Approved</span>
            </div>
        @endif

        {{-- Storefront Summary Header --}}
        <div class="flex flex-col justify-between gap-5 rounded-2xl border border-line/70 bg-white p-6 shadow-[0_12px_32px_rgba(92,19,46,.07)] lg:flex-row lg:items-center">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-chip px-3 py-1 text-[10px] font-bold uppercase tracking-[.06em] text-wine-dark">
                        {{ $classification['label'] }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-bg-soft px-2.5 py-1 text-[10.5px] font-medium text-muted">
                        {{ $categoryLabel }}
                    </span>
                </div>

                <h1 class="mt-3 font-serif text-[28px] font-bold leading-tight text-ink sm:text-[32px]">
                    {{ $vendor->business_name }}
                </h1>
                <p class="mt-1 text-[12.5px] text-muted">
                    Managed by <strong class="font-semibold text-ink">{{ $user->name }}</strong>
                    &bull; <span class="inline-flex items-center gap-1"><x-icon name="map-pin" :size="12" /> {{ ucfirst(str_replace('-', ' ', $vendor->location)) }}</span>
                    &bull; Starting from <strong class="font-semibold text-wine-dark">LKR {{ number_format((float) $vendor->starting_price) }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('vendors.explore') }}" class="btn btn-soft w-auto px-4">
                    <x-icon name="compass" :size="14" /> Public Directory
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary w-auto px-4">
                        <x-icon name="log-out" :size="14" /> Sign Out
                    </button>
                </form>
            </div>
        </div>

        {{-- Classification-Specific Modules Grid --}}
        <div>
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-wine-dark/80">{{ $classification['label'] }} Suite</span>
                    <h2 class="mt-1 font-serif text-[22px] font-bold text-ink">Your Storefront Modules</h2>
                </div>
                <span class="text-[11px] text-muted">{{ count($modules) }} modules enabled for <code class="rounded bg-chip px-1.5 py-0.5 text-wine-dark">{{ $vendor->vendor_type }}</code></span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($modules as $module)
                    <article class="flex flex-col rounded-2xl border border-line/70 bg-white p-5 shadow-[0_8px_24px_rgba(92,19,46,.05)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_32px_rgba(92,19,46,.1)]">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-chip text-wine">
                                <x-icon :name="$module['icon']" :size="18" />
                            </span>
                            <span class="rounded-full bg-bg-soft px-2.5 py-1 text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">
                                {{ $module['badge'] }}
                            </span>
                        </div>
                        <h3 class="mt-4 text-[15px] font-bold text-ink">{{ $module['title'] }}</h3>
                        <p class="mt-1.5 flex-1 text-[12px] leading-relaxed text-muted">{{ $module['desc'] }}</p>
                        <div class="mt-4 border-t border-line/60 pt-3">
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-wine-dark">
                                Ready to configure <x-icon name="arrow-right" :size="11" />
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        {{-- Submitted Onboarding Snapshot --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <div class="rounded-2xl border border-line/70 bg-white p-5 shadow-[0_8px_24px_rgba(92,19,46,.05)]">
                <h3 class="font-serif text-[18px] font-bold text-ink">Submitted Storefront Pitch</h3>
                <p class="mt-2 text-[12.5px] leading-relaxed text-muted">{{ $vendor->description }}</p>

                @if (! empty($vendor->specialties))
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($vendor->specialties as $tag)
                            <span class="rounded-full bg-chip px-2.5 py-1 text-[10.5px] font-semibold text-wine-dark">{{ $tag }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-line/70 bg-white p-5 shadow-[0_8px_24px_rgba(92,19,46,.05)]">
                @if ($vendor->vendor_type === 'portfolio')
                    <h3 class="font-serif text-[18px] font-bold text-ink">Starter Work Samples</h3>
                    @if (! empty($vendor->starter_samples))
                        <div class="mt-3 grid grid-cols-3 gap-2.5 sm:grid-cols-5">
                            @foreach ($vendor->starter_samples as $path)
                                <img src="{{ asset('storage/'.$path) }}" alt="Starter sample"
                                     class="aspect-square w-full rounded-lg border border-line object-cover">
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-[12px] text-muted">No starter images uploaded yet. Upload your full gallery in Portfolio / Gallery to speed up admin verification.</p>
                    @endif
                @elseif ($vendor->vendor_type === 'service')
                    <h3 class="font-serif text-[18px] font-bold text-ink">Service Style &amp; Capacity</h3>
                    <p class="mt-2 text-[12.5px] text-muted">{{ $vendor->service_specs ?: 'No service capacity notes added yet.' }}</p>
                @else
                    <h3 class="font-serif text-[18px] font-bold text-ink">Logistics &amp; Rental Setup</h3>
                    <ul class="mt-3 space-y-2 text-[12px] text-ink">
                        <li class="flex items-center gap-2">
                            <x-icon name="truck" :size="14" class="text-wine" />
                            Delivery Available: <strong>{{ ($vendor->delivery_setup['delivery_available'] ?? false) ? 'Yes' : 'No' }}</strong>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-icon name="wrench" :size="14" class="text-wine" />
                            On-Site Setup &amp; Technician Included: <strong>{{ ($vendor->delivery_setup['setup_included'] ?? false) ? 'Yes' : 'No' }}</strong>
                        </li>
                    </ul>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
