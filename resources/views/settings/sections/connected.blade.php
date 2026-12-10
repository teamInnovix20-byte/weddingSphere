{{-- ================================================================
     CONNECTED ACCOUNTS
     ================================================================ --}}

{{-- ---------- Linked services ---------- --}}
<x-st-card title="Linked Services" icon="link" tone="wine"
           desc="These services send alerts, sync milestones and issue passes for you.">
    <x-slot:aside>
        <x-st-chip tone="green" icon="circle-check">All healthy</x-st-chip>
    </x-slot:aside>

    <div class="st-list">
        @foreach ([
            ['message',  'WhatsApp VIP Bot',   '+94 77 123 4567',            'Active',    'green', 'Disconnect'],
            ['calendar', 'Google Calendar',    '18 vendor milestone syncs',   'Synced',    'green', 'Disconnect'],
            ['wallet',   'Apple Wallet',       '2 VIP passes generated',      'Issued',    'green', 'Disconnect'],
            ['message',  'Dialog Axiata SMS',  'High-priority OTP & alerts',  'Primary',   'gray',  'Disconnect'],
            ['mail',     'Postmark Delivery',  'Bounce diagnostics paused',   'Attention', 'red',   'Reconnect'],
        ] as [$icon, $name, $note, $status, $tone, $action])
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon :name="$icon" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">{{ $name }}</b>
                    <p class="pp-note">{{ $note }}</p>
                </div>
                <x-st-chip :tone="$tone">{{ $status }}</x-st-chip>

                @if ($action === 'Disconnect')
                    <button type="button" class="st-danger-btn"
                            data-open-dialog="confirmDisconnect" data-confirm="{{ $name }}">Disconnect</button>
                @else
                    <button type="button" class="st-link-btn" data-toast="{{ $name }} would reconnect now (demo only).">
                        <x-pf-icon name="swap" :size="13" /> Reconnect
                    </button>
                @endif
            </div>
        @endforeach
    </div>

    <p class="st-note">
        Disconnecting a service never deletes contracts or escrow records - only the automatic updates stop.
    </p>
</x-st-card>

{{-- ---------- Available to connect ---------- --}}
<x-st-card title="Available to Connect" icon="plus" tone="green"
           desc="More ways to keep the wedding team in sync.">
    <div class="st-grid">
        @foreach ([
            ['calendar',    'Outlook Calendar', 'Sync ceremony milestones'],
            ['mail',        'Gmail',            'Forward vendor quotations'],
            ['phone',       'Zoom',             'Join tasting calls in one tap'],
            ['credit-card', 'Google Pay',       'Pay vendor deposits faster'],
            ['users',       'Slack',            'A channel for the wedding team'],
            ['store',       'Vendor Portal',    'Share the dossier with artisans'],
        ] as [$icon, $name, $note])
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon :name="$icon" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">{{ $name }}</b>
                    <p class="pp-note">{{ $note }}</p>
                </div>
                <button type="button" class="pp-btn" data-toast="{{ $name }} connection is coming soon.">
                    <x-pf-icon name="plus" :size="13" /> Connect
                </button>
            </div>
        @endforeach
    </div>
</x-st-card>

<div class="st-cols-2">

    {{-- ---------- Calendar sync ---------- --}}
    <x-st-card title="Calendar Sync" icon="calendar" tone="wine"
               desc="Keep ceremony times and vendor meetings in one calendar.">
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
                <p class="pp-label">What gets synced</p>
                <div class="st-row st-row--inset">
                    <x-st-chip tone="green">Ceremony times</x-st-chip>
                    <x-st-chip tone="gray">Vendor tastings</x-st-chip>
                    <x-st-chip tone="gray">Payment deadlines</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Sync window</p>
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

    {{-- ---------- Wallet passes ---------- --}}
    <x-st-card title="Wallet & Digital Passes" icon="wallet" tone="gold"
               desc="Smart passes for on-site vendor check-ins and tasting sessions.">
        <div class="st-list">
            <div class="pp-panel st-row">
                <span class="st-tile st-tile--wine"><x-pf-icon name="wallet" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">Apple Wallet</b>
                    <p class="pp-note">Couple Smart Pass + 2 VIP guest passes</p>
                </div>
                <x-st-chip tone="green">2 issued</x-st-chip>
            </div>

            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon name="qr-code" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">Google Wallet</b>
                    <p class="pp-note">Ready to issue when a vendor requests it</p>
                </div>
                <x-st-chip tone="gray">Not issued</x-st-chip>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Pass identifier</p>
                <p class="pp-val">WS-LK-4912-CJ</p>
                <p class="pp-note">Expires in 60 days • regenerate from the wallet app</p>
            </div>
        </div>
    </x-st-card>
</div>

{{-- ---------- Sync activity ---------- --}}
<x-st-card title="Sync Activity" icon="clock" tone="wine"
           desc="The last few hand-offs between WeddingSphere and your services.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Service</th>
                    <th>Event</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ([
                    ['Today, 10:14 AM',    'Google Calendar',   '18 milestone events refreshed',     'Synced',   'green'],
                    ['Today, 09:02 AM',    'WhatsApp VIP Bot',  'Vendor quotation alert delivered',  'Sent',     'green'],
                    ['Yesterday, 6:40 PM', 'Apple Wallet',      'VIP pass re-issued for tasting',    'Issued',   'green'],
                    ['08 Dec, 2:11 AM',    'Postmark Delivery', '3 bounces detected - retry queued', 'Retrying', 'gold'],
                ] as [$when, $service, $event, $status, $tone])
                    <tr>
                        <td class="st-muted st-nowrap">{{ $when }}</td>
                        <td class="st-strong">{{ $service }}</td>
                        <td class="st-muted">{{ $event }}</td>
                        <td><x-st-chip :tone="$tone">{{ $status }}</x-st-chip></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-st-card>

{{-- ============ pop-up windows ============ --}}
<dialog id="confirmDisconnect" class="pp-dialog">
    <form data-demo="That service was disconnected (demo only).">
        <div class="pp-dialog-head">
            <div>
                <h2>Disconnect this service?</h2>
                <p>Automatic updates stop immediately. You can reconnect at any time.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <p class="st-dialog-text">
            <b data-confirm-name>This service</b> will no longer send alerts or sync milestones with your dossier.
        </p>

        <div class="st-dialog-box">
            <x-pf-icon name="shield-check" :size="13" /> Contracts, invoices and escrow records stay exactly where they are.
        </div>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Keep Connected</button>
            <button type="submit" class="pp-btn st-danger">Disconnect</button>
        </div>
    </form>
</dialog>
