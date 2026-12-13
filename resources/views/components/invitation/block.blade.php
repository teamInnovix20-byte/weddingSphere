@props(['settings' => []])

@php
    $padding = [
        'none' => '',
        'sm' => 'py-4',
        'md' => 'py-8 sm:py-10',
        'lg' => 'py-12 sm:py-16',
    ][$settings['padding'] ?? 'md'] ?? 'py-8';

    $background = [
        'none' => '',
        'soft' => 'bg-[var(--inv-soft)]',
        'theme' => 'bg-[var(--inv-accent)] text-white',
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
