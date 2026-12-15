@php
    $size = (int) ($party->guests_count ?? $party->guests->count());
    $attending = (int) ($party->attending_count ?? 0);
    $tags = $party->dietaryTags();
    $dietary = $tags !== []
        ? collect($tags)->map(fn ($tag) => \App\Models\Guest::DIETARY_OPTIONS[$tag] ?? ucfirst(str_replace('_', ' ', $tag)))->implode(' + ')
        : null;
    $table = $party->allocatedTable();
    $state = $party->rsvpState();
    $initial = mb_strtoupper(mb_substr(trim($party->display_name), 0, 1));

    $dispatchTone = match ($party->dispatch_status) {
        'opened' => 'background:#eaf4ec;color:#2f7544;',
        'delivered' => 'background:#e8f3f3;color:#257474;',
        'sent' => 'background:#fef4e5;color:#ab731a;',
        'bounced', 'failed' => 'background:#fcedef;color:#a53648;',
        default => 'background:#f4ebe8;color:#6c5f63;',
    };
    $dispatchLabel = match ($party->dispatch_status) {
        'opened' => 'Opened '.$party->opened_count.'x',
        'delivered' => 'Delivered',
        'sent' => 'Sent',
        'bounced' => ($party->bounce_type === 'hard' ? 'Hard' : 'Soft').' Bounce',
        'failed' => 'Failed',
        default => 'Draft',
    };

    $rsvpTone = match ($state) {
        'attending' => 'background:#eaf4ec;color:#2f7544;',
        'declined' => 'background:#fcedef;color:#a53648;',
        default => 'background:#fef4e5;color:#ab731a;',
    };
    $rsvpLabel = match ($state) {
        'attending' => 'Attending ('.$attending.'/'.$size.')',
        'declined' => 'Declined',
        default => 'Awaiting RSVP',
    };
@endphp

<tr class="guest-row transition-all duration-150 hover:bg-[#fff7f5] {{ $party->dispatch_status === 'bounced' ? 'bg-[#fff4f5]/40' : '' }} {{ $party->is_vip ? 'bg-[#fdf3f0]/30' : '' }}">
    <td class="py-3 px-3.5 text-center">
        <input type="checkbox"
               class="js-party-select size-3.5 rounded border-line text-wine focus:ring-wine/20 cursor-pointer"
               value="{{ $party->id }}"
               aria-label="Select {{ $party->display_name }}">
    </td>

    <td class="py-3 px-3">
        <div class="flex items-center gap-2.5">
            <span class="size-7 shrink-0 rounded-md {{ $party->is_vip ? 'bg-[#fae8e6] text-wine' : 'bg-[#f6ece9] text-muted' }} flex items-center justify-center font-bold text-xs shadow-2xs">
                {{ $initial }}
            </span>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5 text-[12px] font-semibold text-ink">
                    <span>{{ $party->display_name }}</span>
                    @if ($party->is_vip)
                        <span class="text-amber-600" title="VIP">★</span>
                    @endif
                </div>
                <p class="text-[10.5px] {{ $party->dispatch_status === 'bounced' ? 'text-[#a53648]' : 'text-muted' }} truncate">
                    {{ $party->primary_phone }} &bull; {{ $party->primary_email ?: 'No email on file' }}
                </p>
            </div>
        </div>
    </td>

    <td class="py-3 px-3">
        <span class="rounded-full {{ $party->is_vip ? 'bg-[#fae8e6] text-wine' : 'bg-[#f3edea] text-muted' }} px-2 py-0.5 text-[10.5px] font-semibold">
            {{ $party->affiliationLabel() }}
        </span>
    </td>

    <td class="py-3 px-3">
        <div class="text-[11px] font-semibold text-ink">{{ \App\Models\GuestParty::CEREMONIES[$party->ceremonies] ?? ucfirst($party->ceremonies) }}</div>
        <div class="text-[10px] text-muted">{{ $size }} {{ \Illuminate\Support\Str::plural('guest', $size) }}</div>
    </td>

    <td class="py-3 px-3">
        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold" style="{{ $dispatchTone }}">
            {{ $dispatchLabel }}
        </span>
        @if ($party->bounce_reason)
            <p class="mt-1 max-w-[190px] truncate text-[10px] text-[#a53648]" title="{{ $party->bounce_reason }}">{{ $party->bounce_reason }}</p>
        @endif
    </td>

    <td class="py-3 px-3">
        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10.5px] font-semibold" style="{{ $rsvpTone }}">
            {{ $rsvpLabel }}
        </span>
    </td>

    <td class="py-3 px-3">
        @if ($dietary)
            <span class="inline-flex items-center gap-1 rounded-full bg-[#fcedea] px-2 py-0.5 text-[10px] font-medium text-wine">
                {{ $dietary }}
            </span>
        @else
            <span class="text-[10.5px] italic text-muted">None Specified Yet</span>
        @endif
    </td>

    <td class="py-3 px-3">
        @if ($table)
            <span class="inline-flex items-center gap-1 rounded-md border border-line bg-[#fffcfb] px-2 py-1 text-[10.5px] font-medium text-ink">
                {{ $table->displayLabel() }}
            </span>
        @else
            <span class="text-[10.5px] text-muted-2">Unassigned</span>
        @endif
    </td>

    <td class="py-3 px-3 text-right">
        <div class="inline-flex items-center gap-1 text-muted">
            <form method="POST" action="{{ route('workspace.guests.resend', $party) }}">
                @csrf
                <button type="submit" class="rounded p-1 transition hover:bg-[#fae8e6] hover:text-wine" title="Re-send digital invitation">
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                </button>
            </form>

            <button type="button"
                    onclick="openGuestModal({{ $party->id }})"
                    class="rounded p-1 transition hover:bg-[#fae8e6] hover:text-wine"
                    title="Edit household">
                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </button>

            <form method="POST" action="{{ route('workspace.guests.destroy', $party) }}"
                  onsubmit="return confirm('Remove this household and all of its guests?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded p-1 transition hover:bg-[#fcedef] hover:text-[#a53648]" title="Delete household">
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </form>
        </div>
    </td>
</tr>
