@php
    $user = auth()->user();
    $wedding = $user && $user->role === 'couple'
        ? $user->weddings()->latest('wedding_date')->first()
        : null;

    $weddingSubtitle = null;
    if ($wedding) {
        $parts = [];
        if ($wedding->wedding_date) {
            $parts[] = $wedding->wedding_date->format('M d, Y');
        }
        if ($wedding->location) {
            $parts[] = \App\Models\Vendor::LOCATIONS[$wedding->location]
                ?? ucwords(str_replace('-', ' ', $wedding->location));
        }
        $weddingSubtitle = implode(' • ', $parts) ?: 'Wedding Planning';
    }

    $savedBadgeCount = (int) ($savedCount ?? 0);
    $isSavedFilterActive = (bool) ($filters['saved_only'] ?? false);

    $dropdownCategories = [
        ['label' => 'Venues & Hotels', 'slug' => 'wedding-halls'],
        ['label' => 'Photography & Video', 'slug' => 'photography'],
        ['label' => 'Catering', 'slug' => 'catering'],
        ['label' => 'Decoration & Florals', 'slug' => 'floral-decorations'],
        ['label' => 'Bridal Dressing', 'slug' => 'bridal-dressing'],
        ['label' => 'Makeup & Hair', 'slug' => 'makeup-artists'],
    ];
@endphp

<header class="sticky top-0 z-30 bg-bg/90 backdrop-blur-md">
    <div class="ws-container relative flex h-16 items-center gap-3 xl:gap-4">

        {{-- Logo --}}
        <a href="{{ route('home') }}" class="shrink-0 transition duration-200 hover:opacity-80" aria-label="WeddingSphere home">
            <img src="{{ asset('images/logo.png') }}" alt="WeddingSphere" class="h-8 w-auto sm:h-9">
        </a>

        {{-- Desktop navigation --}}
        <nav class="ml-1 hidden items-center gap-0.5 xl:ml-3 xl:flex" aria-label="Main navigation">
            <div class="group relative">
                <a href="{{ route('vendors.explore') }}" aria-current="page"
                   class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-wine px-3 py-2 text-[12px] font-semibold text-white shadow-sm shadow-wine/25 transition duration-200">
                    Explore Vendors
                    <x-icon name="chevron-down" :size="13" class="transition duration-200 group-hover:rotate-180 group-focus-within:rotate-180" />
                </a>
                <div class="invisible absolute left-0 top-full z-40 w-[210px] pt-2 opacity-0 transition duration-200
                            group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                    <div class="rounded-xl bg-white p-1.5 shadow-[0_16px_40px_rgba(92,19,46,.16),0_1px_3px_rgba(92,19,46,.08)]">
                        <a href="{{ route('vendors.explore') }}" class="block rounded-lg px-3 py-2 text-[12px] font-semibold text-wine-dark transition hover:bg-chip">All Vendors</a>
                        @foreach ($dropdownCategories as $cat)
                            <a href="{{ route('vendors.explore', ['category' => $cat['slug']]) }}"
                               class="block rounded-lg px-3 py-2 text-[12px] text-[#4a3a3f] transition hover:bg-chip hover:text-wine">{{ $cat['label'] }}</a>
                        @endforeach
                    </div>
                </div>
            </div>

            <a href="{{ route('vendors.explore', ['category' => 'wedding-halls']) }}"
               class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-[12px] font-medium text-[#4a3a3f] transition duration-200 hover:bg-chip hover:text-wine">
                Venues Directory
            </a>
            <a href="#vendor-results"
               class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-[12px] font-medium text-[#4a3a3f] transition duration-200 hover:bg-chip hover:text-wine">
                Compare
            </a>
            <a href="{{ route('home') }}#how-it-works"
               class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-[12px] font-medium text-[#4a3a3f] transition duration-200 hover:bg-chip hover:text-wine">
                How It Works
            </a>
            <a href="{{ route('vendor.register') }}"
               class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-[12px] font-medium text-[#4a3a3f] transition duration-200 hover:bg-chip hover:text-wine">
                Join as Vendor
            </a>
        </nav>

        {{-- Right controls --}}
        <div class="ml-auto flex items-center gap-2.5 sm:gap-3">
            @auth
                @if ($user->role === 'vendor')
                    <a href="{{ route('vendor.dashboard') }}" title="Go to your Vendor Portal"
                       class="hidden items-center gap-2 rounded-full bg-[#f4eae8] py-1.5 pl-3 pr-3 transition duration-200 hover:bg-[#efe1de] hover:shadow-md hover:shadow-wine/10 xl:inline-flex">
                        <x-icon name="store" :size="13" class="text-wine" />
                        <span class="max-w-[150px] leading-tight">
                            <strong class="block truncate text-[10px] font-bold text-wine-dark">{{ $user->vendor?->business_name ?? $user->name }}</strong>
                            <span class="block truncate text-[9px] text-muted">Vendor Portal</span>
                        </span>
                    </a>
                @elseif ($user->role === 'admin')
                    <a href="{{ route('admin.overview') }}" title="Go to Admin Console"
                       class="hidden items-center gap-2 rounded-full bg-[#f4eae8] py-1.5 pl-3 pr-3 transition duration-200 hover:bg-[#efe1de] hover:shadow-md hover:shadow-wine/10 xl:inline-flex">
                        <x-icon name="shield-check" :size="13" class="text-wine" />
                        <span class="max-w-[150px] leading-tight">
                            <strong class="block truncate text-[10px] font-bold text-wine-dark">{{ $user->name }}</strong>
                            <span class="block truncate text-[9px] text-muted">Admin Console</span>
                        </span>
                    </a>
                @else
                    <a href="{{ route('workspace.overview') }}" title="Open your Wedding Workspace"
                       class="hidden items-center gap-2 rounded-full bg-[#f4eae8] py-1.5 pl-3 pr-2.5 transition duration-200 hover:bg-[#efe1de] hover:shadow-md hover:shadow-wine/10 xl:inline-flex">
                        <x-icon name="heart" :size="13" class="text-wine" />
                        <span class="max-w-[150px] leading-tight">
                            <strong class="block truncate text-[10px] font-bold text-wine-dark">{{ $user->name }}</strong>
                            @if ($weddingSubtitle)
                                <span class="block truncate text-[9px] text-muted">{{ $weddingSubtitle }}</span>
                            @endif
                        </span>
                        <x-icon name="chevrons-up-down" :size="12" class="text-muted" />
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}" class="hidden text-[12px] font-medium text-[#4a3a3f] transition hover:text-wine xl:inline">Log In</a>
                <a href="{{ route('portal.index') }}" class="btn-sm hidden xl:inline-flex">Start Planning</a>
            @endauth

            {{-- Saved shortlist filter toggle --}}
            <button type="button" data-saved-filter aria-pressed="{{ $isSavedFilterActive ? 'true' : 'false' }}"
                    class="relative inline-flex rounded-full p-1.5 text-[#4a3a3f] transition hover:bg-chip hover:text-wine"
                    aria-label="Saved vendors ({{ $savedBadgeCount }})" title="Filter by saved vendors">
                <x-icon name="heart" :size="17" />
                <span data-saved-count @if ($savedBadgeCount === 0) hidden @endif
                      class="absolute -right-0.5 -top-0.5 inline-flex size-[15px] items-center justify-center rounded-full bg-wine text-[8.5px] font-bold text-white">
                    {{ $savedBadgeCount }}
                </span>
            </button>

            @auth
                <a href="{{ route('workspace.notifications') }}"
                   class="relative inline-flex rounded-full p-1.5 text-[#4a3a3f] transition hover:bg-chip hover:text-wine"
                   aria-label="Notifications">
                    <x-icon name="bell" :size="17" />
                </a>

                <a href="{{ route('profile.show') }}" aria-label="View profile">
                    <x-avatar />
                </a>
            @endauth

            {{-- Mobile menu toggle --}}
            <button type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu"
                    class="inline-flex size-9 items-center justify-center rounded-lg text-[#4a3a3f] transition hover:bg-chip hover:text-wine xl:hidden">
                <svg data-icon-open xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg data-icon-close xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="hidden"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>

    {{-- Breadcrumb bar --}}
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

    {{-- Mobile menu --}}
    <div id="mobile-menu" data-mobile-menu class="hidden border-t border-line bg-bg shadow-lg shadow-wine/10 xl:hidden">
        <div class="ws-container flex flex-col gap-1 py-3">
            @auth
                <a href="{{ $user->role === 'vendor' ? route('vendor.dashboard') : ($user->role === 'admin' ? route('admin.overview') : route('workspace.overview')) }}"
                   class="mb-1 inline-flex w-fit items-center gap-2 rounded-full bg-[#f4eae8] px-3 py-1.5">
                    <x-icon name="heart" :size="13" class="text-wine" />
                    <span class="leading-tight">
                        <strong class="block text-[10.5px] font-bold text-wine-dark">{{ $user->name }}</strong>
                        @if ($weddingSubtitle)
                            <span class="block text-[9.5px] text-muted">{{ $weddingSubtitle }}</span>
                        @endif
                    </span>
                </a>
            @endauth

            <a href="{{ route('vendors.explore') }}" aria-current="page"
               class="rounded-lg bg-wine px-3 py-2.5 text-[13px] font-semibold text-white transition">Explore Vendors</a>
            <a href="{{ route('vendors.explore', ['category' => 'wedding-halls']) }}"
               class="rounded-lg px-3 py-2.5 text-[13px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">Venues Directory</a>
            <a href="#vendor-results"
               class="rounded-lg px-3 py-2.5 text-[13px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">Compare</a>
            <a href="{{ route('home') }}#how-it-works"
               class="rounded-lg px-3 py-2.5 text-[13px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">How It Works</a>
            <a href="{{ route('vendor.register') }}"
               class="rounded-lg px-3 py-2.5 text-[13px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">Join as Vendor</a>

            @guest
                <div class="mt-2 grid grid-cols-2 gap-2 border-t border-line pt-3">
                    <a href="{{ route('login') }}" class="btn btn-soft">Log In</a>
                    <a href="{{ route('portal.index') }}" class="btn btn-primary">Start Planning</a>
                </div>
            @endguest
        </div>
    </div>
</header>
