@php
    $heights = ['sm' => 'h-4', 'md' => 'h-10', 'lg' => 'h-20'];
    $height = $heights[$props['height'] ?? 'md'] ?? $heights['md'];
@endphp

<div class="{{ $height }}" aria-hidden="true"></div>
