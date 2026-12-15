<x-invitation.block :settings="$settings">
    @switch($props['style'] ?? 'ornament')
        @case('line')
            <span class="mx-auto block h-px w-40" style="background: var(--inv-metallic)"></span>
            @break

        @case('dots')
            <span class="flex items-center justify-center gap-1.5">
                @foreach ([0, 1, 2] as $dot)
                    <span class="size-1.5 rounded-full" style="background: var(--inv-metallic)"></span>
                @endforeach
            </span>
            @break

        @default
            <span class="mx-auto flex items-center justify-center gap-3">
                <span class="h-px w-16 sm:w-24" style="background: var(--inv-metallic)"></span>
                <span class="text-[14px]" style="color: var(--inv-metallic)">&#10022;</span>
                <span class="h-px w-16 sm:w-24" style="background: var(--inv-metallic)"></span>
            </span>
    @endswitch
</x-invitation.block>
