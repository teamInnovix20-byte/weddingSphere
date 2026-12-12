@extends('layouts.dashboard')

@section('title', 'Invitation Dispatch & Delivery Monitor — WeddingSphere')
@section('nav', 'Guest Management')

@section('content')
@php
    $dispatched = $stats['dispatched'];
    $deliverability = $stats['deliverability'];
    $openedPct = $dispatched > 0 ? round(($stats['opened'] / $dispatched) * 100, 1) : 0.0;
    $bouncePct = $dispatched > 0 ? round(($stats['bounced'] / $dispatched) * 100, 1) : 0.0;
    $responded = $stats['attending'] + $stats['declined'];
    $respondedPct = $stats['guests_total'] > 0 ? round(($responded / $stats['guests_total']) * 100, 1) : 0.0;

    $cards = [
        ['Total Dispatched', $dispatched, '/ '.$stats['parties_total'].' Households', $deliverability.'%', 'of the guest list launched', 'green', $deliverability, 'wine', 'mail-plus', 'rose'],
        ['Delivered (250 OK)', $stats['delivered'], 'In-box arrived', $deliverability.'%', 'deliverability rate', 'green', $deliverability, 'green', 'mail', 'green'],
        ['Opened & Read', $stats['opened'], 'Unique opens', $openedPct.'%', 'engagement rate', 'green', $openedPct, 'gold', 'eye', 'gray'],
        ['Bounced / Failed', $stats['bounced'], 'Need action', $bouncePct.'%', 'bounce rate', 'red', $bouncePct, 'red', 'circle-alert', 'red'],
        ['RSVP Form Submits', $responded, 'Responded', $respondedPct.'%', 'guest form completion', 'green', $respondedPct, 'wine', 'user-check', 'gray'],
    ];

    $bouncedParties = $parties->getCollection()->where('dispatch_status', 'bounced')->take(2);
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="dispatch-app">

    @if (session('status'))
        <div class="rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-3 text-[12px] font-medium text-[#236336] shadow-2xs">
            {{ session('status') }}
        </div>
    @endif

    <div>
        <p class="mb-2 flex flex-wrap items-center gap-2">
            <x-ws.badge tone="gold" class="normal-case">Live Relay Telemetry</x-ws.badge>
            <span class="inline-flex items-center gap-1.5 text-[10.5px] text-muted"><span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> SMTP Engine Synchronized: AWS SES &amp; Postmark Dual-Homed</span>
        </p>
        <x-ws.page-header title="Invitation Dispatch &amp; Real-Time Delivery Monitor"
            subtitle="Track delivery receipts, open telemetry and bounce diagnostics for {{ $wedding->bride_name ?: 'the bride' }} &amp; {{ $wedding->groom_name ?: 'the groom' }}'s wedding.">
            <x-ws.btn href="{{ route('workspace.guests.export') }}" icon="download">Export Guest CSV</x-ws.btn>
            <x-ws.btn variant="primary" icon="send" onclick="submitBulkResend()">Re-send Current Page</x-ws.btn>
        </x-ws.page-header>
    </div>

    {{-- KPI --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($cards as [$label, $value, $suffix, $highlight, $detail, $tone, $progress, $progressTone, $icon, $iconTone])
            <x-ws.stat-card :label="$label" :value="$value" :suffix="$suffix" :icon="$icon" :iconTone="$iconTone"
                :progress="$progress" :progressTone="$progressTone" valueTone="{{ $progressTone === 'red' ? 'red' : 'wine' }}">
                <p class="mt-1.5 text-[10.5px]">
                    <b class="{{ $tone === 'red' ? 'text-[#c43d4b]' : 'text-[#2f7544]' }}">{{ $highlight }}</b>
                    <span class="text-muted">{{ $detail }}</span>
                </p>
            </x-ws.stat-card>
        @endforeach
    </div>

    {{-- Gateway + failed queue --}}
    <div class="grid gap-5 lg:grid-cols-2">
        <x-ws.card class="p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="flex gap-3">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-chip text-muted"><x-ws.icon name="server" :size="16" /></span>
                    <div>
                        <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Relay Gateway &amp; Reputation</h2>
                        <p class="text-[10.5px] text-muted">Dual-homed AWS SES &amp; Postmark SMTP clusters</p>
                    </div>
                </div>
                <x-ws.badge tone="green" class="normal-case">99.4% Sender Score</x-ws.badge>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg bg-[#fbf3f1] p-3">
                    <p class="flex items-center justify-between text-[9px] font-bold uppercase tracking-[.08em] text-muted">TLS Cipher <x-ws.icon name="circle-check" :size="12" class="text-[#2f7544]" /></p>
                    <p class="mt-1 text-[13px] font-bold text-ink">TLS 1.3 ChaCha20</p>
                    <p class="text-[10px] text-muted">Enforced on all inbound/outbound</p>
                </div>
                <div class="rounded-lg bg-[#fbf3f1] p-3">
                    <p class="flex items-center justify-between text-[9px] font-bold uppercase tracking-[.08em] text-muted">DKIM &amp; SPF <x-ws.icon name="circle-check" :size="12" class="text-[#2f7544]" /></p>
                    <p class="mt-1 text-[13px] font-bold text-ink">Valid 2048-bit</p>
                    <p class="text-[10px] text-muted">d=weddingsphere.lk pass</p>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between rounded-lg bg-[#fbf3f1] px-3 py-2.5 text-[11px]">
                <span class="inline-flex items-center gap-2 text-muted"><x-ws.icon name="timer" :size="13" /> Average Handshake &amp; In-Box Latency:</span>
                <b class="font-serif text-[16px] text-wine-dark">1.18s</b>
            </div>
        </x-ws.card>

        <x-ws.card class="p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="flex gap-3">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-[#fde0e0] text-[#c43d4b]"><x-ws.icon name="share" :size="16" /></span>
                    <div>
                        <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Failed Delivery Resolution Queue</h2>
                        <p class="text-[10.5px] text-muted">{{ $stats['bounced'] }} invitation(s) require an alternate address or WhatsApp fallback</p>
                    </div>
                </div>
                <x-ws.badge tone="{{ $stats['bounced'] > 0 ? 'red' : 'green' }}" class="normal-case">{{ $stats['bounced'] > 0 ? 'Action Required' : 'All Clear' }}</x-ws.badge>
            </div>

            <div class="mt-4 space-y-2.5">
                @forelse ($bouncedParties as $party)
                    <div class="flex items-center gap-3 rounded-xl bg-[#fff1ef] px-3 py-2.5">
                        <x-ws.avatar :name="$party->display_name" size="9" tone="rose" />
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2 text-[12.5px] font-bold text-ink">
                                {{ $party->display_name }}
                                <x-ws.badge tone="red" class="normal-case">{{ $party->bounce_type === 'hard' ? '550 Hard Bounce' : 'Soft Bounce' }}</x-ws.badge>
                            </p>
                            <p class="text-[10.5px] text-[#c43d4b]">{{ $party->bounce_reason ?: 'Recipient mailbox rejected the message.' }}</p>
                        </div>
                        <form method="POST" action="{{ route('workspace.guests.resend', $party) }}">
                            @csrf
                            <x-ws.btn size="sm" icon="message">Re-send</x-ws.btn>
                        </form>
                    </div>
                @empty
                    <p class="rounded-xl bg-[#f2f9f3] px-3 py-4 text-center text-[11.5px] font-medium text-[#2f7544]">
                        No bounce exceptions — every dispatched invitation landed cleanly.
                    </p>
                @endforelse
            </div>

            <p class="mt-3 flex items-center justify-between text-[10.5px] text-muted">
                Retail relay diagnostics are simulated until a live provider is wired.
                <a href="{{ route('workspace.guests') }}" class="font-semibold text-wine-dark hover:underline">Back to guest list &rarr;</a>
            </p>
        </x-ws.card>
    </div>

    {{-- Records --}}
    <x-ws.card class="overflow-hidden">
        <div class="space-y-3 p-5">
            <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
                <div class="flex flex-wrap gap-2" id="dispatch-tabs">
                    @foreach (['all' => 'All', 'delivered' => 'Confirmed Delivered', 'opened' => 'Opened', 'bounced' => 'Bounced / Failed', 'drafts' => 'Unsent Drafts', 'sent' => 'Sent (Pending)'] as $key => $label)
                        <x-ws.pill :active="$status === $key"
                            onclick="window.location='{{ route('workspace.guests.dispatch', ['status' => $key]) }}'">
                            {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
                        </x-ws.pill>
                    @endforeach
                </div>
                <label class="relative lg:w-72">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="13" /></span>
                    <input id="dispatch-search" placeholder="Search by guest name, email, or message ID..."
                           class="h-9 w-full rounded-lg border border-line bg-white pl-8 pr-3 text-[11.5px] outline-none placeholder:text-muted-2 focus:border-wine/40">
                </label>
            </div>
            <div class="flex flex-col justify-between gap-2 text-[10.5px] text-muted sm:flex-row">
                <span>Showing {{ $parties->firstItem() ?? 0 }}–{{ $parties->lastItem() ?? 0 }} of {{ $parties->total() }} household(s), sorted by latest relay confirmation</span>
                <span class="flex flex-wrap gap-4">
                    @foreach ([['Delivered', '#2f7544'], ['Opened', '#8a5a1d'], ['Greylisted', '#d9a030'], ['Hard Bounce', '#c43d4b']] as [$n, $c])
                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full" style="background: {{ $c }}"></span>{{ $n }}</span>
                    @endforeach
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1080px] text-left text-[11.5px]">
                <thead class="bg-[#fbf1ef] text-[9px] font-bold uppercase tracking-[.08em] text-muted">
                    <tr>
                        <th class="px-5 py-3">Guest / Household Party</th>
                        <th class="px-3 py-3">Delivery Channel &amp; Address</th>
                        <th class="px-3 py-3">Relay Timestamp</th>
                        <th class="px-3 py-3">SMTP Telemetry &amp; Status</th>
                        <th class="px-3 py-3">RSVP State</th>
                        <th class="px-5 py-3 text-right">Diagnostic Actions</th>
                    </tr>
                </thead>
                <tbody id="dispatch-body" class="divide-y divide-line/60">
                    @forelse ($parties as $party)
                        @php
                            $state = $party->rsvpState();
                            $size = $party->guests_count ?? $party->guests->count();
                            $rsvpBadge = match ($state) {
                                'attending' => ['green', 'Attending ('.$party->attendingCount().')', 'circle-check'],
                                'declined' => ['red', 'Regrets', 'circle-alert'],
                                default => ['gray', 'Awaiting RSVP', 'clock'],
                            };
                            $tone = $party->is_vip ? 'gold' : ($party->side === 'bride' ? 'rose' : 'green');
                        @endphp
                        <tr class="align-top transition hover:bg-[#fff8f6] {{ $party->bounce_type === 'soft' ? 'bg-[#fffaf0]' : '' }}">
                            <td class="px-5 py-4">
                                <div class="flex gap-3">
                                    <x-ws.avatar :name="$party->display_name" size="9" :tone="$tone" />
                                    <div>
                                        <p class="flex flex-wrap items-center gap-1.5 text-[13px] font-bold leading-snug text-ink">
                                            {{ $party->display_name }}
                                            @if ($party->is_vip)<x-ws.badge tone="gold" class="normal-case">VIP Party</x-ws.badge>@endif
                                        </p>
                                        <p class="text-[10px] text-muted">Party of {{ $size }} &bull; {{ $party->affiliationLabel() }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-4">
                                <p class="flex items-center gap-1.5 {{ in_array($party->dispatch_status, ['bounced', 'failed'], true) ? 'text-[#c43d4b] line-through' : ($party->primary_email ? 'font-medium text-ink' : 'text-muted') }}">
                                    <x-ws.icon name="mail" :size="12" />{{ $party->primary_email ?: 'No email on file' }}
                                </p>
                                <p class="mt-0.5 flex items-center gap-1.5 text-[10.5px] text-muted">
                                    <x-ws.icon :name="$party->invitation_channel === 'whatsapp' ? 'message' : 'phone'" :size="11" />{{ $party->primary_phone ?: 'No phone on file' }}
                                </p>
                            </td>
                            <td class="px-3 py-4 text-[10.5px] {{ $party->sent_at ? 'text-ink' : 'text-muted' }}">
                                <b class="block">{{ $party->sent_at?->format('M j, Y • h:i A') ?? 'Unsent Draft' }}</b>
                                <span class="text-muted">{{ $party->invitation_channel === 'whatsapp' ? 'WhatsApp Cloud API' : 'AWS SES ap-south-1 Relay' }}</span>
                            </td>
                            <td class="px-3 py-4">
                                @switch($party->dispatch_status)
                                    @case('opened')
                                        <p class="flex flex-wrap gap-1.5">
                                            <x-ws.badge tone="green" icon="check" class="normal-case">Delivered (250 OK)</x-ws.badge>
                                            <x-ws.badge tone="gold" icon="eye" class="normal-case">Opened {{ $party->opened_count }}x</x-ws.badge>
                                        </p>
                                        <p class="mt-1 font-mono text-[9.5px] text-muted">msg-{{ $party->id }}@weddingsphere.lk &bull; opened {{ $party->last_opened_at?->diffForHumans() ?? 'recently' }}</p>
                                        @break
                                    @case('delivered')
                                        <x-ws.badge tone="green" icon="check" class="normal-case">Delivered (250 OK)</x-ws.badge>
                                        <p class="mt-1 font-mono text-[9.5px] text-muted">msg-{{ $party->id }}@weddingsphere.lk &bull; 1.2s latency</p>
                                        @break
                                    @case('sent')
                                        <x-ws.badge tone="gold" icon="send" class="normal-case">Sent — awaiting receipt</x-ws.badge>
                                        <p class="mt-1 font-mono text-[9.5px] text-muted">msg-{{ $party->id }}@weddingsphere.lk</p>
                                        @break
                                    @case('bounced')
                                        <x-ws.badge tone="red" icon="circle-alert" class="normal-case">{{ $party->bounce_type === 'soft' ? 'Soft Bounce (Greylisted)' : '550 Hard Bounce' }}</x-ws.badge>
                                        <p class="mt-1 text-[10px] font-medium text-[#c43d4b]">{{ $party->bounce_reason ?: 'Recipient rejected the message.' }}</p>
                                        @break
                                    @case('failed')
                                        <x-ws.badge tone="red" icon="circle-alert" class="normal-case">Delivery Failed</x-ws.badge>
                                        @break
                                    @default
                                        <x-ws.badge tone="gray" icon="pen" class="normal-case">Draft Queued</x-ws.badge>
                                @endswitch
                            </td>
                            <td class="px-3 py-4">
                                <x-ws.badge :tone="$rsvpBadge[0]" :icon="$rsvpBadge[2]" class="normal-case">{{ $rsvpBadge[1] }}</x-ws.badge>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <form method="POST" action="{{ route('workspace.guests.resend', $party) }}" class="inline-flex">
                                    @csrf
                                    <button type="submit" class="rounded-md bg-chip px-2.5 py-1.5 text-[10.5px] font-semibold text-ink transition hover:bg-[#ecdcd9]">
                                        {{ $party->dispatch_status === 'draft' ? 'Send Now' : 'Re-send' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-[12px] text-muted">
                                No invitations match this dispatch filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-col items-center justify-between gap-3 bg-[#fbf1ef] px-5 py-3 text-[10.5px] text-muted sm:flex-row">
            <span>Displaying {{ $parties->count() }} of {{ $parties->total() }} dispatched invitations <span class="mx-1">•</span> {{ now()->format('M j, Y • h:i A') }}</span>
            {{ $parties->links('vendor.pagination.ws') }}
        </div>
    </x-ws.card>

    <x-ws.card class="flex flex-col items-start justify-between gap-4 bg-[#fbf1ef] p-5 sm:flex-row sm:items-center">
        <div class="flex gap-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="mail" :size="18" /></span>
            <div>
                <h3 class="font-serif text-[17px] font-semibold text-wine-dark">Automated Chaser Cadence</h3>
                <p class="max-w-2xl text-[11.5px] leading-relaxed text-muted">
                    {{ $stats['pending'] }} guest(s) still owe an RSVP. Re-send the digital pass from the guest list, or configure the chaser sequence below once a live mailer is connected.
                </p>
            </div>
        </div>
        <x-ws.btn href="{{ route('workspace.guests', ['rsvp' => 'awaiting']) }}" icon="settings">Review Awaiting RSVPs</x-ws.btn>
    </x-ws.card>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const rows = () => [...document.querySelectorAll('#dispatch-body tr')];
    let q = '';

    const search = document.getElementById('dispatch-search');
    search?.addEventListener('input', (event) => {
        q = event.target.value.trim().toLowerCase();
        rows().forEach((row) => row.classList.toggle('hidden', q !== '' && !row.textContent.toLowerCase().includes(q)));
    });

    // Re-send every household on the current page.
    window.submitBulkResend = () => {
        const ids = @json($parties->pluck('id')->all());
        if (ids.length === 0) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route('workspace.guests.bulk.resend') }}';
        form.style.display = 'none';

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = '{{ csrf_token() }}';
        form.appendChild(token);

        const method = document.createElement('input');
        method.type = 'hidden';
        method.name = '_method';
        method.value = 'PATCH';
        form.appendChild(method);

        ids.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'party_ids[]';
            input.value = id;
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
    };
})();
</script>
@endpush
