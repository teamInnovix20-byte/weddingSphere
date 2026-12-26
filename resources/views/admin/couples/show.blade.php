@extends('layouts.admin')

@section('title', $account->name.' - Couple Profile - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     READ-ONLY COUPLE PROFILE: account overview, linked wedding
     details, read-only activity summaries, status history and
     relevant audit activity served by
     App\Http\Controllers\Admin\CoupleManagementController@show.
     ============================================================ --}}
@php
    $statusMeta = [
        \App\Models\User::ACCOUNT_STATUS_ACTIVE => [
            'label' => 'Active',
            'class' => 'bg-[#e4efe6] text-[#3b7a52]',
            'icon' => 'circle-check',
        ],
        \App\Models\User::ACCOUNT_STATUS_SUSPENDED => [
            'label' => 'Suspended',
            'class' => 'bg-gold-bg text-gold-ink',
            'icon' => 'triangle-alert',
        ],
        \App\Models\User::ACCOUNT_STATUS_DEACTIVATED => [
            'label' => 'Deactivated',
            'class' => 'bg-[#fde0e0] text-[#c43d4b]',
            'icon' => 'shield-alert',
        ],
    ];

    $statusKey = $account->account_status ?: \App\Models\User::ACCOUNT_STATUS_ACTIVE;
    $status = $statusMeta[$statusKey] ?? [
        'label' => $account->accountStatusLabel(),
        'class' => 'bg-chip text-muted',
        'icon' => 'shield',
    ];
    $transitions = $account->availableStatusTransitions();
    $verified = $account->email_verified_at !== null;
    $roleLabel = $account->accountTypeLabel();

    $initials = function (?string $name): string {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $skip = ['dr.', 'dr', 'mr.', 'mr', 'mrs.', 'mrs', 'ms.', 'ms', 'prof.', 'prof'];

        $parts = array_values(array_filter(
            $parts,
            fn (string $part): bool => ! in_array(mb_strtolower($part), $skip, true)
                && preg_match('/\p{L}/u', $part) === 1,
        ));

        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : 'WS';
    };

    $formatDateTime = function ($value): string {
        if (! $value) {
            return 'Not recorded';
        }

        return $value->copy()->setTimezone('Asia/Colombo')->format('M j, Y g:i A');
    };

    $ceremonyLabels = [
        'poruwa' => 'Traditional Poruwa Ceremony',
        'western' => 'Western Ceremony & Gala',
        'hindu' => 'Hindu / Kovil Ceremony',
        'nikah' => 'Nikah Ceremony',
        'fusion' => 'Multi-Day Cultural Fusion',
    ];

    $locationLabels = [
        'colombo' => 'Colombo',
        'negombo' => 'Negombo',
        'kalutara' => 'Kalutara & Bentota',
        'kandy' => 'Kandy',
        'galle' => 'Galle',
        'matara' => 'Matara',
        'nuwara-eliya' => 'Nuwara Eliya',
        'kurunegala' => 'Kurunegala',
        'anuradhapura' => 'Anuradhapura',
        'jaffna' => 'Jaffna',
        'trincomalee' => 'Trincomalee',
    ];

    $domainMeta = [
        'esc' => ['label' => 'Payments & Finance', 'icon' => 'banknote', 'class' => 'bg-[#fedb9b] text-[#8a5a10]'],
        'int' => ['label' => 'Compliance', 'icon' => 'gavel', 'class' => 'bg-[#f3e7e5] text-wine-dark'],
        'sec' => ['label' => 'Security & Login', 'icon' => 'shield', 'class' => 'bg-[#fddcdc] text-[#b3303f]'],
        'ven' => ['label' => 'Vendor Management', 'icon' => 'badge-check', 'class' => 'bg-[#f1ebe6] text-ink'],
        'usr' => ['label' => 'User Management', 'icon' => 'users', 'class' => 'bg-[#e4efe6] text-[#3b7a52]'],
        'cfg' => ['label' => 'Platform Settings', 'icon' => 'settings', 'class' => 'bg-chip text-wine-dark'],
    ];
@endphp

<div>

    {{-- ============ Breadcrumb + title + actions ============ --}}
    <x-admin.page-header
        crumb="Couple Management"
        :title="$account->name"
        description="Read-only couple profile with account overview, linked wedding summaries, status history and system activity.">
        <x-slot:badge>
            <span class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-0.5 text-[9px] font-bold {{ $status['class'] }}">
                <x-admin.icon :name="$status['icon']" :size="11" /> {{ $status['label'] }}
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.couples') }}"
           class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="chevron-left" :size="13" /> Back to Couples
        </a>

        @foreach ($transitions as $targetStatus)
            @php
                $actionLabel = match ($targetStatus) {
                    \App\Models\User::ACCOUNT_STATUS_SUSPENDED => 'Suspend',
                    \App\Models\User::ACCOUNT_STATUS_DEACTIVATED => 'Deactivate',
                    default => $statusKey === \App\Models\User::ACCOUNT_STATUS_SUSPENDED ? 'Reactivate' : 'Activate',
                };
                $buttonClass = match ($targetStatus) {
                    \App\Models\User::ACCOUNT_STATUS_SUSPENDED => 'bg-gold-bg text-gold-ink hover:bg-[#fbe0ad]',
                    \App\Models\User::ACCOUNT_STATUS_DEACTIVATED => 'bg-[#fde0e0] text-[#b3303f] hover:bg-[#fbd0d0]',
                    default => 'bg-wine-dark text-white hover:bg-wine',
                };
            @endphp
            <button type="button"
                    data-status-open
                    data-status="{{ $targetStatus }}"
                    data-current="{{ $statusKey }}"
                    data-user="{{ $account->name }}"
                    data-action="{{ route('admin.couples.status.update', $account->getKey()) }}"
                    class="inline-flex h-8 items-center justify-center rounded-lg px-3.5 text-[11px] font-semibold shadow-[0_1px_2px_rgba(59,122,85,.25)] transition hover:-translate-y-0.5 {{ $buttonClass }}">
                {{ $actionLabel }} Account
            </button>
        @endforeach
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" class="mt-3.5 flex items-start gap-2 rounded-xl bg-[#e4efe6] px-4 py-3 text-[11.5px] font-medium text-[#2f7544] ring-1 ring-[#c6dfcc]">
            <x-admin.icon name="circle-check" :size="15" class="mt-px shrink-0" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-3.5 rounded-xl bg-[#fde0e0] px-4 py-3 text-[11.5px] font-medium text-[#b3303f] ring-1 ring-[#f4c2c2]">
            <p class="font-bold">The account status could not be changed.</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ============ Profile header ============ --}}
    <section class="mt-3.5 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-label="Profile header">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-chip text-[14px] font-extrabold text-wine-dark">
                    {{ $initials($account->name) }}
                </span>
                <div class="min-w-0">
                    <h2 class="truncate font-serif text-[20px] font-semibold leading-tight text-wine-dark">{{ $account->name }}</h2>
                    <p class="mt-1 break-all text-[11.5px] font-medium text-ink">{{ $account->email }}</p>
                    <p class="mt-0.5 text-[10.5px] text-muted">{{ $account->phone ?: 'No phone number' }}</p>
                </div>
            </div>

            <dl class="grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-4">
                <div>
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Account Type</dt>
                    <dd class="mt-1 text-[11px] font-semibold text-ink">{{ $roleLabel }}</dd>
                </div>
                <div>
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Account Status</dt>
                    <dd class="mt-1">
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $status['class'] }}">
                            {{ $status['label'] }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Registered</dt>
                    <dd class="mt-1 text-[11px] font-semibold text-ink">{{ $account->created_at?->format('M j, Y') ?? 'Unknown' }}</dd>
                </div>
                <div>
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Email Verification</dt>
                    <dd class="mt-1">
                        <span class="inline-flex items-center gap-1 text-[10.5px] font-semibold {{ $verified ? 'text-[#3b7a52]' : 'text-muted' }}">
                            <x-admin.icon :name="$verified ? 'badge-check' : 'mail-plus'" :size="12" />
                            {{ $verified ? 'Verified' : 'Unverified' }}
                        </span>
                    </dd>
                </div>
            </dl>
        </div>
    </section>

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        {{-- ============ Account overview ============ --}}
        <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Account overview">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="user" :size="14" /></span>
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Account Overview</h2>
                <span class="ml-auto rounded-full bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-muted">Read only</span>
            </div>

            <dl class="mt-3 grid gap-x-5 gap-y-3 sm:grid-cols-2">
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Full Name</dt>
                    <dd class="mt-0.5 break-words text-[11.5px] font-medium text-ink">{{ $account->name }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Email Address</dt>
                    <dd class="mt-0.5 break-all text-[11.5px] font-medium text-ink">{{ $account->email }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Phone Number</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $account->phone ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Account Type</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $roleLabel }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Account Status</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $status['label'] }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Email Verification</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $verified ? 'Verified on '.$account->email_verified_at->format('M j, Y') : 'Not verified' }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Registered</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $formatDateTime($account->created_at) }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Last Updated</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $formatDateTime($account->updated_at) }}</dd>
                </div>
            </dl>

            <p class="mt-3 rounded-lg bg-bg-soft px-3 py-2 text-[10px] leading-relaxed text-muted">
                Administrators cannot edit couple profile information here. Account status controls access to sign in and is separate from email verification.
            </p>
        </section>

        {{-- ============ Linked wedding information ============ --}}
        <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Linked wedding information">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="heart" :size="14" /></span>
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Linked Wedding Information</h2>
                <span class="ml-auto text-[10px] text-muted">{{ $weddings->count() }} {{ $weddings->count() === 1 ? 'wedding profile' : 'wedding profiles' }}</span>
            </div>

            @if ($weddings->isEmpty())
                <div class="mt-3 rounded-lg bg-bg-soft px-3.5 py-6 text-center">
                    <p class="text-[11px] font-semibold text-ink">No wedding profile linked</p>
                    <p class="mt-0.5 text-[10px] text-muted">This couple account has no wedding records yet.</p>
                </div>
            @else
                <div class="mt-3 space-y-2.5">
                    @foreach ($weddings as $wedding)
                        @php
                            $publishedInvitation = $wedding->invitationDesigns->firstWhere('status', \App\Models\InvitationDesign::STATUS_PUBLISHED);
                            $draftInvitation = $wedding->invitationDesigns->firstWhere('status', \App\Models\InvitationDesign::STATUS_DRAFT);

                            if ($publishedInvitation) {
                                $invitationLabel = 'Published';
                                $invitationClass = 'bg-[#e4efe6] text-[#3b7a52]';
                                $invitationNote = $publishedInvitation->published_at?->format('M j, Y') ?? 'Live snapshot available';
                            } elseif ($draftInvitation) {
                                $invitationLabel = 'Draft only';
                                $invitationClass = 'bg-gold-bg text-gold-ink';
                                $invitationNote = 'Not published yet';
                            } else {
                                $invitationLabel = 'Not started';
                                $invitationClass = 'bg-chip text-muted';
                                $invitationNote = 'No design saved';
                            }

                            $ceremonyLabel = $ceremonyLabels[$wedding->ceremony_type]
                                ?? \Illuminate\Support\Str::headline((string) ($wedding->ceremony_type ?: 'Not specified'));
                            $locationLabel = $locationLabels[$wedding->location]
                                ?? \Illuminate\Support\Str::headline((string) ($wedding->location ?: 'Not specified'));
                        @endphp

                        <article class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="break-words text-[11.5px] font-semibold text-ink">{{ $wedding->title }}</h3>
                                    <p class="mt-0.5 text-[10px] text-muted">
                                        {{ collect([$wedding->bride_name, $wedding->groom_name])->filter()->implode(' & ') ?: 'Couple names not provided' }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full bg-chip px-2 py-0.5 text-[9px] font-bold text-wine-dark">{{ ucfirst((string) ($wedding->status ?: 'planning')) }}</span>
                            </div>

                            <dl class="mt-2.5 grid gap-x-4 gap-y-2 text-[10px] sm:grid-cols-3">
                                <div>
                                    <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Wedding Date</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ $wedding->wedding_date?->format('M j, Y') ?? 'Not set' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Ceremony</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ $ceremonyLabel }}</dd>
                                </div>
                                <div>
                                    <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Nekath Time</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ $wedding->nekath_time ?: 'Not set' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Venue</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ $wedding->venue_name ?: 'Not provided' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Location</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ $locationLabel }}</dd>
                                </div>
                                <div>
                                    <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Guest Target</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ $wedding->guest_count_target ? number_format($wedding->guest_count_target).' guests' : 'Not set' }}</dd>
                                </div>
                            </dl>

                            {{-- Read-only module summaries --}}
                            <div class="mt-3 rounded-lg bg-white px-3 py-2.5 ring-1 ring-line/60">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Read-only guest, seating &amp; invitation summary</p>
                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $invitationClass }}">
                                        Invitation: {{ $invitationLabel }}
                                    </span>
                                </div>

                                <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-2 text-[10px] sm:grid-cols-4">
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Guests Invited</dt>
                                        <dd class="mt-0.5 font-semibold text-ink">{{ number_format((int) $wedding->guests_count) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Attending</dt>
                                        <dd class="mt-0.5 font-semibold text-[#3b7a52]">{{ number_format((int) $wedding->attending_guests_count) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Awaiting RSVP</dt>
                                        <dd class="mt-0.5 font-semibold text-ink">{{ number_format((int) $wedding->pending_guests_count) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Declined</dt>
                                        <dd class="mt-0.5 font-semibold text-ink">{{ number_format((int) $wedding->declined_guests_count) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Households</dt>
                                        <dd class="mt-0.5 font-semibold text-ink">{{ number_format((int) $wedding->guest_parties_count) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Seating Tables</dt>
                                        <dd class="mt-0.5 font-semibold text-ink">{{ number_format((int) $wedding->guest_tables_count) }}</dd>
                                    </div>
                                    <div class="col-span-2">
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Invitation Status</dt>
                                        <dd class="mt-0.5 text-muted">{{ $invitationNote }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <p class="mt-3 text-[9.5px] leading-relaxed text-muted-2">
                Wedding, guest, RSVP, seating and invitation records are owned by their respective modules and shown here as read-only summaries.
            </p>
        </section>
    </div>

    {{-- ============ Vendor activity summary (read only) ============ --}}
    <section class="mt-4 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Vendor activity summary">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="store" :size="14" /></span>
            <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Vendor Activity Summary</h2>
            <span class="ml-auto rounded-full bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-muted">Read only</span>
        </div>

        <p class="mt-2 text-[10.5px] leading-relaxed text-muted">
            Read-only counts from the couple's saved vendors and vendor inquiries. Inquiries are quote or availability requests, not confirmed bookings, contracts or payments.
        </p>

        <dl class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-5">
            <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Saved Vendors</dt>
                <dd class="mt-1 text-[16px] font-bold leading-none text-ink">{{ number_format($savedVendorsCount) }}</dd>
            </div>
            <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Total Inquiries</dt>
                <dd class="mt-1 text-[16px] font-bold leading-none text-ink">{{ number_format($inquiryCounts['total']) }}</dd>
            </div>
            <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">New Inquiries</dt>
                <dd class="mt-1 text-[16px] font-bold leading-none text-gold-ink">{{ number_format($inquiryCounts['new']) }}</dd>
            </div>
            <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Confirmed Inquiries</dt>
                <dd class="mt-1 text-[16px] font-bold leading-none text-[#3b7a52]">{{ number_format($inquiryCounts['confirmed']) }}</dd>
            </div>
            <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Declined Inquiries</dt>
                <dd class="mt-1 text-[16px] font-bold leading-none text-[#b3303f]">{{ number_format($inquiryCounts['declined']) }}</dd>
            </div>
        </dl>
    </section>

    {{-- ============ Account status history ============ --}}
    <section class="mt-4 overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Account status history">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 px-4 py-3.5">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="history" :size="14" /></span>
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Account Status History</h2>
            </div>
            <span class="text-[10px] text-muted">{{ $statusHistory->count() }} {{ $statusHistory->count() === 1 ? 'change' : 'changes' }} recorded</span>
        </div>

        @forelse ($statusHistory as $entry)
            @php
                $previousMeta = $statusMeta[$entry->previous_status] ?? ['label' => \App\Models\User::accountStatusLabelFor($entry->previous_status), 'class' => 'bg-chip text-muted'];
                $newMeta = $statusMeta[$entry->new_status] ?? ['label' => \App\Models\User::accountStatusLabelFor($entry->new_status), 'class' => 'bg-chip text-muted'];
            @endphp
            <article class="grid gap-2.5 border-b border-line/60 px-4 py-3.5 last:border-b-0 sm:grid-cols-[minmax(0,240px)_minmax(0,1fr)] sm:gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[9px] font-bold {{ $previousMeta['class'] }}">{{ $previousMeta['label'] }}</span>
                        <x-admin.icon name="arrow-right" :size="11" class="text-muted-2" />
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[9px] font-bold {{ $newMeta['class'] }}">{{ $newMeta['label'] }}</span>
                    </div>
                    <p class="mt-1.5 text-[9.5px] text-muted">Changed by <strong class="font-semibold text-ink">{{ $entry->changedBy?->name ?: 'Administrator unavailable' }}</strong></p>
                    <p class="mt-0.5 text-[9.5px] text-muted-2">{{ $formatDateTime($entry->created_at) }}</p>
                </div>
                <div class="min-w-0 rounded-lg bg-bg-soft px-3 py-2">
                    <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Reason</p>
                    <p class="mt-0.5 break-words text-[10.5px] leading-relaxed text-ink">{{ $entry->reason }}</p>
                </div>
            </article>
        @empty
            <div class="px-4 py-10 text-center">
                <span class="mx-auto inline-flex size-10 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="history" :size="16" /></span>
                <p class="mt-2 text-[11.5px] font-semibold text-ink">No status changes recorded</p>
                <p class="mt-0.5 text-[10.5px] text-muted">This account is {{ $status['label'] }} and has no earlier account status history.</p>
            </div>
        @endforelse
    </section>

    {{-- ============ Relevant system activity ============ --}}
    <section class="mt-4 overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Relevant system activity">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 px-4 py-3.5">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="scroll" :size="14" /></span>
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Relevant System Activity</h2>
            </div>
            <span class="text-[10px] text-muted">From the Admin audit log</span>
        </div>

        @forelse ($activityLogs as $log)
            @php
                $domain = $domainMeta[$log->domain] ?? [
                    'label' => \Illuminate\Support\Str::headline((string) $log->domain),
                    'icon' => 'hash',
                    'class' => 'bg-chip text-wine-dark',
                ];
            @endphp
            <article class="flex flex-col gap-2 border-b border-line/60 px-4 py-3.5 last:border-b-0 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $domain['class'] }}">
                            <x-admin.icon :name="$domain['icon']" :size="10" /> {{ $domain['label'] }}
                        </span>
                        <span class="text-[9.5px] text-muted-2">{{ $formatDateTime($log->occurred_at) }}</span>
                    </div>
                    <h3 class="mt-1.5 text-[11.5px] font-semibold leading-snug text-ink">{{ $log->title }}</h3>
                    @if ($log->summary || $log->description)
                        <p class="mt-0.5 break-words text-[10.5px] leading-relaxed text-muted">{{ $log->summary ?: $log->description }}</p>
                    @endif
                    <p class="mt-1 text-[9.5px] text-muted-2">By {{ $log->actor_name ?: 'Unknown actor' }}{{ $log->actor_role ? ' ('.$log->actor_role.')' : '' }}</p>
                </div>
                <span class="shrink-0 font-mono text-[9px] text-muted-2" title="{{ $log->event_id }}">{{ $log->event_id }}</span>
            </article>
        @empty
            <div class="px-4 py-10 text-center">
                <span class="mx-auto inline-flex size-10 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="scroll" :size="16" /></span>
                <p class="mt-2 text-[11.5px] font-semibold text-ink">No related activity recorded</p>
                <p class="mt-0.5 text-[10.5px] text-muted">Audit entries linked to this account will appear here.</p>
            </div>
        @endforelse
    </section>

</div>

@if (count($transitions) > 0)
    <x-admin.account-status-dialog />
@endif

@endsection
