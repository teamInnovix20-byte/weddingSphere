@extends('layouts.dashboard')

@section('title', 'Guest & RSVP Report - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    // Database-backed: data comes from ReportService via ReportsController.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Guest & RSVP Reports" title="Guest & RSVP Report"
        subtitle="Who is coming, who has not replied yet and what meals your guests need.">
        <x-ws.btn icon="download" href="{{ route('workspace.reports.export', 'guests') }}">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="users" href="{{ $link('workspace.guests') }}">Open Guest List</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="guests" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Invited" :value="number_format($stats['invited'])" icon="mail" iconTone="rose" sub="Guests on your list" />
        <x-ws.stat-card label="Attending" :value="number_format($stats['attending'])" icon="circle-check" iconTone="green" :sub="$stats['attending_pct'].'% of guests'" subTone="green" :progress="$stats['attending_pct']" />
        <x-ws.stat-card label="Declined" :value="number_format($stats['declined'])" icon="x" iconTone="red" :sub="$stats['declined_pct'].'% of guests'" subTone="red" />
        <x-ws.stat-card label="Awaiting Reply" :value="number_format($stats['pending'])" icon="clock" iconTone="gold" sub="Follow up this week" subTone="gold" />
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_340px]">

        {{-- Reply breakdown --}}
        <x-ws.card class="p-5 sm:p-6">
            <x-ws.card-header icon="users" tone="rose" title="Reply Breakdown"
                              :sub="'Where your '.number_format($stats['invited']).' invitations stand today'">
                <x-ws.badge tone="gray" class="normal-case">{{ number_format($stats['attending']) }} coming</x-ws.badge>
            </x-ws.card-header>

            <div class="mt-4 grid gap-3 sm:grid-cols-[150px_1fr] sm:items-center">
                <div class="flex items-center justify-center">
                    <x-ws.ring :value="$stats['attending_pct']" :size="120" :stroke="10" tone="green" />
                </div>
                <div class="space-y-3">
                    @foreach ($replies as $reply)
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-medium text-ink">{{ $reply['label'] }}</span>
                                <span class="text-muted">{{ number_format($reply['count']) }} guests · {{ $reply['pct'] }}%</span>
                            </div>
                            <x-ws.progress :value="$reply['pct']" :tone="$reply['tone']" class="mt-1.5" />
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach ($tiles as $tile)
                    <div class="rounded-lg bg-[#fbf3f1] px-3 py-2">
                        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">{{ $tile['label'] }}</p>
                        <p class="mt-0.5 text-[12px] font-semibold text-ink">{{ $tile['value'] }}</p>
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
                    @forelse ($diet as $row)
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-line/60 bg-[#fff9f8] px-3 py-2">
                            <div class="min-w-0">
                                <p class="text-[11.5px] font-semibold text-ink">{{ $row['label'] }}</p>
                                <p class="text-[10px] text-muted">{{ $row['pct'] }}% of attending guests</p>
                            </div>
                            <x-ws.badge :tone="$row['tone']" class="normal-case">{{ number_format($row['count']) }}</x-ws.badge>
                        </div>
                    @empty
                        <p class="rounded-lg bg-[#fbf3f1] px-3 py-3 text-[11px] text-muted">No dietary requirements recorded for attending guests yet.</p>
                    @endforelse
                </div>
            </x-ws.card>

            <x-ws.card class="p-5">
                <x-ws.card-header icon="users" tone="rose" title="Guest Groups" sub="Invited against confirmed" />
                <div class="mt-4 space-y-3">
                    @forelse ($groups as $group)
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-medium text-ink">{{ $group['label'] }}</span>
                                <span class="text-muted">{{ number_format($group['coming']) }} of {{ number_format($group['invited']) }}</span>
                            </div>
                            <x-ws.progress :value="$group['invited'] > 0 ? round($group['coming'] / $group['invited'] * 100) : 0" class="mt-1.5" />
                        </div>
                    @empty
                        <p class="text-[11px] text-muted">No guest groups yet.</p>
                    @endforelse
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
                    @forelse ($latest as $reply)
                        <tr class="transition hover:bg-[#fff8f6]">
                            <td class="px-3 py-3 font-semibold text-ink">{{ $reply['name'] }}</td>
                            <td class="px-3 text-ink">{{ $reply['group'] }}</td>
                            <td class="px-3 text-muted">{{ $reply['status'] }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $reply['count'] }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $reply['when'] }}</td>
                            <td class="px-3 text-right"><x-ws.badge :tone="$reply['tone']" class="normal-case">{{ $reply['status'] }}</x-ws.badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-6 text-center text-muted">No RSVP replies recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ws.card>
</div>
@endsection
