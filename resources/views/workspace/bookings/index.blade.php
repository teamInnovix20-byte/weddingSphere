@extends('layouts.dashboard')

@section('title', 'My Bookings & Reservations — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    // Frontend only: sample data. Photos go in public/images/bookings/ (names below); a gradient shows until then.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';

    $bookings = [
        ['status' => 'pending', 'cat_key' => 'photography', 'iso' => '2025-12-18', 'ref' => '#WS-BK-8921', 'img' => 'images/bookings/golden-moments.jpg', 'grad' => 'from-[#8a6a3a] to-[#3d2a1c]',
         'badges' => [['gold', 'Pending Artisan Approval', 'hourglass'], ['outline', 'Expires in 44 hours', 'clock']], 'cat' => 'Photography & Drone Cinema',
         'title' => 'Golden Moments Photography & Films', 'desc' => 'Signature Royal Kandyan & Western 2-Day Package + 2 Drone Cinema Add-ons',
         'meta' => [['calendar', 'Main Poruwa & Reception (Dec 18, 2025)', 'muted'], ['map-pin', 'Nuwara Eliya Highlands', 'muted'], ['file-text', 'Contract Under Review', 'gold']],
         'amount_label' => 'Total Package Quote', 'amount' => 'LKR 260,000', 'note' => ['Deposit Due: LKR 52,000 on acceptance', 'gold'],
         'actions' => [['soft', 'Message', null, $link('workspace.messages'), null], ['primary', 'View Details & Status', null, $link('workspace.bookings.checkout'), null]]],
        ['status' => 'confirmed', 'cat_key' => 'venue', 'iso' => '2025-12-18', 'ref' => '#WS-BK-7804', 'img' => 'images/bookings/heritance.jpg', 'grad' => 'from-[#5a6b4f] to-[#2d3a2a]',
         'badges' => [['green', 'Confirmed & Contract Signed', 'circle-check'], ['gold', '50% Deposit Paid (LKR 750,000)', 'shield']], 'cat' => 'Wedding Venue & Banqueting',
         'title' => 'Heritance Tea Factory Grand Ballroom & Lawn', 'desc' => 'Exclusive Highland Lawn & Grand Ballroom Hire + 280 Pax Royal Ceylon Buffet',
         'meta' => [['calendar', 'Dec 18, 2025 • Full Day Access', 'muted'], ['receipt', 'Invoice #INV-2025-089', 'muted'], ['users', '280 Guests Locked', 'muted']],
         'amount_label' => 'Total Contract Value', 'amount' => 'LKR 1,575,000', 'note' => ['Next Installment: <b class="text-ink">LKR 350,000</b> <span class="font-normal text-muted">(Dec 01)</span>', 'muted'],
         'actions' => [['soft', 'Floorplan', 'map', null, 'Opening venue floorplan…'], ['primary', 'View Contract', null, $link('workspace.bookings.invoices'), null]]],
        ['status' => 'confirmed', 'cat_key' => 'decor', 'iso' => '2025-12-18', 'ref' => '#WS-BK-8119', 'img' => 'images/bookings/mayura.jpg', 'grad' => 'from-[#8a6a4a] to-[#3d2a1c]',
         'badges' => [['green', 'Confirmed by Vendor', 'circle-check'], ['gold', 'Deposit Due in 3 Days', 'banknote']], 'cat' => 'Poruwa & Floral Architecture',
         'title' => 'Mayura Botanical Floral Architects', 'desc' => 'Upcountry Heritage Solid Teak Poruwa & Highland Mist Floral Arches with Natural Flora',
         'meta' => [['calendar', 'Ceremony Dec 18, 2025', 'muted'], ['triangle-alert', 'Pay advance to lock date permanently', 'gold']],
         'amount_label' => 'Agreed Fee', 'amount' => 'LKR 420,000', 'note' => ['Advance Due: LKR 85,000', 'gold'],
         'actions' => [['soft', 'Details', null, null, 'Opening booking details…'], ['gold-dark', 'Pay LKR 85,000', 'lock', $link('workspace.bookings.checkout'), null]]],
        ['status' => 'confirmed', 'cat_key' => 'attire', 'iso' => '2025-12-18', 'ref' => '#WS-BK-7640', 'img' => 'images/bookings/purna.jpg', 'grad' => 'from-[#a03a4a] to-[#4a1424]',
         'badges' => [['green', 'Confirmed', 'circle-check'], ['gray', 'Deposit Cleared (LKR 160,000)', null]], 'cat' => 'Bridal Dressing & Groom’s Mul Anduma',
         'title' => 'Studio Purna Bridal & Kandyan Dressing', 'desc' => 'Bride Osariya Styling, 7 Necklaces Set & Groom Full Royal Kandyan Mul Anduma',
         'meta' => [['alarm-clock', '05:45 AM Auspicious Nekath Dressing', 'muted'], ['map-pin', 'Bridal Suite 304, Heritance Tea Factory', 'muted']],
         'amount_label' => 'Total Package', 'amount' => 'LKR 165,000', 'note' => ['Balance Due: LKR 5,000 on Event Day', 'muted'],
         'actions' => [['soft', 'Dressing Timeline', 'clock', null, 'Opening dressing timeline…'], ['ghost', 'Details', null, null, 'Opening booking details…']]],
        ['status' => 'confirmed', 'cat_key' => 'music', 'iso' => '2025-12-18', 'ref' => '#WS-BK-8332', 'img' => 'images/bookings/serendib.jpg', 'grad' => 'from-[#b9803a] to-[#5c3a1a]',
         'badges' => [['green', 'Confirmed', 'circle-check'], ['gray', 'Advance Cleared (LKR 60,000)', null]], 'cat' => 'Traditional Magul Bera & Rituals',
         'title' => 'Serendib Beats & Traditional Jayamangala Troupe', 'desc' => '8-Member Master Percussionists, Traditional Conch Shell Player & 4 Jayamangala Choral Singers',
         'meta' => [['music', 'Poruwa Ceremony & Oil Lamp Rituals', 'muted'], ['list-checks', 'Ashtaka Ritual Brief Completed', 'muted']],
         'amount_label' => 'Total Booking', 'amount' => 'LKR 120,000', 'note' => ['Balance: LKR 60,000 Due on Event', 'muted'],
         'actions' => [['soft', 'Brief Script', null, null, 'Opening ritual brief…'], ['ghost', 'Details', null, null, 'Opening booking details…']]],
        ['status' => 'completed', 'cat_key' => 'venue', 'iso' => '2025-11-20', 'ref' => '#WS-BK-7011', 'img' => 'images/bookings/mount-lavinia.jpg', 'grad' => 'from-[#7d8a96] to-[#3a4450]',
         'badges' => [['gray', 'Completed Event', 'circle-check'], ['green', 'Fully Paid (LKR 450,000)', null]], 'cat' => 'Civil Registration & High Tea',
         'title' => 'Mount Lavinia Governor’s Terrace', 'desc' => 'Pre-Wedding Civil Registration Ceremony & Champagne Sunset Reception (Nov 20, 2025)',
         'meta' => [['history', 'Concluded on Nov 20, 2025', 'muted'], ['star', 'Review Pending', 'gold']],
         'amount_label' => 'Final Settled Amount', 'amount' => 'LKR 450,000', 'note' => ['Escrow Released in Full', 'green'],
         'actions' => [['soft', 'Receipt', 'receipt', $link('workspace.bookings.invoices'), null], ['gold', 'Leave Review', 'message', $link('workspace.bookings.review'), null]]],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="bookings-app">

    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
        <div>
            <p class="mb-1.5 flex flex-wrap items-center gap-2 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink"><span class="size-1.5 rounded-full bg-[#8a5a1d]"></span> Client Wedding Ledger <span class="font-medium normal-case tracking-normal text-muted">• Shenali &amp; Dinuka • Dec 18, 2025</span></p>
            <h1 class="font-serif text-[32px] font-semibold leading-tight tracking-tight text-wine-dark">My Bookings &amp; Reservations</h1>
            <p class="mt-1.5 max-w-xl text-[12.5px] leading-relaxed text-muted">Track your booked wedding artisans, confirmed venue contracts, pending approvals, and escrow payment milestones in one centralized ledger.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <x-ws.btn icon="download" size="lg" onclick="showToast('Preparing statement…', 'info')">Download Statement</x-ws.btn>
            <x-ws.btn variant="primary" icon="plus" size="lg" onclick="showToast('Opening custom booking request…', 'info')">Request Custom Booking</x-ws.btn>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ws.stat-card label="Total Bookings" value="6" suffix="Bookings" icon="layers" iconTone="gold">
            <div class="mt-1.5 flex justify-between text-[10.5px]"><span class="text-muted">Across 5 categories</span><b class="text-[#2f7544]">82% on track</b></div>
            <x-ws.progress :value="82" tone="gold" class="mt-2.5" />
        </x-ws.stat-card>
        <x-ws.stat-card label="Committed Investment" prefix="" value="LKR 2,450,000" icon="wallet" iconTone="rose">
            <div class="mt-1.5 flex justify-between text-[10.5px]"><span class="text-muted">70% of LKR 3.5M Budget</span><b class="text-ink">LKR 1.05M left</b></div>
            <x-ws.progress :value="70" class="mt-2.5" />
        </x-ws.stat-card>
        <x-ws.stat-card label="Escrow Paid / Cleared" value="LKR 1,225,000" icon="shield-check" iconTone="green">
            <div class="mt-1.5 flex justify-between text-[10.5px]"><span class="text-muted">50% paid in advance</span><b class="text-[#2f7544]">Secured in Vault</b></div>
            <x-ws.progress :value="50" tone="green" class="mt-2.5" />
        </x-ws.stat-card>
        <x-ws.card class="p-4" hover>
            <div class="flex items-start justify-between"><p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">Action Required</p><span class="flex size-8 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="bell" :size="15" /></span></div>
            <p class="mt-3 flex items-center gap-2 text-[15px] font-bold text-ink"><span class="size-2.5 rounded-full bg-[#e0a030]"></span> 2 Immediate Items</p>
            <div class="mt-1.5 flex justify-between text-[10.5px]"><span class="font-medium text-[#c47a14]">1 Pending Approval</span><b class="text-[#c43d4b]">1 Deposit Due</b></div>
            <x-ws.progress :value="50" tone="gold" class="mt-2.5" />
        </x-ws.card>
    </div>

    {{-- Filters --}}
    <x-ws.card class="space-y-3 p-4">
        <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
            <div class="flex flex-wrap gap-2" id="booking-tabs">
                <x-ws.pill :active="true" data-tab="all">All Bookings (6)</x-ws.pill>
                <x-ws.pill data-tab="pending">Pending Approval <span class="ml-1 inline-flex size-4 items-center justify-center rounded-full bg-[#e0a030] text-[9px] font-bold text-white">1</span></x-ws.pill>
                <x-ws.pill data-tab="confirmed">Confirmed (4)</x-ws.pill>
                <x-ws.pill data-tab="completed">Completed (1)</x-ws.pill>
                <x-ws.pill data-tab="cancelled">Cancelled (0)</x-ws.pill>
            </div>
            <p class="inline-flex items-center gap-1.5 text-[11px] text-muted"><x-ws.icon name="shield-check" :size="13" /> Escrow Protected Ledger</p>
        </div>
        <div class="grid gap-3 md:grid-cols-[1fr_auto_auto_auto]">
            <label class="relative"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="14" /></span><input id="booking-search" type="search" placeholder="Search by vendor, category, or booking ID..." class="h-10 w-full rounded-lg bg-field pl-9 pr-3 text-[12px] outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15"></label>
            <select id="cat-filter" class="h-10 rounded-lg bg-field px-3 text-[11.5px] font-medium text-ink outline-none md:min-w-40">
                <option value="all">All Categories</option><option value="photography">Photography</option><option value="venue">Venue &amp; Catering</option><option value="decor">Decor &amp; Floral</option><option value="attire">Attire &amp; Bridal</option><option value="music">Music &amp; Rituals</option>
            </select>
            <select class="h-10 rounded-lg bg-field px-3 text-[11.5px] font-medium text-ink outline-none md:min-w-60"><option>Main Poruwa Ceremony (Dec 18, 2025)</option><option>Homecoming Gala (Dec 22, 2025)</option><option>Pre-Wedding Registration (Nov 20, 2025)</option></select>
            <button type="button" id="sort-btn" class="inline-flex h-10 items-center justify-between gap-3 rounded-lg bg-field px-3 text-[11.5px] font-medium text-ink md:min-w-48"><span>Sort: Nearest Event Date</span><x-ws.icon name="arrow-up-down" :size="12" class="text-muted" /></button>
        </div>
    </x-ws.card>

    {{-- List --}}
    <div id="booking-list" class="space-y-4">
        @foreach ($bookings as $b)
            <x-ws.booking-card :booking="$b" />
        @endforeach
    </div>
    <p id="booking-empty" class="hidden rounded-xl border border-dashed border-line bg-white py-14 text-center text-[12.5px] text-muted">No bookings match your filters.</p>

    {{-- CTA --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-wine-dark via-wine to-[#8a3a55] p-6 text-white sm:p-7">
        <div class="relative flex flex-col items-start justify-between gap-5 sm:flex-row sm:items-center">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 text-[10px] font-bold uppercase tracking-[.1em] text-[#f0cf8a]"><x-ws.icon name="chevron-left" :size="14" /> Vendor Portfolio Readiness: 60%</p>
                <h2 class="mt-2 font-serif text-[24px] font-semibold leading-snug">Need to book your remaining wedding categories?</h2>
                <p class="mt-1 text-[12px] leading-relaxed text-white/70">You still have 4 unbooked categories for Dec 18: <b class="text-white">Wedding Cake, Luxury Car Hire, DJ &amp; Acoustic Trio,</b> and <b class="text-white">Marquee Fairy Lighting.</b> Reserve early to lock peak-season dates.</p>
            </div>
            <x-ws.btn size="lg" iconRight="arrow-right" class="!bg-[#8a5a1d] !text-white shadow-lg hover:!bg-[#744a16]" href="#">Explore Verified Vendors</x-ws.btn>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const list = document.getElementById('booking-list'), empty = document.getElementById('booking-empty');
    const cards = () => [...list.querySelectorAll('[data-booking]')];
    let tab = 'all', q = '', cat = 'all', asc = true;
    cards().forEach((c, i) => c.dataset.idx = i);   // remember the designed order

    function apply() {
        let n = 0;
        cards().forEach(c => {
            const show = (tab === 'all' || c.dataset.status === tab) && (cat === 'all' || c.dataset.cat === cat) && (!q || c.textContent.toLowerCase().includes(q));
            c.classList.toggle('hidden', !show); if (show) n++;
        });
        empty.classList.toggle('hidden', n > 0);
    }
    document.querySelectorAll('[data-tab]').forEach(p => p.addEventListener('click', () => {
        tab = p.dataset.tab;
        document.querySelectorAll('[data-tab]').forEach(x => { const on = x === p; x.classList.toggle('bg-wine-dark', on); x.classList.toggle('text-white', on); x.classList.toggle('shadow-xs', on); x.classList.toggle('bg-chip', !on); x.classList.toggle('text-[#4e3c42]', !on); });
        apply();
    }));
    document.getElementById('booking-search').addEventListener('input', (e) => { q = e.target.value.trim().toLowerCase(); apply(); });
    document.getElementById('cat-filter').addEventListener('change', (e) => { cat = e.target.value; apply(); });
    document.getElementById('sort-btn').addEventListener('click', (e) => {
        asc = !asc;
        cards().sort((a, b) => (a.dataset.idx - b.dataset.idx) * (asc ? 1 : -1)).forEach(c => list.append(c));
        e.currentTarget.querySelector('span').textContent = asc ? 'Sort: Nearest Event Date' : 'Sort: Furthest Event Date';
    });
})();
</script>
@endpush
