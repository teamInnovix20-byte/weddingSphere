@php
    $items = is_array($props['items'] ?? null) ? $props['items'] : [];
@endphp

<x-invitation.block :settings="$settings">
    @if ($props['title'])
        <h2 class="text-[24px] font-semibold sm:text-[28px]" style="font-family: var(--inv-display); color: var(--inv-accent)">
            {{ $props['title'] }}
        </h2>
    @endif

    {{-- Flat editorial timeline: the row itself stays neutral, and the accent
         only ever fills the small icon / time chips so nothing blends together. --}}
    <ol class="mx-auto mt-6 max-w-2xl text-left">
        @foreach ($items as $item)
            @php
                $highlight = filter_var($item['highlight'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $chip = $highlight
                    ? 'background: var(--inv-accent); color: #fff;'
                    : 'background: var(--inv-accent-soft); color: var(--inv-accent);';
            @endphp
            <li class="flex items-start gap-3.5 py-3.5 {{ $loop->first ? '' : 'border-t border-[var(--inv-metallic)]/20' }}">
                <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full" style="{{ $chip }}">
                    <x-ws.icon :name="$item['icon'] ?: 'sparkles'" :size="15" />
                </span>

                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <b class="text-[13px] font-semibold">{{ $item['title'] }}</b>

                        @if ($highlight)
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.12em]"
                                  style="background: var(--inv-accent-soft); color: var(--inv-accent)">
                                <x-ws.icon name="star" :size="9" /> Featured
                            </span>
                        @endif
                    </span>

                    @if ($item['description'])
                        <span class="mt-0.5 block text-[10.5px] leading-relaxed text-[var(--inv-ink)]/60">{{ $item['description'] }}</span>
                    @endif
                </span>

                @if ($item['time'])
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[10.5px] font-semibold tabular-nums" style="{{ $chip }}">
                        {{ $item['time'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</x-invitation.block>
