@extends('layouts.dashboard')

@section('title', 'Submit Verified Artisan Review — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    // Frontend only: sample data
    $metrics = [
        ['key' => 'punctuality', 'icon' => 'alarm-clock', 'title' => 'Astrological Poruwa Nekath Punctuality', 'sub' => 'Did the artisan strictly honor the sacred auspicious timing (09:24 AM Nekath) without causing ritual disruption?', 'label' => 'Exact Timing Preserved'],
        ['key' => 'artistry', 'icon' => 'palette', 'title' => 'Artistry, Direction & Cinematography', 'sub' => 'Nuanced lighting in misty ambient conditions, color grading, heirloom framing, drone captures, and composition.', 'label' => 'Masterful Lighting'],
        ['key' => 'family', 'icon' => 'users', 'title' => 'Family Courtesy & Traditional Protocol', 'sub' => 'Respectful etiquette with venerable elders, Buddhist monks, Gurunnanse astrologers, and Magul Bera drummers.', 'label' => 'Deep Cultural Reverence'],
        ['key' => 'delivery', 'icon' => 'package', 'title' => 'Final Delivery & Post-Production Quality', 'sub' => 'Delivery of 4K master highlight film, RAW archives on encrypted SSD, heirloom Italian leather albums, and schedule adherence.', 'label' => 'Delivered 14 Days Ahead'],
    ];
    $highlights = [['Poruwa Nekath Punctual', true], ['CAA Drone Approved', true], ['High-Res RAW Dailies', true], ['Discreet Ceremony Presence', true], ['Bilingual Crew (Sinhala & English)', true], ['Same-Day Edit (SDE)', false], ['Extended Evening Hours', false]];
    $photos = ['01 Poruwa Rituals', '02 Misty Portrait', '03 Magul Bera', '04 Nuptial Feast'];
@endphp

<div class="mx-auto max-w-[1180px] space-y-6" id="review-app">

    <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
        <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">Bride &amp; Groom Workspace <x-ws.icon name="chevron-right" :size="9" /> My Bookings <x-ws.icon name="chevron-right" :size="9" /> <b class="text-wine">#WS-BK-8921</b> <x-ws.icon name="chevron-right" :size="9" /> <span class="text-ink">Submit Verified Review</span></p>
        <p class="flex flex-wrap gap-2"><x-ws.badge tone="green" dot class="normal-case">Booking Verified</x-ws.badge><x-ws.badge tone="green" dot class="normal-case">100% Escrow Released</x-ws.badge><x-ws.badge tone="gold" dot class="normal-case">Review Window: 24 Days Remaining</x-ws.badge></p>
    </div>

    <x-ws.page-header eyebrow="Nuptial Dossier & Artisan Critique" title="Submit Verified Artisan Review & Experience Dossier"
        subtitle="Your candid feedback honors master Sri Lankan craftsmanship and anchors immutable proof of service quality, guiding future couples in commissioning sacred wedding vendors.">
        <x-ws.btn icon="clipboard-clock">View Audit Log</x-ws.btn><x-ws.btn icon="info">Review Guidelines</x-ws.btn>
    </x-ws.page-header>

    {{-- Artisan summary --}}
    <x-ws.card class="flex flex-col justify-between gap-4 p-5 lg:flex-row lg:items-center">
        <div class="flex items-center gap-4">
            <div class="relative size-16 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-[#b9803a] to-[#5c3a1a]"><x-bg-image src="images/vendors/kusal.jpg" /></div>
            <div>
                <p class="flex flex-wrap items-center gap-2"><span class="font-serif text-[20px] font-semibold text-wine-dark">Kusal Fernando</span><x-ws.badge tone="gold" class="normal-case">Master Artisan</x-ws.badge><x-ws.badge tone="gray" class="normal-case font-medium">Golden Moments Nuptial Cinematography</x-ws.badge></p>
                <p class="text-[11.5px] text-muted">Service Tier: <b class="text-ink">Royal Heritage Cinematic Tier (Poruwa Ceremony + Evening Grand Ballroom)</b></p>
                <p class="mt-0.5 flex flex-wrap gap-x-4 text-[10.5px] text-muted"><span class="inline-flex items-center gap-1"><x-ws.icon name="calendar" :size="11" /> December 18, 2024</span><span class="inline-flex items-center gap-1"><x-ws.icon name="map-pin" :size="11" /> Nuwara Eliya Grand Heritage Pavilion</span><span class="inline-flex items-center gap-1"><x-ws.icon name="receipt" :size="11" /> Ref: <b class="font-mono text-ink">WS-BK-8921</b></span></p>
            </div>
        </div>
        <div class="lg:text-right"><p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Settled Escrow Value</p><p class="font-serif text-[24px] font-semibold text-wine-dark">LKR 350,000</p><p class="text-[10.5px] text-[#2f7544]">Tax Invoiced &amp; Fully Cleared</p><x-ws.badge tone="gold" icon="badge-check" class="mt-1 normal-case">Verified Couple Review Eligible</x-ws.badge></div>
    </x-ws.card>

    <div class="grid items-start gap-5 lg:grid-cols-[1fr_300px]">
        <form class="space-y-5" id="review-form" onsubmit="return false">

            {{-- Criterion 1 --}}
            <x-ws.card class="p-6">
                <div class="flex items-start justify-between"><div><p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-gold-ink">Criterion 01</p><h2 class="font-serif text-[22px] font-semibold text-wine-dark">Overall Nuptial Experience</h2><p class="mt-1 max-w-lg text-[11.5px] text-muted">Reflect upon the artisan’s overall professionalism, poise during unforeseen delays, creative leadership, and emotional resonance captured.</p></div><x-ws.badge tone="gold" class="normal-case">Weight: 40%</x-ws.badge></div>
                <div class="mt-4 flex items-center justify-between rounded-xl bg-[#fbf3f1] px-5 py-4">
                    <div class="flex gap-1" data-stars="overall" role="radiogroup" aria-label="Overall rating">@for ($i = 1; $i <= 5; $i++)<button type="button" data-star="{{ $i }}" class="text-[#c9a24a] transition hover:scale-110" aria-label="{{ $i }} stars"><x-ws.icon name="star" :size="28" class="fill-[#e0a030] text-[#e0a030]" /></button>@endfor</div>
                    <div class="text-right"><p class="font-serif text-[28px] font-semibold text-wine-dark"><span id="overall-score">5.0</span> <span class="text-base text-muted">/ 5.0</span></p><p class="text-[10px] font-bold uppercase tracking-[.04em] text-[#8a6410]" id="overall-label">Exceptional &amp; Flawless Heritage Execution</p></div>
                </div>
            </x-ws.card>

            {{-- Criterion 2 --}}
            <x-ws.card class="p-6">
                <div class="flex items-start justify-between"><div><p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-gold-ink">Criterion 02</p><h2 class="font-serif text-[22px] font-semibold text-wine-dark">Specialized Nuptial Quality Metrics</h2><p class="mt-1 max-w-lg text-[11.5px] text-muted">Detailed metrics uniquely calibrated for traditional Sri Lankan nuptials, cultural ceremonies, and high-fidelity archival deliveries.</p></div><span class="text-[10px] text-muted">4 Core Dimensions</span></div>
                <div class="mt-4 space-y-3">
                    @foreach ($metrics as $m)
                        <div class="flex flex-col justify-between gap-3 rounded-xl bg-[#fbf3f1] px-4 py-3.5 sm:flex-row sm:items-center">
                            <div class="flex gap-3"><x-ws.icon :name="$m['icon']" :size="16" class="mt-0.5 shrink-0 text-[#8a6410]" /><div><p class="text-[13px] font-bold text-ink">{{ $m['title'] }}</p><p class="max-w-md text-[10.5px] leading-relaxed text-muted">{{ $m['sub'] }}</p></div></div>
                            <div class="flex shrink-0 items-center gap-3"><span class="text-[10px] font-semibold text-[#2f7544]">{{ $m['label'] }}</span>
                                <div class="flex" data-stars="{{ $m['key'] }}">@for ($i = 1; $i <= 5; $i++)<button type="button" data-star="{{ $i }}" aria-label="{{ $i }} stars"><x-ws.icon name="star" :size="16" class="fill-[#e0a030] text-[#e0a030]" /></button>@endfor</div></div>
                        </div>
                    @endforeach
                </div>
            </x-ws.card>

            {{-- Criterion 3 --}}
            <x-ws.card class="p-6">
                <div class="flex items-start justify-between"><div><p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-gold-ink">Criterion 03</p><h2 class="font-serif text-[22px] font-semibold text-wine-dark">Written Testimonial &amp; Nuptial Chronicle</h2></div><x-ws.badge tone="green" icon="badge-check" class="normal-case">Verified Badge Eligible</x-ws.badge></div>
                <label class="mt-4 block"><span class="text-[11px] font-bold text-ink">Review Title &amp; Essence Summary</span><input id="r-title" value="Breathtaking Heirloom Artistry — Honored Our Auspicious Nekath with Serene Precision" class="mt-1.5 h-11 w-full rounded-lg bg-[#fbf3f1] px-3 text-[12.5px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15"></label>
                <p class="mt-1 text-[10px] text-muted">Highlight the defining memory or quality that future couples should immediately know.</p>
                <div class="mt-4 flex items-center justify-between"><span class="text-[11px] font-bold text-ink">Comprehensive Nuptial Review</span><x-ws.badge tone="green" class="normal-case"><span id="word-count">184</span> Words (Min. 50 met)</x-ws.badge></div>
                <div class="mt-1.5 overflow-hidden rounded-lg bg-[#fbf3f1]">
                    <div class="flex items-center gap-3 border-b border-line/70 px-3 py-2 text-muted"><x-ws.icon name="bold" :size="13" /><x-ws.icon name="italic" :size="13" /><x-ws.icon name="quote" :size="13" /><span class="text-[10px]">Focus areas: Poruwa rituals, family poise, Nuwara Eliya light dynamics, delivery punctuality</span></div>
                    <textarea id="r-body" rows="9" class="w-full resize-y bg-transparent px-4 py-3 text-[12.5px] leading-relaxed text-ink outline-none">Kusal and his cinema team delivered an experience that transcended standard wedding photography. At our Nuwara Eliya Poruwa ceremony, the exact 09:24 AM Nekath timing was respected without the slightest rustle or awkward flash. His team moved among our elderly relatives and the Magul Bera drummers with extraordinary courtesy and quiet poise.

When the afternoon highland mist rolled over the tea terrace, Kusal’s artistic mastery came alive—using ambient lanterns and natural silhouettes to capture cinematic, heirloom frames that made Claire and both our families weep with joy. The 4K master highlight film arrived on encrypted storage 14 days ahead of schedule, with exquisite sound design capturing our Jayamangala Gatha recitations in pristine fidelity.</textarea>
                </div>
                <p class="mt-4 text-[11px] font-bold text-ink">Nuptial Signature Highlights <span class="font-normal text-muted">(Select all that apply)</span></p>
                <div class="mt-2 flex flex-wrap gap-2" id="highlights">
                    @foreach ($highlights as [$h, $on])
                        <button type="button" aria-pressed="{{ $on ? 'true' : 'false' }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-semibold transition {{ $on ? 'bg-wine-dark text-white' : 'bg-[#f1e6e3] text-[#4e3c42] hover:bg-[#ead9d5]' }}"><x-ws.icon :name="$on ? 'check' : 'plus'" :size="11" />{{ $h }}</button>
                    @endforeach
                </div>
            </x-ws.card>

            {{-- Criterion 4 --}}
            <x-ws.card class="p-6">
                <div class="flex items-start justify-between"><div><p class="text-[9.5px] font-bold uppercase tracking-[.1em] text-gold-ink">Criterion 04</p><h2 class="font-serif text-[22px] font-semibold text-wine-dark">Nuptial Photos &amp; Artisan Work Proof</h2><p class="mt-1 max-w-lg text-[11.5px] text-muted">Couples who share authentic photos earn a permanent “Verified Gallery Contributor” seal. You may upload up to 6 high-resolution moments.</p></div><span class="text-[10px] text-muted"><span id="photo-count">4</span> of 6 Uploaded</span></div>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6" id="photo-grid">
                    @foreach ($photos as $i => $p)
                        <figure class="relative aspect-[4/5] overflow-hidden rounded-lg bg-gradient-to-br {{ ['from-[#b9803a] to-[#5c3a1a]', 'from-[#5a6b4f] to-[#2d3a2a]', 'from-[#a03a4a] to-[#4a1424]', 'from-[#8a6a4a] to-[#3d2a1c]'][$i] }}"><figcaption class="absolute inset-x-0 bottom-0 bg-black/55 px-2 py-1 text-[9px] font-medium text-white">{{ $p }}</figcaption></figure>
                    @endforeach
                    @foreach ([5 => ['camera', 'Add Photo', 'Slot 5'], 6 => ['upload', 'Add Photo', 'Slot 6']] as $n => [$ic, $t, $s])
                        <button type="button" data-add-photo class="flex aspect-[4/5] flex-col items-center justify-center gap-1 rounded-lg bg-[#fbf3f1] text-[10px] text-muted transition hover:bg-[#f6e8e5] hover:text-wine"><x-ws.icon :name="$ic" :size="18" /><b class="text-ink">{{ $t }}</b>{{ $s }}</button>
                    @endforeach
                </div>
                <p class="mt-3 flex justify-between text-[10px] text-muted"><span>Supported: JPG, PNG, HEIC up to 10MB each. Color calibrated for WebGL viewing.</span><span class="font-semibold text-[#8a6410]">Automatic EXIF copyright preservation</span></p>
            </x-ws.card>

            {{-- Privacy --}}
            <x-ws.card class="p-6">
                <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Privacy, Identity &amp; Authenticity Protocol</h2>
                <p class="text-[11.5px] text-muted">Your review will be cryptographically registered in the WeddingSphere Nuptial Ledger. Choose how your identity appears publicly.</p>
                <div class="mt-4 space-y-2.5">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-[#fff5f3] px-4 py-3 ring-1 ring-wine/10"><input type="radio" name="identity" checked class="mt-1 accent-[#732f46]"><span><b class="text-[12.5px] text-ink">Display our verified couple names (Claire &amp; Julian Jayawardena)</b><br><span class="text-[10.5px] font-medium text-[#8a6410]">Recommended: Carries greatest authority on the artisan’s official profile dossier.</span></span></label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-[#fbf3f1] px-4 py-3"><input type="radio" name="identity" class="mt-1 accent-[#732f46]"><span><b class="text-[12.5px] text-ink">Display anonymous couple initials (C. &amp; J. — Nuwara Eliya)</b><br><span class="text-[10.5px] text-muted">Protects public privacy while preserving official verified booking badge.</span></span></label>
                </div>
                <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-xl bg-[#fdf1d6] px-4 py-3 text-[11.5px] leading-relaxed text-[#6b4c0a]"><input type="checkbox" id="certify" checked class="mt-0.5 size-4 shrink-0 accent-[#732f46]"><span>I solemnly certify that this review represents our genuine nuptial experience on December 18, 2024 at Nuwara Eliya Grand Heritage Pavilion, and that no undisclosed kickback, rebate, or discount was solicited or received.</span></label>
                <p class="mt-3 flex items-start gap-2 rounded-lg bg-[#fdf1d6] px-4 py-2.5 text-[10.5px] text-[#7a5a14]"><x-ws.icon name="shield" :size="13" class="mt-0.5 shrink-0" /><span><b>WeddingSphere Integrity Protocol:</b> All submitted verified reviews undergo an automated metadata check and a standard 24–48 hour WeddingSphere editorial audit before going public on the artisan directory.</span></p>
            </x-ws.card>

            <div class="flex flex-col items-stretch justify-between gap-3 sm:flex-row sm:items-center">
                <a href="{{ \Illuminate\Support\Facades\Route::has('workspace.bookings.index') ? route('workspace.bookings.index') : (\Illuminate\Support\Facades\Route::has('workspace.bookings.invoices') ? route('workspace.bookings.invoices') : '#') }}" class="inline-flex items-center gap-1.5 text-[12px] font-medium text-muted hover:text-wine"><x-ws.icon name="arrow-left" :size="13" /> Cancel &amp; Return to Bookings</a>
                <div class="flex gap-2"><x-ws.btn size="lg" onclick="showToast('Draft saved')">Save Draft</x-ws.btn><x-ws.btn size="lg" variant="primary" icon="circle-check" id="submit-review">Submit Verified Review</x-ws.btn></div>
            </div>
        </form>

        {{-- Live preview --}}
        <aside class="space-y-4 lg:sticky lg:top-20">
            <x-ws.card class="p-4">
                <div class="flex items-center justify-between"><p class="inline-flex items-center gap-1.5 text-[9.5px] font-bold uppercase tracking-[.08em] text-gold-ink"><x-ws.icon name="eye" :size="12" /> Public Preview</p><x-ws.badge tone="green" class="normal-case">Live Simulation</x-ws.badge></div>
                <div class="mt-3 rounded-xl bg-[#fbf3f1] p-4">
                    <div class="flex items-center justify-between"><p class="flex items-center gap-2 text-[12px] font-bold text-ink"><x-ws.avatar name="Claire Julian" size="8" tone="rose" /><span>Claire &amp; Julian<br><span class="text-[9.5px] font-normal text-muted">Dec 2024 • Nuwara Eliya</span></span></p><x-ws.badge tone="green" icon="badge-check" class="normal-case">Verified Couple</x-ws.badge></div>
                    <p class="mt-3 flex items-center gap-1 text-[12px] font-bold text-ink"><span id="pv-stars" class="flex">@for ($i = 0; $i < 5; $i++)<x-ws.icon name="star" :size="12" class="fill-[#e0a030] text-[#e0a030]" />@endfor</span> <span id="pv-score">5.0</span></p>
                    <p class="mt-1.5 font-serif text-[15px] font-semibold leading-snug text-wine-dark" id="pv-title">“Breathtaking Heirloom Artistry — Honored Our Auspicious Nekath with Serene Precision”</p>
                    <p class="mt-1.5 line-clamp-4 text-[10.5px] leading-relaxed text-muted" id="pv-body"></p>
                    <p class="mt-2 flex flex-wrap gap-1.5"><x-ws.badge tone="gold" class="normal-case">Poruwa Nekath Punctual</x-ws.badge><x-ws.badge tone="gold" class="normal-case">CAA Drone Approved</x-ws.badge><x-ws.badge tone="gray" class="normal-case">+3 more</x-ws.badge></p>
                </div>
                <p class="mt-3 rounded-lg bg-[#fdf1d6] px-3 py-2 text-[10px] text-[#7a5a14]"><b>30-Day Revision Privilege</b><br>You may freely amend this review, update photos, or add newly delivered cinema highlight clips for up to <b>30 days</b> following publication.</p>
            </x-ws.card>
            <x-ws.card class="flex items-center gap-3 p-3.5 text-[10px] text-muted"><span class="flex size-8 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]"><x-ws.icon name="scale" :size="14" /></span><span><b class="text-[9px] uppercase tracking-[.06em] text-[#8a6410]">Sri Lankan Nuptial Charter</b><br>Compliant with National Consumer Protection &amp; Escrow Verification Laws</span></x-ws.card>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const labels = {1: 'Needs Improvement', 2: 'Below Expectations', 3: 'Good, With Room to Grow', 4: 'Excellent Heritage Service', 5: 'Exceptional & Flawless Heritage Execution'};
    const rating = {};

    function paint(group, value) {
        group.querySelectorAll('[data-star] svg').forEach((svg, i) => {
            const on = i < value;
            svg.classList.toggle('fill-[#e0a030]', on); svg.classList.toggle('text-[#e0a030]', on);
            svg.classList.toggle('fill-transparent', !on); svg.classList.toggle('text-[#d9c8b0]', !on);
        });
    }
    document.querySelectorAll('[data-stars]').forEach(group => {
        rating[group.dataset.stars] = 5;
        group.addEventListener('click', (e) => {
            const b = e.target.closest('[data-star]'); if (!b) return;
            const v = Number(b.dataset.star); rating[group.dataset.stars] = v; paint(group, v);
            if (group.dataset.stars === 'overall') {
                document.getElementById('overall-score').textContent = v.toFixed(1);
                document.getElementById('overall-label').textContent = labels[v];
                document.getElementById('pv-score').textContent = v.toFixed(1);
                document.querySelectorAll('#pv-stars svg').forEach((s, i) => { s.classList.toggle('fill-[#e0a030]', i < v); s.classList.toggle('text-[#e0a030]', i < v); s.classList.toggle('fill-transparent', i >= v); s.classList.toggle('text-[#d9c8b0]', i >= v); });
            }
        });
    });

    const title = document.getElementById('r-title'), body = document.getElementById('r-body');
    function sync() {
        document.getElementById('pv-title').textContent = '“' + title.value.trim() + '”';
        document.getElementById('pv-body').textContent = body.value.trim();
        const words = body.value.trim().split(/\s+/).filter(Boolean).length;
        document.getElementById('word-count').textContent = words;
    }
    title.addEventListener('input', sync); body.addEventListener('input', sync); sync();

    document.getElementById('highlights').addEventListener('click', (e) => {
        const b = e.target.closest('button'); if (!b) return;
        const on = b.getAttribute('aria-pressed') !== 'true'; b.setAttribute('aria-pressed', on);
        b.classList.toggle('bg-wine-dark', on); b.classList.toggle('text-white', on);
        b.classList.toggle('bg-[#f1e6e3]', !on); b.classList.toggle('text-[#4e3c42]', !on);
    });

    document.querySelectorAll('[data-add-photo]').forEach(b => b.addEventListener('click', () => {
        const picker = Object.assign(document.createElement('input'), { type: 'file', accept: 'image/jpeg,image/png,image/heic' });
        picker.onchange = () => { if (!picker.files[0]) return; b.className = 'flex aspect-[4/5] flex-col items-center justify-center rounded-lg bg-[#e8f1ea] text-[10px] font-semibold text-[#2f7544]'; b.textContent = picker.files[0].name.slice(0, 18); const c = document.getElementById('photo-count'); c.textContent = Number(c.textContent) + 1; };
        picker.click();
    }));

    document.getElementById('submit-review').addEventListener('click', () => {
        if (!document.getElementById('certify').checked) return showToast('Please certify the authenticity statement first', 'warning');
        showToast('Review submitted for editorial audit (24–48 hrs)');
    });
})();
</script>
@endpush
