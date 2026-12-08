@extends('layouts.guest')

@section('title', 'Claire & Julian — Your Invitation')

@section('content')
@php
    // Frontend only: sample data (in production this comes from the guest's invitation token)
    $itinerary = [
        ['08:45 AM', 'Highland Verandah', 'Magul Bera & Guest Reception', 'Ceremonial welcome with traditional Kandyan drummers and aromatic Ceylon Silver Tip tea.', false],
        ['09:24 AM', 'Subha Nekatha', 'Traditional Poruwa Rituals', 'Chanting of Jayamangala Gatha, exchange of rings, tying of the sacred Nuptial thread (Nool Banda), and water blessing.', true],
        ['11:30 AM', 'The Cedar Dining Hall', 'Nuptial Feast & Champagne Toast', 'Royal Sri Lankan banquet curated with highland ingredients, traditional sweetmeats, and vintage champagne toasts.', false],
        ['06:30 PM', 'Grand Ballroom', 'Evening Gala & Traditional Baila', 'Formal ballroom dancing followed by acoustic cello ensembles and late-night celebratory Baila.', false],
    ];
    $diets = ['Diabetic-Friendly / Low Sodium' => true, 'Pure Ceylon Vegetarian' => false, 'Vegan' => false, 'Strictly Halal' => false, 'Gluten / Celiac Free' => false, 'Nut Allergy' => false];
@endphp

<div class="mx-auto w-[min(1040px,100%-32px)] pb-14 pt-6" id="rsvp-app">

    {{-- Token strip --}}
    <div class="flex flex-col justify-between gap-1 rounded-lg bg-white px-4 py-2 text-[10px] shadow-2xs sm:flex-row sm:items-center">
        <p class="inline-flex items-center gap-2 font-bold uppercase tracking-[.06em] text-ink"><span class="size-1.5 rounded-full bg-[#2f9e5b]"></span><x-ws.icon name="shield-check" :size="12" class="text-[#2f7544]" /> Encrypted Guest Token Verified: <span class="font-mono text-wine">#LK-NE-7729-VIP</span></p>
        <p class="text-muted">Zero Sign-In Required <span class="mx-1">•</span> <b class="text-wine">Immediate RSVP Access</b></p>
    </div>

    {{-- Hero --}}
    <header class="mt-8 text-center">
        <span class="mx-auto flex size-16 items-center justify-center rounded-full border border-[#ecd9d5] bg-white font-serif text-[17px] font-semibold italic text-wine-dark shadow-sm">C&amp;J</span>
        <p class="mt-4 text-[9.5px] font-bold uppercase tracking-[.16em] text-[#8a6410]">Under the blessings of our parents &amp; the Sacred Triple Gem</p>
        <h1 class="mt-3 font-serif text-[40px] font-semibold leading-[1.1] text-wine-dark sm:text-[52px]">Claire Senanayake<br><span class="italic text-[#c08628]">&amp;</span> Julian Jayawardena</h1>
        <p class="mx-auto mt-4 inline-flex items-center gap-2 rounded-lg bg-[#fdebc9] px-4 py-2 text-[11.5px] text-[#6b4c0a]"><x-ws.icon name="sparkles" :size="13" /> Traditional Poruwa Ceremony at <b>09:24 AM</b> (Auspicious Nekath) • Thursday, December 18, 2025</p>

        <x-ws.card class="relative mx-auto mt-6 max-w-md overflow-hidden px-6 pb-5 pt-6">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#e0a030] via-wine-dark to-[#8a5a1d]"></div>
            <p class="text-[9px] font-bold uppercase tracking-[.14em] text-muted">Honorary Invitation</p>
            <p class="mt-1 font-serif text-[21px] font-semibold text-wine-dark">Welcome, Hon. Justice Mohan &amp; Swarna Ratnayake</p>
            <p class="mt-3 flex flex-wrap justify-center gap-2"><x-ws.badge tone="gold" icon="star" class="normal-case">VIP Table 01 — Presidential Heritage</x-ws.badge><x-ws.badge tone="gray" icon="users" class="normal-case">Party of 2 Formally Invited</x-ws.badge><x-ws.badge tone="green" icon="house" class="normal-case">Grand Heritage Pavilion Suite Reserved</x-ws.badge></p>
        </x-ws.card>
    </header>

    <div class="mt-10 grid items-start gap-5 lg:grid-cols-[360px_1fr]">

        {{-- Left --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold uppercase tracking-[.12em] text-[#8a6410]">Liturgical Order</p><h2 class="font-serif text-[20px] font-semibold text-wine-dark">Nuptial Itinerary</h2></div><x-ws.icon name="clock" :size="17" class="text-[#8a6410]" /></div>
                <ol class="relative mt-4 space-y-4 pl-5 before:absolute before:bottom-2 before:left-[5px] before:top-2 before:w-px before:bg-[#ecd9d5]">
                    @foreach ($itinerary as [$time, $where, $title, $desc, $hl])
                        <li class="relative {{ $hl ? 'rounded-lg bg-[#fbf1ef] p-3 -ml-3 pl-3' : '' }}">
                            <span class="absolute {{ $hl ? '-left-[17px]' : '-left-5' }} top-1.5 size-2.5 rounded-full {{ $hl ? 'bg-wine-dark ring-4 ring-[#f3dfdc]' : 'bg-[#e8c27a]' }}"></span>
                            <p class="flex items-center justify-between text-[10.5px]"><b class="text-wine">{{ $time }}</b><span class="text-muted">{{ $hl ? '' : $where }}</span>@if ($hl)<x-ws.badge tone="gold" class="normal-case">{{ $where }}</x-ws.badge>@endif</p>
                            <p class="mt-0.5 font-serif text-[14.5px] font-semibold {{ $hl ? 'text-wine-dark' : 'text-ink' }}">{{ $title }}</p>
                            <p class="text-[10.5px] leading-relaxed text-muted">{{ $desc }}</p>
                        </li>
                    @endforeach
                </ol>
            </x-ws.card>

            <x-ws.card class="p-5">
                <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold uppercase tracking-[.12em] text-[#8a6410]">Destination Details</p><h2 class="font-serif text-[20px] font-semibold text-wine-dark">The Grand Heritage Pavilion</h2><p class="text-[10.5px] text-muted">Pedro Estate Road, Nuwara Eliya 22200, Central Province</p></div><span class="flex size-9 items-center justify-center rounded-full bg-chip text-wine"><x-ws.icon name="map-pin" :size="15" /></span></div>
                <div class="relative mt-3 flex h-36 items-end justify-between overflow-hidden rounded-xl bg-gradient-to-br from-[#9fb59a] to-[#5a7456] p-3 text-white"><x-bg-image src="images/vendors/nuwara-eliya-map.jpg" overlay="bg-gradient-to-t from-black/55 to-transparent" /><span class="relative z-10"><span class="text-[9px] uppercase tracking-[.06em] opacity-80">Elevation: 1,868M</span><br><b class="font-serif text-[16px]">Little England Highlands</b></span><span class="relative z-10 rounded-full bg-black/40 px-2 py-0.5 text-[9px] font-mono">GPS: 6.9697° N</span></div>
                <div class="mt-3 flex gap-3 rounded-xl bg-[#fbf1ef] p-3"><x-ws.icon name="sun" :size="16" class="mt-0.5 shrink-0 text-[#8a6410]" /><div><p class="text-[12px] font-bold text-ink">Highland Climate &amp; Dress Code</p><p class="text-[10.5px] leading-relaxed text-muted">Misty highland chill anticipated (14°C – 18°C by sunset). Attire: Traditional Sri Lankan Formal / National Dress or Black Tie. Outer cashmere shawls recommended for outdoor verandah sessions.</p></div></div>
                <div class="mt-3 grid grid-cols-2 gap-2"><x-ws.btn variant="soft" size="sm" icon="calendar" onclick="showToast('Added to Google Calendar')">Add to Google</x-ws.btn><x-ws.btn variant="soft" size="sm" icon="download" onclick="showToast('Downloading .ics file…', 'info')">Apple (iCal /.ics)</x-ws.btn></div>
            </x-ws.card>

            <div class="flex gap-3 rounded-xl bg-[#fdf1d6] p-4"><span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-[#8a6410]"><x-ws.icon name="headset" :size="16" /></span><div><p class="text-[13px] font-bold text-ink">Private Guest Concierge</p><p class="text-[10.5px] leading-relaxed text-muted">Need customized private helicopter transfer from Colombo or specialized estate accommodation assistance? Contact <a href="mailto:concierge@claireandjulian.lk" class="font-semibold text-wine underline">concierge@claireandjulian.lk</a></p></div></div>
        </div>

        {{-- RSVP --}}
        <div class="space-y-5">
            <x-ws.card class="p-6">
                <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold uppercase tracking-[.12em] text-[#8a6410]">Direct RSVP Portal</p><h2 class="font-serif text-[24px] font-semibold text-wine-dark">Confirm Your Attendance</h2></div><x-ws.badge tone="gold" icon="hourglass" class="normal-case">RSVP Requested by Nov 15</x-ws.badge></div>

                <form id="rsvp-form" onsubmit="return false" class="mt-4 space-y-5">
                    <fieldset><legend class="text-[12.5px] font-bold text-ink">Will you be gracing us with your presence?</legend>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2" id="attend">
                            <button type="button" data-attend="yes" aria-pressed="true" class="flex items-center gap-3 rounded-xl bg-wine-dark p-4 text-left text-white shadow-md transition"><span class="flex size-8 items-center justify-center rounded-full bg-white/15"><x-ws.icon name="circle-check" :size="17" /></span><span><b class="block text-[13.5px]">Accept with Pleasure</b><span class="text-[10.5px] opacity-80" id="attend-sub">Attending (Both 2 Guests)</span></span></button>
                            <button type="button" data-attend="no" aria-pressed="false" class="flex items-center gap-3 rounded-xl bg-[#fbf1ef] p-4 text-left text-ink transition hover:bg-[#f6e6e3]"><span class="flex size-8 items-center justify-center rounded-full border border-[#d9c8c4]"></span><span><b class="block text-[13.5px]">Regretfully Decline</b><span class="text-[10.5px] text-muted">Sending blessings from afar</span></span></button>
                        </div>
                    </fieldset>

                    <div id="attending-only" class="space-y-5">
                        <div><p class="text-[12px] font-bold text-ink">Guest Party Attendance</p>
                            <div class="mt-2 space-y-2">
                                @foreach ([['M', 'Hon. Justice Mohan Ratnayake', 'PRIMARY DIGNITARY', 'rose'], ['S', 'Mrs. Swarna Ratnayake', 'Honored Companion', 'gold']] as [$i, $n, $r, $t])
                                    <div class="flex items-center gap-3 rounded-xl bg-[#fbf1ef] px-3.5 py-2.5"><x-ws.avatar :name="$i" size="8" :tone="$t" /><div class="flex-1"><p class="text-[12.5px] font-bold text-ink">{{ $n }}</p><p class="text-[9px] font-bold uppercase tracking-[.06em] {{ $t === 'rose' ? 'text-[#8a6410]' : 'text-muted' }}">{{ $r }}</p></div><span class="text-[11px] font-medium text-ink">Attending</span><x-pf-toggle :label="'Attending: '.$n" :checked="true" /></div>
                                @endforeach
                            </div>
                        </div>

                        <div><div class="flex items-center justify-between"><p class="text-[12px] font-bold text-ink">Dietary Requirements &amp; Spice Palette</p><span class="text-[10px] text-muted">Highland Banquet Service</span></div>
                            <div class="mt-2 flex flex-wrap gap-2" id="diets">
                                @foreach ($diets as $d => $on)<button type="button" aria-pressed="{{ $on ? 'true' : 'false' }}" class="rounded-full px-3 py-1.5 text-[11px] font-semibold transition {{ $on ? 'bg-wine-dark text-white' : 'bg-[#f1e6e3] text-[#4e3c42] hover:bg-[#ead9d5]' }}">{{ $d }}</button>@endforeach
                            </div>
                            <label class="relative mt-3 block"><input value="Mild spice preference; pairing with Nuwara Eliya Pekoe Tea" class="h-11 w-full rounded-lg bg-[#fbf1ef] pl-3.5 pr-10 text-[12px] text-ink outline-none focus:ring-2 focus:ring-wine/15"><x-ws.icon name="utensils" :size="14" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted" /></label>
                        </div>

                        <div class="rounded-xl bg-[#fbf1ef] p-4">
                            <p class="inline-flex items-center gap-2 text-[12.5px] font-bold text-ink"><x-ws.icon name="car" :size="14" class="text-wine" /> Estate Logistics &amp; Accessibility Assistance</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div class="rounded-lg bg-white p-3.5"><p class="text-[12px] font-bold text-ink">Pedro Estate Shuttle Service</p><p class="text-[10px] text-muted">Private transfer from Pedro Estate Gates to the Pavilion</p><div class="mt-2 space-y-1 text-[11px] text-ink"><label class="flex items-center gap-2"><input type="radio" name="ride" checked class="accent-[#732f46]"> Yes, please arrange pickup</label><label class="flex items-center gap-2"><input type="radio" name="ride" class="accent-[#732f46]"> Self-driving</label></div></div>
                                <div class="rounded-lg bg-white p-3.5"><p class="text-[12px] font-bold text-ink">Poruwa Dais Seating Access</p><p class="text-[10px] text-muted">Ramp access &amp; reserved step-free seating near rituals</p><label class="mt-2 flex items-center gap-2 text-[11px] text-ink"><input type="checkbox" class="accent-[#732f46]"> Step-free / Wheelchair seating requested</label></div>
                            </div>
                        </div>
                    </div>

                    <div><div class="flex items-center justify-between"><p class="text-[12px] font-bold text-ink">Personal Blessing &amp; Wishes for Claire &amp; Julian</p><span class="text-[10px] text-muted">Recorded into the Nuptial Keepsake Book</span></div>
                        <textarea rows="3" class="mt-2 w-full resize-none rounded-lg bg-[#fbf1ef] px-3.5 py-3 text-[12px] leading-relaxed text-ink outline-none focus:ring-2 focus:ring-wine/15">May the Triple Gem bless your union with longevity, wisdom, and boundless joy in your journey ahead. We eagerly look forward to joining you and your families under the cool misty pines of Nuwara Eliya.</textarea></div>

                    <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"><p class="inline-flex items-center gap-1.5 text-[10px] text-muted"><x-ws.icon name="lock" :size="11" /> Token LK-NE-7729 • Instant One-Tap Seal</p>
                        <button type="button" id="rsvp-submit" class="inline-flex h-12 items-center gap-2 rounded-lg bg-wine-dark px-7 text-[13px] font-semibold text-white transition hover:bg-wine-hover hover:shadow-lg hover:shadow-wine/25 disabled:opacity-60"><x-ws.icon name="mail" :size="15" /> <span>Confirm &amp; Transmit RSVP</span></button></div>
                </form>

                <div id="rsvp-done" class="hidden py-10 text-center"><span class="mx-auto flex size-14 items-center justify-center rounded-full bg-[#e0efe2] text-[#2f7544]"><x-ws.icon name="circle-check" :size="28" /></span><h3 class="mt-3 font-serif text-[24px] font-semibold text-wine-dark">Your RSVP has been sealed</h3><p class="mx-auto mt-1 max-w-sm text-[12px] text-muted">Thank you. Claire &amp; Julian have been notified, and a confirmation has been sent to your registered email &amp; WhatsApp.</p></div>
            </x-ws.card>

            <div class="flex flex-col items-start justify-between gap-3 rounded-xl bg-[#fdf1d6] px-5 py-4 sm:flex-row sm:items-center"><div class="flex items-center gap-3"><span class="flex size-9 items-center justify-center rounded-lg bg-[#fbe3a8] text-[#8a6410]"><x-ws.icon name="gift" :size="16" /></span><div><p class="text-[13px] font-bold text-ink">Nuptial Registry &amp; Philanthropic Giving</p><p class="max-w-md text-[10.5px] text-muted">Your blessings and presence are our greatest treasure. In lieu of gifts, guests may explore our community wildlife fund.</p></div></div><x-ws.btn size="sm" iconRight="arrow-right" onclick="showToast('Opening registry…', 'info')">View Registry</x-ws.btn></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const yes = document.querySelector('[data-attend="yes"]'), no = document.querySelector('[data-attend="no"]');
    const sections = document.getElementById('attending-only');
    function set(attending) {
        sections.classList.toggle('hidden', !attending);
        [[yes, attending], [no, !attending]].forEach(([b, on]) => {
            b.setAttribute('aria-pressed', on);
            b.classList.toggle('bg-wine-dark', on); b.classList.toggle('text-white', on); b.classList.toggle('shadow-md', on);
            b.classList.toggle('bg-[#fbf1ef]', !on); b.classList.toggle('text-ink', !on);
        });
    }
    yes.addEventListener('click', () => set(true)); no.addEventListener('click', () => set(false));

    document.getElementById('diets').addEventListener('click', (e) => {
        const b = e.target.closest('button'); if (!b) return;
        const on = b.getAttribute('aria-pressed') !== 'true'; b.setAttribute('aria-pressed', on);
        b.classList.toggle('bg-wine-dark', on); b.classList.toggle('text-white', on); b.classList.toggle('bg-[#f1e6e3]', !on); b.classList.toggle('text-[#4e3c42]', !on);
    });

    document.getElementById('rsvp-submit').addEventListener('click', (e) => {
        const btn = e.currentTarget; btn.disabled = true; btn.querySelector('span').textContent = 'Sealing your RSVP…';
        setTimeout(() => { document.getElementById('rsvp-form').classList.add('hidden'); document.getElementById('rsvp-done').classList.remove('hidden'); window.scrollTo({top: 300, behavior: 'smooth'}); }, 800);
    });
})();
</script>
@endpush
