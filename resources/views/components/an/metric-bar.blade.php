@props([
    'label' => '',
    'value' => '',
    'share' => '0',
    'hint' => null,
    'color' => 'brand',
])
{{-- Linha de ranking com barra proporcional — top eventos, páginas e origens.
     $label / $value / $share / $hint são expressões Alpine. --}}
@php
    $fill = [
        'brand' => 'bg-brand-500',
        'success' => 'bg-success-500',
        'warning' => 'bg-warning-500',
        'info' => 'bg-blue-light-500',
    ];
@endphp
<li>
    <div class="flex items-baseline justify-between gap-3 text-sm">
        <span class="truncate text-body" x-text="{{ $label }}"></span>
        <span class="shrink-0 font-medium text-heading" x-text="{{ $value }}"></span>
    </div>
    <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
        <div class="h-full rounded-full {{ $fill[$color] ?? $fill['brand'] }}"
            :style="`width: ${Math.max(2, Math.min(100, {{ $share }}))}%`"></div>
    </div>
    @if ($hint)
        <p class="mt-1 text-xs text-muted" x-text="{{ $hint }}"></p>
    @endif
</li>
