@props([
    'feature' => [],
    'compact' => false,
])
{{-- $feature é um bloco de App\Support\AnData::features(). --}}
<article class="surface-card h-full rounded-2xl border p-6 shadow-theme-sm" x-data>
    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
        <x-icon name="{{ $feature['icon'] }}" :size="22" />
    </span>
    <h3 class="mt-4 text-lg font-semibold text-heading"
        data-i18n="features.{{ $feature['key'] }}.title" x-text="$t('features.{{ $feature['key'] }}.title')"></h3>
    <p class="mt-2 text-sm text-muted"
        data-i18n="features.{{ $feature['key'] }}.desc" x-text="$t('features.{{ $feature['key'] }}.desc')"></p>
    @unless ($compact)
        <ul class="mt-4 space-y-2">
            @for ($i = 0; $i < $feature['bullets']; $i++)
                <li class="flex items-start gap-2 text-sm text-body">
                    <x-icon name="check-circle" :size="16" class="mt-0.5 text-success-500" />
                    <span data-i18n="features.{{ $feature['key'] }}.bullets.{{ $i }}"
                        x-text="$t('features.{{ $feature['key'] }}.bullets.{{ $i }}')"></span>
                </li>
            @endfor
        </ul>
    @endunless
</article>
