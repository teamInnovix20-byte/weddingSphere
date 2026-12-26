{{--
    Message bubbles list shared by the dock and full messages page.
    Variables: $messages, $portal, $attachmentRoute.
--}}
@php
    $currentUserId = (int) auth()->id();
    $previousDate = null;
    $otherPartyName = $conversation->titleFor($portal);
@endphp

@forelse ($messages as $message)
    @php
        $mine = (int) $message->sender_id === $currentUserId;
        $messageDate = $message->created_at?->format('Y-m-d');
        $showDate = $messageDate !== $previousDate;
        $previousDate = $messageDate;
    @endphp

    @if ($showDate)
        <p class="mx-auto w-fit rounded-full bg-chip px-3 py-1 text-[10px] font-medium text-muted">
            {{ $message->created_at?->isToday() ? 'Today' : $message->created_at?->format('M j, Y') }}
        </p>
    @endif

    <div class="flex gap-2 {{ $mine ? 'justify-end' : 'justify-start' }}" data-message-id="{{ $message->id }}">
        @unless ($mine)
            <x-ws.avatar :name="$otherPartyName" size="8" :tone="$portal === 'couple' ? 'rose' : 'gold'" class="mt-auto" />
        @endunless

        <div class="max-w-[84%] space-y-1 sm:max-w-[76%]">
            <div @class([
                'rounded-2xl px-3.5 py-2.5 text-[12px] leading-relaxed shadow-2xs',
                'rounded-br-md bg-wine-dark text-white' => $mine,
                'rounded-bl-md border border-line/70 bg-white text-ink' => ! $mine,
            ])>
                @if (filled($message->body))
                    <p class="whitespace-pre-line break-words">{{ $message->body }}</p>
                @endif

                @if ($message->attachments->isNotEmpty())
                    <div @class(['space-y-2', 'mt-2' => filled($message->body)])>
                        @foreach ($message->attachments as $attachment)
                            @if ($attachment->isImage())
                                <div class="space-y-1">
                                    <a href="{{ route($attachmentRoute, $attachment) }}" target="_blank" rel="noopener"
                                       class="block overflow-hidden rounded-xl border {{ $mine ? 'border-white/20' : 'border-line/70' }} bg-black/5">
                                        <img src="{{ route($attachmentRoute, $attachment) }}" alt="{{ $attachment->original_name }}" loading="lazy"
                                             class="max-h-52 w-full object-cover">
                                    </a>
                                    <div class="flex items-center justify-between gap-2 text-[10px] {{ $mine ? 'text-white/80' : 'text-muted' }}">
                                        <span class="min-w-0 truncate">{{ $attachment->original_name }} &bull; {{ $attachment->humanSize() }}</span>
                                        <a href="{{ route($attachmentRoute, ['attachment' => $attachment, 'download' => 1]) }}"
                                           class="shrink-0 font-semibold {{ $mine ? 'text-white hover:underline' : 'text-wine hover:underline' }}">Download</a>
                                    </div>
                                </div>
                            @else
                                <div @class([
                                    'flex items-center gap-2.5 rounded-xl p-2.5',
                                    'bg-white/10' => $mine,
                                    'border border-line/70 bg-bg-soft/70' => ! $mine,
                                ])>
                                    <span @class([
                                        'flex size-9 shrink-0 items-center justify-center rounded-lg',
                                        'bg-white/15 text-white' => $mine,
                                        'bg-[#fdebc9] text-[#7a5a14]' => ! $mine,
                                    ])>
                                        <x-ws.icon name="file-text" :size="16" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-[11px] font-semibold">{{ $attachment->original_name }}</span>
                                        <span class="block text-[9.5px] {{ $mine ? 'text-white/70' : 'text-muted' }}">{{ $attachment->humanSize() }}</span>
                                    </span>
                                    <a href="{{ route($attachmentRoute, ['attachment' => $attachment, 'download' => 1]) }}"
                                       class="flex size-7 shrink-0 items-center justify-center rounded-lg transition {{ $mine ? 'bg-white/15 text-white hover:bg-white/25' : 'bg-white text-wine hover:bg-chip' }}"
                                       title="Download attachment" aria-label="Download {{ $attachment->original_name }}">
                                        <x-ws.icon name="download" :size="13" />
                                    </a>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
            <p class="px-1 text-[9.5px] text-muted-2 {{ $mine ? 'text-right' : 'text-left' }}">
                {{ $message->created_at?->format('g:i A') }}
            </p>
        </div>
    </div>
@empty
    <div class="flex h-full min-h-[220px] flex-col items-center justify-center px-6 py-10 text-center" data-chat-empty-thread>
        <span class="flex size-11 items-center justify-center rounded-full bg-chip text-wine">
            <x-ws.icon name="message" :size="18" />
        </span>
        <p class="mt-3 text-[12.5px] font-semibold text-ink">No messages yet</p>
        <p class="mt-1 max-w-[240px] text-[11px] text-muted">Write the first message below to start the conversation.</p>
    </div>
@endforelse
