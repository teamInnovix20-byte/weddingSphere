{{-- ================================================================
     NOTIFICATION PREFERENCES
     ================================================================ --}}

@php
    $channels = ['Email', 'SMS', 'WhatsApp', 'Push'];
    $topics = [
        ['Vendor messages & quotes',    'New replies, quotations and contract updates',    [true,  false, true,  true]],
        ['Escrow & payment alerts',     'Deposits, releases and dual-signatory approvals',  [true,  true,  true,  true]],
        ['Checklist reminders',         'Tasks that are due or overdue',                   [true,  false, false, true]],
        ['Guest RSVP updates',          'When a guest accepts, declines or changes',       [true,  false, false, false]],
        ['Auspicious Nekath reminders', 'Countdown to key ceremony times',                 [false, true,  true,  true]],
    ];
@endphp

{{-- ---------- Channel matrix ---------- --}}
<x-st-card title="Delivery Channels" icon="sliders" tone="wine"
           desc="Choose how each type of update reaches you. At least one channel stays on for escrow alerts.">
    <x-slot:aside>
        <x-st-chip tone="gray">5 update types</x-st-chip>
    </x-slot:aside>

    <form data-demo="Notification preferences saved (demo only - backend comes later).">
        <div class="st-matrix-wrap">
            <div class="st-matrix">
                <div class="st-matrix-head">
                    <span>Type of update</span>
                    @foreach ($channels as $channel)
                        <span>{{ $channel }}</span>
                    @endforeach
                </div>

                @foreach ($topics as [$topic, $note, $states])
                    <div class="st-matrix-row">
                        <div>
                            <b>{{ $topic }}</b>
                            <small>{{ $note }}</small>
                        </div>
                        @foreach ($states as $index => $on)
                            <span class="st-matrix-cell">
                                <x-st-toggle :label="$topic.' - '.$channels[$index]" :checked="$on" />
                            </span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        <div class="st-actions st-actions--split">
            <p class="st-note">Escrow and dual-signatory alerts cannot be switched off for both signatories at once.</p>
            <button type="submit" class="pp-btn pp-btn--primary">
                <x-pf-icon name="check" :size="14" /> Save Preferences
            </button>
        </div>
    </form>
</x-st-card>

<div class="st-split">

    {{-- ---------- Quiet hours ---------- --}}
    <x-st-card title="Quiet Hours" icon="clock" tone="wine"
               desc="Pause non-urgent alerts while the household sleeps.">
        <x-slot:aside>
            <x-st-toggle label="Quiet hours" :checked="true" />
        </x-slot:aside>

        <form data-demo="Quiet hours saved (demo only - backend comes later)." class="pp-form-grid">
            <div>
                <label for="quiet_from">From</label>
                <div class="pp-field">
                    <x-pf-icon name="clock" :size="15" />
                    <select id="quiet_from" name="quiet_from">
                        <option>09:00 PM</option>
                        <option selected>10:00 PM</option>
                        <option>11:00 PM</option>
                        <option>12:00 AM</option>
                    </select>
                    <span class="st-select-arrow"><x-pf-icon name="chevron-right" :size="14" /></span>
                </div>
            </div>

            <div>
                <label for="quiet_to">To</label>
                <div class="pp-field">
                    <x-pf-icon name="clock" :size="15" />
                    <select id="quiet_to" name="quiet_to">
                        <option>05:00 AM</option>
                        <option>06:00 AM</option>
                        <option selected>07:00 AM</option>
                        <option>08:00 AM</option>
                    </select>
                </div>
            </div>

            <div class="pp-full">
                <div class="st-dialog-box">
                    <x-pf-icon name="sparkles" :size="13" /> Colombo time (UTC+05:30). Escrow approvals and Nekath alerts always break through quiet hours.
                </div>
            </div>

            <div class="pp-full st-actions">
                <button type="submit" class="pp-btn pp-btn--primary">Save Quiet Hours</button>
            </div>
        </form>
    </x-st-card>

    {{-- ---------- Digest ---------- --}}
    <x-st-card title="Digest Schedule" icon="mail" tone="wine"
               desc="How often the smaller updates are bundled together.">
        <div class="st-body">
            <div class="st-seg" role="group" aria-label="Digest frequency">
                <label><input type="radio" name="digest" value="instant"><span>Instant</span></label>
                <label><input type="radio" name="digest" value="daily" checked><span>Daily</span></label>
                <label><input type="radio" name="digest" value="weekly"><span>Weekly</span></label>
            </div>
        </div>

        <div class="st-list">
            <div class="pp-panel">
                <p class="pp-label">Current digest</p>
                <p class="pp-val">Every day at 8:00 AM</p>
                <p class="pp-note">Bundles messages, RSVP changes and checklist nudges</p>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Delivered to</p>
                <p class="pp-val">claire.s@luxuryweddings.lk</p>
                <p class="pp-note">+94 77 123 4567 as WhatsApp backup</p>
            </div>
        </div>

        <button type="button" class="pp-btn st-body" data-toast="A sample digest was queued (demo only).">
            <x-pf-icon name="external-link" :size="14" /> Preview Digest
        </button>
    </x-st-card>
</div>

{{-- ---------- Channel addresses ---------- --}}
<x-st-card title="Channel Addresses" icon="share" tone="wine"
           desc="Where each channel points. Changes apply to both signatories.">
    <form data-demo="Channel addresses saved (demo only - backend comes later)." class="pp-form-grid">
        <x-st-field id="notify_email" label="Email address" icon="mail" type="email"
                    value="claire.s@luxuryweddings.lk" autocomplete="email" />

        <x-st-field id="notify_phone" label="Mobile number (SMS)" icon="phone" type="tel"
                    value="+94 77 123 4567" autocomplete="tel" />

        <x-st-field id="notify_whatsapp" label="WhatsApp VIP number" icon="message" type="tel"
                    value="+94 77 123 4567" />

        <x-st-field id="notify_backup" label="Backup email" icon="mail" type="email"
                    placeholder="partner@example.com" hint="Used only if the primary email bounces." />

        <div class="pp-full st-actions">
            <button type="button" class="pp-btn" data-toast="A verification link was queued (demo only).">
                <x-pf-icon name="check" :size="14" /> Send Verification Link
            </button>
            <button type="submit" class="pp-btn pp-btn--primary">Save Channel Addresses</button>
        </div>
    </form>
</x-st-card>
