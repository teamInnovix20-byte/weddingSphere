@props(['block', 'definition', 'assets' => []])

@php
    $id = $block['id'];
    $type = $block['type'];
    $settings = $block['settings'];
    $props = $block['props'];
@endphp

<div data-block-id="{{ $id }}" data-block-type="{{ $type }}" id="block-{{ $id }}"
     class="scroll-mt-24 rounded-xl border border-line bg-white p-4 shadow-2xs">
    <input type="hidden" data-path="blocks.{{ $id }}.id" value="{{ $id }}">
    <input type="hidden" data-path="blocks.{{ $id }}.type" value="{{ $type }}">

    <div class="flex flex-wrap items-start justify-between gap-2">
        <button type="button" data-block-toggle aria-expanded="true"
                class="flex items-center gap-2.5 rounded-lg text-left outline-none focus-visible:ring-2 focus-visible:ring-wine/20">
            <span class="flex size-8 items-center justify-center rounded-lg bg-chip text-wine">
                <x-ws.icon :name="$definition['icon']" :size="14" />
            </span>
            <span>
                <span class="block text-[12.5px] font-bold text-ink">{{ $definition['label'] }}</span>
                <span class="block text-[10px] text-muted">{{ $type }} block</span>
            </span>
            <span data-block-chevron class="ml-0.5 text-muted transition-transform duration-200">
                <x-ws.icon name="chevron-down" :size="13" />
            </span>
        </button>

        <div class="flex items-center gap-1">
            <label class="mr-1 inline-flex items-center gap-1.5 rounded-md bg-[#fbf1ef] px-2 py-1 text-[10px] font-medium text-muted" title="Show on invitation">
                <input type="checkbox" data-path="blocks.{{ $id }}.visible" data-type="bool" @checked($block['visible']) class="size-3.5 accent-wine">
                Visible
            </label>

            <button type="button" title="Move up" data-action-url="{{ route('workspace.guests.studio.blocks.move', $id) }}" data-method="POST" data-payload='{"direction":"up"}'
                    class="flex size-7 items-center justify-center rounded-md text-muted hover:bg-chip hover:text-wine">↑</button>
            <button type="button" title="Move down" data-action-url="{{ route('workspace.guests.studio.blocks.move', $id) }}" data-method="POST" data-payload='{"direction":"down"}'
                    class="flex size-7 items-center justify-center rounded-md text-muted hover:bg-chip hover:text-wine">↓</button>
            @if ($type !== 'rsvp')
                <button type="button" title="Remove block" data-action-url="{{ route('workspace.guests.studio.blocks.destroy', $id) }}" data-method="DELETE"
                        class="flex size-7 items-center justify-center rounded-md text-[#c43d4b] hover:bg-[#fde3e3]">
                    <x-ws.icon name="trash" :size="13" />
                </button>
            @endif
        </div>
    </div>

    <div data-block-body>
        <div class="mt-3 grid gap-2 sm:grid-cols-4">
            <label class="block text-[10px]">
                <span class="mb-0.5 block font-medium text-muted">Width</span>
                <select data-path="blocks.{{ $id }}.settings.width" class="h-8 w-full rounded-md bg-[#fbf1ef] px-2 text-[11px] text-ink">
                    @foreach (['contained' => 'Contained', 'full' => 'Full width'] as $value => $label)
                        <option value="{{ $value }}" @selected($settings['width'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-[10px]">
                <span class="mb-0.5 block font-medium text-muted">Background</span>
                <select data-path="blocks.{{ $id }}.settings.background" class="h-8 w-full rounded-md bg-[#fbf1ef] px-2 text-[11px] text-ink">
                    @foreach (['none' => 'None', 'soft' => 'Soft tint', 'theme' => 'Accent tint'] as $value => $label)
                        <option value="{{ $value }}" @selected($settings['background'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-[10px]">
                <span class="mb-0.5 block font-medium text-muted">Spacing</span>
                <select data-path="blocks.{{ $id }}.settings.padding" class="h-8 w-full rounded-md bg-[#fbf1ef] px-2 text-[11px] text-ink">
                    @foreach (['none' => 'Tight', 'sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large'] as $value => $label)
                        <option value="{{ $value }}" @selected($settings['padding'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-[10px]">
                <span class="mb-0.5 block font-medium text-muted">Align</span>
                <select data-path="blocks.{{ $id }}.settings.align" class="h-8 w-full rounded-md bg-[#fbf1ef] px-2 text-[11px] text-ink">
                    @foreach (['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'] as $value => $label)
                        <option value="{{ $value }}" @selected($settings['align'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach ($definition['fields'] as $fieldName => $field)
                @php $fieldType = $field['type'] ?? 'text'; @endphp

                @if ($fieldType === 'repeater')
                    @php
                        $items = is_array($props[$fieldName] ?? null) ? $props[$fieldName] : [];
                        $itemDefaults = [];
                        foreach ($field['fields'] as $childName => $child) {
                            $itemDefaults[$childName] = \App\Invitations\BlockRegistry::fieldDefault($child);
                        }
                    @endphp

                    <div class="sm:col-span-2" data-repeater>
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-medium text-muted">{{ $field['label'] }}</span>
                            <button type="button" data-add-repeater class="rounded-md bg-chip px-2 py-1 text-[10px] font-semibold text-wine hover:bg-[#ecdcd9]">+ Add {{ $field['item_label'] ?? 'item' }}</button>
                        </div>

                        <div data-repeater-items class="mt-2 space-y-2.5">
                            @foreach ($items as $index => $item)
                                <div data-repeater-item class="rounded-lg border border-line/70 bg-white p-3 shadow-2xs">
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        @foreach ($field['fields'] as $childName => $child)
                                            @include('workspace.guests.partials.studio.field', [
                                                'path' => 'blocks.'.$id.'.props.'.$fieldName.'.'.$index.'.'.$childName,
                                                'field' => $child,
                                                'value' => $item[$childName] ?? \App\Invitations\BlockRegistry::fieldDefault($child),
                                                'assets' => $assets,
                                            ])
                                        @endforeach
                                    </div>
                                    <button type="button" data-remove-repeater class="mt-2 text-[10px] font-semibold text-[#c43d4b] hover:underline">Remove</button>
                                </div>
                            @endforeach
                        </div>

                        <template data-repeater-template>
                            <div data-repeater-item class="rounded-lg border border-line/70 bg-white p-3 shadow-2xs">
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($field['fields'] as $childName => $child)
                                        @include('workspace.guests.partials.studio.field', [
                                            'path' => 'blocks.'.$id.'.props.'.$fieldName.'.__INDEX__'.$childName,
                                            'field' => $child,
                                            'value' => $itemDefaults[$childName],
                                            'assets' => $assets,
                                        ])
                                    @endforeach
                                </div>
                                <button type="button" data-remove-repeater class="mt-2 text-[10px] font-semibold text-[#c43d4b] hover:underline">Remove</button>
                            </div>
                        </template>
                    </div>

                @elseif ($fieldType === 'swatches')
                    @php $swatches = is_array($props[$fieldName] ?? null) ? $props[$fieldName] : []; @endphp
                    <div class="sm:col-span-2">
                        <span class="mb-1 block text-[11px] font-medium text-muted">{{ $field['label'] }}</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach (array_pad(array_slice($swatches, 0, (int) ($field['max'] ?? 6)), 3, '#e9dedb') as $index => $swatch)
                                <x-studio.color-input :path="'blocks.'.$id.'.props.'.$fieldName.'.'.$index"
                                                      :value="$swatch"
                                                      class="w-[104px]" />
                            @endforeach
                        </div>
                    </div>

                @else
                    @include('workspace.guests.partials.studio.field', [
                        'path' => 'blocks.'.$id.'.props.'.$fieldName,
                        'field' => $field,
                        'value' => $props[$fieldName] ?? \App\Invitations\BlockRegistry::fieldDefault($field),
                        'assets' => $assets,
                    ])
                @endif
            @endforeach
        </div>
    </div>
</div>
