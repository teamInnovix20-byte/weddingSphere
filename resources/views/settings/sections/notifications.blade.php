{{-- ================================================================
     NOTIFICATION PREFERENCES (persisted per user)
     ================================================================ --}}

@php
    $preferences = $preferences ?? \App\Support\NotificationPreferences::defaults();
    $channels = \App\Support\NotificationPreferences::CHANNELS;
    $topics = \App\Support\NotificationPreferences::TOPICS;
    $quiet = $preferences['quiet_hours'];
    $contact = $preferences['contact'];
@endphp

{{-- ---------- Channel matrix ---------- --}}
<x-st-card title="How You Get Notifications" icon="sliders" tone="wine"
           desc="Choose how you receive each type of update.">
    <x-slot:aside>
        <x-st-chip tone="gray">{{ count($topics) }} types</x-st-chip>
    </x-slot:aside>

    <form method="POST" action="{{ route('settings.notifications.channels') }}">
        @csrf
        <div class="st-matrix-wrap">
            <div class="st-matrix">
                <div class="st-matrix-head">
                    <span>Update</span>
                    @foreach ($channels as $channelLabel)
                        <span>{{ $channelLabel }}</span>
                    @endforeach
                </div>

                @foreach ($topics as $topicKey => $topic)
                    <div class="st-matrix-row">
                        <div>
                            <b>{{ $topic['label'] }}</b>
                            <small>{{ $topic['note'] }}</small>
                        </div>
                        @foreach ($channels as $channelKey => $channelLabel)
                            <span class="st-matrix-cell">
                                <x-st-toggle
                                    :name="'channels['.$topicKey.']['.$channelKey.']'"
                                    :label="$topic['label'].' - '.$channelLabel"
                                    :checked="(bool) ($preferences['channels'][$topicKey][$channelKey] ?? false)"
                                    value="1" />
                            </span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        <p class="st-note">
            In-app alerts are delivered now. Email, text and WhatsApp choices are saved for when those channels are connected.
        </p>

        <div class="st-actions st-actions--split">
            <p class="st-note">Payment and system alerts still come through during quiet hours.</p>
            <button type="submit" class="pp-btn pp-btn--primary">
                <x-pf-icon name="check" :size="14" /> Save Preferences
            </button>
        </div>
    </form>
</x-st-card>

{{-- ---------- Quiet hours ---------- --}}
@php
    $fromOptions = [
        '20:00' => '08:00 PM',
        '21:00' => '09:00 PM',
        '22:00' => '10:00 PM',
        '23:00' => '11:00 PM',
        '00:00' => '12:00 AM',
    ];
    $toOptions = [
        '05:00' => '05:00 AM',
        '06:00' => '06:00 AM',
        '07:00' => '07:00 AM',
        '08:00' => '08:00 AM',
        '09:00' => '09:00 AM',
    ];

    if (! array_key_exists($quiet['from'], $fromOptions)) {
        $fromOptions[$quiet['from']] = \Carbon\Carbon::createFromFormat('H:i', $quiet['from'])->format('h:i A');
    }
    if (! array_key_exists($quiet['to'], $toOptions)) {
        $toOptions[$quiet['to']] = \Carbon\Carbon::createFromFormat('H:i', $quiet['to'])->format('h:i A');
    }
@endphp

<x-st-card title="Quiet Hours" icon="clock" tone="wine"
           desc="Turn off non-urgent alerts while you sleep.">
    <x-slot:aside>
        <x-st-toggle label="Quiet hours" name="quiet_hours_enabled"
                     form="quiet-hours-form" :checked="(bool) $quiet['enabled']" value="1" />
    </x-slot:aside>

    <form id="quiet-hours-form" method="POST" action="{{ route('settings.notifications.quiet-hours') }}" class="pp-form-grid">
        @csrf
        <div>
            <label for="quiet_from">From</label>
            <div class="pp-field">
                <x-pf-icon name="clock" :size="15" />
                <select id="quiet_from" name="quiet_from">
                    @foreach ($fromOptions as $value => $label)
                        <option value="{{ $value }}" @selected($quiet['from'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="st-select-arrow"><x-pf-icon name="chevron-right" :size="14" /></span>
            </div>
        </div>

        <div>
            <label for="quiet_to">To</label>
            <div class="pp-field">
                <x-pf-icon name="clock" :size="15" />
                <select id="quiet_to" name="quiet_to">
                    @foreach ($toOptions as $value => $label)
                        <option value="{{ $value }}" @selected($quiet['to'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="pp-full">
            <div class="st-dialog-box">
                <x-pf-icon name="sparkles" :size="13" /> Colombo time. Payment, auspicious-time and system alerts still come through.
            </div>
        </div>

        <div class="pp-full st-actions">
            <button type="submit" class="pp-btn pp-btn--primary">Save Quiet Hours</button>
        </div>
    </form>
</x-st-card>

{{-- ---------- Channel addresses ---------- --}}
<x-st-card title="Contact Details for Notifications" icon="share" tone="wine"
           desc="Where your notifications are sent.">
    <form method="POST" action="{{ route('settings.notifications.contact') }}" class="pp-form-grid">
        @csrf
        <x-st-field id="notify_email" name="notify_email" label="Email address" icon="mail" type="email"
                    :value="old('notify_email', $contact['email'])" autocomplete="email" />

        <x-st-field id="notify_phone" name="notify_phone" label="Mobile number" icon="phone" type="tel"
                    :value="old('notify_phone', $contact['phone'])" autocomplete="tel" />

        <x-st-field id="notify_whatsapp" name="notify_whatsapp" label="WhatsApp number" icon="message" type="tel"
                    :value="old('notify_whatsapp', $contact['whatsapp'])" />

        <x-st-field id="notify_backup" name="notify_backup_email" label="Backup email" icon="mail" type="email"
                    :value="old('notify_backup_email', $contact['backup_email'])"
                    placeholder="partner@example.com" hint="Only used if your main email fails." />

        <div class="pp-full st-actions">
            <button type="submit" class="pp-btn" formaction="{{ route('settings.notifications.test') }}" formmethod="POST">
                <x-pf-icon name="bell" :size="14" /> Send Test In-App Alert
            </button>
            <button type="submit" class="pp-btn pp-btn--primary">Save Contact Details</button>
        </div>
    </form>
</x-st-card>
