@props(['member' => []])
<article class="surface-card rounded-2xl border p-6 text-center shadow-theme-sm" x-data>
    <div class="flex justify-center">
        <x-ui.avatar :src="$member['avatar']" :name="$member['name']" size="xl" />
    </div>
    <h3 class="mt-4 text-base font-semibold text-heading">{{ $member['name'] }}</h3>
    <p class="mt-0.5 text-sm text-brand-600 dark:text-brand-400"
        data-i18n="{{ $member['roleKey'] }}" x-text="$t('{{ $member['roleKey'] }}')"></p>
    <p class="mt-3 text-sm text-muted"
        data-i18n="{{ $member['bioKey'] }}" x-text="$t('{{ $member['bioKey'] }}')"></p>
</article>
