{{-- Responsive Collapsible Sidebar for WeddingSphere Vendor Dashboard (matches userdashboardnav.blade.php) --}}
@php
    $link = fn (string $name) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : '#';
    $currentNav = html_entity_decode(trim(View::yieldContent('nav')), ENT_QUOTES, 'UTF-8') ?: 'Overview / Dashboard';

    $authUser = auth()->user();
    $activeVendor = $vendor ?? $authUser?->vendor;
    $displayName = $authUser?->name ?: 'Artisan Partner';
    $businessName = $activeVendor?->business_name ?: 'Artisan Studio';
    $vendorType = $activeVendor?->vendor_type ?: 'portfolio';
    $pendingCount = (int) ($inquiryStats['new'] ?? 0);
    $chatUnread = ($authUser !== null && $authUser->role === 'vendor')
        ? app(\App\Services\ChatService::class)->unreadTotal($authUser)
        : 0;

    $roleTitle = match ($vendorType) {
        'service' => 'Performance & Service',
        'rental' => 'Equipment & Rental',
        default => 'Portfolio & Gallery',
    };

    $words = preg_split('/\s+/', trim($displayName)) ?: [];
    $filteredWords = array_values(array_filter($words, fn ($w) => $w !== '&' && $w !== ''));
    $initials = count($filteredWords) >= 2
        ? strtoupper(mb_substr($filteredWords[0], 0, 1).mb_substr($filteredWords[1], 0, 1))
        : strtoupper(mb_substr($displayName, 0, 2));

    $isAuthorizedRentalVendor = \App\Http\Middleware\EnsureAuthorizedRentalVendor::isAuthorized($authUser);

    $navItems = [
        ['name' => 'Overview / Dashboard',        'icon' => 'layout-grid',   'url' => $link('vendor.dashboard'), 'route' => 'vendor.dashboard'],
        ['name' => 'Booking Requests & Inquiries', 'icon' => 'calendar-check','url' => $link('vendor.bookings'), 'badge' => $pendingCount > 0 ? $pendingCount : null, 'route' => 'vendor.bookings*'],
        ['name' => 'Master Booking Calendar',      'icon' => 'calendar',      'url' => $link('vendor.calendar'), 'route' => 'vendor.calendar*'],
    ];

    if ($vendorType === 'service') {
        $navItems[] = ['name' => 'Services & Equipment', 'icon' => 'music', 'url' => $link('vendor.dashboard').'#vendor-modules', 'route' => null];
    } elseif ($vendorType === 'portfolio') {
        $navItems[] = ['name' => 'Portfolio & Gallery', 'icon' => 'images', 'url' => $link('vendor.portfolio'), 'route' => 'vendor.portfolio*'];
    }

    $navItems[] = ['name' => 'Client Inquiries & Chat', 'icon' => 'message', 'url' => $link('vendor.inquiries'), 'route' => 'vendor.inquiries*'];

    if ($isAuthorizedRentalVendor) {
        $navItems[] = ['name' => 'Equipment & Rental Inventory', 'icon' => 'package', 'url' => $link('vendor.rental'), 'route' => 'vendor.rental*'];
    }

    $navItems = array_merge($navItems, [
        ['name' => 'Messages',                     'icon' => 'message',       'url' => $link('vendor.messages'), 'route' => 'vendor.messages*', 'chat_badge' => true],
        ['name' => 'Packages & Pricing',           'icon' => 'tag',           'url' => $link('vendor.packages'), 'route' => 'vendor.packages*'],
        ['name' => 'Reviews & Reputation',         'icon' => 'star',          'url' => $link('vendor.reviews'), 'route' => 'vendor.reviews*'],
        ['name' => 'Invoices & Payouts',           'icon' => 'receipt',       'url' => $link('vendor.dashboard').'#live-activity', 'route' => null],
        ['name' => 'Settings',                     'icon' => 'settings',      'url' => \Illuminate\Support\Facades\Route::has('settings.show') ? route('settings.show', 'security') : '#', 'route' => 'settings.*'],
    ]);
@endphp

<aside id="dashboard-sidebar"
       class="fixed inset-y-0 left-0 z-50 flex flex-col border-r border-line bg-[#fbf5f3] transition-all duration-300 ease-in-out -translate-x-full lg:translate-x-0"
       aria-label="Vendor Dashboard Sidebar">

    {{-- Top: Brand Logo & Current Artisan Switcher --}}
    <div class="px-4 pt-4 pb-3 flex flex-col gap-3 transition-all duration-300">
        <div class="flex items-center justify-between min-h-[36px]">
            <a href="{{ $link('vendor.dashboard') }}" class="sidebar-expanded-only flex items-center gap-2 overflow-hidden">
                <img src="{{ asset('images/logo.png') }}" alt="WeddingSphere" class="h-7 w-auto object-contain">
            </a>

            <a href="{{ $link('vendor.dashboard') }}" class="sidebar-collapsed-only hidden mx-auto items-center justify-center" title="WeddingSphere Vendor Portal">
                <img src="{{ asset('images/logo-small.png') }}" alt="WeddingSphere" class="size-8 object-contain">
            </a>

            <button type="button" data-sidebar-close class="rounded-lg p-1 text-muted hover:bg-chip lg:hidden cursor-pointer" aria-label="Close Sidebar">
                <x-ws.icon name="x" :size="18" />
            </button>
        </div>

        {{-- Current Artisan Pill --}}
        <div class="sidebar-expanded-only rounded-lg border border-[#edd5c3] bg-white/85 px-3 py-2 shadow-2xs">
            <span class="block text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Current Artisan</span>
            <div class="mt-0.5 flex items-center justify-between gap-2">
                <span class="truncate text-[11.5px] font-semibold text-ink">{{ $businessName }}</span>
                <x-ws.icon name="chevrons-up-down" :size="12" class="shrink-0 text-muted" />
            </div>
        </div>

        <div class="sidebar-collapsed-only hidden mx-auto items-center justify-center size-8 rounded-lg border border-[#edd5c3] bg-[#fbf0e7] text-[#c08628] relative group cursor-pointer" title="{{ $businessName }}">
            <x-ws.icon name="store" :size="15" />
            <span class="sidebar-tooltip">{{ $businessName }}</span>
        </div>
    </div>

    {{-- Navigation Links --}}
    <nav class="flex-1 overflow-y-auto px-3 py-2 space-y-0.5 text-[12.5px] custom-scrollbar" aria-label="Vendor navigation">
        @foreach ($navItems as $item)
            @php
                $isActive = ! empty($item['route'])
                    ? request()->routeIs($item['route'])
                    : ($item['name'] === $currentNav);
            @endphp
            <a href="{{ $item['url'] }}"
               @if ($isActive) aria-current="page" @endif
               class="sidebar-nav-link group relative flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-all duration-150 {{ $isActive ? 'bg-wine text-white shadow-sm ring-1 ring-wine-dark/15' : 'text-[#4e3c42] hover:bg-[#f3e5e2] hover:text-wine' }}">
                <span class="shrink-0 flex items-center justify-center {{ $isActive ? 'text-white' : 'text-muted group-hover:text-wine' }}">
                    <x-ws.icon :name="$item['icon']" :size="16" />
                </span>
                <span class="sidebar-expanded-text flex-1 truncate transition-opacity duration-200">{{ $item['name'] }}</span>

                @if (! empty($item['chat_badge']))
                    <span data-chat-nav-badge
                          class="sidebar-expanded-text inline-flex min-w-[18px] items-center justify-center rounded-full px-1.5 py-0.5 text-[9.5px] font-bold {{ $isActive ? 'bg-white/20 text-white' : 'bg-wine text-white' }} {{ $chatUnread > 0 ? '' : 'hidden' }}">{{ $chatUnread > 99 ? '99+' : $chatUnread }}</span>
                @elseif (! empty($item['badge']))
                    <span class="sidebar-expanded-text inline-flex min-w-[18px] items-center justify-center rounded-full px-1.5 py-0.5 text-[9.5px] font-bold {{ $isActive ? 'bg-white/20 text-white' : 'bg-wine text-white' }}">
                        {{ $item['badge'] }}
                    </span>
                @endif

                <span class="sidebar-tooltip">{{ $item['name'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Bottom Artisan Profile Card --}}
    <div class="border-t border-line/60 p-3 bg-[#f8edea]/60 transition-all duration-300">
        <div class="sidebar-expanded-only flex items-center justify-between gap-2 rounded-lg p-1.5">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#dec3be] text-xs font-semibold text-wine-dark shadow-2xs">
                    @if ($authUser?->profile_photo_url)
                        <img src="{{ $authUser->profile_photo_url }}" alt="{{ $displayName }}" class="size-full object-cover">
                    @else
                        {{ $initials }}
                    @endif
                </span>
                <div class="truncate">
                    <p class="truncate text-[12px] font-semibold text-ink leading-tight">{{ $displayName }}</p>
                    <p class="truncate text-[10.5px] text-muted leading-tight">{{ $roleTitle }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" class="p-1.5 text-muted hover:text-wine hover:bg-chip rounded-md transition cursor-pointer" title="Log out" aria-label="Log out">
                    <x-ws.icon name="log-out" :size="16" />
                </button>
            </form>
        </div>

        <div class="sidebar-collapsed-only hidden flex-col items-center gap-2">
            <div class="relative group flex items-center justify-center">
                <span class="inline-flex size-9 items-center justify-center rounded-full bg-[#dec3be] text-xs font-semibold text-wine-dark shadow-2xs cursor-pointer" title="{{ $displayName }} ({{ $roleTitle }})">
                    {{ $initials }}
                </span>
                <span class="sidebar-tooltip">{{ $displayName }} ({{ $roleTitle }})</span>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="p-1.5 text-muted hover:text-wine hover:bg-chip rounded-md transition cursor-pointer" title="Log out" aria-label="Log out">
                    <x-ws.icon name="log-out" :size="16" />
                </button>
            </form>
        </div>
    </div>
</aside>

{{-- Mobile Overlay Backdrop --}}
<div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-black/40 backdrop-blur-xs lg:hidden transition-opacity"></div>
