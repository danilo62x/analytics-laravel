@php
    use App\Support\AnData;

    $curve = AnData::retentionCurve(AnData::cohorts());
    $stats = [
        ['expr' => '$number(' . AnData::activeUsers('30d') . ')', 'key' => 'home.stats.users'],
        ['expr' => '$compact(' . AnData::sessionsTotal('30d') . ')', 'key' => 'home.stats.sessions'],
        ['expr' => '$percent(' . AnData::conversionRate('30d') . ')', 'key' => 'home.stats.conversion'],
        ['expr' => '$percent(' . ($curve[1] ?? 0) . ', 0)', 'key' => 'home.stats.retention'],
    ];
    $plans = AnData::plans();
    $features = AnData::features();
    $testimonials = AnData::testimonials();
@endphp
<x-layout.public :pageTitle="$pageTitle ?? null">
    @push('head')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js"></script>
    @endpush

    {{-- Hero --}}
    <section class="relative overflow-hidden" x-data>
        <div class="pointer-events-none absolute inset-x-0 -top-40 h-96 bg-brand-500/10 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:items-center lg:py-24 lg:px-8">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-themed px-3 py-1 text-xs font-medium text-muted">
                    <span class="h-1.5 w-1.5 rounded-full bg-success-500"></span>
                    <span data-i18n="home.hero.badge" x-text="$t('home.hero.badge')">Ingestão em tempo real, sem amostragem</span>
                </span>
                <h1 class="mt-5 font-bold text-heading text-title-sm sm:text-title-md lg:text-title-lg"
                    data-i18n="home.hero.title" x-text="$t('home.hero.title')">Pare de discutir opinião. Olhe o funil.</h1>
                <p class="mt-5 max-w-xl text-base text-muted sm:text-lg"
                    data-i18n="home.hero.subtitle" x-text="$t('home.hero.subtitle')"></p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}"
                        class="inline-flex h-12 items-center gap-2 rounded-xl bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600">
                        <span data-i18n="home.hero.cta" x-text="$t('home.hero.cta')">Começar de graça</span>
                        <x-icon name="arrow-right" :size="18" />
                    </a>
                    <a href="{{ route('features') }}"
                        class="inline-flex h-12 items-center gap-2 rounded-xl border border-themed px-6 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                        data-i18n="home.hero.secondary" x-text="$t('home.hero.secondary')">Ver os recursos</a>
                </div>
                <p class="mt-4 text-xs text-muted" data-i18n="home.hero.note" x-text="$t('home.hero.note')"></p>
            </div>

            {{-- Gráfico de demonstração: a janela de 30 dias avança sozinha sobre a
                 série real do mock, então o hero "respira" sem inventar número. --}}
            <div class="surface-card rounded-2xl border p-5 shadow-theme-xl" x-data="heroChart()">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs text-muted" data-i18n="home.demo.label" x-text="$t('home.demo.label')">Média de usuários ativos por dia</p>
                        <p class="text-2xl font-bold text-heading" x-text="$number(average)"></p>
                    </div>
                    <x-an.trend-pill value="delta" />
                </div>

                <div x-ref="canvas" class="mt-2"></div>

                <div class="mt-2 grid grid-cols-3 gap-3 border-t border-themed pt-4 text-center">
                    <div>
                        <p class="text-xs text-muted" data-i18n="home.demo.window" x-text="$t('home.demo.window')">Janela</p>
                        <p class="text-sm font-semibold text-heading" data-i18n="explore.periods.30d" x-text="$t('explore.periods.30d')">30 dias</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted" data-i18n="home.demo.peak" x-text="$t('home.demo.peak')">Pico do período</p>
                        <p class="text-sm font-semibold text-heading" x-text="$number(peak)"></p>
                    </div>
                    <div>
                        <p class="text-xs text-muted" data-i18n="home.demo.signupsTotal" x-text="$t('home.demo.signupsTotal')">Cadastros</p>
                        <p class="text-sm font-semibold text-heading" x-text="$number(signupsSum)"></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Números da própria base de demonstração --}}
    <section class="border-y border-themed surface-card" x-data>
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-4 py-10 sm:px-6 lg:grid-cols-4 lg:px-8">
            @foreach ($stats as $s)
                <div>
                    <p class="font-bold text-brand-500 text-title-sm" x-text="{{ $s['expr'] }}"></p>
                    <p class="mt-1 text-sm text-muted" data-i18n="{{ $s['key'] }}" x-text="$t('{{ $s['key'] }}')"></p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Recursos --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20 lg:px-8" x-data>
        <div class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="home.features.eyebrow" x-text="$t('home.features.eyebrow')"></p>
            <h2 class="mt-2 font-bold text-heading text-title-sm" data-i18n="home.features.title" x-text="$t('home.features.title')"></h2>
            <p class="mt-3 text-muted" data-i18n="home.features.subtitle" x-text="$t('home.features.subtitle')"></p>
        </div>
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (array_slice($features, 0, 4) as $feature)
                <x-an.feature-card :feature="$feature" :compact="true" />
            @endforeach
        </div>
        <div class="mt-8">
            <a href="{{ route('features') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 dark:text-brand-400">
                <span data-i18n="home.features.all" x-text="$t('home.features.all')">Ver todos os recursos</span>
                <x-icon name="arrow-right" :size="16" />
            </a>
        </div>
    </section>

    {{-- Prova social --}}
    <section class="border-y border-themed bg-gray-50 dark:bg-gray-900/40" x-data>
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20 lg:px-8">
            <h2 class="font-bold text-heading text-title-sm" data-i18n="home.social.title" x-text="$t('home.social.title')"></h2>
            <p class="mt-3 max-w-2xl text-muted" data-i18n="home.social.subtitle" x-text="$t('home.social.subtitle')"></p>
            <div class="mt-10 grid gap-6 lg:grid-cols-3">
                @foreach ($testimonials as $item)
                    <figure class="surface-card flex h-full flex-col rounded-2xl border p-6 shadow-theme-sm">
                        <div class="flex gap-1 text-warning-500">
                            @for ($i = 0; $i < 5; $i++)
                                <x-icon name="star" :size="16" />
                            @endfor
                        </div>
                        <blockquote class="mt-4 flex-1 text-sm text-body"
                            x-text="'“' + $t('home.social.{{ $item['key'] }}.quote') + '”'"></blockquote>
                        <figcaption class="mt-5 flex items-center gap-3 border-t border-themed pt-4">
                            <x-ui.avatar :src="$item['avatar']" :name="$item['name']" size="sm" />
                            <div>
                                <p class="text-sm font-medium text-heading">{{ $item['name'] }}</p>
                                <p class="text-xs text-muted" data-i18n="home.social.{{ $item['key'] }}.role"
                                    x-text="$t('home.social.{{ $item['key'] }}.role')"></p>
                            </div>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Planos resumidos --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20 lg:px-8" x-data>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                    data-i18n="home.plans.eyebrow" x-text="$t('home.plans.eyebrow')"></p>
                <h2 class="mt-2 font-bold text-heading text-title-sm" data-i18n="home.plans.title" x-text="$t('home.plans.title')"></h2>
            </div>
            <a href="{{ route('pricing') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 dark:text-brand-400">
                <span data-i18n="home.plans.compare" x-text="$t('home.plans.compare')">Comparar planos</span>
                <x-icon name="arrow-right" :size="16" />
            </a>
        </div>
        <div class="mt-10 grid gap-6 lg:grid-cols-3">
            @foreach ($plans as $plan)
                <x-an.pricing-card :plan="$plan" />
            @endforeach
        </div>
    </section>

    {{-- CTA --}}
    <section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8" x-data>
        <div class="overflow-hidden rounded-3xl bg-brand-500 px-6 py-14 text-center sm:px-12">
            <h2 class="mx-auto max-w-2xl font-bold text-white text-title-sm" data-i18n="home.cta.title" x-text="$t('home.cta.title')"></h2>
            <p class="mx-auto mt-3 max-w-xl text-brand-100" data-i18n="home.cta.subtitle" x-text="$t('home.cta.subtitle')"></p>
            <a href="{{ route('register') }}"
                class="mt-8 inline-flex h-12 items-center gap-2 rounded-xl bg-white px-6 text-sm font-semibold text-brand-600 transition hover:bg-brand-25">
                <span data-i18n="home.cta.button" x-text="$t('home.cta.button')">Criar conta grátis</span>
                <x-icon name="arrow-right" :size="18" />
            </a>
        </div>
    </section>

    @push('scripts')
        <script>
            function heroChart() {
                const WINDOW = 30;
                const TICK_MS = 2200;
                return {
                    chart: null,
                    timer: null,
                    offset: 0,

                    get dauAll() {
                        return (window.AN && window.AN.dauSeries) || [];
                    },
                    get signupsAll() {
                        return (window.AN && window.AN.signupsSeries) || [];
                    },
                    get slice() {
                        return this.dauAll.slice(this.offset, this.offset + WINDOW);
                    },
                    get signups() {
                        return this.signupsAll.slice(this.offset, this.offset + WINDOW);
                    },
                    get average() {
                        const s = this.slice;
                        if (!s.length) return 0;
                        return Math.round(s.reduce((acc, p) => acc + p.value, 0) / s.length);
                    },
                    get peak() {
                        const s = this.slice;
                        return s.length ? Math.max(...s.map((p) => p.value)) : 0;
                    },
                    get signupsSum() {
                        return this.signups.reduce((acc, p) => acc + p.value, 0);
                    },
                    // Média da última semana contra a primeira: comparar dois dias
                    // soltos pegaria só o efeito de fim de semana.
                    get delta() {
                        const s = this.slice;
                        if (s.length < 8) return 0;
                        const week = (points) => points.reduce((acc, p) => acc + p.value, 0) / points.length;
                        const opening = week(s.slice(0, 7)) || 1;
                        return ((week(s.slice(-7)) - opening) / opening) * 100;
                    },

                    options() {
                        const base = window.anChartBase(this.$store.ui.darkMode);
                        const slice = this.slice;
                        return {
                            ...base,
                            chart: { ...base.chart, type: 'area', height: 230 },
                            colors: ['#465fff', '#12b76a'],
                            fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.02 } },
                            xaxis: {
                                categories: slice.map((p) => p.date.slice(5)),
                                labels: { rotate: 0, hideOverlappingLabels: true },
                                tickAmount: 6,
                            },
                            yaxis: { labels: { formatter: (v) => window.anHelpers.formatCompact(v) } },
                            legend: { ...base.legend, show: true, position: 'top', horizontalAlign: 'left' },
                            series: [
                                { name: this.$t('home.demo.dau'), data: slice.map((p) => p.value) },
                                { name: this.$t('home.demo.signups'), data: this.signups.map((p) => p.value * 12) },
                            ],
                        };
                    },
                    rebuild() {
                        if (this.chart) this.chart.destroy();
                        this.chart = new ApexCharts(this.$refs.canvas, this.options());
                        this.chart.render();
                    },
                    init() {
                        this.offset = Math.max(0, this.dauAll.length - WINDOW);
                        this.rebuild();
                        this.timer = setInterval(() => {
                            const next = this.offset + 1;
                            this.offset = next + WINDOW > this.dauAll.length ? 0 : next;
                        }, TICK_MS);
                        this.$watch('offset', () => {
                            if (!this.chart) return;
                            const slice = this.slice;
                            this.chart.updateOptions({ xaxis: { categories: slice.map((p) => p.date.slice(5)) } }, false, false);
                            this.chart.updateSeries([
                                { name: this.$t('home.demo.dau'), data: slice.map((p) => p.value) },
                                { name: this.$t('home.demo.signups'), data: this.signups.map((p) => p.value * 12) },
                            ]);
                        });
                        this.$watch('$store.ui.darkMode', () => this.rebuild());
                        this.$watch('$store.ui.lang', () => this.rebuild());
                    },
                    destroy() {
                        if (this.timer) clearInterval(this.timer);
                        if (this.chart) this.chart.destroy();
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
