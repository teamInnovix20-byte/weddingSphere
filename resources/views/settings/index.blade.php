@extends('layouts.profile')

{{--
    Settings shell - one page frame shared by every Settings section.
    The URL decides which section shows:
        /setting/profile | security | notifications | connected | billing | sessions
    ($section is sent from AccountController@settings)

    Layout, colours, type and spacing come from profile-page.css, so these
    pages are built from the exact same design system as Profile & Identity.
--}}

@php
    $sections = [
        'security' => [
            'label' => 'Security & Credentials',
            'title' => 'Security & Credentials',
            'lead'  => 'Control the master password, two-step verification and passkeys that protect your joint dossier and every escrow release.',
            'chips' => [
                ['label' => '2FA Enforced',       'tone' => 'green', 'icon' => 'shield-check'],
                ['label' => 'Passkey Active',     'tone' => 'gold',  'icon' => 'key'],
                ['label' => '2 Trusted Devices',  'tone' => 'gray',  'icon' => 'monitor'],
            ],
            'actions' => [
                ['label' => 'Download Audit Log',     'icon' => 'download',     'toast' => 'Security log export is coming soon.'],
                ['label' => 'Run Security Check-up',  'icon' => 'shield-check', 'primary' => true, 'toast' => 'The full security check-up arrives with the backend.'],
            ],
        ],
        'notifications' => [
            'label' => 'Notification Preferences',
            'title' => 'Notification Preferences',
            'lead'  => 'Choose how WeddingSphere reaches you for each type of update - from vendor quotations to auspicious Nekath reminders.',
            'chips' => [
                ['label' => 'Quiet Hours On',    'tone' => 'gray',  'icon' => 'clock'],
                ['label' => 'WhatsApp Primary',  'tone' => 'green', 'icon' => 'message'],
                ['label' => 'Colombo UTC+05:30', 'tone' => 'gold',  'icon' => 'sparkles'],
            ],
            'actions' => [
                ['label' => 'Notification Guide', 'icon' => 'list-checks', 'toast' => 'The notification guide is coming soon.'],
                ['label' => 'Send Test Alert',    'icon' => 'bell',        'primary' => true, 'toast' => 'A test alert was queued (demo only).'],
            ],
        ],
        'connected' => [
            'label' => 'Connected Accounts',
            'title' => 'Connected Accounts',
            'lead'  => 'Calendars, wallets and messaging services linked to your dossier. Everything syncs with the couple timeline automatically.',
            'chips' => [
                ['label' => '4 Services Linked', 'tone' => 'green', 'icon' => 'link'],
                ['label' => 'Last Sync 10:14 AM', 'tone' => 'gray', 'icon' => 'clock'],
            ],
            'actions' => [
                ['label' => 'Sync All Now',    'icon' => 'swap', 'toast' => 'All connected services would sync now (demo only).'],
                ['label' => 'Add Integration', 'icon' => 'plus', 'primary' => true, 'toast' => 'More integrations are coming soon.'],
            ],
        ],
        'billing' => [
            'label' => 'Escrow Billing & VAT',
            'title' => 'Escrow Billing & VAT',
            'lead'  => 'Your plan, tax details and invoice history - the same documents that accompany every protected escrow release.',
            'chips' => [
                ['label' => 'VAT Registered',      'tone' => 'gold',  'icon' => 'landmark'],
                ['label' => 'All Invoices Settled', 'tone' => 'green', 'icon' => 'circle-check'],
            ],
            'actions' => [
                ['label' => 'Download Statement', 'icon' => 'download',    'toast' => 'Account statement download is coming soon.'],
                ['label' => 'Make Escrow Payment', 'icon' => 'credit-card', 'primary' => true, 'toast' => 'The escrow payment window is coming soon.'],
            ],
        ],
        'sessions' => [
            'label' => 'Session Management',
            'title' => 'Session Management',
            'lead'  => 'Devices that are signed in to your account right now, plus the history of every sign-in to this dossier.',
            'chips' => [
                ['label' => '3 Active Sessions', 'tone' => 'gray',  'icon' => 'monitor'],
                ['label' => 'Auto-lock 30 min',  'tone' => 'green', 'icon' => 'lock'],
            ],
            'actions' => [
                ['label' => 'Download Login History', 'icon' => 'download', 'toast' => 'Login history export is coming soon.'],
                ['label' => 'Sign Out All Others',    'icon' => 'log-out',  'primary' => true, 'dialog' => 'signOutOthers'],
            ],
        ],
    ];

    $meta = $sections[$section];
@endphp

@section('title', $meta['title'].' - WeddingSphere')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/settings-pages.css') }}">
@endpush

@section('account')

{{-- ============ Breadcrumb + status chips ============ --}}
<div class="pp-crumbs">
    <span>Settings</span><span>/</span><span class="pp-here">{{ $meta['label'] }}</span>
    <i class="pp-sep"></i>
    @foreach ($meta['chips'] as $chip)
        <span class="pp-chip pp-chip--{{ $chip['tone'] }}"><x-pf-icon :name="$chip['icon']" :size="10" /> {{ $chip['label'] }}</span>
    @endforeach
</div>

{{-- ============ Title + action buttons ============ --}}
<div class="pp-head">
    <div>
        <h1 class="pp-title">{{ $meta['title'] }}</h1>
        <p class="pp-lead">{{ $meta['lead'] }}</p>
    </div>

    <div class="pp-actions">
        @foreach ($meta['actions'] as $action)
            @if (! empty($action['dialog']))
                <button type="button" class="pp-btn {{ ! empty($action['primary']) ? 'pp-btn--primary' : '' }}"
                        data-open-dialog="{{ $action['dialog'] }}">
                    <x-pf-icon :name="$action['icon']" :size="14" /> {{ $action['label'] }}
                </button>
            @elseif (! empty($action['href']))
                <a href="{{ $action['href'] }}" class="pp-btn {{ ! empty($action['primary']) ? 'pp-btn--primary' : '' }}"
                   @isset($action['toast']) data-toast="{{ $action['toast'] }}" @endisset>
                    <x-pf-icon :name="$action['icon']" :size="14" /> {{ $action['label'] }}
                </a>
            @else
                <button type="button" class="pp-btn {{ ! empty($action['primary']) ? 'pp-btn--primary' : '' }}"
                        @isset($action['toast']) data-toast="{{ $action['toast'] }}" @endisset>
                    <x-pf-icon :name="$action['icon']" :size="14" /> {{ $action['label'] }}
                </button>
            @endif
        @endforeach
    </div>
</div>

{{-- ============ Section body ============ --}}
<div class="st-stack">
    @include('settings.sections.'.$section)
</div>

{{-- ============ Bottom info line ============ --}}
<div class="pp-bottom">
    <span><x-pf-icon name="circle-check" :size="13" /> Preferences bound to joint couple dossier <strong>#EVT-4912</strong></span>
    <span>
        <span>Last saved: Today at 10:14 AM IST</span>
        <a href="#" data-toast="The settings change log is coming soon.">View change log</a>
    </span>
</div>

@endsection

@push('scripts')
<script>
    (function () {
        // 1. demo forms: no backend yet, so show the message and close any dialog
        document.querySelectorAll('form[data-demo]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                window.wsToast(form.dataset.demo);
                var dialog = form.closest('dialog');
                if (dialog) dialog.close();
            });
        });

        // 2. show / hide password fields
        document.querySelectorAll('[data-reveal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.dataset.reveal);
                if (!input) return;
                var hidden = input.type === 'password';
                input.type = hidden ? 'text' : 'password';
                btn.classList.toggle('is-on', hidden);
                btn.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
            });
        });

        // 3. password strength meter (security page)
        var strength = document.querySelector('[data-strength]');
        var pwNew = document.getElementById('pw_new');
        if (strength && pwNew) {
            var bars = strength.querySelector('[data-strength-bars]');
            var barsList = strength.querySelectorAll('i');
            var text = strength.querySelector('[data-strength-text]');
            var labels = ['Waiting for input', 'Too short', 'Fair', 'Strong', 'Excellent'];

            pwNew.addEventListener('input', function () {
                var value = pwNew.value;
                var score = 0;
                if (value.length >= 8) score++;
                if (value.length >= 12) score++;
                if (/[0-9]/.test(value) && /[a-zA-Z]/.test(value)) score++;
                if (/[^a-zA-Z0-9]/.test(value)) score++;
                if (!value.length) score = 0;

                barsList.forEach(function (bar, index) {
                    bar.classList.toggle('is-on', index < score);
                });
                bars.dataset.score = String(score);
                text.textContent = 'Strength: ' + labels[score];
            });
        }

        // 4. small pop-up windows (open / close)
        document.querySelectorAll('[data-open-dialog]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var dialog = document.getElementById(btn.dataset.openDialog);
                if (!dialog) return;

                if (btn.dataset.confirm) {
                    dialog.querySelectorAll('[data-confirm-name]').forEach(function (el) {
                        el.textContent = btn.dataset.confirm;
                    });
                }

                dialog.showModal();
            });
        });

        document.querySelectorAll('dialog.pp-dialog').forEach(function (dialog) {
            dialog.querySelectorAll('[data-close-dialog]').forEach(function (btn) {
                btn.addEventListener('click', function () { dialog.close(); });
            });
            dialog.addEventListener('click', function (e) {
                if (e.target === dialog) dialog.close();
            });
        });
    })();
</script>
@endpush
