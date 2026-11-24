@extends('layouts.dashboard')

@section('title', 'Digital Invitation Studio — WeddingSphere')
@section('nav', 'Guest Management')

@section('content')
@php
    // Frontend only: sample data
    $themes = [
        ['key' => 'kandyan', 'name' => 'Royal Kandyan Gold Foil', 'sub' => 'Burgundy, temple jasmine motifs', 'icon' => 'star', 'swatch' => 'bg-gradient-to-r from-[#7a2f46] to-[#5a1f33]', 'accent' => '#732f46'],
        ['key' => 'ceylon', 'name' => 'Ceylon Botanical Estate', 'sub' => 'Muted emerald, tea ferns', 'icon' => 'flower', 'swatch' => 'bg-gradient-to-r from-[#1f5a2c] to-[#2f7544]', 'accent' => '#1f5a2c'],
        ['key' => 'ivory', 'name' => 'Warm Ivory Wax Seal', 'sub' => 'Blind deboss, quiet luxury', 'icon' => 'mail', 'swatch' => 'bg-[#e9dedb]', 'accent' => '#8a6a4a'],
        ['key' => 'twilight', 'name' => 'Coastal Twilight Poruwa', 'sub' => 'Midnight indigo & rose gold', 'icon' => 'sparkles', 'swatch' => 'bg-gradient-to-r from-[#2b2b30] to-[#3a3a42]', 'accent' => '#2b2b30'],
    ];
    $events = [['music', 'Magul Bera & Guest Reception', 'Arrival of guests & ceremonial drummers', '08:45 AM', false], ['sparkles', 'Sacred Poruwa Rituals & Jayamangala Gatha', 'Auspicious Nekath at 09:24 AM sharp', '09:24 AM', true], ['utensils', 'Traditional Nuptial Feast & Champagne Toast', 'Sri Lankan banquet & high tea assortment', '11:30 AM', false], ['cake', 'Grand Evening Ballroom Gala & Dance', 'Cocktails, string quartet, dinner & midnight soiree', '06:30 PM', false]];
    $verses = [
        'poruwa' => 'Together with our families, we request the honour of your presence as we ascend the sacred Poruwa and unite our lives in marriage under the auspicious blessings of the Triple Gem and the joyful harmony of ancient traditions.',
        'romance' => 'Two hearts, one story. Join us among the misty hills of Nuwara Eliya as we begin our forever, surrounded by the people we love most.',
        'protocol' => 'The families of Senanayake and Jayawardena request the pleasure of your company at the solemnization of the marriage of their children.',
    ];
    $toggles = [['user-plus', 'Enable Plus-One Invitations', 'Allow nominated VIP guests to bring a companion', true], ['utensils', 'Dietary & Allergy Preference Survey', 'Captures Halal, Vegetarian, Vegan & strict allergies', true], ['mic', 'Guest Voice & Written Warm Wishes', 'Store sentimental audio blessing directly into album', true]];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5" id="studio-app">

    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
        <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">Guest List &amp; RSVPs <x-ws.icon name="chevron-right" :size="9" /> Digital Invitation Studio <x-ws.icon name="chevron-right" :size="9" /> <b class="text-wine">Live Customizer</b></p>
        <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#eaf3ec] px-3 py-1 text-[10px] font-medium text-[#2f7544]"><span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> Auto-sync enabled • Changes saved to Cloud Dossier</span>
    </div>

    <x-ws.page-header eyebrow="Interactive Editorial Suite" title="Digital Invitation Studio & Live Customizer" subtitle="Select heritage motifs, customize Poruwa & Gala ceremony typography, tailor bilingual wording, and inspect live desktop and mobile previews in real time.">
        <x-ws.btn variant="soft" icon="folder-open" onclick="showToast('Draft & assets saved')">Save Draft &amp; Assets</x-ws.btn>
        <x-ws.btn variant="gold" icon="mail" onclick="showToast('Test email sent to your inbox')">Send Test Email</x-ws.btn>
        <x-ws.btn variant="primary" iconRight="arrow-right" size="lg" href="{{ \Illuminate\Support\Facades\Route::has('workspace.guests.dispatch') ? route('workspace.guests.dispatch') : '#' }}">Review Recipients &amp; Dispatch</x-ws.btn>
    </x-ws.page-header>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,520px)_1fr]">

        {{-- ============ CONTROLS ============ --}}
        <div class="space-y-4">

            {{-- 1 Theme --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between"><h2 class="flex items-center gap-2.5 font-serif text-[16px] font-semibold text-wine-dark"><span class="flex size-6 items-center justify-center rounded-full bg-[#fdebc9] font-sans text-[11px] font-bold text-[#7a5a14]">1</span> Select Nuptial Template Theme</h2><span class="text-[9px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Heritage Edition</span></div>
                <div class="mt-4 grid grid-cols-2 gap-3" id="themes">
                    @foreach ($themes as $i => $t)
                        <button type="button" data-theme="{{ $t['key'] }}" data-accent="{{ $t['accent'] }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}" class="rounded-xl p-2.5 text-left transition {{ $i === 0 ? 'bg-wine-dark text-white shadow-md' : 'bg-[#fbf1ef] text-ink hover:bg-[#f6e6e3]' }}">
                            <span class="flex h-10 items-center justify-center rounded-lg {{ $t['swatch'] }} {{ $i === 0 ? 'ring-1 ring-white/30' : '' }}"><x-ws.icon :name="$t['icon']" :size="14" class="text-[#e8c27a]" /></span>
                            <span class="mt-2 block text-[11.5px] font-bold leading-tight">{{ $t['name'] }}</span><span class="block text-[10px] opacity-70">{{ $t['sub'] }}</span>
                        </button>
                    @endforeach
                </div>
            </x-ws.card>

            {{-- 2 Couple --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between"><h2 class="flex items-center gap-2.5 font-serif text-[16px] font-semibold text-wine-dark"><span class="flex size-6 items-center justify-center rounded-full bg-[#fdebc9] font-sans text-[11px] font-bold text-[#7a5a14]">2</span> Couple &amp; Ceremony Details</h2><x-ws.icon name="sliders" :size="14" class="text-muted" /></div>
                <div class="mt-4 grid gap-3 text-[11px] sm:grid-cols-2">
                    @foreach ([['bride', 'Bride’s Full Lineage Name', 'Claire Althea Senanayake', 'user'], ['groom', 'Groom’s Full Lineage Name', 'Julian David Jayawardena', 'user'], ['nekath', 'Auspicious Nekath Poruwa', 'Poruwa Ritual at 09:24 AM', 'clock'], ['gala', 'Gala Banquet Start', 'Banquet & Gala at 06:30 PM', 'utensils']] as [$id, $l, $v, $ic])
                        <label class="block"><span class="mb-1 block text-muted">{{ $l }}</span><span class="relative block"><x-ws.icon :name="$ic" :size="13" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted" /><input id="f-{{ $id }}" value="{{ $v }}" class="h-10 w-full rounded-lg bg-[#fbf1ef] pl-9 pr-3 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15"></span></label>
                    @endforeach
                    <label class="block sm:col-span-2"><span class="mb-1 block text-muted">Solemnization &amp; Banquet Venue</span><span class="relative block"><x-ws.icon name="map-pin" :size="13" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted" /><input id="f-venue" value="The Grand Heritage Pavilion, Pedro Estate, Nuwara Eliya" class="h-10 w-full rounded-lg bg-[#fbf1ef] pl-9 pr-3 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15"></span></label>
                </div>
            </x-ws.card>

            {{-- 3 Verse --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between"><h2 class="flex items-center gap-2.5 font-serif text-[16px] font-semibold text-wine-dark"><span class="flex size-6 items-center justify-center rounded-full bg-[#fdebc9] font-sans text-[11px] font-bold text-[#7a5a14]">3</span> Invitation Verse &amp; Blessing</h2><span class="text-[9px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Sinhala &amp; English</span></div>
                <div class="mt-4 grid grid-cols-3 rounded-lg bg-[#f4e8e5] p-1 text-[11px] font-medium" id="verse-tabs">
                    @foreach (['poruwa' => 'Traditional Poruwa', 'romance' => 'Modern Romance', 'protocol' => 'High Protocol'] as $k => $l)<button type="button" data-verse="{{ $k }}" class="rounded-md py-1.5 transition {{ $k === 'poruwa' ? 'bg-white text-ink shadow-2xs' : 'text-muted hover:text-wine' }}">{{ $l }}</button>@endforeach
                </div>
                <textarea id="f-verse" rows="4" class="mt-3 w-full resize-none rounded-lg bg-[#fbf1ef] px-3.5 py-3 text-[12px] leading-relaxed text-ink outline-none focus:ring-2 focus:ring-wine/15">{{ $verses['poruwa'] }}</textarea>
            </x-ws.card>

            {{-- 4 Typography --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between"><h2 class="flex items-center gap-2.5 font-serif text-[16px] font-semibold text-wine-dark"><span class="flex size-6 items-center justify-center rounded-full bg-[#fdebc9] font-sans text-[11px] font-bold text-[#7a5a14]">4</span> Typography &amp; Metallic Accents</h2><x-ws.icon name="palette" :size="14" class="text-muted" /></div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <label class="block"><span class="mb-1 block text-[10.5px] text-muted">Display Font Pairing</span><select id="f-font" class="h-12 w-full rounded-lg bg-[#fbf1ef] px-3 text-[12px] font-semibold text-ink outline-none"><option value="'Playfair Display', serif">Playfair — Garamond &amp; Inter</option><option value="Georgia, serif">Georgia — Classic Serif</option><option value="Inter, sans-serif">Inter — Modern Sans</option></select></label>
                    <div><span class="mb-1 block text-[10.5px] text-muted">Foil Finish</span><div class="flex h-12 items-center gap-2.5 rounded-lg bg-[#fbf1ef] px-3 text-[12px] font-semibold text-ink"><span class="size-5 rounded-full bg-gradient-to-br from-[#f3d98a] to-[#b98a2a]"></span> Champagne Gold <span class="ml-auto text-[10px] font-normal text-muted">Embossed 24k</span></div></div>
                </div>
                <div class="mt-3 flex items-center justify-between rounded-lg bg-[#fbf1ef] px-3.5 py-3"><div class="flex items-center gap-3"><span id="ink-dot" class="size-5 rounded-full bg-wine"></span><div><p class="text-[12px] font-bold text-ink">Imperial Silk Ink</p><p class="text-[10px] text-muted">Deep Royal Burgundy (<span id="ink-hex">#722F45</span>)</p></div></div><button type="button" class="text-[11px] font-semibold text-wine-dark hover:underline">Change Palette</button></div>
            </x-ws.card>

            {{-- 5 RSVP --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between"><h2 class="flex items-center gap-2.5 font-serif text-[16px] font-semibold text-wine-dark"><span class="flex size-6 items-center justify-center rounded-full bg-[#fdebc9] font-sans text-[11px] font-bold text-[#7a5a14]">5</span> RSVP Controls &amp; Logistics</h2><x-ws.icon name="list-checks" :size="14" class="text-muted" /></div>
                <div class="mt-4 space-y-2.5">
                    @foreach ($toggles as [$ic, $t, $d, $on])
                        <div class="flex items-center gap-3 rounded-xl bg-[#fbf1ef] px-3.5 py-3"><x-ws.icon :name="$ic" :size="15" class="shrink-0 text-wine" /><div class="min-w-0 flex-1"><p class="text-[12px] font-bold text-ink">{{ $t }}</p><p class="text-[10px] text-muted">{{ $d }}</p></div><x-pf-toggle :label="$t" :checked="$on" /></div>
                    @endforeach
                    <div class="flex items-center justify-between rounded-lg bg-[#f3e7e4] px-3.5 py-2.5 text-[11px]"><span class="inline-flex items-center gap-2 text-muted"><x-ws.icon name="calendar" :size="12" /> RSVP Cut-off Deadline:</span><b class="text-ink">Nov 15, 2025 (30 days prior)</b></div>
                </div>
            </x-ws.card>
        </div>

        {{-- ============ PREVIEW ============ --}}
        <div class="space-y-4 lg:sticky lg:top-20">
            <x-ws.card class="flex items-center justify-between px-4 py-2.5">
                <div class="flex items-center gap-3 text-[10.5px] text-muted"><span class="font-semibold uppercase tracking-[.04em]">Preview Surface:</span>
                    <div class="inline-flex rounded-lg bg-[#f4e8e5] p-0.5 text-[11px] font-medium" id="surface-tabs">
                        @foreach (['web' => ['monitor', 'Web Portal'], 'mobile' => ['smartphone', 'Mobile 390px'], 'email' => ['mail', 'Email HTML']] as $k => [$ic, $l])<button type="button" data-surface="{{ $k }}" class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 transition {{ $k === 'web' ? 'bg-white text-ink shadow-2xs' : 'text-muted hover:text-wine' }}"><x-ws.icon :name="$ic" :size="12" />{{ $l }}</button>@endforeach
                    </div>
                </div>
                <div class="flex gap-1.5"><button type="button" id="p-full" class="flex size-8 items-center justify-center rounded-lg bg-chip text-wine hover:bg-[#ecdcd9]" title="Fullscreen"><x-ws.icon name="maximize" :size="13" /></button><button type="button" id="p-reset" class="flex size-8 items-center justify-center rounded-lg bg-chip text-wine hover:bg-[#ecdcd9]" title="Reset"><x-ws.icon name="undo" :size="13" /></button></div>
            </x-ws.card>

            <x-ws.card class="overflow-hidden bg-[#f7f1ef] p-4 sm:p-6" id="preview-wrap">
                <div id="invite" class="relative mx-auto w-full rounded-lg border border-[#e8d5a8] bg-[#fffaf7] p-6 text-center shadow-lg transition-all duration-300 sm:p-8" style="max-width: 100%">
                    <span class="pointer-events-none absolute inset-2 rounded border border-[#e8c27a]/70"></span>
                    <span id="monogram" class="mx-auto flex size-14 items-center justify-center rounded-full border-2 border-[#e8c27a] bg-[#fdf1d6] font-serif text-xl font-semibold" data-ink>C &amp; J</span>
                    <p class="mt-3 text-[9px] font-bold uppercase tracking-[.14em] text-[#8a6410]">Auspicious Nuptials &amp; Sacred Poruwa Union</p>
                    <p class="mt-1 text-[10.5px] italic text-muted">Under the auspicious blessings of our parents, elders, and the Triple Gem</p>
                    <h3 id="pv-names" data-ink class="pv-font mt-3 font-serif text-[34px] font-semibold leading-tight sm:text-[40px]">Claire &amp; Julian</h3>
                    <p class="mt-1 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Senanayake &amp; Jayawardena Families</p>
                    <p id="pv-verse" class="mx-auto mt-4 max-w-md text-[12px] leading-relaxed text-ink"></p>

                    <div class="mx-auto mt-5 grid max-w-lg grid-cols-3 divide-x divide-[#ecd9d5] rounded-xl bg-[#fbf1ef] py-3 text-center">
                        <div><p class="text-[8.5px] font-bold uppercase tracking-[.1em] text-muted">Ceremony Day</p><p class="font-serif text-[15px] font-semibold text-ink">Thursday</p></div>
                        <div><p class="font-serif text-[30px] font-semibold leading-none" data-ink>18</p><p class="text-[8.5px] font-bold uppercase tracking-[.1em] text-muted">December 2025</p></div>
                        <div><p class="text-[8.5px] font-bold uppercase tracking-[.1em] text-muted">Location</p><p class="font-serif text-[15px] font-semibold text-ink">Nuwara Eliya</p></div>
                    </div>

                    <p class="mt-5 text-[9px] font-bold uppercase tracking-[.14em] text-[#8a6410]">Sacred Schedule of Events</p>
                    <ul class="mx-auto mt-2 max-w-lg space-y-1.5 text-left">
                        @foreach ($events as [$ic, $t, $d, $time, $hl])
                            <li @if ($hl) data-hl @endif class="flex items-center gap-3 rounded-lg px-3 py-2.5 {{ $hl ? 'bg-wine-dark text-white' : 'bg-[#fbf1ef] text-ink' }}"><x-ws.icon :name="$ic" :size="14" class="shrink-0 {{ $hl ? 'text-[#e8c27a]' : 'text-muted' }}" /><span class="min-w-0 flex-1"><b class="block text-[11.5px]">{{ $t }}</b><span class="text-[10px] opacity-70">{{ $d }}</span></span><b class="shrink-0 text-[11px]">{{ $time }}</b></li>
                        @endforeach
                    </ul>
                    <div class="mx-auto mt-3 flex max-w-lg items-center gap-3 rounded-lg bg-[#f3e7e4] px-3 py-2.5 text-left"><span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-wine-dark text-white"><x-ws.icon name="map-pin" :size="15" /></span><span class="min-w-0 flex-1"><b class="block text-[12px] text-ink">The Grand Heritage Pavilion</b><span id="pv-venue" class="text-[10px] text-muted">Pedro Tea Estate, Nuwara Eliya, Sri Lanka</span></span><span class="rounded-md bg-white px-2.5 py-1.5 text-[10px] font-semibold text-ink shadow-2xs">View Map &amp; Directions</span></div>
                    <p class="mt-5 text-[8.5px] font-bold uppercase tracking-[.14em] text-muted">Kindly reply by November 15, 2025</p>
                    <div class="mt-2 flex justify-center gap-2"><span id="pv-accept" class="rounded-lg bg-wine-dark px-5 py-2.5 text-[11.5px] font-semibold text-white">Accept with Pleasure</span><span class="rounded-lg bg-[#f1e4e1] px-5 py-2.5 text-[11.5px] font-semibold text-ink">Regretfully Decline</span></div>
                </div>
            </x-ws.card>

            <x-ws.card class="flex items-center justify-between gap-3 p-4">
                <div class="flex items-center gap-3"><span class="relative flex size-12 items-center justify-center rounded-xl bg-wine-dark text-white"><x-ws.icon name="mail" :size="20" /><span class="absolute -bottom-1 -right-1 flex size-5 items-center justify-center rounded-full bg-[#8a5a1d] text-[8px] font-bold ring-2 ring-white">WS</span></span><div><p class="flex items-center gap-2 text-[13px] font-bold text-ink">Virtual Envelope &amp; Wax Seal Liner <x-ws.badge tone="green" class="normal-case">Active</x-ws.badge></p><p class="max-w-md text-[10.5px] text-muted">Guests experience an animated 3D envelope flap opening with gold seal break upon visiting their unique guest link.</p></div></div>
                <x-ws.btn variant="soft" size="sm" onclick="showToast('Playing unboxing motion…', 'info')">Preview Unboxing Motion</x-ws.btn>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const $ = (id) => document.getElementById(id);
    const invite = $('invite');
    const verses = @json($verses);
    let accent = '#732f46';

    function ink() { invite.querySelectorAll('[data-ink]').forEach(el => el.style.color = accent); $('pv-accept').style.background = accent; invite.querySelectorAll('[data-hl]').forEach(el => el.style.background = accent); $('ink-dot').style.background = accent; $('ink-hex').textContent = accent.toUpperCase(); }

    function render() {
        const first = (v) => (v.trim().split(/\s+/)[0] || '');
        $('pv-names').textContent = first($('f-bride').value) + ' & ' + first($('f-groom').value);
        $('monogram').textContent = (first($('f-bride').value)[0] || 'C') + ' & ' + (first($('f-groom').value)[0] || 'J');
        $('pv-verse').textContent = $('f-verse').value;
        $('pv-venue').textContent = $('f-venue').value;
        invite.querySelectorAll('.pv-font').forEach(el => el.style.fontFamily = $('f-font').value);
        ink();
    }
    ['f-bride', 'f-groom', 'f-verse', 'f-venue', 'f-font'].forEach(id => $(id).addEventListener('input', render));

    // theme picker
    document.querySelectorAll('[data-theme]').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('[data-theme]').forEach(x => {
            const on = x === b; x.setAttribute('aria-pressed', on);
            x.classList.toggle('bg-wine-dark', on); x.classList.toggle('text-white', on); x.classList.toggle('shadow-md', on);
            x.classList.toggle('bg-[#fbf1ef]', !on); x.classList.toggle('text-ink', !on);
        });
        accent = b.dataset.accent; render();
    }));

    // verse tabs
    document.querySelectorAll('[data-verse]').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('[data-verse]').forEach(x => { const on = x === b; x.classList.toggle('bg-white', on); x.classList.toggle('text-ink', on); x.classList.toggle('shadow-2xs', on); x.classList.toggle('text-muted', !on); });
        $('f-verse').value = verses[b.dataset.verse]; render();
    }));

    // preview surface
    const widths = { web: '100%', mobile: '390px', email: '600px' };
    document.querySelectorAll('[data-surface]').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('[data-surface]').forEach(x => { const on = x === b; x.classList.toggle('bg-white', on); x.classList.toggle('text-ink', on); x.classList.toggle('shadow-2xs', on); x.classList.toggle('text-muted', !on); });
        invite.style.maxWidth = widths[b.dataset.surface];
    }));
    $('p-full').addEventListener('click', () => $('preview-wrap').requestFullscreen?.());
    $('p-reset').addEventListener('click', () => { document.querySelector('[data-theme="kandyan"]').click(); document.querySelector('[data-verse="poruwa"]').click(); document.querySelector('[data-surface="web"]').click(); showToast('Preview reset', 'info'); });

    render();
})();
</script>
@endpush
