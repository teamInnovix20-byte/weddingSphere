{{-- Settings section tabs shown inside the admin and vendor dashboard shells. --}}
@php
    $section = request()->route('section');
    $onSettings = request()->routeIs('settings.show');

    $items = [
        ['label' => 'Profile & Identity',       'icon' => 'id-card',      'url' => route('profile.show'),                    'active' => request()->routeIs('profile.show')],
        ['label' => 'Security & Credentials',   'icon' => 'shield-check', 'url' => route('settings.show', 'security'),       'active' => $onSettings && $section === 'security'],
        ['label' => 'Notification Preferences', 'icon' => 'sliders',      'url' => route('settings.show', 'notifications'),  'active' => $onSettings && $section === 'notifications'],
        ['label' => 'Connected Accounts',       'icon' => 'share',        'url' => route('settings.show', 'connected'),      'active' => $onSettings && $section === 'connected'],
        ['label' => 'Escrow Billing & VAT',     'icon' => 'landmark',     'url' => route('settings.show', 'billing'),        'active' => $onSettings && $section === 'billing'],
        ['label' => 'Session Management',       'icon' => 'monitor',      'url' => route('settings.show', 'sessions'),       'active' => $onSettings && $section === 'sessions'],
    ];
@endphp

<nav data-settings-portal-nav
     class="mb-5 flex flex-wrap items-center gap-1 rounded-xl border border-line/70 bg-white p-1.5 shadow-2xs"
     aria-label="Account settings">
    @foreach ($items as $item)
        <a href="{{ $item['url'] }}"
           @if ($item['active']) aria-current="page" @endif
           class="inline-flex items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-[11.5px] font-semibold transition {{ $item['active'] ? 'bg-wine text-white shadow-sm' : 'text-[#4a3a3f] hover:bg-chip hover:text-wine' }}">
            <x-pf-icon :name="$item['icon']" :size="14" />
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
