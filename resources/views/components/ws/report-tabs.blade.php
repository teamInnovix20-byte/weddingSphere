{{--
    Reports sub-navigation - the same tab bar on all seven report pages.
    Usage:  <x-ws.report-tabs active="overview" />
    active = overview | wedding-summary | bookings | budget | vendors | venues | guests
--}}
@props(['active' => 'overview'])
@php
    $tabs = [
        ['key' => 'overview',        'label' => 'Overview',                  'route' => 'workspace.reports.index',          'icon' => 'file-text'],
        ['key' => 'wedding-summary', 'label' => 'Wedding Summary',           'route' => 'workspace.reports.wedding-summary', 'icon' => 'heart'],
        ['key' => 'bookings',        'label' => 'Booking Reports',           'route' => 'workspace.reports.bookings',        'icon' => 'calendar-check'],
        ['key' => 'budget',          'label' => 'Budget & Expense Analytics','route' => 'workspace.reports.budget',          'icon' => 'trending-up'],
        ['key' => 'vendors',         'label' => 'Vendor Performance SLA',    'route' => 'workspace.reports.vendors',         'icon' => 'award'],
        ['key' => 'venues',          'label' => 'Venue Search Intelligence', 'route' => 'workspace.reports.venues',          'icon' => 'building'],
        ['key' => 'guests',          'label' => 'Guest & RSVP Reports',      'route' => 'workspace.reports.guests',          'icon' => 'users'],
    ];
    $link = fn (string $name) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : '#';
@endphp
<div {{ $attributes->class(['rounded-xl border border-line/80 bg-white p-1.5 shadow-2xs']) }}>
    <nav class="flex gap-1 overflow-x-auto" aria-label="Reports sections">
        @foreach ($tabs as $tab)
            @php $isActive = $tab['key'] === $active; @endphp
            <a href="{{ $link($tab['route']) }}"
               class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-2 text-[11.5px] font-semibold transition duration-150 {{ $isActive ? 'bg-wine text-white shadow-xs' : 'text-muted hover:bg-bg-soft hover:text-wine' }}"
               @if ($isActive) aria-current="page" @endif>
                <x-ws.icon :name="$tab['icon']" :size="13" />
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>
</div>
