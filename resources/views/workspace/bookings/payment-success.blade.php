@extends('layouts.dashboard')

@section('title', 'Escrow Deposit Confirmed — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    $breakdown = [
        ['Payment Timestamp', 'October 14, 2025 at 04:12 PM IST', null],
        ['Payment Method Used', 'Visa Card ending in 4281', 'credit-card'],
        ['Gateway Verification Hash', 'SHA256: 8a7c92b...e41f09', 'mono'],
        ['Commercial Bank Authorization Code', 'AUTH-773091', 'mono-wine'],
        ['Sri Lanka LankaPay Interbank Switch', 'Instant Clearing Verified', 'ok'],
    ];
    $next = [
        ['icon' => 'user-check', 'tone' => 'bg-[#2f7544] text-white', 't' => 'Calendar Slot Locked', 'badge' => 'Completed', 'd' => 'Vendor calendar updated; provisional reservation permanently converted into a hard legal booking.', 'date' => null],
        ['icon' => 'video', 'tone' => 'bg-[#8a5a1d] text-white', 't' => 'Pre-Wedding Consultation', 'd' => 'Creative alignment video call scheduled with Kusal Fernando to review shot-list and bridal entry lighting.', 'date' => 'Nov 15, 2025'],
        ['icon' => 'rotate', 'tone' => 'bg-[#efe5e3] text-wine', 't' => 'Milestone 2 Escrow Release', 'd' => 'Remaining balance of LKR 156,000.00 scheduled for authorization 8 days prior to the wedding.', 'date' => 'Dec 10, 2025'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5" id="pay-result">

    {{-- Lifecycle simulator bar (design review helper — remove for production) --}}
    <div class="flex flex-col gap-2 rounded-xl border border-line/70 bg-white px-4 py-2.5 text-[10.5px] md:flex-row md:items-center md:justify-between">
        <p class="font-bold uppercase tracking-[.08em] text-ink"><span class="mr-1.5 inline-block size-1.5 rounded-full bg-[#2f7544]"></span>Transaction Lifecycle Simulator <span class="ml-1 font-normal normal-case tracking-normal text-muted">• Live Preview of 3DS Verification, Escrow Success &amp; Safe Failure Recovery</span></p>
        <div class="flex flex-wrap gap-1.5" id="sim-tabs">
            <button type="button" data-sim="tds" class="inline-flex items-center gap-1.5 rounded-md bg-chip px-3 py-1.5 font-medium text-ink hover:bg-[#ecdcd9]"><x-ws.icon name="rotate" :size="11" /> Show 3DS Processing Modal</button>
            <button type="button" data-sim="success" class="inline-flex items-center gap-1.5 rounded-md bg-wine-dark px-3 py-1.5 font-medium text-white"><x-ws.icon name="circle-check" :size="11" /> Success State</button>
            <button type="button" data-sim="failed" class="inline-flex items-center gap-1.5 rounded-md bg-chip px-3 py-1.5 font-medium text-ink hover:bg-[#ecdcd9]"><x-ws.icon name="circle-alert" :size="11" /> Recovery / Decline State</button>
            <button type="button" data-sim="dual" class="inline-flex items-center gap-1.5 rounded-md bg-chip px-3 py-1.5 font-medium text-ink hover:bg-[#ecdcd9]"><x-ws.icon name="layers" :size="11" /> Dual Inspection View</button>
        </div>
    </div>

    {{-- ================= SUCCESS ================= --}}
    <div data-state="success" class="space-y-5">
        <x-ws.card class="relative overflow-hidden bg-gradient-to-r from-white via-white to-[#fdf0d4] p-5">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div class="flex items-center gap-4">
                    <span class="relative flex size-14 shrink-0 items-center justify-center rounded-full bg-wine-dark text-white ring-4 ring-[#f3dfdc]"><x-ws.icon name="badge-check" :size="26" /><span class="absolute -bottom-1 -right-1 flex size-5 items-center justify-center rounded-full bg-[#2f7544] ring-2 ring-white"><x-ws.icon name="lock" :size="10" /></span></span>
                    <div>
                        <p class="flex flex-wrap gap-1.5"><x-ws.badge tone="gold" class="normal-case">Official Receipt &amp; Guarantee</x-ws.badge><x-ws.badge tone="green" dot class="normal-case">Instant Date Lock Confirmed</x-ws.badge></p>
                        <h1 class="mt-1.5 font-serif text-[26px] font-semibold leading-tight text-wine-dark sm:text-[30px]">Escrow Deposit Confirmed &amp; Date Locked!</h1>
                        <p class="text-[12px] text-muted">Commercial Bank 3D-Secure 2.0 authorization cleared. Your booking for <b class="text-ink">December 18, 2025</b> is unconditionally secured.</p>
                    </div>
                </div>
                <div class="flex shrink-0 gap-2"><x-ws.btn icon="printer" onclick="window.print()">Print Slip</x-ws.btn><x-ws.btn variant="primary" icon="download" onclick="showToast('Downloading escrow receipt (PDF)…', 'info')">Download Escrow Receipt (PDF)</x-ws.btn></div>
            </div>
        </x-ws.card>

        <div class="grid items-start gap-5 lg:grid-cols-[1.55fr_1fr]">
            <div class="space-y-4">
                <x-ws.card class="relative overflow-hidden p-5 sm:p-6">
                    <x-ws.icon name="shield" :size="220" class="pointer-events-none absolute -bottom-6 right-4 text-[#f3e8e5]" />
                    <div class="relative">
                        <div class="flex items-start justify-between rounded-xl bg-[#fbf3f1] px-4 py-3">
                            <div><p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Transaction Reference</p><p class="font-serif text-[17px] font-semibold text-wine-dark">#WS-TXN-49201</p></div>
                            <div class="text-right"><p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Banking URN &amp; IPG Node</p><p class="font-mono text-[10.5px] text-ink">CBC-20251014-98421 (v2.0)</p></div>
                        </div>

                        <div class="mt-4 rounded-xl bg-[#f6ebe8] px-4 py-6 text-center">
                            <p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Escrow Deposit Transferred (20%)</p>
                            <p class="mt-1 font-serif leading-none text-wine-dark"><span class="mr-1 text-lg text-muted">LKR</span><span class="text-[44px] font-semibold">52,000.00</span></p>
                            <p class="mx-auto mt-2 max-w-sm text-[10.5px] text-muted">Twenty Percent Reservation Deposit released to protected multi-signatory escrow vault.</p>
                            <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[10px] font-bold uppercase text-ink shadow-2xs"><x-ws.icon name="shield-check" :size="11" class="text-[#2f7544]" /> Escrow Locked &amp; Protected <span class="font-mono font-normal normal-case text-muted">(Acc #8940-0021-98)</span></span>
                        </div>

                        <p class="mt-5 text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Cryptographic Settlement Breakdown</p>
                        <dl class="mt-2 overflow-hidden rounded-lg text-[11.5px]">
                            @foreach ($breakdown as $i => [$k, $v, $kind])
                                <div class="flex items-center justify-between px-3 py-2.5 {{ $i % 2 === 0 ? 'bg-[#fbf1ef]' : 'bg-white' }}">
                                    <dt class="text-muted">{{ $k }}</dt>
                                    <dd class="inline-flex items-center gap-1.5 font-semibold {{ $kind === 'ok' ? 'text-[#2f7544]' : ($kind === 'mono-wine' ? 'font-mono text-wine-dark' : ($kind === 'mono' ? 'font-mono text-[10.5px] text-ink' : 'text-ink')) }}">
                                        @if ($kind === 'credit-card')<x-ws.icon name="credit-card" :size="13" class="text-wine" />@endif @if ($kind === 'ok')<x-ws.icon name="check-check" :size="12" />@endif{{ $v }}
                                    </dd>
                                </div>
                            @endforeach
                        </dl>

                        <p class="mt-4 flex items-start gap-2 rounded-lg bg-[#fdf1d6] px-3 py-2.5 text-[11px] text-[#7a5a14]"><x-ws.icon name="gavel" :size="14" class="mt-0.5 shrink-0" /><span><b>WeddingSphere Escrow Pledge:</b> Funds will remain protected until wedding day services are delivered or milestone releases are authorized by Claire &amp; Julian.</span></p>
                    </div>
                </x-ws.card>

                <x-ws.card class="flex flex-col justify-between gap-2 px-5 py-3 text-[11.5px] sm:flex-row sm:items-center">
                    <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Quick Actions</span>
                    <span class="flex flex-wrap gap-5 font-semibold">
                        <a href="{{ \Illuminate\Support\Facades\Route::has('workspace.bookings.index') ? route('workspace.bookings.index') : (\Illuminate\Support\Facades\Route::has('workspace.bookings.invoices') ? route('workspace.bookings.invoices') : '#') }}" class="text-wine-dark hover:underline">View in My Bookings &amp; Timeline →</a>
                        <a href="{{ \Illuminate\Support\Facades\Route::has('workspace.budget') ? route('workspace.budget') : '#' }}" class="text-[#8a6410] hover:underline">Go to Payments &amp; Budget Hub</a>
                    </span>
                </x-ws.card>
            </div>

            <div class="space-y-4">
                <x-ws.card class="p-5">
                    <div class="flex items-center justify-between"><p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Assigned Artisan</p><x-ws.badge tone="green" class="normal-case">Contract Active</x-ws.badge></div>
                    <div class="mt-3 flex gap-3">
                        <div class="relative size-16 shrink-0 overflow-hidden rounded-lg bg-gradient-to-br from-[#b9803a] to-[#5c3a1a]"><x-bg-image src="images/vendors/kusal.jpg" /></div>
                        <div><h3 class="font-serif text-[18px] font-semibold leading-tight text-wine-dark">Golden Moments Photography &amp; Films</h3><p class="text-[11px] text-muted">Lead Artisan: Kusal Fernando</p><p class="text-[11px] font-semibold text-[#c47a14]">★ 4.98 <span class="font-normal text-muted">• Master Wedding Visualist</span></p></div>
                    </div>
                    <div class="mt-3 rounded-xl bg-[#f6ebe8] p-3.5"><p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Locked Event Date &amp; Venue</p>
                        <p class="mt-1 flex items-center gap-2 text-[14px] font-bold text-ink"><x-ws.icon name="calendar" :size="15" class="text-wine" /> Thursday, December 18, 2025</p>
                        <p class="mt-0.5 flex items-center gap-2 text-[11px] text-muted"><x-ws.icon name="map-pin" :size="12" /> Nuwara Eliya Poruwa &amp; Grand Tea Estate Reception</p></div>
                    <div class="relative mt-3 flex h-28 items-end overflow-hidden rounded-xl bg-gradient-to-br from-[#5a6b4f] to-[#2d3a2a] p-3"><x-bg-image src="images/vendors/tea-estate.jpg" overlay="bg-gradient-to-t from-black/60 to-transparent" /><p class="relative z-10 text-[10.5px] font-medium text-white">Reserved: 14 Hours Continuous Coverage</p></div>
                </x-ws.card>

                <x-ws.card class="p-5">
                    <h2 class="flex items-center gap-2 font-serif text-[18px] font-semibold text-wine-dark"><x-ws.icon name="clipboard-check" :size="16" /> Immediate Next Milestones</h2>
                    <ul class="mt-4 space-y-4">
                        @foreach ($next as $n)
                            <li class="flex gap-3"><span class="flex size-8 shrink-0 items-center justify-center rounded-full {{ $n['tone'] }}"><x-ws.icon :name="$n['icon']" :size="14" /></span>
                                <div class="min-w-0 flex-1"><div class="flex items-start justify-between gap-2"><p class="text-[13px] font-bold text-ink">{{ $n['t'] }} @isset($n['badge'])<x-ws.badge tone="green" class="ml-1 normal-case">{{ $n['badge'] }}</x-ws.badge>@endisset</p>@if ($n['date'])<span class="shrink-0 text-[10px] font-medium text-muted">{{ $n['date'] }}</span>@endif</div><p class="text-[10.5px] leading-relaxed text-muted">{{ $n['d'] }}</p></div></li>
                        @endforeach
                    </ul>
                    <x-ws.btn variant="soft" icon="message" class="mt-4 w-full" href="{{ \Illuminate\Support\Facades\Route::has('workspace.messages') ? route('workspace.messages') : '#' }}">Send Welcome Message to Kusal</x-ws.btn>
                </x-ws.card>
            </div>
        </div>
    </div>

    {{-- ================= DECLINED / RECOVERY ================= --}}
    <div data-state="failed" class="hidden">
        <x-ws.card class="relative overflow-hidden border-[#f0c9c9] bg-gradient-to-r from-white via-white to-[#fde8e8] p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-[#fde0e0] text-[#c43d4b] ring-4 ring-[#fbeaea]"><x-ws.icon name="circle-alert" :size="26" /></span>
                    <div>
                        <x-ws.badge tone="red" class="normal-case">Authorization Declined • No Funds Moved</x-ws.badge>
                        <h2 class="mt-1.5 font-serif text-[26px] font-semibold leading-tight text-wine-dark">Your Bank Did Not Approve the Transfer</h2>
                        <p class="mt-1 max-w-2xl text-[12px] leading-relaxed text-muted">3D-Secure verification returned <b class="font-mono text-ink">DECLINED_05</b>. Your idempotency key is intact — retrying will never double-charge you. Your provisional hold on Dec 18, 2025 stays active for <b class="text-ink">43h 51m</b>.</p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    <x-ws.btn variant="primary" icon="rotate" href="{{ \Illuminate\Support\Facades\Route::has('workspace.bookings.checkout') ? route('workspace.bookings.checkout') : '#' }}">Retry Secure Payment</x-ws.btn>
                    <x-ws.btn icon="landmark" onclick="showToast('Switching to LankaPay CEFT…', 'info')">Switch to LankaPay CEFT</x-ws.btn>
                </div>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                @foreach ([['phone', 'Call your issuing bank', 'Ask them to allow “WeddingSphere / Commercial Bank IPG” for LKR 52,000.'], ['smartphone', 'Check your OTP SMS', 'Make sure +94 77 123 4567 can receive bank OTP messages.'], ['headset', 'Talk to the concierge', 'Arosha Perera can reserve your slot while you resolve it.']] as [$ic, $t, $d])
                    <div class="rounded-xl bg-white/80 p-4"><x-ws.icon :name="$ic" :size="16" class="text-wine" /><p class="mt-2 text-[12.5px] font-bold text-ink">{{ $t }}</p><p class="text-[10.5px] leading-relaxed text-muted">{{ $d }}</p></div>
                @endforeach
            </div>
        </x-ws.card>
    </div>

    {{-- ================= 3DS MODAL ================= --}}
    <div id="tds-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs">
        <div class="w-full max-w-sm rounded-2xl border border-line bg-white p-7 text-center shadow-2xl">
            <span class="mx-auto flex size-14 animate-spin items-center justify-center rounded-full border-4 border-[#f3dfdc] border-t-wine"></span>
            <h3 class="mt-4 font-serif text-xl font-semibold text-wine-dark">Verifying with Your Bank</h3>
            <p class="mt-1 text-[11.5px] text-muted">Commercial Bank 3D-Secure 2.0 handshake in progress. Please do not close or refresh this window.</p>
            <p class="mt-3 inline-flex items-center gap-1.5 text-[10px] text-muted"><x-ws.icon name="lock" :size="11" /> 256-bit TLS • Idempotent key active</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const root = document.getElementById('pay-result');
    const panes = { success: root.querySelector('[data-state="success"]'), failed: root.querySelector('[data-state="failed"]') };
    const modal = document.getElementById('tds-modal');
    let timer;

    function show(mode) {
        clearTimeout(timer);
        modal.classList.add('hidden'); modal.classList.remove('flex');
        panes.success.classList.toggle('hidden', mode === 'failed');
        panes.failed.classList.toggle('hidden', mode === 'success');
        if (mode === 'dual') { panes.success.classList.remove('hidden'); panes.failed.classList.remove('hidden'); }
        root.querySelectorAll('[data-sim]').forEach(b => {
            const on = b.dataset.sim === mode;
            b.classList.toggle('bg-wine-dark', on); b.classList.toggle('text-white', on);
            b.classList.toggle('bg-chip', !on); b.classList.toggle('text-ink', !on);
        });
    }
    root.querySelectorAll('[data-sim]').forEach(b => b.addEventListener('click', () => {
        const mode = b.dataset.sim;
        if (mode === 'tds') { modal.classList.remove('hidden'); modal.classList.add('flex'); timer = setTimeout(() => show('success'), 2500); return; }
        show(mode);
    }));
})();
</script>
@endpush
