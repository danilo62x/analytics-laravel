@props([
    'value' => '0',
    'invert' => 'false',
    'size' => 'md',
])
{{-- Selo de variação usado nos KPIs e na tabela de eventos.
     $value / $invert são expressões Alpine avaliadas no escopo do pai. --}}
@php($dim = $size === 'sm' ? 'px-1.5 py-0.5 text-[11px]' : 'px-2 py-0.5 text-xs')
<span class="inline-flex items-center gap-1 rounded-full font-medium {{ $dim }}"
    :class="((({{ $invert }}) ? !(({{ $value }}) >= 0) : (({{ $value }}) >= 0)))
        ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'
        : 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'">
    <template x-if="({{ $value }}) >= 0">
        <x-icon name="arrow-up" :size="$size === 'sm' ? 10 : 12" :strokeWidth="2.5" />
    </template>
    <template x-if="({{ $value }}) < 0">
        <x-icon name="arrow-down" :size="$size === 'sm' ? 10 : 12" :strokeWidth="2.5" />
    </template>
    <span x-text="((({{ $value }}) >= 0) ? '+' : '') + $percent({{ $value }})"></span>
</span>
