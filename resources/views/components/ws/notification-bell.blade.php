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
    'liveUrl' => null,
    'pollInterval' => 30000,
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

    $derivedLiveRoute = is_string($readRoute)
        ? \Illuminate\Support\Str::replaceLast('.read', '.live', $readRoute)
        : null;
    $liveRouteAvailable = $user
        && is_string($derivedLiveRoute)
        && \Illuminate\Support\Facades\Route::has($derivedLiveRoute);
    $pollUrl = $liveUrl ?? ($indexUrl && $liveRouteAvailable ? route($derivedLiveRoute) : null);
    $pollInterval = max(0, (int) $pollInterval);

    $popoverId = 'notification-popover-'.\Illuminate\Support\Str::random(6);
@endphp

<div {{ $attributes->merge(['class' => 'relative flex items-center']) }}
     data-notification-bell
     data-notification-empty-title="{{ $emptyTitle }}"
     data-notification-empty-message="{{ $emptyMessage }}"
     @if ($pollUrl && $pollInterval > 0)
         data-notification-poll-url="{{ $pollUrl }}"
         data-notification-poll-interval="{{ $pollInterval }}"
     @endif>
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
        @include('components.ws.notification-popover', [
            'items' => $items,
            'unread' => $unread,
            'canRead' => $canRead,
            'canReadAll' => $canReadAll,
            'canOpen' => $canOpen,
            'readRoute' => $readRoute,
            'readAllRoute' => $readAllRoute,
            'openRoute' => $openRoute,
            'indexUrl' => $indexUrl,
            'emptyTitle' => $emptyTitle,
            'emptyMessage' => $emptyMessage,
        ])
    </div>
</div>
