@php
    $crumbs = [
        ['key' => 'appNav.overview', 'fallback' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
        ['key' => 'appNav.alerts', 'fallback' => 'Alertas'],
    ];
    $input = 'focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body';
    $metrics = \App\Support\AnData::metrics();
    $operators = ['gt', 'lt'];
    $channels = ['email' => 'mail', 'slack' => 'slack', 'webhook' => 'link'];
@endphp
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="alertsPage()">
        <x-app.page-header title="alerts.title" titleFallback="Alertas"
            subtitle="alerts.subtitle" subtitleFallback="Regras que vigiam as métricas e avisam o time quando o número sai da faixa."
            :crumbs="$crumbs">
            <x-slot:action>
                <button type="button" @click="startCreate()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span data-i18n="alerts.new" x-text="$t('alerts.new')">Nova regra</span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-an.kpi-card titleKey="alerts.kpi.rules" titleFallback="Regras cadastradas"
                value="alerts.length" icon="bell" accent="brand"
                hint="$t('alerts.kpi.rulesHint', { value: running.length })" />
            <x-an.kpi-card titleKey="alerts.kpi.triggers" titleFallback="Disparos no período"
                value="$anH('totalTriggers', alerts)" icon="alert-triangle" accent="warning"
                hintKey="alerts.kpi.triggersHint" hintFallback="Somando todas as regras" />
            <x-an.kpi-card titleKey="alerts.kpi.channels" titleFallback="Canais em uso"
                value="channelCount" icon="slack" accent="info"
                hintKey="alerts.kpi.channelsHint" hintFallback="E-mail, Slack e webhook" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <div class="grid gap-5 lg:grid-cols-2 xl:col-span-2 xl:grid-cols-1 2xl:grid-cols-2">
                <div x-show="alerts.length === 0" x-cloak class="surface-card rounded-2xl border lg:col-span-2">
                    <x-ui.empty-state icon="bell" titleKey="alerts.empty.title" titleFallback="Nenhuma regra cadastrada"
                        descKey="alerts.empty.desc" descFallback="Crie a primeira regra para descobrir o problema antes do cliente.">
                        <x-slot:action>
                            <button type="button" @click="startCreate()"
                                class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                                data-i18n="alerts.new" x-text="$t('alerts.new')">Nova regra</button>
                        </x-slot:action>
                    </x-ui.empty-state>
                </div>

                <template x-for="rule in alerts" :key="rule.id">
                    <x-an.alert-card rule="rule" onToggle="toggle(rule)" onEdit="startEdit(rule)" onRemove="remove(rule)" />
                </template>
            </div>

            <x-an.chart-card titleKey="alerts.history.title" titleFallback="Histórico de disparos"
                subtitleKey="alerts.history.subtitle" subtitleFallback="Do mais recente para o mais antigo">
                <p x-show="history.length === 0" x-cloak
                    class="rounded-xl border border-dashed border-themed px-4 py-8 text-center text-sm text-muted"
                    data-i18n="alerts.history.empty" x-text="$t('alerts.history.empty')">Nenhum disparo registrado.</p>
                <ul x-show="history.length > 0" class="divide-y divide-[color:var(--tx-border)]">
                    <template x-for="(entry, index) in history" :key="entry.rule.id + '-' + index">
                        <li class="flex items-start gap-3 py-3">
                            <span class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-warning-50 text-warning-600 dark:bg-warning-500/15">
                                <x-icon name="alert-triangle" :size="15" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-heading" x-text="entry.rule.name"></p>
                                <p class="mt-0.5 text-xs text-muted" x-text="$t('alerts.history.entry', {
                                    metric: $t('metrics.' + entry.rule.metric),
                                    value: $anH('formatMetricValue', entry.value, $anH('metricUnit', entry.rule.metric)),
                                    threshold: $anH('formatMetricValue', entry.rule.threshold, $anH('metricUnit', entry.rule.metric)),
                                })"></p>
                                <div class="mt-1.5 flex items-center gap-2">
                                    <span class="text-xs text-muted" x-text="$date(entry.at)"></span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                        x-text="$t('alertChannels.' + entry.rule.channel)"></span>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>
            </x-an.chart-card>
        </div>

        {{-- Editor --}}
        <x-ui.modal show="draftOpen" close="draftOpen = false" size="lg"
            title="draft.id ? $t('alerts.form.editTitle') : $t('alerts.form.newTitle')"
            subtitle="$t('alerts.form.subtitle')">
            <div x-show="draftOpen">
                <div class="space-y-5">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="alerts.form.name" x-text="$t('alerts.form.name')">Nome da regra</label>
                        <input x-model="draft.name" :placeholder="$t('alerts.form.namePlaceholder')" class="{{ $input }}" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="alerts.form.metric" x-text="$t('alerts.form.metric')">Métrica</label>
                            <select x-model="draft.metric" class="{{ $input }}">
                                @foreach ($metrics as $m)
                                    <option value="{{ $m['key'] }}" x-text="$t('metrics.{{ $m['key'] }}')"></option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="alerts.form.condition" x-text="$t('alerts.form.condition')">Condição</label>
                            <select x-model="draft.operator" class="{{ $input }}">
                                @foreach ($operators as $op)
                                    <option value="{{ $op }}" x-text="$t('alertOperators.{{ $op }}')"></option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="alerts.form.threshold" x-text="$t('alerts.form.threshold')">Limite</label>
                            <input type="number" x-model="draft.threshold" placeholder="7500" class="{{ $input }}" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="alerts.form.channel" x-text="$t('alerts.form.channel')">Canal do aviso</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($channels as $channel => $icon)
                                <button type="button" @click="draft.channel = '{{ $channel }}'"
                                    class="inline-flex h-10 items-center gap-2 rounded-lg border px-4 text-sm font-medium transition"
                                    :class="draft.channel === '{{ $channel }}'
                                        ? 'border-brand-500 bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400'
                                        : 'border-themed text-body hover:bg-gray-50 dark:hover:bg-gray-800'">
                                    <x-icon name="{{ $icon }}" :size="16" />
                                    <span data-i18n="alertChannels.{{ $channel }}" x-text="$t('alertChannels.{{ $channel }}')"></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <p class="rounded-lg bg-gray-50 px-3 py-2 text-xs text-muted dark:bg-gray-800/60"
                        data-i18n="alerts.form.note" x-text="$t('alerts.form.note')"></p>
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
            function alertsPage() {
                const emptyDraft = () => ({
                    id: null,
                    name: '',
                    metric: window.AN.metrics[0].key,
                    operator: 'lt',
                    threshold: '',
                    channel: 'email',
                    active: true,
                });
                return {
                    // Rascunho sempre presente; `draftOpen` e quem abre o modal.
                    draft: emptyDraft(),
                    draftOpen: false,

                    get alerts() {
                        return this.$store.an.alerts;
                    },
                    get running() {
                        return window.anHelpers.activeAlerts(this.alerts);
                    },
                    get history() {
                        return window.anHelpers.triggerHistory(this.alerts);
                    },
                    get channelCount() {
                        return new Set(this.alerts.map((a) => a.channel)).size;
                    },

                    startCreate() {
                        this.draft = emptyDraft();
                        this.draftOpen = true;
                    },
                    startEdit(rule) {
                        this.draft = {
                            id: rule.id,
                            name: rule.name,
                            metric: rule.metric,
                            operator: rule.operator,
                            threshold: String(rule.threshold),
                            channel: rule.channel,
                            active: rule.active,
                        };
                        this.draftOpen = true;
                    },
                    save() {
                        if (!this.draft.name.trim()) {
                            this.$store.ui.notify(this.$t('alerts.form.nameRequired'), 'error');
                            return;
                        }
                        const threshold = Number(this.draft.threshold);
                        if (this.draft.threshold === '' || !Number.isFinite(threshold)) {
                            this.$store.ui.notify(this.$t('alerts.form.thresholdRequired'), 'error');
                            return;
                        }
                        const payload = {
                            name: this.draft.name,
                            metric: this.draft.metric,
                            operator: this.draft.operator,
                            threshold,
                            channel: this.draft.channel,
                            active: this.draft.active,
                        };
                        if (this.draft.id) {
                            this.$store.an.updateAlert(this.draft.id, payload);
                            this.$store.ui.notify(this.$t('alerts.saved'), 'success');
                        } else {
                            this.$store.an.addAlert(payload);
                            this.$store.ui.notify(this.$t('alerts.created'), 'success');
                        }
                        this.draftOpen = false;
                    },
                    toggle(rule) {
                        this.$store.an.toggleAlert(rule.id);
                        this.$store.ui.notify(rule.active ? this.$t('alerts.paused') : this.$t('alerts.active'), 'info');
                    },
                    remove(rule) {
                        this.$store.an.removeAlert(rule.id);
                        this.$store.ui.notify(this.$t('alerts.removed'), 'warning');
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
