@extends('layouts.dashboard')

@section('title', 'My Wedding Events — WeddingSphere')
@section('nav', 'My Weddings')

@section('content')
@php
    // Frontend only: sample data. Put photos in public/images/events/ (poruwa.jpg, gala.jpg, registration.jpg);
    // until then a gradient is shown.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';

    $events = [
        ['status' => 'active', 'status_label' => 'Confirmed / Active', 'date' => ['DEC', '18', '2025'], 'iso' => '2025-12-18', 'days_left' => '184 Days Left',
         'img' => 'images/events/poruwa.jpg', 'grad' => 'from-[#c9a24a] to-[#5c3a1a]', 'place' => 'Heritance Nuwara Eliya • Highlands', 'time' => 'Nekath: 09:42 AM',
         'title' => 'Main Poruwa Ceremony & Grand Reception',
         'desc' => 'Full traditional Kandyan Poruwa ritual with ceremonial Jayamangala Gatha, magul bera drummers, followed by high tea on the lawn and ballroom evening banquet.',
         'stats' => [['Guests', '280', 'ink'], ['Vendors', '7 of 11', 'green'], ['Allocated', 'LKR 3.50M', 'ink']],
         'bar' => ['Preparation Milestones', '72% Completed', 72, 'wine'], 'locked' => 'Photography, Poruwa, Attire, Floral', 'pending' => 'Cake & Band',
         'workspace_url' => $link('workspace.overview'), 'edit_label' => 'Edit Details'],
        ['status' => 'planning', 'status_label' => 'Planning in Progress', 'date' => ['DEC', '22', '2025'], 'iso' => '2025-12-22', 'days_left' => '188 Days Left',
         'img' => 'images/events/gala.jpg', 'grad' => 'from-[#8a3a45] to-[#3d1620]', 'place' => 'Cinnamon Grand Colombo (Oak Room)', 'time' => 'Arrival: 06:30 PM',
         'title' => 'Traditional Homecoming & Evening Gala',
         'desc' => 'Groom’s homecoming celebration with Western-style dinner dance, live acoustic band, Champagne tower pouring ceremony, and afterparty lounge.',
         'stats' => [['Guests', '220', 'ink'], ['Vendors', '3 of 8', 'gold'], ['Allocated', 'LKR 1.80M', 'ink']],
         'bar' => ['Preparation Milestones', '48% Completed', 48, 'gold'], 'locked' => 'Catering, DJ/Band, Lights', 'pending' => 'Videography, Favours',
         'workspace_url' => $link('workspace.overview')],
        ['status' => 'draft', 'status_label' => 'Draft Setup', 'date' => ['NOV', '20', '2025'], 'iso' => '2025-11-20', 'days_left' => 'Unpublished',
         'img' => 'images/events/registration.jpg', 'grad' => 'from-[#7d8a96] to-[#3a4450]', 'place' => 'Mount Lavinia Governor’s Terrace', 'time' => 'Morning: 10:30 AM',
         'title' => 'Intimate Pre-Wedding Registration & Nekath Blessings',
         'desc' => 'Official civil legal registration followed by an auspicious Pirith blessing and private family brunch with immediate relatives and witnesses.',
         'stats' => [['Guests', '45', 'ink'], ['Vendors', '1 of 4', 'ink'], ['Allocated', 'LKR 450K', 'ink']],
         'bar' => ['Setup Progress', '25% (Drafting)', 25, 'gray']],
    ];

    $ritual = [['09:42 AM (Facing South)', 'Ascent to Poruwa', '#2f7544'], ['09:56 AM', 'Tying of Nuul & Rings', '#2f7544'], ['10:14 AM', 'Traditional Oil Lamp', '#8a5a1d']];
    $split = [['Poruwa & Reception (Highlands)', 60.8, 'bg-wine-dark'], ['Homecoming Gala (Colombo)', 31.3, 'bg-[#8a5a1d]'], ['Pre-Wedding Registration', 7.9, 'bg-[#8a7a7e]']];
    $rituals = [['done', '7 Bulath Heppuwa (Betel leaf offerings) ordered from Galle woodcarvers'], ['done', 'Kandyan Mul Anduma (Groom) fitting verified with Kandy artisan'], ['pending', 'Pure virgin white pirith nool (sacred thread) package pickup'], ['todo', 'Traditional Kiri-Bath (Milk Rice) ceremonial cutter set booking']];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="weddings-app">

    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
        <div>
            <p class="mb-1.5 inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink"><x-ws.icon name="house" :size="12" /> Shenali &amp; Dinuka’s Wedding Journey <span class="font-medium text-muted">• Multi-Day Master Itinerary</span></p>
            <h1 class="font-serif text-[32px] font-semibold leading-tight tracking-tight text-wine-dark">My Wedding Events</h1>
            <p class="mt-1.5 max-w-xl text-[12.5px] leading-relaxed text-muted">Manage your multi-day ceremonies, sacred poruwa rituals, and grand banquets across Sri Lanka in one harmonious suite.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <x-ws.btn icon="calendar" size="lg" href="{{ $link('workspace.checklist') }}">Timeline View</x-ws.btn>
            <x-ws.btn variant="primary" icon="plus" size="lg" id="create-event">Create New Event</x-ws.btn>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ws.stat-card label="Total Events" value="03" suffix="Multi-Venue" icon="party" iconTone="gold"><p class="mt-1 text-[10.5px] text-muted">Poruwa, Gala &amp; Legal</p></x-ws.stat-card>
        <x-ws.stat-card label="Island Locations" value="3" suffix="Districts" icon="map-pin" iconTone="gray"><p class="mt-1 text-[10.5px] text-muted">Nuwara Eliya, Colombo</p></x-ws.stat-card>
        <x-ws.stat-card label="Combined Budget" value="LKR 5.75M" icon="wallet" iconTone="rose"><p class="mt-1.5 inline-flex items-center gap-1.5 text-[10.5px] text-[#2f7544]"><span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> 61% Committed Overall</p></x-ws.stat-card>
        <x-ws.stat-card label="Total Expected RSVPs" value="545" suffix="Guests" icon="users" iconTone="gold"><p class="mt-1 text-[10.5px] font-medium text-[#2f7544]">380 Dietary Confirmed</p></x-ws.stat-card>
    </div>

    {{-- Toolbar --}}
    <x-ws.card class="flex flex-col gap-3 p-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-2" id="event-tabs">
            <x-ws.pill :active="true" data-tab="all">All Events (3)</x-ws.pill>
            <x-ws.pill data-tab="active">Active &amp; Planning (2)</x-ws.pill>
            <x-ws.pill data-tab="draft">Draft (1)</x-ws.pill>
            <x-ws.pill data-tab="completed">Completed (0)</x-ws.pill>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <label class="relative"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="13" /></span><input id="event-search" type="search" placeholder="Search ceremonies..." class="h-9 w-52 rounded-lg bg-field pl-8 pr-3 text-[11.5px] outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15"></label>
            <button type="button" id="sort-btn" class="inline-flex h-9 items-center gap-2 rounded-lg border border-line bg-white px-3 text-[11.5px] font-medium text-ink hover:border-wine/30"><x-ws.icon name="arrow-up-down" :size="12" /> <span>Date: Nearest First</span></button>
            <div class="inline-flex rounded-lg bg-chip p-0.5" id="view-toggle">
                <button type="button" data-view="list" class="flex size-8 items-center justify-center rounded-md bg-white text-wine shadow-2xs" aria-label="List view"><x-ws.icon name="list-filter" :size="14" /></button>
                <button type="button" data-view="grid" class="flex size-8 items-center justify-center rounded-md text-muted hover:text-wine" aria-label="Grid view"><x-ws.icon name="layout-grid" :size="14" /></button>
            </div>
        </div>
    </x-ws.card>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_380px]">

        {{-- Events --}}
        <div class="min-w-0">
            <div id="event-list" class="space-y-5">
                @foreach ($events as $ev)
                    <x-ws.event-card :event="$ev" />
                @endforeach
            </div>
            <p id="event-empty" class="hidden rounded-xl border border-dashed border-line bg-white py-14 text-center text-[12.5px] text-muted">No ceremonies match your filters.</p>
        </div>

        {{-- Side panels --}}
        <div class="min-w-0 space-y-5">

            <x-ws.card class="relative overflow-hidden bg-gradient-to-br from-white via-white to-[#fdf0d4] p-5">
                <x-ws.icon name="rings" :size="120" class="pointer-events-none absolute -right-8 -top-6 text-[#f3e6d0]" />
                <div class="relative">
                    <div class="flex items-center justify-between"><span class="flex size-9 items-center justify-center rounded-xl bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="sparkles" :size="17" /></span><span class="text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Nekath Astrological Desk</span></div>
                    <h2 class="mt-3 font-serif text-[20px] font-semibold leading-snug text-wine-dark">Poruwa Auspicious Windows Synchronized</h2>
                    <p class="mt-2 text-[12px] leading-relaxed text-muted">Your astrological timings (Poruwa stepping, Tali tying, milk pot boiling) are verified by Dr. K. Wickramasinghe for maximum harmony and prosperity.</p>
                    <ul class="mt-3 space-y-1.5 rounded-lg bg-white/80 p-3 text-[11.5px]">
                        @foreach ($ritual as [$t, $l, $c])<li class="flex items-center justify-between gap-2"><span class="inline-flex items-center gap-2 text-ink"><span class="size-1.5 rounded-full" style="background: {{ $c }}"></span>{{ $l }}</span><b class="text-ink">{{ $t }}</b></li>@endforeach
                    </ul>
                    <div class="mt-3 flex gap-2">
                        <x-ws.btn class="h-11 flex-1 !bg-[#7a5a14] !text-white hover:!bg-[#684c0f]" icon="headset" onclick="showToast('Connecting you with Dr. Wickramasinghe…', 'info')">Consult Astrologer</x-ws.btn>
                        <button type="button" class="flex size-11 items-center justify-center rounded-lg bg-white text-ink shadow-2xs transition hover:shadow-md" aria-label="Download Nekath chart" onclick="showToast('Downloading Nekath chart…', 'info')"><x-ws.icon name="download" :size="15" /></button>
                    </div>
                </div>
            </x-ws.card>

            <x-ws.card class="p-5">
                <div class="flex items-start justify-between"><div><h2 class="font-serif text-[20px] font-semibold text-wine-dark">Budget Allocation</h2><p class="text-[11px] text-muted">Total LKR 5,750,000 committed</p></div><x-ws.badge tone="green" class="normal-case">On Track</x-ws.badge></div>
                <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-[#f1e4e1]">@foreach ($split as [$l, $p, $c])<div class="{{ $c }}" style="width: {{ $p }}%" title="{{ $l }}"></div>@endforeach</div>
                <ul class="mt-3 space-y-2 text-[11.5px]">@foreach ($split as [$l, $p, $c])<li class="flex items-center justify-between"><span class="inline-flex items-center gap-2 text-ink"><span class="size-2 rounded-full {{ $c }}"></span>{{ $l }}</span><b class="text-ink">{{ $p }}%</b></li>@endforeach</ul>
                <a href="{{ $link('workspace.budget') }}" class="mt-4 inline-flex items-center gap-1 text-[11.5px] font-semibold text-wine-dark hover:underline">Open Comprehensive Budget Sheet <x-ws.icon name="arrow-right" :size="12" /></a>
            </x-ws.card>

            <x-ws.card class="p-5">
                <h2 class="inline-flex items-center gap-2 font-serif text-[20px] font-semibold text-wine-dark"><x-ws.icon name="star" :size="16" /> Ceremonial Checklist</h2>
                <p class="mt-1 text-[11px] text-muted">Crucial cultural assets required across Nuwara Eliya and Colombo dates:</p>
                <ul class="mt-3 space-y-3">
                    @foreach ($rituals as [$st, $t])
                        <li class="flex gap-2.5 text-[11.5px] leading-snug text-ink"><x-ws.icon :name="$st === 'done' ? 'circle-check' : ($st === 'pending' ? 'clock' : 'circle-alert')" :size="15" class="mt-0.5 shrink-0 {{ $st === 'done' ? 'text-[#2f7544]' : ($st === 'pending' ? 'text-[#c47a14]' : 'text-muted-2') }}" /> {{ $t }}</li>
                    @endforeach
                </ul>
                <p class="mt-4 flex justify-between border-t border-line/60 pt-3 text-[11px]"><span class="text-muted">3 of 8 items cleared</span><a href="{{ $link('workspace.checklist') }}" class="font-semibold text-wine-dark hover:underline">View All Rituals</a></p>
            </x-ws.card>

            <x-ws.card class="p-4">
                <div class="flex items-center justify-between"><p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-gold-ink">Multi-Venue Logistics</p><a href="#" class="text-[11px] font-semibold text-[#8a6410] hover:underline">Route Map</a></div>
                <div class="relative mt-2.5 flex h-44 items-end overflow-hidden rounded-xl bg-gradient-to-br from-[#d6e6d3] to-[#b9d3c0] p-2.5">
                    <x-bg-image src="images/events/route-map.jpg" />
                    <div class="relative z-10 flex w-full items-center justify-between rounded-lg bg-white/95 px-3 py-2 shadow"><div><p class="text-[12px] font-bold text-ink">Nuwara Eliya → Colombo</p><p class="text-[10.5px] text-muted">162 km • 4h 30m convoy route</p></div><x-ws.icon name="car" :size="16" class="text-wine" /></div>
                </div>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const list = document.getElementById('event-list'), empty = document.getElementById('event-empty');
    const cards = () => [...list.querySelectorAll('[data-event]')];
    let tab = 'all', q = '', asc = true;

    function apply() {
        let n = 0;
        cards().forEach(c => {
            const okTab = tab === 'all' || (tab === 'active' ? ['active', 'planning'].includes(c.dataset.status) : c.dataset.status === tab);
            const show = okTab && (!q || c.textContent.toLowerCase().includes(q));
            c.classList.toggle('hidden', !show); if (show) n++;
        });
        empty.classList.toggle('hidden', n > 0);
    }

    document.querySelectorAll('[data-tab]').forEach(p => p.addEventListener('click', () => {
        tab = p.dataset.tab;
        document.querySelectorAll('[data-tab]').forEach(x => { const on = x === p; x.classList.toggle('bg-wine-dark', on); x.classList.toggle('text-white', on); x.classList.toggle('shadow-xs', on); x.classList.toggle('bg-chip', !on); x.classList.toggle('text-[#4e3c42]', !on); });
        apply();
    }));
    document.getElementById('event-search').addEventListener('input', (e) => { q = e.target.value.trim().toLowerCase(); apply(); });

    document.getElementById('sort-btn').addEventListener('click', (e) => {
        asc = !asc;
        cards().sort((a, b) => (a.dataset.date > b.dataset.date ? 1 : -1) * (asc ? 1 : -1)).forEach(c => list.append(c));
        e.currentTarget.querySelector('span').textContent = asc ? 'Date: Nearest First' : 'Date: Furthest First';
    });

    // list / grid view
    document.querySelectorAll('[data-view]').forEach(b => b.addEventListener('click', () => {
        const grid = b.dataset.view === 'grid';
        list.className = grid ? 'grid gap-5 md:grid-cols-2 [&>article]:block' : 'space-y-5';
        document.querySelectorAll('[data-view]').forEach(x => { const on = x === b; x.classList.toggle('bg-white', on); x.classList.toggle('text-wine', on); x.classList.toggle('shadow-2xs', on); x.classList.toggle('text-muted', !on); });
    }));

    // delete draft
    list.addEventListener('click', (e) => {
        const d = e.target.closest('[data-delete-draft]'); if (!d) return;
        if (confirm('Delete this draft event? This cannot be undone.')) { d.closest('[data-event]').remove(); apply(); showToast('Draft deleted', 'info'); }
    });

    document.getElementById('create-event').addEventListener('click', () => showToast('Starting a new event draft…', 'info'));
})();
</script>
@endpush
