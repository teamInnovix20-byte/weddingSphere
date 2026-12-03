@extends('layouts.dashboard')

@section('title', 'Invoices, Receipts & Transaction Vault — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    // Frontend only: sample data
    $items = [
        ['Signature Royal Kandyan & Western 2-Day Nuptial Coverage', 'Dec 18-19, 2025 at Heritance Tea Factory • 3 Master Cinematographers, Traditional Poruwa rituals, Evening Grand Ballroom', 'Phase 1 of 3', 185000],
        ['Pre-Wedding Storyboard Shoot at Pedro Tea Estate', 'Full day concept shoot in misty tea plantation gardens with stylist lighting & editorial 4K teasers', 'Pre-Event', 45000],
        ['Dual CAA-Certified Aerial Drone Cinematography Rig', 'Authorized Nuwara Eliya aerial permits & dual 4K Apple ProRes bird-eye coverage', 'Event Day', 30000],
    ];
    $ledger = [
        ['id' => 'WS-TXN-49201', 'date' => 'Oct 12, 2025', 'time' => '02:14 PM • CEFT-99120', 'who' => 'Heritance Tea Factory', 'what' => 'Venue Advance & Royal Ballroom Booking', 'chan' => 'LankaPay CEFT (Direct Bank Transfer)', 'chan_icon' => 'landmark', 'amt' => 850000, 'st' => ['green', 'Disbursed & Confirmed', 'lock']],
        ['id' => 'WS-TXN-48910', 'date' => 'Oct 14, 2025', 'time' => '11:42 AM • IPG-88192', 'who' => 'Golden Moments Photography', 'what' => 'Milestone 1 Advance • 2-Day Nuwara Eliya Coverage', 'chan' => 'Commercial Bank IPG (Visa Platinum)', 'chan_icon' => 'credit-card', 'amt' => 52000, 'st' => ['gold', 'Escrow Held In Trust', 'shield'], 'hl' => true],
        ['id' => 'WS-TXN-47201', 'date' => 'Sep 28, 2025', 'time' => '04:19 PM • SMP-22019', 'who' => 'Mayura Florals & Decor', 'what' => 'Artisanal Poruwa Woodwork & Misty Orchid Installations', 'chan' => 'Sampath Vishwa IPG', 'chan_icon' => 'credit-card', 'amt' => 225000, 'st' => ['green', 'Disbursed & Confirmed', 'lock']],
        ['id' => 'WS-TXN-46881', 'date' => 'Sep 15, 2025', 'time' => '10:05 AM • HNB-44810', 'who' => 'Studio Purna Haute Couture', 'what' => 'Handwoven Kandyan Osariya & Gold Thread Embroidery', 'chan' => 'HNB MOMO Online', 'chan_icon' => 'smartphone', 'amt' => 120000, 'st' => ['green', 'Disbursed & Confirmed', 'lock']],
        ['id' => 'WS-TXN-45190', 'date' => 'Aug 29, 2025', 'time' => '03:30 PM • REG-0091', 'who' => 'Registrar of Marriages (Western Prov)', 'what' => 'Civil Registration Notice, Special License & Nuwara Eliya Transfer', 'chan' => 'LankaPay CEFT Official', 'chan_icon' => 'landmark', 'amt' => 30000, 'st' => ['green', 'Statutory Clearance', 'check']],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6">

    <div>
        <p class="mb-1 inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink"><x-ws.icon name="shield-check" :size="11" /> Sovereign Financial Ledger • IRD Inland Revenue Sri Lanka Compliant</p>
        <x-ws.page-header title="Invoices, Receipts & Transaction Vault" subtitle="Centralized financial record of all contracted wedding artisans, verified escrow disbursements, and downloadable Sri Lankan IRD-compliant tax invoices for Shenali Perera & Dinuka Jayawardena.">
            <x-ws.btn icon="printer" onclick="window.print()">Print Ledger</x-ws.btn>
            <x-ws.btn icon="download" onclick="showToast('Exporting statement…', 'info')">Export Statement (CSV / PDF)</x-ws.btn>
            <x-ws.btn variant="primary" icon="plus" onclick="showToast('Opening manual payment entry…', 'info')">Manual Payment Entry</x-ws.btn>
        </x-ws.page-header>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ws.stat-card label="Total Committed Budget" prefix="" value="LKR 3,500,000" icon="landmark" iconTone="gold" valueTone="ink"><p class="mt-1.5 text-[10.5px] text-muted"><span class="mr-1 inline-block size-1.5 rounded-full bg-[#c08628]"></span>Target ceiling set by Couple</p>
            <svg viewBox="0 0 200 24" class="mt-2 h-6 w-full" preserveAspectRatio="none" aria-hidden="true"><path d="M0 20 C30 18 50 14 80 15 S130 10 160 8 S190 5 200 4" fill="none" stroke="#d9b36a" stroke-width="2" /></svg></x-ws.stat-card>
        <x-ws.stat-card label="Contracted Spend" value="LKR 2,450,000" icon="tag" iconTone="rose" valueTone="wine" :progress="70" sub="6 Wedding Partners • 70% of Cap" />
        <x-ws.stat-card label="Escrow Cleared & Held" value="LKR 1,277,000" icon="lock" iconTone="green" valueTone="green" :progress="52.1" progressTone="green" sub="52.1% Paid to Date (Secured)" subTone="green" />
        <x-ws.stat-card label="Milestone Dues Remaining" value="LKR 1,173,000" icon="calendar" iconTone="gold" valueTone="ink" :progress="48" progressTone="gold" sub="Upcoming: Heritance 2nd Tier" subTone="gold" />
    </div>

    {{-- Filters --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between" id="inv-filters">
        <div class="flex flex-wrap gap-2">
            <x-ws.pill :active="true" data-f="all">All Invoices (7)</x-ws.pill><x-ws.pill data-f="paid">Paid &amp; Escrow Locked <span class="text-[#2f7544]">(5)</span></x-ws.pill><x-ws.pill data-f="due">Due / Scheduled <span class="text-[#c47a14]">(2)</span></x-ws.pill><x-ws.pill data-f="refunded">Refunded (0)</x-ws.pill>
        </div>
        <div class="flex gap-2">
            <label class="relative"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="13" /></span><input id="inv-search" placeholder="Search Invoice #, Artisan or Ref…" class="h-9 w-64 rounded-lg bg-field pl-8 pr-3 text-[11.5px] outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15"></label>
            <select class="h-9 rounded-lg bg-field px-3 text-[11.5px] outline-none"><option>All Artisan Categories</option></select>
            <button type="button" class="flex size-9 items-center justify-center rounded-lg bg-field text-muted hover:text-wine"><x-ws.icon name="sliders" :size="14" /></button>
        </div>
    </div>

    {{-- Highlighted voucher --}}
    <section>
        <div class="mb-2 flex flex-col justify-between gap-1 sm:flex-row sm:items-end"><h2 class="inline-flex items-center gap-2 font-serif text-[18px] font-semibold text-wine-dark"><x-ws.icon name="circle-check" :size="15" /> Highlighted Voucher • Certified Tax Invoice</h2><p class="text-[10.5px] text-muted">Verified by Inland Revenue Department (IRD) Sri Lanka RAMIS Gateway</p></div>
        <x-ws.card class="relative overflow-hidden shadow-lg shadow-wine/5">
            <div class="h-1.5 bg-gradient-to-r from-[#e0a030] via-wine-dark to-[#8a5a1d]"></div>
            <x-ws.icon name="sparkles" :size="260" class="pointer-events-none absolute right-10 top-24 text-[#f7efed]" />

            <div class="relative p-6 sm:p-8">
                <div class="flex flex-col justify-between gap-5 sm:flex-row">
                    <div class="flex gap-3">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-wine-dark text-white"><x-ws.icon name="flower" :size="22" /></span>
                        <div><h3 class="font-serif text-[20px] font-semibold text-wine-dark">WeddingSphere (Pvt) Ltd</h3><p class="text-[10.5px] text-muted">Official Wedding Escrow Trustee &amp; Artisan Management Services</p><p class="text-[10px] text-muted">Level 18, West Tower, World Trade Center, Colombo 01, Sri Lanka</p><p class="mt-1 text-[10px] font-semibold text-ink">VAT Reg: 114-89201-7000 &nbsp;•&nbsp; SVAT: #004921</p></div>
                    </div>
                    <div class="sm:text-right"><p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Official Tax Invoice &amp; Escrow Certificate</p><p class="font-serif text-[26px] font-semibold text-wine-dark">#INV-2025-08921</p><p class="text-[10.5px] text-muted">Date Issued: <b class="text-ink">October 14, 2025</b><br>Booking Ref: <b class="text-wine">#WS-BK-8921</b><br>Poruwa Event Date: <b class="text-ink">Dec 18, 2025</b></p></div>
                </div>

                <div class="mt-6 grid gap-4 rounded-xl bg-[#fbf3f1] p-5 sm:grid-cols-2">
                    <div><p class="inline-flex items-center gap-1.5 text-[9px] font-bold uppercase tracking-[.08em] text-muted"><x-ws.icon name="heart" :size="10" /> Billed To • Couple / Workspace</p><p class="mt-1 text-[14px] font-bold text-ink">Shenali Perera &amp; Dinuka Jayawardena</p><p class="text-[10.5px] text-muted">No. 42, Alfred House Gardens, Colombo 03, Western Province<br>NIC: 947820194V / 921098451V • shenali.perera@gmail.com</p></div>
                    <div><p class="inline-flex items-center gap-1.5 text-[9px] font-bold uppercase tracking-[.08em] text-muted"><x-ws.icon name="camera" :size="10" /> Contracted Artisan Partner</p><p class="mt-1 text-[14px] font-bold text-wine-dark">Golden Moments Photography &amp; Films (Pvt) Ltd</p><p class="text-[10.5px] text-muted">Lead Artisan: Kusal Fernando • Reg: PV-98210<br>Studio: No. 15, Havelock Road, Colombo 05 • Sri Lanka</p></div>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-[11.5px]">
                        <thead class="bg-[#fbf1ef] text-[9px] font-bold uppercase tracking-[.08em] text-muted"><tr><th class="px-3 py-2">Item Description &amp; Deliverables</th><th class="px-3 py-2">Milestone Phase</th><th class="px-3 py-2 text-right">Tax Rate</th><th class="px-3 py-2 text-right">Subtotal (LKR)</th></tr></thead>
                        <tbody class="divide-y divide-line/60">
                            @foreach ($items as [$t, $d, $ph, $amt])
                                <tr><td class="px-3 py-3"><p class="text-[13px] font-bold text-ink">{{ $t }}</p><p class="text-[10.5px] text-muted">{{ $d }}</p></td><td class="px-3"><x-ws.badge tone="gray" class="normal-case font-medium">{{ $ph }}</x-ws.badge></td><td class="px-3 text-right text-muted">0.0% (Exempt)</td><td class="px-3 text-right font-semibold text-ink">{{ number_format($amt, 2) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 grid gap-5 lg:grid-cols-[1.4fr_1fr]">
                    <div class="space-y-4">
                        <div class="flex gap-3 rounded-xl bg-[#e8f1ea] p-4"><span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-[#2f7544]"><x-ws.icon name="circle-check" :size="17" /></span>
                            <div><p class="text-[12px] font-bold text-[#236336]">MILESTONE 1 SECURED IN ESCROW <x-ws.badge tone="green" class="ml-1 normal-case">LKR 52,000 Paid (20%)</x-ws.badge></p><p class="mt-1 text-[10.5px] leading-relaxed text-muted">Funds deposited under tripartite trust custody at <b class="text-ink">Commercial Bank of Ceylon PLC</b> (Escrow Trust Acc: <b class="text-ink">#8940-0021-98</b>). Release conditional upon verified delivery of raw footage and preview gallery.</p><p class="mt-1 text-[9.5px] text-muted">Txn Auth: #CB-TRP-20251014-8819 &nbsp;•&nbsp; Disbursement Date: Dec 20, 2025</p></div></div>
                        <div class="flex items-end justify-between gap-4">
                            <div class="flex items-center gap-3"><span class="flex size-16 items-center justify-center rounded-lg border border-line bg-white text-ink"><x-ws.icon name="qr-code" :size="44" /></span><p class="text-[10px] leading-relaxed text-muted"><b class="text-ink">IRD &amp; Ledger Verification</b><br>Cryptographically Sealed Voucher<br>Scan to review tamper-proof audit trail on WeddingSphere Sovereign Chain</p></div>
                            <div class="text-right"><p class="font-serif text-[19px] italic text-wine-dark">Tharindu Wickramasinghe</p><p class="text-[10px] text-muted"><b class="text-ink">Tharindu Wickramasinghe, FCA</b><br>Chief Trustee &amp; Escrow Custodian</p></div>
                        </div>
                    </div>
                    <dl class="space-y-1.5 rounded-xl bg-[#fbf1ef] p-4 text-[11.5px]">
                        <div class="flex justify-between"><dt class="text-muted">Gross Contract Value:</dt><dd class="font-semibold text-ink">LKR 260,000.00</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">WeddingSphere Escrow Fee (2.5%):</dt><dd class="text-muted line-through">LKR 6,500.00</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Platinum Tier Fee Waiver:</dt><dd class="font-semibold text-[#2f7544]">- LKR 6,500.00</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">VAT / SVAT Assessed:</dt><dd class="font-semibold text-ink">LKR 0.00 (Exempt)</dd></div>
                        <div class="flex items-center justify-between border-t border-line pt-2.5"><dt class="font-serif text-[15px] font-semibold text-wine-dark">Total Net Commitment:</dt><dd class="font-serif text-[18px] font-semibold text-wine-dark">LKR 260,000.00</dd></div>
                        <div class="flex justify-between text-[#2f7544]"><dt class="font-medium">Paid Deposit (Milestone 1):</dt><dd class="font-bold">- LKR 52,000.00</dd></div>
                        <div class="rounded-lg bg-white px-3 py-2"><p class="text-[9px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Remaining Balance</p><div class="flex items-end justify-between"><span class="text-[9.5px] text-muted">Due across 2 milestones</span><span class="font-serif text-[22px] font-semibold text-wine-dark">LKR 208,000.00</span></div></div>
                    </dl>
                </div>
            </div>

            <div class="relative flex flex-col items-center justify-between gap-3 border-t border-line/60 bg-[#fbf1ef] px-6 py-3 sm:flex-row">
                <p class="inline-flex items-center gap-1.5 text-[10px] text-muted"><x-ws.icon name="shield-check" :size="12" class="text-[#2f7544]" /> Insured up to LKR 10,000,000 by Sri Lanka Insurance Corporation (General) Ltd</p>
                <div class="flex flex-wrap gap-2"><x-ws.btn size="sm" icon="mail" onclick="showToast('Invoice emailed to couple & astrologer')">Email to Couple &amp; Astrologer</x-ws.btn><x-ws.btn size="sm" icon="printer" onclick="window.print()">Print Certificate</x-ws.btn><x-ws.btn size="sm" variant="primary" icon="download" onclick="showToast('Downloading signed PDF…', 'info')">Download Signed PDF</x-ws.btn></div>
            </div>
        </x-ws.card>
    </section>

    {{-- Ledger --}}
    <x-ws.card class="overflow-hidden">
        <div class="flex flex-col justify-between gap-2 p-5 sm:flex-row sm:items-end sm:p-6"><x-ws.section-title title="Comprehensive Transaction Ledger" sub="Real-time payment clearance, escrow holds, and payment routing audit trail." /><p class="inline-flex items-center gap-1.5 text-[10.5px] text-[#2f7544]"><span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> Gateway Sync Active • Commercial Bank IPG Sri Lanka</p></div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-[11.5px]">
                <thead class="bg-[#fbf1ef] text-[9px] font-bold uppercase tracking-[.08em] text-muted"><tr><th class="px-6 py-3">Transaction ID</th><th class="px-3 py-3">Date &amp; Timestamp</th><th class="px-3 py-3">Artisan &amp; Service Package</th><th class="px-3 py-3">Payment Channel</th><th class="px-3 py-3 text-right">Amount (LKR)</th><th class="px-3 py-3">Escrow Status</th><th class="px-6 py-3 text-center">Receipt</th></tr></thead>
                <tbody class="divide-y divide-line/60" id="inv-body">
                    @foreach ($ledger as $r)
                        <tr class="transition hover:bg-[#fff8f6] {{ !empty($r['hl']) ? 'bg-[#fffaf0]' : '' }}">
                            <td class="px-6 py-3.5 font-mono text-[11px] font-bold text-wine">#{{ $r['id'] }}</td>
                            <td class="px-3"><p class="font-semibold text-ink">{{ $r['date'] }}</p><p class="text-[10px] text-muted">{{ $r['time'] }}</p></td>
                            <td class="px-3"><p class="font-bold {{ !empty($r['hl']) ? 'text-[#8a6410]' : 'text-ink' }}">{{ $r['who'] }}</p><p class="text-[10.5px] text-muted">{{ $r['what'] }}</p></td>
                            <td class="px-3"><span class="inline-flex items-center gap-1.5 text-muted"><x-ws.icon :name="$r['chan_icon']" :size="12" /> {{ $r['chan'] }}</span></td>
                            <td class="px-3 text-right text-[13px] font-bold text-wine-dark">{{ number_format($r['amt'], 2) }}</td>
                            <td class="px-3"><x-ws.badge :tone="$r['st'][0]" :icon="$r['st'][2]" class="normal-case">{{ $r['st'][1] }}</x-ws.badge></td>
                            <td class="px-6 text-center"><button type="button" onclick="showToast('Opening receipt {{ $r['id'] }}…', 'info')" class="inline-flex size-8 items-center justify-center rounded-md {{ !empty($r['hl']) ? 'bg-wine-dark text-white' : 'text-muted hover:bg-chip hover:text-wine' }}"><x-ws.icon :name="!empty($r['hl']) ? 'eye' : 'receipt'" :size="14" /></button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex flex-col items-center justify-between gap-3 border-t border-line/60 px-6 py-3 text-[11px] text-muted sm:flex-row"><span>Showing <b class="text-ink">5 of 5</b> active transactions recorded for Workspace #WS-8921</span><x-ws.pagination :pages="1" /></div>
    </x-ws.card>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('inv-search').addEventListener('input', (e) => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('#inv-body tr').forEach(r => r.classList.toggle('hidden', q && !r.textContent.toLowerCase().includes(q)));
});
document.querySelectorAll('#inv-filters [data-f]').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('#inv-filters [data-f]').forEach(x => { const on = x === b; x.classList.toggle('bg-wine-dark', on); x.classList.toggle('text-white', on); x.classList.toggle('bg-chip', !on); x.classList.toggle('text-[#4e3c42]', !on); });
    const f = b.dataset.f; const rows = [...document.querySelectorAll('#inv-body tr')];
    rows.forEach(r => r.classList.toggle('hidden', f === 'due' || f === 'refunded'));
    if (f === 'all' || f === 'paid') rows.forEach(r => r.classList.remove('hidden'));
    if (f === 'due' || f === 'refunded') showToast(f === 'due' ? 'No unpaid scheduled invoices in this view' : 'No refunded invoices', 'info');
}));
</script>
@endpush
