@extends('layouts.dashboard')

@section('title', 'Wedding Planning Checklist — WeddingSphere')
@section('nav', 'Wedding Checklist')

@section('content')
@php
    // Frontend only: sample data (replace with Eloquent later: ChecklistGroup -> tasks)
    $groups = [
        ['key' => 'immediate', 'title' => 'Immediate Priorities', 'range' => 'Next 14 Days • 184 to 170 Days Out', 'dot' => 'bg-[#e0a030]',
         'sub' => 'Critical decisions and tactile approvals required before week-end',
         'tasks' => [
            ['t' => 'Finalize floral sample mockups with Mayura Florists', 'cat' => 'Venue & Decor', 'prio' => 'high', 'due' => 'Due Oct 24, 2025 (4 days left)', 'due_tone' => 'warn', 'who' => 'Assigned: Shenali', 'vendor' => 'Mayura Floral Art'],
            ['t' => 'Second bridal Kandyan Osariya fitting & jewelry draping', 'cat' => 'Attire & MUA', 'prio' => 'high', 'due' => 'Due Oct 28, 2025', 'due_tone' => 'warn', 'who' => 'Assigned: Shenali', 'vendor' => 'Studio Purna Bridal'],
            ['t' => 'Confirm Ashtaka reciter and Jayamangala Gatha choir timings', 'cat' => 'Poruwa & Rituals', 'done' => true, 'badge' => 'Completed Oct 14', 'note' => 'Exact start 09:30 AM (Choir 7-girl ensemble confirmed)', 'verified' => 'Verified by Guru Gamini'],
            ['t' => 'Finalize VIP seating layout & table dietary restrictions', 'cat' => 'Guest Management', 'prio' => 'medium', 'due' => 'Due Nov 02, 2025', 'who' => '18 tables • 14 vegetarian & halal requests'],
         ]],
        ['key' => 'ceremony', 'title' => 'Ceremony & Vendor Lock-ins', 'range' => '60 to 90 Days Out', 'dot' => 'bg-[#2f7544]',
         'sub' => 'High-impact logistical clearances and hospitality confirmations',
         'tasks' => [
            ['t' => 'Lock drone flight clearance with Golden Moments Films', 'cat' => 'Photography & Cinema', 'done' => true, 'badge' => 'CAA Permit Approved', 'note' => 'Nuwara Eliya Grand Lawn zone cleared', 'vendor' => 'Golden Moments Films'],
            ['t' => 'Finalize 5-tier traditional wedding cake flavours with Sweet Elegance', 'cat' => 'Venue & Catering', 'done' => true, 'badge' => 'Tasting Approved', 'note' => 'Rich Sri Lankan fruit & brandy cake base + 120 guest favor boxes', 'vendor' => 'Sweet Elegance Patisserie'],
            ['t' => 'Submit guest accommodation list to Heritance Nuwara Eliya', 'cat' => 'Venue & Catering', 'prio' => 'medium', 'due' => 'Due Nov 15, 2025', 'who' => '32 suite block reservation', 'vendor' => 'Heritance Nuwara Eliya Hospitality'],
         ]],
        ['key' => 'homecoming', 'title' => 'Homecoming Gala & Legal Registration', 'range' => 'Dec 20, 2025 • Post-Poruwa (3 Days Later)', 'dot' => 'bg-[#8a5a1d]', 'collapsed' => true,
         'sub' => 'Colombo reception arrangements and Marriage Registrar documents',
         'tasks' => [
            ['t' => 'Book Colombo ballroom for homecoming reception', 'cat' => 'Venue & Catering', 'prio' => 'medium', 'due' => 'Due Nov 30, 2025', 'who' => 'Assigned: Dinuka'],
            ['t' => 'Collect Marriage Registrar notice & license documents', 'cat' => 'Legal', 'prio' => 'high', 'due' => 'Due Dec 01, 2025', 'who' => 'Assigned: Dinuka'],
            ['t' => 'Confirm homecoming menu tasting', 'cat' => 'Venue & Catering', 'due' => 'Due Dec 05, 2025', 'who' => 'Assigned: Shenali'],
            ['t' => 'Arrange vintage car for the couple’s arrival', 'cat' => 'Transport', 'due' => 'Due Dec 10, 2025', 'who' => 'Assigned: Dinuka'],
         ]],
    ];
    $prio = ['high' => ['red', 'High Priority'], 'medium' => ['gold', 'Medium Priority']];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="checklist-app">

    <x-ws.page-header eyebrow="Nekath & Ceremony Timeline Engine" title="Wedding Planning Checklist"
        subtitle="Master actionable checklist synchronized with your auspicious nekath date (Dec 18, 2025) and vendor milestones.">
        <x-ws.btn icon="download" onclick="showToast('Preparing checklist PDF…', 'info')">Export PDF</x-ws.btn>
        <x-ws.btn variant="primary" icon="plus" id="add-task-top">Add New Task</x-ws.btn>
    </x-ws.page-header>

    {{-- KPI row --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ws.card class="p-5" hover>
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Milestone Velocity</p>
                <x-ws.badge tone="gray">34 of 48 Done</x-ws.badge>
            </div>
            <div class="mt-3 flex items-end justify-between">
                <p class="font-serif text-[40px] font-semibold leading-none text-wine-dark"><span id="kpi-pct">71</span><span class="text-lg">%</span></p>
                <span class="inline-flex items-center gap-1 pb-1 text-[11px] font-medium text-[#2f7544]"><x-ws.icon name="trending-up" :size="13" /> On Track</span>
            </div>
            <x-ws.progress :value="71" class="mt-3" />
        </x-ws.card>

        <x-ws.card class="p-5" hover>
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Due Within 14 Days</p>
                <span class="flex size-7 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="hourglass" :size="14" /></span>
            </div>
            <p class="mt-3 font-serif text-[40px] font-semibold leading-none text-ink">04 <span class="font-sans text-[11px] font-normal text-muted">items requiring action</span></p>
            <div class="mt-3 flex flex-wrap gap-1.5"><x-ws.badge tone="gold" dot>2 Bridal Fittings</x-ws.badge><x-ws.badge tone="gold" dot>Floral Sign-off</x-ws.badge></div>
        </x-ws.card>

        <x-ws.card class="p-5" hover>
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Overdue Delays</p>
                <span class="flex size-7 items-center justify-center rounded-lg bg-[#e0efe2] text-[#2f7544]"><x-ws.icon name="circle-check" :size="14" /></span>
            </div>
            <p class="mt-3 font-serif text-[40px] font-semibold leading-none text-[#2f7544]">0 <span class="font-sans text-[11px] font-normal text-[#2f7544]">Clear of bottlenecks</span></p>
            <p class="mt-3 text-[10.5px] text-muted">All vendor deliverables remain within planned buffer margins</p>
        </x-ws.card>

        <x-ws.card class="relative overflow-hidden bg-gradient-to-br from-white to-[#fdf0d4] p-5" hover>
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Auspicious Poruwa Rituals</p>
                <span class="flex size-7 items-center justify-center rounded-lg bg-white/70 text-[#8a6410]"><x-ws.icon name="sparkles" :size="14" /></span>
            </div>
            <p class="mt-3 font-serif text-[40px] font-semibold leading-none text-[#7a5a14]">100<span class="text-lg">%</span></p>
            <p class="mt-3 inline-flex items-center gap-1.5 text-[10.5px] text-muted"><x-ws.icon name="circle-check" :size="12" class="text-[#2f7544]" /> Nekath window 09:42 AM verified with Astrologer</p>
        </x-ws.card>
    </div>

    {{-- Task board --}}
    <x-ws.card class="p-5 sm:p-6">
        <div class="flex flex-wrap gap-2" role="tablist" id="task-tabs">
            <x-ws.pill :active="true" data-tab="all">All Tasks <span class="opacity-70">(48)</span></x-ws.pill>
            <x-ws.pill data-tab="high">High Priority <span class="text-[#c43d4b]">(12)</span></x-ws.pill>
            <x-ws.pill data-tab="pending">Pending Sign-Off <span class="text-[#8a6410]">(6)</span></x-ws.pill>
            <x-ws.pill data-tab="done">Completed <span class="text-[#2f7544]">(34)</span></x-ws.pill>
            <x-ws.pill data-tab="cultural">Cultural & Poruwa <span class="text-[#8a6410]">(8)</span></x-ws.pill>
        </div>

        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
            <label class="relative flex-1">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="14" /></span>
                <input id="task-search" type="search" placeholder="Search by task name, vendor, or ritual..." class="h-10 w-full rounded-lg border border-transparent bg-field pl-9 pr-3 text-[12px] outline-none transition placeholder:text-muted-2 focus:border-wine/40 focus:bg-white focus:ring-2 focus:ring-wine/10">
            </label>
            <select class="h-10 rounded-lg border border-line bg-white px-3 text-[11.5px] font-medium text-ink outline-none focus:border-wine/40"><option>All Categories</option><option>Venue &amp; Decor</option><option>Attire &amp; MUA</option><option>Photography &amp; Cinema</option><option>Guest Management</option></select>
            <button type="button" class="inline-flex h-10 items-center gap-2 rounded-lg border border-line bg-white px-3 text-[11.5px] font-medium hover:border-wine/30">Sort by Due Date <x-ws.icon name="arrow-up-down" :size="12" /></button>
        </div>

        <div class="mt-5 space-y-6" id="task-groups">
            @foreach ($groups as $g)
                @php $doneCount = collect($g['tasks'])->where('done', true)->count(); @endphp
                <section data-group="{{ $g['key'] }}">
                    <header class="flex items-center justify-between gap-3 rounded-xl bg-white px-1 py-1">
                        <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-0.5">
                            <span class="size-2 shrink-0 rounded-full {{ $g['dot'] }}"></span>
                            <h2 class="font-serif text-[18px] font-semibold text-wine-dark">{{ $g['title'] }}</h2>
                            <x-ws.badge tone="gold">{{ $g['range'] }}</x-ws.badge>
                            <p class="w-full pl-5 text-[10.5px] text-muted">{{ $g['sub'] }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3 text-[11px] text-muted">
                            <span><span data-group-done>{{ $doneCount }}</span> of {{ count($g['tasks']) }} Completed</span>
                            <button type="button" data-collapse class="flex size-7 items-center justify-center rounded-full bg-chip text-muted transition hover:text-wine" aria-expanded="{{ empty($g['collapsed']) ? 'true' : 'false' }}">
                                <x-ws.icon name="chevron-up" :size="14" class="transition-transform {{ !empty($g['collapsed']) ? 'rotate-180' : '' }}" />
                            </button>
                        </div>
                    </header>

                    <div class="mt-2 space-y-2 {{ !empty($g['collapsed']) ? 'hidden' : '' }}" data-group-body>
                        @foreach ($g['tasks'] as $task)
                            @php $done = $task['done'] ?? false; @endphp
                            <article data-task data-done="{{ $done ? '1' : '0' }}" data-prio="{{ $task['prio'] ?? '' }}"
                                     data-cultural="{{ str_contains($task['cat'], 'Poruwa') ? '1' : '0' }}" data-pending="{{ isset($task['prio']) && $task['prio'] === 'medium' ? '1' : '0' }}"
                                     class="group flex items-start gap-3 rounded-xl border border-line/70 bg-white px-4 py-3 shadow-2xs transition hover:border-wine/25 hover:shadow-sm">
                                <button type="button" data-check role="checkbox" aria-checked="{{ $done ? 'true' : 'false' }}" aria-label="Mark task complete"
                                        class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md border transition {{ $done ? 'border-[#2f7544] bg-[#2f7544] text-white' : 'border-[#e3d3cf] bg-[#faf1ef] text-transparent hover:border-wine/50' }}">
                                    <x-ws.icon name="check" :size="12" />
                                </button>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 data-title class="text-[13px] font-semibold {{ $done ? 'text-muted line-through decoration-1' : 'text-ink' }}">{{ $task['t'] }}</h3>
                                        <x-ws.badge tone="gray" class="normal-case font-medium">{{ $task['cat'] }}</x-ws.badge>
                                        @if (isset($task['prio']))
                                            <x-ws.badge :tone="$prio[$task['prio']][0]" :dot="$task['prio'] === 'high'" class="normal-case font-semibold">{{ $prio[$task['prio']][1] }}</x-ws.badge>
                                        @endif
                                        @if (!empty($task['badge']))
                                            <x-ws.badge tone="green" icon="circle-check" class="normal-case">{{ $task['badge'] }}</x-ws.badge>
                                        @endif
                                    </div>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-[10.5px] text-muted">
                                        @if (!empty($task['due']))<span class="inline-flex items-center gap-1 {{ ($task['due_tone'] ?? '') === 'warn' ? 'font-medium text-[#c47a14]' : '' }}"><x-ws.icon name="calendar" :size="11" /> {{ $task['due'] }}</span>@endif
                                        @if (!empty($task['who']))<span class="inline-flex items-center gap-1"><x-ws.icon name="users" :size="11" /> {{ $task['who'] }}</span>@endif
                                        @if (!empty($task['note']))<span class="inline-flex items-center gap-1"><x-ws.icon name="clock" :size="11" /> {{ $task['note'] }}</span>@endif
                                        @if (!empty($task['vendor']))<span class="inline-flex items-center gap-1 font-medium text-[#7a5a14]"><x-ws.icon name="store" :size="11" /> {{ $task['vendor'] }}</span>@endif
                                        @if (!empty($task['verified']))<span class="inline-flex items-center gap-1 text-[#2f7544]"><x-ws.icon name="badge-check" :size="11" /> {{ $task['verified'] }}</span>@endif
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    @if ($done)
                                        <button type="button" class="rounded-md p-1.5 text-muted hover:bg-chip hover:text-wine" title="Reopen task" data-check><x-ws.icon name="history" :size="14" /></button>
                                    @else
                                        <button type="button" class="hidden items-center gap-1 rounded-md bg-chip px-2.5 py-1.5 text-[11px] font-medium text-[#4e3c42] transition hover:bg-[#ecdcd9] sm:inline-flex" onclick="showToast('Opening task details…', 'info')"><x-ws.icon name="eye" :size="12" /> Details</button>
                                        <button type="button" class="rounded-md p-1.5 text-muted hover:bg-chip hover:text-wine" title="Edit"><x-ws.icon name="pen" :size="13" /></button>
                                        <button type="button" class="rounded-md p-1.5 text-muted hover:bg-[#fde3e3] hover:text-[#c43d4b]" title="Delete" data-delete><x-ws.icon name="trash" :size="13" /></button>
                                    @endif
                                </div>
                            </article>
                        @endforeach

                        {{-- quick add --}}
                        <form data-quick-add class="flex items-center gap-3 rounded-xl border border-dashed border-[#ecd9d5] bg-[#fbf3f1] px-4 py-2.5">
                            <x-ws.icon name="plus" :size="15" class="text-[#a77a1f]" />
                            <input type="text" required placeholder="+ Quick Add Task to {{ $g['title'] }}…" class="flex-1 bg-transparent text-[12px] outline-none placeholder:text-muted-2">
                            <button type="submit" class="rounded-md bg-white px-3 py-1 text-[11px] font-semibold text-ink shadow-2xs hover:text-wine">Add</button>
                        </form>
                    </div>
                </section>
            @endforeach
        </div>
    </x-ws.card>

    {{-- Vendor sharing banner --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-wine-dark via-wine to-[#8a3a55] p-5 text-white sm:p-6">
        <div class="relative flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/15"><x-ws.icon name="sparkles" :size="20" /></span>
                <div>
                    <p class="font-serif text-[18px] font-semibold">Need an extra hand coordinating rituals?</p>
                    <p class="text-[11.5px] text-white/75">Your booked Ashtaka master and bridal stylist are connected directly to this checklist view.</p>
                </div>
            </div>
            <button type="button" onclick="showToast('Vendor access link copied')" class="rounded-lg bg-white px-4 py-2.5 text-[12px] font-semibold text-wine-dark shadow-xs transition hover:bg-[#fdf3f0]">Share Access with Vendors</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const app = document.getElementById('checklist-app');
    const tasks = () => [...app.querySelectorAll('[data-task]')];

    function setDone(task, done) {
        task.dataset.done = done ? '1' : '0';
        const box = task.querySelector('button[role="checkbox"]');
        box.setAttribute('aria-checked', done);
        box.className = 'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md border transition ' +
            (done ? 'border-[#2f7544] bg-[#2f7544] text-white' : 'border-[#e3d3cf] bg-[#faf1ef] text-transparent hover:border-wine/50');
        task.querySelector('[data-title]').classList.toggle('line-through', done);
        task.querySelector('[data-title]').classList.toggle('text-muted', done);
        task.querySelector('[data-title]').classList.toggle('text-ink', !done);
        refresh();
        showToast(done ? 'Task marked complete' : 'Task reopened', done ? 'success' : 'info');
    }

    function refresh() {
        app.querySelectorAll('[data-group]').forEach(g => {
            const all = g.querySelectorAll('[data-task]');
            g.querySelector('[data-group-done]').textContent = [...all].filter(t => t.dataset.done === '1').length;
        });
        const total = tasks().length, done = tasks().filter(t => t.dataset.done === '1').length;
        // demo figures: 34/48 baseline shifted by what was toggled on this screen
        const baseDone = 34 + (done - 3), pct = Math.round((baseDone / (48 + total - 11)) * 100);
        const el = document.getElementById('kpi-pct'); if (el) el.textContent = pct;
    }

    app.addEventListener('click', (e) => {
        const check = e.target.closest('[data-check]');
        if (check) { const t = check.closest('[data-task]'); setDone(t, t.dataset.done !== '1'); return; }

        const del = e.target.closest('[data-delete]');
        if (del) { del.closest('[data-task]').remove(); refresh(); showToast('Task removed', 'info'); return; }

        const col = e.target.closest('[data-collapse]');
        if (col) {
            const body = col.closest('section').querySelector('[data-group-body]');
            const hidden = body.classList.toggle('hidden');
            col.setAttribute('aria-expanded', String(!hidden));
            col.querySelector('svg').classList.toggle('rotate-180', hidden);
        }

        const tab = e.target.closest('[data-tab]');
        if (tab) {
            app.querySelectorAll('[data-tab]').forEach(b => {
                const on = b === tab;
                b.classList.toggle('bg-wine-dark', on); b.classList.toggle('text-white', on); b.classList.toggle('shadow-xs', on);
                b.classList.toggle('bg-chip', !on); b.classList.toggle('text-[#4e3c42]', !on);
            });
            const k = tab.dataset.tab;
            tasks().forEach(t => {
                const show = k === 'all' || (k === 'high' && t.dataset.prio === 'high') || (k === 'done' && t.dataset.done === '1')
                          || (k === 'pending' && t.dataset.pending === '1') || (k === 'cultural' && t.dataset.cultural === '1');
                t.classList.toggle('hidden', !show);
            });
        }
    });

    document.getElementById('task-search').addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        tasks().forEach(t => t.classList.toggle('hidden', q && !t.textContent.toLowerCase().includes(q)));
    });

    app.querySelectorAll('[data-quick-add]').forEach(f => f.addEventListener('submit', (e) => {
        e.preventDefault();
        const input = f.querySelector('input'); const title = input.value.trim(); if (!title) return;
        const node = tasks()[0].cloneNode(true);
        node.querySelector('[data-title]').textContent = title;
        node.dataset.prio = ''; node.dataset.pending = '0'; node.dataset.cultural = '0';
        f.parentElement.insertBefore(node, f); node.dataset.done = '1'; setDone(node, false);
        input.value = ''; showToast('Task added to checklist');
    }));

    document.getElementById('add-task-top').addEventListener('click', () => {
        const first = app.querySelector('[data-quick-add] input'); first.scrollIntoView({behavior: 'smooth', block: 'center'}); first.focus();
    });
})();
</script>
@endpush
