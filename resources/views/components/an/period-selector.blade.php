@props(['size' => 'md'])
{{-- Seletor de janela (7 / 30 / 90 dias) usado em todas as telas de exploração. --}}
@php
    $dim = $size === 'sm' ? 'h-8 px-2.5 text-xs' : 'h-9 px-3 text-sm';
    $periods = \App\Support\AnData::PERIODS;
@endphp
<div class="inline-flex rounded-lg border border-themed p-0.5" role="group" :aria-label="$t('explore.period')" x-data>
    @foreach ($periods as $p)
        <button type="button" @click="$store.explore.setPeriod('{{ $p }}')"
            :aria-pressed="$store.explore.period === '{{ $p }}'"
            class="{{ $dim }} rounded-md font-medium transition"
            :class="$store.explore.period === '{{ $p }}' ? 'bg-brand-500 text-white' : 'text-muted hover:text-heading'"
            data-i18n="explore.periods.{{ $p }}" x-text="$t('explore.periods.{{ $p }}')">{{ $p === '7d' ? '7 dias' : ($p === '30d' ? '30 dias' : '90 dias') }}</button>
    @endforeach
</div>
