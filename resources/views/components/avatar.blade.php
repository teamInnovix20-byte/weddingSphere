{{--
    Round profile picture + interactive account menu for headers.
    - logged out -> links directly to /login
    - logged in  -> opens a compact dropdown with Profile, Security Settings, Workspace, and Log Out
--}}
@php
    $user = auth()->user();
    $user = $user && $user->exists ? $user : null;
    $photo = $user?->profile_photo_url;
    $menuId = 'profile-menu-'.\Illuminate\Support\Str::random(6);

    $roleLabel = match ($user?->role) {
        'vendor' => 'Vendor',
        'admin' => 'Admin',
        default => 'Couple',
    };

    $dashboardUrl = match ($user?->role) {
        'vendor' => \Illuminate\Support\Facades\Route::has('vendor.dashboard') ? route('vendor.dashboard') : null,
        'admin' => \Illuminate\Support\Facades\Route::has('admin.overview') ? route('admin.overview') : null,
        default => \Illuminate\Support\Facades\Route::has('workspace.overview') ? route('workspace.overview') : null,
    };

    $dashboardLabel = match ($user?->role) {
        'vendor' => 'Vendor Portal',
        'admin' => 'Admin Console',
        default => 'My Workspace',
    };

    $circleClass = 'inline-flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-gradient-to-br from-[#d9a37f] to-[#8a4a5e] text-white shadow-[0_1px_4px_rgba(92,19,46,.25)] transition duration-200 hover:scale-105 hover:shadow-[0_3px_10px_rgba(92,19,46,.35)] focus:outline-none focus-visible:ring-2 focus-visible:ring-wine/40 cursor-pointer';
@endphp

@if (! $user)
    <a href="{{ route('login') }}"
       aria-label="Sign in to WeddingSphere"
       {{ $attributes->class([$circleClass]) }}>
        <x-icon name="user" :size="18" />
    </a>
@else
    <div {{ $attributes->class(['relative inline-flex items-center']) }} data-profile-menu>
        <button type="button"
                data-profile-menu-toggle
                aria-haspopup="true"
                aria-expanded="false"
                aria-controls="{{ $menuId }}"
                aria-label="Account menu"
                class="{{ $circleClass }}">
            @if ($photo)
                <img src="{{ $photo }}" alt="{{ $user->name }}" class="size-full object-cover">
            @else
                <x-icon name="user" :size="18" />
            @endif
        </button>

        <div id="{{ $menuId }}"
             data-profile-menu-popover
             hidden
             class="absolute right-0 top-full z-50 mt-2 w-60 overflow-hidden rounded-xl border border-line bg-white text-left shadow-xl">
            <div class="border-b border-line bg-[#fdf7f5] px-4 py-3">
                <div class="flex items-center justify-between gap-2">
                    <p class="truncate text-[12.5px] font-semibold text-ink">{{ $user->name }}</p>
                    <span class="shrink-0 rounded-full bg-wine/10 px-2 py-0.5 text-[9.5px] font-semibold text-wine">{{ $roleLabel }}</span>
                </div>
                <p class="mt-0.5 truncate text-[10.5px] text-muted">{{ $user->email }}</p>
            </div>

            <div class="py-1.5">
                @if (\Illuminate\Support\Facades\Route::has('profile.show'))
                    <a href="{{ route('profile.show') }}"
                       class="flex items-center gap-2.5 px-4 py-2 text-[12px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">
                        <x-icon name="user" :size="14" class="text-muted" />
                        <span>Profile &amp; Identity</span>
                    </a>
                @endif

                @if (\Illuminate\Support\Facades\Route::has('settings.show'))
                    <a href="{{ route('settings.show', 'security') }}"
                       class="flex items-center gap-2.5 px-4 py-2 text-[12px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">
                        <x-icon name="shield-check" :size="14" class="text-muted" />
                        <span>Security &amp; Settings</span>
                    </a>
                @endif

                @if ($dashboardUrl)
                    <a href="{{ $dashboardUrl }}"
                       class="flex items-center gap-2.5 px-4 py-2 text-[12px] font-medium text-[#4a3a3f] transition hover:bg-chip hover:text-wine">
                        <x-icon name="layout-grid" :size="14" class="text-muted" />
                        <span>{{ $dashboardLabel }}</span>
                    </a>
                @endif
            </div>

            @if (\Illuminate\Support\Facades\Route::has('logout'))
                <div class="border-t border-line py-1.5">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex w-full items-center gap-2.5 px-4 py-2 text-left text-[12px] font-medium text-[#b3262f] transition hover:bg-[#fdf2f2] cursor-pointer">
                            <x-icon name="log-out" :size="14" />
                            <span>Log Out</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endif
