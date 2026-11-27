@php($crumbs = [
    ['key' => 'appNav.overview', 'fallback' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
    ['key' => 'appNav.funnel', 'fallback' => 'Funil'],
])
<x-layout.app :pageTitle="$pageTitle ?? null">
    @push('head')
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js"></script>
    @endpush

    <div x-data="funnelPage()">
        <x-app.page-header title="funnel.title" titleFallback="Funil"
            subtitle="funnel.subtitle" subtitleFallback="Escolha os eventos, arraste a ordem e veja onde as pessoas param."
            :crumbs="$crumbs">
            <x-slot:action>
                <div class="flex flex-wrap items-center gap-2">
                    <x-an.period-selector />
                    <button type="button" @click="resetFunnel()"
                        class="inline-flex h-9 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                        <x-icon name="refresh-cw" :size="16" />
                        <span data-i18n="funnel.resetCta" x-text="$t('funnel.resetCta')">Restaurar padrão</span>
                    </button>
                </div>
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-an.kpi-card titleKey="funnel.kpi.entered" titleFallback="Entraram no funil"
                value="$number(entered)" icon="log-in" accent="brand"
                hint="$t('funnel.kpi.enteredHint', { value: $number(base) })" />
            <x-an.kpi-card titleKey="funnel.kpi.finished" titleFallback="Concluíram"
                value="$number(finished)" icon="check-circle" accent="success"
                hint="$t('funnel.kpi.finishedHint', { steps: rows.length })" />
            <x-an.kpi-card titleKey="funnel.kpi.conversion" titleFallback="Conversão total"
                value="$percent(conversion)" icon="trending-up" accent="info"
                hintKey="funnel.kpi.conversionHint" hintFallback="Da primeira à última etapa" />
            <x-an.kpi-card titleKey="funnel.kpi.time" titleFallback="Tempo mediano"
                value="$anH('formatMinutes', totalMinutes)" icon="clock" accent="warning"
                hintKey="funnel.kpi.timeHint" hintFallback="Da entrada até a conclusão" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            {{-- Construtor --}}
            <x-an.chart-card titleKey="funnel.builder.title" titleFallback="Construtor"
                subtitleKey="funnel.builder.subtitle" subtitleFallback="A ordem importa: cada etapa só conta quem passou pela anterior.">
                <ol class="space-y-2">
                    <template x-for="(id, index) in steps" :key="id">
                        <li class="flex items-center gap-3 rounded-xl border border-themed px-3 py-2.5" x-show="stepEvent(id)">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400"
                                x-text="index + 1"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium leading-tight text-heading" x-text="stepEvent(id)?.label"></p>
                                <code class="block truncate text-xs text-muted" x-text="stepEvent(id)?.name"></code>
                            </div>
                            <div class="flex shrink-0 items-center">
                                <button type="button" @click="$store.explore.moveStep(index, -1)" :disabled="index === 0"
                                    :aria-label="$t('funnel.builder.moveUp')"
                                    class="flex h-7 w-7 items-center justify-center rounded-lg text-muted transition hover:text-heading disabled:opacity-30">
                                    <x-icon name="arrow-up" :size="14" />
                                </button>
                                <button type="button" @click="$store.explore.moveStep(index, 1)" :disabled="index === steps.length - 1"
                                    :aria-label="$t('funnel.builder.moveDown')"
                                    class="flex h-7 w-7 items-center justify-center rounded-lg text-muted transition hover:text-heading disabled:opacity-30">
                                    <x-icon name="arrow-down" :size="14" />
                                </button>
                                <button type="button" @click="$store.explore.removeStep(index)" :aria-label="$t('common.remove')"
                                    class="flex h-7 w-7 items-center justify-center rounded-lg text-muted transition hover:text-error-500">
                                    <x-icon name="trash" :size="14" />
                                </button>
                            </div>
                        </li>
                    </template>
                </ol>

                <div class="mt-4">
                    <label class="mb-1.5 block text-sm font-medium text-heading" for="funnel-add"
                        data-i18n="funnel.builder.add" x-text="$t('funnel.builder.add')">Adicionar etapa</label>
                    <select id="funnel-add" x-model="picker" @change="handleAdd(picker)" :disabled="available.length === 0"
                        class="focus-ring h-10 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body disabled:opacity-50">
                        <option value="" x-text="available.length === 0 ? $t('funnel.builder.noneLeft') : $t('funnel.builder.placeholder')"></option>
                        <template x-for="event in available" :key="event.id">
                            <option :value="event.id" x-text="event.label"></option>
                        </template>
                    </select>
                </div>

                <p x-show="segment" x-cloak class="mt-4 rounded-lg bg-brand-50 px-3 py-2 text-xs text-brand-600 dark:bg-brand-500/10 dark:text-brand-400"
                    x-text="segment ? $t('funnel.segmentNote', { name: segment.name }) : ''"></p>
            </x-an.chart-card>

            {{-- Gráfico --}}
            <x-an.chart-card class="xl:col-span-2" titleKey="funnel.chart.title" titleFallback="Conversão por etapa"
                subtitle="$t('funnel.chart.subtitle', { period: $t('explore.periods.' + $store.explore.period) })">
                <template x-if="rows.length < 2">
                    <x-ui.empty-state icon="filter" titleKey="funnel.empty.title" titleFallback="Escolha ao menos duas etapas"
                        descKey="funnel.empty.desc" descFallback="Um funil precisa de um ponto de partida e de um ponto de chegada para dizer alguma coisa." />
                </template>
                <template x-if="rows.length >= 2">
                    <x-an.funnel-chart steps="rows" height="64 + rows.length * 52" />
                </template>
            </x-an.chart-card>
        </div>

        {{-- Detalhamento --}}
        <div class="mt-6" x-show="rows.length > 0">
            <x-an.chart-card titleKey="funnel.table.title" titleFallback="Detalhamento por etapa"
                subtitle="bottleneck ? $t('funnel.table.bottleneck', { label: bottleneck.label, dropoff: $percent(bottleneck.dropoff) }) : ''">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-sm">
                        <thead>
                            <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                                <th class="py-2 pr-4 font-medium" data-i18n="funnel.table.step" x-text="$t('funnel.table.step')">Etapa</th>
                                <th class="py-2 pr-4 font-medium" data-i18n="funnel.table.category" x-text="$t('funnel.table.category')">Categoria</th>
                                <th class="py-2 pr-4 text-right font-medium" data-i18n="funnel.table.users" x-text="$t('funnel.table.users')">Usuários</th>
                                <th class="py-2 pr-4 text-right font-medium" data-i18n="funnel.table.stepRate" x-text="$t('funnel.table.stepRate')">Conversão da etapa</th>
                                <th class="py-2 pr-4 text-right font-medium" data-i18n="funnel.table.dropoff" x-text="$t('funnel.table.dropoff')">Queda</th>
                                <th class="py-2 text-right font-medium" data-i18n="funnel.table.avgTime" x-text="$t('funnel.table.avgTime')">Tempo médio</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[color:var(--tx-border)]">
                            <template x-for="(step, index) in rows" :key="step.eventId">
                                <tr>
                                    <td class="py-3 pr-4">
                                        <p class="font-medium text-heading" x-text="step.label"></p>
                                        <code class="text-xs text-muted" x-text="stepEvent(step.eventId)?.name"></code>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <x-an.event-category-badge category="stepEvent(step.eventId)?.category" />
                                    </td>
                                    <td class="py-3 pr-4 text-right font-medium text-heading" x-text="$number(step.users)"></td>
                                    <td class="py-3 pr-4 text-right text-body" x-text="$percent(stepRate(index))"></td>
                                    <td class="py-3 pr-4 text-right">
                                        <span x-show="index === 0" class="text-muted">—</span>
                                        <span x-show="index > 0" :class="step.dropoff > 60 ? 'font-medium text-error-500' : 'text-body'"
                                            x-text="$percent(step.dropoff)"></span>
                                    </td>
                                    <td class="py-3 text-right text-muted"
                                        x-text="index === 0 ? '—' : $anH('formatMinutes', step.avgMinutes)"></td>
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
            function funnelPage() {
                return {
                    picker: '',

                    get period() {
                        return this.$store.explore.period;
                    },
                    get steps() {
                        return this.$store.explore.funnelSteps;
                    },
                    get events() {
                        return this.$store.an.events;
                    },
                    get rows() {
                        return window.anHelpers.buildFunnel(this.events, this.steps);
                    },
                    get entered() {
                        return this.rows[0]?.users ?? 0;
                    },
                    get finished() {
                        return this.rows[this.rows.length - 1]?.users ?? 0;
                    },
                    get conversion() {
                        return window.anHelpers.funnelConversion(this.rows);
                    },
                    get totalMinutes() {
                        return window.anHelpers.funnelMinutes(this.rows);
                    },
                    get bottleneck() {
                        return window.anHelpers.worstStep(this.rows) ?? null;
                    },
                    get available() {
                        return this.events.filter((e) => !this.steps.includes(e.id));
                    },
                    get base() {
                        return window.anHelpers.activeUsers(this.period);
                    },
                    get segment() {
                        const id = this.$store.explore.appliedSegment;
                        return id ? window.anHelpers.segmentById(this.$store.an.segments, id) ?? null : null;
                    },

                    stepEvent(id) {
                        return window.anHelpers.eventById(this.events, id) ?? null;
                    },
                    stepRate(index) {
                        if (index === 0) return 100;
                        const previous = this.rows[index - 1];
                        if (!previous || !previous.users) return 0;
                        return (this.rows[index].users / previous.users) * 100;
                    },
                    handleAdd(id) {
                        if (!id) return;
                        this.$store.explore.addStep(id);
                        this.picker = '';
                        this.$store.ui.notify(this.$t('funnel.stepAdded'), 'success');
                    },
                    resetFunnel() {
                        this.$store.explore.resetFunnel();
                        this.$store.ui.notify(this.$t('funnel.reset'), 'info');
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
