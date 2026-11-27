@php
    use App\Support\AnData;

    $plans = AnData::plans();
    $faqs = AnData::faqs();

    // Linhas do comparativo — cada uma sabe extrair seu valor do plano.
    $valueRows = ['events', 'seats', 'retention'];
    $alwaysRows = ['funnels', 'cohorts', 'export'];
    $flagRows = ['segments', 'alerts', 'schedule', 'sso', 'warehouse', 'sla'];
    $overage = ['essencial' => 2.2, 'crescimento' => 1.4, 'escala' => 0.9];
@endphp
<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8" x-data="{ annual: false }">
        <header class="mx-auto max-w-2xl text-center">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="pricing.eyebrow" x-text="$t('pricing.eyebrow')">Preços</p>
            <h1 class="mt-2 font-bold text-heading text-title-sm sm:text-title-md"
                data-i18n="pricing.title" x-text="$t('pricing.title')"></h1>
            <p class="mt-4 text-muted" data-i18n="pricing.subtitle" x-text="$t('pricing.subtitle')"></p>
        </header>

        <div class="mt-8 flex items-center justify-center gap-3">
            <span class="text-sm" :class="annual ? 'text-muted' : 'font-medium text-heading'"
                data-i18n="pricing.monthly" x-text="$t('pricing.monthly')">Mensal</span>
            <x-ui.switch-toggle checked="annual" onChange="annual = !annual" />
            <span class="text-sm" :class="annual ? 'font-medium text-heading' : 'text-muted'"
                data-i18n="pricing.annual" x-text="$t('pricing.annual')">Anual</span>
            <span class="rounded-full bg-success-50 px-2.5 py-1 text-xs font-medium text-success-600 dark:bg-success-500/15 dark:text-success-500"
                data-i18n="pricing.annualDiscount" x-text="$t('pricing.annualDiscount')">−20% no anual</span>
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-3">
            @foreach ($plans as $plan)
                <x-an.pricing-card :plan="$plan" annual="annual" />
            @endforeach
        </div>

        {{-- Comparativo --}}
        <section class="mt-16">
            <h2 class="text-xl font-bold text-heading" data-i18n="pricing.compare.title" x-text="$t('pricing.compare.title')"></h2>
            <p class="mt-2 text-sm text-muted" data-i18n="pricing.compare.subtitle" x-text="$t('pricing.compare.subtitle')"></p>

            <div class="mt-6 overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr class="border-b border-themed text-left">
                            <th class="py-3 pr-4 font-medium text-muted" data-i18n="pricing.compare.feature" x-text="$t('pricing.compare.feature')">Recurso</th>
                            @foreach ($plans as $plan)
                                <th class="px-4 py-3 text-center font-semibold text-heading">
                                    <span data-i18n="plans.{{ $plan['key'] }}.name" x-text="$t('plans.{{ $plan['key'] }}.name')"></span>
                                    <span class="mt-0.5 block text-xs font-normal text-muted"
                                        x-text="$currency(annual ? {{ (int) round($plan['monthly'] * 0.8) }} : {{ $plan['monthly'] }}) + $t('pricing.perMonth')"></span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[color:var(--tx-border)]">
                        @foreach ($valueRows as $row)
                            <tr>
                                <td class="py-3 pr-4 text-body" data-i18n="pricing.rows.{{ $row }}" x-text="$t('pricing.rows.{{ $row }}')"></td>
                                @foreach ($plans as $plan)
                                    <td class="px-4 py-3 text-center text-body">
                                        @if ($row === 'events')
                                            <span x-text="$compact({{ $plan['events'] }})"></span>
                                        @elseif ($row === 'seats')
                                            <span x-text="{{ $plan['seats'] === -1 ? "\$t('pricing.unlimited')" : '$number(' . $plan['seats'] . ')' }}"></span>
                                        @else
                                            <span x-text="$t('pricing.monthsValue', { months: {{ $plan['retentionMonths'] }} })"></span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach

                        @foreach ($alwaysRows as $row)
                            <tr>
                                <td class="py-3 pr-4 text-body" data-i18n="pricing.rows.{{ $row }}" x-text="$t('pricing.rows.{{ $row }}')"></td>
                                @foreach ($plans as $plan)
                                    <td class="px-4 py-3 text-center text-body">
                                        <x-icon name="check" :size="18" class="mx-auto text-success-500" />
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach

                        @foreach ($flagRows as $row)
                            <tr>
                                <td class="py-3 pr-4 text-body" data-i18n="pricing.rows.{{ $row }}" x-text="$t('pricing.rows.{{ $row }}')"></td>
                                @foreach ($plans as $plan)
                                    <td class="px-4 py-3 text-center text-body">
                                        @if (in_array($row, $plan['featureKeys'], true))
                                            <x-icon name="check" :size="18" class="mx-auto text-success-500" />
                                        @else
                                            <span class="text-gray-300 dark:text-gray-700">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach

                        <tr>
                            <td class="py-3 pr-4 text-body" data-i18n="pricing.rows.overage" x-text="$t('pricing.rows.overage')"></td>
                            @foreach ($plans as $plan)
                                <td class="px-4 py-3 text-center text-body"
                                    x-text="$t('pricing.overageValue', { price: $currency({{ $overage[$plan['key']] }}) })"></td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- FAQ --}}
        <section class="mt-16 grid gap-8 lg:grid-cols-3">
            <div>
                <h2 class="text-xl font-bold text-heading" data-i18n="pricing.faq.title" x-text="$t('pricing.faq.title')"></h2>
                <p class="mt-2 text-sm text-muted" data-i18n="pricing.faq.subtitle" x-text="$t('pricing.faq.subtitle')"></p>
            </div>
            <div class="lg:col-span-2">
                <x-an.faq-accordion :items="$faqs" />
            </div>
        </section>
    </div>
</x-layout.public>
