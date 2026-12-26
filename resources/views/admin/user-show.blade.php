@extends('layouts.admin')

@section('title', $account->name.' - User Profile - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     READ-ONLY PROFILE: linked records, account status history and
     relevant audit activity are served by
     App\Http\Controllers\Admin\UserManagementController@show.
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
    $isAdmin = $account->role === 'admin';
    $viewer = auth()->user();
    $canManageStatus = $viewer instanceof \App\Models\User && $viewer->isAdmin();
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
        crumb="User Management"
        :title="$account->name"
        description="Read-only account profile with linked records, status history and system activity.">
        <x-slot:badge>
            <span class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-0.5 text-[9px] font-bold {{ $status['class'] }}">
                <x-admin.icon :name="$status['icon']" :size="11" /> {{ $status['label'] }}
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.users') }}"
           class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="chevron-left" :size="13" /> Back to Users
        </a>

        @if ($isAdmin)
            <span class="inline-flex h-8 items-center rounded-lg bg-chip px-3.5 text-[11px] font-semibold text-muted">Monitoring only</span>
        @elseif ($canManageStatus)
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
                        data-action="{{ route('admin.users.status.update', $account->getKey()) }}"
                        class="inline-flex h-8 items-center justify-center rounded-lg px-3.5 text-[11px] font-semibold shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:-translate-y-0.5 {{ $buttonClass }}">
                    {{ $actionLabel }} Account
                </button>
            @endforeach
        @else
            <span class="inline-flex h-8 items-center rounded-lg bg-chip px-3.5 text-[11px] font-semibold text-muted">Admin sign-in required to change status</span>
        @endif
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
                Account status controls access to sign in and is separate from email verification.
            </p>
        </section>

        {{-- ============ Linked information ============ --}}
        <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Linked information">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="nodes" :size="14" /></span>
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Linked Information</h2>
            </div>

            @if ($account->role === 'admin')
                <div class="mt-3 rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                    <p class="text-[11px] font-semibold text-ink">Administrator account</p>
                    <p class="mt-1 text-[10.5px] leading-relaxed text-muted">
                        Admin accounts are shown for monitoring only. They cannot be suspended, deactivated or removed from User Management.
                    </p>
                </div>
            @elseif ($account->role === 'couple')
                @if ($weddings->isEmpty())
                    <div class="mt-3 rounded-lg bg-bg-soft px-3.5 py-5 text-center">
                        <p class="text-[11px] font-semibold text-ink">No wedding profile linked</p>
                        <p class="mt-0.5 text-[10px] text-muted">This couple account has no wedding records yet.</p>
                    </div>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($weddings as $wedding)
                            <article class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-[11.5px] font-semibold text-ink">{{ $wedding->title }}</h3>
                                        <p class="mt-0.5 text-[10px] text-muted">
                                            {{ collect([$wedding->bride_name, $wedding->groom_name])->filter()->implode(' & ') ?: 'Couple names not provided' }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-chip px-2 py-0.5 text-[9px] font-bold text-wine-dark">{{ ucfirst((string) ($wedding->status ?: 'draft')) }}</span>
                                </div>
                                <dl class="mt-2 grid gap-x-4 gap-y-1.5 text-[10px] sm:grid-cols-3">
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Wedding Date</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $wedding->wedding_date?->format('M j, Y') ?? 'Not set' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Venue</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $wedding->venue_name ?: 'Not provided' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Location</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $wedding->location ?: 'Not provided' }}</dd>
                                    </div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                @endif
            @elseif ($account->role === 'vendor')
                @if ($vendors->isEmpty())
                    <div class="mt-3 rounded-lg bg-bg-soft px-3.5 py-5 text-center">
                        <p class="text-[11px] font-semibold text-ink">No vendor profiles linked</p>
                        <p class="mt-0.5 text-[10px] text-muted">No Vendor records are linked to this user account.</p>
                    </div>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($vendors as $vendor)
                            <article class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-[11.5px] font-semibold text-ink">{{ $vendor->business_name ?: 'Unnamed vendor' }}</h3>
                                        <p class="mt-0.5 text-[10px] text-muted">
                                            {{ $vendor->category_label ?: 'Uncategorised' }} &middot; {{ $vendor->location_label ?: 'Location not provided' }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-chip px-2 py-0.5 text-[9px] font-bold text-wine-dark">Vendor #{{ $vendor->getKey() }}</span>
                                </div>
                                <dl class="mt-2 grid gap-x-4 gap-y-1.5 text-[10px] sm:grid-cols-3">
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Vendor Type</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $vendor->vendor_type ? ucfirst(str_replace(['_', '-'], ' ', $vendor->vendor_type)) : 'Not set' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Verification</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ ucfirst((string) ($vendor->verification_status ?: 'not set')) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Activation</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ ucfirst((string) ($vendor->activation_status ?: 'not set')) }}</dd>
                                    </div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="mt-3 rounded-lg bg-bg-soft px-3.5 py-5 text-center">
                    <p class="text-[11px] font-semibold text-ink">No linked records</p>
                    <p class="mt-0.5 text-[10px] text-muted">No linked information is available for this account type.</p>
                </div>
            @endif
        </section>
    </div>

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

@if ($canManageStatus && ! $isAdmin && count($transitions) > 0)
    {{-- ============ Account status confirmation dialog ============ --}}
    <x-admin.dialog
        id="accountStatusDialog"
        title="Change account status?"
        description="Confirm the new account status. A reason is required and will be recorded."
        :width="460">
        <x-slot:body>
            <form id="accountStatusForm" method="POST" action="{{ route('admin.users.status.update', $account->getKey()) }}">
                @csrf
                <input type="hidden" name="status" id="accountStatusValue" value="">

                <div class="rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60">
                    <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Account</p>
                    <p id="accountStatusUser" class="mt-0.5 break-words text-[11.5px] font-semibold leading-snug text-ink">{{ $account->name }}</p>
                    <p id="accountStatusSummary" class="mt-0.5 text-[10px] leading-snug text-muted"></p>
                </div>

                <p id="accountStatusHelp" class="mt-3 rounded-lg bg-chip px-3 py-2 text-[10.5px] leading-relaxed text-[#5d4a50]"></p>

                <div class="mt-3">
                    <label for="accountStatusReason" class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Reason (required)</label>
                    <textarea id="accountStatusReason" name="reason" rows="3" maxlength="1000" required
                              placeholder="Explain why this account status is changing."
                              class="mt-1.5 w-full resize-y rounded-lg bg-field px-3 py-2 text-[11.5px] leading-relaxed text-ink outline-none ring-1 ring-line/60 transition placeholder:text-muted-2 focus:ring-2 focus:ring-wine/30"></textarea>
                    <p class="mt-1.5 text-[10px] leading-relaxed text-muted-2">The reason is saved in account status history and the Admin audit log.</p>
                </div>
            </form>
        </x-slot:body>

        <x-slot:actions>
            <button type="button" data-dialog-close
                    class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
                Cancel
            </button>
            <button type="submit" form="accountStatusForm" id="accountStatusConfirm"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                Confirm
            </button>
        </x-slot:actions>
    </x-admin.dialog>
@endif

@endsection

@push('scripts')
@if ($canManageStatus && ! $isAdmin && count($transitions) > 0)
<script>
(function () {
    var dialog = document.getElementById('accountStatusDialog');
    if (!dialog) return;

    var formEl = document.getElementById('accountStatusForm');
    var statusInput = document.getElementById('accountStatusValue');
    var reasonInput = document.getElementById('accountStatusReason');
    var userEl = document.getElementById('accountStatusUser');
    var summaryEl = document.getElementById('accountStatusSummary');
    var helpEl = document.getElementById('accountStatusHelp');
    var titleEl = document.getElementById('accountStatusDialog-title');
    var confirmEl = document.getElementById('accountStatusConfirm');

    var labels = { active: 'Active', suspended: 'Suspended', deactivated: 'Deactivated' };

    function copyFor(status, current) {
        if (status === 'suspended') {
            return {
                title: 'Suspend account?',
                confirm: 'Suspend Account',
                help: 'Suspending signs the user out and blocks sign-in until the account is reactivated.'
            };
        }
        if (status === 'deactivated') {
            return {
                title: 'Deactivate account?',
                confirm: 'Deactivate Account',
                help: 'Deactivating signs the user out and blocks sign-in until the account is activated.'
            };
        }
        return current === 'suspended'
            ? {
                title: 'Reactivate account?',
                confirm: 'Reactivate Account',
                help: 'Reactivating restores account access and allows the user to sign in again.'
            }
            : {
                title: 'Activate account?',
                confirm: 'Activate Account',
                help: 'Activating restores account access and allows the user to sign in again.'
            };
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-status-open]');
        if (opener) {
            var status = opener.getAttribute('data-status');
            var current = opener.getAttribute('data-current');
            var copy = copyFor(status, current);

            formEl.setAttribute('action', opener.getAttribute('data-action') || formEl.getAttribute('action'));
            statusInput.value = status;
            reasonInput.value = '';
            userEl.textContent = opener.getAttribute('data-user') || userEl.textContent;
            titleEl.textContent = copy.title;
            confirmEl.textContent = copy.confirm;
            helpEl.textContent = copy.help;
            summaryEl.textContent = 'Status change: ' + (labels[current] || current) + ' to ' + (labels[status] || status) + '.';
            if (!dialog.open) dialog.showModal();
            reasonInput.focus();
            return;
        }

        var closer = event.target.closest('[data-dialog-close]');
        if (closer) {
            var owner = closer.closest('dialog');
            if (owner && owner.open) owner.close();
        }
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) dialog.close();
    });
})();
</script>
@endif
@endpush
