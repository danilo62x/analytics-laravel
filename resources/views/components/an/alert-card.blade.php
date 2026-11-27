@props([
    'rule' => 'rule',
    'onToggle' => '',
    'onEdit' => '',
    'onRemove' => '',
])
{{-- Todos os props são expressões Alpine avaliadas no escopo do pai. --}}
@php($channelIcons = ['email' => 'mail', 'slack' => 'slack', 'webhook' => 'link'])
<article class="surface-card rounded-2xl border p-5 shadow-theme-sm">
    <header class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="truncate text-base font-semibold text-heading" x-text="{{ $rule }}.name"></h3>
            <p class="mt-1 text-sm text-muted" x-text="$t('alerts.ruleSummary', {
                metric: $t('metrics.' + {{ $rule }}.metric),
                operator: $t('alertOperators.' + {{ $rule }}.operator),
                value: $anH('formatMetricValue', {{ $rule }}.threshold, $anH('metricUnit', {{ $rule }}.metric)),
            })"></p>
        </div>
        <x-ui.switch-toggle :checked="$rule . '.active'" :onChange="$onToggle" />
    </header>

    <div class="mt-4 flex flex-wrap items-center gap-2">
        @foreach ($channelIcons as $channel => $icon)
            <template x-if="{{ $rule }}.channel === '{{ $channel }}'">
                <x-ui.badge color="gray" :icon="$icon">
                    <span data-i18n="alertChannels.{{ $channel }}" x-text="$t('alertChannels.{{ $channel }}')"></span>
                </x-ui.badge>
            </template>
        @endforeach

        <template x-if="{{ $rule }}.active">
            <x-ui.badge color="success" :dot="true">
                <span data-i18n="alerts.active" x-text="$t('alerts.active')">Ativa</span>
            </x-ui.badge>
        </template>
        <template x-if="!{{ $rule }}.active">
            <x-ui.badge color="gray" :dot="true">
                <span data-i18n="alerts.paused" x-text="$t('alerts.paused')">Pausada</span>
            </x-ui.badge>
        </template>

        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
            :class="{{ $rule }}.triggers.length > 0
                ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500'
                : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
            x-text="$t('alerts.triggerCount', { value: {{ $rule }}.triggers.length })"></span>
    </div>

    <p class="mt-4 rounded-lg bg-gray-50 px-3 py-2 text-xs text-muted dark:bg-gray-800/60"
        x-text="{{ $rule }}.triggers.length > 0
            ? $t('alerts.lastTrigger', {
                date: $date({{ $rule }}.triggers[0].at),
                value: $anH('formatMetricValue', {{ $rule }}.triggers[0].value, $anH('metricUnit', {{ $rule }}.metric)),
              })
            : $t('alerts.neverTriggered')"></p>

    <div class="mt-4 flex items-center justify-end gap-1 border-t border-themed pt-4">
        <button type="button" @click="{{ $onEdit }}"
            class="inline-flex items-center gap-1.5 rounded-lg border border-themed px-3 py-1.5 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
            <x-icon name="edit" :size="14" />
            <span data-i18n="common.edit" x-text="$t('common.edit')">Editar</span>
        </button>
        <button type="button" @click="{{ $onRemove }}"
            class="inline-flex items-center gap-1.5 rounded-lg border border-themed px-3 py-1.5 text-xs font-medium text-error-600 transition hover:bg-error-50 dark:hover:bg-error-500/10">
            <x-icon name="trash" :size="14" />
            <span data-i18n="common.remove" x-text="$t('common.remove')">Excluir</span>
        </button>
    </div>
</article>
