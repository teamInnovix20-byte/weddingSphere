@php
    $size = (int) ($party->guests_count ?? $party->guests->count());
    $attending = $party->attendingCount();
    $pending = $party->pendingCount();
    $declined = $party->declinedCount();
    $table = $party->allocatedTable();
    $primary = $party->guests->firstWhere('is_primary_contact', true) ?? $party->guests->first();
    $state = $party->rsvpState();

    $badgeTone = match ($state) {
        'attending' => 'bg-[#eaf4ec] text-[#2f7544]',
        'declined' => 'bg-[#fcedef] text-[#a53648]',
        default => 'bg-[#fef4e5] text-[#ab731a]',
    };
    $badgeLabel = match ($state) {
        'attending' => 'Attending ('.$attending.'/'.$size.')',
        'declined' => 'Declined',
        default => 'Awaiting ('.$pending.')',
    };
@endphp

<div class="household-card rounded-xl border border-line bg-white p-4 shadow-2xs transition-all duration-200 hover:border-wine/30 hover:shadow-md flex flex-col justify-between"
     data-search="{{ mb_strtolower($party->display_name.' '.($primary?->name ?? '').' '.$party->primary_email.' '.$party->primary_phone.' '.($table?->name ?? '')) }}">
    <div>
        <div class="flex items-start justify-between gap-2">
            <div>
                <span class="rounded-full {{ $party->is_vip ? 'bg-[#fae8e6] text-wine' : 'bg-[#f3edea] text-muted' }} px-2 py-0.5 text-[10px] font-semibold">
                    {{ $party->affiliationLabel() }}
                </span>
                <h4 class="mt-1 font-serif text-sm font-bold text-ink">{{ $party->display_name }}</h4>
                <p class="text-[11px] text-muted">{{ $primary?->name ?? 'No primary contact' }} &bull; Party of {{ $size }}</p>
            </div>
            <span class="rounded-full {{ $badgeTone }} px-2 py-0.5 text-[10px] font-semibold">{{ $badgeLabel }}</span>
        </div>

        <div class="mt-3 space-y-1.5 border-t border-line/50 pt-2.5 text-[11px]">
            <div class="flex items-center justify-between text-muted">
                <span>Primary Contact:</span>
                <span class="max-w-[190px] truncate font-medium text-ink">{{ $party->primary_email ?: ($party->primary_phone ?: '—') }}</span>
            </div>
            <div class="flex items-center justify-between text-muted">
                <span>Allocated Table:</span>
                <span class="font-medium {{ $table ? 'text-ink' : 'text-muted-2' }}">{{ $table?->displayLabel() ?? 'Unassigned' }}</span>
            </div>
            <div class="flex items-center justify-between text-muted">
                <span>Ceremonies:</span>
                <span class="font-medium text-ink">{{ \App\Models\GuestParty::CEREMONIES[$party->ceremonies] ?? ucfirst($party->ceremonies) }}</span>
            </div>
            <div class="flex items-center justify-between text-muted">
                <span>RSVP:</span>
                <span class="font-medium text-ink">{{ $attending }} attending &bull; {{ $pending }} pending @if ($declined > 0) &bull; {{ $declined }} declined @endif</span>
            </div>
        </div>
    </div>

    <div class="mt-4 flex items-center justify-between border-t border-line/60 pt-3 text-[11px]">
        <span class="text-[10.5px] text-muted">
            {{ $party->dispatch_status === 'bounced' ? 'Bounce: '.$party->bounce_type : 'Pass #'.mb_strtoupper(mb_substr($party->invitation_token, 0, 8)) }}
        </span>
        <button type="button"
                onclick="openGuestModal({{ $party->id }})"
                class="font-semibold text-wine transition hover:underline">
            Manage Party &rarr;
        </button>
    </div>
</div>
