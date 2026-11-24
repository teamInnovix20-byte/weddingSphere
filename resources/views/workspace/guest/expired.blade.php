@extends('layouts.guest')

@section('title', 'Invitation Link Expired — WeddingSphere')

@section('content')
<div class="mx-auto w-[min(820px,100%-32px)] pb-14 pt-12 text-center" id="expired-app">

    <span class="mx-auto flex size-[72px] items-center justify-center rounded-full border border-[#ecd9d5] bg-white shadow-sm"><span class="flex size-12 items-center justify-center rounded-full bg-wine-dark text-[#e8c27a]"><x-ws.icon name="lock-keyhole" :size="22" /></span></span>
    <p class="mx-auto mt-5 inline-flex items-center gap-1.5 rounded-full bg-[#f1e4e1] px-3 py-1 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6b4c3a]"><x-ws.icon name="shield-check" :size="11" /> Invitation Access Notice</p>
    <h1 class="mt-4 font-serif text-[34px] font-semibold leading-tight text-wine-dark sm:text-[42px]">This Nuptial Invitation Link has<br>Expired or is Invalid</h1>
    <p class="mx-auto mt-3 max-w-md text-[12px] leading-relaxed text-muted">The personalized invitation token for <b class="text-ink">Claire &amp; Julian’s wedding</b> (December 18, 2025) has elapsed past the scheduled RSVP cutoff or an updated pass has been re-issued by the couple.</p>

    <x-ws.card class="relative mx-auto mt-8 overflow-hidden text-left shadow-xl shadow-wine/10">
        <div class="h-1.5 bg-gradient-to-r from-[#e0a030] via-wine-dark to-[#8a5a1d]"></div>
        <div class="space-y-6 p-6 sm:p-7">
            <div class="rounded-xl bg-[#fbf1ef] p-4">
                <div class="flex items-center justify-between"><p class="inline-flex items-center gap-2 text-[13px] font-bold text-wine-dark"><x-ws.icon name="fingerprint" :size="15" /> Security Token Audit</p><x-ws.badge tone="red" dot class="normal-case">Revoked / Stale</x-ws.badge></div>
                <dl class="mt-3 grid gap-3 text-[11px] sm:grid-cols-3">
                    <div><dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Token Reference</dt><dd class="mt-1 inline-block rounded bg-white px-2 py-1 font-mono text-[10px] text-ink">TOKEN_9F8A...EXPIRED</dd></div>
                    <div><dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Associated Guest</dt><dd class="mt-1 font-bold text-ink">Hon. Justice Mohan Ratnayake</dd></div>
                    <div><dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Audit Diagnostic</dt><dd class="mt-1 text-muted">Pass refreshed by host on Oct 14, 2025</dd></div>
                </dl>
            </div>

            <div>
                <h2 class="inline-flex items-center gap-2 font-serif text-[20px] font-semibold text-wine-dark"><x-ws.icon name="mail" :size="17" /> Request an Instant Fresh Access Link</h2>
                <p class="mt-1 text-[11.5px] leading-relaxed text-muted">Enter your registered guest email address or WhatsApp phone number below. We will instantly dispatch a secure, single-click magic link matching your wedding dossier.</p>
                <form id="relink-form" class="mt-4 flex flex-col gap-3 sm:flex-row" novalidate>
                    <label class="relative flex-1"><x-ws.icon name="at-sign" :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted" /><input id="relink-input" required placeholder="justice.ratnayake@judiciary.lk or +94 77..." class="h-12 w-full rounded-lg border-b border-line bg-transparent pl-10 pr-3 text-[12.5px] outline-none placeholder:text-muted-2 focus:border-wine"></label>
                    <button type="submit" class="inline-flex h-12 items-center justify-center gap-2 rounded-lg bg-wine-dark px-6 text-[13px] font-semibold text-white transition hover:bg-wine-hover hover:shadow-lg hover:shadow-wine/25 disabled:opacity-60"><span>Send New Secure Pass</span><x-ws.icon name="mail-plus" :size="14" /></button>
                </form>
                <p id="relink-msg" class="mt-2 inline-flex items-center gap-1.5 text-[10.5px] text-muted"><x-ws.icon name="lock" :size="11" class="text-[#8a6410]" /> <span>Single-use end-to-end cryptographic link with 72-hour validity window.</span></p>
            </div>

            <div class="flex items-center gap-3 text-[9.5px] font-bold uppercase tracking-[.14em] text-muted"><span class="h-px flex-1 bg-line"></span>Or reach the concierge<span class="h-px flex-1 bg-line"></span></div>

            <div class="flex flex-col items-start justify-between gap-4 rounded-xl bg-[#f3e7e4] p-5 sm:flex-row sm:items-center">
                <div class="flex gap-3"><span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="headset" :size="17" /></span>
                    <div><p class="text-[9px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Bespoke Guest Services</p><p class="font-serif text-[16px] font-semibold text-wine-dark">Arosha Perera • Wedding Concierge</p><p class="max-w-xs text-[10.5px] text-muted">For seating, chartered transport from Colombo to Nuwara Eliya, or immediate RSVP updates:</p>
                        <p class="mt-1.5 flex flex-wrap gap-x-4 text-[10.5px] text-ink"><a href="tel:+94771234567" class="inline-flex items-center gap-1 hover:text-wine"><x-ws.icon name="phone" :size="11" /> +94 77 123 4567</a><a href="mailto:concierge@weddingsphere.lk" class="inline-flex items-center gap-1 hover:text-wine"><x-ws.icon name="mail" :size="11" /> concierge@weddingsphere.lk</a></p></div></div>
                <a href="https://wa.me/94771234567" class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-[12px] font-semibold text-wine-dark shadow-xs transition hover:shadow-md"><x-ws.icon name="message" :size="14" class="text-[#2f7544]" /> Message on WhatsApp</a>
            </div>
        </div>
        <div class="flex items-center justify-between bg-[#efe3e0] px-6 py-2.5 text-[9.5px] text-muted"><span class="inline-flex items-center gap-1.5 font-semibold"><x-ws.icon name="circle-check" :size="11" /> WeddingSphere — Secure Digital Invitation Registry</span><span class="font-bold uppercase tracking-[.08em]">Colombo &amp; Nuwara Eliya • 2025</span></div>
    </x-ws.card>

    <p class="mt-5 flex justify-center gap-6 text-[11px] text-muted"><a href="#" class="inline-flex items-center gap-1.5 hover:text-wine"><x-ws.icon name="info" :size="12" /> Frequently Asked Questions</a><span>•</span><a href="#" class="inline-flex items-center gap-1.5 hover:text-wine"><x-ws.icon name="bed" :size="12" /> Travel &amp; Lodging Guides</a></p>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('relink-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const input = document.getElementById('relink-input'), msg = document.getElementById('relink-msg').querySelector('span');
    const v = input.value.trim();
    const ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || /^\+?[0-9\s-]{9,15}$/.test(v);
    if (!ok) { msg.textContent = 'Please enter the email address or WhatsApp number your invitation was sent to.'; msg.parentElement.classList.add('text-[#c43d4b]'); input.focus(); return; }
    msg.parentElement.classList.remove('text-[#c43d4b]');
    e.target.querySelector('button').disabled = true;
    msg.textContent = 'A fresh secure pass has been dispatched. Please check your inbox or WhatsApp within a minute.';
    msg.parentElement.classList.add('text-[#2f7544]');
});
</script>
@endpush
