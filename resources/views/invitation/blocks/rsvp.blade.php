@php
    $bride = $wedding->bride_name ?: 'The Bride';
    $groom = $wedding->groom_name ?: 'The Groom';
    $hasParty = $party !== null;
    $size = $hasParty ? $guests->count() : 0;
    $primary = $hasParty ? ($guests->firstWhere('is_primary_contact', true) ?? $guests->first()) : null;
    $table = $hasParty ? $party->allocatedTable() : null;

    $deadline = $party?->rsvp_deadline
        ?? (! empty($rsvpSettings['deadline'])
            ? \Illuminate\Support\Carbon::parse($rsvpSettings['deadline'])
            : $wedding->wedding_date?->copy()->subWeek());
@endphp

<x-invitation.block :settings="$settings">
    @if (! $hasParty)
        <div class="mx-auto max-w-2xl rounded-2xl border border-dashed border-[var(--inv-metallic)]/40 bg-[var(--inv-soft)] px-6 py-10 text-center">
            <p class="text-[15px] font-semibold" style="color: var(--inv-accent)">{{ $props['title'] ?: 'Confirm Your Attendance' }}</p>
            <p class="mx-auto mt-2 max-w-md text-[12px] leading-relaxed text-[var(--inv-ink)]/60">
                Add guests to this wedding and their personalised RSVP form will appear here automatically.
            </p>
        </div>
    @else
        <div class="mx-auto max-w-2xl">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="text-left">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.16em]" style="color: var(--inv-accent)">Direct RSVP Portal</p>
                    <h2 class="text-[24px] font-semibold sm:text-[28px]" style="font-family: var(--inv-display); color: var(--inv-accent)">
                        {{ $props['title'] ?: 'Confirm Your Attendance' }}
                    </h2>
                    <p class="mt-1 text-[11px] text-[var(--inv-ink)]/60">
                        Prepared for <b>{{ $party->display_name }}</b> · Party of {{ $size }}
                        @if ($table) · {{ $table->displayLabel() }}@endif
                    </p>
                </div>
                @if ($deadline)
                    <span class="rounded-full bg-[var(--inv-soft)] px-3 py-1.5 text-[10px] font-semibold" style="color: var(--inv-accent)">
                        Kindly reply by {{ $deadline->format('M j, Y') }}
                    </span>
                @endif
            </div>

            @if ($props['note'])
                <p class="mt-2 text-left text-[11.5px] leading-relaxed text-[var(--inv-ink)]/65">{{ $props['note'] }}</p>
            @endif

            @if ($isPreview)
                <p class="mt-3 rounded-xl bg-[var(--inv-accent)]/10 px-3 py-2 text-left text-[10.5px] font-semibold" style="color: var(--inv-accent)">
                    Preview mode — responses are disabled until the invitation is published.
                </p>
            @endif

            <form id="rsvp-form" method="POST" action="{{ route('guest.invitation.rsvp', ['token' => $party->invitation_token]) }}" class="mt-5 space-y-5 text-left">
                @csrf
                <input type="hidden" name="attending" id="attending-input" value="yes">

                <fieldset>
                    <legend class="text-[12px] font-bold text-[var(--inv-ink)]">Will you be gracing us with your presence?</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2" id="attend">
                        <button type="button" data-attend="yes" aria-pressed="true" class="flex items-center gap-3 rounded-xl p-4 text-left text-white shadow-md transition"
                                style="background: var(--inv-accent)">
                            <span class="flex size-8 items-center justify-center rounded-full bg-white/15"><x-ws.icon name="circle-check" :size="17" /></span>
                            <span>
                                <b class="block text-[13px]">Accept with Pleasure</b>
                                <span class="text-[10.5px] opacity-80" id="attend-sub">Attending ({{ $size }} Guest{{ $size === 1 ? '' : 's' }})</span>
                            </span>
                        </button>

                        @if (! empty($rsvpSettings['allow_decline']))
                            <button type="button" data-attend="no" aria-pressed="false" class="flex items-center gap-3 rounded-xl bg-[var(--inv-soft)] p-4 text-left text-[var(--inv-ink)] transition hover:brightness-[.97]">
                                <span class="flex size-8 items-center justify-center rounded-full border border-[var(--inv-metallic)]/50"></span>
                                <span>
                                    <b class="block text-[13px]">Regretfully Decline</b>
                                    <span class="text-[10.5px] text-[var(--inv-ink)]/55">Sending blessings from afar</span>
                                </span>
                            </button>
                        @endif
                    </div>
                </fieldset>

                <div id="attending-only" class="space-y-5">
                    <div>
                        <p class="text-[12px] font-bold text-[var(--inv-ink)]">Guest Party Attendance</p>
                        <div class="mt-2 space-y-2">
                            @foreach ($guests as $guest)
                                <div class="guest-answer flex items-center gap-3 rounded-xl bg-[var(--inv-soft)] px-3.5 py-2.5" data-guest-id="{{ $guest->id }}">
                                    <x-ws.avatar :name="$guest->name" size="8" :tone="$guest->is_primary_contact ? 'rose' : 'gold'" />
                                    <div class="flex-1">
                                        <p class="text-[12px] font-bold text-[var(--inv-ink)]">{{ $guest->name }}</p>
                                        <p class="text-[9px] font-bold uppercase tracking-[.06em] text-[var(--inv-ink)]/50">
                                            {{ \App\Models\Guest::ROLES[$guest->role] ?? ucfirst($guest->role) }}
                                            @if ($guest->age_group === 'child') • Child @endif
                                        </p>
                                    </div>
                                    <input type="hidden" name="guests[{{ $guest->id }}][status]" value="attending" data-status-input>
                                    <button type="button" data-guest-toggle aria-pressed="true" class="rounded-full bg-[#2f7544] px-3 py-1 text-[10.5px] font-semibold text-white transition">
                                        Attending
                                    </button>
                                </div>

                                @if (! empty($rsvpSettings['show_dietary']) || ! empty($rsvpSettings['show_accessibility']))
                                    <div class="guest-dietary ml-11 space-y-2 pb-1" data-guest-id="{{ $guest->id }}">
                                        @if (! empty($rsvpSettings['show_dietary']))
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($dietaryOptions as $key => $label)
                                                    <label class="inline-flex items-center gap-1 rounded-full bg-[var(--inv-soft)] px-2.5 py-1 text-[10.5px] font-medium text-[var(--inv-ink)]/80">
                                                        <input type="checkbox" name="guests[{{ $guest->id }}][dietary_requirements][]" value="{{ $key }}"
                                                               @checked(in_array($key, $guest->dietary_requirements ?? [], true))
                                                               class="size-3 rounded border-[var(--inv-metallic)]/60">
                                                        {{ $label }}
                                                    </label>
                                                @endforeach
                                            </div>
                                            <input name="guests[{{ $guest->id }}][dietary_notes]" maxlength="255" value="{{ $guest->dietary_notes }}"
                                                   placeholder="Dietary notes (spice level, allergies…)"
                                                   class="h-8 w-full rounded-lg border border-[var(--inv-metallic)]/25 bg-white px-2.5 text-[11px] text-[var(--inv-ink)] outline-none focus:ring-2">
                                        @endif
                                        @if (! empty($rsvpSettings['show_accessibility']))
                                            <input name="guests[{{ $guest->id }}][accessibility_needs]" maxlength="255" value="{{ $guest->accessibility_needs }}"
                                                   placeholder="Accessibility needs (step-free, wheelchair…)"
                                                   class="h-8 w-full rounded-lg border border-[var(--inv-metallic)]/25 bg-white px-2.5 text-[11px] text-[var(--inv-ink)] outline-none focus:ring-2">
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    @if (! empty($transportOptions))
                        <div>
                            <p class="text-[12px] font-bold text-[var(--inv-ink)]">Travel &amp; Transport</p>
                            <div class="mt-2 space-y-1 rounded-xl bg-[var(--inv-soft)] p-3 text-[11px] text-[var(--inv-ink)]">
                                @foreach ($transportOptions as $value => $label)
                                    <label class="flex items-center gap-2">
                                        <input type="radio" name="transport_preference" value="{{ $value }}" @checked($value === 'shuttle')>
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                @if (! empty($rsvpSettings['show_wishes']))
                    <div>
                        <p class="text-[12px] font-bold text-[var(--inv-ink)]">Personal Blessing &amp; Wishes for {{ $bride }} &amp; {{ $groom }}</p>
                        <textarea name="wishes" rows="3" maxlength="4000"
                                  class="mt-2 w-full resize-none rounded-lg border border-[var(--inv-metallic)]/25 bg-[var(--inv-soft)] px-3.5 py-3 text-[12px] leading-relaxed text-[var(--inv-ink)] outline-none focus:ring-2">{{ $primary?->wishes }}</textarea>
                    </div>
                @endif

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
                    <p class="inline-flex items-center gap-1.5 text-[10px] text-[var(--inv-ink)]/50">
                        <x-ws.icon name="lock" :size="11" />
                        Token {{ mb_strtoupper(mb_substr($party->invitation_token, 0, 8)) }} • Secure one-tap reply
                    </p>
                    <button type="submit" id="rsvp-submit" @disabled($isPreview)
                            class="inline-flex h-12 items-center gap-2 rounded-lg px-7 text-[12.5px] font-semibold text-white transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-60"
                            style="background: var(--inv-accent)">
                        <x-ws.icon name="mail" :size="15" /> <span>Confirm &amp; Transmit RSVP</span>
                    </button>
                </div>
            </form>

            <div id="rsvp-done" class="{{ $submitted ? '' : 'hidden' }} py-10 text-center">
                <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-[#e0efe2] text-[#2f7544]"><x-ws.icon name="circle-check" :size="28" /></span>
                <h3 class="mt-3 text-[22px] font-semibold" style="font-family: var(--inv-display); color: var(--inv-accent)">Your RSVP has been sealed</h3>
                <p class="mx-auto mt-1 max-w-sm text-[11.5px] text-[var(--inv-ink)]/60">Thank you. {{ $bride }} &amp; {{ $groom }} have been notified and your selections are recorded. You may update your response any time using this link.</p>
                <button type="button" id="rsvp-edit" class="mt-4 rounded-lg border border-[var(--inv-metallic)]/40 bg-white px-4 py-2 text-[11.5px] font-semibold transition hover:bg-[var(--inv-soft)]" style="color: var(--inv-accent)">Update my response</button>
            </div>
        </div>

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
                        if (!button) return;
                        button.setAttribute('aria-pressed', on);
                        button.style.background = on ? 'var(--inv-accent)' : 'var(--inv-soft)';
                        button.style.color = on ? '#fff' : 'var(--inv-ink)';
                        button.classList.toggle('shadow-md', on);
                    });
                }

                yes?.addEventListener('click', () => setAttending(true));
                no?.addEventListener('click', () => setAttending(false));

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
                    if (button.disabled) return;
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
    @endif
</x-invitation.block>
