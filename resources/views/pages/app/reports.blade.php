@php
    $crumbs = [
        ['key' => 'appNav.overview', 'fallback' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
        ['key' => 'appNav.reports', 'fallback' => 'Relatórios'],
    ];
    $input = 'focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body';
    $metrics = \App\Support\AnData::metrics();
    $periods = \App\Support\AnData::PERIODS;
    $schedules = ['nenhum', 'diario', 'semanal', 'mensal'];
    $formats = ['csv', 'xlsx', 'pdf'];
    $tabs = [
        ['labelKey' => 'reports.tabs.saved', 'icon' => 'file-text'],
        ['labelKey' => 'reports.tabs.schedule', 'icon' => 'clock'],
        ['labelKey' => 'reports.tabs.export', 'icon' => 'download'],
    ];
@endphp
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="reportsPage()">
        <x-app.page-header title="reports.title" titleFallback="Relatórios"
            subtitle="reports.subtitle" subtitleFallback="Recortes salvos, agendamento por e-mail e exportação em três formatos."
            :crumbs="$crumbs">
            <x-slot:action>
                <button type="button" @click="startCreate()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span data-i18n="reports.new" x-text="$t('reports.new')">Novo relatório</span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-an.kpi-card titleKey="reports.kpi.saved" titleFallback="Relatórios salvos"
                value="reports.length" icon="file-text" accent="brand"
                hintKey="reports.kpi.savedHint" hintFallback="Prontos para gerar a qualquer hora" />
            <x-an.kpi-card titleKey="reports.kpi.scheduled" titleFallback="Com agendamento"
                value="scheduled.length" icon="clock" accent="info"
                hintKey="reports.kpi.scheduledHint" hintFallback="Enviados automaticamente por e-mail" />
            <x-an.kpi-card titleKey="reports.kpi.recipients" titleFallback="Destinatários distintos"
                value="recipientsCount" icon="mail" accent="success"
                hintKey="reports.kpi.recipientsHint" hintFallback="Somando todas as listas" />
        </div>

        <div class="surface-card mt-6 rounded-2xl border p-5 md:p-6">
            {{-- Abas --}}
            <div class="flex gap-1 overflow-x-auto border-b border-themed no-scrollbar" role="tablist">
                @foreach ($tabs as $i => $t)
                    <button type="button" role="tab" @click="tab = {{ $i }}" :aria-selected="tab === {{ $i }}"
                        class="-mb-px inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition"
                        :class="tab === {{ $i }}
                            ? 'border-brand-500 text-brand-600 dark:text-brand-400'
                            : 'border-transparent text-muted hover:border-gray-300 hover:text-body dark:hover:border-gray-700'">
                        <x-icon name="{{ $t['icon'] }}" :size="16" />
                        <span data-i18n="{{ $t['labelKey'] }}" x-text="$t('{{ $t['labelKey'] }}')"></span>
                    </button>
                @endforeach
            </div>

            <div class="pt-5 text-sm text-body" role="tabpanel">
                {{-- Salvos --}}
                <div x-show="tab === 0">
                    <div x-show="reports.length === 0" x-cloak>
                        <x-ui.empty-state icon="file-text" titleKey="reports.empty.title" titleFallback="Nenhum relatório salvo"
                            descKey="reports.empty.desc" descFallback="Salve um recorte para não refazer a mesma análise toda semana.">
                            <x-slot:action>
                                <button type="button" @click="startCreate()"
                                    class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                                    data-i18n="reports.new" x-text="$t('reports.new')">Novo relatório</button>
                            </x-slot:action>
                        </x-ui.empty-state>
                    </div>

                    <ul x-show="reports.length > 0" class="space-y-4">
                        <template x-for="report in reports" :key="report.id">
                            <li class="flex flex-col gap-4 rounded-xl border border-themed p-4 lg:flex-row lg:items-center">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-semibold text-heading" x-text="report.name"></h3>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                                            :class="badgeClass(scheduleColor(report.schedule))"
                                            x-text="$t('schedules.' + report.schedule)"></span>
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                            x-text="$t('explore.periods.' + report.period)"></span>
                                    </div>
                                    <p class="mt-1.5 text-sm text-muted" x-text="report.description"></p>
                                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-icon name="chart" :size="13" />
                                            <span x-text="$t('metrics.' + report.metric)"></span>
                                        </span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-icon name="clock" :size="13" />
                                            <span x-text="$t('reports.lastRun', { date: $date(report.lastRunAt) })"></span>
                                        </span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-icon name="mail" :size="13" />
                                            <span x-text="report.recipients.length > 0 ? report.recipients.join(', ') : $t('reports.noRecipients')"></span>
                                        </span>
                                    </p>
                                </div>
                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    <button type="button" @click="run(report)"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-themed px-3 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <x-icon name="refresh-cw" :size="14" />
                                        <span data-i18n="reports.run" x-text="$t('reports.run')">Gerar agora</span>
                                    </button>
                                    <button type="button" @click="startEdit(report)"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-themed px-3 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <x-icon name="edit" :size="14" />
                                        <span data-i18n="common.edit" x-text="$t('common.edit')">Editar</span>
                                    </button>
                                    <button type="button" @click="remove(report)"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-themed px-3 text-xs font-medium text-error-600 transition hover:bg-error-50 dark:hover:bg-error-500/10">
                                        <x-icon name="trash" :size="14" />
                                        <span data-i18n="common.remove" x-text="$t('common.remove')">Excluir</span>
                                    </button>
                                </div>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Agendamento --}}
                <div x-show="tab === 1" x-cloak class="space-y-4">
                    <p class="text-sm text-muted" data-i18n="reports.schedule.desc" x-text="$t('reports.schedule.desc')"></p>
                    <p x-show="scheduled.length === 0" class="rounded-xl border border-dashed border-themed px-4 py-8 text-center text-sm text-muted"
                        data-i18n="reports.schedule.empty" x-text="$t('reports.schedule.empty')">Nenhum relatório agendado ainda.</p>
                    <div x-show="scheduled.length > 0" class="overflow-x-auto">
                        <table class="w-full min-w-[560px] text-sm">
                            <thead>
                                <tr class="border-b border-themed text-left text-xs uppercase tracking-wider text-muted">
                                    <th class="py-2 pr-4 font-medium" data-i18n="reports.table.report" x-text="$t('reports.table.report')">Relatório</th>
                                    <th class="py-2 pr-4 font-medium" data-i18n="reports.table.frequency" x-text="$t('reports.table.frequency')">Frequência</th>
                                    <th class="py-2 pr-4 font-medium" data-i18n="reports.table.recipients" x-text="$t('reports.table.recipients')">Destinatários</th>
                                    <th class="py-2 text-right font-medium" data-i18n="reports.table.lastRun" x-text="$t('reports.table.lastRun')">Última geração</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[color:var(--tx-border)]">
                                <template x-for="report in scheduled" :key="report.id">
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-heading" x-text="report.name"></td>
                                        <td class="py-3 pr-4">
                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                                                :class="badgeClass(scheduleColor(report.schedule))"
                                                x-text="$t('schedules.' + report.schedule)"></span>
                                        </td>
                                        <td class="py-3 pr-4 text-muted"
                                            x-text="report.recipients.length > 0 ? report.recipients.join(', ') : $t('reports.noRecipients')"></td>
                                        <td class="py-3 text-right text-muted" x-text="$date(report.lastRunAt)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Exportação --}}
                <div x-show="tab === 2" x-cloak class="space-y-5">
                    <p class="text-sm text-muted" data-i18n="reports.export.desc" x-text="$t('reports.export.desc')"></p>
                    <div class="grid gap-4 sm:grid-cols-3">
                        @foreach ($formats as $format)
                            <button type="button" @click="exportAs('{{ $format }}')"
                                class="flex flex-col items-start gap-2 rounded-xl border border-themed p-5 text-left transition hover:border-brand-300 hover:bg-gray-50 dark:hover:bg-gray-800">
                                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                    <x-icon name="download" :size="18" />
                                </span>
                                <span class="text-sm font-semibold text-heading">{{ strtoupper($format) }}</span>
                                <span class="text-xs text-muted" data-i18n="reports.export.{{ $format }}"
                                    x-text="$t('reports.export.{{ $format }}')"></span>
                            </button>
                        @endforeach
                    </div>
                    <p class="rounded-lg bg-gray-50 px-3 py-2 text-xs text-muted dark:bg-gray-800/60"
                        data-i18n="reports.export.note" x-text="$t('reports.export.note')"></p>
                </div>
            </div>
        </div>

        {{-- Editor --}}
        <x-ui.modal show="draftOpen" close="draftOpen = false" size="lg"
            title="draft.id ? $t('reports.form.editTitle') : $t('reports.form.newTitle')"
            subtitle="$t('reports.form.subtitle')">
            <div x-show="draftOpen">
                <div class="space-y-5">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="reports.form.name" x-text="$t('reports.form.name')">Nome</label>
                        <input x-model="draft.name" :placeholder="$t('reports.form.namePlaceholder')" class="{{ $input }}" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="reports.form.description" x-text="$t('reports.form.description')">Descrição</label>
                        <input x-model="draft.description" class="{{ $input }}" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="reports.form.metric" x-text="$t('reports.form.metric')">Métrica</label>
                            <select x-model="draft.metric" class="{{ $input }}">
                                @foreach ($metrics as $m)
                                    <option value="{{ $m['key'] }}" x-text="$t('metrics.{{ $m['key'] }}')"></option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="reports.form.period" x-text="$t('reports.form.period')">Janela</label>
                            <select x-model="draft.period" class="{{ $input }}">
                                @foreach ($periods as $p)
                                    <option value="{{ $p }}" x-text="$t('explore.periods.{{ $p }}')"></option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="reports.form.schedule" x-text="$t('reports.form.schedule')">Frequência</label>
                            <select x-model="draft.schedule" class="{{ $input }}">
                                @foreach ($schedules as $s)
                                    <option value="{{ $s }}" x-text="$t('schedules.{{ $s }}')"></option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="reports.form.recipients" x-text="$t('reports.form.recipients')">Destinatários</label>
                        <input x-model="draft.recipients" placeholder="marina@prisma.com, produto@prisma.com" class="{{ $input }}" />
                        <p class="mt-1 text-xs text-muted" data-i18n="reports.form.recipientsHint" x-text="$t('reports.form.recipientsHint')"></p>
                    </div>
                </div>
            </div>

            <x-slot:footer>
                <button type="button" @click="draftOpen = false"
                    class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                    data-i18n="common.cancel" x-text="$t('common.cancel')">Cancelar</button>
                <button type="button" @click="save()"
                    class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                    data-i18n="common.save" x-text="$t('common.save')">Salvar</button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function reportsPage() {
                const emptyDraft = () => ({
                    id: null,
                    name: '',
                    description: '',
                    metric: window.AN.metrics[0].key,
                    period: '30d',
                    schedule: 'semanal',
                    recipients: '',
                });
                const SCHEDULE_COLOR = { nenhum: 'gray', diario: 'warning', semanal: 'brand', mensal: 'success' };
                const BADGE = {
                    brand: 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
                    success: 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
                    warning: 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500',
                    gray: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                };
                return {
                    tab: 0,
                    // Rascunho sempre presente; `draftOpen` e quem abre o modal.
                    draft: emptyDraft(),
                    draftOpen: false,

                    get reports() {
                        return this.$store.an.reports;
                    },
                    get scheduled() {
                        return window.anHelpers.scheduledReports(this.reports);
                    },
                    get recipientsCount() {
                        return new Set(this.reports.flatMap((r) => r.recipients)).size;
                    },

                    scheduleColor(schedule) {
                        return SCHEDULE_COLOR[schedule] ?? 'gray';
                    },
                    badgeClass(color) {
                        return BADGE[color] ?? BADGE.gray;
                    },

                    startCreate() {
                        this.draft = emptyDraft();
                        this.draftOpen = true;
                    },
                    startEdit(report) {
                        this.draft = {
                            id: report.id,
                            name: report.name,
                            description: report.description,
                            metric: report.metric,
                            period: report.period,
                            schedule: report.schedule,
                            recipients: report.recipients.join(', '),
                        };
                        this.draftOpen = true;
                    },
                    save() {
                        if (!this.draft.name.trim()) {
                            this.$store.ui.notify(this.$t('reports.form.nameRequired'), 'error');
                            return;
                        }
                        const recipients = this.draft.recipients
                            .split(',')
                            .map((r) => r.trim())
                            .filter(Boolean);
                        const payload = {
                            name: this.draft.name,
                            description: this.draft.description,
                            metric: this.draft.metric,
                            period: this.draft.period,
                            schedule: this.draft.schedule,
                            recipients,
                        };
                        if (this.draft.id) {
                            this.$store.an.updateReport(this.draft.id, payload);
                            this.$store.ui.notify(this.$t('reports.saved'), 'success');
                        } else {
                            this.$store.an.addReport(payload);
                            this.$store.ui.notify(this.$t('reports.created'), 'success');
                        }
                        this.draftOpen = false;
                    },
                    run(report) {
                        this.$store.an.runReport(report.id);
                        this.$store.ui.notify(this.$t('reports.ran', { name: report.name }), 'success');
                    },
                    remove(report) {
                        this.$store.an.removeReport(report.id);
                        this.$store.ui.notify(this.$t('reports.removed'), 'warning');
                    },
                    exportAs(format) {
                        this.$store.ui.notify(this.$t('reports.export.started', { format: format.toUpperCase() }), 'success');
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
