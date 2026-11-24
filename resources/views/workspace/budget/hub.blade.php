@extends('layouts.dashboard')

@section('title', 'Wedding Budget & Expense Hub — WeddingSphere')
@section('nav', 'Budget & Expenses')

@section('content')
@php
    // Frontend only: sample data
    $categories = [
        ['name' => 'Venue, Ballroom & High Tea', 'pct' => 100, 'tag' => '100% committed', 'amt' => 1575000, 'cap' => 1575000, 'vendor' => 'Heritance Tea Factory & Cinnamon Lakeside', 'note' => 'Perfectly On Budget', 'note_tone' => 'green', 'bar' => 'bg-wine'],
        ['name' => 'Photography & Cinematic Film', 'pct' => 100, 'tag' => '100% committed', 'amt' => 630000, 'cap' => 630000, 'vendor' => 'Golden Moments Wedding Filmography', 'note' => 'Contract Locked', 'note_tone' => 'green', 'bar' => 'bg-[#8a5a1d]'],
        ['name' => 'Attire, Osariya, MUA & Groom Suite', 'pct' => 93, 'tag' => '93% used', 'amt' => 490000, 'cap' => 525000, 'vendor' => 'Studio Purna Bridal & Hameedia Formal', 'note' => 'LKR 35,000 Surplus Saved', 'note_tone' => 'green', 'bar' => 'bg-[#8a3a55]'],
        ['name' => 'Floral Artistry, Traditional Poruwa & Settee', 'pct' => 85, 'tag' => '85% allocated', 'amt' => 420000, 'cap' => 490000, 'vendor' => 'Mayura Botanical Floral Architects', 'note' => 'LKR 70,000 Remaining Buffer', 'note_tone' => 'gold', 'bar' => 'bg-[#e8c27a]'],
        ['name' => 'Acoustic Trio, Magul Bera & Jayamangala', 'pct' => 85, 'tag' => '85% allocated', 'amt' => 240000, 'cap' => 280000, 'vendor' => 'Serendib Beats & Traditional Troupe', 'note' => 'LKR 40,000 Pending Sound Check', 'note_tone' => 'muted', 'bar' => 'bg-[#e8c27a]'],
    ];
    $milestones = [
        ['t' => 'Mayura Florals Poruwa Deposit', 'sub' => 'Stage 1 Floral Procurement', 'due' => 'Due in 3 Days (Oct 24, 2025)', 'due_tone' => 'text-[#c47a14]', 'amt' => 85000, 'badge' => ['gold', 'Action Required'], 'icon' => 'alarm-clock'],
        ['t' => 'Heritance 2nd Ballroom Installment', 'sub' => 'Nuwara Eliya Banquet Hall prep', 'due' => 'Due Dec 01, 2025', 'due_tone' => 'text-muted', 'amt' => 350000, 'badge' => ['gray', 'Pending Approval'], 'icon' => 'building'],
        ['t' => 'Golden Moments Final Balance', 'sub' => 'Full 4K Cinema & Luxury Leather Albums', 'due' => 'Condition: Upon Raw Cut Approval', 'due_tone' => 'text-muted', 'amt' => 148000, 'badge' => ['gold', 'Escrow Locked'], 'icon' => 'lock'],
    ];
    $rows = [
        ['d' => 'Heritance Nuwara Eliya Advance Booking', 'ref' => 'HTE-COL-99214 • Ballroom & 15 Suite Vouchers', 'icon' => 'building', 'cat' => 'Venue & Food', 'vendor' => 'Heritance Hotels Sri Lanka', 'date' => 'Oct 02, 2025', 'amt' => 750000, 'status' => 'paid'],
        ['d' => 'Drone Cinematography & Poruwa Shoot Advance', 'ref' => 'GM-2025-04 • Dual Venue Photography Team', 'icon' => 'camera', 'cat' => 'Photography', 'vendor' => 'Golden Moments Cinema', 'date' => 'Oct 08, 2025', 'amt' => 315000, 'status' => 'paid'],
        ['d' => 'Golden Moments Post-Production Hold', 'ref' => 'Smart Contract Escrow • Auto-releases upon 4K Teaser delivery', 'icon' => 'lock', 'cat' => 'Escrow Protected', 'vendor' => 'Golden Moments Cinema', 'date' => 'Pending Cut', 'amt' => 148000, 'status' => 'escrow'],
        ['d' => 'Kandyan Osariya Embroidery & Bridal Dressing', 'ref' => 'SPB-883 • Pure Gold Thread Work & Hair Styling Trial', 'icon' => 'sparkles', 'cat' => 'Bridal & Attire', 'vendor' => 'Studio Purna Bridal', 'date' => 'Oct 14, 2025', 'amt' => 160000, 'status' => 'paid'],
        ['d' => 'Carved Wooden Poruwa & Upcountry Jasmine Decor', 'ref' => 'MB-3310 • Natural Nuwara Eliya Fresh Cut Florals', 'icon' => 'flower', 'cat' => 'Florals & Poruwa', 'vendor' => 'Mayura Botanical Art', 'date' => 'Oct 24, 2025', 'amt' => 85000, 'status' => 'due', 'warn' => true],
        ['d' => 'Heritance Nuwara Eliya - 2nd Catering Installment', 'ref' => 'HTE-COL-99215 • 180 Guests Gala Dinner & Evening Bar', 'icon' => 'utensils', 'cat' => 'Venue & Food', 'vendor' => 'Heritance Hotels Sri Lanka', 'date' => 'Dec 01, 2025', 'amt' => 350000, 'status' => 'pending'],
    ];
    $status = [
        'paid' => ['green', 'Deposit Paid', 'circle-check'], 'escrow' => ['gold', 'Escrow Protected', 'shield'],
        'due' => ['gold', 'Pending Due', 'clock'], 'pending' => ['gold', 'Pending Due', 'clock'],
    ];
    $lkr = fn ($n) => number_format($n);
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="budget-hub">

    <p class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink">
        <x-ws.icon name="landmark" :size="11" /> Financial Ledger &amp; Currency Controls (LKR)
        <span class="font-medium normal-case tracking-normal text-muted">• Auto-synced with Escrow Shield</span>
    </p>

    <x-ws.page-header title="Wedding Budget & Expense Hub"
        subtitle="Track overall wedding allocation, committed vendor contracts, and paid installments in Sri Lankan Rupees (LKR) across the Nuwara Eliya Poruwa & Colombo Grand Gala.">
        <x-ws.btn icon="download" onclick="showToast('Generating PDF report…', 'info')">Export PDF Report</x-ws.btn>
        <x-ws.btn variant="gold" icon="sparkles" href="{{ \Illuminate\Support\Facades\Route::has('workspace.budget.recommendations') ? route('workspace.budget.recommendations') : '#' }}">Recommendations</x-ws.btn>
        <x-ws.btn icon="sliders" onclick="showToast('Opening allocation editor…', 'info')">Edit Allocations</x-ws.btn>
        <x-ws.btn variant="primary" icon="plus" size="lg" id="open-expense">Add New Expense</x-ws.btn>
    </x-ws.page-header>

    {{-- KPI row --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ws.stat-card label="Total Budget Allocated" prefix="LKR" value="3,500,000" icon="banknote" iconTone="gold" :progress="70" sub="Set for Heritance & Grand Reception" />
        <x-ws.stat-card label="Committed Contracts" prefix="LKR" value="2,450,000" icon="tag" iconTone="rose" valueTone="ink">
            <x-ws.badge tone="gold" class="mt-2 normal-case">7 Active Vendor Deeds</x-ws.badge>
            <p class="mt-1.5 text-[10.5px] text-muted">Formal digital agreements signed</p>
        </x-ws.stat-card>
        <x-ws.stat-card label="Actual Payments Cleared" prefix="LKR" value="1,225,000" icon="circle-check" iconTone="green" valueTone="green" :progress="50" progressTone="green" sub="Advance deposits paid via Escrow" />
        <x-ws.stat-card label="Remaining Unallocated" prefix="LKR" value="1,050,000" icon="wallet" iconTone="gold" valueTone="gold">
            <x-ws.badge tone="green" class="mt-2 normal-case">Safe Liquidity Buffer</x-ws.badge>
            <p class="mt-1.5 text-[10.5px] text-muted">LKR 350,000 earmarked contingencies</p>
        </x-ws.stat-card>
    </div>

    {{-- Allocation + milestones --}}
    <div class="grid gap-5 lg:grid-cols-[1.65fr_1fr]">
        <x-ws.card class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <x-ws.section-title bar title="Category Allocation & Cap Limits" sub="Target caps vs contractually signed sums" />
                <x-ws.badge tone="gold" class="normal-case">5 Core Domains</x-ws.badge>
            </div>
            <div class="mt-5 space-y-5">
                @foreach ($categories as $c)
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[12px]">
                            <p class="flex items-center gap-2 font-semibold text-ink">{{ $c['name'] }} <x-ws.badge tone="gray" class="normal-case font-medium">{{ $c['tag'] }}</x-ws.badge></p>
                            <p class="font-semibold text-wine-dark">LKR {{ $lkr($c['amt']) }} <span class="font-normal text-muted">/ {{ $lkr($c['cap']) }}</span></p>
                        </div>
                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#f1e4e1]"><div class="h-full rounded-full {{ $c['bar'] }}" style="width: {{ $c['pct'] }}%"></div></div>
                        <div class="mt-1 flex items-center justify-between text-[10.5px]">
                            <span class="text-muted">{{ $c['vendor'] }}</span>
                            <span class="font-medium {{ ['green' => 'text-[#2f7544]', 'gold' => 'text-[#8a6410]', 'muted' => 'text-ink'][$c['note_tone']] }}">{{ $c['note'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-5 flex items-center justify-between rounded-lg bg-[#fbf3f1] px-4 py-2.5 text-[11px]">
                <span class="inline-flex items-center gap-2 font-semibold text-ink"><x-ws.icon name="shield-check" :size="13" class="text-[#a77a1f]" /> Overall planned contingency reserve remains intact.</span>
                <span class="font-semibold text-wine-dark">10% Buffer Intact</span>
            </div>
        </x-ws.card>

        <x-ws.card class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <x-ws.section-title bar title="Payment Milestones" sub="Contractual due dates & Escrow schedule" />
                <x-ws.icon name="calendar" :size="16" class="text-muted" />
            </div>
            <div class="mt-5 space-y-3">
                @foreach ($milestones as $m)
                    <div class="flex items-center gap-3 rounded-xl bg-[#fbf3f1] p-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#8a6410]"><x-ws.icon :name="$m['icon']" :size="14" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[12px] font-semibold text-ink">{{ $m['t'] }}</p>
                            <p class="truncate text-[10.5px] text-muted">{{ $m['sub'] }}</p>
                            <p class="text-[10.5px] font-medium {{ $m['due_tone'] }}">{{ $m['due'] }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[13px] font-bold text-wine-dark">LKR {{ $lkr($m['amt']) }}</p>
                            <x-ws.badge :tone="$m['badge'][0]" class="mt-1 normal-case">{{ $m['badge'][1] }}</x-ws.badge>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-5 flex items-center gap-2 border-t border-line/60 pt-3 text-[10.5px] text-muted"><x-ws.icon name="circle-check" :size="12" class="text-[#2f7544]" /> All funds securely escrowed via Commercial Bank of Ceylon</p>
        </x-ws.card>
    </div>

    {{-- Ledger --}}
    <x-ws.card class="overflow-hidden">
        <div class="space-y-4 p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <x-ws.section-title title="Financial Transactions & Receipts Ledger" sub="Audited payment history, electronic invoices, and pending disbursements" />
                <div class="inline-flex rounded-lg bg-chip p-1 text-[11px] font-medium" id="ledger-tabs">
                    @foreach (['all' => 'All Records (14)', 'paid' => 'Paid Cleared (8)', 'pending' => 'Pending Due (4)', 'escrow' => 'Escrow Shielded (2)'] as $k => $label)
                        <button type="button" data-ledger-tab="{{ $k }}" class="rounded-md px-3 py-1.5 transition {{ $k === 'all' ? 'bg-white text-ink shadow-2xs' : 'text-muted hover:text-wine' }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-[1fr_auto_auto_auto]">
                <label class="relative"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="14" /></span>
                    <input id="ledger-search" type="search" placeholder="Search by vendor, invoice reference, or item..." class="h-10 w-full rounded-lg border border-transparent bg-field pl-9 pr-3 text-[12px] outline-none placeholder:text-muted-2 focus:border-wine/40 focus:bg-white"></label>
                <select class="h-10 rounded-lg bg-field px-3 text-[11.5px] outline-none sm:min-w-44"><option>All Expense Categories</option></select>
                <select class="h-10 rounded-lg bg-field px-3 text-[11.5px] outline-none sm:min-w-32"><option>All Statuses</option></select>
                <button type="button" id="ledger-reset" class="inline-flex h-10 items-center gap-1.5 px-2 text-[11px] font-medium text-wine-dark hover:underline"><x-ws.icon name="rotate" :size="12" /> Reset Filters</button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-left text-[12px]">
                <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                    <tr><th class="px-6 py-3">Expense Description</th><th class="px-3 py-3">Category</th><th class="px-3 py-3">Associated Vendor</th><th class="px-3 py-3">Payment Date</th><th class="px-3 py-3 text-right">Amount (LKR)</th><th class="px-3 py-3">Status</th><th class="px-3 py-3 text-center">Receipt</th><th class="px-6 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody id="ledger-body" class="divide-y divide-line/60">
                    @foreach ($rows as $r)
                        <tr data-status="{{ $r['status'] === 'due' ? 'pending' : $r['status'] }}" class="transition hover:bg-[#fff8f6]">
                            <td class="px-6 py-3.5"><div class="flex items-center gap-3"><x-ws.icon :name="$r['icon']" :size="15" class="text-[#8a6410]" /><div><p class="font-semibold text-ink">{{ $r['d'] }}</p><p class="text-[10.5px] text-muted">Ref: {{ $r['ref'] }}</p></div></div></td>
                            <td class="px-3"><x-ws.badge :tone="$r['status'] === 'escrow' ? 'gold' : 'gray'" class="normal-case font-medium">{{ $r['cat'] }}</x-ws.badge></td>
                            <td class="px-3 font-medium text-ink">{{ $r['vendor'] }}</td>
                            <td class="px-3 {{ !empty($r['warn']) ? 'font-semibold text-[#c47a14]' : 'text-muted' }}">{{ $r['date'] }}</td>
                            <td class="px-3 text-right font-bold text-wine-dark">LKR {{ $lkr($r['amt']) }}</td>
                            <td class="px-3"><x-ws.badge :tone="$status[$r['status']][0]" :icon="$status[$r['status']][2]" class="normal-case">{{ $status[$r['status']][1] }}</x-ws.badge></td>
                            <td class="px-3 text-center"><button type="button" class="rounded-md p-1.5 text-muted hover:bg-chip hover:text-wine" title="Download receipt"><x-ws.icon name="receipt" :size="14" /></button></td>
                            <td class="px-6 text-right">
                                @if ($r['status'] === 'due')
                                    <button type="button" onclick="showToast('Redirecting to secure escrow checkout…', 'info')" class="rounded-md bg-wine-dark px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-wine-hover">Pay Now</button>
                                @else
                                    <span class="inline-flex gap-1 text-muted"><button type="button" class="rounded-md p-1.5 hover:bg-chip hover:text-wine"><x-ws.icon name="eye" :size="14" /></button><button type="button" class="rounded-md p-1.5 hover:bg-chip hover:text-wine"><x-ws.icon :name="$r['status'] === 'escrow' ? 'shield' : 'pen'" :size="14" /></button></span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 bg-[#fbf1ef] px-6 py-3 text-[11px] text-muted sm:flex-row">
            <span>Showing 6 of 14 verified ledger transactions <span class="mx-1">•</span> Sum of visible rows: <b class="text-ink" id="ledger-sum">LKR 1,808,000</b></span>
            <x-ws.pagination :pages="2" />
        </div>
    </x-ws.card>

    {{-- Add expense modal --}}
    <div id="expense-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
        <form id="expense-form" class="w-full max-w-md rounded-2xl border border-line bg-white p-6 shadow-2xl">
            <div class="mb-4 flex items-center justify-between"><h3 class="font-serif text-xl font-semibold text-wine-dark">Add New Expense</h3>
                <button type="button" data-close class="rounded-full p-1.5 text-muted hover:bg-chip"><x-ws.icon name="x" :size="16" /></button></div>
            <div class="space-y-3 text-[12px]">
                <label class="block"><span class="mb-1 block font-semibold text-ink">Description</span><input required name="desc" class="h-10 w-full rounded-lg bg-field px-3 outline-none focus:ring-2 focus:ring-wine/15" placeholder="e.g. Bridal bouquet deposit"></label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="block"><span class="mb-1 block font-semibold text-ink">Vendor</span><input required name="vendor" class="h-10 w-full rounded-lg bg-field px-3 outline-none focus:ring-2 focus:ring-wine/15"></label>
                    <label class="block"><span class="mb-1 block font-semibold text-ink">Amount (LKR)</span><input required name="amount" type="number" min="0" class="h-10 w-full rounded-lg bg-field px-3 outline-none focus:ring-2 focus:ring-wine/15"></label>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2"><x-ws.btn variant="soft" data-close>Cancel</x-ws.btn><x-ws.btn variant="primary" type="submit">Save Expense</x-ws.btn></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const root = document.getElementById('budget-hub');
    const rows = () => [...root.querySelectorAll('#ledger-body tr')];
    const parse = (r) => Number(r.querySelector('td:nth-child(5)').textContent.replace(/[^0-9]/g, ''));
    function sum() { document.getElementById('ledger-sum').textContent = 'LKR ' + rows().filter(r => !r.classList.contains('hidden')).reduce((a, r) => a + parse(r), 0).toLocaleString(); }

    function apply() {
        const tab = root.querySelector('[data-ledger-tab].bg-white')?.dataset.ledgerTab || 'all';
        const q = document.getElementById('ledger-search').value.trim().toLowerCase();
        rows().forEach(r => r.classList.toggle('hidden', (tab !== 'all' && r.dataset.status !== tab) || (q && !r.textContent.toLowerCase().includes(q))));
        sum();
    }
    root.querySelectorAll('[data-ledger-tab]').forEach(b => b.addEventListener('click', () => {
        root.querySelectorAll('[data-ledger-tab]').forEach(x => { x.classList.remove('bg-white', 'text-ink', 'shadow-2xs'); x.classList.add('text-muted'); });
        b.classList.add('bg-white', 'text-ink', 'shadow-2xs'); b.classList.remove('text-muted'); apply();
    }));
    document.getElementById('ledger-search').addEventListener('input', apply);
    document.getElementById('ledger-reset').addEventListener('click', () => { document.getElementById('ledger-search').value = ''; root.querySelector('[data-ledger-tab="all"]').click(); });

    const modal = document.getElementById('expense-modal');
    const toggle = (open) => { modal.classList.toggle('hidden', !open); modal.classList.toggle('flex', open); };
    document.getElementById('open-expense').addEventListener('click', () => toggle(true));
    modal.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => toggle(false)));
    modal.addEventListener('click', (e) => e.target === modal && toggle(false));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && toggle(false));

    document.getElementById('expense-form').addEventListener('submit', (e) => {
        e.preventDefault();
        const f = new FormData(e.target);
        const tr = rows()[0].cloneNode(true);
        tr.dataset.status = 'pending';
        tr.querySelector('td:nth-child(1) p.font-semibold').textContent = f.get('desc');
        tr.querySelector('td:nth-child(1) p.text-muted').textContent = 'Ref: manual entry';
        tr.querySelector('td:nth-child(3)').textContent = f.get('vendor');
        tr.querySelector('td:nth-child(4)').textContent = 'Not scheduled';
        tr.querySelector('td:nth-child(5)').textContent = 'LKR ' + Number(f.get('amount')).toLocaleString();
        document.getElementById('ledger-body').prepend(tr);
        e.target.reset(); toggle(false); apply(); showToast('Expense added to ledger');
    });
})();
</script>
@endpush
