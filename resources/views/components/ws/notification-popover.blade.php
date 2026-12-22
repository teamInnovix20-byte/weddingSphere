{{--
    Inner content of the notification bell popover.

    Shared by the initial server render and the live polling endpoints so both
    always produce the same markup, routes and escaped plain-text copy.
--}}
@props([
    'items',
    'unread' => 0,
    'canRead' => false,
    'canReadAll' => false,
    'canOpen' => false,
    'readRoute' => null,
    'readAllRoute' => null,
    'openRoute' => null,
    'indexUrl' => null,
    'emptyTitle' => "You're all caught up.",
    'emptyMessage' => 'New updates will show up here.',
])

@php
    $unread = max(0, (int) $unread);
@endphp

<div class="flex items-center justify-between gap-2 border-b border-line/70 px-4 py-3">
    <p class="text-[12.5px] font-semibold text-ink">Notifications</p>
    @if ($unread > 0 && $canReadAll)
        <form method="POST" action="{{ route($readAllRoute) }}">
            @csrf
            <button type="submit" class="cursor-pointer text-[10.5px] font-medium text-wine hover:underline">Mark all as read</button>
        </form>
    @elseif ($unread > 0)
        <span class="text-[10.5px] text-muted">{{ $unread }} unread</span>
    @else
        <span class="text-[10.5px] text-muted">All read</span>
    @endif
</div>

<div class="max-h-[380px] overflow-y-auto custom-scrollbar">
    @forelse ($items as $notification)
        @php
            $data = $notification->data;
            $isUnread = $notification->read_at === null;
        @endphp
        <div class="flex items-start gap-2 border-b border-line/50 px-4 py-3 last:border-b-0 {{ $isUnread ? 'bg-[#fffbfa]' : '' }}">
            <span class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-lg {{ $isUnread ? 'bg-[#f6e3e0] text-wine' : 'bg-[#f1e9e7] text-muted' }}">
                <x-ws.icon :name="$data['icon'] ?? 'bell'" :size="13" />
            </span>
            <div class="min-w-0 flex-1">
                @if ($canOpen)
                    <form method="POST" action="{{ route($openRoute, $notification->id) }}">
                        @csrf
                        <button type="submit" class="block w-full cursor-pointer text-left">
                @endif
                            <span class="line-clamp-1 block text-[11.5px] font-semibold {{ $isUnread ? 'text-ink' : 'text-muted' }}">{{ $data['title'] ?? 'Notification' }}</span>
                            <span class="mt-0.5 line-clamp-1 block text-[10.5px] text-muted">{{ $data['body'] ?? '' }}</span>
                            <span class="mt-1 block text-[9.5px] text-muted-2">{{ $notification->created_at?->diffForHumans() }}</span>
                @if ($canOpen)
                        </button>
                    </form>
                @endif
            </div>
            @if ($isUnread)
                @if ($canRead)
                    <form method="POST" action="{{ route($readRoute, $notification->id) }}" class="shrink-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="cursor-pointer rounded-md p-1 text-muted hover:bg-chip hover:text-wine" title="Mark as read" aria-label="Mark as read">
                            <x-ws.icon name="check" :size="11" />
                        </button>
                    </form>
                @endif
            @else
                <span class="shrink-0 rounded-md p-1 text-[#2f7544]" title="Read" aria-label="Read">
                    <x-ws.icon name="check" :size="11" />
                </span>
            @endif
        </div>
    @empty
        <div class="px-4 py-8 text-center">
            <p class="text-[12px] font-semibold text-ink">{{ $emptyTitle }}</p>
            <p class="mt-1 text-[10.5px] text-muted">{{ $emptyMessage }}</p>
        </div>
    @endforelse
</div>

@if ($indexUrl)
    <div class="border-t border-line/70 px-4 py-2.5">
        <a href="{{ $indexUrl }}" class="inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine hover:underline">
            View all notifications
            <x-ws.icon name="arrow-right" :size="10" />
        </a>
    </div>
@endif
