{{--
    Conversation rows shared by the dock and full messages page.
    Variables: $conversations, $portal, $prefix, $activeId (optional).
--}}
@php
    $activeId = $activeId ?? null;
@endphp

@forelse ($conversations as $conversation)
    @php
        $unread = (int) ($conversation->unread_count ?? 0);
        $title = $conversation->titleFor($portal);
        $time = $conversation->last_message_at ?? $conversation->created_at;
        $subtitle = $portal === 'couple'
            ? collect([$conversation->vendor?->category_label, $conversation->vendor?->location_label])->filter()->implode(' · ')
            : 'Couple';
        $isActive = $activeId !== null && (int) $activeId === (int) $conversation->id;
    @endphp

    <a href="{{ route($prefix, ['conversation' => $conversation->id]) }}"
       data-chat-conversation="{{ $conversation->id }}"
       data-chat-search="{{ strtolower(trim($title.' '.$subtitle.' '.$conversation->previewText())) }}"
       class="flex gap-3 border-b border-line/50 px-4 py-3 text-left transition last:border-b-0 {{ $isActive ? 'bg-[#fff0ed]' : ($unread > 0 ? 'bg-[#fffbfa]' : 'hover:bg-bg-soft') }}">
        <x-ws.avatar :name="$title" size="10" :tone="$portal === 'couple' ? 'rose' : 'gold'" />
        <span class="min-w-0 flex-1">
            <span class="flex items-start justify-between gap-2">
                <strong class="truncate text-[12.5px] font-semibold text-ink">{{ $title }}</strong>
                <span class="shrink-0 text-[9.5px] text-muted-2">{{ $time?->diffForHumans(null, true, true) }}</span>
            </span>
            <span class="mt-0.5 block truncate text-[10px] font-medium uppercase tracking-[.04em] text-muted-2">{{ $subtitle !== '' ? $subtitle : 'Artisan' }}</span>
            <span class="mt-1 flex items-center justify-between gap-2">
                <span class="line-clamp-1 text-[11px] {{ $unread > 0 ? 'font-semibold text-ink' : 'text-muted' }}">{{ $conversation->previewText() }}</span>
                @if ($unread > 0)
                    <span class="inline-flex min-w-[18px] shrink-0 items-center justify-center rounded-full bg-wine px-1.5 py-0.5 text-[9.5px] font-bold leading-none text-white">
                        {{ $unread > 99 ? '99+' : $unread }}
                    </span>
                @endif
            </span>
        </span>
    </a>
@empty
    <div class="px-5 py-10 text-center" data-chat-empty-list>
        <span class="mx-auto flex size-11 items-center justify-center rounded-full bg-chip text-wine">
            <x-ws.icon name="message" :size="18" />
        </span>
        <p class="mt-3 text-[12.5px] font-semibold text-ink">No conversations yet</p>
        <p class="mt-1 text-[11px] text-muted">
            {{ $portal === 'couple' ? 'Start a chat from an artisan profile.' : 'Start a chat from a couple booking request.' }}
        </p>
    </div>
@endforelse
