{{-- ================================================================
     CONNECTED ACCOUNTS (deferred — external OAuth/sync not connected)
     ================================================================ --}}

<x-st-card title="External Integrations" icon="link" tone="wine"
           desc="Third-party OAuth connections, messaging providers and calendar sync are deferred for a later phase.">
    <x-slot:aside>
        <x-st-chip tone="gray">0 connected</x-st-chip>
    </x-slot:aside>

    <div class="st-list">
        @foreach ([
            ['message',  'WhatsApp Business',     'Requires external WhatsApp provider credentials'],
            ['calendar', 'Google Calendar',       'Requires Google OAuth app and calendar sync'],
            ['wallet',   'Apple Wallet',          'Requires signed pass certificates'],
            ['message',  'SMS Gateway',           'Requires SMS provider integration'],
            ['mail',     'Email Delivery (SMTP)', 'Requires transactional email provider setup'],
        ] as [$icon, $name, $note])
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon :name="$icon" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">{{ $name }}</b>
                    <p class="pp-note">{{ $note }}</p>
                </div>
                <x-st-chip tone="gray">Not connected</x-st-chip>
                <button type="button" class="pp-btn" disabled aria-disabled="true">Coming later</button>
            </div>
        @endforeach
    </div>

    <p class="st-note">
        No external accounts are linked to your profile right now. Core WeddingSphere features continue to work normally without them.
    </p>
</x-st-card>

<x-st-card title="Calendar Sync" icon="calendar" tone="green"
           desc="Two-way calendar sync will be available once OAuth providers are configured.">
    <div class="pp-panel">
        <p class="pp-val">Calendar sync is disabled</p>
        <p class="pp-note">You can still view your wedding date and schedule inside your WeddingSphere workspace.</p>
    </div>
</x-st-card>
