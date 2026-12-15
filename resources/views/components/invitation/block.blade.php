@props(['settings' => []])

@php
    $padding = [
        'none' => '',
        'sm' => 'py-4',
        'md' => 'py-8 sm:py-10',
        'lg' => 'py-12 sm:py-16',
    ][$settings['padding'] ?? 'md'] ?? 'py-8';

    // Large surfaces only ever get a tint of the accent. Solid accent is
    // reserved for small elements (buttons, chips) whose text is white, so a
    // block's own accent-coloured content always stays legible on top of it.
    $background = [
        'none' => '',
        'soft' => 'bg-[var(--inv-soft)]',
        'theme' => 'bg-[var(--inv-accent-soft)] border-y border-[var(--inv-accent-line)]',
    ][$settings['background'] ?? 'none'] ?? '';

    $width = ($settings['width'] ?? 'contained') === 'full'
        ? 'w-full'
        : 'mx-auto w-[min(920px,100%-40px)]';

    $align = [
        'left' => 'text-left',
        'center' => 'text-center',
        'right' => 'text-right',
    ][$settings['align'] ?? 'center'] ?? 'text-center';
@endphp

<section class="relative {{ $background }} {{ $padding }}">
    <div class="{{ $width }} {{ $align }}">
        {{ $slot }}
    </div>
</section>
