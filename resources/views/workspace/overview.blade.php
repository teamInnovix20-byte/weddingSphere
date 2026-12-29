@extends('layouts.dashboard')

@section('title', 'Overview — WeddingSphere')
@section('nav', 'Overview')

@section('content')
@php
    $currency = $budget['currency'] ?? 'LKR';
    $lkr = fn (float|int|string|null $n) => number_format((float) ($n ?? 0));
    $shortLkr = fn (float $n) => $n >= 1000000
        ? $currency.' '.number_format($n / 1000000, 2).'M'
        : $currency.' '.number_format($n);
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $barColors = ['bg-wine-dark', 'bg-[#8a5a1d]', 'bg-[#8a3a55]', 'bg-[#e8c27a]', 'bg-[#2f7544]'];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="overview-app">

    {{-- Flash status / errors --}}
    @if (session('status'))
        <div data-auto-dismiss="5000" role="status"
             class="flex items-center justify-between gap-3 rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-2.5 text-[12px] font-medium text-[#1f5a2c]">
            <span class="inline-flex items-center gap-2"><x-ws.icon name="circle-check" :size="15" /> {{ session('status') }}</span>
            <button type="button" data-dismiss-banner class="cursor-pointer text-[#1f5a2c]/70 hover:text-[#1f5a2c]"><x-ws.icon name="x" :size="14" /></button>
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-[#f2c6c9] bg-[#fdeef0] px-4 py-2.5 text-[12px] font-medium text-[#9c2b2e]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Hero --}}
    <x-ws.card class="relative overflow-hidden border-transparent bg-gradient-to-br from-[#fbe9e4] via-[#f8e2dd] to-[#f3dcd6] p-6 sm:p-8">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <x-ws.badge tone="gold" icon="heart" class="normal-case">Wedding Workspace</x-ws.badge>
                <h1 class="mt-4 font-serif text-[32px] font-semibold leading-tight tracking-tight text-wine-dark sm:text-[38px]">
                    Welcome back, {{ $coupleLabel }}!
                </h1>
                <p class="mt-2 max-w-lg text-[13px] leading-relaxed text-[#4a3a3f]">
                    @if ($wedding)
                        Here is your live planning summary for {{ $wedding->title ?: 'your wedding' }}.
                    @else
                        Set up your wedding profile to unlock live countdowns, guest RSVP analytics, budgets, and checklists.
                    @endif
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                    @if ($weddings->count() > 1)
                        <form method="GET" action="{{ route('workspace.overview') }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-3 py-1.5 shadow-2xs">
                            <x-ws.icon name="building" :size="14" class="text-wine" />
                            <select name="wedding_id" onchange="this.form.submit()" class="bg-transparent text-[12px] font-semibold text-ink outline-none cursor-pointer">
                                @foreach ($weddings as $w)
                                    <option value="{{ $w->id }}" @selected($wedding?->id === $w->id)>
                                        {{ $w->title }}{{ $w->wedding_date ? ' ('.$w->wedding_date->format('M j, Y').')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @elseif ($wedding)
                        <a href="{{ $link('profile.show') }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-3.5 py-2 text-[12px] font-semibold text-ink shadow-2xs transition hover:shadow-md">
                            <x-ws.icon name="building" :size="14" class="text-wine" />
                            <span>{{ $wedding->title }}</span>
                            @if ($wedding->wedding_date)
                                <span class="font-normal text-muted">({{ $wedding->wedding_date->format('M j, Y') }})</span>
                            @endif
                        </a>
                    @else
                        <x-ws.btn variant="primary" size="sm" :href="$link('profile.show')">Set Up Wedding Profile</x-ws.btn>
                    @endif

                    @if ($wedding?->location)
                        <x-ws.badge tone="gray">{{ $wedding->location }}</x-ws.badge>
                    @endif
                </div>
            </div>

            <x-ws.card class="flex items-center gap-4 px-5 py-4 shadow-sm">
                <span class="flex size-12 items-center justify-center rounded-xl bg-wine-dark text-white"><x-ws.icon name="hourglass" :size="22" /></span>
                <div>
                    <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-muted">Master Timer</p>
                    <p class="font-serif text-[22px] font-semibold leading-tight text-wine-dark">
                        {{ $countdown['has_date'] ? $countdown['days_left'].' Days Left' : 'Date Not Set' }}
                    </p>
                    <p class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#2f7544]">
                        <span class="size-1.5 rounded-full bg-[#2f9e5b]"></span>
                        {{ $countdown['status'] }}
                    </p>
                </div>
            </x-ws.card>
        </div>
    </x-ws.card>

    {{-- KPI row --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        <x-ws.card class="p-4" hover>
            <div class="flex items-start justify-between"><p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Countdown</p><x-ws.icon name="clock" :size="15" class="text-muted" /></div>
            <div class="mt-2 flex items-center gap-2.5">
                <x-ws.ring :value="$taskStats['pct']" :size="46" />
                <div>
                    <p class="font-serif text-[24px] font-semibold leading-none text-wine-dark">{{ $countdown['has_date'] ? $countdown['days_left'] : '—' }}</p>
                    <p class="text-[10.5px] text-muted">{{ $countdown['has_date'] ? 'Days Remaining' : 'Set Date' }}</p>
                </div>
            </div>
            <p class="mt-2 text-[10.5px] font-medium text-[#2f7544]">{{ $taskStats['pct'] }}% tasks done</p>
        </x-ws.card>

        <x-ws.stat-card label="Shortlist & Inquiries" :value="(string) $vendorStats['saved']" icon="store" iconTone="gray" valueTone="ink">
            <p class="mt-0.5 text-[10.5px] text-muted">Saved in Wishlist</p>
            <x-ws.badge tone="gold" dot class="mt-2 normal-case">{{ $vendorStats['inquiries_open'] }} Inquiries Open</x-ws.badge>
            <p class="mt-2 text-[10.5px] text-muted">{{ $vendorStats['bookings_total'] ?? 0 }} bookings &bull; {{ $vendorStats['bookings_active'] ?? 0 }} active</p>
            @if (($vendorStats['bookings_awaiting_deposit'] ?? 0) > 0)
                <p class="mt-1 text-[10.5px] font-semibold text-[#b3262f]">{{ $vendorStats['bookings_awaiting_deposit'] }} awaiting deposit</p>
            @endif
        </x-ws.stat-card>

        <x-ws.stat-card label="Budget Used" :value="$budget['spent_pct'].'%'" icon="banknote" iconTone="gray" valueTone="ink"
            :sub="$budget['total'] > 0 ? $shortLkr($budget['committed']).' / '.$shortLkr($budget['total']) : 'No ceiling set'"
            :progress="$budget['spent_pct']" />

        <x-ws.stat-card label="Tasks Checklist" :value="$taskStats['done'].' / '.$taskStats['total']" icon="list-checks" iconTone="gray" valueTone="ink"
            sub="Completed Tasks" :progress="$taskStats['pct']" progressTone="green" />

        <x-ws.stat-card label="Guest Count" :value="(string) $rsvp['attending']" icon="users" iconTone="gray" valueTone="ink">
            <p class="mt-0.5 text-[10.5px] text-muted">Attending of {{ $rsvp['total'] }}</p>
            <p class="mt-2 text-[10.5px] text-ink">{{ $rsvp['return_pct'] }}% RSVP Return</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Awaiting RSVP" :value="(string) $rsvp['pending']" icon="mail" iconTone="gray" valueTone="ink">
            <p class="mt-0.5 text-[10.5px] text-muted">Pending Response</p>
            <p class="mt-2 text-[10.5px] font-medium text-[#c43d4b]">{{ $rsvp['declined'] }} Declined</p>
        </x-ws.stat-card>
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_380px]">

        {{-- ============ LEFT ============ --}}
        <div class="min-w-0 space-y-5">

            {{-- Tasks Checklist (persisted) --}}
            <x-ws.card class="p-5 sm:p-6">
                <x-ws.card-header icon="clipboard-check" tone="gold" title="Upcoming Task Checklist" sub="Add and check off planning tasks saved to your wedding">
                    <span class="text-[11.5px] font-semibold text-wine-dark">{{ $taskStats['pending'] }} Open</span>
                </x-ws.card-header>

                @if ($wedding)
                    <form method="POST" action="{{ route('workspace.overview.tasks.store') }}" class="mt-4 grid gap-2 sm:grid-cols-[1fr_auto_auto_auto]">
                        @csrf
                        <input type="hidden" name="wedding_id" value="{{ $wedding->id }}">
                        <input name="title" required maxlength="200" placeholder="Add a quick wedding task..."
                               class="h-10 rounded-lg border border-line/70 bg-field px-3 text-[12px] outline-none focus:border-wine/40 focus:bg-white">
                        <select name="priority" class="h-10 rounded-lg border border-line/70 bg-field px-2.5 text-[11.5px] outline-none">
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="low">Low</option>
                        </select>
                        <input name="due_date" type="date" class="h-10 rounded-lg border border-line/70 bg-field px-2.5 text-[11.5px] outline-none">
                        <x-ws.btn variant="primary" size="md" type="submit" icon="plus">Add</x-ws.btn>
                    </form>
                @endif

                @if ($tasks->isEmpty())
                    <div class="mt-4 rounded-xl bg-[#fbf3f1] px-4 py-8 text-center text-[12px] text-muted">
                        {{ $wedding ? 'No tasks added yet. Add your first planning task above.' : 'Set up your wedding profile to start tracking tasks.' }}
                    </div>
                @else
                    <ul class="mt-4 space-y-1.5" id="overview-tasks">
                        @foreach ($tasks as $t)
                            @php [$tone, $badgeLabel] = $t->priorityBadge(); @endphp
                            <li class="flex items-center justify-between gap-3 rounded-lg px-3 py-2.5 transition hover:bg-[#fbf3f1]">
                                <div class="flex min-w-0 items-start gap-3">
                                    <form method="POST" action="{{ route('workspace.overview.tasks.toggle', $t) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" role="checkbox" aria-checked="{{ $t->is_completed ? 'true' : 'false' }}" aria-label="Toggle task"
                                                class="mt-0.5 flex size-[18px] shrink-0 items-center justify-center rounded border transition cursor-pointer {{ $t->is_completed ? 'border-wine-dark bg-wine-dark text-white' : 'border-[#cdbdb9] bg-white text-transparent hover:border-wine' }}">
                                            <x-ws.icon name="check" :size="11" />
                                        </button>
                                    </form>
                                    <div class="min-w-0">
                                        <p class="text-[13.5px] font-medium {{ $t->is_completed ? 'text-muted line-through' : 'text-ink' }}">{{ $t->title }}</p>
                                        <p class="text-[11px] text-muted">
                                            {{ $t->due_date ? 'Due '.$t->due_date->format('M j, Y') : 'No due date' }}
                                            @if ($t->category) • {{ $t->category }} @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <x-ws.badge :tone="$tone" class="normal-case">{{ $badgeLabel }}</x-ws.badge>
                                    <form method="POST" action="{{ route('workspace.overview.tasks.destroy', $t) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded p-1 text-muted hover:bg-[#fde3e3] hover:text-[#b3262f] cursor-pointer" aria-label="Delete task">
                                            <x-ws.icon name="trash" :size="13" />
                                        </button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ws.card>

            {{-- Vendor Action Center --}}
            <x-ws.card class="p-5 sm:p-6">
                <x-ws.card-header icon="badge-check" tone="rose" title="Vendor Action Center" sub="Recent vendor inquiries & booking activity">
                    <x-ws.btn variant="soft" size="sm" icon="search" :href="$link('vendors.explore')">Explore Vendors</x-ws.btn>
                </x-ws.card-header>

                @if ($inquiries->isEmpty() && $recentBookings->isEmpty())
                    <div class="mt-4 rounded-xl bg-[#fbf3f1] px-4 py-8 text-center text-[12px] text-muted">
                        No vendor inquiries or bookings yet. Browse approved vendors to request quotes or shortlist favourites.
                    </div>
                @else
                    <div class="-mx-2 mt-4 overflow-x-auto px-2">
                        <table class="w-full min-w-[600px] text-left text-[12px]">
                            <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                                <tr>
                                    <th class="rounded-l-lg px-3 py-2.5">Vendor</th>
                                    <th class="px-3">Reference / Package</th>
                                    <th class="px-3">Event Date</th>
                                    <th class="px-3">Status</th>
                                    <th class="rounded-r-lg px-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line/50">
                                @foreach ($recentBookings as $b)
                                    @php $bMeta = $b->statusMeta(); @endphp
                                    <tr class="transition hover:bg-[#fff8f6]">
                                        <td class="px-3 py-3 font-semibold text-ink">{{ $b->vendor_name_snapshot }}</td>
                                        <td class="px-3 text-muted"><span class="font-mono text-[11px] font-semibold text-wine-dark">{{ $b->reference_code }}</span><br>{{ $b->package_name_snapshot }}<br><span class="text-[10.5px]">LKR {{ number_format((float) $b->total_amount) }} &bull; Deposit LKR {{ number_format((float) $b->deposit_amount) }}</span></td>
                                        <td class="px-3 text-ink">{{ $b->event_date?->format('M j, Y') }}</td>
                                        <td class="px-3">
                                            <x-ws.badge :tone="$bMeta['tone']" :icon="$bMeta['icon']" class="normal-case">{{ $bMeta['label'] }}</x-ws.badge>
                                            @if ($b->payment_status === 'deposit_paid')<br><span class="text-[10.5px] font-medium text-[#2f7544]">Deposit recorded</span>@endif
                                        </td>
                                        <td class="px-3 text-right">
                                            @if ($b->canBePaid())
                                                <a href="{{ $link('workspace.bookings.checkout') }}?ref={{ $b->reference_code }}" class="mr-2 text-[11px] font-semibold text-wine hover:underline">Pay Deposit</a>
                                            @endif
                                            <a href="{{ $link('workspace.bookings.index') }}?highlight={{ $b->reference_code }}" class="text-[11px] font-semibold text-wine hover:underline">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                                @foreach ($inquiries as $inq)
                                    @php
                                        $inqTone = match ($inq->status) {
                                            'confirmed' => 'green',
                                            'declined' => 'red',
                                            default => 'gold',
                                        };
                                    @endphp
                                    <tr class="transition hover:bg-[#fff8f6]">
                                        <td class="px-3 py-3">
                                            <p class="font-semibold text-ink">{{ $inq->vendor?->business_name ?? 'Vendor' }}</p>
                                            <p class="text-[10.5px] text-muted">{{ $inq->vendor?->location_label ?? '' }}</p>
                                        </td>
                                        <td class="px-3 text-muted">
                                            <span class="font-mono text-[11px] font-semibold text-wine-dark">{{ $inq->reference_code ?: 'INQ' }}</span><br>
                                            {{ $inq->package_name ?: ($inq->package_tier ?: 'Inquiry') }}
                                        </td>
                                        <td class="px-3 text-ink">{{ $inq->wedding_date?->format('M j, Y') ?? '—' }}</td>
                                        <td class="px-3"><x-ws.badge :tone="$inqTone" class="normal-case">{{ ucfirst($inq->status) }}</x-ws.badge></td>
                                        <td class="px-3 text-right">
                                            <a href="{{ $link('workspace.messages') }}" class="inline-flex rounded-md p-1.5 text-muted hover:bg-chip hover:text-wine" title="Messages">
                                                <x-ws.icon name="message" :size="15" />
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ws.card>

            {{-- Timeline --}}
            <x-ws.card class="p-5 sm:p-6">
                <x-ws.card-header icon="calendar" tone="gold" title="Event Timeline & Key Milestones" sub="Upcoming wedding dates, due tasks, and pending payments">
                    <x-ws.badge tone="gray" class="normal-case">{{ count($timeline) }} {{ \Illuminate\Support\Str::plural('Event', count($timeline)) }}</x-ws.badge>
                </x-ws.card-header>

                @if ($timeline === [])
                    <div class="mt-4 rounded-xl bg-[#fbf3f1] px-4 py-8 text-center text-[12px] text-muted">
                        Add your wedding date, task due dates, or budget payment dates to populate your timeline.
                    </div>
                @else
                    <ol class="relative mt-6 space-y-5 pl-8 before:absolute before:bottom-4 before:left-[11px] before:top-3 before:w-px before:bg-[#e8d9d5]">
                        @foreach ($timeline as $e)
                            <li class="relative flex flex-col justify-between gap-1 sm:flex-row sm:items-start {{ $e['state'] === 'big' ? '-ml-2 rounded-xl bg-[#fbf1ef] p-3 pl-2' : '' }}">
                                <span class="absolute {{ $e['state'] === 'big' ? '-left-[30px]' : '-left-8' }} top-0.5 flex size-[22px] items-center justify-center rounded-full
                                    {{ ['done' => 'bg-[#2f7544] text-white', 'next' => 'border-2 border-[#e0a030] bg-[#fdebc9]', 'later' => 'border-2 border-[#d6c8c4] bg-white', 'big' => 'bg-wine-dark text-white'][$e['state']] ?? 'bg-white' }}">
                                    @if ($e['state'] === 'done')<x-ws.icon name="check" :size="12" />@elseif ($e['state'] === 'big')<x-ws.icon name="star" :size="11" />@else<span class="size-1.5 rounded-full {{ $e['state'] === 'next' ? 'bg-[#c08628]' : 'bg-[#bdaea9]' }}"></span>@endif
                                </span>
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-2 {{ $e['state'] === 'big' ? 'font-serif text-[19px] font-semibold text-wine-dark' : 'text-[14px] font-semibold text-ink' }}">
                                        {{ $e['title'] }}
                                        @if (! empty($e['badge']))
                                            <x-ws.badge :tone="$e['badge'][0]" class="normal-case">{{ $e['badge'][1] }}</x-ws.badge>
                                        @endif
                                    </p>
                                    <p class="text-[11px] text-muted">{{ $e['sub'] }}</p>
                                </div>
                                <div class="shrink-0 sm:text-right"><p class="text-[12px] font-semibold text-ink">{{ $e['date'] }}</p></div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ws.card>
        </div>

        {{-- ============ RIGHT ============ --}}
        <div class="min-w-0 space-y-5">

            {{-- Live countdown --}}
            <x-ws.card class="relative overflow-hidden text-center">
                <div class="h-1.5 bg-gradient-to-r from-[#e0a030] via-wine to-[#8a5a1d]"></div>
                <div class="p-5">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-muted">Time Until ‘I Do’</p>
                    <p class="mt-1 font-serif text-[24px] font-semibold text-wine-dark">{{ $countdown['date_label'] }}</p>
                    <div class="mt-4 grid grid-cols-4 gap-2.5" id="countdown" data-target="{{ $countdown['iso'] ?? '' }}">
                        @foreach (['d' => [$countdown['has_date'] ? $countdown['days_left'] : '—', 'Days'], 'h' => [$countdown['has_date'] ? '0' : '—', 'Hours'], 'm' => [$countdown['has_date'] ? '0' : '—', 'Mins'], 's' => [$countdown['has_date'] ? '0' : '—', 'Secs']] as $k => [$n, $l])
                            <div class="rounded-xl bg-[#f6ebe8] py-3"><p data-cd="{{ $k }}" class="font-serif text-[26px] font-semibold leading-none text-wine-dark tabular-nums">{{ $n }}</p><p class="mt-1 text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">{{ $l }}</p></div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-[11px] text-muted">
                        {{ $wedding?->nekath_time ? 'Auspicious Nakath: '.$wedding->nekath_time : $countdown['status'] }}
                    </p>
                </div>
            </x-ws.card>

            {{-- RSVP Analytics --}}
            <x-ws.card class="p-5">
                <x-ws.card-header icon="trending-up" tone="gray" title="RSVP Analytics">
                    <span class="text-[11px] font-semibold text-[#2f7544]">{{ $rsvp['attending'] }} / {{ $rsvp['total'] }} Attending</span>
                </x-ws.card-header>
                <div class="mt-4 flex h-2 overflow-hidden rounded-full bg-[#f1e4e1]" role="img" aria-label="RSVP split">
                    <div class="bg-[#2f7544]" style="width: {{ $rsvp['attending_pct'] }}%"></div>
                    <div class="bg-[#e0a030]" style="width: {{ $rsvp['pending_pct'] }}%"></div>
                    <div class="bg-[#d8454f]" style="width: {{ $rsvp['declined_pct'] }}%"></div>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                    @foreach ([['attending', 'Attending', 'text-[#2f7544]'], ['pending', 'Pending', 'text-[#c47a14]'], ['declined', 'Declined', 'text-[#c43d4b]']] as [$k, $l, $c])
                        <div class="rounded-lg bg-[#f6ebe8] py-2.5"><p class="font-serif text-[20px] font-semibold {{ $c }}">{{ $rsvp[$k] }}</p><p class="text-[10.5px] text-muted">{{ $l }}</p></div>
                    @endforeach
                </div>
                <div class="mt-4 rounded-xl bg-[#f6ebe8] p-3.5">
                    <p class="inline-flex items-center gap-1.5 text-[9.5px] font-bold uppercase tracking-[.08em] text-ink"><x-ws.icon name="utensils" :size="11" /> Dietary Requests</p>
                    @if ($dietary === [])
                        <p class="mt-2 text-[11px] text-muted">No special dietary requests recorded yet.</p>
                    @else
                        <dl class="mt-2 space-y-1 text-[11.5px]">
                            @foreach ($dietary as $label => $count)
                                <div class="flex justify-between"><dt class="text-ink">{{ $label }}</dt><dd class="font-semibold text-ink">{{ $count }} {{ \Illuminate\Support\Str::plural('guest', $count) }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                </div>
                <x-ws.btn variant="primary" icon="users" class="mt-4 h-11 w-full" :href="$link('workspace.guests')">
                    Manage Guest List ({{ $rsvp['total'] }})
                </x-ws.btn>
            </x-ws.card>

            {{-- Budget Allocation --}}
            <x-ws.card class="p-5">
                <x-ws.card-header icon="trending-up" tone="gray" title="Budget Allocation">
                    <span class="font-serif text-[15px] font-semibold text-wine-dark">{{ $shortLkr($budget['total']) }}</span>
                </x-ws.card-header>
                @if ($budget['categories']->isEmpty())
                    <div class="mt-4 rounded-xl bg-[#fbf3f1] px-4 py-6 text-center text-[11.5px] text-muted">
                        No budget categories configured yet.
                    </div>
                @else
                    <div class="mt-4 space-y-3.5">
                        @foreach ($budget['categories'] as $idx => $cat)
                            @php
                                $cap = (float) $cat->allocated_amount;
                                $spent = (float) ($cat->spent_amount ?? 0);
                                $pct = $cap > 0 ? min(100, (int) round(($spent / $cap) * 100)) : 0;
                            @endphp
                            <div>
                                <div class="flex justify-between text-[11.5px] gap-2">
                                    <span class="truncate text-ink">{{ $cat->name }}</span>
                                    <span class="shrink-0 font-medium text-ink">{{ $pct }}% • {{ $currency }} {{ $lkr($spent) }}</span>
                                </div>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-[#f1e4e1]">
                                    <div class="h-full rounded-full {{ $barColors[$idx % count($barColors)] }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                <p class="mt-5 flex justify-between border-t border-line/60 pt-3 text-[11px]">
                    <span class="text-muted">Committed: {{ $shortLkr($budget['committed']) }}</span>
                    <b class="{{ $budget['remaining'] >= 0 ? 'text-[#2f7544]' : 'text-[#b3262f]' }}">Remaining: {{ $shortLkr($budget['remaining']) }}</b>
                </p>
                <x-ws.btn variant="outline" size="sm" class="mt-3 w-full" :href="$link('workspace.budget')">Open Budget Hub</x-ws.btn>
            </x-ws.card>

            {{-- Updates & Messages (replaces static planner card) --}}
            <x-ws.card class="bg-gradient-to-br from-white to-[#fdf0d4] p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[14px] font-bold text-ink">Messages &amp; Alerts</p>
                        <p class="text-[11px] text-muted">Live inbox and workspace updates</p>
                    </div>
                    <x-ws.badge :tone="$unreadNotifications + $unreadMessages > 0 ? 'wine' : 'gray'" class="normal-case">
                        {{ $unreadNotifications + $unreadMessages }} Unread
                    </x-ws.badge>
                </div>

                @if ($recentNotifications->isNotEmpty())
                    <ul class="space-y-2 text-[11.5px]">
                        @foreach ($recentNotifications as $n)
                            <li class="rounded-lg bg-white/80 px-3 py-2 border border-line/60">
                                <p class="font-semibold text-ink truncate">{{ $n->data['title'] ?? 'Notification' }}</p>
                                <p class="text-[10.5px] text-muted truncate">{{ $n->data['body'] ?? '' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-[11.5px] text-muted">You are all caught up on notifications.</p>
                @endif

                <div class="flex gap-2 pt-1">
                    <x-ws.btn variant="gold" icon="message" class="h-10 flex-1" :href="$link('workspace.messages')">
                        Messages ({{ $unreadMessages }})
                    </x-ws.btn>
                    <x-ws.btn variant="outline" icon="bell" class="h-10" :href="$link('workspace.notifications')">
                        Alerts ({{ $unreadNotifications }})
                    </x-ws.btn>
                </div>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const wrap = document.getElementById('countdown');
    const targetIso = wrap?.dataset?.target || '';
    if (!targetIso) return;

    const targetMs = new Date(targetIso).getTime();
    if (Number.isNaN(targetMs)) return;

    const el = (k) => wrap.querySelector(`[data-cd="${k}"]`);
    function tick() {
        const diff = Math.max(0, Math.floor((targetMs - Date.now()) / 1000));
        el('d').textContent = Math.floor(diff / 86400);
        el('h').textContent = Math.floor((diff % 86400) / 3600);
        el('m').textContent = Math.floor((diff % 3600) / 60);
        el('s').textContent = diff % 60;
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
@endpush
