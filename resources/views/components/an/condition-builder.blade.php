@props([
    'conditions' => 'draft.conditions',
    'onPatch' => 'patchCondition',
    'onRemove' => 'removeCondition',
    'onAdd' => 'addCondition',
])
{{-- Construtor de condições do segmento: propriedade, operador e valor.
     Os handlers são nomes de métodos do escopo pai. --}}
@php
    $operators = ['eq', 'neq', 'contains', 'gt', 'lt'];
    $properties = \App\Support\AnData::SEGMENT_PROPERTIES;
    $control = 'focus-ring h-10 rounded-lg border border-themed bg-transparent px-3 text-sm text-body';
@endphp
<div class="space-y-3">
    <p x-show="{{ $conditions }}.length === 0" x-cloak
        class="rounded-lg border border-dashed border-themed px-4 py-6 text-center text-sm text-muted"
        data-i18n="segments.builder.empty" x-text="$t('segments.builder.empty')">Sem condição: o segmento pega a base inteira.</p>

    <template x-for="(condition, index) in {{ $conditions }}" :key="index">
        <div class="flex flex-wrap items-center gap-2">
            <span class="w-14 shrink-0 text-xs font-medium uppercase tracking-wider text-muted"
                x-text="index === 0 ? $t('segments.builder.where') : $t('segments.builder.and')"></span>
            <select :aria-label="$t('segments.builder.property')" :value="condition.property"
                @change="{{ $onPatch }}(index, { property: $event.target.value })"
                class="{{ $control }} min-w-40 flex-1">
                @foreach ($properties as $p)
                    <option value="{{ $p }}" x-text="$t('segmentProperties.{{ $p }}')"></option>
                @endforeach
            </select>
            <select :aria-label="$t('segments.builder.operator')" :value="condition.operator"
                @change="{{ $onPatch }}(index, { operator: $event.target.value })"
                class="{{ $control }} w-40">
                @foreach ($operators as $op)
                    <option value="{{ $op }}" x-text="$t('operators.{{ $op }}')"></option>
                @endforeach
            </select>
            <input :aria-label="$t('segments.builder.value')" :value="condition.value"
                @input="{{ $onPatch }}(index, { value: $event.target.value })"
                :placeholder="$t('segments.builder.valuePlaceholder')"
                class="{{ $control }} min-w-32 flex-1" />
            <button type="button" @click="{{ $onRemove }}(index)" :aria-label="$t('common.remove')"
                class="flex h-10 w-10 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-error-500">
                <x-icon name="trash" :size="16" />
            </button>
        </div>
    </template>

    <button type="button" @click="{{ $onAdd }}()"
        class="inline-flex items-center gap-2 rounded-lg border border-dashed border-themed px-3 py-2 text-sm font-medium text-brand-600 transition hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/10">
        <x-icon name="plus" :size="16" />
        <span data-i18n="segments.builder.add" x-text="$t('segments.builder.add')">Adicionar condição</span>
    </button>
</div>
