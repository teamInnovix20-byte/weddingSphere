@extends('layouts.vendor-dashboard')

@section('title', 'Messages — '.($vendor?->business_name ?? 'Vendor').' | WeddingSphere')
@section('nav', 'Messages')

@section('content')
<div class="mx-auto max-w-[1280px] space-y-5" data-chat-page
     data-portal="{{ $portal }}"
     data-csrf="{{ csrf_token() }}"
     data-live-url="{{ route($prefix.'.live') }}"
     data-list-url="{{ route($prefix.'.list') }}"
     data-thread-url-template="{{ route($prefix.'.thread', ['conversation' => '__ID__']) }}"
     data-read-url-template="{{ route($prefix.'.read', ['conversation' => '__ID__']) }}"
     data-conversation-id="{{ $conversation?->id }}"
     data-latest-message-id="{{ $conversation ? (int) ($messages->last()?->id ?? 0) : 0 }}">
    <x-ws.page-header
        eyebrow="Client Conversations"
        title="Messages"
        subtitle="Private one-to-one chats with couples who contacted your storefront. Booking requests stay on the Booking Requests page.">
        <x-ws.btn variant="outline" href="{{ route('vendor.bookings') }}" icon="clipboard-check">Booking Requests</x-ws.btn>
    </x-ws.page-header>

    @if (session('status'))
        <div role="status" class="flex items-center justify-between gap-3 rounded-xl border border-success-ink/20 bg-success-bg px-4 py-3 text-[12px] font-semibold text-success-ink">
            <span class="flex items-center gap-2">
                <x-ws.icon name="check" :size="14" /> {{ session('status') }}
            </span>
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="flex items-center justify-between gap-3 rounded-xl border border-[#b3302f]/20 bg-[#fde3e3] px-4 py-3 text-[12px] font-semibold text-[#b3302f]">
            <span class="flex items-center gap-2">
                <x-ws.icon name="circle-alert" :size="14" /> {{ session('error') }}
            </span>
        </div>
    @endif

    <div class="grid items-start gap-4 lg:grid-cols-[340px_minmax(0,1fr)]">
        {{-- Conversation list --}}
        <x-ws.card class="flex h-[calc(100vh-230px)] min-h-[540px] flex-col overflow-hidden">
            <div class="border-b border-line/70 px-4 py-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-serif text-[17px] font-bold text-ink">Conversations</h2>
                    <span data-chat-page-total class="rounded-full bg-chip px-2.5 py-0.5 text-[10.5px] font-bold text-wine-dark">{{ $conversations->count() }}</span>
                </div>
                <label class="relative mt-3 block">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2">
                        <x-ws.icon name="search" :size="13" />
                    </span>
                    <input type="search" data-chat-page-search autocomplete="off"
                           placeholder="Search couples or messages..."
                           class="h-9 w-full rounded-lg border border-line bg-field pl-8 pr-3 text-[11.5px] text-ink outline-none placeholder:text-muted-2 focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">
                </label>
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto custom-scrollbar" data-chat-page-list>
                @include('partials.chat.list', [
                    'conversations' => $conversations,
                    'portal' => $portal,
                    'prefix' => $prefix,
                    'activeId' => $conversation?->id,
                ])
            </div>
        </x-ws.card>

        {{-- Active thread / draft / empty state --}}
        <x-ws.card class="flex h-[calc(100vh-230px)] min-h-[540px] min-w-0 flex-col overflow-hidden">
            @if ($conversation)
                @include('partials.chat.thread', [
                    'conversation' => $conversation,
                    'messages' => $messages,
                    'portal' => $portal,
                    'prefix' => $prefix,
                    'attachmentRoute' => $attachmentRoute,
                    'inDock' => false,
                ])
            @elseif ($draft)
                @include('partials.chat.draft', [
                    'draft' => $draft,
                    'portal' => $portal,
                    'prefix' => $prefix,
                    'inDock' => false,
                ])
            @else
                <div class="flex h-full flex-col items-center justify-center px-8 py-12 text-center">
                    <span class="flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                        <x-ws.icon name="message" :size="20" />
                    </span>
                    <h2 class="mt-3 font-serif text-[20px] font-bold text-ink">No conversation selected</h2>
                    <p class="mt-1 max-w-[360px] text-[12px] leading-relaxed text-muted">
                        Choose a chat from the list, or open a couple's booking request and select <strong>Message couple</strong> to start a new conversation.
                    </p>
                    <x-ws.btn variant="soft" class="mt-4" href="{{ route('vendor.bookings') }}" icon="clipboard-check">
                        View Booking Requests
                    </x-ws.btn>
                </div>
            @endif
        </x-ws.card>
    </div>
</div>
@endsection
