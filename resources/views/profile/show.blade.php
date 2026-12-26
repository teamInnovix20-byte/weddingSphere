@extends('layouts.profile')

@section('title', 'Profile & Identity - WeddingSphere')

@php
    $userPhoto = $user->profile_photo_url;
    $emailVerified = $user->email_verified_at !== null;
    $isCouple = $user->role === 'couple';
    $bride = $members->firstWhere('role', \App\Models\WeddingMember::ROLE_BRIDE);
    $groom = $members->firstWhere('role', \App\Models\WeddingMember::ROLE_GROOM);
    $deferredServices = [
        ['icon' => 'message',  'name' => 'WhatsApp',        'note' => 'External messaging integration not connected'],
        ['icon' => 'calendar', 'name' => 'Google Calendar', 'note' => 'Calendar sync not connected yet'],
        ['icon' => 'wallet',   'name' => 'Apple Wallet',    'note' => 'Digital passes coming later'],
        ['icon' => 'mail',     'name' => 'Email & SMS',     'note' => 'External delivery not connected yet'],
    ];
    $profileError = $errors->first();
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
<<<<<<< HEAD
    <span class="pp-chip pp-chip--gray">Account #{{ $user->id }}</span>
    <span class="pp-chip pp-chip--gold">{{ $user->accountTypeLabel() }} Account</span>
    <span class="pp-chip pp-chip--{{ $emailVerified ? 'green' : 'gray' }}">
        <x-pf-icon :name="$emailVerified ? 'circle-check' : 'mail'" :size="10" />
        {{ $emailVerified ? 'Email verified' : 'Email not verified' }}
    </span>
=======
    <span class="pp-chip pp-chip--gray">Account #{{ $accountCode }}</span>
    <span class="pp-chip pp-chip--gold"><x-pf-icon name="circle-check" :size="10" /> {{ ucfirst((string) $user->role) }} Profile</span>
    @if ($user->email_verified_at)
        <span class="pp-chip pp-chip--green"><x-pf-icon name="shield-check" :size="10" /> Email Verified</span>
    @endif
>>>>>>> main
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
<<<<<<< HEAD
        <p class="pp-lead">Manage your profile, wedding details and contact information.</p>
    </div>

    <div class="pp-actions">
        <a href="{{ route('profile.download') }}" class="pp-btn">
            <x-pf-icon name="download" :size="14" /> Download Profile
        </a>
=======
        <p class="pp-lead">Manage your profile, wedding plan details, and contact information.</p>
    </div>

    <div class="pp-actions">
        <a href="{{ $workspaceUrl }}" class="pp-btn">
            <x-pf-icon name="external-link" :size="14" /> Open Workspace
        </a>
        <a href="{{ route('settings.show', 'notifications') }}" class="pp-btn">
            <x-pf-icon name="sliders" :size="14" /> Alert Preferences
        </a>
>>>>>>> main
        <button type="button" data-open-edit class="pp-btn pp-btn--primary">
            <x-pf-icon name="edit" :size="14" /> Edit Profile
        </button>
    </div>
</div>

@if (session('status'))
    <div class="pp-chip pp-chip--green" role="status" style="margin-top: 12px;">
        <x-pf-icon name="circle-check" :size="11" /> {{ session('status') }}
    </div>
@endif

@if ($profileError)
    <div class="pp-chip pp-chip--red" role="alert" style="margin-top: 12px;">
        <x-pf-icon name="circle-alert" :size="11" /> {{ $profileError }}
    </div>
@endif

{{-- ============ Hero banner + stats strip ============ --}}
<div class="pp-hero-wrap">
    <section class="pp-hero">
        <img class="pp-hero-img" src="{{ asset('images/profile/hero-couple.jpg') }}" alt="" onerror="this.remove()">

<<<<<<< HEAD
        <span class="pp-hero-live">
            <i class="pp-dot"></i> {{ $user->accountStatusLabel() }} Account
        </span>
=======
        <span class="pp-hero-live"><i class="pp-dot"></i> {{ $user->email_verified_at ? 'Profile Verified' : 'Active Account' }}</span>
>>>>>>> main

        <div class="pp-hero-bottom">
            <div class="pp-hero-people">
                <div class="pp-faces">
<<<<<<< HEAD
                    @if ($userPhoto)
                        <img src="{{ $userPhoto }}" alt="{{ $coupleNames }}">
                    @else
                        <span class="pp-who-avatar" style="width: 54px; height: 54px; background: rgba(255,255,255,0.92); color: #5b2234;">
                            <x-pf-icon name="user" :size="24" />
                        </span>
                    @endif
                </div>
                <div>
                    <h2 class="pp-hero-name">
                        {{ $coupleNames }}
                        @if ($emailVerified)
                            <x-pf-icon name="badge-check" :size="16" />
                        @endif
                    </h2>
                    <p class="pp-hero-sub">
                        @if ($ceremonyLabel)
                            <span>{{ $ceremonyLabel }}</span>
                        @else
                            <span>{{ $user->email }}</span>
                        @endif
                        @if ($wedding?->wedding_date)
                            <i class="pp-bullet"></i>
                            <b>{{ $wedding->wedding_date->format('M j, Y') }}</b>
                        @endif
                    </p>
                    @if ($daysToGo !== null)
                        <span class="pp-chip pp-chip--wine">{{ $daysToGo }} {{ $daysToGo === 1 ? 'day' : 'days' }} to go</span>
                    @endif
                </div>
            </div>

            @if ($wedding?->nekath_time)
                <div class="pp-nekath">
                    <span class="pp-nekath-ico"><x-pf-icon name="sparkles" :size="16" /></span>
                    <div>
                        <small>Auspicious Time</small>
                        <b>{{ $wedding->nekath_time }}</b>
                    </div>
=======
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
>>>>>>> main
                </div>
            @endif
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

{{-- ============ Couple member identity cards ============ --}}
@if ($members->isNotEmpty())
<div class="pp-people">
    @foreach ($members as $member)
        @php
            $tags = array_values(array_filter(array_merge(
                is_array($member->dress_preferences) ? $member->dress_preferences : [],
                is_array($member->dietary_preferences) ? $member->dietary_preferences : [],
            )));
            $nicVerified = $member->hasVerifiedNic();
        @endphp
        <article class="pp-card pp-person">
            <header class="pp-person-head">
                <div class="pp-person-id">
<<<<<<< HEAD
                    <span class="pp-who-avatar" style="width: 44px; height: 44px;">
                        <x-pf-icon name="user" :size="18" />
                    </span>
=======
                    @if (! empty($p['photoUrl']))
                        <img src="{{ $p['photoUrl'] }}" alt="{{ $p['name'] }}">
                    @else
                        <span class="pp-person-avatar" aria-label="{{ $p['name'] }}">{{ $p['initials'] }}</span>
                    @endif
>>>>>>> main
                    <div>
                        <h3 class="pp-person-name">
                            {{ $member->full_name }}
                            <span class="pp-chip pp-chip--{{ $member->role === 'bride' ? 'gold' : 'gray' }}">{{ $member->roleLabel() }}</span>
                        </h3>
                        <p class="pp-person-pref">{{ $member->preferred_name ?: 'Add preferred name in Edit Profile' }}</p>
                    </div>
                </div>
<<<<<<< HEAD
                <span class="pp-chip pp-chip--{{ $nicVerified ? 'green' : 'gray' }}">
                    <x-pf-icon :name="$nicVerified ? 'shield-check' : 'id-card'" :size="10" />
                    {{ $nicVerified ? 'ID Verified' : 'ID not verified' }}
                </span>
=======
                <span class="pp-chip pp-chip--green"><x-pf-icon name="shield-check" :size="10" /> {{ $user->email_verified_at ? 'Verified' : 'Active' }}</span>
>>>>>>> main
            </header>

            <div class="pp-stack">
                <div class="pp-panel">
<<<<<<< HEAD
                    <p class="pp-label">Contact Details</p>
=======
                    <div class="pp-row-between">
                        <p class="pp-label">Contact Details</p>
                        <button type="button" data-open-edit class="pp-wa"><x-pf-icon name="edit" :size="11" /> Edit</button>
                    </div>
>>>>>>> main
                    <div class="pp-contact">
                        <span><x-pf-icon name="mail" :size="13" />{{ $member->email ?: 'Not provided' }}</span>
                        <span class="pp-ph"><x-pf-icon name="phone" :size="13" />{{ $member->phone ?: 'Not provided' }}</span>
                    </div>
                </div>

<<<<<<< HEAD
                <div class="pp-two">
                    <div class="pp-panel">
                        <p class="pp-label">National ID</p>
                        <p class="pp-big">{{ $member->nic_number ?: 'Not provided' }}</p>
                        <p class="pp-note">{{ $nicVerified ? 'Verified' : 'Encrypted locally • verification coming later' }}</p>
                    </div>
                    <div class="pp-panel">
                        <p class="pp-label">Payment Approval</p>
                        <p class="pp-big is-wine">{{ $member->authorityLabel() }}</p>
                        <p class="pp-note">Used when payment approval is enabled</p>
                    </div>
                </div>

                <div class="pp-panel">
                    <div class="pp-row-between">
                        <p class="pp-label">Home Address</p>
                        <span class="pp-prov">{{ $member->province ?: '—' }}</span>
                    </div>
                    <p class="pp-addr">{{ $member->address ?: 'Not provided' }}</p>
                </div>

                <div class="pp-panel">
                    <p class="pp-label">Dress &amp; Food Preferences</p>
                    @if ($tags !== [])
                        <div class="pp-tags">
                            @foreach ($tags as $tag)
                                <span>{{ $tag }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="pp-note">No preferences added yet.</p>
                    @endif
                </div>
            </div>

            <footer class="pp-person-foot">
                <span class="pp-fmuted"><x-pf-icon name="lock-keyhole" :size="13" /> ID document verification is coming later</span>
                <button type="button" data-open-edit class="pp-review" style="background:none;border:0;cursor:pointer;">Edit <x-pf-icon name="chevron-right" :size="12" /></button>
=======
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
>>>>>>> main
            </footer>
        </article>
    @endforeach
</div>
@else
<section class="pp-card">
    <header class="pp-sec-head">
        <div class="pp-sec-title">
            <span class="pp-sec-ico pp-sec-ico--wine"><x-pf-icon name="user" :size="17" /></span>
            <div>
                <h3>Account Details</h3>
                <p>Your primary sign-in identity</p>
            </div>
        </div>
        <button type="button" data-open-edit class="pp-small-btn">Edit Profile</button>
    </header>
    <div class="pp-grid2">
        <div class="pp-panel">
            <p class="pp-label">Full Name</p>
            <p class="pp-val">{{ $user->name }}</p>
        </div>
        <div class="pp-panel">
            <p class="pp-label">Email Address</p>
            <p class="pp-val">{{ $user->email }}</p>
        </div>
        <div class="pp-panel">
            <p class="pp-label">Mobile Number</p>
            <p class="pp-val">{{ $user->phone ?: 'Not provided' }}</p>
        </div>
        <div class="pp-panel">
            <p class="pp-label">Account Type</p>
            <p class="pp-val">{{ $user->accountTypeLabel() }}</p>
        </div>
    </div>
</section>
@endif

{{-- ============ Lower area ============ --}}
<div class="pp-lower">
    <div class="pp-col">
        @if ($isCouple)
        <section class="pp-card">
            <header class="pp-sec-head">
                <div class="pp-sec-title">
                    <span class="pp-sec-ico pp-sec-ico--wine"><x-pf-icon name="party" :size="17" /></span>
                    <div>
<<<<<<< HEAD
                        <h3>Wedding Details</h3>
                        <p>Saved on your WeddingSphere profile</p>
=======
                        <h3>{{ $wedding ? 'Wedding Details' : 'Account Details' }}</h3>
                        <p>{{ $wedding ? 'Synced with your active couple workspace' : 'Your signed-in WeddingSphere account summary' }}</p>
>>>>>>> main
                    </div>
                </div>
                <button type="button" data-open-edit class="pp-small-btn">Edit Details</button>
            </header>

            <div class="pp-grid2">
                <div class="pp-panel">
                    <p class="pp-label">Wedding Theme</p>
                    <p class="pp-val">{{ $wedding?->theme ?: 'Not set yet' }}</p>
                </div>
                <div class="pp-panel">
                    <p class="pp-label">Location</p>
                    <p class="pp-val">{{ $wedding?->location ?: 'Not set yet' }}</p>
                </div>
                <div class="pp-panel">
                    <p class="pp-label">Wedding Date</p>
                    <p class="pp-val">{{ $wedding?->wedding_date?->format('M j, Y') ?: 'Not set yet' }}</p>
                </div>
                <div class="pp-panel">
                    <p class="pp-label">Ceremony Style</p>
                    <p class="pp-val">{{ $ceremonyLabel ?: 'Not set yet' }}</p>
                </div>
            </div>

            <div class="pp-panel pp-venue">
                <x-pf-icon name="map-pin" :size="16" />
                <div class="pp-grow">
<<<<<<< HEAD
                    <b>{{ $wedding?->venue_name ?: 'Venue not added yet' }}</b>
                    <p class="pp-note">{{ $wedding?->location ?: 'Add your venue and location in Edit Profile' }}</p>
                </div>
                <span class="pp-chip pp-chip--gray">{{ $wedding?->venue_name ? 'Saved' : 'Pending' }}</span>
=======
                    <b>{{ $venueDisplay }}</b>
                    <p class="pp-note">{{ $locationLabel }} • {{ $wedding ? ucfirst((string) ($wedding->status ?? 'active')).' wedding' : ucfirst((string) $user->role) }}</p>
                </div>
                <span class="pp-chip pp-chip--gray">{{ $wedding ? 'Active Venue' : 'Account' }}</span>
>>>>>>> main
            </div>

            @if ($wedding?->notes)
                <div class="pp-panel" style="margin-top: 10px;">
                    <p class="pp-label">Notes</p>
                    <p class="pp-note">{{ $wedding->notes }}</p>
                </div>
            @endif
        </section>
        @endif

        <section class="pp-card">
            <header class="pp-sec-head">
                <div class="pp-sec-title">
                    <span class="pp-sec-ico pp-sec-ico--green"><x-pf-icon name="gavel" :size="17" /></span>
                    <div>
                        <h3>Verification &amp; Security</h3>
<<<<<<< HEAD
                        <p>Current verification status for your account</p>
                    </div>
                </div>
                <a href="{{ route('settings.show', 'security') }}" class="pp-small-btn">Open Security</a>
            </header>

            <div class="pp-checks">
                <div class="pp-panel pp-check">
                    <x-pf-icon name="mail" :size="16" />
                    <div class="pp-grow">
                        <b>Email Verification</b>
                        <p class="pp-note">{{ $emailVerified ? 'Verified on '.$user->email_verified_at->format('M j, Y') : 'External email verification is not connected yet' }}</p>
                    </div>
                    <span class="pp-chip pp-chip--{{ $emailVerified ? 'green' : 'gray' }}">{{ $emailVerified ? 'Verified' : 'Pending' }}</span>
                </div>

                <div class="pp-panel pp-check">
                    <x-pf-icon name="id-card" :size="16" />
                    <div class="pp-grow">
                        <b>National ID Verification</b>
                        <p class="pp-note">Third-party registry verification is deferred for now</p>
                    </div>
                    <span class="pp-chip pp-chip--gray">Coming later</span>
=======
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
>>>>>>> main
                </div>
            </div>
        </section>
    </div>

    <div class="pp-col">
<<<<<<< HEAD
        <section class="pp-card">
            <div class="pp-sec-plain">
                <h3>Connected Apps</h3>
                <p>External integrations are not enabled yet</p>
=======
        {{-- Connected notification channels --}}
        <section class="pp-card">
            <div class="pp-sec-plain">
                <h3>Connected Alert Channels</h3>
                <p>Your live contact &amp; notification settings</p>
>>>>>>> main
            </div>

            <div class="pp-services">
                @foreach ($deferredServices as $s)
                    <div class="pp-panel pp-service">
                        <span class="pp-service-ico"><x-pf-icon :name="$s['icon']" :size="16" /></span>
                        <div class="pp-grow">
                            <b>{{ $s['name'] }}</b>
                            <p class="pp-note">{{ $s['note'] }}</p>
                        </div>
                        <span class="pp-chip pp-chip--gray">Not connected</span>
                    </div>
                @endforeach

<<<<<<< HEAD
                <a href="{{ route('settings.show', 'connected') }}" class="pp-connect">
                    <x-pf-icon name="link" :size="14" /> View Connected Accounts
=======
                <a href="{{ route('settings.show', 'notifications') }}" class="pp-connect">
                    <x-pf-icon name="sliders" :size="14" /> Manage Notification Preferences
>>>>>>> main
                </a>
            </div>
        </section>
    </div>
</div>

{{-- ============ Bottom info line ============ --}}
<div class="pp-bottom">
<<<<<<< HEAD
    <span><x-pf-icon name="circle-check" :size="13" /> Account ID: <strong>#{{ $user->id }}</strong></span>
    <span>
        <em style="font-style:normal">Last updated: {{ $user->updated_at?->diffForHumans() ?? 'Just now' }}</em>
        <a href="{{ route('settings.show', 'security') }}">View Activity Log</a>
=======
    <span><x-pf-icon name="circle-check" :size="13" /> Account ID: <strong>{{ $accountUuid }}</strong></span>
    <span>
        <em style="font-style:normal">Last updated: {{ $lastUpdated ? $lastUpdated->format('M j, Y g:i A') : 'Recently' }}</em>
        <a href="{{ route('settings.show', 'sessions') }}">Manage Sessions</a>
>>>>>>> main
    </span>
</div>

{{-- ============ "Edit Profile" pop-up window ============ --}}
<<<<<<< HEAD
<dialog id="editProfileDialog" class="pp-dialog">
    <div class="pp-dialog-head">
        <div>
            <h2>Edit Profile</h2>
            <p>Update your photo, account and wedding details.</p>
=======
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
>>>>>>> main
        </div>
        <button type="button" data-close-edit class="pp-x" aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
    </div>

<<<<<<< HEAD
    {{-- Separate photo upload / remove forms --}}
    <div class="pp-photo-row">
        <span class="pp-photo-circle">
            <img id="photoPreview" src="{{ $userPhoto ?: '' }}" alt="Profile photo preview" class="{{ $userPhoto ? '' : 'pp-hidden' }}">
            <span id="photoPlaceholder" class="{{ $userPhoto ? 'pp-hidden' : '' }}"><x-pf-icon name="user" :size="26" /></span>
        </span>
        <div>
            <b>Profile photo</b>
            <p>JPG, PNG or WebP (max 2 MB).</p>
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:6px;">
                <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" style="display:inline-flex; gap:6px; align-items:center;">
                    @csrf
                    <label class="pp-file">
                        <x-pf-icon name="camera" :size="13" /> Choose photo
                        <input id="photoInput" name="photo" type="file" accept="image/png,image/jpeg,image/webp" required>
                    </label>
                    <button type="submit" class="pp-btn">Upload</button>
                </form>

                @if ($userPhoto)
                    <form method="POST" action="{{ route('profile.photo.destroy') }}" style="display:inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="pp-btn">Remove</button>
                    </form>
                @endif
=======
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
>>>>>>> main
            </div>
        </div>
    </div>

    {{-- Main profile update form --}}
    <form method="POST" action="{{ route('profile.update') }}" id="editProfileForm">
        @csrf
        @method('PATCH')

        <div class="pp-form-grid">
<<<<<<< HEAD
            <div>
                <label for="e_account_name">Account name</label>
                <div class="pp-field"><x-pf-icon name="user" :size="15" /><input id="e_account_name" name="name" type="text" value="{{ old('name', $user->name) }}" required></div>
            </div>
            <div>
                <label for="e_phone">Mobile number</label>
                <div class="pp-field"><x-pf-icon name="phone" :size="15" /><input id="e_phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}"></div>
            </div>
            <div>
                <label for="e_email">Primary email</label>
                <div class="pp-field"><x-pf-icon name="mail" :size="15" /><input id="e_email" name="email" type="email" value="{{ old('email', $user->email) }}" required></div>
            </div>
            <div>
                <label for="e_current_password">Current password (if changing email)</label>
                <div class="pp-field"><x-pf-icon name="lock" :size="15" /><input id="e_current_password" name="current_password" type="password" autocomplete="current-password" placeholder="Required only for email change"></div>
            </div>

            @if ($isCouple)
                <div>
                    <label for="e_bride_name">Bride name</label>
                    <div class="pp-field"><x-pf-icon name="user" :size="15" /><input id="e_bride_name" name="bride_name" type="text" value="{{ old('bride_name', $wedding?->bride_name ?? $bride?->full_name) }}" required></div>
                </div>
                <div>
                    <label for="e_groom_name">Groom name</label>
                    <div class="pp-field"><x-pf-icon name="user" :size="15" /><input id="e_groom_name" name="groom_name" type="text" value="{{ old('groom_name', $wedding?->groom_name ?? $groom?->full_name) }}" required></div>
                </div>
                <div>
                    <label for="e_wedding_date">Wedding date</label>
                    <div class="pp-field"><x-pf-icon name="calendar" :size="15" /><input id="e_wedding_date" name="wedding_date" type="date" value="{{ old('wedding_date', $wedding?->wedding_date?->toDateString()) }}"></div>
                </div>
                <div>
                    <label for="e_location">Location</label>
                    <div class="pp-field"><x-pf-icon name="map-pin" :size="15" /><input id="e_location" name="location" type="text" value="{{ old('location', $wedding?->location) }}"></div>
                </div>
                <div class="pp-full">
                    <label for="e_venue">Ceremony venue</label>
                    <div class="pp-field"><x-pf-icon name="map-pin" :size="15" /><input id="e_venue" name="venue_name" type="text" value="{{ old('venue_name', $wedding?->venue_name) }}"></div>
                </div>
                <div class="pp-full">
                    <label for="e_theme">Wedding theme</label>
                    <div class="pp-field"><x-pf-icon name="sparkles" :size="15" /><input id="e_theme" name="theme" type="text" value="{{ old('theme', $wedding?->theme) }}"></div>
                </div>
                <div class="pp-full">
                    <label for="e_notes">Wedding notes</label>
                    <div class="pp-field pp-field--textarea"><x-pf-icon name="edit" :size="15" /><textarea id="e_notes" name="notes" rows="2">{{ old('notes', $wedding?->notes) }}</textarea></div>
                </div>

                @foreach ($members as $member)
                    <div class="pp-full" style="margin-top:8px; padding-top:8px; border-top:1px solid rgba(91,34,52,0.08);">
                        <b style="font-size:13px;">{{ $member->roleLabel() }} details</b>
                    </div>
                    <div>
                        <label for="m_{{ $member->id }}_pref">Preferred name</label>
                        <div class="pp-field"><x-pf-icon name="user" :size="15" /><input id="m_{{ $member->id }}_pref" name="members[{{ $member->id }}][preferred_name]" type="text" value="{{ old('members.'.$member->id.'.preferred_name', $member->preferred_name) }}"></div>
                    </div>
                    <div>
                        <label for="m_{{ $member->id }}_auth">Payment approval role</label>
                        <div class="pp-field">
                            <x-pf-icon name="landmark" :size="15" />
                            <select id="m_{{ $member->id }}_auth" name="members[{{ $member->id }}][payment_authority]">
                                @foreach (\App\Models\WeddingMember::PAYMENT_AUTHORITIES as $val => $label)
                                    <option value="{{ $val }}" @selected(old('members.'.$member->id.'.payment_authority', $member->payment_authority) === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="m_{{ $member->id }}_email">Email</label>
                        <div class="pp-field"><x-pf-icon name="mail" :size="15" /><input id="m_{{ $member->id }}_email" name="members[{{ $member->id }}][email]" type="email" value="{{ old('members.'.$member->id.'.email', $member->email) }}"></div>
                    </div>
                    <div>
                        <label for="m_{{ $member->id }}_phone">Phone</label>
                        <div class="pp-field"><x-pf-icon name="phone" :size="15" /><input id="m_{{ $member->id }}_phone" name="members[{{ $member->id }}][phone]" type="tel" value="{{ old('members.'.$member->id.'.phone', $member->phone) }}"></div>
                    </div>
                    <div>
                        <label for="m_{{ $member->id }}_nic">National ID (encrypted)</label>
                        <div class="pp-field"><x-pf-icon name="id-card" :size="15" /><input id="m_{{ $member->id }}_nic" name="members[{{ $member->id }}][nic_number]" type="text" value="{{ old('members.'.$member->id.'.nic_number', $member->nic_number) }}"></div>
                    </div>
                    <div>
                        <label for="m_{{ $member->id }}_province">Province</label>
                        <div class="pp-field"><x-pf-icon name="map-pin" :size="15" /><input id="m_{{ $member->id }}_province" name="members[{{ $member->id }}][province]" type="text" value="{{ old('members.'.$member->id.'.province', $member->province) }}"></div>
                    </div>
                    <div class="pp-full">
                        <label for="m_{{ $member->id }}_address">Home address</label>
                        <div class="pp-field"><x-pf-icon name="map-pin" :size="15" /><input id="m_{{ $member->id }}_address" name="members[{{ $member->id }}][address]" type="text" value="{{ old('members.'.$member->id.'.address', $member->address) }}"></div>
                    </div>
                    <div>
                        <label for="m_{{ $member->id }}_dress">Dress preferences (comma separated)</label>
                        <div class="pp-field"><x-pf-icon name="sparkles" :size="15" /><input id="m_{{ $member->id }}_dress" name="members[{{ $member->id }}][dress_preferences]" type="text" value="{{ old('members.'.$member->id.'.dress_preferences', implode(', ', $member->dress_preferences ?? [])) }}"></div>
                    </div>
                    <div>
                        <label for="m_{{ $member->id }}_diet">Dietary preferences (comma separated)</label>
                        <div class="pp-field"><x-pf-icon name="edit" :size="15" /><input id="m_{{ $member->id }}_diet" name="members[{{ $member->id }}][dietary_preferences]" type="text" value="{{ old('members.'.$member->id.'.dietary_preferences', implode(', ', $member->dietary_preferences ?? [])) }}"></div>
                    </div>
                @endforeach
=======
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
>>>>>>> main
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
<<<<<<< HEAD
=======
        if (!dialog) return;

>>>>>>> main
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

<<<<<<< HEAD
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

        @if ($errors->any())
            dialog.showModal();
        @endif
=======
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
>>>>>>> main
    })();
</script>
@endpush
