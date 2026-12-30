{{--
    Collapsible settings sub-navigation for the couple, vendor and admin sidebars.
    The group is expanded automatically on Profile & Identity and Settings pages,
    and renders collapsed everywhere else.
--}}
@props([
    'variant' => 'couple',
    'label' => 'Settings',
])

@php
    $section = request()->route('section');
    $onSettings = request()->routeIs('settings.show');
    $isAdmin = $variant === 'admin';
    $panelId = 'settings-subnav-'.$variant;
    $securityUrl = route('settings.show', 'security');

    $sections = [
        ['label' => 'Profile & Identity',       'icon' => 'id-card',      'url' => route('profile.show'),                   'active' => request()->routeIs('profile.show')],
        ['label' => 'Security & Credentials',   'icon' => 'shield-check', 'url' => route('settings.show', 'security'),      'active' => $onSettings && $section === 'security'],
        ['label' => 'Notification Preferences', 'icon' => 'sliders',      'url' => route('settings.show', 'notifications'), 'active' => $onSettings && $section === 'notifications'],
        ['label' => 'Connected Accounts',       'icon' => 'share',        'url' => route('settings.show', 'connected'),     'active' => $onSettings && $section === 'connected'],
        ['label' => 'Escrow Billing & VAT',     'icon' => 'landmark',     'url' => route('settings.show', 'billing'),       'active' => $onSettings && $section === 'billing'],
        ['label' => 'Session Management',       'icon' => 'monitor',      'url' => route('settings.show', 'sessions'),      'active' => $onSettings && $section === 'sessions'],
    ];

    $groupActive = collect($sections)->contains(fn (array $item) => $item['active']);
    $expanded = $groupActive;
@endphp

@if ($isAdmin)
    <div data-settings-group data-settings-group-variant="admin">
        <a href="{{ $securityUrl }}"
           data-settings-group-toggle
           aria-expanded="{{ $expanded ? 'true' : 'false' }}"
           aria-controls="{{ $panelId }}"
           class="flex min-h-[36px] items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[12px] leading-snug transition {{ $groupActive ? 'bg-chip font-semibold text-wine' : 'text-[#4a3a3f] hover:bg-chip hover:text-wine' }}">
            <x-ws.icon name="settings" :size="15" class="shrink-0" />
            <span class="min-w-0 flex-1 break-words">{{ $label }}</span>
            <span data-settings-group-chevron
                  class="flex shrink-0 items-center text-current"
                  style="transition: transform .2s ease; transform: rotate({{ $expanded ? '180' : '0' }}deg);">
                <x-ws.icon name="chevron-down" :size="13" />
            </span>
        </a>

        <div id="{{ $panelId }}"
             data-settings-group-panel
             class="mt-0.5 space-y-0.5 pl-4"
             @if (! $expanded) hidden @endif>
            @foreach ($sections as $item)
                <a href="{{ $item['url'] }}"
                   @if ($item['active']) aria-current="page" @endif
                   class="flex min-h-[30px] items-center gap-2 rounded-lg px-2.5 py-1 text-[11.5px] leading-snug transition {{ $item['active'] ? 'bg-wine font-medium text-white shadow-[0_4px_10px_rgba(115,47,70,.25)]' : 'text-[#5a484d] hover:bg-chip hover:text-wine' }}">
                    <x-ws.icon :name="$item['icon']" :size="13" class="shrink-0" />
                    <span class="min-w-0 flex-1 break-words">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
@else
    <div data-settings-group data-settings-group-variant="{{ $variant }}" class="mt-0.5">
        <a href="{{ $securityUrl }}"
           data-settings-group-toggle
           aria-expanded="{{ $expanded ? 'true' : 'false' }}"
           aria-controls="{{ $panelId }}"
           class="sidebar-nav-link group relative flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-all duration-150 {{ $groupActive ? 'bg-[#f6e7e4] font-semibold text-wine ring-1 ring-wine/10' : 'text-[#4e3c42] hover:bg-[#f3e5e2] hover:text-wine' }}">
            <span class="flex shrink-0 items-center justify-center {{ $groupActive ? 'text-wine' : 'text-muted group-hover:text-wine' }}">
                <x-ws.icon name="settings" :size="16" />
            </span>
            <span class="sidebar-expanded-text flex-1 truncate transition-opacity duration-200">{{ $label }}</span>
            <span data-settings-group-chevron
                  class="sidebar-expanded-text flex shrink-0 items-center text-current"
                  style="transition: transform .2s ease; transform: rotate({{ $expanded ? '180' : '0' }}deg);">
                <x-ws.icon name="chevron-down" :size="14" />
            </span>
            <span class="sidebar-tooltip">{{ $label }}</span>
        </a>

        <div id="{{ $panelId }}"
             data-settings-group-panel
             class="sidebar-expanded-only mt-0.5 space-y-0.5 pl-3"
             @if (! $expanded) hidden @endif>
            @foreach ($sections as $item)
                <a href="{{ $item['url'] }}"
                   @if ($item['active']) aria-current="page" @endif
                   class="sidebar-nav-link group relative flex items-center gap-2.5 rounded-lg py-1.5 pl-4 pr-2 text-[11.5px] font-medium transition-all duration-150 {{ $item['active'] ? 'bg-wine text-white shadow-sm ring-1 ring-wine-dark/15' : 'text-[#5a484d] hover:bg-[#f3e5e2] hover:text-wine' }}">
                    <x-ws.icon :name="$item['icon']" :size="14" class="shrink-0" />
                    <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
@endif

@once
    <script>
        (function () {
            function initSettingsGroups() {
                document.querySelectorAll('[data-settings-group]').forEach(function (group) {
                    if (group.dataset.settingsGroupReady === '1') return;
                    group.dataset.settingsGroupReady = '1';

                    var toggle = group.querySelector('[data-settings-group-toggle]');
                    var panel = group.querySelector('[data-settings-group-panel]');
                    var chevron = group.querySelector('[data-settings-group-chevron]');
                    if (!toggle || !panel) return;

                    toggle.addEventListener('click', function (event) {
                        var variant = group.getAttribute('data-settings-group-variant');
                        var desktopCollapsed = variant !== 'admin'
                            && window.matchMedia('(min-width: 1024px)').matches
                            && document.body.classList.contains('sidebar-collapsed');

                        if (desktopCollapsed) return;

                        event.preventDefault();
                        var open = toggle.getAttribute('aria-expanded') !== 'true';
                        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                        panel.hidden = !open;
                        if (chevron) {
                            chevron.style.transform = open ? 'rotate(180deg)' : 'rotate(0deg)';
                        }
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSettingsGroups);
            } else {
                initSettingsGroups();
            }
        })();
    </script>
@endonce
