{{-- Left menu of the Profile & Settings screens. --}}
@php
    $section = request()->route('section');
    $onSettings = request()->routeIs('settings.show');
    $sideUser = auth()->user();

    $items = [
        ['label' => 'Profile & Identity',       'icon' => 'id-card',      'url' => route('profile.show'),                'active' => request()->routeIs('profile.show')],
        ['label' => 'Security & Credentials',   'icon' => 'shield-check', 'url' => route('settings.show', 'security'),      'active' => $onSettings && $section === 'security'],
        ['label' => 'Notification Preferences', 'icon' => 'sliders',      'url' => route('settings.show', 'notifications'), 'active' => $onSettings && $section === 'notifications'],
        ['label' => 'Connected Accounts',       'icon' => 'share',        'url' => route('settings.show', 'connected'),     'active' => $onSettings && $section === 'connected'],
        ['label' => 'Escrow Billing & VAT',     'icon' => 'landmark',     'url' => route('settings.show', 'billing'),       'active' => $onSettings && $section === 'billing'],
        ['label' => 'Session Management',       'icon' => 'monitor',      'url' => route('settings.show', 'sessions'),      'active' => $onSettings && $section === 'sessions'],
    ];

    $homeRoute = match ($sideUser?->role) {
        'admin' => 'admin.overview',
        'vendor' => 'vendor.dashboard',
        default => 'workspace.overview',
    };
@endphp

<aside class="pp-side">
    <a href="{{ url('/') }}" class="pp-logo" aria-label="WeddingSphere home">
        <img src="{{ asset('images/logo.png') }}" alt="WeddingSphere">
    </a>

    <p class="pp-side-label">Account Settings</p>

    <nav class="pp-nav" aria-label="Profile and settings menu">
        @foreach ($items as $item)
            <a href="{{ $item['url'] }}" @if ($item['active']) class="is-active" aria-current="page" @endif>
                <x-pf-icon :name="$item['icon']" :size="16" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="pp-side-bottom">
        <div class="pp-vault">
            <div class="pp-vault-top">
                <span>Online Payments</span>
                <span class="pp-active">Coming later</span>
            </div>
            Escrow gateway not connected
        </div>

        <a href="{{ \Illuminate\Support\Facades\Route::has($homeRoute) ? route($homeRoute) : route('portal.index') }}" class="pp-back">
            <x-pf-icon name="store" :size="14" /> Back to Dashboard
        </a>
    </div>
</aside>
