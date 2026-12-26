{{--
    Messenger-style floating chat dock shared by the couple and vendor portals.
    One panel only: launcher -> conversation list -> thread/draft (same panel).
    Full-page fallback: /workspace/messages and /vendor/messages.
--}}
@props(['portal' => 'couple', 'prefix' => 'workspace.messages'])
@php
    $user = auth()->user();
    $expectedRole = $portal === 'couple' ? 'couple' : 'vendor';
    $enabled = $user !== null && $user->role === $expectedRole;

    if ($enabled) {
        $chat = app(\App\Services\ChatService::class);
        $conversations = $chat->conversationsFor($user);
        $unread = (int) $conversations->sum('unread_count');
        $countLabel = $unread > 99 ? '99+' : (string) $unread;
    }
@endphp

@if ($enabled)
<div id="ws-chat-dock" data-chat-dock
     data-portal="{{ $portal }}"
     data-prefix="{{ $prefix }}"
     data-csrf="{{ csrf_token() }}"
     data-live-url="{{ route($prefix.'.live') }}"
     data-list-url="{{ route($prefix.'.list') }}"
     data-thread-url-template="{{ route($prefix.'.thread', ['conversation' => '__ID__']) }}"
     data-draft-url="{{ route($prefix.'.draft') }}"
     data-start-url="{{ route($prefix.'.start') }}"
     data-send-url-template="{{ route($prefix.'.send', ['conversation' => '__ID__']) }}"
     data-read-url-template="{{ route($prefix.'.read', ['conversation' => '__ID__']) }}">
    <a href="{{ route($prefix) }}"
       data-chat-dock-launcher
       aria-expanded="false"
       aria-controls="ws-chat-dock-panel"
       class="fixed bottom-5 right-5 z-[70] inline-flex size-12 items-center justify-center rounded-full bg-wine text-white shadow-[0_12px_30px_rgba(92,19,46,.35)] transition duration-200 hover:scale-105 hover:bg-wine-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-wine/40"
       title="Open messages" aria-label="Open messages">
        <x-ws.icon name="message" :size="20" />
        <span data-chat-dock-badge
              class="absolute -right-1 -top-1 inline-flex min-w-[18px] items-center justify-center rounded-full bg-[#c43d4b] px-1.5 py-0.5 text-[10px] font-bold leading-none text-white ring-2 ring-white {{ $unread > 0 ? '' : 'hidden' }}">{{ $countLabel }}</span>
    </a>

    <section id="ws-chat-dock-panel"
             data-chat-dock-panel
             role="dialog"
             aria-label="Messages"
             class="hidden fixed inset-0 z-[80] flex-col overflow-hidden bg-white sm:inset-auto sm:bottom-20 sm:right-5 sm:h-[min(560px,calc(100vh-120px))] sm:w-[380px] sm:rounded-2xl sm:border sm:border-line sm:shadow-[0_24px_60px_rgba(42,26,31,.22)]"
             data-portal="{{ $portal }}">
        {{-- Dock header --}}
        <div class="flex h-12 shrink-0 items-center justify-between gap-2 border-b border-line/70 bg-white px-4">
            <div class="flex min-w-0 items-center gap-2">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-wine text-white">
                    <x-ws.icon name="message" :size="13" />
                </span>
                <span class="truncate text-[12.5px] font-bold text-ink">Messages</span>
                <span data-chat-dock-total class="rounded-full bg-chip px-2 py-0.5 text-[9.5px] font-bold text-muted {{ $conversations->isNotEmpty() ? '' : 'hidden' }}">{{ $conversations->count() }}</span>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                <a href="{{ route($prefix) }}"
                   class="flex size-7 items-center justify-center rounded-lg text-muted transition hover:bg-chip hover:text-wine"
                   title="Open full messages page" aria-label="Open full messages page">
                    <x-ws.icon name="external-link" :size="14" />
                </a>
                <button type="button" data-chat-dock-close
                        class="flex size-7 items-center justify-center rounded-lg text-muted transition hover:bg-chip hover:text-wine"
                        title="Close messages" aria-label="Close messages">
                    <x-ws.icon name="x" :size="16" />
                </button>
            </div>
        </div>

        <div class="relative flex min-h-0 flex-1 flex-col bg-white">
            {{-- Conversation list view --}}
            <div data-chat-dock-list-view class="flex min-h-0 flex-1 flex-col">
                <div class="border-b border-line/60 px-4 py-2.5">
                    <label class="relative block">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2">
                            <x-ws.icon name="search" :size="13" />
                        </span>
                        <input type="search" data-chat-dock-search autocomplete="off"
                               placeholder="Search conversations..."
                               class="h-9 w-full rounded-lg border border-line/80 bg-field pl-8 pr-3 text-[11.5px] text-ink outline-none placeholder:text-muted-2 focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">
                    </label>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto custom-scrollbar" data-chat-list>
                    @include('partials.chat.list', [
                        'conversations' => $conversations,
                        'portal' => $portal,
                        'prefix' => $prefix,
                        'activeId' => null,
                    ])
                </div>
            </div>

            {{-- Thread / draft view (loaded on demand) --}}
            <div data-chat-dock-thread-view class="hidden min-h-0 flex-1 overflow-hidden"></div>
        </div>
    </section>
</div>
@endif
