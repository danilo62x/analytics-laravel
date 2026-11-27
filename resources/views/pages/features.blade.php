@php
    use App\Support\AnData;

    $features = AnData::features();
@endphp
<x-layout.public :pageTitle="$pageTitle ?? null">
    @push('head')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js"></script>
    @endpush

    <div x-data="featuresPage()">
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <header class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                    data-i18n="features.eyebrow" x-text="$t('features.eyebrow')">Recursos</p>
                <h1 class="mt-2 font-bold text-heading text-title-sm sm:text-title-md"
                    data-i18n="features.title" x-text="$t('features.title')"></h1>
                <p class="mt-4 text-muted" data-i18n="features.subtitle" x-text="$t('features.subtitle')"></p>
            </header>

            <div class="mt-8 flex flex-wrap gap-3 text-sm">
                @foreach ($features as $feature)
                    <a href="#{{ $feature['key'] }}"
                        class="inline-flex items-center gap-2 rounded-full border border-themed px-4 py-2 text-body transition hover:border-brand-300 hover:text-brand-600">
                        <x-icon name="{{ $feature['icon'] }}" :size="16" />
                        <span data-i18n="features.{{ $feature['key'] }}.title" x-text="$t('features.{{ $feature['key'] }}.title')"></span>
                    </a>
                @endforeach
            </div>
        </section>

        @foreach ($features as $index => $feature)
            <section id="{{ $feature['key'] }}" class="{{ $index % 2 === 1 ? 'border-y border-themed bg-gray-50 dark:bg-gray-900/40' : '' }}">
                <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8">
                    <div class="{{ $index % 2 === 1 ? 'lg:order-2' : '' }}">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                            <x-icon name="{{ $feature['icon'] }}" :size="24" />
                        </span>
                        <h2 class="mt-4 text-xl font-bold text-heading sm:text-2xl"
                            data-i18n="features.{{ $feature['key'] }}.title" x-text="$t('features.{{ $feature['key'] }}.title')"></h2>
                        <p class="mt-3 text-muted" data-i18n="features.{{ $feature['key'] }}.long" x-text="$t('features.{{ $feature['key'] }}.long')"></p>
                        <ul class="mt-5 space-y-2.5">
                            @for ($i = 0; $i < $feature['bullets']; $i++)
                                <li class="flex items-start gap-2 text-sm text-body">
                                    <x-icon name="check-circle" :size="18" class="mt-0.5 shrink-0 text-success-500" />
                                    <span data-i18n="features.{{ $feature['key'] }}.bullets.{{ $i }}"
                                        x-text="$t('features.{{ $feature['key'] }}.bullets.{{ $i }}')"></span>
                                </li>
                            @endfor
                        </ul>
                        @if ($feature['key'] === 'funnels')
                            <p class="mt-5 rounded-xl border border-themed px-4 py-3 text-sm text-muted" x-text="callout"></p>
                        @endif
                    </div>

                    <div class="surface-card rounded-2xl border p-5 shadow-theme-md">
                        <p class="mb-4 text-xs uppercase tracking-wider text-muted"
                            data-i18n="features.previewLabel" x-text="$t('features.previewLabel')">Amostra do produto</p>

                        @switch($feature['key'])
                            @case('funnels')
                                <x-an.funnel-chart steps="funnel" height="260" />
                                @break

                            @case('cohorts')
                                <x-an.cohort-matrix rows="recentCohorts" />
                                @break

                            @case('retention')
                                <ul class="space-y-3">
                                    <template x-for="(value, week) in curve" :key="week">
                                        <li>
                                            <div class="flex justify-between text-sm">
                                                <span class="text-body" x-text="$t('cohorts.table.week', { n: week })"></span>
                                                <span class="font-medium text-heading" x-text="$percent(value, 0)"></span>
                                            </div>
                                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                                <div class="h-full rounded-full bg-brand-500" :style="`width: ${value}%`"></div>
                                            </div>
                                        </li>
                                    </template>
                                </ul>
                                @break

                            @case('segments')
                                <ul class="space-y-3">
                                    <template x-for="segment in previewSegments" :key="segment.id">
                                        <li class="flex items-center justify-between gap-3 rounded-xl border border-themed px-4 py-3">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-heading" x-text="segment.name"></p>
                                                <p class="truncate text-xs text-muted" x-text="conditionsLabel(segment)"></p>
                                            </div>
                                            <span class="shrink-0 text-sm font-semibold text-brand-600 dark:text-brand-400"
                                                x-text="$number(segment.estimatedUsers)"></span>
                                        </li>
                                    </template>
                                </ul>
                                @break

                            @case('alerts')
                                <ul class="space-y-3">
                                    <template x-for="event in highlights" :key="event.id">
                                        <li class="flex items-center justify-between gap-4 rounded-xl border border-themed px-4 py-3">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-heading" x-text="event.label"></p>
                                                <code class="text-xs text-muted" x-text="event.name"></code>
                                            </div>
                                            <x-an.sparkline points="event.sparkline" />
                                        </li>
                                    </template>
                                </ul>
                                @break
                        @endswitch
                    </div>
                </div>
            </section>
        @endforeach

        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="surface-card flex flex-col items-start justify-between gap-6 rounded-3xl border p-8 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-bold text-heading" data-i18n="features.cta.title" x-text="$t('features.cta.title')"></h2>
                    <p class="mt-2 text-sm text-muted" data-i18n="features.cta.subtitle" x-text="$t('features.cta.subtitle')"></p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('register') }}"
                        class="inline-flex h-11 items-center gap-2 rounded-xl bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                        <span data-i18n="features.cta.primary" x-text="$t('features.cta.primary')">Criar conta</span>
                        <x-icon name="arrow-right" :size="16" />
                    </a>
                    <a href="{{ route('pricing') }}"
                        class="inline-flex h-11 items-center rounded-xl border border-themed px-5 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                        data-i18n="features.cta.secondary" x-text="$t('features.cta.secondary')">Ver planos</a>
                </div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            function featuresPage() {
                return {
                    // Cada bloco ganha uma amostra real do produto ao lado do texto.
                    get funnel() {
                        return window.anHelpers.buildFunnel(window.AN.events, window.AN.defaultFunnel);
                    },
                    get curve() {
                        return window.anHelpers.retentionCurve(window.AN.cohorts);
                    },
                    get recentCohorts() {
                        return window.AN.cohorts.slice(-5);
                    },
                    get previewSegments() {
                        return window.AN.segments.slice(0, 4);
                    },
                    get highlights() {
                        return window.anHelpers.topEvents(window.AN.events, 4);
                    },
                    get callout() {
                        const funnel = this.funnel;
                        return this.$t('features.funnels.callout', {
                            rate: this.$percent(window.anHelpers.funnelConversion(funnel)),
                            steps: funnel.length,
                        });
                    },
                    conditionsLabel(segment) {
                        return segment.conditions
                            .map((c) => `${this.$t('segmentProperties.' + c.property)} ${this.$t('operators.' + c.operator)} ${c.value}`)
                            .join(' · ');
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
