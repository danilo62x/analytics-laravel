@php
    $crumbs = [
        ['key' => 'appNav.overview', 'fallback' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
        ['key' => 'appNav.segments', 'fallback' => 'Segmentos'],
    ];
    $input = 'focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body';
@endphp
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="segmentsPage()">
        <x-app.page-header title="segments.title" titleFallback="Segmentos"
            subtitle="segments.subtitle" subtitleFallback="Recortes salvos da base, prontos para aplicar no funil e na visão geral."
            :crumbs="$crumbs">
            <x-slot:action>
                <button type="button" @click="startCreate()"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span data-i18n="segments.new" x-text="$t('segments.new')">Novo segmento</span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-an.kpi-card titleKey="segments.kpi.total" titleFallback="Segmentos salvos"
                value="segments.length" icon="users" accent="brand"
                hintKey="segments.kpi.totalHint" hintFallback="Disponíveis em todas as telas" />
            <x-an.kpi-card titleKey="segments.kpi.biggest" titleFallback="Maior segmento"
                value="$number(covered)" icon="grid" accent="info"
                hint="$t('segments.kpi.biggestHint', { share: $percent((covered / $anH('activeUsers', '30d')) * 100) })" />
            <x-an.kpi-card titleKey="segments.kpi.base" titleFallback="Base ativa em 30 dias"
                value="$number($anH('activeUsers', '30d'))" icon="activity" accent="success"
                hintKey="segments.kpi.baseHint" hintFallback="Teto de qualquer estimativa" />
        </div>

        <div class="mt-6">
            {{-- Barra de filtros --}}
            <div class="surface-card mb-5 flex flex-col gap-3 rounded-xl border p-4 lg:flex-row lg:items-center">
                <div class="relative w-full lg:max-w-xs">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                        <x-icon name="search" :size="16" />
                    </span>
                    <input x-model="search" :placeholder="$t('segments.searchPlaceholder')"
                        class="focus-ring w-full rounded-lg border border-themed bg-transparent py-2 pr-3 pl-9 text-sm text-body" />
                </div>
                <div class="lg:ml-auto" x-show="applied" x-cloak>
                    <button type="button" @click="clearApplied()"
                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                        <x-icon name="x" :size="16" />
                        <span data-i18n="segments.clear" x-text="$t('segments.clear')">Limpar segmento</span>
                    </button>
                </div>
            </div>

            <div x-show="rows.length === 0" x-cloak class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="users" titleKey="segments.empty.title" titleFallback="Nenhum segmento por aqui"
                    descKey="segments.empty.desc" descFallback="Crie o primeiro recorte para comparar comportamentos lado a lado.">
                    <x-slot:action>
                        <button type="button" @click="startCreate()"
                            class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                            data-i18n="segments.new" x-text="$t('segments.new')">Novo segmento</button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>

            <div x-show="rows.length > 0" class="grid gap-5 lg:grid-cols-2 2xl:grid-cols-3">
                <template x-for="segment in rows" :key="segment.id">
                    <x-an.segment-card segment="segment" applied="applied === segment.id"
                        onEdit="startEdit(segment)" onDuplicate="duplicate(segment)"
                        onRemove="confirming = segment" onApply="toggleApply(segment)" />
                </template>
            </div>
        </div>

        {{-- Editor --}}
        <x-ui.modal show="draftOpen" close="draftOpen = false" size="lg"
            title="draft.id ? $t('segments.form.editTitle') : $t('segments.form.newTitle')"
            subtitle="$t('segments.form.subtitle')">
            <div x-show="draftOpen">
                <div class="space-y-5">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="segments.form.name" x-text="$t('segments.form.name')">Nome</label>
                        <input x-model="draft.name" :placeholder="$t('segments.form.namePlaceholder')" class="{{ $input }}" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="segments.form.description" x-text="$t('segments.form.description')">Descrição</label>
                        <input x-model="draft.description" :placeholder="$t('segments.form.descriptionPlaceholder')" class="{{ $input }}" />
                    </div>
                    <div>
                        <p class="mb-2 text-sm font-medium text-heading"
                            data-i18n="segments.form.conditions" x-text="$t('segments.form.conditions')">Condições</p>
                        <x-an.condition-builder />
                    </div>
                    <div class="flex items-center justify-between rounded-xl bg-brand-50 px-4 py-3 dark:bg-brand-500/10">
                        <span class="text-sm text-body" data-i18n="segments.form.preview" x-text="$t('segments.form.preview')">Prévia</span>
                        <span class="text-lg font-bold text-brand-600 dark:text-brand-400" x-text="$number(preview)"></span>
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

        {{-- Confirmação de exclusão --}}
        <x-ui.modal show="confirming !== null" close="confirming = null" size="sm" title="$t('segments.remove.title')">
            <p class="text-sm text-body" x-text="$t('segments.remove.desc', { name: confirming ? confirming.name : '' })"></p>
            <x-slot:footer>
                <button type="button" @click="confirming = null"
                    class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                    data-i18n="common.cancel" x-text="$t('common.cancel')">Cancelar</button>
                <button type="button" @click="remove()"
                    class="h-10 rounded-lg bg-error-500 px-4 text-sm font-medium text-white transition hover:bg-error-600"
                    data-i18n="common.remove" x-text="$t('common.remove')">Excluir</button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function segmentsPage() {
                const emptyDraft = () => ({
                    id: null,
                    name: '',
                    description: '',
                    conditions: [{ property: window.AN.segmentProperties[0], operator: 'eq', value: '' }],
                });
                return {
                    search: '',
                    // O rascunho nunca e nulo: `draftOpen` controla o modal, para que
                    // os x-model do formulario nao avaliem contra null no instante em
                    // que o Alpine derruba o bloco.
                    draft: emptyDraft(),
                    draftOpen: false,
                    confirming: null,

                    get segments() {
                        return this.$store.an.segments;
                    },
                    get applied() {
                        return this.$store.explore.appliedSegment;
                    },
                    get rows() {
                        const term = this.search.trim().toLowerCase();
                        if (!term) return this.segments;
                        return this.segments.filter(
                            (s) => s.name.toLowerCase().includes(term) || s.description.toLowerCase().includes(term)
                        );
                    },
                    get covered() {
                        return this.segments.reduce((acc, s) => Math.max(acc, s.estimatedUsers), 0);
                    },
                    get preview() {
                        return window.anHelpers.estimateSegment(this.draft.conditions);
                    },

                    startCreate() {
                        this.draft = emptyDraft();
                        this.draftOpen = true;
                    },
                    startEdit(segment) {
                        this.draft = {
                            id: segment.id,
                            name: segment.name,
                            description: segment.description,
                            conditions: segment.conditions.map((c) => ({ ...c })),
                        };
                        this.draftOpen = true;
                    },
                    patchCondition(index, patch) {
                        this.draft.conditions = this.draft.conditions.map((c, i) => (i === index ? { ...c, ...patch } : c));
                    },
                    removeCondition(index) {
                        this.draft.conditions = this.draft.conditions.filter((_, i) => i !== index);
                    },
                    addCondition() {
                        this.draft.conditions = [
                            ...this.draft.conditions,
                            { property: window.AN.segmentProperties[0], operator: 'eq', value: '' },
                        ];
                    },
                    save() {
                        if (!this.draft.name.trim()) {
                            this.$store.ui.notify(this.$t('segments.form.nameRequired'), 'error');
                            return;
                        }
                        if (this.draft.id) {
                            this.$store.an.updateSegment(this.draft.id, {
                                name: this.draft.name,
                                description: this.draft.description,
                                conditions: this.draft.conditions,
                            });
                            this.$store.ui.notify(this.$t('segments.saved'), 'success');
                        } else {
                            this.$store.an.addSegment({
                                name: this.draft.name,
                                description: this.draft.description,
                                conditions: this.draft.conditions,
                            });
                            this.$store.ui.notify(this.$t('segments.created'), 'success');
                        }
                        this.draftOpen = false;
                    },
                    duplicate(segment) {
                        this.$store.an.duplicateSegment(segment.id);
                        this.$store.ui.notify(this.$t('segments.duplicated'), 'success');
                    },
                    toggleApply(segment) {
                        const next = this.applied === segment.id ? null : segment.id;
                        this.$store.explore.applySegment(next);
                        this.$store.ui.notify(
                            next ? this.$t('segments.appliedToast', { name: segment.name }) : this.$t('segments.cleared'),
                            'info'
                        );
                    },
                    clearApplied() {
                        this.$store.explore.applySegment(null);
                        this.$store.ui.notify(this.$t('segments.cleared'), 'info');
                    },
                    remove() {
                        if (this.confirming) {
                            if (this.applied === this.confirming.id) this.$store.explore.applySegment(null);
                            this.$store.an.removeSegment(this.confirming.id);
                            this.$store.ui.notify(this.$t('segments.removed'), 'warning');
                        }
                        this.confirming = null;
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
