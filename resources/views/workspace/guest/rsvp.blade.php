@extends('layouts.guest')

@section('title', ($wedding->bride_name ?: 'The Bride').' & '.($wedding->groom_name ?: 'The Groom').' — Your Invitation')

@section('content')
@php
    $bride = $wedding->bride_name ?: 'The Bride';
    $groom = $wedding->groom_name ?: 'The Groom';
    $initials = mb_strtoupper(mb_substr($bride, 0, 1).'&'.mb_substr($groom, 0, 1));
    $primary = $guests->firstWhere('is_primary_contact', true) ?? $guests->first();
    $table = $party->allocatedTable();
    $size = $guests->count();
    $venue = $wedding->venue_name ?: 'The Grand Heritage Pavilion';
    $shortToken = mb_strtoupper(mb_substr($party->invitation_token, 0, 12));
    $deadline = $party->rsvp_deadline?->format('M j, Y')
        ?? $wedding->wedding_date?->copy()->subWeek()->format('M j, Y');
@endphp

<div class="mx-auto w-[min(1040px,100%-32px)] pb-14 pt-6" id="rsvp-app">

    {{-- Token strip --}}
    <div class="flex flex-col justify-between gap-1 rounded-lg bg-white px-4 py-2 text-[10px] shadow-2xs sm:flex-row sm:items-center">
        <p class="inline-flex items-center gap-2 font-bold uppercase tracking-[.06em] text-ink">
            <span class="size-1.5 rounded-full bg-[#2f9e5b]"></span>
            <x-ws.icon name="shield-check" :size="12" class="text-[#2f7544]" /> Encrypted Guest Token Verified:
            <span class="font-mono text-wine">#{{ $shortToken }}</span>
        </p>
        <p class="text-muted">Zero Sign-In Required <span class="mx-1">•</span> <b class="text-wine">Immediate RSVP Access</b></p>
    </div>

    {{-- Hero --}}
    <header class="mt-8 text-center">
        <span class="mx-auto flex size-16 items-center justify-center rounded-full border border-[#ecd9d5] bg-white font-serif text-[17px] font-semibold italic text-wine-dark shadow-sm">{{ $initials }}</span>
        <p class="mt-4 text-[9.5px] font-bold uppercase tracking-[.16em] text-[#8a6410]">Under the blessings of our parents &amp; the Sacred Triple Gem</p>
        <h1 class="mt-3 font-serif text-[40px] font-semibold leading-[1.1] text-wine-dark sm:text-[52px]">
            {{ $bride }}<br><span class="italic text-[#c08628]">&amp;</span> {{ $groom }}
        </h1>
        <p class="mx-auto mt-4 inline-flex flex-wrap items-center justify-center gap-2 rounded-lg bg-[#fdebc9] px-4 py-2 text-[11.5px] text-[#6b4c0a]">
            <x-ws.icon name="sparkles" :size="13" />
            Traditional Poruwa Ceremony at <b>{{ $wedding->nekath_time ?: '09:24 AM' }}</b> (Auspicious Nekath)
            @if ($wedding->wedding_date) • {{ $wedding->wedding_date->format('l, F j, Y') }} @endif
        </p>

        <x-ws.card class="relative mx-auto mt-6 max-w-md overflow-hidden px-6 pb-5 pt-6">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#e0a030] via-wine-dark to-[#8a5a1d]"></div>
            <p class="text-[9px] font-bold uppercase tracking-[.14em] text-muted">Honorary Invitation</p>
            <p class="mt-1 font-serif text-[21px] font-semibold text-wine-dark">Welcome, {{ $party->display_name }}</p>
            <p class="mt-3 flex flex-wrap justify-center gap-2">
                @if ($table)
                    <x-ws.badge tone="gold" icon="star" class="normal-case">{{ $table->displayLabel() }} — {{ $table->name }}</x-ws.badge>
                @endif
                @if ($party->is_vip)
                    <x-ws.badge tone="gold" icon="star" class="normal-case">VIP Household</x-ws.badge>
                @endif
                <x-ws.badge tone="gray" icon="users" class="normal-case">Party of {{ $size }} Formally Invited</x-ws.badge>
                <x-ws.badge tone="green" icon="house" class="normal-case">{{ $venue }}</x-ws.badge>
            </p>
        </x-ws.card>
    </header>

    <div class="mt-10 grid items-start gap-5 lg:grid-cols-[360px_1fr]">

        {{-- Left --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[.12em] text-[#8a6410]">Liturgical Order</p>
                        <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Nuptial Itinerary</h2>
                    </div>
                    <x-ws.icon name="clock" :size="17" class="text-[#8a6410]" />
                </div>
                <ol class="relative mt-4 space-y-4 pl-5 before:absolute before:bottom-2 before:left-[5px] before:top-2 before:w-px before:bg-[#ecd9d5]">
                    @foreach ($itinerary as [$time, $where, $title, $desc, $hl])
                        <li class="relative {{ $hl ? 'rounded-lg bg-[#fbf1ef] p-3 -ml-3 pl-3' : '' }}">
                            <span class="absolute {{ $hl ? '-left-[17px]' : '-left-5' }} top-1.5 size-2.5 rounded-full {{ $hl ? 'bg-wine-dark ring-4 ring-[#f3dfdc]' : 'bg-[#e8c27a]' }}"></span>
                            <p class="flex items-center justify-between text-[10.5px]">
                                <b class="text-wine">{{ $time }}</b>
                                <span class="text-muted">{{ $hl ? '' : $where }}</span>
                                @if ($hl)<x-ws.badge tone="gold" class="normal-case">{{ $where }}</x-ws.badge>@endif
                            </p>
                            <p class="mt-0.5 font-serif text-[14.5px] font-semibold {{ $hl ? 'text-wine-dark' : 'text-ink' }}">{{ $title }}</p>
                            <p class="text-[10.5px] leading-relaxed text-muted">{{ $desc }}</p>
                        </li>
                    @endforeach
                </ol>
            </x-ws.card>

            <x-ws.card class="p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[.12em] text-[#8a6410]">Destination Details</p>
                        <h2 class="font-serif text-[20px] font-semibold text-wine-dark">{{ $venue }}</h2>
                        <p class="text-[10.5px] text-muted">{{ $wedding->location ? \Illuminate\Support\Str::headline($wedding->location) : 'Nuwara Eliya, Sri Lanka' }}</p>
                    </div>
                    <span class="flex size-9 items-center justify-center rounded-full bg-chip text-wine"><x-ws.icon name="map-pin" :size="15" /></span>
                </div>
                <div class="relative mt-3 flex h-36 items-end justify-between overflow-hidden rounded-xl bg-gradient-to-br from-[#9fb59a] to-[#5a7456] p-3 text-white">
                    <span class="relative z-10">
                        <span class="text-[9px] uppercase tracking-[.06em] opacity-80">Elevation: 1,868M</span><br>
                        <b class="font-serif text-[16px]">Little England Highlands</b>
                    </span>
                    <span class="relative z-10 rounded-full bg-black/40 px-2 py-0.5 font-mono text-[9px]">GPS: 6.9697° N</span>
                </div>
                <div class="mt-3 flex gap-3 rounded-xl bg-[#fbf1ef] p-3">
                    <x-ws.icon name="sun" :size="16" class="mt-0.5 shrink-0 text-[#8a6410]" />
                    <div>
                        <p class="text-[12px] font-bold text-ink">Highland Climate &amp; Dress Code</p>
                        <p class="text-[10.5px] leading-relaxed text-muted">Misty highland chill anticipated (14°C – 18°C by sunset). Attire: Traditional Sri Lankan Formal / National Dress or Black Tie. Outer cashmere shawls recommended for outdoor verandah sessions.</p>
                    </div>
                </div>
            </x-ws.card>

            <div class="flex gap-3 rounded-xl bg-[#fdf1d6] p-4">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-[#8a6410]"><x-ws.icon name="headset" :size="16" /></span>
                <div>
                    <p class="text-[13px] font-bold text-ink">Private Guest Concierge</p>
                    <p class="text-[10.5px] leading-relaxed text-muted">
                        Need customized private helicopter transfer from Colombo or specialized estate accommodation assistance? Contact
                        <a href="mailto:concierge@weddingsphere.lk" class="font-semibold text-wine underline">concierge@weddingsphere.lk</a>
                    </p>
                </div>
            </div>
        </div>

        {{-- RSVP --}}
        <div class="space-y-5">
            <x-ws.card class="p-6">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-[.12em] text-[#8a6410]">Direct RSVP Portal</p>
                        <h2 class="font-serif text-[24px] font-semibold text-wine-dark">Confirm Your Attendance</h2>
                    </div>
                    <x-ws.badge tone="gold" icon="hourglass" class="normal-case">RSVP Requested by {{ $deadline }}</x-ws.badge>
                </div>

                <form id="rsvp-form" method="POST" action="{{ route('guest.invitation.rsvp', ['token' => $party->invitation_token]) }}" class="mt-4 space-y-5">
                    @csrf
                    <input type="hidden" name="attending" id="attending-input" value="yes">

                    <fieldset>
                        <legend class="text-[12.5px] font-bold text-ink">Will you be gracing us with your presence?</legend>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2" id="attend">
                            <button type="button" data-attend="yes" aria-pressed="true" class="flex items-center gap-3 rounded-xl bg-wine-dark p-4 text-left text-white shadow-md transition">
                                <span class="flex size-8 items-center justify-center rounded-full bg-white/15"><x-ws.icon name="circle-check" :size="17" /></span>
                                <span>
                                    <b class="block text-[13.5px]">Accept with Pleasure</b>
                                    <span class="text-[10.5px] opacity-80" id="attend-sub">Attending ({{ $size }} Guest{{ $size === 1 ? '' : 's' }})</span>
                                </span>
                            </button>
                            <button type="button" data-attend="no" aria-pressed="false" class="flex items-center gap-3 rounded-xl bg-[#fbf1ef] p-4 text-left text-ink transition hover:bg-[#f6e6e3]">
                                <span class="flex size-8 items-center justify-center rounded-full border border-[#d9c8c4]"></span>
                                <span>
                                    <b class="block text-[13.5px]">Regretfully Decline</b>
                                    <span class="text-[10.5px] text-muted">Sending blessings from afar</span>
                                </span>
                            </button>
                        </div>
                    </fieldset>

                    <div id="attending-only" class="space-y-5">
                        <div>
                            <p class="text-[12px] font-bold text-ink">Guest Party Attendance</p>
                            <div class="mt-2 space-y-2">
                                @foreach ($guests as $guest)
                                    <div class="guest-answer flex items-center gap-3 rounded-xl bg-[#fbf1ef] px-3.5 py-2.5" data-guest-id="{{ $guest->id }}">
                                        <x-ws.avatar :name="$guest->name" size="8" :tone="$guest->is_primary_contact ? 'rose' : 'gold'" />
                                        <div class="flex-1">
                                            <p class="text-[12.5px] font-bold text-ink">{{ $guest->name }}</p>
                                            <p class="text-[9px] font-bold uppercase tracking-[.06em] {{ $guest->is_primary_contact ? 'text-[#8a6410]' : 'text-muted' }}">
                                                {{ \App\Models\Guest::ROLES[$guest->role] ?? ucfirst($guest->role) }}
                                                @if ($guest->age_group === 'child') • Child @endif
                                            </p>
                                        </div>
                                        <input type="hidden" name="guests[{{ $guest->id }}][status]" value="attending" data-status-input>
                                        <button type="button" data-guest-toggle aria-pressed="true" class="rounded-full bg-[#2f7544] px-3 py-1 text-[10.5px] font-semibold text-white transition">
                                            Attending
                                        </button>
                                    </div>

                                    <div class="guest-dietary ml-11 space-y-2 pb-1" data-guest-id="{{ $guest->id }}">
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($dietaryOptions as $key => $label)
                                                <label class="inline-flex items-center gap-1 rounded-full bg-[#f1e6e3] px-2.5 py-1 text-[10.5px] font-medium text-[#4e3c42]">
                                                    <input type="checkbox" name="guests[{{ $guest->id }}][dietary_requirements][]" value="{{ $key }}"
                                                           @checked(in_array($key, $guest->dietary_requirements ?? [], true))
                                                           class="size-3 rounded border-line text-wine">
                                                    {{ $label }}
                                                </label>
                                            @endforeach
                                        </div>
                                        <div class="grid gap-2 sm:grid-cols-2">
                                            <input name="guests[{{ $guest->id }}][dietary_notes]" maxlength="255" value="{{ $guest->dietary_notes }}"
                                                   placeholder="Dietary notes (spice level, allergies…)"
                                                   class="h-8 w-full rounded-lg bg-white px-2.5 text-[11px] text-ink outline-none focus:ring-2 focus:ring-wine/15">
                                            <input name="guests[{{ $guest->id }}][accessibility_needs]" maxlength="255" value="{{ $guest->accessibility_needs }}"
                                                   placeholder="Accessibility needs (step-free, wheelchair…)"
                                                   class="h-8 w-full rounded-lg bg-white px-2.5 text-[11px] text-ink outline-none focus:ring-2 focus:ring-wine/15">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <p class="text-[12px] font-bold text-ink">Estate Logistics &amp; Transport</p>
                                <span class="text-[10px] text-muted">Highland Banquet Service</span>
                            </div>
                            <div class="mt-2 space-y-1 rounded-xl bg-[#fbf1ef] p-3 text-[11px] text-ink">
                                @foreach ($transportOptions as $value => $label)
                                    <label class="flex items-center gap-2">
                                        <input type="radio" name="transport_preference" value="{{ $value }}" @checked($value === 'shuttle') class="accent-[#732f46]">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <p class="text-[12px] font-bold text-ink">Personal Blessing &amp; Wishes for {{ $bride }} &amp; {{ $groom }}</p>
                            <span class="text-[10px] text-muted">Recorded into the Nuptial Keepsake Book</span>
                        </div>
                        <textarea name="wishes" rows="3" maxlength="4000" class="mt-2 w-full resize-none rounded-lg bg-[#fbf1ef] px-3.5 py-3 text-[12px] leading-relaxed text-ink outline-none focus:ring-2 focus:ring-wine/15">{{ $primary?->wishes }}</textarea>
                    </div>

                    @if ($errors->any())
                        <div class="rounded-xl border border-[#f3c9cf] bg-[#fdf2f3] px-4 py-3 text-[12px] text-[#a53648]">
                            <ul class="list-inside list-disc space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                        <p class="inline-flex items-center gap-1.5 text-[10px] text-muted">
                            <x-ws.icon name="lock" :size="11" /> Token {{ mb_strtoupper(mb_substr($party->invitation_token, 0, 8)) }} • Instant One-Tap Seal
                        </p>
                        <button type="submit" id="rsvp-submit" class="inline-flex h-12 items-center gap-2 rounded-lg bg-wine-dark px-7 text-[13px] font-semibold text-white transition hover:bg-wine-hover hover:shadow-lg hover:shadow-wine/25 disabled:opacity-60">
                            <x-ws.icon name="mail" :size="15" /> <span>Confirm &amp; Transmit RSVP</span>
                        </button>
                    </div>
                </form>

                <div id="rsvp-done" class="{{ $submitted ? '' : 'hidden' }} py-10 text-center">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-[#e0efe2] text-[#2f7544]"><x-ws.icon name="circle-check" :size="28" /></span>
                    <h3 class="mt-3 font-serif text-[24px] font-semibold text-wine-dark">Your RSVP has been sealed</h3>
                    <p class="mx-auto mt-1 max-w-sm text-[12px] text-muted">Thank you. {{ $bride }} &amp; {{ $groom }} have been notified and your dietary selections are recorded. You may update your response at any time using this link.</p>
                    <button type="button" id="rsvp-edit" class="mt-4 rounded-lg border border-line bg-white px-4 py-2 text-[11.5px] font-semibold text-wine transition hover:bg-bg-soft">Update my response</button>
                </div>
            </x-ws.card>

            <div class="flex flex-col items-start justify-between gap-3 rounded-xl bg-[#fdf1d6] px-5 py-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-[#fbe3a8] text-[#8a6410]"><x-ws.icon name="gift" :size="16" /></span>
                    <div>
                        <p class="text-[13px] font-bold text-ink">Nuptial Registry &amp; Philanthropic Giving</p>
                        <p class="max-w-md text-[10.5px] text-muted">Your blessings and presence are our greatest treasure. In lieu of gifts, guests may explore our community wildlife fund.</p>
                    </div>
                </div>
                <x-ws.btn size="sm" iconRight="arrow-right" onclick="showToast('Opening registry…', 'info')">View Registry</x-ws.btn>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('rsvp-form');
    const done = document.getElementById('rsvp-done');
    const attendingInput = document.getElementById('attending-input');
    const attendingOnly = document.getElementById('attending-only');
    if (!form) return;

    const yes = document.querySelector('[data-attend="yes"]');
    const no = document.querySelector('[data-attend="no"]');

    function setAttending(attending) {
        attendingInput.value = attending ? 'yes' : 'no';
        attendingOnly.classList.toggle('hidden', !attending);

        [[yes, attending], [no, !attending]].forEach(([button, on]) => {
            button.setAttribute('aria-pressed', on);
            button.classList.toggle('bg-wine-dark', on);
            button.classList.toggle('text-white', on);
            button.classList.toggle('shadow-md', on);
            button.classList.toggle('bg-[#fbf1ef]', !on);
            button.classList.toggle('text-ink', !on);
        });
    }

    yes?.addEventListener('click', () => setAttending(true));
    no?.addEventListener('click', () => setAttending(false));

    // Per-guest attending/declined toggles.
    document.querySelectorAll('[data-guest-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const row = button.closest('.guest-answer');
            const hidden = row.querySelector('[data-status-input]');
            const on = button.getAttribute('aria-pressed') !== 'true';

            button.setAttribute('aria-pressed', on);
            hidden.value = on ? 'attending' : 'declined';
            button.textContent = on ? 'Attending' : 'Declined';
            button.classList.toggle('bg-[#2f7544]', on);
            button.classList.toggle('bg-[#a53648]', !on);
        });
    });

    document.getElementById('rsvp-submit')?.addEventListener('click', (event) => {
        if (!form.checkValidity()) return;
        const button = event.currentTarget;
        button.disabled = true;
        button.querySelector('span').textContent = 'Sealing your RSVP…';
    });

    document.getElementById('rsvp-edit')?.addEventListener('click', () => {
        done.classList.add('hidden');
        form.classList.remove('hidden');
    });

    @if ($submitted)
        form.classList.add('hidden');
    @endif
})();
</script>
@endpush
