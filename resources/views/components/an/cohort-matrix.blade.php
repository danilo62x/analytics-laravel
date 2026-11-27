@props([
    'rows' => '[]',
    'mode' => "'percent'",
])
{{-- Matriz de retenção desenhada com grid + divs e cor por intensidade
     (rgba(70,95,255,α)) — nada de heatmap de biblioteca, para que os gêmeos em
     HTML puro consigam espelhar a mesma tela. $rows/$mode são expressões Alpine. --}}
<div class="overflow-x-auto" x-data="{
        get matrixRows() { return {{ $rows }} || []; },
        get matrixMode() { return {{ $mode }}; },
        get weeks() { return this.matrixRows.length ? Math.max(...this.matrixRows.map((r) => r.retention.length)) : 0; },
        get weekIndexes() { return Array.from({ length: this.weeks }, (_, i) => i); },
        get columns() { return `168px 76px repeat(${this.weeks}, minmax(0, 1fr))`; },
        cellColor(pct) { return window.anHelpers.cohortCellColor(pct); },
        cellUsers(row, w) { return window.anHelpers.cohortUsers(row, w); },
        isDark(pct) { return pct !== undefined && window.anHelpers.cellIntensity(pct) > 0.55; },
    }">
    <div class="min-w-[720px]">
        {{-- Cabeçalho --}}
        <div class="grid gap-1 text-xs text-muted" :style="`grid-template-columns: ${columns}`">
            <span class="px-2 py-2 font-medium" data-i18n="cohorts.table.cohort" x-text="$t('cohorts.table.cohort')">Coorte</span>
            <span class="px-2 py-2 text-right font-medium" data-i18n="cohorts.table.size" x-text="$t('cohorts.table.size')">Tamanho</span>
            <template x-for="w in weekIndexes" :key="w">
                <span class="px-1 py-2 text-center font-medium" x-text="$t('cohorts.table.week', { n: w })"></span>
            </template>
        </div>

        {{-- Linhas --}}
        <div class="space-y-1">
            <template x-for="row in matrixRows" :key="row.cohort">
                <div class="grid items-stretch gap-1" :style="`grid-template-columns: ${columns}`">
                    <span class="flex items-center px-2 text-sm text-body" x-text="$date(row.cohort)"></span>
                    <span class="flex items-center justify-end px-2 text-sm font-medium text-heading" x-text="$number(row.size)"></span>
                    <template x-for="w in weekIndexes" :key="w">
                        <span
                            :style="`background-color: ${cellColor(row.retention[w])}`"
                            :title="row.retention[w] !== undefined
                                ? $t('cohorts.cellTitle', { users: $number(cellUsers(row, w)), pct: $percent(row.retention[w]) })
                                : $t('cohorts.pending')"
                            class="flex h-11 items-center justify-center rounded-md text-xs font-medium"
                            :class="row.retention[w] === undefined
                                ? 'border border-dashed border-themed text-gray-300 dark:text-gray-700'
                                : (isDark(row.retention[w]) ? 'text-white' : 'text-heading')"
                            x-text="row.retention[w] === undefined
                                ? '·'
                                : (matrixMode === 'percent' ? $percent(row.retention[w], 0) : $number(cellUsers(row, w)))"></span>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
