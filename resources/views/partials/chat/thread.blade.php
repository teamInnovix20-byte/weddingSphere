{{--
    Thread panel used by the full messages pages.
    Variables: $conversation, $messages, $portal, $prefix, $attachmentRoute, $inDock (optional).
--}}
@php
    $isDock = $inDock ?? false;
    $title = $conversation->titleFor($portal);
    $subtitle = $portal === 'couple'
        ? (trim(($conversation->vendor?->category_label ?? '').' · '.($conversation->vendor?->location_label ?? ''), ' ·') ?: 'Artisan')
        : 'Couple';
@endphp

<div class="flex h-full min-h-0 flex-1 flex-col" data-chat-thread data-chat-conversation-id="{{ $conversation->id }}">
    <div class="flex items-center gap-2.5 border-b border-line/70 px-4 py-3">
        @if ($isDock)
            <button type="button" data-chat-back
                    class="flex size-7 shrink-0 items-center justify-center rounded-lg text-muted transition hover:bg-chip hover:text-wine"
                    aria-label="Back to conversations">
                <x-ws.icon name="chevron-left" :size="17" />
            </button>
        @endif

        <x-ws.avatar :name="$title" size="9" :tone="$portal === 'couple' ? 'rose' : 'gold'" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-[13px] font-bold text-ink" data-chat-thread-title>{{ $title }}</p>
            <p class="truncate text-[10.5px] text-muted" data-chat-thread-subtitle>{{ $subtitle }}</p>
        </div>

        @if ($isDock)
            <a href="{{ route($prefix, ['conversation' => $conversation->id]) }}"
               class="flex size-7 shrink-0 items-center justify-center rounded-lg text-muted transition hover:bg-chip hover:text-wine"
               title="Open full messages page" aria-label="Open full messages page">
                <x-ws.icon name="external-link" :size="14" />
            </a>
        @endif
    </div>

    <div class="flex-1 space-y-3 overflow-y-auto bg-bg-soft/40 px-4 py-4 custom-scrollbar" data-chat-messages>
        @include('partials.chat.messages', [
            'conversation' => $conversation,
            'messages' => $messages,
            'portal' => $portal,
            'attachmentRoute' => $attachmentRoute,
        ])
    </div>

    @include('partials.chat.composer', [
        'action' => route($prefix.'.send', $conversation),
        'portal' => $portal,
    ])
</div>
