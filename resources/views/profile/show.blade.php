@extends('layouts.profile')

@section('title', 'Profile & Identity - WeddingSphere')

@php
    $editTitle = $wedding ? $heroTitle : $user->name;
    $workspaceUrl = match ($user->role) {
        'vendor' => route('vendor.dashboard'),
        'admin' => route('admin.overview'),
        default => route('workspace.overview'),
    };
@endphp

@section('account')

{{-- ============ Breadcrumb + status chips ============ --}}
<div class="pp-crumbs">
    <span>Settings</span><span>/</span><span class="pp-here">Profile &amp; Identity</span>
    <i class="pp-sep"></i>
    <span class="pp-chip pp-chip--gray">Account #{{ $accountCode }}</span>
    <span class="pp-chip pp-chip--gold"><x-pf-icon name="circle-check" :size="10" /> {{ ucfirst((string) $user->role) }} Profile</span>
    @if ($user->email_verified_at)
        <span class="pp-chip pp-chip--green"><x-pf-icon name="shield-check" :size="10" /> Email Verified</span>
    @endif
</div>

@if (session('status'))
    <div id="profileFlashStatus" class="pp-chip pp-chip--green" role="status" style="margin-top: 14px;">
        <x-pf-icon name="circle-check" :size="11" /> {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="pp-chip pp-chip--red" role="alert" style="margin-top: 14px;">
        <x-pf-icon name="circle-alert" :size="11" /> {{ $errors->first() }}
    </div>
@endif

{{-- ============ Title + action buttons ============ --}}
<div class="pp-head">
    <div>
        <h1 class="pp-title">Profile &amp; Identity Overview</h1>
        <p class="pp-lead">Manage your profile, wedding plan details, and contact information.</p>
    </div>

    <div class="pp-actions">
        <a href="{{ $workspaceUrl }}" class="pp-btn">
            <x-pf-icon name="external-link" :size="14" /> Open Workspace
        </a>
        <a href="{{ route('settings.show', 'notifications') }}" class="pp-btn">
            <x-pf-icon name="sliders" :size="14" /> Alert Preferences
        </a>
        <button type="button" data-open-edit class="pp-btn pp-btn--primary">
            <x-pf-icon name="edit" :size="14" /> Edit Profile
        </button>
    </div>
</div>

{{-- ============ Hero banner + stats strip ============ --}}
<div class="pp-hero-wrap">
    <section class="pp-hero">
        {{-- background photo: public/images/profile/hero-couple.jpg (removes itself if the file is missing) --}}
        <img class="pp-hero-img" src="{{ asset('images/profile/hero-couple.jpg') }}" alt="" onerror="this.remove()">

        <span class="pp-hero-live"><i class="pp-dot"></i> {{ $user->email_verified_at ? 'Profile Verified' : 'Active Account' }}</span>

        <div class="pp-hero-bottom">
            <div class="pp-hero-people">
                <div class="pp-faces">
                    @foreach ($faces as $face)
                        @if (! empty($face['photoUrl']))
                            <img src="{{ $face['photoUrl'] }}" alt="{{ $face['alt'] }}">
                        @else
                            <span class="pp-face-badge" aria-label="{{ $face['alt'] }}">{{ $face['initials'] }}</span>
                        @endif
                    @endforeach
                </div>
                <div>
                    <h2 class="pp-hero-name">
                        {{ $heroTitle }}
                        <x-pf-icon name="badge-check" :size="16" />
                    </h2>
                    <p class="pp-hero-sub">
                        <span>{{ $ceremonyLabel }}</span>
                        <i class="pp-bullet"></i>
                        <b>{{ $weddingDateLabel }}</b>
                    </p>
                    <span class="pp-chip pp-chip--wine">{{ $countdownLabel }}</span>
                </div>
            </div>

            <div class="pp-nekath">
                <span class="pp-nekath-ico"><x-pf-icon name="sparkles" :size="16" /></span>
                <div>
                    <small>{{ $nekathCaption }}</small>
                    <b>{{ $nekathLabel }}</b>
                </div>
            </div>
        </div>
    </section>

    <div class="pp-stats">
        @foreach ($stats as $stat)
            <div class="pp-stat">
                <span class="pp-stat-ico"><x-pf-icon :name="$stat['icon']" :size="18" /></span>
                <div>
                    <small>{{ $stat['label'] }}</small>
                    <p class="pp-stat-val">
                        {{ $stat['value'] }}
                        @isset($stat['bar'])
                            <span class="pp-bar"><i style="width: {{ $stat['bar'] }}%"></i></span>
                        @endisset
                    </p>
                    <p class="pp-stat-sub {{ $stat['subClass'] }}">{{ $stat['sub'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- ============ Bride + Groom identity cards ============ --}}
<div class="pp-people">
    @foreach ($people as $p)
        <article class="pp-card pp-person">
            <header class="pp-person-head">
                <div class="pp-person-id">
                    @if (! empty($p['photoUrl']))
                        <img src="{{ $p['photoUrl'] }}" alt="{{ $p['name'] }}">
                    @else
                        <span class="pp-person-avatar" aria-label="{{ $p['name'] }}">{{ $p['initials'] }}</span>
                    @endif
                    <div>
                        <h3 class="pp-person-name">
                            {{ $p['name'] }} <span class="pp-chip pp-chip--{{ $p['roleTone'] }}">{{ $p['role'] }}</span>
                        </h3>
                        <p class="pp-person-pref">{{ $p['preferred'] }}</p>
                    </div>
                </div>
                <span class="pp-chip pp-chip--green"><x-pf-icon name="shield-check" :size="10" /> {{ $user->email_verified_at ? 'Verified' : 'Active' }}</span>
            </header>

            <div class="pp-stack">
                {{-- contact --}}
                <div class="pp-panel">
                    <div class="pp-row-between">
                        <p class="pp-label">Contact Details</p>
                        <button type="button" data-open-edit class="pp-wa"><x-pf-icon name="edit" :size="11" /> Edit</button>
                    </div>
                    <div class="pp-contact">
                        <span><x-pf-icon name="mail" :size="13" />{{ $p['email'] }}</span>
                        <span class="pp-ph"><x-pf-icon name="phone" :size="13" />{{ $p['phone'] }}</span>
                    </div>
                </div>

                {{-- account code + role --}}
                <div class="pp-two">
                    <div class="pp-panel">
                        <p class="pp-label">{{ $p['leftLabel'] }}</p>
                        <p class="pp-big">{{ $p['leftVal'] }} <x-pf-icon name="circle-check" :size="14" /></p>
                        <p class="pp-note">{{ $p['leftNote'] }}</p>
                    </div>
                    <div class="pp-panel">
                        <p class="pp-label">{{ $p['rightLabel'] }}</p>
                        <p class="pp-big is-wine">{{ $p['rightVal'] }}</p>
                        <p class="pp-note">{{ $p['rightNote'] }}</p>
                    </div>
                </div>

                {{-- location --}}
                <div class="pp-panel">
                    <div class="pp-row-between">
                        <p class="pp-label">{{ $p['locTitle'] }}</p>
                        <span class="pp-prov">{{ $p['locBadge'] }}</span>
                    </div>
                    <p class="pp-addr">{{ $p['locText'] }}</p>
                </div>

                {{-- preferences --}}
                @if (! empty($p['tags']))
                    <div class="pp-panel">
                        <p class="pp-label">Ceremony &amp; Profile Tags</p>
                        <div class="pp-tags">
                            @foreach ($p['tags'] as $tag)
                                <span>{{ $tag }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <footer class="pp-person-foot">
                <span class="pp-fmuted"><x-pf-icon :name="$p['footIcon']" :size="13" /> {{ $p['footText'] }}</span>
                <a href="{{ route('settings.show', 'security') }}" class="pp-review">Security Settings <x-pf-icon name="chevron-right" :size="12" /></a>
            </footer>
        </article>
    @endforeach
</div>

{{-- ============ Lower area: left column (event + verification), right column (presence) ============ --}}
<div class="pp-lower">

    <div class="pp-col">
        {{-- Wedding details --}}
        <section class="pp-card">
            <header class="pp-sec-head">
                <div class="pp-sec-title">
                    <span class="pp-sec-ico pp-sec-ico--wine"><x-pf-icon name="party" :size="17" /></span>
                    <div>
                        <h3>{{ $wedding ? 'Wedding Details' : 'Account Details' }}</h3>
                        <p>{{ $wedding ? 'Synced with your active couple workspace' : 'Your signed-in WeddingSphere account summary' }}</p>
                    </div>
                </div>
                <button type="button" data-open-edit class="pp-small-btn">Edit Details</button>
            </header>

            <div class="pp-grid2">
                @foreach ($ceremony as $row)
                    <div class="pp-panel">
                        <p class="pp-label">{{ $row['label'] }}</p>
                        <p class="pp-val">{{ $row['value'] }}</p>
                        <p class="pp-note">{{ $row['note'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="pp-panel pp-venue">
                <x-pf-icon name="map-pin" :size="16" />
                <div class="pp-grow">
                    <b>{{ $venueDisplay }}</b>
                    <p class="pp-note">{{ $locationLabel }} • {{ $wedding ? ucfirst((string) ($wedding->status ?? 'active')).' wedding' : ucfirst((string) $user->role) }}</p>
                </div>
                <span class="pp-chip pp-chip--gray">{{ $wedding ? 'Active Venue' : 'Account' }}</span>
            </div>
        </section>

        {{-- Verification & security --}}
        <section class="pp-card">
            <header class="pp-sec-head">
                <div class="pp-sec-title">
                    <span class="pp-sec-ico pp-sec-ico--green"><x-pf-icon name="gavel" :size="17" /></span>
                    <div>
                        <h3>Verification &amp; Security</h3>
                        <p>Live account &amp; notification status</p>
                    </div>
                </div>
                <span class="pp-chip pp-chip--green"><x-pf-icon name="check" :size="10" /> Protected</span>
            </header>

            <div class="pp-checks">
                @foreach ($checks as $c)
                    <div class="pp-panel pp-check">
                        <x-pf-icon :name="$c['icon']" :size="16" />
                        <div class="pp-grow">
                            <b>{{ $c['title'] }}</b>
                            <p class="pp-note">{{ $c['note'] }}</p>
                        </div>
                        <span class="pp-status"><i class="pp-dot"></i> {{ $c['status'] }}</span>
                    </div>
                @endforeach

                {{-- concierge desk --}}
                <div class="pp-director">
                    <span class="pp-director-ico"><x-pf-icon name="headset" :size="18" /></span>
                    <div class="pp-grow">
                        <small>WeddingSphere Concierge Desk</small>
                        <b>24/7 Planning &amp; Escrow Support</b>
                        <p class="pp-note">+94 11 750 2025 • Colombo Support</p>
                    </div>
                    <a href="tel:+94117502025" class="pp-call"><x-pf-icon name="phone" :size="13" /> Call</a>
                </div>
            </div>
        </section>
    </div>

    <div class="pp-col">
        {{-- Connected notification channels --}}
        <section class="pp-card">
            <div class="pp-sec-plain">
                <h3>Connected Alert Channels</h3>
                <p>Your live contact &amp; notification settings</p>
            </div>

            <div class="pp-services">
                @foreach ($services as $s)
                    <div class="pp-panel pp-service">
                        <span class="pp-service-ico"><x-pf-icon :name="$s['icon']" :size="16" /></span>
                        <div class="pp-grow">
                            <b>{{ $s['name'] }}</b>
                            <p class="pp-note">{{ $s['note'] }}</p>
                        </div>
                        <span class="pp-chip pp-chip--{{ $s['tone'] }}">{{ $s['status'] }}</span>
                    </div>
                @endforeach

                <a href="{{ route('settings.show', 'notifications') }}" class="pp-connect">
                    <x-pf-icon name="sliders" :size="14" /> Manage Notification Preferences
                </a>
            </div>
        </section>
    </div>
</div>

{{-- ============ Bottom info line ============ --}}
<div class="pp-bottom">
    <span><x-pf-icon name="circle-check" :size="13" /> Account ID: <strong>{{ $accountUuid }}</strong></span>
    <span>
        <em style="font-style:normal">Last updated: {{ $lastUpdated ? $lastUpdated->format('M j, Y g:i A') : 'Recently' }}</em>
        <a href="{{ route('settings.show', 'sessions') }}">Manage Sessions</a>
    </span>
</div>

{{-- ============ "Edit Profile" pop-up window ============ --}}
<dialog id="editProfileDialog" class="pp-dialog" @if ($errors->any()) data-auto-open="true" @endif>
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" id="editProfileForm">
        @csrf
        @method('PUT')

        <div class="pp-dialog-head">
            <div>
                <h2>Edit Profile</h2>
                <p>Update your photo, contact details{{ $wedding ? ', and wedding information' : '' }}.</p>
            </div>
            <button type="button" data-close-edit class="pp-x" aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        {{-- profile photo upload with live preview --}}
        <div class="pp-photo-row">
            <span class="pp-photo-circle">
                <img id="photoPreview"
                     src="{{ $user->profile_photo_url ?? '' }}"
                     alt="{{ $editTitle }}"
                     class="{{ $user->profile_photo_url ? '' : 'pp-hidden' }}">
                <span id="photoPlaceholder" class="{{ $user->profile_photo_url ? 'pp-hidden' : '' }}">
                    <x-pf-icon name="user" :size="26" />
                </span>
            </span>
            <div>
                <b>Profile photo</b>
                <p>JPG, PNG or WebP (up to 3 MB).</p>
                <label class="pp-file">
                    <x-pf-icon name="camera" :size="13" /> Choose photo
                    <input id="photoInput" name="photo" type="file" accept="image/png,image/jpeg,image/webp">
                </label>
                @error('photo')
                    <p class="pp-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="pp-form-grid">
            @if ($wedding)
                <div>
                    <label for="e_name1">Bride name</label>
                    <div class="pp-field">
                        <x-pf-icon name="user" :size="15" />
                        <input id="e_name1" name="bride_name" type="text" required
                               value="{{ old('bride_name', $wedding->bride_name) }}">
                    </div>
                    @error('bride_name')
                        <p class="pp-field-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="e_name2">Groom name</label>
                    <div class="pp-field">
                        <x-pf-icon name="user" :size="15" />
                        <input id="e_name2" name="groom_name" type="text" required
                               value="{{ old('groom_name', $wedding->groom_name) }}">
                    </div>
                    @error('groom_name')
                        <p class="pp-field-error">{{ $message }}</p>
                    @enderror
                </div>
            @else
                <div class="pp-full">
                    <label for="e_name">Full name</label>
                    <div class="pp-field">
                        <x-pf-icon name="user" :size="15" />
                        <input id="e_name" name="name" type="text" required
                               value="{{ old('name', $user->name) }}">
                    </div>
                    @error('name')
                        <p class="pp-field-error">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div>
                <label for="e_email">Primary email</label>
                <div class="pp-field">
                    <x-pf-icon name="mail" :size="15" />
                    <input id="e_email" name="email" type="email" required
                           value="{{ old('email', $user->email) }}">
                </div>
                @error('email')
                    <p class="pp-field-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="e_phone">Mobile number</label>
                <div class="pp-field">
                    <x-pf-icon name="phone" :size="15" />
                    <input id="e_phone" name="phone" type="tel"
                           value="{{ old('phone', $user->phone) }}">
                </div>
                @error('phone')
                    <p class="pp-field-error">{{ $message }}</p>
                @enderror
            </div>

            @if ($wedding)
                <div class="pp-full">
                    <label for="e_venue">Ceremony venue</label>
                    <div class="pp-field">
                        <x-pf-icon name="map-pin" :size="15" />
                        <input id="e_venue" name="venue_name" type="text"
                               value="{{ old('venue_name', $wedding->venue_name) }}">
                    </div>
                    @error('venue_name')
                        <p class="pp-field-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="e_date">Wedding date</label>
                    <div class="pp-field">
                        <x-pf-icon name="calendar" :size="15" />
                        <input id="e_date" name="wedding_date" type="date"
                               value="{{ old('wedding_date', $wedding->wedding_date?->format('Y-m-d')) }}">
                    </div>
                    @error('wedding_date')
                        <p class="pp-field-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="e_nekath">Auspicious time (Nekath)</label>
                    <div class="pp-field">
                        <x-pf-icon name="sparkles" :size="15" />
                        <input id="e_nekath" name="nekath_time" type="text" placeholder="e.g. 09:42 AM"
                               value="{{ old('nekath_time', $wedding->nekath_time) }}">
                    </div>
                    @error('nekath_time')
                        <p class="pp-field-error">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </div>

        <div class="pp-dialog-actions">
            <button type="button" data-close-edit class="pp-btn">Cancel</button>
            <button type="submit" class="pp-btn pp-btn--primary">Save Changes</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
    (function () {
        var flash = document.getElementById('profileFlashStatus');
        if (flash) {
            setTimeout(function () {
                flash.style.transition = 'opacity 0.35s ease';
                flash.style.opacity = '0';
                setTimeout(function () { flash.remove(); }, 400);
            }, 5000);
        }

        var dialog = document.getElementById('editProfileDialog');
        if (!dialog) return;

        var input = document.getElementById('photoInput');
        var preview = document.getElementById('photoPreview');
        var placeholder = document.getElementById('photoPlaceholder');

        document.querySelectorAll('[data-open-edit]').forEach(function (btn) {
            btn.addEventListener('click', function () { dialog.showModal(); });
        });
        dialog.querySelectorAll('[data-close-edit]').forEach(function (btn) {
            btn.addEventListener('click', function () { dialog.close(); });
        });
        dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });

        if (dialog.dataset.autoOpen === 'true') {
            dialog.showModal();
        }

        if (input) {
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                if (!file) return;
                var reader = new FileReader();
                reader.onload = function (ev) {
                    preview.src = ev.target.result;
                    preview.classList.remove('pp-hidden');
                    placeholder.classList.add('pp-hidden');
                };
                reader.readAsDataURL(file);
            });
        }
    })();
</script>
@endpush
