@props([
    'steps' => '[]',
    'height' => '300',
])
{{-- Funil como barras horizontais — uma barra por etapa, na ordem escolhida.
     $steps e $height são expressões Alpine avaliadas no escopo do pai. --}}
<div x-data="{
        chart: null,
        get chartSteps() { return {{ $steps }} || []; },
        get chartHeight() { return {{ $height }}; },
        buildOptions() {
            const steps = this.chartSteps;
            const base = window.anChartBase(this.$store.ui.darkMode);
            return {
                ...base,
                chart: { ...base.chart, type: 'bar', height: this.chartHeight },
                plotOptions: { bar: { horizontal: true, borderRadius: 6, barHeight: '62%', distributed: true } },
                legend: { show: false },
                colors: ['#465fff', '#5b73ff', '#7592ff', '#9cb9ff', '#c2d6ff', '#dde9ff'],
                dataLabels: {
                    enabled: true,
                    formatter: (value) => window.anHelpers.formatNumber(value),
                    style: { fontSize: '12px', fontWeight: 600, colors: ['#101828'] },
                    offsetX: 28,
                },
                xaxis: {
                    categories: steps.map((s) => s.label),
                    labels: { formatter: (value) => window.anHelpers.formatNumber(Number(value)) },
                },
                tooltip: { ...base.tooltip, y: { formatter: (value) => window.anHelpers.formatNumber(value) } },
                series: [{ name: this.$t('funnel.usersSeries'), data: steps.map((s) => s.users) }],
            };
        },
        render() {
            if (this.chart) { this.chart.destroy(); this.chart = null; }
            if (this.chartSteps.length === 0) return;
            this.chart = new ApexCharts(this.$refs.canvas, this.buildOptions());
            this.chart.render();
        },
        init() {
            this.render();
            this.$watch('chartSteps', () => this.render());
            this.$watch('$store.ui.darkMode', () => this.render());
            this.$watch('$store.ui.lang', () => this.render());
        },
    }">
    <div x-ref="canvas"></div>
</div>
