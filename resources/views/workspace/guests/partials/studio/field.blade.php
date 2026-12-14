@props(['path', 'field', 'value' => null])

@php
    $type = $field['type'] ?? 'text';
    $label = $field['label'] ?? ucfirst($path);
@endphp

<label @class(['block text-[11px]', 'sm:col-span-2' => $type === 'toggle'])>
    @if ($type !== 'toggle')
        <span class="mb-1 block font-medium text-muted">{{ $label }}</span>
    @endif

    @switch($type)
        @case('textarea')
            <textarea data-path="{{ $path }}" data-type="string" rows="3" maxlength="{{ $field['max'] ?? 5000 }}"
                      class="w-full resize-y rounded-lg bg-[#fbf1ef] px-3 py-2 text-[12px] leading-relaxed text-ink outline-none focus:ring-2 focus:ring-wine/15">{{ $value }}</textarea>
            @break

        @case('select')
            <select data-path="{{ $path }}" data-type="string"
                    class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
                @foreach (($field['options'] ?? []) as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                @endforeach
            </select>
            @break

        @case('toggle')
            <span class="flex items-center justify-between gap-2 rounded-lg bg-[#fbf1ef] px-3 py-2">
                <span class="text-[11px] font-medium text-muted">{{ $label }}</span>
                <input type="checkbox" data-path="{{ $path }}" data-type="bool" @checked((bool) $value)
                       class="size-4 rounded border-line accent-wine">
            </span>
            @break

        @case('range')
            <span class="mt-1 flex items-center gap-3">
                <input type="range" data-path="{{ $path }}" data-type="number" min="{{ $field['min'] ?? 0 }}" max="{{ $field['max'] ?? 100 }}" value="{{ $value ?? 0 }}"
                       class="w-full accent-wine">
                <b class="w-8 text-right text-[11px] text-ink">{{ $value ?? 0 }}</b>
            </span>
            @break

        @case('date')
            <input type="date" data-path="{{ $path }}" data-type="string" value="{{ $value }}"
                   class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] text-ink outline-none focus:ring-2 focus:ring-wine/15">
            @break

        @case('asset')
            <span data-asset-field class="mt-1 block">
                <input type="hidden" data-path="{{ $path }}" data-type="number" value="{{ $value }}">
                <span class="flex items-center gap-2">
                    <input type="file" accept="image/*" data-asset-upload
                           class="block w-full text-[10.5px] text-muted file:mr-2 file:rounded-md file:border-0 file:bg-chip file:px-2.5 file:py-1.5 file:text-[10.5px] file:font-semibold file:text-wine">
                </span>
                <span data-asset-preview class="mt-2 block">
                    @if ($value && isset($assets[$value]))
                        <img src="{{ $assets[$value] }}" alt="" class="h-20 w-full rounded-lg object-cover">
                    @endif
                </span>
            </span>
            @break

        @default
            <input type="text" data-path="{{ $path }}" data-type="string" value="{{ $value }}" maxlength="{{ $field['max'] ?? 255 }}"
                   class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] font-medium text-ink outline-none focus:ring-2 focus:ring-wine/15">
    @endswitch
</label>
