@extends('layouts.dashboard')

@section('title', 'Guest & RSVP Report - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';

    $replies = [
        ['Attending', 215, 77, 'green'],
        ['Awaiting reply', 42, 15, 'gold'],
        ['Declined', 23, 8, 'red'],
    ];

    $diet = [
        ['Vegetarian', 38, 18, 'green'],
        ['No red meat', 21, 10, 'gray'],
        ['Gluten free', 9, 4, 'gold'],
        ['Nut allergy', 4, 2, 'red'],
    ];

    $groups = [
        ['Family & relatives', 96, 74],
        ['Friends', 112, 89],
        ['Colleagues', 48, 36],
        ['Neighbours & others', 24, 16],
    ];

    $latest = [
        ['Nuwan & Ayesha Fernando', 'Family', 'Attending', '2 guests', 'green', 'Today, 9:14 AM'],
        ['Kasun Perera', 'Colleagues', 'Attending', '1 guest', 'green', 'Today, 8:02 AM'],
        ['Dilani Wickramasinghe', 'Friends', 'Declined', '—', 'red', 'Yesterday'],
        ['Rohan & family', 'Family', 'Attending', '4 guests', 'green', 'Yesterday'],
        ['Sachini Silva', 'Friends', 'Awaiting reply', '—', 'gold', '2 days ago'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Guest & RSVP Reports" title="Guest & RSVP Report"
        subtitle="Who is coming, who has not replied yet and what meals your guests need.">
        <x-ws.btn icon="download" onclick="showToast('Preparing your guest report…', 'info')">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="users" href="{{ $link('workspace.guests') }}">Open Guest List</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="guests" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Invited" value="280" icon="mail" iconTone="rose" sub="Invitations sent" />
        <x-ws.stat-card label="Attending" value="215" icon="circle-check" iconTone="green" sub="77% of guests" subTone="green" progress="77" />
        <x-ws.stat-card label="Declined" value="23" icon="x" iconTone="red" sub="8% of guests" subTone="red" />
        <x-ws.stat-card label="Awaiting Reply" value="42" icon="clock" iconTone="gold" sub="Follow up this week" subTone="gold" />
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_340px]">

        {{-- Reply breakdown --}}
        <x-ws.card class="p-5 sm:p-6">
            <x-ws.card-header icon="users" tone="rose" title="Reply Breakdown"
                              sub="Where your 280 invitations stand today">
                <x-ws.badge tone="gray" class="normal-case">215 coming</x-ws.badge>
            </x-ws.card-header>

            <div class="mt-4 grid gap-3 sm:grid-cols-[150px_1fr] sm:items-center">
                <div class="flex items-center justify-center">
                    <x-ws.ring :value="77" :size="120" :stroke="10" tone="green" />
                </div>
                <div class="space-y-3">
                    @foreach ($replies as [$label, $count, $pct, $tone])
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-medium text-ink">{{ $label }}</span>
                                <span class="text-muted">{{ $count }} guests · {{ $pct }}%</span>
                            </div>
                            <x-ws.progress :value="$pct" :tone="$tone" class="mt-1.5" />
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach ([['Seats needed', '215'], ['Children coming', '18'], ['High chairs', '4'], ['Tables planned', '24']] as [$label, $value])
                    <div class="rounded-lg bg-[#fbf3f1] px-3 py-2">
                        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">{{ $label }}</p>
                        <p class="mt-0.5 text-[12px] font-semibold text-ink">{{ $value }}</p>
                    </div>
                @endforeach
            </div>
        </x-ws.card>

        {{-- Dietary + groups --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="utensils" tone="gold" title="Meal Requests"
                                  sub="Tell the caterer before the tasting" />
                <div class="mt-4 space-y-2">
                    @foreach ($diet as [$label, $count, $pct, $tone])
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-line/60 bg-[#fff9f8] px-3 py-2">
                            <div class="min-w-0">
                                <p class="text-[11.5px] font-semibold text-ink">{{ $label }}</p>
                                <p class="text-[10px] text-muted">{{ $pct }}% of attending guests</p>
                            </div>
                            <x-ws.badge :tone="$tone" class="normal-case">{{ $count }}</x-ws.badge>
                        </div>
                    @endforeach
                </div>
            </x-ws.card>

            <x-ws.card class="p-5">
                <x-ws.card-header icon="users" tone="rose" title="Guest Groups" sub="Invited against confirmed" />
                <div class="mt-4 space-y-3">
                    @foreach ($groups as [$label, $invited, $coming])
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-medium text-ink">{{ $label }}</span>
                                <span class="text-muted">{{ $coming }} of {{ $invited }}</span>
                            </div>
                            <x-ws.progress :value="round($coming / $invited * 100)" class="mt-1.5" />
                        </div>
                    @endforeach
                </div>
            </x-ws.card>
        </div>
    </div>

    {{-- Latest replies --}}
    <x-ws.card class="p-5 sm:p-6">
        <x-ws.card-header icon="mail" tone="rose" title="Latest Replies"
                          sub="The most recent answers from your guests">
            <a href="{{ $link('workspace.guests') }}" class="text-wine-dark hover:underline">Manage guests</a>
        </x-ws.card-header>

        <div class="-mx-2 mt-4 overflow-x-auto px-2">
            <table class="w-full min-w-[700px] text-left text-[12px]">
                <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                    <tr>
                        <th class="rounded-l-lg px-3 py-2.5">Guest</th>
                        <th class="px-3">Group</th>
                        <th class="px-3">Reply</th>
                        <th class="px-3">Party size</th>
                        <th class="px-3">When</th>
                        <th class="rounded-r-lg px-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/50">
                    @foreach ($latest as [$name, $group, $reply, $party, $tone, $when])
                        <tr class="transition hover:bg-[#fff8f6]">
                            <td class="px-3 py-3 font-semibold text-ink">{{ $name }}</td>
                            <td class="px-3 text-ink">{{ $group }}</td>
                            <td class="px-3 text-muted">{{ $reply }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $party }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $when }}</td>
                            <td class="px-3 text-right"><x-ws.badge :tone="$tone" class="normal-case">{{ $reply }}</x-ws.badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ws.card>
</div>
@endsection
