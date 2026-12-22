{{--
    Admin modal dialog shell.

    A thin wrapper around the native HTML <dialog> element that reproduces the
    Admin console dialog styling (radius, shadow, backdrop, serif heading and
    compact type scale) so every Admin dialog looks identical.

    The component renders markup only. The calling page controls when the dialog
    opens and closes through the native dialog API:

        document.getElementById('applicationDecisionDialog').showModal();
        document.getElementById('applicationDecisionDialog').close();

    Usage:
        <x-admin.dialog
            id="applicationDecisionDialog"
            title="Approve application?"
            description="Optional supporting sentence."
            width="440">

            <x-slot:body>
                ... dialog content ...
            </x-slot:body>

            <x-slot:actions>
                <button type="button" data-dialog-close class="...">Cancel</button>
                <button type="button" class="...">Approve</button>
            </x-slot:actions>
        </x-admin.dialog>

    Props:
      id           required. Unique, valid HTML id. Also used to build the
                   aria-labelledby / aria-describedby targets.
      title        required. Rendered as the serif dialog heading.
      width        optional. Dialog width in pixels, clamped to 92vw on small
                   screens and to a 240px minimum. Defaults to 440.
      description  optional. Supporting sentence shown under the title and wired
                   to aria-describedby.

    Slots:
      body         dialog content.
      actions      button row, right aligned. The wrapper is omitted entirely
                   when the slot is empty.

    A dialog that needs one <form> around both the fields and the buttons can
    keep the <form id="..."> inside the body slot and give the action buttons a
    matching form="..." attribute (native HTML), so the component never has to
    own form semantics.

    Notes:
      - Width is applied as an inline style because Tailwind cannot generate an
        arbitrary width utility from a runtime value.
      - Long dialogs scroll internally instead of overflowing the viewport.
      - Esc closes the dialog natively; backdrop-click handling stays with the
        calling page, matching the existing Admin dialogs.
--}}
@props([
    'id',
    'title',
    'width' => 440,
    'description' => null,
])

@php
    $titleId = $id.'-title';
    $descriptionId = $id.'-description';
    $dialogWidth = max(240, (int) $width);
    $describedBy = $description ? $descriptionId : $attributes->get('aria-describedby');
@endphp

<dialog
    id="{{ $id }}"
    aria-labelledby="{{ $titleId }}"
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->except(['aria-describedby'])->class([
        'm-auto max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-0 text-ink shadow-[0_24px_60px_rgba(92,19,46,.30)] backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]',
    ])->merge(['style' => 'width:min(92vw,'.$dialogWidth.'px)']) }}
>
    <div class="p-5 sm:p-6">
        <h2 id="{{ $titleId }}" class="font-serif text-[20px] font-semibold text-wine-dark">{{ $title }}</h2>

        @if ($description)
            <p id="{{ $descriptionId }}" class="mt-1.5 text-[12px] leading-relaxed text-muted">{{ $description }}</p>
        @endif

        @if (isset($body) && $body->isNotEmpty())
            <div class="{{ $description ? 'mt-3' : 'mt-2' }} text-[12px] leading-relaxed text-muted">
                {{ $body }}
            </div>
        @endif

        @if (isset($actions) && $actions->isNotEmpty())
            <div class="mt-5 flex flex-wrap items-center justify-end gap-2.5">
                {{ $actions }}
            </div>
        @endif
    </div>
</dialog>
