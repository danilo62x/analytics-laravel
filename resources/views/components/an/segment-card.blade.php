@props([
    'segment' => 'segment',
    'applied' => 'false',
    'onEdit' => '',
    'onDuplicate' => '',
    'onRemove' => '',
    'onApply' => '',
])
{{-- Todos os props são expressões Alpine avaliadas no escopo do pai. --}}
<article class="surface-card flex flex-col rounded-2xl border p-5 shadow-theme-sm">
    <header class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="truncate text-base font-semibold text-heading" x-text="{{ $segment }}.name"></h3>
            <p class="mt-1 text-xs text-muted" x-text="$t('segments.createdAt', { date: $date({{ $segment }}.createdAt) })"></p>
        </div>
        <template x-if="{{ $applied }}">
            <x-ui.badge color="brand" icon="check">
                <span data-i18n="segments.applied" x-text="$t('segments.applied')">Aplicado</span>
            </x-ui.badge>
        </template>
    </header>

    <p class="mt-3 line-clamp-2 text-sm text-muted" x-text="{{ $segment }}.description"></p>

    <ul class="mt-4 space-y-1.5">
        <template x-for="(condition, i) in {{ $segment }}.conditions" :key="i">
            <li class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="rounded bg-gray-100 px-1.5 py-0.5 font-medium text-body dark:bg-gray-800"
                    x-text="$t('segmentProperties.' + condition.property)"></span>
                <span class="text-muted" x-text="$t('operators.' + condition.operator)"></span>
                <span class="rounded bg-brand-50 px-1.5 py-0.5 font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-400"
                    x-text="condition.value || '—'"></span>
            </li>
        </template>
    </ul>

    <div class="mt-5 flex items-end justify-between border-t border-themed pt-4">
        <div>
            <p class="text-xs text-muted" data-i18n="segments.estimated" x-text="$t('segments.estimated')">Audiência estimada</p>
            <p class="text-xl font-bold text-heading" x-text="$number({{ $segment }}.estimatedUsers)"></p>
            <p class="text-xs text-muted"
                x-text="$t('segments.shareOfBase', { share: $percent($anH('segmentShare', {{ $segment }})) })"></p>
        </div>
        <div class="flex items-center gap-1">
            <button type="button" @click="{{ $onApply }}"
                :title="({{ $applied }}) ? $t('segments.clear') : $t('segments.apply')"
                class="flex h-9 w-9 items-center justify-center rounded-lg border border-themed transition"
                :class="({{ $applied }}) ? 'text-brand-500' : 'text-muted hover:text-heading'">
                <x-icon name="filter" :size="16" />
            </button>
            <button type="button" @click="{{ $onDuplicate }}" :title="$t('common.duplicate')"
                class="flex h-9 w-9 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-heading">
                <x-icon name="copy" :size="16" />
            </button>
            <button type="button" @click="{{ $onEdit }}" :title="$t('common.edit')"
                class="flex h-9 w-9 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-heading">
                <x-icon name="edit" :size="16" />
            </button>
            <button type="button" @click="{{ $onRemove }}" :title="$t('common.remove')"
                class="flex h-9 w-9 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-error-500">
                <x-icon name="trash" :size="16" />
            </button>
        </div>
    </div>
</article>
