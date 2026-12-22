{{--
    Reusable notification bell + popover.

    Works on any dashboard layout. When no data is passed it uses the signed-in
    user's own notifications. Pass route/url props to point actions at another
    portal (admin, vendor). Without an index URL the "View all" link is hidden.

    Usage:
    <x-ws.notification-bell :index-url="route('workspace.notifications')" />
--}}
@props([
    'notifications' => null,
    'unreadCount' => null,
    'indexUrl' => null,
    'readRoute' => 'workspace.notifications.read',
    'readAllRoute' => 'workspace.notifications.read-all',
    'openRoute' => 'workspace.notifications.open',
    'limit' => 6,
    'emptyTitle' => "You're all caught up.",
    'emptyMessage' => 'New updates will show up here.',
])

@php
    $user = auth()->user();
    $user = $user && $user->exists ? $user : null;

    $items = $notifications !== null
        ? collect($notifications)
        : ($user ? $user->notifications()->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get() : collect());

    $items = $items->take($limit);

    $unread = $unreadCount !== null
        ? (int) $unreadCount
        : ($user
            ? $user->unreadNotifications()->count()
            : $items->filter(fn ($notification) => $notification->read_at === null)->count());

    $unread = max(0, $unread);

    $canRead = $user && \Illuminate\Support\Facades\Route::has($readRoute);
    $canReadAll = $user && \Illuminate\Support\Facades\Route::has($readAllRoute);
    $canOpen = $user && \Illuminate\Support\Facades\Route::has($openRoute);

    $popoverId = 'notification-popover-'.\Illuminate\Support\Str::random(6);
@endphp

<div {{ $attributes->merge(['class' => 'relative flex items-center']) }} data-notification-bell>
    @if ($indexUrl)
        <a href="{{ $indexUrl }}"
           class="relative inline-flex items-center justify-center rounded-full p-2 text-muted transition hover:bg-chip hover:text-wine cursor-pointer"
           aria-label="Notifications{{ $unread > 0 ? ' ('.$unread.' unread)' : '' }}"
           aria-haspopup="true" aria-expanded="false" aria-controls="{{ $popoverId }}"
           data-notification-toggle title="Notifications">
    @else
        <button type="button"
                class="relative inline-flex items-center justify-center rounded-full p-2 text-muted transition hover:bg-chip hover:text-wine cursor-pointer"
                aria-label="Notifications{{ $unread > 0 ? ' ('.$unread.' unread)' : '' }}"
                aria-haspopup="true" aria-expanded="false" aria-controls="{{ $popoverId }}"
                data-notification-toggle title="Notifications">
    @endif
        <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        @if ($unread > 0)
            <span data-bell-count class="absolute -right-0.5 -top-0.5 inline-flex min-w-[16px] items-center justify-center rounded-full bg-[#c43d4b] px-1 text-[9px] font-bold leading-4 text-white ring-2 ring-white">{{ $unread > 99 ? '99+' : $unread }}</span>
        @endif
    @if ($indexUrl)
        </a>
    @else
        </button>
    @endif

    <div id="{{ $popoverId }}" data-notification-popover hidden
         class="absolute right-0 top-full z-50 mt-2 w-[360px] max-w-[calc(100vw_-_2rem)] overflow-hidden rounded-xl border border-line bg-white text-left shadow-xl">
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
    </div>
</div>
