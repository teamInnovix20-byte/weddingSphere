{{-- ================================================================
     CONNECTED ACCOUNTS
     ================================================================ --}}

{{-- ---------- Linked apps ---------- --}}
<x-st-card title="Connected Apps" icon="link" tone="wine"
           desc="These apps send alerts and keep your wedding plan in sync.">
    <x-slot:aside>
        <x-st-chip tone="green" icon="circle-check">All working</x-st-chip>
    </x-slot:aside>

    <div class="st-list">
        @foreach ([
            ['message',  'WhatsApp',                 '+94 77 123 4567',        'Connected', 'green', 'Remove'],
            ['calendar', 'Google Calendar',          '18 events synced',       'Synced',    'green', 'Remove'],
            ['wallet',   'Apple Wallet',             '2 passes ready',         'Ready',     'green', 'Remove'],
            ['message',  'Text Messages (Dialog)',   'Sign-in codes and alerts','Main',      'gray',  'Remove'],
            ['mail',     'Email Delivery',           'Some emails need attention', 'Attention', 'red', 'Reconnect'],
        ] as [$icon, $name, $note, $status, $tone, $action])
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon :name="$icon" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">{{ $name }}</b>
                    <p class="pp-note">{{ $note }}</p>
                </div>
                <x-st-chip :tone="$tone">{{ $status }}</x-st-chip>

                @if ($action === 'Remove')
                    <button type="button" class="st-danger-btn"
                            data-open-dialog="confirmDisconnect" data-confirm="{{ $name }}">Remove</button>
                @else
                    <button type="button" class="st-link-btn" data-toast="{{ $name }} would reconnect now (demo only).">
                        <x-pf-icon name="swap" :size="13" /> Reconnect
                    </button>
                @endif
            </div>
        @endforeach
    </div>

    <p class="st-note">
        Removing an app never deletes your contracts or payments. It only stops updates.
    </p>
</x-st-card>

{{-- ---------- Apps you can connect ---------- --}}
<x-st-card title="Apps You Can Connect" icon="plus" tone="green"
           desc="More apps to keep your wedding team in sync.">
    <div class="st-grid">
        @foreach ([
            ['calendar',    'Outlook Calendar', 'Sync your event dates'],
            ['mail',        'Gmail',            'Forward vendor emails'],
            ['phone',       'Zoom',             'Join calls in one tap'],
            ['credit-card', 'Google Pay',       'Pay vendors faster'],
            ['users',       'Slack',            'Chat with your wedding team'],
            ['store',       'Vendor Portal',    'Share your plan with vendors'],
        ] as [$icon, $name, $note])
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon :name="$icon" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">{{ $name }}</b>
                    <p class="pp-note">{{ $note }}</p>
                </div>
                <button type="button" class="pp-btn" data-toast="{{ $name }} is coming soon.">
                    <x-pf-icon name="plus" :size="13" /> Connect
                </button>
            </div>
        @endforeach
    </div>
</x-st-card>

{{-- ---------- Calendar sync ---------- --}}
<x-st-card title="Calendar Sync" icon="calendar" tone="wine"
           desc="Keep wedding events in your calendar.">
    <x-slot:aside>
        <x-st-toggle label="Automatic calendar sync" :checked="true" />
    </x-slot:aside>

    <div class="st-list">
        <div class="pp-panel">
            <p class="pp-label">Connected calendar</p>
            <p class="pp-val">Google Calendar • claire.s@luxuryweddings.lk</p>
            <p class="pp-note">Last synced today at 10:14 AM</p>
        </div>

        <div class="pp-panel">
            <p class="pp-label">What syncs</p>
            <div class="st-row st-row--inset">
                <x-st-chip tone="green">Wedding events</x-st-chip>
                <x-st-chip tone="gray">Tastings</x-st-chip>
                <x-st-chip tone="gray">Payment deadlines</x-st-chip>
            </div>
        </div>

        <div class="pp-panel">
            <p class="pp-label">Sync period</p>
            <p class="pp-val">6 months before the ceremony</p>
        </div>
    </div>

    <div class="st-actions">
        <button type="button" class="pp-btn" data-toast="A manual sync was queued (demo only).">
            <x-pf-icon name="swap" :size="14" /> Sync Now
        </button>
        <button type="button" class="pp-btn pp-btn--primary" data-toast="Calendar preferences saved (demo only).">
            Save
        </button>
    </div>
</x-st-card>

{{-- ============ pop-up windows ============ --}}
<dialog id="confirmDisconnect" class="pp-dialog">
    <form data-demo="App removed (demo only).">
        <div class="pp-dialog-head">
            <div>
                <h2>Remove this app?</h2>
                <p>Updates will stop. You can add it again later.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <p class="st-dialog-text">
            <b data-confirm-name>This app</b> will stop sending alerts and syncing events.
        </p>

        <div class="st-dialog-box">
            <x-pf-icon name="shield-check" :size="13" /> Your contracts, invoices and payments are not affected.
        </div>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Keep App</button>
            <button type="submit" class="pp-btn st-danger">Remove App</button>
        </div>
    </form>
</dialog>
