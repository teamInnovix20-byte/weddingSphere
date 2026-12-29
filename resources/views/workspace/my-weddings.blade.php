@extends('layouts.dashboard')

@section('title', 'My Wedding Events — WeddingSphere')
@section('nav', 'My Weddings')

@section('content')
@php
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $formatMoney = fn (float $amount): string => $amount >= 1000000
        ? 'LKR '.number_format($amount / 1000000, 2).'M'
        : 'LKR '.number_format($amount, 0);
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="weddings-app">

    @if (session('status'))
        <div role="status" data-auto-dismiss="5000"
             class="flex items-center justify-between gap-3 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-[12.5px] font-semibold text-success-ink">
            <span class="flex items-center gap-2">
                <x-ws.icon name="check" :size="16" /> {{ session('status') }}
            </span>
        </div>
    @endif

    @if (session('budget_warning') || $kpis['is_over_budget'])
        <div role="alert"
             class="flex flex-col justify-between gap-3 rounded-2xl border border-[#e7b7bd] bg-[#fdf2f2] px-5 py-4 text-[#9e2230] sm:flex-row sm:items-center">
            <div class="flex items-start gap-3">
                <x-ws.icon name="circle-alert" :size="18" class="mt-0.5 shrink-0" />
                <div>
                    <p class="text-[13px] font-bold">Budget Limit Exceeded</p>
                    <p class="mt-0.5 text-[12px]">
                        {{ session('budget_warning') ?? ('Your accepted vendor bookings & expenses (LKR '.number_format($kpis['total_committed'], 0).') exceed your budget limit (LKR '.number_format($kpis['total_budget_limit'], 0).') by LKR '.number_format($kpis['over_budget_by'], 0).'.') }}
                    </p>
                </div>
            </div>
            @if ($primaryWedding)
                <button type="button"
                        data-open-budget-modal
                        data-budget-action="{{ route('workspace.weddings.budget.update', $primaryWedding) }}"
                        data-wedding-title="{{ $primaryWedding->title }}"
                        data-wedding-budget="{{ $primaryWedding->total_budget ?? 0 }}"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-[#9e2230] px-4 py-2 text-[11.5px] font-semibold text-white transition hover:bg-[#7d1925] cursor-pointer">
                    <x-ws.icon name="wallet" :size="13" /> Adjust Budget Limit
                </button>
            @endif
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-[#e7b7bd] bg-[#fdf2f2] px-5 py-3 text-[12px] font-semibold text-[#9e2230]">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
        <div>
            <p class="mb-1.5 inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink">
                <x-ws.icon name="house" :size="12" /> {{ $coupleLabel }} <span class="font-medium text-muted">• Master Ceremony &amp; Budget View</span>
            </p>
            <h1 class="font-serif text-[32px] font-semibold leading-tight tracking-tight text-wine-dark">My Wedding Events</h1>
            <p class="mt-1.5 max-w-xl text-[12.5px] leading-relaxed text-muted">
                Set your budget limit per celebration and monitor live deductions whenever vendors accept or confirm your booking requests.
            </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            @if ($primaryWedding)
                <button type="button"
                        data-open-budget-modal
                        data-budget-action="{{ route('workspace.weddings.budget.update', $primaryWedding) }}"
                        data-wedding-title="{{ $primaryWedding->title }}"
                        data-wedding-budget="{{ $primaryWedding->total_budget ?? 0 }}"
                        class="inline-flex h-11 items-center gap-2 rounded-lg border border-line bg-white px-4 text-[12.5px] font-semibold text-ink transition hover:border-wine/40 hover:text-wine cursor-pointer">
                    <x-ws.icon name="wallet" :size="15" /> Set Budget Limit
                </button>
            @endif
            <x-ws.btn variant="primary" icon="plus" size="lg" data-open-create-event>Create New Event</x-ws.btn>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ws.stat-card label="Total Events" value="{{ str_pad((string) $kpis['events_count'], 2, '0', STR_PAD_LEFT) }}" suffix="{{ $kpis['events_count'] === 1 ? 'Ceremony' : 'Events' }}" icon="party" iconTone="gold">
            <p class="mt-1 text-[10.5px] text-muted">{{ $kpis['locations_label'] }}</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Budget Limit" value="{{ $formatMoney($kpis['total_budget_limit']) }}" icon="wallet" iconTone="{{ $kpis['is_over_budget'] ? 'rose' : 'green' }}">
            <p class="mt-1 text-[10.5px] text-muted">{{ $kpis['committed_pct'] }}% committed (LKR {{ number_format($kpis['total_committed'], 0) }})</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="{{ $kpis['is_over_budget'] ? 'Over Budget By' : 'Remaining Budget' }}"
                        value="{{ $formatMoney($kpis['is_over_budget'] ? $kpis['over_budget_by'] : max(0, $kpis['total_remaining'])) }}"
                        icon="{{ $kpis['is_over_budget'] ? 'circle-alert' : 'shield-check' }}"
                        iconTone="{{ $kpis['is_over_budget'] ? 'rose' : 'green' }}">
            <p class="mt-1 text-[10.5px] font-medium {{ $kpis['is_over_budget'] ? 'text-[#b3262f]' : 'text-[#2f7544]' }}">
                {{ $kpis['is_over_budget'] ? 'Accepted bookings exceed budget limit' : 'Available for upcoming bookings' }}
            </p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Guest Target" value="{{ number_format($kpis['expected_guests']) }}" suffix="Guests" icon="users" iconTone="gold">
            <p class="mt-1 text-[10.5px] font-medium text-[#2f7544]">{{ $kpis['attending_guests'] }} RSVPs attending</p>
        </x-ws.stat-card>
    </div>

    {{-- Toolbar --}}
    <x-ws.card class="flex flex-col gap-3 p-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-2" id="event-tabs">
            <x-ws.pill :active="true" data-tab="all">All Events ({{ $statusCounts['all'] }})</x-ws.pill>
            <x-ws.pill data-tab="active">Active &amp; Planning ({{ $statusCounts['active'] }})</x-ws.pill>
            <x-ws.pill data-tab="draft">Draft ({{ $statusCounts['draft'] }})</x-ws.pill>
            <x-ws.pill data-tab="completed">Completed ({{ $statusCounts['completed'] }})</x-ws.pill>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <label class="relative"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="13" /></span><input id="event-search" type="search" placeholder="Search ceremonies..." class="h-9 w-52 rounded-lg bg-field pl-8 pr-3 text-[11.5px] outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15"></label>
            <button type="button" id="sort-btn" class="inline-flex h-9 items-center gap-2 rounded-lg border border-line bg-white px-3 text-[11.5px] font-medium text-ink hover:border-wine/30 cursor-pointer"><x-ws.icon name="arrow-up-down" :size="12" /> <span>Date: Nearest First</span></button>
            <div class="inline-flex rounded-lg bg-chip p-0.5" id="view-toggle">
                <button type="button" data-view="list" class="flex size-8 items-center justify-center rounded-md bg-white text-wine shadow-2xs cursor-pointer" aria-label="List view"><x-ws.icon name="list-filter" :size="14" /></button>
                <button type="button" data-view="grid" class="flex size-8 items-center justify-center rounded-md text-muted hover:text-wine cursor-pointer" aria-label="Grid view"><x-ws.icon name="layout-grid" :size="14" /></button>
            </div>
        </div>
    </x-ws.card>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_380px]">

        {{-- Events --}}
        <div class="min-w-0">
            @if ($events->isEmpty())
                <x-ws.card class="p-10 text-center">
                    <p class="font-serif text-[20px] font-semibold text-wine-dark">No wedding events created yet</p>
                    <p class="mt-1.5 text-[12.5px] text-muted">Create your first ceremony and set an LKR budget limit so accepted vendor bookings track automatically.</p>
                    <div class="mt-4">
                        <x-ws.btn variant="primary" icon="plus" size="md" data-open-create-event>Create Your First Event</x-ws.btn>
                    </div>
                </x-ws.card>
            @else
                <div id="event-list" class="space-y-5">
                    @foreach ($events as $ev)
                        <x-ws.event-card :event="$ev" />
                    @endforeach
                </div>
                <p id="event-empty" class="hidden rounded-xl border border-dashed border-line bg-white py-14 text-center text-[12.5px] text-muted">No ceremonies match your filters.</p>
            @endif
        </div>

        {{-- Side panels --}}
        <div class="min-w-0 space-y-5">

            {{-- Nekath / Auspicious Time Summary --}}
            <x-ws.card class="relative overflow-hidden bg-gradient-to-br from-white via-white to-[#fdf0d4] p-5">
                <x-ws.icon name="rings" :size="120" class="pointer-events-none absolute -right-8 -top-6 text-[#f3e6d0]" />
                <div class="relative">
                    <div class="flex items-center justify-between">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="sparkles" :size="17" /></span>
                        <span class="text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Ceremony Schedule</span>
                    </div>
                    <h2 class="mt-3 font-serif text-[20px] font-semibold leading-snug text-wine-dark">
                        {{ $primaryWedding?->nekath_time ? 'Nekath Synchronized: '.$primaryWedding->nekath_time : 'Set Your Auspicious Time' }}
                    </h2>
                    <p class="mt-2 text-[12px] leading-relaxed text-muted">
                        {{ $primaryWedding?->venue_name ? 'Primary venue: '.$primaryWedding->venue_name : 'Add your venue and Nekath time on your wedding profile.' }}
                    </p>
                    <div class="mt-3">
                        <x-ws.btn variant="soft" size="sm" href="{{ $link('profile.show') }}" icon="edit">Edit Ceremony Details</x-ws.btn>
                    </div>
                </div>
            </x-ws.card>

            {{-- Live Budget Status Card --}}
            <x-ws.card class="p-5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Budget Allocation</h2>
                        <p class="text-[11px] text-muted">LKR {{ number_format($kpis['total_committed'], 0) }} of LKR {{ number_format($kpis['total_budget_limit'], 0) }} committed</p>
                    </div>
                    <x-ws.badge :tone="$kpis['is_over_budget'] ? 'rose' : 'green'" class="normal-case">
                        {{ $kpis['is_over_budget'] ? 'Over Limit' : 'On Track' }}
                    </x-ws.badge>
                </div>

                @if (! empty($split))
                    <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-[#f1e4e1]">
                        @foreach ($split as [$l, $p, $c])
                            <div class="{{ $c }}" style="width: {{ $p }}%" title="{{ $l }}"></div>
                        @endforeach
                    </div>
                    <ul class="mt-3 space-y-2 text-[11.5px]">
                        @foreach ($split as [$l, $p, $c])
                            <li class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 truncate text-ink"><span class="size-2 shrink-0 rounded-full {{ $c }}"></span>{{ $l }}</span>
                                <b class="shrink-0 text-ink">{{ $p }}%</b>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 rounded-lg bg-[#fbf3f1] px-3 py-2.5 text-[11.5px] text-muted">
                        Open your Budget Hub to split your LKR {{ number_format($kpis['total_budget_limit'], 0) }} limit across categories.
                    </p>
                @endif

                <a href="{{ $link('workspace.budget') }}" class="mt-4 inline-flex items-center gap-1 text-[11.5px] font-semibold text-wine-dark hover:underline">
                    Open Comprehensive Budget Sheet <x-ws.icon name="arrow-right" :size="12" />
                </a>
            </x-ws.card>

            {{-- Live Checklist Preview --}}
            <x-ws.card class="p-5">
                <h2 class="inline-flex items-center gap-2 font-serif text-[20px] font-semibold text-wine-dark"><x-ws.icon name="star" :size="16" /> Ceremonial Checklist</h2>
                @if ($tasks->isNotEmpty())
                    <ul class="mt-3 space-y-3">
                        @foreach ($tasks as $task)
                            <li class="flex gap-2.5 text-[11.5px] leading-snug text-ink">
                                <x-ws.icon :name="$task->is_completed ? 'circle-check' : 'clock'" :size="15"
                                           class="mt-0.5 shrink-0 {{ $task->is_completed ? 'text-[#2f7544]' : 'text-[#c47a14]' }}" />
                                <span>{{ $task->title }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-4 flex justify-between border-t border-line/60 pt-3 text-[11px]">
                        <span class="text-muted">{{ $completedTasksCount }} of {{ $totalTasksCount }} items cleared</span>
                        <a href="{{ $link('workspace.checklist') }}" class="font-semibold text-wine-dark hover:underline">View All Tasks</a>
                    </p>
                @else
                    <p class="mt-2 text-[11.5px] text-muted">No checklist items added yet.</p>
                    <a href="{{ $link('workspace.checklist') }}" class="mt-3 inline-flex items-center gap-1 text-[11.5px] font-semibold text-wine-dark hover:underline">
                        Open Wedding Checklist <x-ws.icon name="arrow-right" :size="12" />
                    </a>
                @endif
            </x-ws.card>
        </div>
    </div>
</div>

{{-- Edit Budget Limit Modal --}}
<dialog id="editBudgetDialog" class="m-auto w-full max-w-[440px] rounded-2xl border border-line bg-white p-6 text-left shadow-2xl backdrop:bg-black/45">
    <form method="POST" id="editBudgetForm" action="">
        @csrf
        @method('PATCH')

        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="font-serif text-[22px] font-bold text-wine-dark">Set Wedding Budget Limit</h2>
                <p id="editBudgetWeddingTitle" class="mt-0.5 text-[12px] text-muted">Update your maximum budget ceiling (LKR).</p>
            </div>
            <button type="button" data-close-modal class="rounded-lg p-1 text-muted hover:bg-chip hover:text-wine cursor-pointer" aria-label="Close">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <div class="mt-4">
            <label for="budget_limit_input" class="block text-[11.5px] font-semibold text-ink">Maximum Budget Limit (LKR)</label>
            <input id="budget_limit_input" name="total_budget" type="number" min="0" step="1000" required
                   class="mt-1.5 h-11 w-full rounded-lg border border-line bg-field px-3 text-[13px] font-semibold text-ink outline-none focus:border-wine focus:bg-white">
            <p class="mt-1.5 text-[11px] text-muted">Accepted vendor bookings automatically deduct from your remaining balance and warn if this limit is exceeded.</p>
        </div>

        <div class="mt-5 flex justify-end gap-2 border-t border-line pt-4">
            <x-ws.btn type="button" variant="outline" size="sm" data-close-modal>Cancel</x-ws.btn>
            <x-ws.btn type="submit" variant="primary" size="sm" icon="check">Save Budget Limit</x-ws.btn>
        </div>
    </form>
</dialog>

{{-- Create New Event Modal --}}
<dialog id="createEventDialog" class="m-auto w-full max-w-[520px] rounded-2xl border border-line bg-white p-6 text-left shadow-2xl backdrop:bg-black/45">
    <form method="POST" action="{{ route('workspace.weddings.store') }}" class="space-y-3.5">
        @csrf

        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="font-serif text-[22px] font-bold text-wine-dark">Create New Wedding Event</h2>
                <p class="mt-0.5 text-[12px] text-muted">Add a ceremony and set its LKR budget ceiling.</p>
            </div>
            <button type="button" data-close-modal class="rounded-lg p-1 text-muted hover:bg-chip hover:text-wine cursor-pointer" aria-label="Close">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <div>
            <label for="ev_title" class="block text-[11.5px] font-semibold text-ink">Event Title</label>
            <input id="ev_title" name="title" type="text" required placeholder="e.g. Colombo Homecoming Gala"
                   class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="ev_type" class="block text-[11.5px] font-semibold text-ink">Ceremony Type</label>
                <select id="ev_type" name="ceremony_type" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    @foreach ($ceremonyLabels as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ev_loc" class="block text-[11.5px] font-semibold text-ink">District / Location</label>
                <select id="ev_loc" name="location" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    @foreach ($locations as $slug => $label)
                        <option value="{{ $slug }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ev_date" class="block text-[11.5px] font-semibold text-ink">Ceremony Date</label>
                <input id="ev_date" name="wedding_date" type="date"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div>
                <label for="ev_budget" class="block text-[11.5px] font-semibold text-ink">Budget Limit (LKR)</label>
                <input id="ev_budget" name="total_budget" type="number" min="0" step="1000" required value="1500000"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div>
                <label for="ev_guests" class="block text-[11.5px] font-semibold text-ink">Expected Guests</label>
                <input id="ev_guests" name="guest_count_target" type="number" min="1" value="150"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div>
                <label for="ev_status" class="block text-[11.5px] font-semibold text-ink">Status</label>
                <select id="ev_status" name="status" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    <option value="active">Confirmed / Active</option>
                    <option value="planning">Planning in Progress</option>
                    <option value="draft">Draft Setup</option>
                </select>
            </div>
        </div>

        <div>
            <label for="ev_venue" class="block text-[11.5px] font-semibold text-ink">Venue Name (Optional)</label>
            <input id="ev_venue" name="venue_name" type="text" placeholder="e.g. Cinnamon Grand Colombo"
                   class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
        </div>

        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <x-ws.btn type="button" variant="outline" size="sm" data-close-modal>Cancel</x-ws.btn>
            <x-ws.btn type="submit" variant="primary" size="sm" icon="plus">Create Event</x-ws.btn>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
(() => {
    const list = document.getElementById('event-list');
    const empty = document.getElementById('event-empty');
    const cards = () => list ? [...list.querySelectorAll('[data-event]')] : [];
    let tab = 'all', q = '', asc = true;

    function apply() {
        if (!list) return;
        let n = 0;
        cards().forEach(c => {
            const okTab = tab === 'all' || (tab === 'active' ? ['active', 'planning'].includes(c.dataset.status) : c.dataset.status === tab);
            const show = okTab && (!q || c.textContent.toLowerCase().includes(q));
            c.classList.toggle('hidden', !show);
            if (show) n++;
        });
        if (empty) empty.classList.toggle('hidden', n > 0);
    }

    document.querySelectorAll('[data-tab]').forEach(p => p.addEventListener('click', () => {
        tab = p.dataset.tab;
        document.querySelectorAll('[data-tab]').forEach(x => {
            const on = x === p;
            x.classList.toggle('bg-wine-dark', on);
            x.classList.toggle('text-white', on);
            x.classList.toggle('shadow-xs', on);
            x.classList.toggle('bg-chip', !on);
            x.classList.toggle('text-[#4e3c42]', !on);
        });
        apply();
    }));

    document.getElementById('event-search')?.addEventListener('input', (e) => {
        q = e.target.value.trim().toLowerCase();
        apply();
    });

    document.getElementById('sort-btn')?.addEventListener('click', (e) => {
        if (!list) return;
        asc = !asc;
        cards().sort((a, b) => (a.dataset.date > b.dataset.date ? 1 : -1) * (asc ? 1 : -1)).forEach(c => list.append(c));
        e.currentTarget.querySelector('span').textContent = asc ? 'Date: Nearest First' : 'Date: Furthest First';
    });

    document.querySelectorAll('[data-view]').forEach(b => b.addEventListener('click', () => {
        if (!list) return;
        const grid = b.dataset.view === 'grid';
        list.className = grid ? 'grid gap-5 md:grid-cols-2 [&>article]:block' : 'space-y-5';
        document.querySelectorAll('[data-view]').forEach(x => {
            const on = x === b;
            x.classList.toggle('bg-white', on);
            x.classList.toggle('text-wine', on);
            x.classList.toggle('shadow-2xs', on);
            x.classList.toggle('text-muted', !on);
        });
    }));

    // Edit Budget Limit modal
    const budgetDialog = document.getElementById('editBudgetDialog');
    const budgetForm = document.getElementById('editBudgetForm');
    const budgetInput = document.getElementById('budget_limit_input');
    const budgetTitle = document.getElementById('editBudgetWeddingTitle');

    document.querySelectorAll('[data-open-budget-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            if (!budgetDialog || !budgetForm) return;
            budgetForm.action = btn.dataset.budgetAction || '';
            if (budgetTitle) budgetTitle.textContent = btn.dataset.weddingTitle || 'Update wedding budget limit';
            if (budgetInput) budgetInput.value = btn.dataset.weddingBudget || '0';
            budgetDialog.showModal();
        });
    });

    // Create Event modal
    const createDialog = document.getElementById('createEventDialog');
    document.querySelectorAll('[data-open-create-event]').forEach(btn => {
        btn.addEventListener('click', () => createDialog?.showModal());
    });

    document.querySelectorAll('dialog').forEach(d => {
        d.querySelectorAll('[data-close-modal]').forEach(btn => btn.addEventListener('click', () => d.close()));
        d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
    });
})();
</script>
@endpush
