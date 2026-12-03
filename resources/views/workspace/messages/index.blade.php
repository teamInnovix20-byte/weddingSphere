@extends('layouts.dashboard')

@section('title', 'Artisan Messages & Real-time Dossier — WeddingSphere')
@section('nav', 'Messages')

@section('content')
@php
    // Frontend only: sample data
    $threads = [
        ['id' => 'kusal', 'name' => 'Kusal Fernando', 'verified' => true, 'role' => 'PHOTOGRAPHY & FILMS', 'time' => '10:42 AM', 'tone' => 'green', 'online' => true, 'chips' => [['green', '#WS-BK-8921 • Confirmed']], 'preview' => '“We’ve synced our crew for the 09:24 AM Nekath Poruwa call. Reviewing the updated shot list now!”', 'attach' => '1 PDF Attachment', 'read' => true, 'photo' => 'images/vendors/kusal.jpg', 'filter' => 'bookings'],
        ['id' => 'chinthaka', 'name' => 'Master Chinthaka', 'role' => 'KANDYAN MAGUL BERA', 'time' => 'Yesterday', 'tone' => 'green', 'online' => true, 'chips' => [['gold', 'Escrow Deposited']], 'preview' => '“Auspicious conch blowing sequence confirmed for the bridal entrance.”', 'foot' => 'Booking #WS-BK-8930', 'unread' => 1, 'filter' => 'bookings'],
        ['id' => 'venue', 'name' => 'Grand Heritage Pavilion', 'role' => 'VENUE CONCIERGE', 'time' => 'Oct 12', 'icon' => 'building', 'chips' => [['gray', '#INQ-4412']], 'preview' => '“Helicopter landing pad clearance approved for Dec 18.”', 'filter' => 'inquiries'],
        ['id' => 'serendib', 'name' => 'Serendib Floral Artistry', 'role' => 'FLORALS & STAGE', 'time' => 'Oct 10', 'tone' => 'green', 'chips' => [['gray', '#WS-BK-8894']], 'preview' => '“Champagne gold silk fabrics and white lotus stems sourced.”', 'filter' => 'bookings'],
        ['id' => 'gamini', 'name' => 'Chef Gamini', 'role' => 'CINNAMON GRAND CATERING', 'time' => 'Oct 08', 'initials' => 'CG', 'chips' => [['gold', 'Quote Sent']], 'preview' => '“Low sodium and diabetic menu tasting scheduled.”', 'filter' => 'inquiries'],
    ];
    $thread = [
        ['me' => true, 'text' => 'Hi Kusal, we just received our updated Nekath Poruwa time from the temple astrologer. The auspicious Nekath is sharp at **09:24 AM** on Dec 18th. Will the second drone camera crew be in position by 08:45 AM for the Magul Bera arrival?', 'time' => '10:15 AM'],
        ['me' => false, 'text' => 'Good morning Claire! Wonderful news. Yes, absolutely. Our CAA licensed drone operator (Dinesh) and lead gimbal operator will be grounded on-site at the Grand Heritage Pavilion by **08:00 AM**.', 'time' => '10:28 AM'],
        ['me' => false, 'text' => 'I have mapped out the 4-phase camera positioning specifically for the Poruwa water blessing and ring exchange rituals. Please check the attached run-of-show timing breakdown.', 'time' => '10:35 AM', 'file' => ['Poruwa_Nekath_RunOfShow_v3.pdf', '2.4 MB', 'Production Approved']],
    ];
    $shots = ['08:45 AM — Magul Bera Procession Arrival', '09:24 AM — Auspicious Nekath Poruwa Step-up', '09:40 AM — Traditional Betel Leaf Offering', '11:30 AM — Misty Tea Plantation Couple Portrait'];
    $miles = [['done', 'Booking Advance & Date Reservation', 'LKR 100,000 • Released Oct 01'], ['half', 'Raw Footage & Dailies Delivery', 'LKR 150,000 • Due Dec 20, 2025'], ['open', 'Final 4K Highlight Reel Delivery', 'LKR 100,000 • Due Jan 15, 2026']];
    $fmt = fn ($t) => preg_replace('/\*\*(.+?)\*\*/', '<b class="underline decoration-1 underline-offset-2">$1</b>', e($t));
@endphp

<div class="mx-auto max-w-[1400px] space-y-5" id="chat-app">

    <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-end">
        <div>
            <p class="mb-1 inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink">Concierge &amp; Artisan Channel <span class="text-muted-2">•</span> <span class="inline-flex items-center gap-1 normal-case tracking-normal text-muted"><x-ws.icon name="shield-check" :size="11" class="text-[#2f7544]" /> Escrow Audited Communications</span></p>
            <h1 class="font-serif text-[28px] font-semibold leading-tight text-wine-dark sm:text-[32px]">Artisan Messages &amp; Real-time Dossier</h1>
        </div>
        <p class="flex flex-wrap gap-2"><span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5 text-[11px] font-medium"><span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> 5 Active Artisans</span><span class="inline-flex items-center gap-1.5 rounded-full bg-[#fdebc9] px-3 py-1.5 text-[11px] font-semibold text-[#7a5a14]">LKR 2.45M Under Escrow Protection</span></p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[320px_1fr] xl:grid-cols-[320px_1fr_300px]">

        {{-- Thread list --}}
        <x-ws.card class="p-4 lg:sticky lg:top-20">
            <label class="relative block"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="14" /></span><input id="thread-search" placeholder="Search artisans, messages, bookings..." class="h-10 w-full rounded-lg bg-field pl-9 pr-3 text-[11.5px] outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15"></label>
            <div class="mt-3 flex flex-wrap gap-1.5" id="thread-filters">
                <x-ws.pill :active="true" data-tf="all" class="!px-2.5 !py-1 !text-[10.5px]">All (5)</x-ws.pill><x-ws.pill data-tf="bookings" class="!px-2.5 !py-1 !text-[10.5px]">Active Bookings (3)</x-ws.pill><x-ws.pill data-tf="inquiries" class="!px-2.5 !py-1 !text-[10.5px]">Inquiries (2)</x-ws.pill><x-ws.pill data-tf="unread" class="!px-2.5 !py-1 !text-[10.5px]"><span class="mr-1 inline-block size-1.5 rounded-full bg-[#c43d4b]"></span>Unread (1)</x-ws.pill>
            </div>
            <ul class="mt-3 space-y-1.5" id="thread-list">
                @foreach ($threads as $i => $t)
                    <li><button type="button" data-thread="{{ $t['id'] }}" data-filter="{{ $t['filter'] }}" data-unread="{{ !empty($t['unread']) ? 1 : 0 }}" data-name="{{ $t['name'] }}" data-role="{{ $t['role'] }}"
                                class="relative flex w-full gap-3 rounded-xl px-3 py-3 text-left transition {{ $i === 0 ? 'bg-[#fff0ed] before:absolute before:inset-y-2 before:left-0 before:w-0.5 before:rounded-full before:bg-wine' : 'hover:bg-[#fbf3f1]' }}">
                        @if (isset($t['icon']))<span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#fdebc9] text-[#8a6410]"><x-ws.icon :name="$t['icon']" :size="17" /></span>
                        @else<x-ws.avatar :name="$t['initials'] ?? $t['name']" size="10" :tone="isset($t['initials']) ? 'gray' : 'rose'" :src="$t['photo'] ?? null" :online="$t['online'] ?? false" />@endif
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2"><b class="truncate text-[12.5px] text-ink">{{ $t['name'] }} @if (!empty($t['verified']))<x-ws.icon name="badge-check" :size="11" class="inline text-[#a77a1f]" />@endif</b><span class="shrink-0 text-[10px] {{ $i === 0 ? 'font-bold text-ink' : 'text-muted' }}">{{ $t['time'] }}</span></span>
                            <span class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[9px] font-semibold uppercase tracking-[.04em] text-muted">{{ $t['role'] }} @foreach ($t['chips'] as [$tone, $label])<x-ws.badge :tone="$tone" class="normal-case">{{ $label }}</x-ws.badge>@endforeach</span>
                            <span class="mt-1 block line-clamp-2 text-[11px] leading-snug {{ !empty($t['unread']) ? 'font-semibold text-ink' : 'text-muted' }}">{{ $t['preview'] }}</span>
                            @if (!empty($t['attach']))<span class="mt-1 flex items-center justify-between text-[10px] text-muted"><span class="inline-flex items-center gap-1"><x-ws.icon name="paperclip" :size="10" /> {{ $t['attach'] }}</span><x-ws.icon name="check-check" :size="12" class="text-wine" /></span>@endif
                            @if (!empty($t['foot']))<span class="mt-1 flex items-center justify-between text-[10px] text-muted">{{ $t['foot'] }} @if (!empty($t['unread']))<x-ws.badge tone="wine" class="normal-case">{{ $t['unread'] }} unread</x-ws.badge>@endif</span>@endif
                        </span></button></li>
                @endforeach
            </ul>
        </x-ws.card>

        {{-- Conversation --}}
        <x-ws.card class="flex min-h-[640px] flex-col overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-line/70 px-5 py-3">
                <div class="flex items-center gap-3"><x-ws.avatar name="Kusal Fernando" size="10" online src="images/vendors/kusal.jpg" />
                    <div><p class="flex flex-wrap items-center gap-2 text-[14px] font-bold text-ink"><span id="chat-name">Kusal Fernando</span> <x-ws.badge tone="gold" icon="badge-check" class="normal-case">Artisan Partner</x-ws.badge></p><p class="text-[10.5px] text-muted" id="chat-role">Executive Cinematographer • Golden Moments Photography</p></div></div>
                <div class="flex gap-1.5">@foreach (['phone', 'calendar', 'more-vertical'] as $ic)<button type="button" class="flex size-8 items-center justify-center rounded-lg bg-chip text-wine transition hover:bg-[#ecdcd9]"><x-ws.icon :name="$ic" :size="14" /></button>@endforeach</div>
            </div>
            <div class="mx-5 mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-[#fbf1ef] px-3 py-1.5 text-[10.5px] text-muted"><span class="inline-flex items-center gap-1.5"><x-ws.icon name="receipt" :size="11" /> <b class="text-wine">#WS-BK-8921</b> • Dec 18, 2025 • Nuwara Eliya • <b class="text-[#2f7544]">LKR 350,000 Escrow Locked</b></span><a href="{{ \Illuminate\Support\Facades\Route::has('workspace.bookings.invoices') ? route('workspace.bookings.invoices') : '#' }}" class="font-semibold text-wine-dark hover:underline">Dossier ↗</a></div>

            <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4" id="chat-scroll">
                <p class="mx-auto w-fit rounded-full bg-chip px-3 py-1 text-[10px] font-medium text-muted">Today, October 14, 2025</p>
                @foreach ($thread as $m)
                    <div class="flex flex-col {{ $m['me'] ? 'items-end' : 'items-start' }}">
                        <div class="flex max-w-[82%] items-end gap-2">
                            @unless ($m['me'])<x-ws.avatar name="Kusal Fernando" size="6" class="mb-5" />@endunless
                            <div>
                                <div class="rounded-2xl px-4 py-3 text-[12.5px] leading-relaxed {{ $m['me'] ? 'rounded-br-md bg-wine-dark text-white' : 'rounded-bl-md bg-[#fbf3f1] text-ink' }}">{!! $fmt($m['text']) !!}
                                    @isset($m['file'])
                                        <div class="mt-3 flex items-center gap-3 rounded-xl bg-white p-2.5 shadow-2xs"><span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-wine-dark text-white"><x-ws.icon name="file-text" :size="17" /></span><div class="min-w-0 flex-1"><p class="truncate text-[11.5px] font-bold text-ink">{{ $m['file'][0] }}</p><p class="text-[10px] text-muted">{{ $m['file'][1] }} • <span class="font-semibold text-[#8a6410]">{{ $m['file'][2] }}</span></p></div><button type="button" class="inline-flex items-center gap-1 rounded-md bg-chip px-2.5 py-1.5 text-[10.5px] font-medium text-ink"><x-ws.icon name="eye" :size="11" /> Preview</button><button type="button" class="flex size-7 items-center justify-center rounded-md bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="download" :size="12" /></button></div>
                                    @endisset
                                </div>
                                <p class="mt-1 text-[10px] text-muted {{ $m['me'] ? 'text-right' : '' }}">{{ $m['time'] }} @if ($m['me'])<x-ws.icon name="check-check" :size="12" class="inline text-wine" />@endif</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <form id="chat-form" class="border-t border-line/70 px-5 py-3">
                <div class="mb-2 flex items-center justify-between text-muted"><div class="flex gap-3"><x-ws.icon name="paperclip" :size="15" /><x-ws.icon name="clipboard-check" :size="15" /><x-ws.icon name="sun" :size="15" /><x-ws.icon name="smile" :size="15" /></div><span class="inline-flex items-center gap-1 text-[10px]"><x-ws.icon name="lock" :size="10" class="text-[#2f7544]" /> Encrypted Channel</span></div>
                <div class="flex gap-2"><input id="chat-input" autocomplete="off" placeholder="Type your message to Golden Moments Photography... (Escrow communication guidelines apply)" class="h-11 flex-1 rounded-lg bg-[#fbf3f1] px-4 text-[12px] outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15"><x-ws.btn variant="primary" type="submit" size="lg" iconRight="send">Send</x-ws.btn></div>
                <p class="mt-2 text-center text-[9.5px] text-muted">Messages are encrypted &amp; logged as part of your WeddingSphere Escrow Service Agreement.</p>
            </form>
        </x-ws.card>

        {{-- Dossier --}}
        <div class="space-y-4 lg:col-span-2 xl:col-span-1">
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between"><p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Artisan Dossier</p><x-ws.badge tone="green" class="normal-case">Verified Pro</x-ws.badge></div>
                <div class="mt-3 text-center"><x-ws.avatar name="Kusal Fernando" size="20" class="mx-auto ring-4 ring-[#f6e6e3]" src="images/vendors/kusal.jpg" /><p class="mt-2 font-serif text-[19px] font-semibold text-wine-dark">Kusal Fernando</p><p class="text-[10.5px] text-muted">Golden Moments Cinema, Colombo</p></div>
                <div class="mt-3 grid grid-cols-2 gap-2 text-center"><div class="rounded-lg bg-[#fbf3f1] p-2.5"><p class="font-serif text-[17px] font-semibold text-wine-dark">4.98★</p><p class="text-[9.5px] text-muted">64 Nuptials</p></div><div class="rounded-lg bg-[#fbf3f1] p-2.5"><p class="font-serif text-[17px] font-semibold text-wine-dark">100%</p><p class="text-[9.5px] text-muted">Poruwa Punctuality</p></div></div>
                <div class="mt-4 flex items-center justify-between text-[11px]"><b class="text-ink">Escrow Milestones</b><span class="font-semibold text-[#8a6410]">1 of 3 Released</span></div>
                <x-ws.progress :value="33" tone="green" class="mt-1.5" />
                <ul class="mt-3 space-y-2.5 text-[11px]">@foreach ($miles as [$st, $t, $d])<li class="flex gap-2.5"><span class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full {{ $st === 'done' ? 'bg-[#2f7544] text-white' : ($st === 'half' ? 'border-2 border-[#c08628]' : 'border-2 border-[#d9c8c4]') }}">@if ($st === 'done')<x-ws.icon name="check" :size="9" />@endif</span><span><b class="block text-ink {{ $st === 'open' ? 'text-muted' : '' }}">{{ $t }}</b><span class="text-[10px] text-muted">{{ $d }}</span></span></li>@endforeach</ul>
                <div class="mt-4 rounded-lg bg-[#fbf3f1] p-3"><p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Artisan Emergency Dispatch</p><div class="mt-1 flex items-center justify-between text-[12px] text-ink">+94 77 123 4502<a href="tel:+94771234502" class="flex size-7 items-center justify-center rounded-full bg-white text-wine shadow-2xs"><x-ws.icon name="phone" :size="13" /></a></div></div>
            </x-ws.card>
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between"><p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Key Shot Requests</p><x-ws.icon name="camera" :size="14" class="text-muted" /></div>
                <ul class="mt-3 space-y-2 text-[11px] text-ink">@foreach ($shots as $s)<li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-wine"></span>{{ $s }}</li>@endforeach</ul>
                <x-ws.btn variant="soft" class="mt-4 w-full" onclick="showToast('Opening couple shotlist editor…', 'info')">Edit Couple Shotlist</x-ws.btn>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const app = document.getElementById('chat-app');
    const list = app.querySelector('#thread-list');
    const scroll = document.getElementById('chat-scroll'); scroll.scrollTop = scroll.scrollHeight;

    // send a message (frontend only — append bubble)
    document.getElementById('chat-form').addEventListener('submit', (e) => {
        e.preventDefault();
        const input = document.getElementById('chat-input'); const text = input.value.trim(); if (!text) return;
        const wrap = document.createElement('div'); wrap.className = 'flex flex-col items-end';
        const bubble = document.createElement('div'); bubble.className = 'max-w-[82%] rounded-2xl rounded-br-md bg-wine-dark px-4 py-3 text-[12.5px] leading-relaxed text-white'; bubble.textContent = text;
        const meta = document.createElement('p'); meta.className = 'mt-1 text-right text-[10px] text-muted'; meta.textContent = new Date().toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
        const inner = document.createElement('div'); inner.append(bubble, meta); wrap.append(inner); scroll.append(wrap);
        input.value = ''; scroll.scrollTo({top: scroll.scrollHeight, behavior: 'smooth'});
    });

    // select a thread (header changes; messages are demo data for Kusal only)
    list.addEventListener('click', (e) => {
        const b = e.target.closest('[data-thread]'); if (!b) return;
        list.querySelectorAll('[data-thread]').forEach(x => x.classList.remove('bg-[#fff0ed]'));
        b.classList.add('bg-[#fff0ed]');
        document.getElementById('chat-name').textContent = b.dataset.name;
        document.getElementById('chat-role').textContent = b.dataset.role.charAt(0) + b.dataset.role.slice(1).toLowerCase();
    });

    // filters + search
    let filter = 'all', q = '';
    function apply() {
        list.querySelectorAll('[data-thread]').forEach(b => {
            const okFilter = filter === 'all' || (filter === 'unread' ? b.dataset.unread === '1' : b.dataset.filter === filter);
            const okQ = !q || b.textContent.toLowerCase().includes(q);
            b.parentElement.classList.toggle('hidden', !(okFilter && okQ));
        });
    }
    app.querySelectorAll('[data-tf]').forEach(p => p.addEventListener('click', () => {
        filter = p.dataset.tf;
        app.querySelectorAll('[data-tf]').forEach(x => { const on = x === p; x.classList.toggle('bg-wine-dark', on); x.classList.toggle('text-white', on); x.classList.toggle('bg-chip', !on); x.classList.toggle('text-[#4e3c42]', !on); });
        apply();
    }));
    document.getElementById('thread-search').addEventListener('input', (e) => { q = e.target.value.trim().toLowerCase(); apply(); });
})();
</script>
@endpush
