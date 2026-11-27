@props([
    'titleKey' => '',
    'titleFallback' => '',
    'value' => '',
    'icon' => 'activity',
    'accent' => 'brand',
    'hint' => null,
    'hintKey' => null,
    'hintFallback' => '',
    'delta' => null,
])
{{-- $value / $hint / $delta são expressões Alpine avaliadas no escopo do pai. --}}
@php
    $bg = [
        'brand' => 'bg-brand-50 dark:bg-brand-500/15',
        'success' => 'bg-success-50 dark:bg-success-500/15',
        'warning' => 'bg-warning-50 dark:bg-warning-500/15',
        'error' => 'bg-error-50 dark:bg-error-500/15',
        'info' => 'bg-blue-light-50 dark:bg-blue-light-500/15',
    ];
    $fg = [
        'brand' => 'text-brand-500',
        'success' => 'text-success-600',
        'warning' => 'text-warning-600',
        'error' => 'text-error-500',
        'info' => 'text-blue-light-500',
    ];
@endphp
<div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
    <div class="flex items-start justify-between gap-3">
        <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $bg[$accent] ?? $bg['brand'] }}">
            <x-icon name="{{ $icon }}" :size="20" class="{{ $fg[$accent] ?? $fg['brand'] }}" />
        </span>
        @if ($delta !== null)
            <x-an.trend-pill :value="$delta" />
        @endif
    </div>
    <p class="mt-4 text-sm text-muted" data-i18n="{{ $titleKey }}" x-text="$t('{{ $titleKey }}')">{{ $titleFallback }}</p>
    <p class="mt-1 text-2xl font-bold text-heading" x-text="{{ $value }}"></p>
    @if ($hint)
        <p class="mt-1 text-xs text-muted" x-text="{{ $hint }}"></p>
    @elseif ($hintKey)
        <p class="mt-1 text-xs text-muted" data-i18n="{{ $hintKey }}" x-text="$t('{{ $hintKey }}')">{{ $hintFallback }}</p>
    @endif
</div>
