<x-layout.app :pageTitle="$pageTitle ?? null">
    @push('head')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js"></script>
    @endpush

    <div x-data="overviewPage()">
        <x-app.page-header title="overview.title" titleFallback="Visão geral"
            subtitle="overview.subtitle" subtitleFallback="O estado do produto na janela escolhida, com a mesma base que alimenta o funil e as coortes.">
            <x-slot:action>
                <div class="flex flex-wrap items-center gap-2">
                    <x-an.period-selector />
                    <a href="{{ route('app.reports') }}"
                        class="inline-flex h-9 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                        <x-icon name="download" :size="16" />
                        <span data-i18n="overview.export" x-text="$t('overview.export')">Exportar</span>
                    </a>
                </div>
            </x-slot:action>
        </x-app.page-header>

        {{-- Segmento aplicado --}}
        <div x-show="segment" x-cloak
            class="mb-5 flex flex-wrap items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm dark:border-brand-500/30 dark:bg-brand-500/10">
            <x-icon name="filter" :size="16" class="text-brand-500" />
            <span class="text-body" x-text="segment ? $t('overview.segmentApplied', { name: segment.name, users: $number(segment.estimatedUsers) }) : ''"></span>
            <a href="{{ route('app.segments') }}" class="ml-auto text-xs font-medium text-brand-600 dark:text-brand-400"
                data-i18n="overview.manageSegments" x-text="$t('overview.manageSegments')">Gerenciar segmentos</a>
        </div>

        {{-- KPIs --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-an.kpi-card titleKey="overview.kpi.users" titleFallback="Usuários ativos"
                value="$number(users)" icon="users" accent="brand"
                hint="$t('overview.kpi.usersHint', { value: avgSessions })" delta="deltaUsers" />
            <x-an.kpi-card titleKey="overview.kpi.sessions" titleFallback="Sessões"
                value="$volume(sessions)" icon="activity" accent="info"
                hint="$t('overview.kpi.sessionsHint', { value: $number(sessions) })" delta="deltaSessions" />
            <x-an.kpi-card titleKey="overview.kpi.conversion" titleFallback="Conversão"
                value="$percent(conversion)" icon="trending-up" accent="success"
                hint="$t('overview.kpi.conversionHint', { upgrades: $number(upgrades), signups: $number(signups) })" delta="deltaSignups" />
            <x-an.kpi-card titleKey="overview.kpi.revenue" titleFallback="Receita nova"
                value="$currency(revenue)" icon="dollar" accent="warning"
                hint="$t('overview.kpi.revenueHint', { ticket: $currency(ticket) })" delta="deltaRevenue" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <x-an.chart-card class="xl:col-span-2" titleKey="overview.charts.series" titleFallback="Série temporal"
                subtitle="$t('overview.charts.seriesHint', { days: dau.length })">
                <div x-ref="seriesChart"></div>
            </x-an.chart-card>

            <x-an.chart-card titleKey="overview.charts.sources" titleFallback="Origem do tráfego"
                subtitleKey="overview.charts.sourcesHint" subtitleFallback="Participação nas sessões do período">
                <div x-ref="sourcesChart"></div>
                <ul class="mt-4 space-y-1.5 text-xs">
                    <template x-for="source in sources" :key="source.source">
                        <li class="flex items-center justify-between gap-2">
                            <span class="truncate text-muted" x-text="source.source"></span>
                            <span class="shrink-0 font-medium text-heading" x-text="$number(source.sessions)"></span>
                        </li>
                    </template>
                </ul>
            </x-an.chart-card>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            <x-an.chart-card titleKey="overview.charts.topEvents" titleFallback="Eventos com maior volume"
                subtitleKey="overview.charts.topEventsHint" subtitleFallback="Disparos na janela, por evento">
                <x-slot:action>
                    <a href="{{ route('app.events') }}" class="text-xs font-medium text-brand-600 dark:text-brand-400"
                        data-i18n="common.viewAll" x-text="$t('common.viewAll')">Ver tudo</a>
                </x-slot:action>
                <div x-ref="eventsChart"></div>
                <ul class="mt-5 space-y-4">
                    <template x-for="event in ranking.slice(0, 4)" :key="event.id">
                        <x-an.metric-bar label="event.label" value="$volume(event.volume)"
                            share="(event.volume / maxEventVolume) * 100"
                            hint="$t('events.uniqueUsersShort', { value: $number(event.uniqueUsers) })" />
                    </template>
                </ul>
            </x-an.chart-card>

            <x-an.chart-card titleKey="overview.charts.topPages" titleFallback="Páginas mais vistas"
                subtitleKey="overview.charts.topPagesHint" subtitleFallback="Visualizações, usuários únicos e tempo médio">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[420px] text-sm">
                        <thead>
                            <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                                <th class="py-2 pr-4 font-medium" data-i18n="overview.pages.path" x-text="$t('overview.pages.path')">Caminho</th>
                                <th class="py-2 pr-4 text-right font-medium" data-i18n="overview.pages.views" x-text="$t('overview.pages.views')">Visualizações</th>
                                <th class="py-2 pr-4 text-right font-medium" data-i18n="overview.pages.uniques" x-text="$t('overview.pages.uniques')">Únicos</th>
                                <th class="py-2 text-right font-medium" data-i18n="overview.pages.time" x-text="$t('overview.pages.time')">Tempo médio</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[color:var(--tx-border)]">
                            <template x-for="page in pages" :key="page.path">
                                <tr>
                                    <td class="py-2.5 pr-4">
                                        <code class="text-xs text-body" x-text="page.path"></code>
                                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                            <div class="h-full rounded-full bg-brand-500" :style="`width: ${(page.views / maxPageViews) * 100}%`"></div>
                                        </div>
                                    </td>
                                    <td class="py-2.5 pr-4 text-right font-medium text-heading" x-text="$volume(page.views)"></td>
                                    <td class="py-2.5 pr-4 text-right text-muted" x-text="$volume(page.uniques)"></td>
                                    <td class="py-2.5 text-right text-muted" x-text="$anH('formatSeconds', page.avgSeconds)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </x-an.chart-card>
        </div>
    </div>

    @push('scripts')
        <script>
            function overviewPage() {
                return {
                    seriesChart: null,
                    sourcesChart: null,
                    eventsChart: null,

                    get period() {
                        return this.$store.explore.period;
                    },
                    get segment() {
                        const id = this.$store.explore.appliedSegment;
                        return id ? window.anHelpers.segmentById(this.$store.an.segments, id) ?? null : null;
                    },
                    get users() {
                        return window.anHelpers.activeUsers(this.period);
                    },
                    get sessions() {
                        return window.anHelpers.sessionsTotal(this.period);
                    },
                    get signups() {
                        return window.anHelpers.signupsTotal(this.period);
                    },
                    get upgrades() {
                        return window.anHelpers.upgradesTotal(this.period);
                    },
                    get revenue() {
                        return window.anHelpers.revenueTotal(this.period);
                    },
                    get conversion() {
                        return window.anHelpers.conversionRate(this.period);
                    },
                    get avgSessions() {
                        return window.anHelpers.avgSessionsPerUser(this.period);
                    },
                    get ticket() {
                        return Math.round(this.revenue / Math.max(1, this.upgrades));
                    },
                    get deltaUsers() {
                        return window.anHelpers.deltaOf(window.AN.dauSeries, this.period);
                    },
                    get deltaSessions() {
                        return window.anHelpers.deltaOf(window.AN.sessionsSeries, this.period);
                    },
                    get deltaSignups() {
                        return window.anHelpers.deltaOf(window.AN.signupsSeries, this.period);
                    },
                    get deltaRevenue() {
                        return window.anHelpers.deltaOf(window.AN.revenueSeries, this.period);
                    },
                    get dau() {
                        return window.anHelpers.dauSeries(this.period);
                    },
                    get revenueLine() {
                        return window.anHelpers.revenueSeries(this.period);
                    },
                    get pages() {
                        return window.anHelpers.topPages(this.period);
                    },
                    get sources() {
                        return window.anHelpers.trafficSources(this.period);
                    },
                    get ranking() {
                        return window.anHelpers.topEvents(this.$store.an.events, 6);
                    },
                    get maxEventVolume() {
                        return Math.max(1, ...this.ranking.map((e) => e.volume));
                    },
                    get maxPageViews() {
                        return Math.max(1, ...this.pages.map((p) => p.views));
                    },

                    seriesOptions() {
                        const base = window.anChartBase(this.$store.ui.darkMode);
                        const dau = this.dau;
                        return {
                            ...base,
                            chart: { ...base.chart, type: 'area', height: 320 },
                            colors: ['#465fff', '#12b76a'],
                            fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.03 } },
                            // Categorias já formatadas: o Apex chama o formatter também
                            // com valores fora da série, e o Intl quebraria com data inválida.
                            xaxis: {
                                categories: dau.map((p) => window.anHelpers.formatDayMonth(p.date)),
                                type: 'category',
                                tickAmount: 8,
                                labels: { rotate: 0, hideOverlappingLabels: true },
                            },
                            // Receita anda em outra ordem de grandeza: eixo próprio à direita.
                            yaxis: [
                                { labels: { formatter: (v) => window.anHelpers.formatCompact(v) } },
                                { opposite: true, labels: { formatter: (v) => window.anHelpers.formatCompact(v) } },
                            ],
                            legend: { ...base.legend, show: true, position: 'top', horizontalAlign: 'left' },
                            series: [
                                { name: this.$t('overview.charts.dau'), data: dau.map((p) => p.value) },
                                { name: this.$t('overview.charts.revenue'), data: this.revenueLine.map((p) => p.value) },
                            ],
                        };
                    },
                    sourcesOptions() {
                        const base = window.anChartBase(this.$store.ui.darkMode);
                        const sources = this.sources;
                        return {
                            ...base,
                            chart: { ...base.chart, type: 'donut', height: 280 },
                            labels: sources.map((s) => s.source),
                            colors: ['#465fff', '#12b76a', '#f79009', '#0ba5ec', '#7592ff', '#f04438'],
                            legend: { ...base.legend, position: 'bottom' },
                            dataLabels: { enabled: true, formatter: (v) => `${Math.round(v)}%` },
                            plotOptions: { pie: { donut: { size: '62%' } } },
                            tooltip: { ...base.tooltip, y: { formatter: (v) => `${v}%` } },
                            series: sources.map((s) => s.share),
                        };
                    },
                    eventsOptions() {
                        const base = window.anChartBase(this.$store.ui.darkMode);
                        const ranking = this.ranking;
                        return {
                            ...base,
                            chart: { ...base.chart, type: 'bar', height: 300 },
                            plotOptions: { bar: { borderRadius: 6, columnWidth: '52%' } },
                            stroke: { width: 0 },
                            xaxis: {
                                categories: ranking.map((e) => e.label),
                                labels: { rotate: -35, trim: true, style: { fontSize: '11px' } },
                            },
                            yaxis: { labels: { formatter: (v) => window.anHelpers.formatCompact(v) } },
                            tooltip: { ...base.tooltip, y: { formatter: (v) => window.anHelpers.formatNumber(v) } },
                            series: [{ name: this.$t('overview.charts.volume'), data: ranking.map((e) => e.volume) }],
                        };
                    },
                    renderAll() {
                        [this.seriesChart, this.sourcesChart, this.eventsChart].forEach((c) => c && c.destroy());
                        this.seriesChart = new ApexCharts(this.$refs.seriesChart, this.seriesOptions());
                        this.seriesChart.render();
                        this.sourcesChart = new ApexCharts(this.$refs.sourcesChart, this.sourcesOptions());
                        this.sourcesChart.render();
                        this.eventsChart = new ApexCharts(this.$refs.eventsChart, this.eventsOptions());
                        this.eventsChart.render();
                    },
                    init() {
                        this.renderAll();
                        this.$watch('$store.explore.period', () => this.renderAll());
                        this.$watch('$store.ui.darkMode', () => this.renderAll());
                        this.$watch('$store.ui.lang', () => this.renderAll());
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
