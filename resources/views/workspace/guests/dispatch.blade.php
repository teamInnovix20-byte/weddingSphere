@extends('layouts.dashboard')

@section('title', 'Invitation Dispatch & Delivery Monitor — WeddingSphere')
@section('nav', 'Guest Management')

@section('content')
@php
    // Frontend only: sample data
    $rows = [
        ['name' => 'Lord & Lady Kensington', 'tag' => ['gold', 'VIP Party'], 'sub' => 'Party of 2 • Claire’s Family', 'email' => 'alistair@kensington-estates.com', 'phone' => 'WhatsApp Verified (+44 7911 123456)', 'phone_ok' => true, 'time' => 'Oct 14, 2025 • 09:32 AM', 'relay' => 'AWS SES ap-south-1 (Mumbai Relay)', 'smtp' => 'delivered', 'msg' => 'msg-8841@weddingsphere.lk • 1.1s latency', 'opened' => 'Opened 4x', 'rsvp' => ['green', 'Attending (2)', 'circle-check'], 'cat' => 'opened', 'tone' => 'rose'],
        ['name' => 'Eleanor & Charles Bennett', 'sub' => 'Party of 2 • Groom’s Family', 'email' => 'c.bennett@outlook.cm', 'email_bad' => true, 'phone' => '+1 (415) 882-9912 (Available)', 'time' => 'Oct 14, 2025 • 09:31 AM', 'relay' => 'Postmark SMTP Relay US-East', 'smtp' => 'hard', 'msg' => 'DNS MX failure: Domain outlook.cm does not exist', 'rsvp' => ['gray', 'Awaiting Delivery', 'clock'], 'cat' => 'bounced', 'action' => 'WhatsApp', 'tone' => 'gold'],
        ['name' => 'Sophia De Silva', 'tag' => ['gold', 'Bridesmaid'], 'sub' => 'Party of 1 • Bridal Party', 'email' => 'sophia.desilva@colombodesign.lk', 'phone' => '+94 77 982 1100', 'time' => 'Oct 14, 2025 • 09:30 AM', 'relay' => 'AWS SES ap-south-1', 'smtp' => 'delivered', 'msg' => 'msg-7721@weddingsphere.lk • 0.9s latency', 'opened' => 'Opened 1x', 'rsvp' => ['green', 'Attending (1)', 'circle-check'], 'cat' => 'opened', 'tone' => 'rose'],
        ['name' => 'Dr. Marcus & Priya Kapoor', 'sub' => 'Party of 2 • Julian’s Colleague', 'email' => 'm.kapoor@st-marys-trust.nhs.uk', 'phone' => '+44 7700 900821', 'time' => 'Oct 14, 2025 • 09:29 AM', 'relay' => 'Postmark SMTP Relay EU-West', 'smtp' => 'soft', 'msg' => '451 4.7.1 Try again later; Greylisting active at NHS firewall', 'rsvp' => ['gray', 'Due in 18 days', 'clock'], 'cat' => 'bounced', 'action' => 'Fallback', 'warn' => true, 'tone' => 'gold'],
        ['name' => 'Henrik & Vivienne Lindqvist', 'sub' => 'Party of 2 • Julian’s University Friend', 'email' => 'henrik@lindqvist-arkitektur.se', 'phone' => 'Stockholm, Sweden', 'time' => 'Oct 14, 2025 • 09:28 AM', 'relay' => 'Postmark SMTP EU-North', 'smtp' => 'delivered', 'msg' => 'msg-6612@weddingsphere.lk • 1.4s latency', 'rsvp' => ['gray', 'Due in 18 days', 'clock'], 'cat' => 'delivered', 'tone' => 'gray'],
        ['name' => 'Beatrice Fontenot', 'sub' => 'Party of 1 • Claire’s Paris Colleague', 'email' => 'b.fontenot@atelier-lumiere.fr', 'phone' => '+33 6 12 34 58 78', 'time' => 'Oct 14, 2025 • 09:27 AM', 'relay' => 'AWS SES eu-central-1 (Frankfurt)', 'smtp' => 'delivered', 'msg' => 'msg-5510@weddingsphere.lk • 1.3s latency', 'opened' => 'Opened 3x', 'rsvp' => ['red', 'Regrets (0)', 'circle-alert'], 'cat' => 'opened', 'tone' => 'green'],
        ['name' => 'Mateo & Gabriela Rossi', 'sub' => 'Party of 2 • Julian’s Family', 'email' => 'mateo.rossi@rossi-studio.it', 'email_muted' => true, 'phone' => 'Address verified via Maid of Honor', 'time' => 'Unsent Draft', 'relay' => 'Queued for Batch #4', 'smtp' => 'draft', 'rsvp' => ['gray', 'Not Sent', null], 'cat' => 'drafts', 'action' => 'Send Now', 'tone' => 'rose'],
    ];
    $stats = [
        ['Total Dispatched', '138', '/ 140 Queued', '98.6%', 'capacity launched', 'green', 98.6, 'wine', 'mail-plus', 'rose'],
        ['Delivered (250 OK)', '134', 'In-box arrived', '97.1%', 'deliverability rate', 'green', 97.1, 'green', 'mail', 'green'],
        ['Opened & Read', '118', 'Unique opens', '88.1%', 'engagement (avg 3.2x)', 'green', 88.1, 'gold', 'eye', 'gray'],
        ['Bounced / Failed', '4', 'Need action', '2 Hard MX', '• 2 Soft Quarantined', 'red', 3, 'red', 'circle-alert', 'red'],
        ['RSVP Form Submits', '108', 'Responded', '91.5%', 'form completion', 'green', 91.5, 'wine', 'user-check', 'gray'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="dispatch-app">

    <div>
        <p class="mb-2 flex flex-wrap items-center gap-2"><x-ws.badge tone="gold" class="normal-case">Live Relay Telemetry</x-ws.badge><span class="inline-flex items-center gap-1.5 text-[10.5px] text-muted"><span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> SMTP Engine Synchronized: AWS SES ap-south-1 &amp; Postmark Dual-Homed</span></p>
        <x-ws.page-header title="Invitation Dispatch & Real-Time Delivery Monitor" subtitle="Track AWS SES &amp; Postmark SMTP delivery receipts, open telemetry, bounce diagnostics, and dispatch reminders for Claire &amp; Julian’s wedding.">
            <x-ws.btn icon="download" onclick="showToast('Exporting telemetry CSV…', 'info')">Export Telemetry CSV</x-ws.btn>
            <x-ws.btn variant="primary" icon="send" onclick="showToast('Dispatching 20 batch reminders…')">Dispatch Batch Reminders (20)</x-ws.btn>
        </x-ws.page-header>
    </div>

    {{-- KPI --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($stats as [$l, $v, $suf, $s1, $s2, $tone, $p, $pt, $ic, $it])
            <x-ws.stat-card :label="$l" :value="$v" :suffix="$suf" :icon="$ic" :iconTone="$it" :progress="$p" :progressTone="$pt" valueTone="{{ $pt === 'red' ? 'red' : 'wine' }}">
                <p class="mt-1.5 text-[10.5px]"><b class="{{ $tone === 'red' ? 'text-[#c43d4b]' : 'text-[#2f7544]' }}">{{ $s1 }}</b> <span class="text-muted">{{ $s2 }}</span></p>
            </x-ws.stat-card>
        @endforeach
    </div>

    {{-- Gateway + failed queue --}}
    <div class="grid gap-5 lg:grid-cols-2">
        <x-ws.card class="p-5">
            <div class="flex items-start justify-between gap-3"><div class="flex gap-3"><span class="flex size-9 items-center justify-center rounded-lg bg-chip text-muted"><x-ws.icon name="server" :size="16" /></span><div><h2 class="font-serif text-[17px] font-semibold text-wine-dark">Relay Gateway &amp; Reputation</h2><p class="text-[10.5px] text-muted">Dual-homed AWS SES &amp; Postmark SMTP clusters</p></div></div><x-ws.badge tone="green" class="normal-case">99.4% Sender Score</x-ws.badge></div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg bg-[#fbf3f1] p-3"><p class="flex items-center justify-between text-[9px] font-bold uppercase tracking-[.08em] text-muted">TLS Cipher <x-ws.icon name="circle-check" :size="12" class="text-[#2f7544]" /></p><p class="mt-1 text-[13px] font-bold text-ink">TLS 1.3 ChaCha20</p><p class="text-[10px] text-muted">Enforced on all inbound/outbound</p></div>
                <div class="rounded-lg bg-[#fbf3f1] p-3"><p class="flex items-center justify-between text-[9px] font-bold uppercase tracking-[.08em] text-muted">DKIM &amp; SPF <x-ws.icon name="circle-check" :size="12" class="text-[#2f7544]" /></p><p class="mt-1 text-[13px] font-bold text-ink">Valid 2048-bit</p><p class="text-[10px] text-muted">d=weddingsphere.lk pass</p></div>
            </div>
            <div class="mt-3 flex items-center justify-between rounded-lg bg-[#fbf3f1] px-3 py-2.5 text-[11px]"><span class="inline-flex items-center gap-2 text-muted"><x-ws.icon name="timer" :size="13" /> Average Handshake &amp; In-Box Latency:</span><b class="font-serif text-[16px] text-wine-dark">1.18s</b></div>
        </x-ws.card>

        <x-ws.card class="p-5">
            <div class="flex items-start justify-between gap-3"><div class="flex gap-3"><span class="flex size-9 items-center justify-center rounded-lg bg-[#fde0e0] text-[#c43d4b]"><x-ws.icon name="share" :size="16" /></span><div><h2 class="font-serif text-[17px] font-semibold text-wine-dark">Failed Delivery Resolution Queue</h2><p class="text-[10.5px] text-muted">4 invitations require alternate address or immediate WhatsApp fallback</p></div></div><x-ws.badge tone="red" class="normal-case">Action Required</x-ws.badge></div>
            <div class="mt-4 space-y-2.5">
                <div class="flex items-center gap-3 rounded-xl bg-[#fff1ef] px-3 py-2.5"><x-ws.avatar name="Eleanor Bennett" size="9" tone="rose" /><div class="min-w-0 flex-1"><p class="flex flex-wrap items-center gap-2 text-[12.5px] font-bold text-ink">Eleanor &amp; Charles Bennett <x-ws.badge tone="red" class="normal-case">550 Hard Bounce</x-ws.badge></p><p class="text-[10.5px] text-[#c43d4b]">Typo detected: c.bennett@outlook.cm (outlook.com recommended)</p></div><x-ws.btn size="sm" icon="message" onclick="showToast('Sending via WhatsApp Cloud API…')">WhatsApp Cloud API</x-ws.btn></div>
                <div class="flex items-center gap-3 rounded-xl bg-[#fff6e6] px-3 py-2.5"><x-ws.avatar name="Marcus Kapoor" size="9" tone="gold" /><div class="min-w-0 flex-1"><p class="flex flex-wrap items-center gap-2 text-[12.5px] font-bold text-ink">Dr. Marcus &amp; Priya Kapoor <x-ws.badge tone="gold" class="normal-case">Spam Quarantine</x-ws.badge></p><p class="text-[10.5px] text-[#8a6410]">Corporate filter greylisted hospital relay (NHS.uk)</p></div><x-ws.btn size="sm" icon="message" onclick="showToast('Sending via WhatsApp Cloud API…')">WhatsApp Cloud API</x-ws.btn></div>
            </div>
            <p class="mt-3 flex items-center justify-between text-[10.5px] text-muted">2 other bounce exceptions queued for retry <a href="#" class="font-semibold text-wine-dark hover:underline">Open diagnostic batch workbench →</a></p>
        </x-ws.card>
    </div>

    {{-- Records --}}
    <x-ws.card class="overflow-hidden">
        <div class="space-y-3 p-5">
            <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
                <div class="flex flex-wrap gap-2" id="dispatch-tabs">
                    <x-ws.pill :active="true" data-dt="all">All (138)</x-ws.pill><x-ws.pill data-dt="delivered">Confirmed Delivered (134)</x-ws.pill><x-ws.pill data-dt="opened">Opened (118)</x-ws.pill><x-ws.pill data-dt="bounced">Bounced / Failed (4)</x-ws.pill><x-ws.pill data-dt="drafts">Unsent Drafts (2)</x-ws.pill>
                </div>
                <label class="relative lg:w-72"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="13" /></span><input id="dispatch-search" placeholder="Search by guest name, email, or message ID..." class="h-9 w-full rounded-lg border border-line bg-white pl-8 pr-3 text-[11.5px] outline-none placeholder:text-muted-2 focus:border-wine/40"></label>
            </div>
            <div class="flex flex-col justify-between gap-2 text-[10.5px] text-muted sm:flex-row"><span>Showing real-time records sorted by latest SMTP relay confirmation</span>
                <span class="flex flex-wrap gap-4">@foreach ([['Delivered', '#2f7544'], ['Opened', '#8a5a1d'], ['Greylisted', '#d9a030'], ['Hard Bounce', '#c43d4b']] as [$n, $c])<span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full" style="background: {{ $c }}"></span>{{ $n }}</span>@endforeach</span></div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1080px] text-left text-[11.5px]">
                <thead class="bg-[#fbf1ef] text-[9px] font-bold uppercase tracking-[.08em] text-muted"><tr><th class="px-5 py-3">Guest / Household Party</th><th class="px-3 py-3">Delivery Channel &amp; Address</th><th class="px-3 py-3">Relay Timestamp</th><th class="px-3 py-3">SMTP Telemetry &amp; Status</th><th class="px-3 py-3">RSVP State</th><th class="px-5 py-3 text-right">Diagnostic Actions</th></tr></thead>
                <tbody id="dispatch-body" class="divide-y divide-line/60">
                    @foreach ($rows as $r)
                        <tr data-cat="{{ $r['cat'] }}" data-delivered="{{ $r['smtp'] === 'delivered' ? 1 : 0 }}" class="align-top transition hover:bg-[#fff8f6] {{ !empty($r['warn']) ? 'bg-[#fffaf0]' : '' }}">
                            <td class="px-5 py-4"><div class="flex gap-3"><x-ws.avatar :name="$r['name']" size="9" :tone="$r['tone']" /><div><p class="flex flex-wrap items-center gap-1.5 text-[13px] font-bold leading-snug text-ink">{{ $r['name'] }} @isset($r['tag'])<x-ws.badge :tone="$r['tag'][0]" class="normal-case">{{ $r['tag'][1] }}</x-ws.badge>@endisset</p><p class="text-[10px] text-muted">{{ $r['sub'] }}</p></div></div></td>
                            <td class="px-3 py-4"><p class="flex items-center gap-1.5 {{ !empty($r['email_bad']) ? 'text-[#c43d4b] line-through' : (!empty($r['email_muted']) ? 'text-muted' : 'font-medium text-ink') }}"><x-ws.icon name="mail" :size="12" />{{ $r['email'] }}</p><p class="mt-0.5 flex items-center gap-1.5 text-[10.5px] {{ !empty($r['phone_ok']) ? 'text-[#2f7544]' : 'text-muted' }}"><x-ws.icon :name="!empty($r['phone_ok']) ? 'message' : 'phone'" :size="11" />{{ $r['phone'] }}</p></td>
                            <td class="px-3 py-4 text-[10.5px] {{ $r['smtp'] === 'draft' ? 'text-muted' : 'text-ink' }}"><b class="block">{{ $r['time'] }}</b><span class="text-muted">{{ $r['relay'] }}</span></td>
                            <td class="px-3 py-4">
                                @switch($r['smtp'])
                                    @case('delivered')<p class="flex flex-wrap gap-1.5"><x-ws.badge tone="green" icon="check" class="normal-case">Delivered (250 OK)</x-ws.badge>@isset($r['opened'])<x-ws.badge tone="gold" icon="eye" class="normal-case">{{ $r['opened'] }}</x-ws.badge>@endisset</p><p class="mt-1 font-mono text-[9.5px] text-muted">{{ $r['msg'] }}</p>@break
                                    @case('hard')<x-ws.badge tone="red" icon="circle-alert" class="normal-case">550 Hard Bounce</x-ws.badge><p class="mt-1 text-[10px] font-medium text-[#c43d4b]">{{ $r['msg'] }}</p>@break
                                    @case('soft')<x-ws.badge tone="gold" icon="hourglass" class="normal-case">Soft Bounce (Greylisted)</x-ws.badge><p class="mt-1 text-[10px] font-medium text-[#c47a14]">{{ $r['msg'] }}</p>@break
                                    @default<x-ws.badge tone="gray" icon="pen" class="normal-case">Draft Queued</x-ws.badge>
                                @endswitch
                            </td>
                            <td class="px-3 py-4"><x-ws.badge :tone="$r['rsvp'][0]" :icon="$r['rsvp'][2]" class="normal-case">{{ $r['rsvp'][1] }}</x-ws.badge></td>
                            <td class="px-5 py-4 text-right">
                                <span class="inline-flex items-center gap-1.5 text-muted">
                                    @if (isset($r['action']) && $r['action'] === 'Send Now')<button type="button" onclick="showToast('Invitation sent to {{ addslashes($r['name']) }}')" class="rounded-md bg-wine-dark px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-wine-hover">Send Now</button>
                                    @elseif (isset($r['action']))<button type="button" onclick="showToast('{{ $r['action'] }} resend queued')" class="inline-flex items-center gap-1 rounded-md bg-chip px-2.5 py-1.5 text-[10.5px] font-semibold text-ink hover:bg-[#ecdcd9]"><x-ws.icon name="message" :size="11" />{{ $r['action'] }}</button><button type="button" class="rounded-md p-1.5 hover:bg-chip hover:text-wine"><x-ws.icon name="pen" :size="13" /></button>
                                    @else<button type="button" class="rounded-md p-1.5 hover:bg-chip hover:text-wine" title="Delivery log"><x-ws.icon name="terminal" :size="13" /></button><button type="button" class="rounded-md p-1.5 hover:bg-chip hover:text-wine" title="Message"><x-ws.icon name="message" :size="13" /></button><button type="button" class="rounded-md p-1.5 hover:bg-chip hover:text-wine"><x-ws.icon name="more-vertical" :size="13" /></button>@endif
                                </span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex flex-col items-center justify-between gap-3 bg-[#fbf1ef] px-5 py-3 text-[10.5px] text-muted sm:flex-row"><span>Displaying 1–6 of 138 dispatched invitations <span class="mx-1">•</span> Server Time: UTC +05:30 (Sri Lanka Standard Time)</span><x-ws.pagination :pages="3" /></div>
    </x-ws.card>

    <x-ws.card class="flex flex-col items-start justify-between gap-4 bg-[#fbf1ef] p-5 sm:flex-row sm:items-center">
        <div class="flex gap-4"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="mail" :size="18" /></span><div><h3 class="font-serif text-[17px] font-semibold text-wine-dark">Automated Chaser Cadence Active</h3><p class="max-w-2xl text-[11.5px] leading-relaxed text-muted">A gentle reminder is configured to dispatch via Postmark SMTP in 4 days (Oct 18) strictly to guests who have not opened or finalized their dietary selections.</p></div></div>
        <x-ws.btn icon="settings" onclick="showToast('Opening chaser sequence…', 'info')">Configure Chaser Sequence</x-ws.btn>
    </x-ws.card>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const rows = () => [...document.querySelectorAll('#dispatch-body tr')];
    let tab = 'all', q = '';
    function apply() {
        rows().forEach(r => {
            const t = tab === 'all' || (tab === 'delivered' ? r.dataset.delivered === '1' : r.dataset.cat === tab);
            r.classList.toggle('hidden', !(t && (!q || r.textContent.toLowerCase().includes(q))));
        });
    }
    document.querySelectorAll('[data-dt]').forEach(p => p.addEventListener('click', () => {
        tab = p.dataset.dt;
        document.querySelectorAll('[data-dt]').forEach(x => { const on = x === p; x.classList.toggle('bg-wine-dark', on); x.classList.toggle('text-white', on); x.classList.toggle('bg-chip', !on); x.classList.toggle('text-[#4e3c42]', !on); });
        apply();
    }));
    document.getElementById('dispatch-search').addEventListener('input', (e) => { q = e.target.value.trim().toLowerCase(); apply(); });
})();
</script>
@endpush
