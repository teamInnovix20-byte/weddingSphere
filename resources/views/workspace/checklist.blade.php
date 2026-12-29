@extends('layouts.dashboard')

@section('title', 'Wedding Planning Checklist — WeddingSphere')
@section('nav', 'Wedding Checklist')

@section('content')
@php
    $prioMeta = [
        'high' => ['red', 'High Priority'],
        'medium' => ['gold', 'Medium Priority'],
        'low' => ['gray', 'Low Priority'],
    ];
    $today = \Carbon\CarbonImmutable::today();
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="checklist-app"
     data-wedding-id="{{ $wedding?->id ?? '' }}">

    <x-ws.page-header eyebrow="Nekath & Ceremony Timeline Engine" title="Wedding Planning Checklist"
        :subtitle="$wedding
            ? 'Actionable planning checklist synchronized with '.$wedding->title.($wedding->wedding_date ? ' ('.$wedding->wedding_date->format('M j, Y').')' : '').'.'
            : 'Create your wedding profile to unlock live milestone tracking and Nekath planning.'">
        @if ($wedding && $tasks->isEmpty())
            <form method="POST" action="{{ route('workspace.checklist.defaults', ['wedding_id' => $wedding->id]) }}">
                @csrf
                <x-ws.btn type="submit" icon="sparkles">Load Starter Checklist</x-ws.btn>
            </form>
        @endif
        @if ($wedding)
            <x-ws.btn variant="primary" icon="plus" id="add-task-top">Add New Task</x-ws.btn>
        @else
            <x-ws.btn variant="primary" icon="plus" :href="route('workspace.weddings')">Create Wedding Event</x-ws.btn>
        @endif
    </x-ws.page-header>

    @if (session('status'))
        <div data-auto-dismiss="5000" role="status" class="flex items-center justify-between gap-3 rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-3 text-[12px] font-medium text-[#1f5a2c]">
            <span class="inline-flex items-center gap-2"><x-ws.icon name="circle-check" :size="15" /> {{ session('status') }}</span>
            <button type="button" data-dismiss-banner class="cursor-pointer text-[#1f5a2c]/70 hover:text-[#1f5a2c]"><x-ws.icon name="x" :size="14" /></button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-[#f2c6c9] bg-[#fdeef0] px-4 py-3 text-[12px] font-medium text-[#9c2b2e]">
            {{ $errors->first() }}
        </div>
    @endif

    @if (! $wedding)
        <x-ws.card class="p-8 text-center">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-chip text-wine-dark">
                <x-ws.icon name="list-checks" :size="22" />
            </div>
            <h2 class="mt-4 font-serif text-[22px] font-semibold text-wine-dark">No Active Wedding Profile Yet</h2>
            <p class="mx-auto mt-1.5 max-w-md text-[12.5px] text-muted">
                Set up your wedding event in My Weddings first so tasks, Nekath timings, and milestone velocity can save to your workspace.
            </p>
            <div class="mt-5">
                <x-ws.btn variant="primary" icon="plus" :href="route('workspace.weddings')">Go to My Weddings</x-ws.btn>
            </div>
        </x-ws.card>
    @else
        {{-- KPI row (100% database-driven) --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ws.card class="p-5" hover>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Milestone Velocity</p>
                    <x-ws.badge tone="gray" id="kpi-done-total">{{ $stats['done_count'] }} of {{ $stats['total_count'] }} Done</x-ws.badge>
                </div>
                <div class="mt-3 flex items-end justify-between">
                    <p class="font-serif text-[40px] font-semibold leading-none text-wine-dark">
                        <span id="kpi-pct">{{ $stats['velocity_pct'] }}</span><span class="text-lg">%</span>
                    </p>
                    <span id="kpi-velocity-label" class="inline-flex items-center gap-1 pb-1 text-[11px] font-medium {{ $stats['velocity_pct'] >= 70 ? 'text-[#2f7544]' : 'text-wine-dark' }}">
                        <x-ws.icon name="trending-up" :size="13" />
                        @if ($stats['total_count'] === 0)
                            No Tasks Yet
                        @elseif ($stats['velocity_pct'] === 100)
                            All Complete
                        @elseif ($stats['velocity_pct'] >= 50)
                            On Track
                        @else
                            In Progress
                        @endif
                    </span>
                </div>
                <x-ws.progress id="kpi-velocity-bar" :value="$stats['velocity_pct']" class="mt-3" />
            </x-ws.card>

            <x-ws.card class="p-5" hover>
                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Due Within 14 Days</p>
                    <span class="flex size-7 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="hourglass" :size="14" /></span>
                </div>
                <p class="mt-3 font-serif text-[40px] font-semibold leading-none text-ink">
                    <span id="kpi-due-soon">{{ str_pad((string) $stats['due_soon_count'], 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="font-sans text-[11px] font-normal text-muted">items requiring action</span>
                </p>
                <div class="mt-3 flex flex-wrap gap-1.5" id="kpi-due-soon-cats">
                    @forelse ($stats['due_soon_categories'] as $catLabel)
                        <x-ws.badge tone="gold" dot>{{ $catLabel }}</x-ws.badge>
                    @empty
                        <span class="text-[10.5px] text-muted">No upcoming tasks within 14 days</span>
                    @endforelse
                </div>
            </x-ws.card>

            <x-ws.card class="p-5" hover>
                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Overdue Delays</p>
                    <span id="kpi-overdue-icon" class="flex size-7 items-center justify-center rounded-lg {{ $stats['overdue_count'] > 0 ? 'bg-[#fde3e3] text-[#c43d4b]' : 'bg-[#e0efe2] text-[#2f7544]' }}">
                        <x-ws.icon :name="$stats['overdue_count'] > 0 ? 'circle-alert' : 'circle-check'" :size="14" />
                    </span>
                </div>
                <p class="mt-3 font-serif text-[40px] font-semibold leading-none {{ $stats['overdue_count'] > 0 ? 'text-[#c43d4b]' : 'text-[#2f7544]' }}" id="kpi-overdue-wrap">
                    <span id="kpi-overdue">{{ $stats['overdue_count'] }}</span>
                    <span id="kpi-overdue-status" class="font-sans text-[11px] font-normal {{ $stats['overdue_count'] > 0 ? 'text-[#c43d4b]' : 'text-[#2f7544]' }}">
                        {{ $stats['overdue_count'] > 0 ? 'Past target due date' : 'Clear of bottlenecks' }}
                    </span>
                </p>
                <p class="mt-3 text-[10.5px] text-muted" id="kpi-overdue-note">
                    {{ $stats['overdue_count'] > 0 ? 'Reschedule or complete overdue milestones to stay on track.' : 'All active milestones are within planned target dates.' }}
                </p>
            </x-ws.card>

            <x-ws.card class="relative overflow-hidden bg-gradient-to-br from-white to-[#fdf0d4] p-5" hover>
                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Auspicious Poruwa Rituals</p>
                    <span class="flex size-7 items-center justify-center rounded-lg bg-white/70 text-[#8a6410]"><x-ws.icon name="sparkles" :size="14" /></span>
                </div>
                <p class="mt-3 font-serif text-[40px] font-semibold leading-none text-[#7a5a14]">
                    <span id="kpi-cultural-pct">{{ $stats['cultural_pct'] }}</span><span class="text-lg">%</span>
                </p>
                <p class="mt-3 inline-flex items-center gap-1.5 text-[10.5px] text-muted" id="kpi-cultural-sub">
                    <x-ws.icon name="circle-check" :size="12" class="text-[#2f7544]" />
                    @if ($stats['cultural_total'] > 0)
                        {{ $stats['cultural_done'] }} of {{ $stats['cultural_total'] }} cultural &amp; Poruwa tasks done
                    @else
                        Add Poruwa &amp; Ritual tasks to track ceremony readiness
                    @endif
                </p>
            </x-ws.card>
        </div>

        {{-- Task board --}}
        <x-ws.card class="p-5 sm:p-6">
            <div class="flex flex-wrap gap-2" role="tablist" id="task-tabs">
                <x-ws.pill :active="true" data-tab="all">All Tasks <span class="opacity-70">(<span id="tab-count-all">{{ $stats['tabs']['all'] }}</span>)</span></x-ws.pill>
                <x-ws.pill data-tab="high">High Priority <span class="text-[#c43d4b]">(<span id="tab-count-high">{{ $stats['tabs']['high'] }}</span>)</span></x-ws.pill>
                <x-ws.pill data-tab="pending">Pending <span class="text-[#8a6410]">(<span id="tab-count-pending">{{ $stats['tabs']['pending'] }}</span>)</span></x-ws.pill>
                <x-ws.pill data-tab="done">Completed <span class="text-[#2f7544]">(<span id="tab-count-done">{{ $stats['tabs']['done'] }}</span>)</span></x-ws.pill>
                <x-ws.pill data-tab="cultural">Cultural &amp; Poruwa <span class="text-[#8a6410]">(<span id="tab-count-cultural">{{ $stats['tabs']['cultural'] }}</span>)</span></x-ws.pill>
            </div>

            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
                <label class="relative flex-1">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="14" /></span>
                    <input id="task-search" type="search" placeholder="Search by task name or category..." class="h-10 w-full rounded-lg border border-transparent bg-field pl-9 pr-3 text-[12px] outline-none transition placeholder:text-muted-2 focus:border-wine/40 focus:bg-white focus:ring-2 focus:ring-wine/10">
                </label>
                <select id="task-category-filter" class="h-10 rounded-lg border border-line bg-white px-3 text-[11.5px] font-medium text-ink outline-none focus:border-wine/40">
                    <option value="">All Categories</option>
                    @foreach ($categories as $catOption)
                        <option value="{{ $catOption }}">{{ $catOption }}</option>
                    @endforeach
                </select>
                <button type="button" id="task-sort-btn" data-sort-dir="asc" class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg border border-line bg-white px-3 text-[11.5px] font-medium hover:border-wine/30">
                    <span>Sort: Earliest Due</span>
                    <x-ws.icon name="arrow-up-down" :size="12" />
                </button>
            </div>

            @if ($tasks->isEmpty())
                <div class="mt-6 rounded-2xl border border-dashed border-line bg-[#fbf3f1]/60 p-8 text-center">
                    <p class="font-serif text-[20px] font-semibold text-wine-dark">Your checklist is ready to start</p>
                    <p class="mx-auto mt-1 max-w-md text-[12px] text-muted">
                        Add your own planning milestones below or load 6 Sri Lankan wedding starter tasks (Poruwa, Florals, Osariya, Photography, Seating &amp; Legal).
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                        <form method="POST" action="{{ route('workspace.checklist.defaults', ['wedding_id' => $wedding->id]) }}">
                            @csrf
                            <x-ws.btn type="submit" variant="soft" icon="sparkles">Load Starter Checklist</x-ws.btn>
                        </form>
                        <x-ws.btn type="button" variant="primary" icon="plus" data-open-new-task>Add First Task</x-ws.btn>
                    </div>
                </div>
            @endif

            <div class="mt-5 space-y-6" id="task-groups">
                @foreach ($groups as $g)
                    @php
                        $groupTasks = $g['tasks'];
                        $doneCount = $groupTasks->where('is_completed', true)->count();
                    @endphp
                    <section data-group="{{ $g['key'] }}">
                        <header class="flex items-center justify-between gap-3 rounded-xl bg-white px-1 py-1">
                            <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-0.5">
                                <span class="size-2 shrink-0 rounded-full {{ $g['dot'] }}"></span>
                                <h2 class="font-serif text-[18px] font-semibold text-wine-dark">{{ $g['title'] }}</h2>
                                <x-ws.badge tone="gold">{{ $g['range'] }}</x-ws.badge>
                                <p class="w-full pl-5 text-[10.5px] text-muted">{{ $g['sub'] }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3 text-[11px] text-muted">
                                <span><span data-group-done>{{ $doneCount }}</span> of <span data-group-total>{{ $groupTasks->count() }}</span> Completed</span>
                                <button type="button" data-collapse class="flex size-7 cursor-pointer items-center justify-center rounded-full bg-chip text-muted transition hover:text-wine" aria-expanded="true">
                                    <x-ws.icon name="chevron-up" :size="14" class="transition-transform" />
                                </button>
                            </div>
                        </header>

                        <div class="mt-2 space-y-2" data-group-body>
                            @forelse ($groupTasks as $task)
                                @php
                                    $done = (bool) $task->is_completed;
                                    $isOverdue = ! $done && $task->due_date && $task->due_date->lt($today);
                                    $isDueSoon = ! $done && $task->due_date && $task->due_date->gte($today) && $task->due_date->lte($today->addDays(14));
                                    $catName = $task->category ?: 'General';
                                    $hay = mb_strtolower($catName.' '.$task->title);
                                    $isCultural = str_contains($hay, 'poruwa') || str_contains($hay, 'cultural') || str_contains($hay, 'ritual') || str_contains($hay, 'nekath') || str_contains($hay, 'ashtaka');
                                    $prioStyle = $prioMeta[$task->priority] ?? $prioMeta['medium'];
                                @endphp
                                <article data-task
                                         data-task-id="{{ $task->id }}"
                                         data-done="{{ $done ? '1' : '0' }}"
                                         data-prio="{{ $task->priority }}"
                                         data-category="{{ $catName }}"
                                         data-cultural="{{ $isCultural ? '1' : '0' }}"
                                         data-due-iso="{{ $task->due_date?->toDateString() ?? '9999-12-31' }}"
                                         data-toggle-url="{{ route('workspace.checklist.tasks.toggle', $task) }}"
                                         class="group flex items-start gap-3 rounded-xl border border-line/70 bg-white px-4 py-3 shadow-2xs transition hover:border-wine/25 hover:shadow-sm">
                                    <button type="button" data-check role="checkbox" aria-checked="{{ $done ? 'true' : 'false' }}" aria-label="Toggle task completion"
                                            class="mt-0.5 flex size-5 shrink-0 cursor-pointer items-center justify-center rounded-md border transition {{ $done ? 'border-[#2f7544] bg-[#2f7544] text-white' : 'border-[#e3d3cf] bg-[#faf1ef] text-transparent hover:border-wine/50' }}">
                                        <x-ws.icon name="check" :size="12" />
                                    </button>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 data-title class="text-[13px] font-semibold {{ $done ? 'text-muted line-through decoration-1' : 'text-ink' }}">{{ $task->title }}</h3>
                                            <x-ws.badge tone="gray" class="normal-case font-medium">{{ $catName }}</x-ws.badge>
                                            <x-ws.badge :tone="$prioStyle[0]" :dot="$task->priority === 'high'" class="normal-case font-semibold">{{ $prioStyle[1] }}</x-ws.badge>
                                            @if ($done && $task->completed_at)
                                                <x-ws.badge tone="green" icon="circle-check" class="normal-case">Completed {{ $task->completed_at->format('M j') }}</x-ws.badge>
                                            @elseif ($isOverdue)
                                                <x-ws.badge tone="red" class="normal-case font-semibold">Overdue</x-ws.badge>
                                            @endif
                                        </div>
                                        <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-[10.5px] text-muted">
                                            @if ($task->due_date)
                                                <span class="inline-flex items-center gap-1 {{ $isOverdue ? 'font-semibold text-[#c43d4b]' : ($isDueSoon ? 'font-medium text-[#c47a14]' : '') }}">
                                                    <x-ws.icon name="calendar" :size="11" />
                                                    Due {{ $task->due_date->format('M j, Y') }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-muted-2">
                                                    <x-ws.icon name="calendar" :size="11" /> No target date set
                                                </span>
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <button type="button"
                                                data-edit-task
                                                data-update-url="{{ route('workspace.checklist.tasks.update', $task) }}"
                                                data-task-title="{{ $task->title }}"
                                                data-task-category="{{ $task->category ?? 'Poruwa & Rituals' }}"
                                                data-task-priority="{{ $task->priority }}"
                                                data-task-due="{{ $task->due_date?->toDateString() ?? '' }}"
                                                class="cursor-pointer rounded-md p-1.5 text-muted hover:bg-chip hover:text-wine" title="Edit task">
                                            <x-ws.icon name="pen" :size="13" />
                                        </button>
                                        <form method="POST" action="{{ route('workspace.checklist.tasks.destroy', $task) }}" onsubmit="return confirm('Delete this task from your checklist?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cursor-pointer rounded-md p-1.5 text-muted hover:bg-[#fde3e3] hover:text-[#c43d4b]" title="Delete task">
                                                <x-ws.icon name="trash" :size="13" />
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @empty
                                <p class="rounded-xl border border-dashed border-line/60 bg-[#fbf8f6] px-4 py-3 text-[11.5px] text-muted">
                                    No tasks in {{ $g['title'] }}.
                                </p>
                            @endforelse

                            @if ($g['key'] !== 'completed')
                                {{-- Persistent Quick Add --}}
                                <form method="POST" action="{{ route('workspace.checklist.tasks.store') }}" class="flex items-center gap-3 rounded-xl border border-dashed border-[#ecd9d5] bg-[#fbf3f1] px-4 py-2.5">
                                    @csrf
                                    <input type="hidden" name="wedding_id" value="{{ $wedding->id }}">
                                    <input type="hidden" name="priority" value="{{ $g['default_priority'] }}">
                                    @if ($g['default_due_date'])
                                        <input type="hidden" name="due_date" value="{{ $g['default_due_date'] }}">
                                    @endif
                                    <x-ws.icon name="plus" :size="15" class="text-[#a77a1f]" />
                                    <input type="text" name="title" required maxlength="200" placeholder="+ Quick add task to {{ $g['title'] }}…" class="flex-1 bg-transparent text-[12px] outline-none placeholder:text-muted-2">
                                    <button type="submit" class="cursor-pointer rounded-md bg-white px-3 py-1 text-[11px] font-semibold text-ink shadow-2xs hover:text-wine">Add</button>
                                </form>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>
        </x-ws.card>
    @endif
</div>

@if ($wedding)
    {{-- Add / Edit Task Modal --}}
    <div id="task-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-[2px]">
        <div class="w-full max-w-md rounded-2xl border border-line bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between gap-3">
                <h2 id="task-modal-title" class="font-serif text-[22px] font-semibold text-wine-dark">Add New Checklist Task</h2>
                <button type="button" data-close-task-modal class="cursor-pointer rounded-lg p-1.5 text-muted hover:bg-chip hover:text-wine"><x-ws.icon name="x" :size="16" /></button>
            </div>

            <form id="task-modal-form" method="POST" action="{{ route('workspace.checklist.tasks.store') }}" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="_method" id="task-modal-method" value="POST" disabled>
                <input type="hidden" name="wedding_id" value="{{ $wedding->id }}">

                <label class="block text-[12px]">
                    <span class="mb-1 block font-semibold text-ink">Task Title *</span>
                    <input type="text" name="title" id="task-modal-input-title" required maxlength="200"
                           placeholder="e.g. Confirm Poruwa Ashtaka & Jayamangala Gatha choir"
                           class="h-10 w-full rounded-lg border border-line bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                </label>

                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block text-[12px]">
                        <span class="mb-1 block font-semibold text-ink">Category</span>
                        <select name="category" id="task-modal-input-category" class="h-10 w-full rounded-lg border border-line bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                            @foreach ($categories as $catOption)
                                <option value="{{ $catOption }}">{{ $catOption }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-[12px]">
                        <span class="mb-1 block font-semibold text-ink">Priority *</span>
                        <select name="priority" id="task-modal-input-priority" class="h-10 w-full rounded-lg border border-line bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                            <option value="high">High Priority</option>
                            <option value="medium" selected>Medium Priority</option>
                            <option value="low">Low Priority</option>
                        </select>
                    </label>
                </div>

                <label class="block text-[12px]">
                    <span class="mb-1 block font-semibold text-ink">Target Due Date</span>
                    <input type="date" name="due_date" id="task-modal-input-due"
                           class="h-10 w-full rounded-lg border border-line bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <x-ws.btn type="button" variant="soft" data-close-task-modal>Cancel</x-ws.btn>
                    <x-ws.btn type="submit" variant="primary" id="task-modal-submit">Save Task</x-ws.btn>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const app = document.getElementById('checklist-app');
    if (!app) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const storeUrl = @json(route('workspace.checklist.tasks.store'));
    const tasks = () => [...app.querySelectorAll('[data-task]')];

    let activeTab = 'all';

    function applyFilters() {
        const query = (document.getElementById('task-search')?.value || '').trim().toLowerCase();
        const catFilter = document.getElementById('task-category-filter')?.value || '';

        tasks().forEach((t) => {
            const matchTab = activeTab === 'all'
                || (activeTab === 'high' && t.dataset.prio === 'high')
                || (activeTab === 'done' && t.dataset.done === '1')
                || (activeTab === 'pending' && t.dataset.done === '0')
                || (activeTab === 'cultural' && t.dataset.cultural === '1');
            const matchSearch = !query || t.textContent.toLowerCase().includes(query);
            const matchCat = !catFilter || t.dataset.category === catFilter;
            t.classList.toggle('hidden', !(matchTab && matchSearch && matchCat));
        });
    }

    function updateGroupCounts() {
        app.querySelectorAll('[data-group]').forEach((g) => {
            const groupTasks = [...g.querySelectorAll('[data-task]')];
            const done = groupTasks.filter((t) => t.dataset.done === '1').length;
            const doneEl = g.querySelector('[data-group-done]');
            const totalEl = g.querySelector('[data-group-total]');
            if (doneEl) doneEl.textContent = String(done);
            if (totalEl) totalEl.textContent = String(groupTasks.length);
        });
    }

    function syncStatsToDom(stats) {
        if (!stats) return;
        const doneTotal = document.getElementById('kpi-done-total');
        if (doneTotal) doneTotal.textContent = `${stats.done_count} of ${stats.total_count} Done`;

        const pctEl = document.getElementById('kpi-pct');
        if (pctEl) pctEl.textContent = String(stats.velocity_pct);

        const bar = document.getElementById('kpi-velocity-bar');
        if (bar) {
            bar.setAttribute('aria-valuenow', String(stats.velocity_pct));
            const inner = bar.firstElementChild;
            if (inner) inner.style.width = `${Math.max(0, Math.min(100, stats.velocity_pct))}%`;
        }

        const dueSoonEl = document.getElementById('kpi-due-soon');
        if (dueSoonEl) dueSoonEl.textContent = String(stats.due_soon_count).padStart(2, '0');

        const overdueEl = document.getElementById('kpi-overdue');
        if (overdueEl) overdueEl.textContent = String(stats.overdue_count);

        const culEl = document.getElementById('kpi-cultural-pct');
        if (culEl) culEl.textContent = String(stats.cultural_pct);

        const culSub = document.getElementById('kpi-cultural-sub');
        if (culSub && stats.cultural_total > 0) {
            culSub.textContent = `${stats.cultural_done} of ${stats.cultural_total} cultural & Poruwa tasks done`;
        }

        if (stats.tabs) {
            ['all', 'high', 'pending', 'done', 'cultural'].forEach((key) => {
                const el = document.getElementById(`tab-count-${key}`);
                if (el && typeof stats.tabs[key] !== 'undefined') {
                    el.textContent = String(stats.tabs[key]);
                }
            });
        }
    }

    function updateTaskVisual(task, done) {
        task.dataset.done = done ? '1' : '0';
        const box = task.querySelector('button[role="checkbox"]');
        if (box) {
            box.setAttribute('aria-checked', String(done));
            box.className = 'mt-0.5 flex size-5 shrink-0 cursor-pointer items-center justify-center rounded-md border transition ' +
                (done ? 'border-[#2f7544] bg-[#2f7544] text-white' : 'border-[#e3d3cf] bg-[#faf1ef] text-transparent hover:border-wine/50');
        }
        const titleEl = task.querySelector('[data-title]');
        if (titleEl) {
            titleEl.classList.toggle('line-through', done);
            titleEl.classList.toggle('text-muted', done);
            titleEl.classList.toggle('text-ink', !done);
        }
    }

    app.addEventListener('click', async (e) => {
        const checkBtn = e.target.closest('[data-check]');
        if (checkBtn) {
            const task = checkBtn.closest('[data-task]');
            const url = task?.dataset.toggleUrl;
            if (!task || !url) return;

            checkBtn.disabled = true;
            try {
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!res.ok) throw new Error();
                const data = await res.json();
                updateTaskVisual(task, Boolean(data.is_completed));
                updateGroupCounts();
                syncStatsToDom(data.stats);
                applyFilters();
                if (typeof showToast === 'function') {
                    showToast(data.message || (data.is_completed ? 'Task marked complete' : 'Task reopened'), data.is_completed ? 'success' : 'info');
                }
            } catch {
                if (typeof showToast === 'function') showToast('Could not update task status', 'error');
            } finally {
                checkBtn.disabled = false;
            }
            return;
        }

        const col = e.target.closest('[data-collapse]');
        if (col) {
            const body = col.closest('section')?.querySelector('[data-group-body]');
            if (!body) return;
            const hidden = body.classList.toggle('hidden');
            col.setAttribute('aria-expanded', String(!hidden));
            col.querySelector('svg')?.classList.toggle('rotate-180', hidden);
            return;
        }

        const tab = e.target.closest('[data-tab]');
        if (tab) {
            app.querySelectorAll('[data-tab]').forEach((b) => {
                const on = b === tab;
                b.classList.toggle('bg-wine-dark', on);
                b.classList.toggle('text-white', on);
                b.classList.toggle('shadow-xs', on);
                b.classList.toggle('bg-chip', !on);
                b.classList.toggle('text-[#4e3c42]', !on);
            });
            activeTab = tab.dataset.tab || 'all';
            applyFilters();
        }
    });

    document.getElementById('task-search')?.addEventListener('input', applyFilters);
    document.getElementById('task-category-filter')?.addEventListener('change', applyFilters);

    const sortBtn = document.getElementById('task-sort-btn');
    sortBtn?.addEventListener('click', () => {
        const nextDir = sortBtn.dataset.sortDir === 'asc' ? 'desc' : 'asc';
        sortBtn.dataset.sortDir = nextDir;
        const label = sortBtn.querySelector('span');
        if (label) label.textContent = nextDir === 'asc' ? 'Sort: Earliest Due' : 'Sort: Latest Due';

        app.querySelectorAll('[data-group-body]').forEach((body) => {
            const items = [...body.querySelectorAll('[data-task]')];
            const quickAdd = body.querySelector('form[action]');
            items.sort((a, b) => {
                const da = a.dataset.dueIso || '9999-12-31';
                const db = b.dataset.dueIso || '9999-12-31';
                return nextDir === 'asc' ? da.localeCompare(db) : db.localeCompare(da);
            });
            items.forEach((node) => {
                if (quickAdd) {
                    body.insertBefore(node, quickAdd);
                } else {
                    body.appendChild(node);
                }
            });
        });
    });

    // Modal handling for Add & Edit Task
    const modal = document.getElementById('task-modal');
    const modalForm = document.getElementById('task-modal-form');
    const modalMethod = document.getElementById('task-modal-method');
    const modalTitle = document.getElementById('task-modal-title');
    const inputTitle = document.getElementById('task-modal-input-title');
    const inputCategory = document.getElementById('task-modal-input-category');
    const inputPriority = document.getElementById('task-modal-input-priority');
    const inputDue = document.getElementById('task-modal-input-due');

    function openCreateModal() {
        if (!modal || !modalForm) return;
        modalTitle.textContent = 'Add New Checklist Task';
        modalForm.action = storeUrl;
        modalMethod.disabled = true;
        modalMethod.value = 'POST';
        inputTitle.value = '';
        inputPriority.value = 'medium';
        inputDue.value = '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        inputTitle.focus();
    }

    function openEditModal(btn) {
        if (!modal || !modalForm) return;
        modalTitle.textContent = 'Edit Checklist Task';
        modalForm.action = btn.dataset.updateUrl || storeUrl;
        modalMethod.disabled = false;
        modalMethod.value = 'PUT';
        inputTitle.value = btn.dataset.taskTitle || '';
        if (btn.dataset.taskCategory) {
            inputCategory.value = btn.dataset.taskCategory;
        }
        inputPriority.value = btn.dataset.taskPriority || 'medium';
        inputDue.value = btn.dataset.taskDue || '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        inputTitle.focus();
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('add-task-top')?.addEventListener('click', openCreateModal);
    app.querySelectorAll('[data-open-new-task]').forEach((b) => b.addEventListener('click', openCreateModal));
    app.addEventListener('click', (e) => {
        const editBtn = e.target.closest('[data-edit-task]');
        if (editBtn) openEditModal(editBtn);
    });
    modal?.addEventListener('click', (e) => {
        if (e.target === modal || e.target.closest('[data-close-task-modal]')) {
            closeModal();
        }
    });
})();
</script>
@endpush
