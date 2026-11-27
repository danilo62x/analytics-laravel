@php($links = [
    ['route' => 'features', 'key' => 'nav.features', 'label' => 'Recursos'],
    ['route' => 'pricing', 'key' => 'nav.pricing', 'label' => 'Preços'],
    ['route' => 'register', 'key' => 'nav.trial', 'label' => 'Testar grátis'],
    ['route' => 'about', 'key' => 'nav.about', 'label' => 'Sobre'],
    ['route' => 'contact', 'key' => 'nav.contact', 'label' => 'Contato'],
])
<footer class="border-t border-themed surface-card" x-data>
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col items-start justify-between gap-8 lg:flex-row">
            <div class="max-w-sm">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-500 text-white">
                        <x-icon name="activity" :size="18" />
                    </span>
                    <span class="text-lg font-bold text-heading" data-i18n="brand" x-text="$t('brand')">Prisma Analytics</span>
                </a>
                <p class="mt-4 text-sm text-muted" data-i18n="landing.footer.tagline" x-text="$t('landing.footer.tagline')">Analytics de produto sem amostragem: funil, coortes, retenção e alertas no mesmo lugar.</p>
            </div>
            <div class="flex flex-wrap gap-x-10 gap-y-2 text-sm">
                @foreach ($links as $l)
                    <a href="{{ route($l['route']) }}" class="text-muted transition hover:text-brand-600"
                        data-i18n="{{ $l['key'] }}" x-text="$t('{{ $l['key'] }}')">{{ $l['label'] }}</a>
                @endforeach
            </div>
        </div>
        <div class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-themed pt-6 sm:flex-row">
            <p class="text-xs text-muted">
                © {{ date('Y') }} <span data-i18n="brand" x-text="$t('brand')">Prisma Analytics</span>.
                <span data-i18n="landing.footer.rights" x-text="$t('landing.footer.rights')">Todos os direitos reservados.</span>
            </p>
            <div class="flex items-center gap-3">
                @foreach (['github', 'slack', 'globe'] as $icon)
                    <a href="#" aria-label="{{ $icon }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full border border-themed text-muted transition hover:text-brand-500">
                        <x-icon name="{{ $icon }}" :size="16" />
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</footer>
