@extends('layouts.dashboard')

@section('title', 'Secure Escrow Checkout — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    // Frontend only: sample data
    $gateways = [
        ['key' => 'ipg',  'icon' => 'credit-card', 'name' => 'Commercial / Sampath IPG', 'tag' => 'Active Choice', 'sub' => 'Sri Lankan & Global Visa / Mastercard 3D-Secure 2.0', 'chips' => ['VISA', 'Mastercard', 'Instant OTP']],
        ['key' => 'cept', 'icon' => 'landmark',    'name' => 'LankaPay Instant CEFT',   'tag' => 'CEFT / Slip',  'sub' => 'Direct transfer with instant reference match or slip upload', 'chips' => ['BOC • HNB • Sampath • NDB • NTB']],
        ['key' => 'qr',   'icon' => 'qr-code',     'name' => 'FriMi / Genie / LankaQR', 'tag' => 'QR App',       'sub' => 'Scan dynamic screen QR with any Sri Lankan bank mobile app', 'chips' => ['Zero data entry']],
        ['key' => 'intl', 'icon' => 'globe',       'name' => 'Int’l Amex & Multi-Currency', 'tag' => 'Diaspora', 'sub' => 'Direct AUD, GBP, USD or EUR settlement into LKR Escrow', 'chips' => ['Dynamic currency conversion']],
    ];
    $milestones = [
        ['n' => 1, 'title' => '20% Reservation Deposit', 'amt' => 52000, 'desc' => 'Instantly locks Kusal Fernando’s crew exclusively for Dec 18, 2025. Funds sit frozen in neutral escrow until event setup day.', 'note' => 'Guaranteed non-committal release until pre-wedding briefing', 'now' => true],
        ['n' => 2, 'title' => '60% Wedding Eve Disbursement', 'amt' => 156000, 'desc' => 'Payable Dec 10, 2025 following completion of storyboard prep and logistics itinerary alignment call.'],
        ['n' => 3, 'title' => '20% Final Album Sign-off', 'amt' => 52000, 'desc' => 'Released only when you physically receive the hand-bound Italian leather album and master high-res 1TB SSD.'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5" id="checkout-app">

    {{-- Header --}}
    <x-ws.card class="relative overflow-hidden bg-gradient-to-r from-white via-white to-[#fdf0d4] p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
            <div class="min-w-0">
                <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">Bride &amp; Groom Workspace / My Bookings / <b class="text-wine">WS-BK-8921</b> / <span class="text-ink">Secure Escrow Checkout</span></p>
                <x-ws.badge tone="gold" icon="landmark" class="mt-2 normal-case">Commercial Bank of Ceylon Escrow Facility #ESC-9941</x-ws.badge>
                <h1 class="mt-2 font-serif text-[27px] font-semibold leading-tight text-wine-dark sm:text-[32px]">Escrow Milestone 1: Secure Reservation Deposit</h1>
                <p class="mt-1 text-[12px] text-muted">Couple: <b class="text-ink">Shenali Perera &amp; Dinuka Jayawardena</b> • Event: <b class="text-ink">Nuwara Eliya Poruwa &amp; Grand Reception</b> (Dec 18, 2025)</p>
            </div>
            <div class="flex shrink-0 items-center gap-3 rounded-xl bg-[#fbf3f1] px-4 py-3">
                <span class="flex size-9 items-center justify-center rounded-full bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="timer" :size="17" /></span>
                <div><p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Provisional Hold Expires</p>
                    <p class="font-serif text-[20px] font-semibold text-wine-dark"><span id="hold-clock">43h 58m 10s</span> <span class="font-sans text-[10px] font-medium text-[#c47a14]">Priority Slot</span></p></div>
            </div>
        </div>
        <ul class="mt-4 flex flex-col gap-2 rounded-lg bg-[#fbf3f1] px-4 py-2 text-[10.5px] text-muted sm:flex-row sm:items-center sm:gap-5">
            <li class="inline-flex items-center gap-1.5 font-medium text-[#2f7544]"><x-ws.icon name="shield-check" :size="12" /> 100% Escrow Protected by Commercial Bank of Ceylon PLC</li>
            <li class="inline-flex items-center gap-1.5"><x-ws.icon name="rotate" :size="12" /> Funds disbursed strictly upon your digital milestone sign-off</li>
            <li class="inline-flex items-center gap-1.5"><x-ws.icon name="tag" :size="12" /> 0% Platform Convenience Surcharge for Couples</li>
        </ul>
    </x-ws.card>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,420px)_1fr]">

        {{-- Left column --}}
        <div class="space-y-5">
            <x-ws.card class="p-4">
                <div class="flex gap-3">
                    <div class="relative size-[72px] shrink-0 overflow-hidden rounded-lg bg-gradient-to-br from-[#b9803a] to-[#5c3a1a]"><x-bg-image src="images/vendors/golden-moments.jpg" /><x-ws.icon name="star" :size="13" class="absolute bottom-1 right-1 fill-[#e0a030] text-[#e0a030]" /></div>
                    <div class="min-w-0">
                        <p class="text-[9px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Booked Artisan Lead</p>
                        <h3 class="font-serif text-[16px] font-semibold leading-tight text-wine-dark">Golden Moments Photography &amp; Films</h3>
                        <p class="text-[11px] text-muted">Lead: Kusal Fernando • Colombo 07 &amp; Islandwide</p>
                        <p class="mt-0.5 text-[11px] font-semibold text-[#c47a14]">★ 4.92 <span class="font-normal text-muted">(128 verified Nuwara Eliya &amp; Southern weddings)</span></p>
                    </div>
                </div>
                <div class="mt-3 rounded-lg bg-[#fbf3f1] p-3 text-[11px]">
                    <div class="flex justify-between"><span><span class="text-muted">Package Selection</span><br><b class="text-ink">Signature Royal Kandyan &amp; Western 2-Day Package</b></span><span class="text-muted">Ref: <b class="text-wine">#WS-BK-8921</b></span></div>
                    <div class="mt-2 flex flex-wrap gap-1.5"><x-ws.badge tone="gray" class="normal-case font-medium">Pre-Wedding Storyboard Shoot</x-ws.badge><x-ws.badge tone="gray" class="normal-case font-medium">Dual CAA Drone Operator</x-ws.badge></div>
                </div>
            </x-ws.card>

            <x-ws.card class="p-4 sm:p-5">
                <div class="flex items-start justify-between"><x-ws.section-title title="Escrow Milestone Plan" sub="Structured 3-tier disbursement custody" /><x-ws.badge tone="green" class="normal-case">CBC Protected</x-ws.badge></div>
                <div class="mt-4 space-y-2.5">
                    @foreach ($milestones as $m)
                        <div class="rounded-xl p-3.5 {{ !empty($m['now']) ? 'border border-wine/15 bg-[#fff5f3]' : 'bg-[#fbf1ef]' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    @if (!empty($m['now']))<x-ws.badge tone="wine" class="normal-case">Milestone {{ $m['n'] }} • Due Now</x-ws.badge>@else<x-ws.badge tone="gray" class="normal-case">Milestone {{ $m['n'] }} • Scheduled</x-ws.badge>@endif
                                    <p class="mt-1.5 text-[13px] font-bold text-ink">{{ $m['title'] }}</p>
                                </div>
                                <p class="font-serif text-[17px] font-semibold {{ !empty($m['now']) ? 'text-wine-dark' : 'text-ink' }}">LKR {{ number_format($m['amt']) }}</p>
                            </div>
                            <p class="mt-1 text-[10.5px] leading-relaxed text-muted">{{ $m['desc'] }}</p>
                            @isset($m['note'])<p class="mt-2 inline-flex items-center gap-1.5 text-[10.5px] font-semibold text-wine-dark"><x-ws.icon name="lock" :size="11" /> {{ $m['note'] }}</p>@endisset
                        </div>
                    @endforeach
                </div>

                <dl class="mt-3 space-y-1.5 rounded-xl bg-[#f6ebe8] p-4 text-[11.5px]">
                    <div class="flex justify-between"><dt class="text-muted">Total Agreed Contract Value</dt><dd class="font-semibold text-ink">LKR 260,000.00</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Scheduled Future Escrow Milestones</dt><dd class="font-semibold text-ink">- LKR 208,000.00</dd></div>
                    <div class="flex justify-between"><dt class="text-[#2f7544]">Card &amp; Processing Convenience Fee</dt><dd class="font-bold text-[#2f7544]">LKR 0.00 (Waived)</dd></div>
                    <div class="flex items-end justify-between border-t border-line pt-3"><dt><span class="font-serif text-[16px] font-semibold text-wine-dark">Total Payable Right Now</span><br><span class="text-[9.5px] text-muted">Escrow Allocation to Commercial Bank PLC</span></dt><dd class="font-serif text-[28px] font-semibold text-wine-dark">LKR 52,000</dd></div>
                </dl>
                <p class="mt-2 flex items-center gap-2 rounded-md bg-[#f6ebe8] px-3 py-1.5 text-[10px] text-muted"><x-ws.icon name="landmark" :size="11" /> Escrow Account Number: <b class="font-mono text-ink">CBC-ESC-77402910-COLOMBO</b></p>
            </x-ws.card>
        </div>

        {{-- Right column --}}
        <div class="space-y-5">
            <x-ws.card class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <x-ws.section-title title="Select Payment Gateway" sub="Choose your preferred Sri Lankan direct clearance method. Zero storage of sensitive card PAN." />
                    <span class="inline-flex shrink-0 items-center gap-1 text-[10px] font-medium text-[#2f7544]"><x-ws.icon name="lock" :size="11" /> 256-bit TLS Encrypted</span>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2" role="radiogroup" id="gateways">
                    @foreach ($gateways as $i => $g)
                        <button type="button" role="radio" data-gateway="{{ $g['key'] }}" aria-checked="{{ $i === 0 ? 'true' : 'false' }}"
                                class="group rounded-xl border p-4 text-left transition {{ $i === 0 ? 'border-wine/25 bg-[#fff5f3] ring-1 ring-wine/10' : 'border-transparent bg-[#fbf1ef] hover:border-wine/20' }}">
                            <div class="flex items-start justify-between gap-2">
                                <span class="flex items-center gap-2.5"><span class="flex size-8 items-center justify-center rounded-lg bg-wine-dark text-white"><x-ws.icon :name="$g['icon']" :size="15" /></span></span>
                                <x-ws.badge :tone="$i === 0 ? 'wine' : 'gray'" data-gateway-tag class="normal-case">{{ $i === 0 ? 'Active Choice' : $g['tag'] }}</x-ws.badge>
                            </div>
                            <p class="mt-3 text-[13px] font-bold text-ink">{{ $g['name'] }}</p>
                            <p class="text-[10.5px] leading-relaxed text-muted">{{ $g['sub'] }}</p>
                            <p class="mt-2 flex flex-wrap gap-1.5">@foreach ($g['chips'] as $c)<x-ws.badge tone="outline" class="normal-case">{{ $c }}</x-ws.badge>@endforeach</p>
                        </button>
                    @endforeach
                </div>

                <div class="mt-4 rounded-xl bg-[#fbf1ef] p-4">
                    <div class="flex items-center justify-between"><p class="inline-flex items-center gap-2 text-[12.5px] font-bold text-ink"><x-ws.icon name="circle-check" :size="14" class="text-wine" /> 3D-Secure 2.0 Direct Auth Handshake</p><span class="text-[9.5px] text-muted">Compliant with Central Bank of Sri Lanka</span></div>
                    <p class="mt-1 text-[10.5px] leading-relaxed text-muted">Upon clicking “Authorize &amp; Transfer”, a bank-hosted modal will launch to receive your card credentials and dispatch the OTP SMS. WeddingSphere never has visibility into your card details.</p>
                </div>

                <div class="mt-5 flex items-center justify-between"><h3 class="text-[13px] font-bold text-ink">Authorized Payer &amp; Billing Details</h3><button type="button" class="text-[11px] font-semibold text-wine hover:underline">Edit Details</button></div>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ([['Full Legal Name (as on card / NIC)', 'Shenali Perera', false], ['Escrow Confirmation Email', 'shenali.perera@example.lk', false], ['Mobile for Banking OTP SMS', '+94 77 123 4567', true], ['Billing City & Postal District', 'Colombo 03 (Western Province)', false]] as [$label, $val, $ok])
                        <label class="block"><span class="mb-1 block text-[10.5px] text-muted">{{ $label }}</span>
                            <span class="relative block"><input value="{{ $val }}" class="h-11 w-full rounded-lg bg-[#fbf1ef] px-3 text-[12.5px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">@if ($ok)<x-ws.icon name="circle-check" :size="14" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#2f7544]" />@endif</span></label>
                    @endforeach
                    <label class="block sm:col-span-2"><span class="mb-1 block text-[10.5px] text-muted">Registered Billing Address</span><input value="No. 42, Alfred House Gardens, Colombo 03, Western Province, Sri Lanka" class="h-11 w-full rounded-lg bg-[#fbf1ef] px-3 text-[12.5px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15"></label>
                </div>

                <div class="mt-4 flex items-start gap-3 rounded-xl bg-[#fdf1d6] p-4">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fbe3a8] text-[#8a6410]"><x-ws.icon name="shield" :size="15" /></span>
                    <div><p class="text-[12.5px] font-bold text-ink">Idempotent Transaction Shield Active</p><p class="text-[10.5px] leading-relaxed text-muted">Hardware key idempotency prevents double debits. If your network hiccups or you refresh the window, the payment engine guarantees you are charged exactly once.</p></div>
                </div>

                <label class="mt-4 flex cursor-pointer items-start gap-2.5 text-[11px] leading-relaxed text-muted">
                    <input id="agree" type="checkbox" checked class="mt-0.5 size-4 shrink-0 accent-[#732f46]">
                    <span>I agree to the WeddingSphere Escrow Agreement, Commercial Bank of Ceylon Tripartite Terms, and acknowledge that LKR 52,000 will be held in secured escrow custody until my explicit release following verified service milestones.</span>
                </label>

                <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                    <button type="button" id="authorize" class="flex h-12 flex-1 items-center justify-center gap-2 rounded-lg bg-wine-dark text-[13px] font-semibold text-white transition hover:bg-wine-hover hover:shadow-lg hover:shadow-wine/25 disabled:cursor-not-allowed disabled:opacity-50">
                        <x-ws.icon name="lock" :size="14" /> <span>Authorize &amp; Transfer LKR 52,000 to Escrow</span>
                    </button>
                    <a href="{{ \Illuminate\Support\Facades\Route::has('workspace.budget') ? route('workspace.budget') : '#' }}" class="flex h-12 items-center justify-center rounded-lg bg-chip-2 px-6 text-[13px] font-semibold text-ink transition hover:bg-[#efdfdc]">Cancel &amp; Return</a>
                </div>
            </x-ws.card>
        </div>
    </div>

    {{-- Trust tiles --}}
    <div class="grid gap-3 md:grid-cols-3">
        @foreach ([['landmark', 'Neutral Bank Trustee', 'Held under Commercial Bank fiduciary oversight. Neither party can unilaterally withdraw funds.'], ['shield-check', '100% Artisan Guarantee', 'If the photographer fails to show or breaches terms, your funds are refunded in full within 24 hours.'], ['thumbs-up', 'Couple Signs Off', 'Milestones 2 & 3 unlock only when you click “Approve Deliverables” inside your dashboard.']] as [$ic, $t, $d])
            <x-ws.card class="flex gap-3 p-4" hover><span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#fbf1ef] text-wine"><x-ws.icon :name="$ic" :size="16" /></span><div><p class="text-[12.5px] font-bold text-ink">{{ $t }}</p><p class="text-[10.5px] leading-relaxed text-muted">{{ $d }}</p></div></x-ws.card>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    // countdown
    let secs = 43 * 3600 + 58 * 60 + 10;
    const clock = document.getElementById('hold-clock');
    setInterval(() => { secs = Math.max(0, secs - 1); const h = Math.floor(secs / 3600), m = Math.floor(secs % 3600 / 60), s = secs % 60; clock.textContent = `${h}h ${m}m ${String(s).padStart(2, '0')}s`; }, 1000);

    // gateway radio cards
    const cards = [...document.querySelectorAll('[data-gateway]')];
    cards.forEach(card => card.addEventListener('click', () => {
        cards.forEach(c => {
            const on = c === card; c.setAttribute('aria-checked', on);
            c.classList.toggle('border-wine/25', on); c.classList.toggle('bg-[#fff5f3]', on); c.classList.toggle('ring-1', on); c.classList.toggle('ring-wine/10', on);
            c.classList.toggle('border-transparent', !on); c.classList.toggle('bg-[#fbf1ef]', !on);
            const tag = c.querySelector('[data-gateway-tag]'); tag.textContent = on ? 'Active Choice' : (tag.dataset.orig ||= tag.textContent);
            tag.classList.toggle('bg-wine-dark', on); tag.classList.toggle('text-white', on); tag.classList.toggle('bg-[#efe5e3]', !on); tag.classList.toggle('text-[#4a3a3f]', !on);
        });
    }));
    // store original tags before first change
    cards.forEach(c => { const t = c.querySelector('[data-gateway-tag]'); t.dataset.orig = ({ipg:'Sri Lanka Cards',cept:'CEFT / Slip',qr:'QR App',intl:'Diaspora'})[c.dataset.gateway]; });

    // agreement + authorize
    const agree = document.getElementById('agree'), btn = document.getElementById('authorize');
    const sync = () => btn.disabled = !agree.checked; agree.addEventListener('change', sync); sync();
    btn.addEventListener('click', () => {
        btn.disabled = true; btn.querySelector('span').textContent = 'Connecting to 3D-Secure…';
        setTimeout(() => { window.location.href = @json(\Illuminate\Support\Facades\Route::has('workspace.bookings.payment-success') ? route('workspace.bookings.payment-success') : '#'); }, 900);
    });
})();
</script>
@endpush
