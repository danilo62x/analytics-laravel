@php
    use App\Support\AnData;

    $team = AnData::team();
    $milestones = ['2019', '2021', '2023', '2026'];
    $privacy = ['ownership', 'noResale', 'anonymous', 'residency', 'deletion'];
    $pillars = ['mission', 'method', 'promise'];
@endphp
<x-layout.public :pageTitle="$pageTitle ?? null">
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8" x-data>
        <header class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="about.eyebrow" x-text="$t('about.eyebrow')">Sobre</p>
            <h1 class="mt-2 font-bold text-heading text-title-sm sm:text-title-md" data-i18n="about.title" x-text="$t('about.title')"></h1>
            <p class="mt-4 text-muted" data-i18n="about.subtitle" x-text="$t('about.subtitle')"></p>
        </header>

        <div class="mt-10 grid gap-6 lg:grid-cols-3">
            @foreach ($pillars as $key)
                <article class="surface-card rounded-2xl border p-6 shadow-theme-sm">
                    <h2 class="text-base font-semibold text-heading"
                        data-i18n="about.pillars.{{ $key }}.title" x-text="$t('about.pillars.{{ $key }}.title')"></h2>
                    <p class="mt-2 text-sm text-muted"
                        data-i18n="about.pillars.{{ $key }}.desc" x-text="$t('about.pillars.{{ $key }}.desc')"></p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- História --}}
    <section class="border-y border-themed bg-gray-50 dark:bg-gray-900/40" x-data>
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <h2 class="text-xl font-bold text-heading" data-i18n="about.history.title" x-text="$t('about.history.title')"></h2>
            <ol class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($milestones as $year)
                    <li class="surface-card relative rounded-2xl border p-5">
                        <span class="text-sm font-bold text-brand-500">{{ $year }}</span>
                        <p class="mt-2 text-sm font-medium text-heading"
                            data-i18n="about.history.{{ $year }}.title" x-text="$t('about.history.{{ $year }}.title')"></p>
                        <p class="mt-1.5 text-sm text-muted"
                            data-i18n="about.history.{{ $year }}.desc" x-text="$t('about.history.{{ $year }}.desc')"></p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Time --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8" x-data>
        <h2 class="text-xl font-bold text-heading" data-i18n="about.team.title" x-text="$t('about.team.title')"></h2>
        <p class="mt-2 max-w-2xl text-sm text-muted" data-i18n="about.team.subtitle" x-text="$t('about.team.subtitle')"></p>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($team as $member)
                <x-an.team-card :member="$member" />
            @endforeach
        </div>
    </section>

    {{-- Privacidade --}}
    <section class="border-t border-themed surface-card" x-data>
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                    <x-icon name="shield-check" :size="24" />
                </span>
                <h2 class="mt-4 text-xl font-bold text-heading" data-i18n="about.privacy.title" x-text="$t('about.privacy.title')"></h2>
                <p class="mt-3 text-muted" data-i18n="about.privacy.desc" x-text="$t('about.privacy.desc')"></p>
                <a href="{{ route('contact') }}"
                    class="mt-6 inline-flex h-11 items-center gap-2 rounded-xl border border-themed px-5 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                    <span data-i18n="about.privacy.cta" x-text="$t('about.privacy.cta')">Falar com o time</span>
                    <x-icon name="arrow-right" :size="16" />
                </a>
            </div>
            <ul class="space-y-3">
                @foreach ($privacy as $key)
                    <li class="flex gap-3 rounded-xl border border-themed p-4">
                        <x-icon name="check-circle" :size="20" class="mt-0.5 shrink-0 text-success-500" />
                        <div>
                            <p class="text-sm font-medium text-heading"
                                data-i18n="about.privacy.items.{{ $key }}.title" x-text="$t('about.privacy.items.{{ $key }}.title')"></p>
                            <p class="mt-1 text-sm text-muted"
                                data-i18n="about.privacy.items.{{ $key }}.desc" x-text="$t('about.privacy.items.{{ $key }}.desc')"></p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
</x-layout.public>
