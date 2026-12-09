@extends('layouts.dashboard')

@section('title', 'Nuptial Alerts & Activity Center — WeddingSphere')
@section('nav', 'Overview')

@section('content')
@php
    // Frontend only: sample data
    $items = [
        ['cat' => 'bookings', 'tone' => 'gold', 'icon' => 'landmark', 'tag' => 'Escrow Milestone Released', 'ref' => '#WS-BK-8921', 'time' => '12 minutes ago • Automated Escrow Ledger', 'title' => 'Milestone 1 Payment Released for Golden Moments Photography', 'body' => '<b>LKR 100,000</b> has been securely disbursed from SafeHaven Escrow to Golden Moments Photography following verified Nekath schedule confirmation and ceremonial itinerary lock.', 'actions' => [['outline', 'receipt', 'View Tax Invoice'], ['gold', 'folder-open', 'Open Booking Dossier']], 'unread' => true],
        ['cat' => 'guests', 'tone' => 'red', 'icon' => 'mail', 'tag' => 'Urgent Delivery Failure', 'ref' => 'Action Required', 'time' => '45 minutes ago • Postmark SES Relay', 'title' => '550 Hard Bounce Detected for Eleanor & Charles Bennett', 'body' => 'Digital luxury invitation transmission rejected. Postmark SMTP diagnostic relay reported <code class="rounded bg-[#fde3e3] px-1.5 py-0.5 font-mono text-[10.5px] text-[#b3262f]">domain outlook.cm does not exist (typo suspected)</code>. Wedding ceremony table allocation at risk.', 'actions' => [['green', 'message', 'Dispatch via WhatsApp Cloud API'], ['outline', 'pen', 'Edit Guest Profile']], 'unread' => true, 'urgent' => true],
        ['cat' => 'messages', 'tone' => 'wine', 'icon' => 'paperclip', 'tag' => 'Artisan Telemetry', 'ref' => 'Kusal Fernando Cinematography', 'time' => '2 hours ago • Messaging Hub', 'title' => 'New Run-of-Show & CAA Drone Flight Clearance Attached', 'body' => 'Lead cinematographer Kusal Fernando shared <u class="decoration-wine">Poruwa_Nekath_RunOfShow_v3.pdf</u> with Civil Aviation Authority (CAA) aerial permit clearance for Colombo Galle Face green perimeter.', 'actions' => [['primary', 'message', 'Reply in Chat'], ['outline', 'eye', 'Preview Document (2.4 MB)']], 'unread' => true],
        ['cat' => 'system', 'tone' => 'green', 'icon' => 'circle-check', 'tag' => 'Verified Public Ledger', 'ref' => '★ 5.0 Rated', 'time' => 'Yesterday at 4:30 PM • Artisan Reviews', 'title' => 'Your Verified Review for Golden Moments Photography is Live', 'body' => 'Your review has been authenticated on the public WeddingSphere Artisan Directory. Golden Moments Photography earned the prestigious <i>Nekath Timing Fidelity &amp; Punctuality</i> merit badge.', 'actions' => [['outline', 'external-link', 'View Public Showcase Entry']], 'foot' => 'Archived in System'],
        ['cat' => 'guests', 'tone' => 'gold', 'icon' => 'users', 'tag' => 'RSVP Telemetry', 'ref' => 'Confirmed (2 Guests)', 'time' => 'Oct 14, 2025 • Public Guest Portal', 'title' => 'Hon. Justice Mohan & Swarna Ratnayake Confirmed Attendance', 'body' => 'Party of 2 confirmed for both the Traditional Poruwa Ritual &amp; Evening Ball. Table 01 (Presidential Heritage) locked. Dietary preferences: Pure Ceylon Vegetarian (No Crustaceans).', 'actions' => [['outline', 'users', 'View Seating Dossier & Place Card']], 'foot' => 'Dietary logged with Catering Lead'],
        ['cat' => 'bookings', 'tone' => 'gold', 'icon' => 'music', 'tag' => 'Booking Acceptance', 'ref' => 'Inquiry #WS-BK-8930', 'time' => 'Oct 12, 2025 • Booking Management', 'title' => 'Master Chinthaka accepted inquiry for Traditional Poruwa Magul Bera Troupe', 'body' => 'Royal Kandyan Magul Bera Troupe has committed 6 master drummers and 2 conch blowers for the auspicious Nekath window (09:42 AM). Standard service agreement prepared for signature and initial escrow lock.', 'actions' => [['gold-dark', 'gavel', 'Review Contract & Deposit Escrow']], 'foot' => 'SafeHaven Protection Included'],
    ];
    $bar = ['gold' => 'border-l-[#8a5a1d]', 'red' => 'border-l-[#c43d4b]', 'wine' => 'border-l-wine-dark', 'green' => 'border-l-transparent'];
    $iconBg = ['gold' => 'bg-[#fdebc9] text-[#8a6410]', 'red' => 'bg-[#fde0e0] text-[#c43d4b]', 'wine' => 'bg-[#f6e3e0] text-wine', 'green' => 'bg-[#e0efe2] text-[#2f7544]'];
    $tagTone = ['gold' => 'gold', 'red' => 'red', 'wine' => 'wine', 'green' => 'green'];
    $channels = [['mail', 'Email Digest', 'Daily summary at 08:00 AM (Colombo UTC+5:30)', true], ['message', 'WhatsApp Cloud Alerts', 'Urgent Escrow release & RSVP bounce failures', true], ['bell', 'In-App Push Telemetry', 'Instant browser banners and acoustic bell', true]];
    $rules = [['Escrow & Payment Milestones', 'Instant'], ['Artisan Inquiries & Messages', 'Instant'], ['Guest RSVPs & Dietary Flags', 'Daily Digest'], ['Review Reminders & Checklist', 'Weekly']];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="notif-app">

    <div class="space-y-2">
        <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">Bride &amp; Groom Workspace <x-ws.icon name="chevron-right" :size="9" /> <b class="text-wine">Notifications &amp; Activity Center</b></p>
        <x-ws.page-header eyebrow="Telemetry & Telefax Stream • Live" :live="true" title="Nuptial Alerts & Activity Center" subtitle="Real-time updates on verified artisan bookings, escrow releases, digital RSVP telemetry, and ceremonial milestones for Claire & Julian.">
            <x-ws.btn id="mark-all" icon="check-check">Mark All as Read</x-ws.btn>
            <x-ws.btn variant="gold" icon="sliders" onclick="document.getElementById('channels').scrollIntoView({behavior:'smooth'})">Configure Preferences</x-ws.btn>
            <x-ws.btn variant="primary" icon="list-filter" iconRight="chevron-down">Priority: All</x-ws.btn>
        </x-ws.page-header>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ws.stat-card label="Critical Queue" value="03" icon="bell" iconTone="red" sub="Requires Action" subTone="red" :progress="60" progressTone="red"><p class="mt-1.5 text-[10px] text-muted">3 of 5 pending</p></x-ws.stat-card>
        <x-ws.stat-card label="SafeHaven Escrow" value="100%" valueTone="gold" icon="shield-check" iconTone="gold" sub="LKR 2.45M Tracked" subTone="green"><p class="mt-1 inline-flex items-center gap-1 text-[10px] text-muted"><x-ws.icon name="circle-check" :size="10" class="text-[#2f7544]" /> Zero release disputes • 6 milestones active</p></x-ws.stat-card>
        <x-ws.stat-card label="RSVP Telemetry" value="194" valueTone="ink" icon="mail" iconTone="gray" sub="4 Bounce Flags" subTone="gold"><p class="mt-1 inline-flex items-center gap-1 text-[10px] text-muted"><x-ws.icon name="triangle-alert" :size="10" class="text-[#c47a14]" /> 89.4% RSVP response rate reached</p></x-ws.stat-card>
        <x-ws.stat-card label="Next Ceremonial Gate" value="48h" valueTone="ink" icon="plane" iconTone="gold" sub="Drone Clearance" subTone="gold"><p class="mt-1 inline-flex items-center gap-1 text-[10px] text-muted"><x-ws.icon name="circle-check" :size="10" class="text-[#2f7544]" /> CAA Airspace Permit filed via Kusal F.</p></x-ws.stat-card>
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_340px]">
        {{-- Feed --}}
        <div class="space-y-4">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div class="flex flex-wrap gap-2" id="notif-tabs">
                    <x-ws.pill :active="true" data-nt="all">All Notifications (18)</x-ws.pill><x-ws.pill data-nt="bookings">Bookings &amp; Escrow (6)</x-ws.pill><x-ws.pill data-nt="guests">Guest RSVPs &amp; Invites (5)</x-ws.pill><x-ws.pill data-nt="messages">Artisan Messages (4)</x-ws.pill><x-ws.pill data-nt="system">System &amp; Reviews (3)</x-ws.pill>
                </div>
                <span class="flex shrink-0 items-center gap-2 text-[11px] text-muted">Show Unread Only <x-pf-toggle label="Show unread only" /></span>
            </div>

            <div class="space-y-3" id="notif-feed">
                @foreach ($items as $n)
                    <article data-cat="{{ $n['cat'] }}" data-unread="{{ !empty($n['unread']) ? 1 : 0 }}" class="rounded-xl border border-line/70 border-l-4 bg-white p-4 shadow-2xs transition hover:shadow-sm {{ $bar[$n['tone']] }} {{ !empty($n['urgent']) ? 'bg-[#fffafa]' : '' }}">
                        <div class="flex gap-3.5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $iconBg[$n['tone']] }}"><x-ws.icon :name="$n['icon']" :size="18" /></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="flex flex-wrap items-center gap-2"><x-ws.badge :tone="$tagTone[$n['tone']]" class="normal-case">{{ $n['tag'] }}</x-ws.badge><span class="inline-flex items-center gap-1 text-[10.5px] font-medium {{ !empty($n['urgent']) ? 'text-[#c43d4b]' : 'text-muted' }}">@if (!empty($n['unread']))<span class="size-1.5 rounded-full bg-current" data-dot></span>@endif {{ $n['ref'] }}</span></p>
                                    <span class="text-[10.5px] text-muted">{{ $n['time'] }}</span>
                                </div>
                                <h3 class="mt-1.5 text-[14.5px] font-bold {{ !empty($n['urgent']) ? 'text-[#c43d4b]' : 'text-ink' }}">{{ $n['title'] }}</h3>
                                <p class="mt-1 text-[12px] leading-relaxed text-muted">{!! $n['body'] !!}</p>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($n['actions'] as [$v, $ic, $label])
                                            @php $cls = ['outline' => 'bg-chip text-[#4e3c42] hover:bg-[#ecdcd9]', 'gold' => 'bg-[#fdebc9] text-[#7a5a14] hover:bg-[#fbe0ab]', 'green' => 'bg-[#2f7544] text-white hover:bg-[#276339]', 'primary' => 'bg-wine-dark text-white hover:bg-wine-hover', 'gold-dark' => 'bg-[#8a5a1d] text-white hover:bg-[#744a16]'][$v]; @endphp
                                            <button type="button" onclick="showToast('{{ addslashes($label) }}…', 'info')" class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-[11px] font-semibold transition {{ $cls }}"><x-ws.icon :name="$ic" :size="12" />{{ $label }}</button>
                                        @endforeach
                                    </div>
                                    @if (!empty($n['foot']))<span class="inline-flex items-center gap-1 text-[10.5px] text-muted"><x-ws.icon name="shield-check" :size="11" /> {{ $n['foot'] }}</span>
                                    @else<button type="button" data-dismiss class="inline-flex items-center gap-1 text-[10.5px] text-muted hover:text-wine"><x-ws.icon name="check" :size="11" /> Dismiss as Read</button>@endif
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
                <p id="notif-empty" class="hidden rounded-xl border border-dashed border-line bg-white py-10 text-center text-[12px] text-muted">You’re all caught up — nothing to show here.</p>
            </div>
        </div>

        {{-- Side column --}}
        <div class="space-y-4" id="channels">
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between"><h2 class="inline-flex items-center gap-2 font-serif text-[18px] font-semibold text-wine-dark"><x-ws.icon name="sliders" :size="16" /> Dispatch Channels</h2><x-ws.badge tone="green" class="normal-case">Active</x-ws.badge></div>
                <p class="mt-1 text-[11px] text-muted">Configure how you and Julian receive high-frequency operational alerts across devices.</p>
                <div class="mt-4 space-y-2.5">
                    @foreach ($channels as [$ic, $t, $d, $on])
                        <div class="flex items-center gap-3 rounded-xl bg-[#fbf3f1] px-3.5 py-3"><x-ws.icon :name="$ic" :size="16" class="shrink-0 text-wine" /><div class="min-w-0 flex-1"><p class="text-[12px] font-bold text-ink">{{ $t }}</p><p class="text-[10px] text-muted">{{ $d }}</p></div><x-pf-toggle :label="$t" :checked="$on" /></div>
                    @endforeach
                </div>
                <p class="mt-4 text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Category Delivery Rules</p>
                <ul class="mt-2 space-y-1.5 text-[11.5px]">@foreach ($rules as [$l, $v])<li class="flex items-center justify-between"><span class="inline-flex items-center gap-2 text-ink"><span class="size-1.5 rounded-full bg-[#c08628]"></span>{{ $l }}</span><b class="text-ink">{{ $v }}</b></li>@endforeach</ul>
                <x-ws.btn variant="primary" icon="circle-check" class="mt-4 h-11 w-full" onclick="showToast('Notification preferences saved')">Save Preferences</x-ws.btn>
            </x-ws.card>

            <x-ws.card class="overflow-hidden">
                <div class="flex items-center justify-between px-5 pt-4"><p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Artisan Inspection</p><x-ws.badge tone="green" class="normal-case">Audited</x-ws.badge></div>
                <div class="relative mx-5 mt-3 flex h-36 items-end overflow-hidden rounded-xl bg-gradient-to-br from-[#8a6a4a] to-[#3d2a1c] p-3"><x-bg-image src="images/vendors/poruwa-setup.jpg" overlay="bg-gradient-to-t from-black/70 to-transparent" /><div class="relative z-10 text-white"><p class="text-[9px] uppercase tracking-[.06em] text-white/70">Ceremonial Rigging Gate</p><p class="font-serif text-[17px] font-semibold">Nekath Poruwa Setup</p></div></div>
                <dl class="space-y-1.5 px-5 py-4 text-[11px]"><div class="flex justify-between"><dt class="text-muted">Master Artisan:</dt><dd class="font-semibold text-ink">Chinthaka Kandyan Ensemble</dd></div><div class="flex justify-between"><dt class="text-muted">Safety Inspection:</dt><dd class="inline-flex items-center gap-1 font-semibold text-[#2f7544]"><x-ws.icon name="circle-check" :size="11" /> Passed (Oct 15)</dd></div></dl>
            </x-ws.card>

            <div class="rounded-xl bg-[#f3e7e4] p-5">
                <p class="inline-flex items-center gap-2 text-[12.5px] font-bold text-wine-dark"><x-ws.icon name="shield" :size="14" /> SafeHaven Escrow Guarantee</p>
                <p class="mt-1 text-[10.5px] leading-relaxed text-muted">All payment disbursements are double-authenticated via biometric sign-off and ceremonial nekath logbook validation before release to artisan bank accounts.</p>
                <p class="mt-3 flex justify-between border-t border-line pt-2 text-[10px]"><span class="text-muted">Encryption Standard</span><b class="font-mono text-ink">AES-256 GCM • SLA 99.99%</b></p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const feed = document.getElementById('notif-feed'), empty = document.getElementById('notif-empty');
    let cat = 'all', unreadOnly = false;
    const cards = () => [...feed.querySelectorAll('article')];
    function apply() {
        let visible = 0;
        cards().forEach(a => { const show = (cat === 'all' || a.dataset.cat === cat) && (!unreadOnly || a.dataset.unread === '1') && !a.dataset.gone; a.classList.toggle('hidden', !show); if (show) visible++; });
        empty.classList.toggle('hidden', visible > 0);
    }
    document.querySelectorAll('[data-nt]').forEach(p => p.addEventListener('click', () => {
        cat = p.dataset.nt;
        document.querySelectorAll('[data-nt]').forEach(x => { const on = x === p; x.classList.toggle('bg-wine-dark', on); x.classList.toggle('text-white', on); x.classList.toggle('bg-chip', !on); x.classList.toggle('text-[#4e3c42]', !on); });
        apply();
    }));
    document.querySelector('#notif-app input[type=checkbox]').addEventListener('change', (e) => { unreadOnly = e.target.checked; apply(); });

    function read(a) { a.dataset.unread = '0'; a.querySelector('[data-dot]')?.remove(); }
    feed.addEventListener('click', (e) => { const d = e.target.closest('[data-dismiss]'); if (!d) return; const a = d.closest('article'); read(a); d.outerHTML = '<span class="text-[10.5px] text-[#2f7544]">✓ Read</span>'; apply(); });
    document.getElementById('mark-all').addEventListener('click', () => { cards().forEach(read); document.querySelectorAll('[data-dismiss]').forEach(d => d.outerHTML = '<span class="text-[10.5px] text-[#2f7544]">✓ Read</span>'); apply(); showToast('All notifications marked as read'); });
})();
</script>
@endpush
