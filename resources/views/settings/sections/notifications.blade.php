{{-- ================================================================
     NOTIFICATION PREFERENCES
     ================================================================ --}}

@php
    $channels = ['Email', 'Text', 'WhatsApp', 'App'];
    $topics = [
        ['Vendor messages',        'New replies, quotes and contract updates',  [true,  false, true,  true]],
        ['Payments',               'Deposits, payments and approval requests',  [true,  true,  true,  true]],
        ['Checklist reminders',    'Tasks that are due or overdue',             [true,  false, false, true]],
        ['Guest replies',          'When a guest replies or changes their answer', [true, false, false, false]],
        ['Auspicious time reminders', 'Countdown to key ceremony times',        [false, true,  true,  true]],
    ];
@endphp

{{-- ---------- Channel matrix ---------- --}}
<x-st-card title="How You Get Notifications" icon="sliders" tone="wine"
           desc="Choose how you receive each type of update.">
    <x-slot:aside>
        <x-st-chip tone="gray">5 types</x-st-chip>
    </x-slot:aside>

    <form data-demo="Notification preferences saved (demo only - backend comes later).">
        <div class="st-matrix-wrap">
            <div class="st-matrix">
                <div class="st-matrix-head">
                    <span>Update</span>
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
            <p class="st-note">Payment alerts must stay on for at least one of you.</p>
            <button type="submit" class="pp-btn pp-btn--primary">
                <x-pf-icon name="check" :size="14" /> Save Preferences
            </button>
        </div>
    </form>
</x-st-card>

{{-- ---------- Quiet hours ---------- --}}
<x-st-card title="Quiet Hours" icon="clock" tone="wine"
           desc="Turn off non-urgent alerts while you sleep.">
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
                <x-pf-icon name="sparkles" :size="13" /> Colombo time. Payment and auspicious-time alerts still come through.
            </div>
        </div>

        <div class="pp-full st-actions">
            <button type="submit" class="pp-btn pp-btn--primary">Save Quiet Hours</button>
        </div>
    </form>
</x-st-card>

{{-- ---------- Channel addresses ---------- --}}
<x-st-card title="Contact Details for Notifications" icon="share" tone="wine"
           desc="Where your notifications are sent. Changes apply to both of you.">
    <form data-demo="Contact details saved (demo only - backend comes later)." class="pp-form-grid">
        <x-st-field id="notify_email" label="Email address" icon="mail" type="email"
                    value="claire.s@luxuryweddings.lk" autocomplete="email" />

        <x-st-field id="notify_phone" label="Mobile number" icon="phone" type="tel"
                    value="+94 77 123 4567" autocomplete="tel" />

        <x-st-field id="notify_whatsapp" label="WhatsApp number" icon="message" type="tel"
                    value="+94 77 123 4567" />

        <x-st-field id="notify_backup" label="Backup email" icon="mail" type="email"
                    placeholder="partner@example.com" hint="Only used if your main email fails." />

        <div class="pp-full st-actions">
            <button type="button" class="pp-btn" data-toast="A test message was sent (demo only).">
                <x-pf-icon name="check" :size="14" /> Send Test
            </button>
            <button type="submit" class="pp-btn pp-btn--primary">Save Contact Details</button>
        </div>
    </form>
</x-st-card>
