@extends('layouts.dashboard')

@section('title', 'Overview — WeddingSphere')
@section('nav', 'Overview')

@section('content')
@php
    // Frontend only: sample data
    $tasks = [
        ['t' => 'Finalize Poruwa ceremonial floral backdrop concept', 'sub' => 'Lead: Shenali • In collaboration with Lassana Flora', 'done' => true, 'tag' => ['green', 'Done']],
        ['t' => 'Confirm floral mockups with Mayura Florists', 'sub' => 'Due in 3 days • Nuwara Eliya Grand Ballroom centerpieces', 'tag' => ['red', 'High Priority'], 'hl' => true],
        ['t' => 'First bridal Kandyan sari fitting & jewelry draping', 'sub' => 'Due June 24 • Studio Purna, Colombo 07', 'tag' => ['gold', 'High Priority']],
        ['t' => 'Finalize guest seating table arrangement & dietary notes', 'sub' => 'Due July 02 • 24 VIP tables pending assignment', 'tag' => ['gray', 'Medium']],
        ['t' => 'Coordinate traditional drummer & Jayamangala Gatha choir', 'sub' => 'Due July 12 • Contact Master Sumedha', 'tag' => ['gray', 'Medium']],
    ];
    $vendors = [
        ['name' => 'Dhanushke Photographers', 'sub' => 'Colombo & Hill Country', 'photo' => 'images/vendors/dhanushke.jpg', 'initials' => 'DP', 'cat' => 'Photography', 'date' => 'Dec 18, 2025', 'pay' => ['green', 'Advance Paid', 'circle-check'], 'contract' => ['text-[#2f7544]', 'Signed'], 'tone' => 'gray'],
        ['name' => 'Heritance Tea Factory', 'sub' => 'Nuwara Eliya', 'photo' => 'images/vendors/heritance.jpg', 'initials' => 'HT', 'cat' => 'Venue & Catering', 'date' => 'Dec 18, 2025', 'pay' => ['gold', '2nd Installment', 'clock'], 'contract' => ['text-[#2f7544]', 'Signed'], 'tone' => 'gray'],
        ['name' => 'Mayura Floral Art', 'sub' => 'Poruwa & Church', 'initials' => 'MF', 'cat' => 'Decor & Floral', 'date' => 'Dec 18, 2025', 'pay' => ['red', 'Due This Week', 'circle-alert'], 'contract' => ['text-[#c47a14]', 'Reviewing'], 'tone' => 'gold'],
        ['name' => 'Studio Purna Bridal Wear', 'sub' => 'Kandyan Sari & Veil', 'initials' => 'SP', 'cat' => 'Bridal Couturier', 'date' => 'Nov 20, 2025', 'pay' => ['green', 'Advance Paid', null], 'contract' => ['text-[#2f7544]', 'Signed'], 'tone' => 'rose'],
    ];
    $rsvp = ['attending' => 215, 'pending' => 42, 'declined' => 23, 'total' => 280];
    $dietary = [['Vegetarian / Vegan', 48], ['Gluten-Free', 12], ['Nut Allergies', 5]];
    $budget = [['Venue & Catering', 45, 1575000, 'bg-wine-dark'], ['Photography & Film', 18, 630000, 'bg-[#8a5a1d]'], ['Attire, Sari & MUA', 15, 525000, 'bg-[#8a5a1d]'], ['Music, Poruwa & Decor', 14, 490000, 'bg-[#1f5a2c]'], ['Contingency & Favors', 8, 280000, 'bg-[#d8c9c5]']];
    $timeline = [
        ['state' => 'done', 'title' => 'Official Civil Marriage Registration', 'badge' => ['green', 'Completed'], 'sub' => 'Cinnamon Grand Colombo • Intimate ceremony with immediate family & witnesses', 'date' => 'May 12, 2025'],
        ['state' => 'next', 'title' => 'Poruwa Ceremony Rehearsal & Blessing', 'badge' => ['gold', 'Up Next'], 'sub' => 'Ashtaka Master & Drummer troupe timing walkthrough', 'date' => 'Nov 10, 2025 • 04:30 PM'],
        ['state' => 'later', 'title' => 'Bachelor & Bachelorette Hill Country Dinner', 'sub' => 'The Grand Hotel Nuwara Eliya • Cozy fireplace cocktail dinner', 'date' => 'Dec 16, 2025 • 07:00 PM'],
        ['state' => 'big', 'title' => 'Main Poruwa Wedding & Grand Reception', 'badge' => ['wine', 'The Big Day'], 'sub' => 'Heritance Nuwara Eliya • 280 guests • Traditional feast & western dancing', 'date' => 'Dec 18, 2025', 'time' => '08:45 AM - Midnight'],
    ];
    $lkr = fn ($n) => number_format($n);
    $pct = fn ($n) => round($n / $rsvp['total'] * 100, 1);
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="overview-app">

    {{-- Hero --}}
    <x-ws.card class="relative overflow-hidden border-transparent bg-gradient-to-br from-[#fbe9e4] via-[#f8e2dd] to-[#f3dcd6] p-6 sm:p-8">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <x-ws.badge tone="gold" icon="heart" class="normal-case">Bridal Suite Workspace</x-ws.badge>
                <h1 class="mt-4 font-serif text-[32px] font-semibold leading-tight tracking-tight text-wine-dark sm:text-[38px]">Welcome back, Shenali &amp; Dinuka!</h1>
                <p class="mt-2 max-w-lg text-[13px] leading-relaxed text-[#4a3a3f]">Let’s make your dream wedding happen. Here is your central planning overview for Colombo &amp; the hill country celebrations.</p>
                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                    <a href="{{ $link('workspace.weddings') }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-3.5 py-2 text-[12px] font-semibold text-ink shadow-2xs transition hover:shadow-md" title="Switch or View All Wedding Events">
                        <x-ws.icon name="building" :size="14" class="text-wine" /> Shenali &amp; Dinuka’s Nuwara Eliya &amp; Colombo Reception <span class="font-normal text-muted">(Dec 18, 2025)</span> <x-ws.icon name="chevron-down" :size="12" class="text-muted" />
                    </a>
                    <x-ws.badge tone="gray">Dual Venue Event</x-ws.badge>
                </div>
            </div>

            <x-ws.card class="flex items-center gap-4 px-5 py-4 shadow-sm">
                <span class="flex size-12 items-center justify-center rounded-xl bg-wine-dark text-white"><x-ws.icon name="hourglass" :size="22" /></span>
                <div><p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-muted">Master Timer</p><p class="font-serif text-[22px] font-semibold leading-tight text-wine-dark">184 Days Left</p><p class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#2f7544]"><span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> On Schedule for Poruwa</p></div>
            </x-ws.card>
        </div>
    </x-ws.card>

    {{-- KPI row --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        <x-ws.card class="p-4" hover>
            <div class="flex items-start justify-between"><p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Countdown</p><x-ws.icon name="clock" :size="15" class="text-muted" /></div>
            <div class="mt-2 flex items-center gap-2.5"><x-ws.ring :value="58" :size="46" /><div><p class="font-serif text-[24px] font-semibold leading-none text-wine-dark">184</p><p class="text-[10.5px] text-muted">Days Remaining</p></div></div>
            <p class="mt-2 text-[10.5px] font-medium text-[#2f7544]">Phase 3 of 5 active</p>
        </x-ws.card>
        <x-ws.stat-card label="Vendors" value="7 of 11" icon="store" iconTone="gray" valueTone="ink"><p class="mt-0.5 text-[10.5px] text-muted">Partners Booked</p><x-ws.badge tone="gold" dot class="mt-2 normal-case">2 Inquiries Open</x-ws.badge></x-ws.stat-card>
        <x-ws.stat-card label="Budget Spent" value="70%" icon="banknote" iconTone="gray" valueTone="ink" sub="LKR 2.45M / 3.5M" :progress="70" />
        <x-ws.stat-card label="Tasks Checklist" value="34 / 48" icon="list-checks" iconTone="gray" valueTone="ink" sub="Milestones Done" :progress="71" progressTone="green" />
        <x-ws.stat-card label="Guest Count" value="215" icon="users" iconTone="gray" valueTone="ink"><p class="mt-0.5 text-[10.5px] text-muted">Attending of 280</p><p class="mt-2 text-[10.5px] text-ink">77% RSVP Return</p></x-ws.stat-card>
        <x-ws.stat-card label="Awaiting Status" value="42" icon="mail" iconTone="gray" valueTone="ink"><p class="mt-0.5 text-[10.5px] text-muted">Awaiting Response</p><p class="mt-2 text-[10.5px] font-medium text-[#c43d4b]">23 Regretfully Declined</p></x-ws.stat-card>
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_380px]">

        {{-- ============ LEFT ============ --}}
        <div class="min-w-0 space-y-5">

            {{-- Tasks --}}
            <x-ws.card class="p-5 sm:p-6">
                <x-ws.card-header icon="clipboard-check" tone="gold" title="Upcoming Task Checklist" sub="Priority items requiring your sign-off this month">
                    <a href="{{ $link('workspace.checklist') }}" class="inline-flex items-center gap-1 text-wine-dark hover:underline">View All (14) <x-ws.icon name="arrow-right" :size="12" /></a>
                </x-ws.card-header>
                <ul class="mt-4 space-y-1" id="overview-tasks">
                    @foreach ($tasks as $t)
                        <li class="flex items-center justify-between gap-3 rounded-lg px-3 py-2.5 transition hover:bg-[#fbf3f1] {{ !empty($t['hl']) ? 'bg-[#fbf3f1]' : '' }}">
                            <div class="flex min-w-0 items-start gap-3">
                                <button type="button" data-task-check role="checkbox" aria-checked="{{ !empty($t['done']) ? 'true' : 'false' }}" aria-label="Mark complete"
                                        class="mt-0.5 flex size-[18px] shrink-0 items-center justify-center rounded border transition {{ !empty($t['done']) ? 'border-wine-dark bg-wine-dark text-white' : 'border-[#cdbdb9] bg-white text-transparent hover:border-wine' }}"><x-ws.icon name="check" :size="11" /></button>
                                <div class="min-w-0"><p data-task-title class="text-[13.5px] font-medium {{ !empty($t['done']) ? 'text-muted line-through' : 'text-ink' }}">{{ $t['t'] }}</p><p class="text-[11px] text-muted">{{ $t['sub'] }}</p></div>
                            </div>
                            <x-ws.badge :tone="$t['tag'][0]" class="normal-case">{{ $t['tag'][1] }}</x-ws.badge>
                        </li>
                    @endforeach
                </ul>
            </x-ws.card>

            {{-- Vendors --}}
            <x-ws.card class="p-5 sm:p-6">
                <x-ws.card-header icon="badge-check" tone="rose" title="Vendor Action Center" sub="Live contracts, upcoming payments & bookings">
                    <x-ws.btn variant="soft" size="sm" icon="user-plus" onclick="showToast('Opening custom vendor form…', 'info')">Add Custom Vendor</x-ws.btn>
                </x-ws.card-header>
                <div class="-mx-2 mt-4 overflow-x-auto px-2">
                    <table class="w-full min-w-[640px] text-left text-[12px]">
                        <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted"><tr><th class="rounded-l-lg px-3 py-2.5">Vendor &amp; Service</th><th class="px-3">Category</th><th class="px-3">Event Target</th><th class="px-3">Payment Status</th><th class="px-3">Contract</th><th class="rounded-r-lg px-3 text-right">Actions</th></tr></thead>
                        <tbody class="divide-y divide-line/50">
                            @foreach ($vendors as $v)
                                <tr class="transition hover:bg-[#fff8f6]">
                                    <td class="px-3 py-3"><div class="flex items-center gap-3"><x-ws.avatar :name="$v['initials']" size="10" :tone="$v['tone']" :src="$v['photo'] ?? null" /><div><p class="text-[13.5px] font-semibold text-ink">{{ $v['name'] }}</p><p class="text-[10.5px] text-muted">{{ $v['sub'] }}</p></div></div></td>
                                    <td class="px-3 text-ink">{{ $v['cat'] }}</td>
                                    <td class="px-3 text-ink">{{ $v['date'] }}</td>
                                    <td class="px-3"><x-ws.badge :tone="$v['pay'][0]" :icon="$v['pay'][2]" class="normal-case">{{ $v['pay'][1] }}</x-ws.badge></td>
                                    <td class="px-3 text-[11px] font-semibold {{ $v['contract'][0] }}">{{ $v['contract'][1] }}</td>
                                    <td class="px-3 text-right"><span class="inline-flex gap-1 text-muted"><a href="{{ $link('workspace.messages') }}" class="rounded-md p-1.5 hover:bg-chip hover:text-wine" title="Message"><x-ws.icon name="message" :size="15" /></a><a href="{{ $link('workspace.bookings.invoices') }}" class="rounded-md p-1.5 hover:bg-chip hover:text-wine" title="Contract & invoices"><x-ws.icon name="file-text" :size="15" /></a></span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ws.card>

            {{-- Timeline --}}
            <x-ws.card class="p-5 sm:p-6">
                <x-ws.card-header icon="calendar" tone="gold" title="Event Timeline & Key Milestones" sub="Visual flow of ceremonies from registration to gala dinner">
                    <x-ws.badge tone="gray" class="normal-case">4 Key Events</x-ws.badge>
                </x-ws.card-header>
                <ol class="relative mt-6 space-y-5 pl-8 before:absolute before:bottom-4 before:left-[11px] before:top-3 before:w-px before:bg-[#e8d9d5]">
                    @foreach ($timeline as $e)
                        <li class="relative flex flex-col justify-between gap-1 sm:flex-row sm:items-start {{ $e['state'] === 'big' ? '-ml-2 rounded-xl bg-[#fbf1ef] p-3 pl-2' : '' }}">
                            <span class="absolute {{ $e['state'] === 'big' ? '-left-[30px]' : '-left-8' }} top-0.5 flex size-[22px] items-center justify-center rounded-full
                                {{ ['done' => 'bg-[#2f7544] text-white', 'next' => 'border-2 border-[#e0a030] bg-[#fdebc9]', 'later' => 'border-2 border-[#d6c8c4] bg-white', 'big' => 'bg-wine-dark text-white'][$e['state']] }}">
                                @if ($e['state'] === 'done')<x-ws.icon name="check" :size="12" />@elseif ($e['state'] === 'big')<x-ws.icon name="star" :size="11" />@else<span class="size-1.5 rounded-full {{ $e['state'] === 'next' ? 'bg-[#c08628]' : 'bg-[#bdaea9]' }}"></span>@endif
                            </span>
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 {{ $e['state'] === 'big' ? 'font-serif text-[19px] font-semibold text-wine-dark' : 'text-[14px] font-semibold text-ink' }}">{{ $e['title'] }} @isset($e['badge'])<x-ws.badge :tone="$e['badge'][0]" class="normal-case">{{ $e['badge'][1] }}</x-ws.badge>@endisset</p>
                                <p class="text-[11px] text-muted">{{ $e['sub'] }}</p>
                            </div>
                            <div class="shrink-0 sm:text-right"><p class="text-[12px] {{ in_array($e['state'], ['later']) ? 'text-muted' : 'font-semibold text-ink' }}">{{ $e['date'] }}</p>@isset($e['time'])<p class="text-[11px] text-muted">{{ $e['time'] }}</p>@endisset</div>
                        </li>
                    @endforeach
                </ol>
            </x-ws.card>
        </div>

        {{-- ============ RIGHT ============ --}}
        <div class="min-w-0 space-y-5">

            {{-- Live countdown --}}
            <x-ws.card class="relative overflow-hidden text-center">
                <div class="h-1.5 bg-gradient-to-r from-[#e0a030] via-wine to-[#8a5a1d]"></div>
                <div class="p-5">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-muted">Time Until ‘I Do’</p>
                    <p class="mt-1 font-serif text-[24px] font-semibold text-wine-dark">December 18, 2025</p>
                    <div class="mt-4 grid grid-cols-4 gap-2.5" id="countdown">
                        @foreach (['d' => ['184', 'Days'], 'h' => ['14', 'Hours'], 'm' => ['32', 'Mins'], 's' => ['47', 'Secs']] as $k => [$n, $l])
                            <div class="rounded-xl bg-[#f6ebe8] py-3"><p data-cd="{{ $k }}" class="font-serif text-[26px] font-semibold leading-none text-wine-dark tabular-nums">{{ $n }}</p><p class="mt-1 text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">{{ $l }}</p></div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-[11px] text-muted">Auspicious Nakatha time set for 09:12 AM</p>
                </div>
            </x-ws.card>

            {{-- RSVP --}}
            <x-ws.card class="p-5">
                <x-ws.card-header icon="trending-up" tone="gray" title="RSVP Analytics"><span class="text-[11px] font-semibold text-[#2f7544]">{{ $rsvp['attending'] }} / {{ $rsvp['total'] }} Attending</span></x-ws.card-header>
                <div class="mt-4 flex h-2 overflow-hidden rounded-full bg-[#f1e4e1]" role="img" aria-label="RSVP split">
                    <div class="bg-[#2f7544]" style="width: {{ $pct($rsvp['attending']) }}%"></div><div class="bg-[#e0a030]" style="width: {{ $pct($rsvp['pending']) }}%"></div><div class="bg-[#d8454f]" style="width: {{ $pct($rsvp['declined']) }}%"></div>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                    @foreach ([['attending', 'Attending', 'text-[#2f7544]'], ['pending', 'Pending', 'text-[#c47a14]'], ['declined', 'Declined', 'text-[#c43d4b]']] as [$k, $l, $c])
                        <div class="rounded-lg bg-[#f6ebe8] py-2.5"><p class="font-serif text-[20px] font-semibold {{ $c }}">{{ $rsvp[$k] }}</p><p class="text-[10.5px] text-muted">{{ $l }}</p></div>
                    @endforeach
                </div>
                <div class="mt-4 rounded-xl bg-[#f6ebe8] p-3.5">
                    <p class="inline-flex items-center gap-1.5 text-[9.5px] font-bold uppercase tracking-[.08em] text-ink"><x-ws.icon name="utensils" :size="11" /> Dietary Requests Received</p>
                    <dl class="mt-2 space-y-1 text-[11.5px]">@foreach ($dietary as [$l, $n])<div class="flex justify-between"><dt class="text-ink">{{ $l }}</dt><dd class="font-semibold text-ink">{{ $n }} guests</dd></div>@endforeach</dl>
                </div>
                <x-ws.btn variant="primary" icon="mail-plus" class="mt-4 h-11 w-full" onclick="showToast('Sending RSVP reminders to 42 guests…')">Send RSVP Reminders (42)</x-ws.btn>
            </x-ws.card>

            {{-- Budget --}}
            <x-ws.card class="p-5">
                <x-ws.card-header icon="trending-up" tone="gray" title="Budget Allocation"><span class="font-serif text-[15px] font-semibold text-wine-dark">LKR 3.50M</span></x-ws.card-header>
                <div class="mt-4 space-y-3.5">
                    @foreach ($budget as [$l, $p, $amt, $bar])
                        <div><div class="flex justify-between text-[11.5px]"><span class="text-ink">{{ $l }}</span><span class="font-medium text-ink">{{ $p }}% • LKR {{ $lkr($amt) }}</span></div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-[#f1e4e1]"><div class="h-full rounded-full {{ $bar }}" style="width: {{ $p }}%"></div></div></div>
                    @endforeach
                </div>
                <p class="mt-5 flex justify-between border-t border-line/60 pt-3 text-[11px]"><span class="text-muted">Total Committed: LKR 2.45M</span><b class="text-[#2f7544]">Remaining: LKR 1.05M</b></p>
            </x-ws.card>

            {{-- Assistance --}}
            <x-ws.card class="bg-gradient-to-br from-white to-[#fdf0d4] p-5">
                <div class="flex items-center gap-3"><x-ws.avatar name="Kavindi Perera" size="12" tone="rose" :online="true" />
                    <div><p class="text-[14px] font-bold text-ink">Need Assistance?</p><p class="text-[11px] text-muted">Kavindi Perera • Senior Lead Planner</p></div></div>
                <p class="mt-3 text-[11.5px] italic leading-relaxed text-muted">“Hi Shenali! I’ve sent over the revised porch floorplan for Heritance. Let me know if you need any adjustments before Friday.”</p>
                <div class="mt-3 flex gap-2"><x-ws.btn variant="gold" icon="message" class="h-10 flex-1" href="{{ $link('workspace.messages') }}">Message Kavindi</x-ws.btn><a href="tel:+94771234567" class="flex size-10 items-center justify-center rounded-lg bg-white text-wine shadow-2xs transition hover:shadow-md" aria-label="Call Kavindi"><x-ws.icon name="phone" :size="15" /></a></div>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    // task check-off (visual only)
    document.getElementById('overview-tasks').addEventListener('click', (e) => {
        const b = e.target.closest('[data-task-check]'); if (!b) return;
        const done = b.getAttribute('aria-checked') !== 'true'; b.setAttribute('aria-checked', done);
        b.classList.toggle('border-wine-dark', done); b.classList.toggle('bg-wine-dark', done); b.classList.toggle('text-white', done);
        b.classList.toggle('border-[#cdbdb9]', !done); b.classList.toggle('bg-white', !done); b.classList.toggle('text-transparent', !done);
        const t = b.closest('li').querySelector('[data-task-title]');
        t.classList.toggle('line-through', done); t.classList.toggle('text-muted', done); t.classList.toggle('text-ink', !done);
        showToast(done ? 'Task marked complete' : 'Task reopened', done ? 'success' : 'info');
    });

    // countdown — demo values tick down from the design (184d 14h 32m 47s).
    // In production replace `left` with: Math.floor((new Date('2025-12-18T09:12:00+05:30') - Date.now()) / 1000)
    let left = ((184 * 24 + 14) * 60 + 32) * 60 + 47;
    const el = (k) => document.querySelector(`[data-cd="${k}"]`);
    function tick() {
        const s = Math.max(0, left);
        el('d').textContent = Math.floor(s / 86400);
        el('h').textContent = Math.floor(s % 86400 / 3600);
        el('m').textContent = Math.floor(s % 3600 / 60);
        el('s').textContent = s % 60;
        left--;
    }
    tick(); setInterval(tick, 1000);
})();
</script>
@endpush
