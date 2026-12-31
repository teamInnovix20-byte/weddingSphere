{{--
    Draft chat panel for new conversations.
    Variables: $draft, $portal, $prefix, $inDock (optional).
--}}
@php
    $isDock = $inDock ?? false;

    if ($portal === 'couple') {
        $vendor = $draft['vendor'];
        $title = trim((string) $vendor->business_name) ?: 'Artisan';
        $subtitle = trim(($vendor->category_label ?? '').' · '.($vendor->location_label ?? ''), ' ·') ?: 'Artisan';
        $hiddenFields = ['vendor' => $vendor->slug];
    } else {
        $couple = $draft['couple'];
        $booking = $draft['booking'] ?? null;
        $inquiry = $draft['inquiry'] ?? null;
        $sourceType = $draft['source_type'] ?? ($booking !== null ? 'booking' : 'inquiry');
        $title = trim((string) $couple->name) ?: 'Couple';
        $reference = $draft['reference'] ?? ($sourceType === 'booking'
            ? ($booking->reference_code ?: '#'.$booking->id)
            : ($inquiry->reference_code ?: '#'.$inquiry->id));
        $contextLabel = $sourceType === 'booking' ? 'booking' : 'inquiry';
        $subtitle = ($sourceType === 'booking' ? 'Booking ' : 'Inquiry ').$reference;
        $hiddenFields = $sourceType === 'booking'
            ? ['couple' => $couple->id, 'booking' => $booking->id]
            : ['couple' => $couple->id, 'inquiry' => $inquiry->id];
    }
@endphp

<div class="flex h-full min-h-0 flex-1 flex-col" data-chat-draft>
    <div class="border-b border-line/70 px-4 py-3">
        <div class="flex items-center gap-3">
            @if ($isDock)
                <button type="button" data-chat-back
                        class="flex size-7 shrink-0 items-center justify-center rounded-lg text-muted transition hover:bg-chip hover:text-wine"
                        aria-label="Back to conversations">
                    <x-ws.icon name="chevron-left" :size="17" />
                </button>
            @endif
            <x-ws.avatar :name="$title" size="10" :tone="$portal === 'couple' ? 'rose' : 'gold'" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-[13px] font-bold text-ink">New message to {{ $title }}</p>
                <p class="truncate text-[10.5px] text-muted">{{ $subtitle }}</p>
            </div>
            @if ($portal === 'couple')
                <a href="{{ route('vendors.show', $vendor) }}"
                   class="inline-flex shrink-0 items-center gap-1 text-[10.5px] font-semibold text-wine hover:underline">
                    Profile <x-ws.icon name="external-link" :size="11" />
                </a>
            @endif
        </div>
    </div>

    <div class="flex-1 space-y-3 overflow-y-auto bg-bg-soft/40 px-4 py-4 custom-scrollbar">
        <div class="rounded-xl border border-line/70 bg-white p-3.5 text-[11.5px] leading-relaxed text-muted">
            @if ($portal === 'couple')
                Send a private message to {{ $title }} about your wedding plans or their packages. Replies will appear here and in your notifications.
            @else
                Start a private chat with {{ $title }} about {{ $contextLabel }} {{ $reference }}. Only you and the couple can read this conversation.
            @endif
        </div>
        @if ($portal === 'couple')
            <p class="text-[10px] text-muted-2">You can share reference images or a PDF brief (up to 3 files, 10 MB each).</p>
        @endif
    </div>

    @include('partials.chat.composer', [
        'action' => route($prefix.'.start'),
        'portal' => $portal,
        'hiddenFields' => $hiddenFields,
    ])
</div>
