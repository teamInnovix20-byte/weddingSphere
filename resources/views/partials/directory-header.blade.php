{{-- Responsive header matching partials/header.blade.php, plus saved-shortlist filter & breadcrumb --}}
@php
    $user = auth()->user();
    $modeBadge = trim($__env->yieldContent('mode_badge')) ?: match ($user?->role) {
        'vendor' => 'Vendor Mode',
        'admin' => 'Admin Mode',
        default => 'Couple Mode',
    };

    $savedBadgeCount = (int) ($savedCount ?? 0);
    $isSavedFilterActive = (bool) ($filters['saved_only'] ?? false);

    $dashboardUrl = match ($user?->role) {
        'vendor' => route('vendor.dashboard'),
        'admin' => route('admin.overview'),
        default => route('workspace.overview'),
    };
    $dashboardLabel = match ($user?->role) {
        'vendor' => 'Vendor Portal',
        'admin' => 'Admin Console',
        default => 'My Workspace',
    };
@endphp

<header class="sticky top-0 z-30 bg-bg/90 backdrop-blur-md">
    <div class="ws-container relative flex h-16 items-center gap-3 lg:gap-[18px]">

        {{-- Logo --}}
        <a href="{{ route('home') }}" class="shrink-0 transition duration-200 hover:opacity-80" aria-label="WeddingSphere home">
            <img src="{{ asset('images/logo.png') }}" alt="WeddingSphere" class="h-8 w-auto sm:h-9">
        </a>

        {{-- Mode pill (wide screens only, same as shared header) --}}
        <span class="hidden items-center gap-[5px] rounded-full bg-[#efe5e3] px-[11px] py-1.5 text-[9.5px] font-bold uppercase tracking-[.06em] text-[#5b4a4f] xl:inline-flex">
            <x-icon name="swap" :size="11" /> {{ $modeBadge }}
        </span>

        {{-- Desktop navigation --}}
        <nav class="ml-2 hidden gap-5 lg:flex xl:ml-3.5 xl:gap-[26px]" aria-label="Main navigation">
            <a href="{{ route('home') }}" class="text-[12px] font-medium text-[#4a3a3f] transition hover:text-wine">Home</a>
            <a href="{{ route('vendors.explore') }}" aria-current="page" class="text-[12px] font-semibold text-wine transition hover:text-wine-dark">Explore Vendors</a>
            <a href="{{ route('home') }}#how-it-works" class="text-[12px] font-medium text-[#4a3a3f] transition hover:text-wine">How It Works</a>
            <a href="{{ route('home') }}#how-it-works" class="text-[12px] font-medium text-[#4a3a3f] transition hover:text-wine">About Us</a>
        </nav>

        {{-- Right side --}}
        <div class="ml-auto flex items-center gap-3 sm:gap-4">
            {{-- Saved shortlist filter toggle --}}
            <button type="button" data-saved-filter aria-pressed="{{ $isSavedFilterActive ? 'true' : 'false' }}"
                    class="relative inline-flex rounded-full p-1 text-[#4a3a3f] transition hover:bg-chip hover:text-wine"
                    aria-label="Saved vendors ({{ $savedBadgeCount }})" title="Filter by saved vendors">
                <x-icon name="heart" :size="17" />
                <span data-saved-count @if ($savedBadgeCount === 0) hidden @endif
                      class="absolute -right-1 -top-1 inline-flex size-[15px] items-center justify-center rounded-full bg-wine text-[8.5px] font-bold text-white">
                    {{ $savedBadgeCount }}
                </span>
            </button>

            {{-- Notifications --}}
            <a href="{{ route('workspace.notifications') }}"
               class="relative inline-flex rounded-full p-1 text-[#4a3a3f] transition hover:bg-chip hover:text-wine"
               aria-label="Notifications">
                <x-icon name="bell" :size="17" />
                <span class="absolute right-[3px] top-0.5 size-[7px] rounded-full border-[1.5px] border-bg bg-[#c43d4b]"></span>
            </a>

            @auth
                <a href="{{ $dashboardUrl }}" class="btn-sm hidden lg:inline-flex">{{ $dashboardLabel }}</a>
            @else
                <a href="{{ route('login') }}" class="hidden text-[12px] font-medium text-[#4a3a3f] transition hover:text-wine lg:inline">Log In</a>
                <a href="{{ route('portal.index') }}" class="btn-sm hidden lg:inline-flex">Start Planning</a>
            @endauth

            {{-- Profile picture --}}
            <a href="{{ auth()->check() ? route('profile.show') : route('login') }}" aria-label="Account profile">
                <x-avatar />
            </a>

            {{-- Hamburger (below lg) --}}
            <button type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu"
                    class="inline-flex size-9 items-center justify-center rounded-lg text-[#4a3a3f] transition hover:bg-chip hover:text-wine lg:hidden">
                <svg data-icon-open xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg data-icon-close xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="hidden"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>

    {{-- Subtle breadcrumb bar --}}
    <div class="ws-container pb-2">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 rounded-lg bg-[#fdf3ef] px-3 py-1.5 text-[11px] text-muted">
            <nav aria-label="Breadcrumb" class="flex min-w-0 flex-wrap items-center gap-1.5">
                <x-icon name="home" :size="12" class="shrink-0" />
                <a href="{{ route('home') }}" class="transition hover:text-wine">Home</a>
                <x-icon name="chevron-right" :size="11" class="shrink-0" />
                @if (! empty($filters['category']) && ! empty($selectedCategoryLabel))
                    <a href="{{ route('vendors.explore') }}" class="transition hover:text-wine">Explore Vendors</a>
                    <x-icon name="chevron-right" :size="11" class="shrink-0" />
                    <span class="font-semibold text-wine-dark" aria-current="page">{{ $selectedCategoryLabel }}</span>
                @else
                    <span class="font-semibold text-wine-dark" aria-current="page">Explore Vendors</span>
                @endif
            </nav>
        </div>
    </div>

    {{-- Mobile / tablet menu --}}
    <div id="mobile-menu" data-mobile-menu class="hidden border-t border-line bg-bg shadow-lg shadow-wine/10 lg:hidden">
        <div class="ws-container flex flex-col gap-1 py-3">
            <span class="mb-1 inline-flex w-fit items-center gap-[5px] rounded-full bg-[#efe5e3] px-[11px] py-1.5 text-[9.5px] font-bold uppercase tracking-[.06em] text-[#5b4a4f]">
                <x-icon name="swap" :size="11" /> {{ $modeBadge }}
            </span>

            <a href="{{ route('home') }}" class="rounded-lg px-3 py-2.5 text-[13px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">Home</a>
            <a href="{{ route('vendors.explore') }}" aria-current="page" class="rounded-lg bg-chip px-3 py-2.5 text-[13px] font-semibold text-wine transition">Explore Vendors</a>
            <a href="{{ route('home') }}#how-it-works" class="rounded-lg px-3 py-2.5 text-[13px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">How It Works</a>
            <a href="{{ route('home') }}#how-it-works" class="rounded-lg px-3 py-2.5 text-[13px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">About Us</a>

            @auth
                <div class="mt-2 border-t border-line pt-3">
                    <a href="{{ $dashboardUrl }}" class="btn btn-primary">{{ $dashboardLabel }}</a>
                </div>
            @else
                <div class="mt-2 grid grid-cols-2 gap-2 border-t border-line pt-3">
                    <a href="{{ route('login') }}" class="btn btn-soft">Log In</a>
                    <a href="{{ route('portal.index') }}" class="btn btn-primary">Start Planning</a>
                </div>
            @endauth
        </div>
    </div>
</header>
