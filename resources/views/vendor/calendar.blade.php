@extends('layouts.vendor-dashboard')

@section('title', 'Master Booking Calendar — '.$vendor->business_name.' | WeddingSphere')
@section('nav', 'Master Booking Calendar')

@section('content')
@php
    $daysInMonth = $calendarMonth->daysInMonth;
    $startOffset = ($calendarMonth->dayOfWeekIso - 1); // Monday = 0
    $todayIso = now()->toDateString();
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="vendor-calendar-page">

    @if (session('status'))
        <div role="status" data-auto-dismiss="5000"
             class="flex items-center justify-between gap-3 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-[12.5px] font-semibold text-success-ink">
            <span class="flex items-center gap-2">
                <x-ws.icon name="check" :size="16" /> {{ session('status') }}
            </span>
            <button type="button" data-dismiss-banner class="rounded-lg p-1 text-success-ink/70 hover:bg-white/60 hover:text-success-ink cursor-pointer" aria-label="Dismiss notification">
                <x-ws.icon name="x" :size="14" />
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-[#f5c2c7] bg-[#fde3e3] px-5 py-3.5 text-[12px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Header Card --}}
    <x-ws.card class="p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="max-w-[620px]">
                <x-ws.badge tone="gold" icon="calendar">Availability &amp; Date Locks</x-ws.badge>
                <h1 class="mt-3 font-serif text-[30px] font-bold leading-tight text-ink sm:text-[34px]">
                    Master Booking Calendar
                </h1>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Manage confirmed wedding dates, review pending inquiry holds, and manually block unavailable dates for <strong>{{ $vendor->business_name }}</strong>. Any blocked date automatically prevents double-bookings on your public storefront.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ws.btn variant="outline" size="md" href="{{ route('vendor.calendar') }}" icon="calendar">
                    Current Month
                </x-ws.btn>
                <x-ws.btn variant="outline" size="md" href="{{ $isPubliclyVisible ? route('vendors.show', $vendor) : route('vendors.explore') }}" icon="eye">
                    Preview Storefront
                </x-ws.btn>
            </div>
        </div>
    </x-ws.card>

    {{-- KPI Summary Row --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ws.stat-card label="Confirmed Bookings" value="{{ str_pad((string) $calendarStats['confirmed_month'], 2, '0', STR_PAD_LEFT) }}" icon="rings" iconTone="green">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">{{ $calendarMonth->format('F Y') }}</p>
            <p class="mt-0.5 text-[10.5px] text-[#2f7544]">Date-locked couple celebrations</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Pending Holds" value="{{ str_pad((string) $calendarStats['pending_month'], 2, '0', STR_PAD_LEFT) }}" icon="clock" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Awaiting Confirmation</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Soft inquiry dates this month</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Unavailable Dates" value="{{ str_pad((string) $calendarStats['blocked_month'], 2, '0', STR_PAD_LEFT) }}" icon="lock" iconTone="rose">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Locked This Month</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Protected from double-booking</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Season Outlook" value="{{ str_pad((string) $calendarStats['upcoming_blocked'], 2, '0', STR_PAD_LEFT) }}" icon="calendar-check" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Total Upcoming Blocked</p>
            <p class="mt-0.5 text-[10.5px] text-muted">From today onwards</p>
        </x-ws.stat-card>
    </div>

    {{-- Main 2-Column Workspace: Monthly Calendar Grid | Block Dates & Agenda --}}
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.45fr)_380px]">

        {{-- LEFT COLUMN: Full Monthly Calendar --}}
        <x-ws.card class="p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-serif text-[22px] font-bold text-ink">{{ $calendarMonth->format('F Y') }}</h2>
                    <p class="text-[11.5px] text-muted">Click any future date to populate the Block Date form on the right.</p>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ $prevMonthUrl }}"
                       class="inline-flex h-9 items-center gap-1 rounded-lg border border-line bg-white px-3 text-[12px] font-semibold text-ink transition hover:border-wine/40 hover:text-wine-dark"
                       aria-label="Previous month">
                        <x-ws.icon name="chevron-left" :size="14" /> Prev
                    </a>
                    <a href="{{ route('vendor.calendar') }}"
                       class="inline-flex h-9 items-center rounded-lg bg-bg-soft px-3 text-[12px] font-semibold text-wine-dark transition hover:bg-chip">
                        Today
                    </a>
                    <a href="{{ $nextMonthUrl }}"
                       class="inline-flex h-9 items-center gap-1 rounded-lg border border-line bg-white px-3 text-[12px] font-semibold text-ink transition hover:border-wine/40 hover:text-wine-dark"
                       aria-label="Next month">
                        Next <x-ws.icon name="chevron-right" :size="14" />
                    </a>
                </div>
            </div>

            {{-- Legend --}}
            <div class="mt-4 flex flex-wrap items-center gap-4 border-b border-line/60 pb-4 text-[11px] font-medium text-muted">
                <span class="inline-flex items-center gap-1.5"><i class="size-2.5 rounded-full bg-wine-dark"></i> Blocked / Unavailable</span>
                <span class="inline-flex items-center gap-1.5"><i class="size-2.5 rounded-full bg-[#2f7544]"></i> Confirmed Celebration</span>
                <span class="inline-flex items-center gap-1.5"><i class="size-2.5 rounded-full bg-gold-ink"></i> Pending Inquiry Hold</span>
                <span class="inline-flex items-center gap-1.5"><i class="size-2.5 rounded-full border border-line bg-white"></i> Open Slot</span>
            </div>

            {{-- Weekday Headers --}}
            <div class="mt-4 grid grid-cols-7 gap-2 text-center text-[10.5px] font-bold uppercase tracking-[.06em] text-muted-2">
                <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
            </div>

            {{-- Day Cells --}}
            <div class="mt-2 grid grid-cols-7 gap-2">
                @for ($empty = 0; $empty < $startOffset; $empty++)
                    <div class="min-h-[82px] rounded-xl bg-bg-soft/35"></div>
                @endfor

                @for ($day = 1; $day <= $daysInMonth; $day++)
                    @php
                        $dateObj = $calendarMonth->copy()->day($day);
                        $iso = $dateObj->toDateString();
                        $isToday = $iso === $todayIso;
                        $isPast = $iso < $todayIso;

                        $dayBlocks = $blockedByIso[$iso] ?? [];
                        $dayConfirmed = $confirmedByIso[$iso] ?? [];
                        $dayPending = $pendingByIso[$iso] ?? [];

                        $hasConfirmed = count($dayConfirmed) > 0;
                        $hasBlock = count($dayBlocks) > 0;
                        $hasPending = count($dayPending) > 0;

                        $tileCls = $hasBlock
                            ? 'border-wine-dark/30 bg-[#f6e8ec] text-wine-dark'
                            : ($hasConfirmed
                                ? 'border-success-ink/30 bg-success-bg text-success-ink'
                                : ($hasPending
                                    ? 'border-gold-ink/30 bg-gold-bg/75 text-gold-ink'
                                    : ($isPast ? 'border-line/50 bg-bg-soft/45 text-muted-2' : 'border-line/80 bg-white text-ink hover:border-wine/40 hover:bg-bg-soft/60')));
                    @endphp
                    <button type="button"
                            data-calendar-day="{{ $iso }}"
                            data-is-past="{{ $isPast ? '1' : '0' }}"
                            class="group relative flex min-h-[84px] flex-col justify-between rounded-xl border p-2 text-left transition cursor-pointer {{ $tileCls }} {{ $isToday ? 'ring-2 ring-wine ring-offset-1' : '' }}">
                        <div class="flex w-full items-center justify-between gap-1">
                            <span class="text-[12.5px] font-bold {{ $isToday ? 'underline decoration-2 underline-offset-2' : '' }}">{{ $day }}</span>
                            @if ($hasConfirmed)
                                <span class="size-2 rounded-full bg-[#2f7544]" title="Confirmed Booking"></span>
                            @elseif ($hasBlock)
                                <span class="size-2 rounded-full bg-wine-dark" title="Blocked Date"></span>
                            @elseif ($hasPending)
                                <span class="size-2 rounded-full bg-gold-ink" title="Pending Inquiry Hold"></span>
                            @endif
                        </div>

                        <div class="mt-1 space-y-0.5 text-[9.5px] leading-tight">
                            @if ($hasConfirmed)
                                <span class="block truncate font-bold">{{ $dayConfirmed[0]->couple_name }}</span>
                                <span class="block truncate opacity-80">Confirmed</span>
                            @elseif ($hasBlock)
                                <span class="block truncate font-bold">Blocked</span>
                                <span class="block truncate opacity-80">{{ $dayBlocks[0]->reason ?: 'Unavailable' }}</span>
                            @elseif ($hasPending)
                                <span class="block truncate font-bold">{{ $dayPending[0]->couple_name }}</span>
                                <span class="block truncate opacity-80">Pending Hold</span>
                            @else
                                <span class="block text-[9px] text-muted-2 opacity-0 transition group-hover:opacity-100">
                                    {{ $isPast ? 'Past' : '+ Block' }}
                                </span>
                            @endif
                        </div>
                    </button>
                @endfor
            </div>
        </x-ws.card>

        {{-- RIGHT COLUMN: Block Date Form + Month Agenda --}}
        <div class="space-y-6">
            {{-- Block Dates Form --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-wine-dark/80">Manual Availability Lock</span>
                        <h2 class="mt-0.5 font-serif text-[19px] font-bold text-ink">Block Date(s)</h2>
                    </div>
                    <span class="inline-flex size-8 items-center justify-center rounded-lg bg-chip text-wine">
                        <x-ws.icon name="lock" :size="15" />
                    </span>
                </div>

                <form method="POST" action="{{ route('vendor.calendar.block') }}" class="mt-4 space-y-3.5" id="blockDateForm">
                    @csrf

                    @if ($ownedVendors->count() > 1)
                        <div>
                            <label for="blockVendorId" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">Storefront</label>
                            <select id="blockVendorId" name="vendor_id"
                                    class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                                @foreach ($ownedVendors as $owned)
                                    <option value="{{ $owned->id }}" @selected((int) old('vendor_id', $vendor->id) === $owned->id)>{{ $owned->business_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="blockStartDate" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Start Date <span class="text-[#b3303f]">*</span>
                            </label>
                            <input id="blockStartDate"
                                   name="start_date"
                                   type="date"
                                   required
                                   min="{{ $todayIso }}"
                                   value="{{ old('start_date', $todayIso) }}"
                                   class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                            @error('start_date')
                                <p class="mt-1 text-[10.5px] text-[#b3303f]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="blockEndDate" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                                End Date (optional)
                            </label>
                            <input id="blockEndDate"
                                   name="end_date"
                                   type="date"
                                   min="{{ $todayIso }}"
                                   value="{{ old('end_date') }}"
                                   class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                            @error('end_date')
                                <p class="mt-1 text-[10.5px] text-[#b3303f]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="blockReasonInput" class="block text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">
                            Reason / Note (optional)
                        </label>
                        <input id="blockReasonInput"
                               name="reason"
                               type="text"
                               maxlength="180"
                               value="{{ old('reason') }}"
                               placeholder="e.g. Private Destination Shoot — Galle"
                               class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none placeholder:text-muted-2 focus:border-wine focus:bg-white">

                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach (['Private Booking', 'Outstation Shoot', 'Personal Leave'] as $presetReason)
                                <button type="button"
                                        data-reason-chip="{{ $presetReason }}"
                                        class="rounded-full bg-bg-soft px-2.5 py-0.5 text-[10px] font-semibold text-wine-dark hover:bg-chip transition cursor-pointer">
                                    + {{ $presetReason }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit"
                            class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-xl bg-wine-dark px-4 text-[12.5px] font-semibold text-white transition hover:bg-wine cursor-pointer">
                        <x-ws.icon name="lock" :size="14" /> Block Date(s) on Calendar
                    </button>
                </form>
            </x-ws.card>

            {{-- Month Agenda & Blocked Dates --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-serif text-[18px] font-bold text-ink">{{ $calendarMonth->format('F') }} Schedule &amp; Locks</h2>
                    <span class="rounded-full bg-chip px-2.5 py-0.5 text-[10px] font-bold text-wine-dark">
                        {{ $unavailableDates->count() + $inquiriesInMonth->count() }} items
                    </span>
                </div>

                <div class="mt-4 max-h-[380px] space-y-2.5 overflow-y-auto pr-1 custom-scrollbar">
                    @if ($unavailableDates->isEmpty() && $inquiriesInMonth->isEmpty())
                        <div class="rounded-xl border border-dashed border-line bg-[#fbf8f6] px-4 py-6 text-center">
                            <p class="text-[12px] font-semibold text-ink">All dates open in {{ $calendarMonth->format('F') }}</p>
                            <p class="mt-1 text-[11px] text-muted">Click any date on the calendar or use the form above to lock unavailable days.</p>
                        </div>
                    @endif

                    @foreach ($inquiriesInMonth as $inq)
                        @php
                            $isConf = $inq->status === 'confirmed';
                        @endphp
                        <div class="rounded-xl border border-line/75 bg-[#fffdfb] p-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[12px] font-bold text-ink">{{ $inq->wedding_date->format('M d, Y') }}</span>
                                        <x-ws.badge :tone="$isConf ? 'green' : 'gold'">{{ $isConf ? 'Confirmed' : 'Pending Hold' }}</x-ws.badge>
                                    </div>
                                    <p class="mt-0.5 truncate text-[11.5px] font-semibold text-wine-dark">{{ $inq->couple_name }}</p>
                                    @if ($inq->event_venue)
                                        <p class="truncate text-[10.5px] text-muted">{{ $inq->event_venue }}</p>
                                    @endif
                                </div>
                                <a href="{{ route('vendor.dashboard') }}#incoming-inquiries-heading"
                                   class="shrink-0 rounded-md bg-chip px-2 py-1 text-[10px] font-semibold text-wine-dark hover:bg-wine hover:text-white transition">
                                    Review
                                </a>
                            </div>
                        </div>
                    @endforeach

                    @foreach ($unavailableDates as $blocked)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-line/75 bg-bg-soft/65 p-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[12px] font-bold text-ink">{{ \Carbon\Carbon::parse($blocked->date)->format('M d, Y') }}</span>
                                    <x-ws.badge tone="wine">Blocked</x-ws.badge>
                                </div>
                                <p class="mt-0.5 truncate text-[11px] text-muted">{{ $blocked->reason ?: 'Unavailable' }}</p>
                            </div>

                            <form method="POST" action="{{ route('vendor.calendar.unblock', $blocked) }}" class="shrink-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex h-7 items-center gap-1 rounded-lg border border-[#f5c2c7] bg-white px-2.5 text-[10.5px] font-semibold text-[#b3303f] transition hover:bg-[#fde3e3] cursor-pointer"
                                        title="Unblock date">
                                    Unblock
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var startInput = document.getElementById('blockStartDate');
        var endInput = document.getElementById('blockEndDate');
        var reasonInput = document.getElementById('blockReasonInput');

        document.querySelectorAll('[data-calendar-day]').forEach(function (tile) {
            tile.addEventListener('click', function () {
                if (tile.getAttribute('data-is-past') === '1') {
                    if (window.showToast) {
                        window.showToast('Only today or future dates can be blocked.', 'info');
                    }
                    return;
                }
                var iso = tile.getAttribute('data-calendar-day');
                if (startInput && iso) {
                    startInput.value = iso;
                    if (endInput && endInput.value && endInput.value < iso) {
                        endInput.value = iso;
                    }
                }
                if (reasonInput) {
                    reasonInput.focus();
                }
            });
        });

        document.querySelectorAll('[data-reason-chip]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                if (reasonInput) {
                    reasonInput.value = chip.getAttribute('data-reason-chip') || '';
                    reasonInput.focus();
                }
            });
        });
    })();
</script>
@endpush
