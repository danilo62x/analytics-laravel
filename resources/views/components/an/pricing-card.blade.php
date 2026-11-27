@props([
    'plan' => [],
    'annual' => 'false',
])
{{-- $plan vem de App\Support\AnData::plans(); $annual é uma expressão Alpine.
     A cobrança anual aplica 20% de desconto sobre o mensal. --}}
@php
    $monthly = $plan['monthly'];
    $yearly = (int) round($monthly * 0.8);
@endphp
<article
    class="surface-card relative flex h-full flex-col rounded-2xl border p-6 shadow-theme-sm {{ $plan['featured'] ? 'ring-2 ring-brand-500' : '' }}"
    x-data>
    @if ($plan['featured'])
        <span class="absolute -top-3 left-6 rounded-full bg-brand-500 px-3 py-1 text-xs font-semibold text-white"
            data-i18n="pricing.mostPopular" x-text="$t('pricing.mostPopular')">Mais escolhido</span>
    @endif

    <h3 class="text-lg font-semibold text-heading" data-i18n="plans.{{ $plan['key'] }}.name" x-text="$t('plans.{{ $plan['key'] }}.name')"></h3>
    <p class="mt-1 text-sm text-muted" data-i18n="plans.{{ $plan['key'] }}.desc" x-text="$t('plans.{{ $plan['key'] }}.desc')"></p>

    <p class="mt-5 flex items-baseline gap-1">
        <span class="text-3xl font-bold text-heading" x-text="$currency(({{ $annual }}) ? {{ $yearly }} : {{ $monthly }})"></span>
        <span class="text-sm text-muted" data-i18n="pricing.perMonth" x-text="$t('pricing.perMonth')">/mês</span>
    </p>
    <p class="mt-1 text-xs text-muted" x-text="$t('pricing.includedEvents', { events: $compact({{ $plan['events'] }}) })"></p>

    <ul class="mt-6 flex-1 space-y-2.5">
        @foreach ($plan['featureKeys'] as $key)
            <li class="flex items-start gap-2 text-sm text-body">
                <x-icon name="check" :size="16" class="mt-0.5 shrink-0 text-success-500" />
                <span x-text="$t('pricing.features.{{ $key }}', {
                    events: $compact({{ $plan['events'] }}),
                    seats: {{ $plan['seats'] === -1 ? "\$t('pricing.unlimited')" : $plan['seats'] }},
                    months: {{ $plan['retentionMonths'] }},
                })"></span>
            </li>
        @endforeach
    </ul>

    <a href="{{ route('register') }}"
        class="mt-6 flex h-11 items-center justify-center rounded-xl text-sm font-medium transition {{ $plan['featured'] ? 'bg-brand-500 text-white hover:bg-brand-600' : 'border border-themed text-body hover:bg-gray-50 dark:hover:bg-gray-800' }}"
        data-i18n="pricing.cta" x-text="$t('pricing.cta')">Começar agora</a>
</article>
