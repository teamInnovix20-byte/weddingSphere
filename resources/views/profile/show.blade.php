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
@endphp

@section('account')

{{-- ============ Breadcrumb + status chips ============ --}}
<div class="pp-crumbs">
    <span>Settings</span><span>/</span><span class="pp-here">Profile &amp; Identity</span>
    <i class="pp-sep"></i>
    <span class="pp-chip pp-chip--gray">Account #{{ $user->id }}</span>
    <span class="pp-chip pp-chip--gold">{{ $user->accountTypeLabel() }} Account</span>
    <span class="pp-chip pp-chip--{{ $emailVerified ? 'green' : 'gray' }}">
        <x-pf-icon :name="$emailVerified ? 'circle-check' : 'mail'" :size="10" />
        {{ $emailVerified ? 'Email verified' : 'Email not verified' }}
    </span>
</div>

{{-- ============ Title + action buttons ============ --}}
<div class="pp-head">
    <div>
        <h1 class="pp-title">Profile &amp; Identity Overview</h1>
        <p class="pp-lead">Manage your profile, wedding details and contact information.</p>
    </div>

    <div class="pp-actions">
        <a href="{{ route('profile.download') }}" class="pp-btn">
            <x-pf-icon name="download" :size="14" /> Download Profile
        </a>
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

        <span class="pp-hero-live">
            <i class="pp-dot"></i> {{ $user->accountStatusLabel() }} Account
        </span>

        <div class="pp-hero-bottom">
            <div class="pp-hero-people">
                <div class="pp-faces">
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
                    <span class="pp-who-avatar" style="width: 44px; height: 44px;">
                        <x-pf-icon name="user" :size="18" />
                    </span>
                    <div>
                        <h3 class="pp-person-name">
                            {{ $member->full_name }}
                            <span class="pp-chip pp-chip--{{ $member->role === 'bride' ? 'gold' : 'gray' }}">{{ $member->roleLabel() }}</span>
                        </h3>
                        <p class="pp-person-pref">{{ $member->preferred_name ?: 'Add preferred name in Edit Profile' }}</p>
                    </div>
                </div>
                <span class="pp-chip pp-chip--{{ $nicVerified ? 'green' : 'gray' }}">
                    <x-pf-icon :name="$nicVerified ? 'shield-check' : 'id-card'" :size="10" />
                    {{ $nicVerified ? 'ID Verified' : 'ID not verified' }}
                </span>
            </header>

            <div class="pp-stack">
                <div class="pp-panel">
                    <p class="pp-label">Contact Details</p>
                    <div class="pp-contact">
                        <span><x-pf-icon name="mail" :size="13" />{{ $member->email ?: 'Not provided' }}</span>
                        <span class="pp-ph"><x-pf-icon name="phone" :size="13" />{{ $member->phone ?: 'Not provided' }}</span>
                    </div>
                </div>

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
                        <h3>Wedding Details</h3>
                        <p>Saved on your WeddingSphere profile</p>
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
                    <b>{{ $wedding?->venue_name ?: 'Venue not added yet' }}</b>
                    <p class="pp-note">{{ $wedding?->location ?: 'Add your venue and location in Edit Profile' }}</p>
                </div>
                <span class="pp-chip pp-chip--gray">{{ $wedding?->venue_name ? 'Saved' : 'Pending' }}</span>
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
                </div>
            </div>
        </section>
    </div>

    <div class="pp-col">
        <section class="pp-card">
            <div class="pp-sec-plain">
                <h3>Connected Apps</h3>
                <p>External integrations are not enabled yet</p>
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

                <a href="{{ route('settings.show', 'connected') }}" class="pp-connect">
                    <x-pf-icon name="link" :size="14" /> View Connected Accounts
                </a>
            </div>
        </section>
    </div>
</div>

{{-- ============ Bottom info line ============ --}}
<div class="pp-bottom">
    <span><x-pf-icon name="circle-check" :size="13" /> Account ID: <strong>#{{ $user->id }}</strong></span>
    <span>
        <em style="font-style:normal">Last updated: {{ $user->updated_at?->diffForHumans() ?? 'Just now' }}</em>
        <a href="{{ route('settings.show', 'security') }}">View Activity Log</a>
    </span>
</div>

{{-- ============ "Edit Profile" pop-up window ============ --}}
<dialog id="editProfileDialog" class="pp-dialog">
    <div class="pp-dialog-head">
        <div>
            <h2>Edit Profile</h2>
            <p>Update your photo, account and wedding details.</p>
        </div>
        <button type="button" data-close-edit class="pp-x" aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
    </div>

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
            </div>
        </div>
    </div>

    {{-- Main profile update form --}}
    <form method="POST" action="{{ route('profile.update') }}" id="editProfileForm">
        @csrf
        @method('PATCH')

        <div class="pp-form-grid">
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
        var dialog = document.getElementById('editProfileDialog');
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
    })();
</script>
@endpush
