@php($crumbs = [
    ['key' => 'appNav.overview', 'fallback' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
    ['key' => 'appNav.cohorts', 'fallback' => 'Coortes'],
])
<x-layout.app :pageTitle="$pageTitle ?? null">
    @push('head')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js"></script>
    @endpush

    <div x-data="cohortsPage()">
        <x-app.page-header title="cohorts.title" titleFallback="Coortes"
            subtitle="cohorts.subtitle" subtitleFallback="Cada linha é a turma que se cadastrou numa semana; cada coluna, quantos voltaram depois."
            :crumbs="$crumbs">
            <x-slot:action>
                <div class="inline-flex rounded-lg border border-themed p-0.5">
                    @foreach (['percent', 'users'] as $option)
                        <button type="button" @click="mode = '{{ $option }}'" :aria-pressed="mode === '{{ $option }}'"
                            class="h-9 rounded-md px-3 text-sm font-medium transition"
                            :class="mode === '{{ $option }}' ? 'bg-brand-500 text-white' : 'text-muted hover:text-heading'"
                            data-i18n="cohorts.modes.{{ $option }}" x-text="$t('cohorts.modes.{{ $option }}')">{{ $option === 'percent' ? 'Percentual' : 'Usuários' }}</button>
                    @endforeach
                </div>
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-an.kpi-card titleKey="cohorts.kpi.total" titleFallback="Usuários nas coortes"
                value="$number(total)" icon="users" accent="brand"
                hint="$t('cohorts.kpi.totalHint', { value: rows.length })" />
            <x-an.kpi-card titleKey="cohorts.kpi.w1" titleFallback="Retenção na semana 1"
                value="$percent(curve[1] ?? 0)" icon="activity" accent="success"
                hintKey="cohorts.kpi.w1Hint" hintFallback="Média ponderada pelo tamanho" />
            <x-an.kpi-card titleKey="cohorts.kpi.w4" titleFallback="Retenção na semana 4"
                value="$percent(curve[4] ?? 0)" icon="trending-up" accent="info"
                hintKey="cohorts.kpi.w4Hint" hintFallback="Onde a curva costuma estabilizar" />
            <x-an.kpi-card titleKey="cohorts.kpi.active" titleFallback="Ainda ativos"
                value="$number(stillActive)" icon="check-circle" accent="warning"
                hintKey="cohorts.kpi.activeHint" hintFallback="Na última semana observada de cada coorte" />
        </div>

        <div class="mt-6">
            <x-an.chart-card titleKey="cohorts.matrix.title" titleFallback="Matriz de retenção semanal"
                subtitleKey="cohorts.matrix.subtitle" subtitleFallback="Quanto mais escura a célula, maior a fatia da coorte que voltou.">
                <x-slot:action>
                    <div class="flex items-center gap-2 text-xs text-muted">
                        <span data-i18n="cohorts.legend.low" x-text="$t('cohorts.legend.low')">Menor</span>
                        <span class="flex gap-0.5">
                            @foreach ([0.1, 0.28, 0.46, 0.64, 0.82, 0.95] as $alpha)
                                <span class="h-4 w-5 rounded-sm" style="background-color: rgba(70, 95, 255, {{ $alpha }})"></span>
                            @endforeach
                        </span>
                        <span data-i18n="cohorts.legend.high" x-text="$t('cohorts.legend.high')">Maior</span>
                    </div>
                </x-slot:action>

                <x-an.cohort-matrix rows="rows" mode="mode" />

                <p class="mt-4 inline-flex items-center gap-2 text-xs text-muted">
                    <x-icon name="info" :size="14" />
                    <span data-i18n="cohorts.matrix.note" x-text="$t('cohorts.matrix.note')"></span>
                </p>
            </x-an.chart-card>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <x-an.chart-card class="xl:col-span-2" titleKey="cohorts.curve.title" titleFallback="Curva de retenção"
                subtitleKey="cohorts.curve.subtitle" subtitleFallback="Média de todas as coortes, ponderada pelo tamanho de cada uma.">
                <div x-ref="curveChart"></div>
            </x-an.chart-card>

            <x-an.chart-card titleKey="cohorts.detail.title" titleFallback="Coorte a coorte"
                subtitleKey="cohorts.detail.subtitle" subtitleFallback="Última semana observada de cada turma">
                <ul class="space-y-4">
                    <template x-for="row in reversed" :key="row.cohort">
                        <li>
                            <div class="flex items-baseline justify-between gap-2 text-sm">
                                <span class="text-body" x-text="$date(row.cohort)"></span>
                                <span class="font-medium text-heading" x-text="$number(row.size)"></span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-full rounded-full bg-brand-500" :style="`width: ${lastValue(row)}%`"></div>
                            </div>
                            <p class="mt-1 text-xs text-muted" x-text="$t('cohorts.detail.row', {
                                week: row.retention.length - 1,
                                pct: $percent(lastValue(row), 0),
                                users: $number($anH('cohortUsers', row, row.retention.length - 1)),
                            })"></p>
                        </li>
                    </template>
                </ul>
                <p x-show="best" x-cloak class="mt-5 rounded-xl bg-success-50 px-4 py-3 text-xs text-success-700 dark:bg-success-500/10 dark:text-success-500"
                    x-text="best ? $t('cohorts.detail.best', { date: $date(best.cohort), pct: $percent(best.retention[1], 0) }) : ''"></p>
            </x-an.chart-card>
        </div>
    </div>

    @push('scripts')
        <script>
            function cohortsPage() {
                return {
                    mode: 'percent',
                    curveChart: null,

                    get rows() {
                        return window.AN.cohorts || [];
                    },
                    get reversed() {
                        return [...this.rows].reverse();
                    },
                    get curve() {
                        return window.anHelpers.retentionCurve(this.rows);
                    },
                    get total() {
                        return window.anHelpers.cohortTotalUsers(this.rows);
                    },
                    get best() {
                        return (
                            [...this.rows]
                                .filter((c) => c.retention.length > 1)
                                .sort((a, b) => b.retention[1] - a.retention[1])[0] ?? null
                        );
                    },
                    get stillActive() {
                        return this.rows.reduce(
                            (acc, row) => acc + window.anHelpers.cohortUsers(row, row.retention.length - 1),
                            0
                        );
                    },
                    lastValue(row) {
                        return row.retention[row.retention.length - 1];
                    },

                    curveOptions() {
                        const base = window.anChartBase(this.$store.ui.darkMode);
                        const curve = this.curve;
                        return {
                            ...base,
                            chart: { ...base.chart, type: 'line', height: 300 },
                            colors: ['#465fff'],
                            stroke: { curve: 'smooth', width: 3 },
                            markers: { size: 5 },
                            xaxis: { categories: curve.map((_, w) => this.$t('cohorts.table.week', { n: w })) },
                            yaxis: { min: 0, max: 100, labels: { formatter: (v) => `${Math.round(v)}%` } },
                            tooltip: { ...base.tooltip, y: { formatter: (v) => window.anHelpers.formatPercent(v) } },
                            series: [{ name: this.$t('cohorts.curve.series'), data: curve }],
                        };
                    },
                    render() {
                        if (this.curveChart) this.curveChart.destroy();
                        this.curveChart = new ApexCharts(this.$refs.curveChart, this.curveOptions());
                        this.curveChart.render();
                    },
                    init() {
                        this.render();
                        this.$watch('$store.ui.darkMode', () => this.render());
                        this.$watch('$store.ui.lang', () => this.render());
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
