{{-- Responsive header: full menu on desktop (lg+), hamburger menu on tablet / phone --}}
@php
    $headerUser = auth()->user();

    $dashboardUrl = match ($headerUser?->role) {
        'vendor' => route('vendor.dashboard'),
        'admin' => route('admin.overview'),
        default => route('workspace.overview'),
    };
    $dashboardLabel = match ($headerUser?->role) {
        'vendor' => 'Vendor Portal',
        'admin' => 'Admin Console',
        default => 'My Workspace',
    };
    $notificationIndexUrl = match ($headerUser?->role) {
        'vendor' => \Illuminate\Support\Facades\Route::has('vendor.notifications') ? route('vendor.notifications') : null,
        'admin' => \Illuminate\Support\Facades\Route::has('admin.notifications') ? route('admin.notifications') : null,
        default => \Illuminate\Support\Facades\Route::has('workspace.notifications') ? route('workspace.notifications') : null,
    };
@endphp

<header class="sticky top-0 z-30 bg-bg/90 backdrop-blur-md">
    <div class="ws-container relative flex h-16 items-center gap-3 lg:gap-[18px]">

        {{-- Logo --}}
        <a href="{{ url('/') }}" class="shrink-0 transition duration-200 hover:opacity-80" aria-label="WeddingSphere home">
            <img src="{{ asset('images/logo.png') }}" alt="WeddingSphere" class="h-8 w-auto sm:h-9">
        </a>

        {{-- Desktop navigation --}}
        <nav class="ml-2 hidden gap-5 lg:flex xl:ml-4 xl:gap-[24px]" aria-label="Main navigation">
            <a href="{{ route('home') }}" class="text-[12px] font-medium transition hover:text-wine {{ request()->routeIs('home') ? 'text-wine font-semibold' : 'text-[#4a3a3f]' }}">Home</a>
            <a href="{{ route('vendors.explore') }}" class="text-[12px] font-medium transition hover:text-wine {{ request()->routeIs('vendors.explore') ? 'text-wine font-semibold' : 'text-[#4a3a3f]' }}">Explore Vendors</a>
            <a href="{{ route('real-weddings.show') }}" class="text-[12px] font-medium transition hover:text-wine {{ request()->routeIs('real-weddings.*') ? 'text-wine font-semibold' : 'text-[#4a3a3f]' }}">Real Weddings</a>
            <a href="{{ route('how-it-works') }}" class="text-[12px] font-medium transition hover:text-wine {{ request()->routeIs('how-it-works') ? 'text-wine font-semibold' : 'text-[#4a3a3f]' }}">How It Works</a>
            <a href="{{ route('about') }}" class="text-[12px] font-medium transition hover:text-wine {{ request()->routeIs('about') ? 'text-wine font-semibold' : 'text-[#4a3a3f]' }}">About Us</a>
            <a href="{{ route('faq') }}" class="text-[12px] font-medium transition hover:text-wine {{ request()->routeIs('faq') ? 'text-wine font-semibold' : 'text-[#4a3a3f]' }}">Help &amp; FAQ</a>
        </nav>

        {{-- Right side --}}
        <div class="ml-auto flex items-center gap-3 sm:gap-4">
            @auth
                <x-ws.notification-bell :index-url="$notificationIndexUrl" />
                <a href="{{ $dashboardUrl }}" class="btn-sm hidden lg:inline-flex">{{ $dashboardLabel }}</a>
            @else
                <a href="{{ route('login') }}" class="hidden text-[12px] font-medium text-[#4a3a3f] transition hover:text-wine lg:inline">Log In</a>
                <a href="{{ route('portal.index') }}" class="btn-sm hidden lg:inline-flex">Start Planning</a>
            @endauth

            {{-- Profile picture & account menu --}}
            <x-avatar />

            {{-- Hamburger (below lg) --}}
            <button type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu"
                    class="inline-flex size-9 items-center justify-center rounded-lg text-[#4a3a3f] transition hover:bg-chip hover:text-wine lg:hidden">
                <svg data-icon-open xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg data-icon-close xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="hidden"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>

    {{-- Mobile / tablet menu --}}
    <div id="mobile-menu" data-mobile-menu class="hidden border-t border-line bg-bg shadow-lg shadow-wine/10 lg:hidden">
        <div class="ws-container flex flex-col gap-1 py-3">
            <a href="{{ route('home') }}" class="rounded-lg px-3 py-2.5 text-[13px] font-medium transition hover:bg-chip hover:text-wine {{ request()->routeIs('home') ? 'bg-chip text-wine font-semibold' : 'text-[#4a3a3f]' }}">Home</a>
            <a href="{{ route('vendors.explore') }}" class="rounded-lg px-3 py-2.5 text-[13px] font-medium transition hover:bg-chip hover:text-wine {{ request()->routeIs('vendors.explore') ? 'bg-chip text-wine font-semibold' : 'text-[#4a3a3f]' }}">Explore Vendors</a>
            <a href="{{ route('real-weddings.show') }}" class="rounded-lg px-3 py-2.5 text-[13px] font-medium transition hover:bg-chip hover:text-wine {{ request()->routeIs('real-weddings.*') ? 'bg-chip text-wine font-semibold' : 'text-[#4a3a3f]' }}">Real Weddings</a>
            <a href="{{ route('how-it-works') }}" class="rounded-lg px-3 py-2.5 text-[13px] font-medium transition hover:bg-chip hover:text-wine {{ request()->routeIs('how-it-works') ? 'bg-chip text-wine font-semibold' : 'text-[#4a3a3f]' }}">How It Works</a>
            <a href="{{ route('about') }}" class="rounded-lg px-3 py-2.5 text-[13px] font-medium transition hover:bg-chip hover:text-wine {{ request()->routeIs('about') ? 'bg-chip text-wine font-semibold' : 'text-[#4a3a3f]' }}">About Us</a>
            <a href="{{ route('faq') }}" class="rounded-lg px-3 py-2.5 text-[13px] font-medium transition hover:bg-chip hover:text-wine {{ request()->routeIs('faq') ? 'bg-chip text-wine font-semibold' : 'text-[#4a3a3f]' }}">Help &amp; FAQ</a>

            <div class="mt-2 grid grid-cols-2 gap-2 border-t border-line pt-3">
                @auth
                    <a href="{{ route('profile.show') }}" class="btn btn-soft">Profile</a>
                    <a href="{{ $dashboardUrl }}" class="btn btn-primary">{{ $dashboardLabel }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-soft">Log In</a>
                    <a href="{{ route('portal.index') }}" class="btn btn-primary">Start Planning</a>
                @endauth
            </div>
        </div>
    </div>
</header>
