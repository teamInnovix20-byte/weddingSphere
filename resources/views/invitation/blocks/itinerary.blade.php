@php
    $items = is_array($props['items'] ?? null) ? $props['items'] : [];
@endphp

<x-invitation.block :settings="$settings">
    @if ($props['title'])
        <h2 class="text-[24px] font-semibold sm:text-[28px]" style="font-family: var(--inv-display); color: var(--inv-accent)">
            {{ $props['title'] }}
        </h2>
    @endif

    <ol class="mx-auto mt-7 max-w-2xl space-y-3 text-left">
        @foreach ($items as $item)
            @php $highlight = filter_var($item['highlight'] ?? false, FILTER_VALIDATE_BOOLEAN); @endphp
            <li class="flex items-center gap-3 rounded-2xl border px-4 py-3.5 {{ $highlight ? 'border-transparent text-white' : 'border-[var(--inv-metallic)]/25 bg-[var(--inv-soft)]' }}"
                @if ($highlight) style="background: var(--inv-accent)" @endif>
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $highlight ? 'bg-white/15 text-white' : 'bg-white/60' }}"
                      style="{{ $highlight ? '' : 'color: var(--inv-accent)' }}">
                    <x-ws.icon :name="$item['icon'] ?: 'sparkles'" :size="15" />
                </span>
                <span class="min-w-0 flex-1">
                    <b class="block text-[13px] font-semibold">{{ $item['title'] }}</b>
                    @if ($item['description'])
                        <span class="block text-[10.5px] leading-relaxed {{ $highlight ? 'text-white/75' : 'text-[var(--inv-ink)]/60' }}">{{ $item['description'] }}</span>
                    @endif
                </span>
                @if ($item['time'])
                    <b class="shrink-0 text-[11px] font-semibold {{ $highlight ? 'text-white' : '' }}" @if (! $highlight) style="color: var(--inv-accent)" @endif>
                        {{ $item['time'] }}
                    </b>
                @endif
            </li>
        @endforeach
    </ol>
</x-invitation.block>
