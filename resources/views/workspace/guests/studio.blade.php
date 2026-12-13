@extends('layouts.dashboard')

@section('title', 'Digital Invitation Studio — WeddingSphere')
@section('nav', 'Guest Management')

@section('content')
<div class="mx-auto max-w-[1500px] space-y-5" id="studio-app">

    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
        <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">
            Guest List &amp; RSVPs <x-ws.icon name="chevron-right" :size="9" />
            Digital Invitation Studio <x-ws.icon name="chevron-right" :size="9" />
            <b class="text-wine">Live Customizer</b>
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <span id="studio-save-status" class="inline-flex items-center gap-1.5 rounded-full bg-[#eaf3ec] px-3 py-1 text-[10px] font-medium text-[#2f7544]">
                <span class="size-1.5 rounded-full bg-[#2f9e5b]"></span> All changes saved
            </span>
            @if ($published)
                <x-ws.badge tone="green" class="normal-case">Live since {{ $published->published_at?->format('M j, Y') }}</x-ws.badge>
            @else
                <x-ws.badge tone="gold" class="normal-case">Draft only</x-ws.badge>
            @endif
        </div>
    </div>

    <x-ws.page-header eyebrow="Interactive Editorial Suite" title="Digital Invitation Studio"
        subtitle="Pick a preset, then tailor the palette, typography, wording, sections and RSVP form. Everything you change previews live.">
        <button type="button" data-open-preview class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-chip px-3 text-[11.5px] font-semibold text-wine hover:bg-[#ecdcd9]">
            <x-ws.icon name="eye" :size="14" /> Preview as Guest
        </button>
        <button type="button" data-save-draft class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-chip px-3 text-[11.5px] font-semibold text-wine hover:bg-[#ecdcd9]">
            <x-ws.icon name="folder-open" :size="14" /> Save Draft
        </button>
        <button type="button" data-action-url="{{ route('workspace.guests.studio.publish') }}" data-method="POST"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine px-3 text-[11.5px] font-semibold text-white hover:bg-wine-hover">
            <x-ws.icon name="send" :size="14" /> Publish Invitation
        </button>
        @if ($published)
            <button type="button" data-action-url="{{ route('workspace.guests.studio.unpublish') }}" data-method="POST"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-3 text-[11.5px] font-semibold text-[#a53648] hover:bg-[#fdf2f3]">
                Unpublish
            </button>
        @endif
    </x-ws.page-header>

    @if (session('status'))
        <div class="rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-3 text-[12px] font-medium text-[#236336] shadow-2xs">
            {{ session('status') }}
        </div>
    @endif

    {{-- Presets --}}
    <x-ws.card class="p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">1 · Starter Presets</h2>
                <p class="text-[10.5px] text-muted">Apply a preset to reset the layout, then edit every detail below.</p>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-[.1em] text-[#8a6410]">Heritage Edition</span>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($presets as $key => $preset)
                @php $swatch = $palettes[$preset['palette']] ?? reset($palettes); @endphp
                <button type="button" data-action-url="{{ route('workspace.guests.studio.preset') }}" data-method="POST" data-payload='{"preset":"{{ $key }}"}'
                        class="rounded-xl border p-3 text-left transition {{ $activePreset === $key ? 'border-wine bg-[#fbf1ef] shadow-sm' : 'border-line bg-white hover:bg-[#fbf1ef]' }}">
                    <span class="flex h-10 items-center rounded-lg px-3" style="background: linear-gradient(90deg, {{ $swatch['accent'] }}, {{ $swatch['metallic'] }});">
                        <span class="text-[10px] font-bold uppercase tracking-[.14em] text-white/90">{{ $preset['label'] }}</span>
                    </span>
                    <span class="mt-2 block text-[12px] font-bold text-ink">{{ $preset['label'] }}</span>
                    <span class="block text-[10px] leading-snug text-muted">{{ $preset['description'] }}</span>
                </button>
            @endforeach
        </div>
    </x-ws.card>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,640px)_1fr]">

        {{-- Editor --}}
        <form id="studio-form" class="space-y-4"
              data-draft-url="{{ route('workspace.guests.studio.draft') }}"
              data-preview-url="{{ route('workspace.guests.studio.preview') }}"
              data-assets-url="{{ route('workspace.guests.studio.assets') }}"
              data-preview-party="{{ $previewParty ? route('guest.invitation', $previewParty->invitation_token) : '' }}">
            @csrf

            {{-- Theme --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-serif text-[17px] font-semibold text-wine-dark">2 · Palette, Typography &amp; Motif</h2>
                    <x-ws.icon name="palette" :size="15" class="text-muted" />
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <p class="mb-2 text-[11px] font-medium text-muted">Curated palettes</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($palettes as $key => $palette)
                                <button type="button" data-palette='@json($palette)' title="{{ $palette['label'] }}"
                                        class="flex items-center gap-1 rounded-lg border border-line px-2 py-1.5 text-[10px] text-muted hover:border-wine">
                                    <span class="size-3 rounded-full" style="background: {{ $palette['accent'] }}"></span>
                                    <span class="size-3 rounded-full" style="background: {{ $palette['metallic'] }}"></span>
                                    {{ $palette['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                        @foreach (['accent' => 'Accent', 'ink' => 'Ink', 'background' => 'Background', 'soft' => 'Soft tint', 'metallic' => 'Metallic'] as $token => $label)
                            <label class="block text-[10px]">
                                <span class="mb-1 block font-medium text-muted">{{ $label }}</span>
                                <span class="flex items-center gap-1.5 rounded-lg bg-[#fbf1ef] px-2 py-1.5">
                                    <input type="color" data-path="theme.palette.{{ $token }}" value="{{ $schema['theme']['palette'][$token] }}"
                                           class="size-6 cursor-pointer rounded border-0 bg-transparent p-0">
                                    <span class="font-mono text-[9px] text-muted">{{ $schema['theme']['palette'][$token] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block text-[11px]">
                            <span class="mb-1 block font-medium text-muted">Display font</span>
                            <select data-path="theme.font.display" class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] text-ink">
                                @foreach ($fonts as $family => $font)
                                    <option value="{{ $family }}" @selected($schema['theme']['font']['display'] === $family)>{{ $font['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-[11px]">
                            <span class="mb-1 block font-medium text-muted">Body font</span>
                            <select data-path="theme.font.body" class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] text-ink">
                                @foreach ($fonts as $family => $font)
                                    <option value="{{ $family }}" @selected($schema['theme']['font']['body'] === $family)>{{ $font['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-[11px]">
                            <span class="mb-1 block font-medium text-muted">Script accent font</span>
                            <select data-path="theme.font.script" class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] text-ink">
                                <option value="">None</option>
                                @foreach ($fonts as $family => $font)
                                    @if ($font['script'] ?? false)
                                        <option value="{{ $family }}" @selected($schema['theme']['font']['script'] === $family)>{{ $font['label'] }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-[11px]">
                            <span class="mb-1 block font-medium text-muted">Second-language font</span>
                            <select data-path="theme.font.secondary" class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] text-ink">
                                @foreach ($fonts as $family => $font)
                                    <option value="{{ $family }}" @selected(($schema['theme']['font']['secondary'] ?? null) === $family)>{{ $font['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3">
                        <label class="block text-[11px]">
                            <span class="mb-1 block font-medium text-muted">Primary language</span>
                            <select data-path="theme.languages.primary" class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] text-ink">
                                @foreach ($languages as $code => $label)
                                    <option value="{{ $code }}" @selected($schema['theme']['languages']['primary'] === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-[11px]">
                            <span class="mb-1 block font-medium text-muted">Second language</span>
                            <select data-path="theme.languages.secondary" class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] text-ink">
                                <option value="none" @selected($schema['theme']['languages']['secondary'] === 'none')>None</option>
                                @foreach ($languages as $code => $label)
                                    <option value="{{ $code }}" @selected($schema['theme']['languages']['secondary'] === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-[11px]">
                            <span class="mb-1 block font-medium text-muted">Background motif</span>
                            <select data-path="theme.motif" class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] text-ink">
                                @foreach ($motifs as $key => $label)
                                    <option value="{{ $key }}" @selected($schema['theme']['motif'] === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div>
                        <span class="mb-1 block text-[11px] font-medium text-muted">Motif strength</span>
                        <input type="range" data-path="theme.motif_opacity" data-type="number" min="0" max="0.3" step="0.01"
                               value="{{ $schema['theme']['motif_opacity'] }}" class="w-full accent-wine">
                    </div>

                    <div class="rounded-xl bg-[#fbf1ef] p-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-[12px] font-bold text-ink">Envelope &amp; Wax Seal Opening</p>
                                <p class="text-[10px] text-muted">Guests break the seal before seeing the invitation.</p>
                            </div>
                            <input type="checkbox" data-path="theme.envelope.enabled" data-type="bool" @checked($schema['theme']['envelope']['enabled']) class="size-4 accent-wine">
                        </div>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            <label class="block text-[10px]">
                                <span class="mb-1 block font-medium text-muted">Seal finish</span>
                                <select data-path="theme.envelope.seal" class="h-8 w-full rounded-md bg-white px-2 text-[11px] text-ink">
                                    @foreach (['gold' => 'Champagne gold', 'wax' => 'Burgundy wax', 'ivory' => 'Warm ivory'] as $value => $label)
                                        <option value="{{ $value }}" @selected($schema['theme']['envelope']['seal'] === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-[10px]">
                                <span class="mb-1 block font-medium text-muted">Envelope liner</span>
                                <select data-path="theme.envelope.liner" class="h-8 w-full rounded-md bg-white px-2 text-[11px] text-ink">
                                    @foreach (['botanical' => 'Botanical', 'plain' => 'Plain', 'none' => 'None'] as $value => $label)
                                        <option value="{{ $value }}" @selected($schema['theme']['envelope']['liner'] === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    </div>
                </div>
            </x-ws.card>

            {{-- Blocks --}}
            <x-ws.card class="p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-serif text-[17px] font-semibold text-wine-dark">3 · Invitation Sections</h2>
                        <p class="text-[10.5px] text-muted">Reorder with the arrows, hide with Visible, or remove a block.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <select id="add-block-type" class="h-8 rounded-lg bg-[#fbf1ef] px-2 text-[11px] text-ink">
                            @foreach ($catalog as $item)
                                <option value="{{ $item['key'] }}">{{ $item['label'] }}</option>
                            @endforeach
                        </select>
                        <button type="button" data-add-block class="rounded-lg bg-wine px-3 py-1.5 text-[10.5px] font-semibold text-white hover:bg-wine-hover">+ Add</button>
                    </div>
                </div>

                <div class="mt-4 space-y-3">
                    @foreach ($schema['blocks'] as $block)
                        @include('workspace.guests.partials.studio.block', [
                            'block' => $block,
                            'definition' => $definitions[$block['type']],
                            'assets' => $assets,
                        ])
                    @endforeach
                </div>
            </x-ws.card>

            {{-- RSVP --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-serif text-[17px] font-semibold text-wine-dark">4 · RSVP Settings</h2>
                    <x-ws.icon name="list-checks" :size="15" class="text-muted" />
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <label class="block text-[11px]">
                        <span class="mb-1 block font-medium text-muted">RSVP deadline</span>
                        <input type="date" data-path="rsvp.deadline" value="{{ $schema['rsvp']['deadline'] }}"
                               class="h-9 w-full rounded-lg bg-[#fbf1ef] px-2.5 text-[12px] text-ink">
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ([
                            'allow_decline' => 'Allow decline',
                            'show_dietary' => 'Dietary survey',
                            'show_accessibility' => 'Accessibility',
                            'show_wishes' => 'Wishes / blessing',
                        ] as $key => $label)
                            <label class="flex items-center justify-between rounded-lg bg-[#fbf1ef] px-2.5 py-2 text-[10.5px] font-medium text-muted">
                                {{ $label }}
                                <input type="checkbox" data-path="rsvp.{{ $key }}" data-type="bool" @checked($schema['rsvp'][$key]) class="size-4 accent-wine">
                            </label>
                        @endforeach
                    </div>
                </div>
            </x-ws.card>
        </form>

        {{-- Preview --}}
        <div class="space-y-3 xl:sticky xl:top-20">
            <x-ws.card class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
                <div class="flex items-center gap-2 text-[10.5px] text-muted">
                    <span class="font-semibold uppercase tracking-[.04em]">Preview:</span>
                    <div class="inline-flex rounded-lg bg-[#f4e8e5] p-0.5 text-[11px] font-medium" id="device-tabs">
                        @foreach (['desktop' => ['monitor', 'Desktop'], 'mobile' => ['smartphone', 'Mobile']] as $key => [$icon, $label])
                            <button type="button" data-device="{{ $key }}" class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 transition {{ $key === 'desktop' ? 'bg-white text-ink shadow-2xs' : 'text-muted hover:text-wine' }}">
                                <x-ws.icon :name="$icon" :size="12" /> {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" data-refresh-preview class="flex size-8 items-center justify-center rounded-lg bg-chip text-wine hover:bg-[#ecdcd9]" title="Refresh preview">
                        <x-ws.icon name="rotate" :size="13" />
                    </button>
                    <a href="{{ route('workspace.guests.studio.preview') }}" target="_blank" rel="noopener"
                       class="flex size-8 items-center justify-center rounded-lg bg-chip text-wine hover:bg-[#ecdcd9]" title="Open preview in new tab">
                        <x-ws.icon name="external-link" :size="13" />
                    </a>
                </div>
            </x-ws.card>

            <x-ws.card class="overflow-hidden bg-[#efe8e5] p-3 sm:p-4">
                <div id="preview-frame-wrap" class="mx-auto w-full transition-all duration-300" style="max-width: 100%;">
                    <iframe id="studio-preview" src="{{ route('workspace.guests.studio.preview') }}"
                            title="Invitation preview"
                            class="h-[860px] w-full rounded-xl border border-[#e2d3ce] bg-white shadow-lg"></iframe>
                </div>
            </x-ws.card>

            <p class="text-[10.5px] leading-relaxed text-muted">
                The preview shows your saved draft with a real guest token. Guests only ever see the published snapshot.
            </p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.__INVITATION_STUDIO__ = {
        draftUrl: @json(route('workspace.guests.studio.draft')),
        previewUrl: @json(route('workspace.guests.studio.preview')),
        assetsUrl: @json(route('workspace.guests.studio.assets')),
        blocksUrl: @json(route('workspace.guests.studio.blocks.store')),
        previewPartyUrl: @json($previewParty ? route('guest.invitation', $previewParty->invitation_token) : ''),
    };
</script>
@endpush
