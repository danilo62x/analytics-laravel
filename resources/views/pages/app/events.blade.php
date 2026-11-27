@php
    $crumbs = [
        ['key' => 'appNav.overview', 'fallback' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
        ['key' => 'appNav.events', 'fallback' => 'Eventos'],
    ];
    $categories = ['all', 'navegacao', 'aquisicao', 'ativacao', 'engajamento', 'receita'];
    $columns = [
        ['key' => 'label', 'labelKey' => 'events.table.event', 'sortable' => true, 'align' => 'left'],
        ['key' => 'category', 'labelKey' => 'events.table.category', 'sortable' => true, 'align' => 'left'],
        ['key' => 'volume', 'labelKey' => 'events.table.volume', 'sortable' => true, 'align' => 'left'],
        ['key' => 'uniqueUsers', 'labelKey' => 'events.table.users', 'sortable' => true, 'align' => 'left'],
        ['key' => 'trend', 'labelKey' => 'events.table.trend', 'sortable' => true, 'align' => 'left'],
        ['key' => 'sparkline', 'labelKey' => 'events.table.sparkline', 'sortable' => false, 'align' => 'left'],
    ];
@endphp
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="eventsPage()">
        <x-app.page-header title="events.title" titleFallback="Eventos"
            subtitle="events.subtitle" subtitleFallback="Tudo o que o SDK está mandando, com volume, alcance e tendência dos últimos catorze dias."
            :crumbs="$crumbs">
            <x-slot:action>
                <x-an.period-selector />
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-an.kpi-card titleKey="events.kpi.tracked" titleFallback="Eventos instrumentados"
                value="events.length" icon="activity" accent="brand"
                hintKey="events.kpi.trackedHint" hintFallback="Todos com propriedades declaradas" />
            <x-an.kpi-card titleKey="events.kpi.volume" titleFallback="Volume ingerido"
                value="$volume(totalEvents)" icon="bar-chart" accent="info"
                hint="$t('events.kpi.volumeHint', { days: days })" />
            <x-an.kpi-card titleKey="events.kpi.perUser" titleFallback="Eventos por usuário"
                value="$number(Math.round(totalEvents / base))" icon="user" accent="success"
                hint="$t('events.kpi.perUserHint', { users: $number(base) })" />
            <x-an.kpi-card titleKey="events.kpi.quota" titleFallback="Consumo do plano"
                value="$percent((totalEvents / (days * 100000)) * 100)" icon="shield" accent="warning"
                hintKey="events.kpi.quotaHint" hintFallback="Franquia de 100 mil eventos por dia" />
        </div>

        <div class="mt-6">
            {{-- Barra de filtros --}}
            <div class="surface-card mb-5 flex flex-col gap-3 rounded-xl border p-4 lg:flex-row lg:items-center">
                <div class="relative w-full lg:max-w-xs">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                        <x-icon name="search" :size="16" />
                    </span>
                    <input x-model="search" @input="page = 1" :placeholder="$t('events.searchPlaceholder')"
                        class="focus-ring w-full rounded-lg border border-themed bg-transparent py-2 pr-3 pl-9 text-sm text-body" />
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="flex items-center gap-2 text-sm text-muted">
                        <span class="whitespace-nowrap" data-i18n="events.table.category" x-text="$t('events.table.category')">Categoria</span>
                        <select x-model="category" @change="page = 1"
                            class="focus-ring rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body">
                            @foreach ($categories as $c)
                                <option value="{{ $c }}"
                                    x-text="$t('{{ $c === 'all' ? 'common.all' : 'eventCategories.' . $c }}')"></option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </div>

            {{-- Vazio --}}
            <div x-show="rows.length === 0" x-cloak class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="search" titleKey="events.empty.title" titleFallback="Nenhum evento com esse filtro"
                    descKey="events.empty.desc" descFallback="Ajuste a busca ou volte para todas as categorias.">
                    <x-slot:action>
                        <button type="button" @click="search = ''; category = 'all'; page = 1"
                            class="h-10 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                            data-i18n="events.empty.cta" x-text="$t('events.empty.cta')">Limpar filtros</button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>

            {{-- Tabela --}}
            <div x-show="rows.length > 0" class="surface-card overflow-hidden rounded-xl border">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-themed">
                                @foreach ($columns as $col)
                                    <th class="px-5 py-3 font-medium text-muted">
                                        <button type="button" @if ($col['sortable']) @click="toggleSort('{{ $col['key'] }}')" @endif
                                            class="flex items-center gap-1 {{ $col['sortable'] ? 'cursor-pointer select-none' : 'cursor-default' }}">
                                            <span data-i18n="{{ $col['labelKey'] }}" x-text="$t('{{ $col['labelKey'] }}')"></span>
                                            @if ($col['sortable'])
                                                <template x-if="sortKey === '{{ $col['key'] }}' && sortDir === 'asc'">
                                                    <x-icon name="arrow-up" :size="14" />
                                                </template>
                                                <template x-if="sortKey === '{{ $col['key'] }}' && sortDir === 'desc'">
                                                    <x-icon name="arrow-down" :size="14" />
                                                </template>
                                            @endif
                                        </button>
                                    </th>
                                @endforeach
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="event in paged" :key="event.id">
                                <tr class="border-b border-themed last:border-0 hover:bg-gray-50 dark:hover:bg-white/5">
                                    <td class="px-5 py-3 text-body">
                                        <button type="button" @click="selected = event" class="text-left">
                                            <span class="block font-medium text-heading" x-text="event.label"></span>
                                            <code class="text-xs text-muted" x-text="event.name"></code>
                                        </button>
                                    </td>
                                    <td class="px-5 py-3 text-body">
                                        <x-an.event-category-badge category="event.category" />
                                    </td>
                                    <td class="px-5 py-3 text-body">
                                        <span class="font-medium text-heading" x-text="$volume(Math.round(event.volume * scale))"></span>
                                    </td>
                                    <td class="px-5 py-3 text-body">
                                        <span x-text="$number(Math.round(event.uniqueUsers * Math.min(1, scale)))"></span>
                                        <span class="ml-1.5 text-xs text-muted"
                                            x-text="$percent((event.uniqueUsers / $anH('activeUsers', '30d')) * 100)"></span>
                                    </td>
                                    <td class="px-5 py-3 text-body">
                                        <x-an.trend-pill value="event.trend" size="sm" />
                                    </td>
                                    <td class="px-5 py-3 text-body">
                                        <x-an.sparkline points="event.sparkline" />
                                    </td>
                                    <td class="px-5 py-3 text-body">
                                        <button type="button" @click="selected = event" :aria-label="$t('events.detail.open')"
                                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-heading">
                                            <x-icon name="eye" :size="16" />
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-themed p-4 text-sm text-muted">
                    <span x-text="`${(page - 1) * perPage + 1}–${Math.min(page * perPage, rows.length)} / ${rows.length}`"></span>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="page = Math.max(1, page - 1)" :disabled="page <= 1"
                            class="focus-ring rounded-lg border border-themed px-3 py-1.5 disabled:opacity-40"
                            data-i18n="common.previous" x-text="$t('common.previous')">Anterior</button>
                        <button type="button" @click="page = Math.min(pageCount, page + 1)" :disabled="page >= pageCount"
                            class="focus-ring rounded-lg border border-themed px-3 py-1.5 disabled:opacity-40"
                            data-i18n="common.next" x-text="$t('common.next')">Avançar</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Detalhe do evento (drawer lateral) --}}
        <div class="fixed inset-0 z-[70]" :class="selected ? '' : 'pointer-events-none'" :aria-hidden="!selected">
            <div class="absolute inset-0 bg-gray-900/50 transition-opacity" :class="selected ? 'opacity-100' : 'opacity-0'"
                @click="selected = null"></div>
            <aside class="surface-card absolute right-0 top-0 flex h-full w-full max-w-lg flex-col border-l shadow-theme-xl transition-transform duration-300"
                :class="selected ? 'translate-x-0' : 'translate-x-full'" role="dialog"
                @keydown.escape.window="selected = null">
                <div class="flex items-start justify-between border-b border-themed px-5 py-4">
                    <div>
                        <h2 class="text-lg font-semibold text-heading" x-text="selected?.label ?? ''"></h2>
                        <p class="mt-0.5 text-xs text-muted" x-text="selected?.name ?? ''"></p>
                    </div>
                    <button type="button" @click="selected = null" :aria-label="$t('common.close')"
                        class="flex h-9 w-9 items-center justify-center rounded-full text-muted hover:text-heading">
                        <x-icon name="x" :size="20" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto px-5 py-4">
                    <template x-if="selected">
                        <div class="space-y-6">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-an.event-category-badge category="selected?.category" />
                                <x-an.trend-pill value="selected?.trend ?? 0" />
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-xl border border-themed p-4">
                                    <p class="text-xs text-muted" data-i18n="events.table.volume" x-text="$t('events.table.volume')">Volume</p>
                                    <p class="mt-1 text-lg font-bold text-heading" x-text="$number(selected?.volume ?? 0)"></p>
                                </div>
                                <div class="rounded-xl border border-themed p-4">
                                    <p class="text-xs text-muted" data-i18n="events.table.users" x-text="$t('events.table.users')">Usuários</p>
                                    <p class="mt-1 text-lg font-bold text-heading" x-text="$number(selected?.uniqueUsers ?? 0)"></p>
                                </div>
                            </div>

                            <div>
                                <p class="mb-2 text-sm font-medium text-heading" data-i18n="events.detail.lastDays" x-text="$t('events.detail.lastDays')">Últimos 14 dias</p>
                                <div class="rounded-xl border border-themed p-4">
                                    <x-an.sparkline points="selected?.sparkline ?? []" width="420" height="72" color="#465fff" />
                                </div>
                            </div>

                            <div>
                                <p class="mb-3 text-sm font-medium text-heading" data-i18n="events.detail.properties" x-text="$t('events.detail.properties')">Propriedades enviadas</p>
                                <ul class="space-y-3">
                                    <template x-for="property in selected?.properties ?? []" :key="property.name">
                                        <li class="rounded-xl border border-themed p-4">
                                            <div class="flex items-center justify-between gap-2">
                                                <code class="text-sm font-medium text-heading" x-text="property.name"></code>
                                                <x-ui.badge color="gray">
                                                    <span x-text="$t('propertyTypes.' + property.type)"></span>
                                                </x-ui.badge>
                                            </div>
                                            <div class="mt-2 flex flex-wrap gap-1.5">
                                                <template x-for="value in property.sample" :key="value">
                                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-xs text-body dark:bg-gray-800" x-text="value"></span>
                                                </template>
                                            </div>
                                        </li>
                                    </template>
                                </ul>
                            </div>

                            <p class="rounded-lg bg-gray-50 px-3 py-2 text-xs text-muted dark:bg-gray-800/60"
                                data-i18n="events.detail.note" x-text="$t('events.detail.note')"></p>
                        </div>
                    </template>
                </div>

                <div class="border-t border-themed px-5 py-4">
                    <button type="button" @click="copyName()"
                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                        <x-icon name="copy" :size="16" />
                        <span data-i18n="events.detail.copy" x-text="$t('events.detail.copy')">Copiar nome do evento</span>
                    </button>
                </div>
            </aside>
        </div>
    </div>

    @push('scripts')
        <script>
            function eventsPage() {
                return {
                    search: '',
                    category: 'all',
                    selected: null,
                    page: 1,
                    perPage: 8,
                    sortKey: '',
                    sortDir: 'asc',

                    get period() {
                        return this.$store.explore.period;
                    },
                    get events() {
                        return this.$store.an.events;
                    },
                    get days() {
                        return window.anHelpers.periodDays(this.period);
                    },
                    get scale() {
                        return this.days / 30;
                    },
                    get base() {
                        return window.anHelpers.activeUsers(this.period);
                    },
                    get totalEvents() {
                        return window.anHelpers.totalVolume(this.events, this.period);
                    },
                    get filtered() {
                        return window.anHelpers.filterEvents(this.events, {
                            search: this.search,
                            category: this.category,
                        });
                    },
                    get rows() {
                        if (!this.sortKey) return this.filtered;
                        const dir = this.sortDir === 'asc' ? 1 : -1;
                        return [...this.filtered].sort((a, b) => {
                            const x = a[this.sortKey];
                            const y = b[this.sortKey];
                            if (typeof x === 'number' && typeof y === 'number') return (x - y) * dir;
                            return String(x).localeCompare(String(y)) * dir;
                        });
                    },
                    get pageCount() {
                        return Math.max(1, Math.ceil(this.rows.length / this.perPage));
                    },
                    get paged() {
                        const start = (Math.min(this.page, this.pageCount) - 1) * this.perPage;
                        return this.rows.slice(start, start + this.perPage);
                    },

                    toggleSort(key) {
                        if (this.sortKey !== key) {
                            this.sortKey = key;
                            this.sortDir = 'asc';
                        } else if (this.sortDir === 'asc') {
                            this.sortDir = 'desc';
                        } else {
                            this.sortKey = '';
                            this.sortDir = 'asc';
                        }
                        this.page = 1;
                    },
                    copyName() {
                        if (!this.selected) return;
                        this.$store.ui.notify(this.$t('events.detail.copied', { name: this.selected.name }), 'success');
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
