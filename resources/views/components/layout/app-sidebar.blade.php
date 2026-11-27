@php($sections = [
    ['titleKey' => 'appNav.explore', 'title' => 'Exploração', 'items' => [
        ['route' => 'dashboard', 'pattern' => 'dashboard', 'labelKey' => 'appNav.overview', 'label' => 'Visão geral', 'icon' => 'dashboard'],
        ['route' => 'app.funnel', 'pattern' => 'app.funnel', 'labelKey' => 'appNav.funnel', 'label' => 'Funil', 'icon' => 'filter'],
        ['route' => 'app.cohorts', 'pattern' => 'app.cohorts', 'labelKey' => 'appNav.cohorts', 'label' => 'Coortes', 'icon' => 'grid'],
        ['route' => 'app.events', 'pattern' => 'app.events', 'labelKey' => 'appNav.events', 'label' => 'Eventos', 'icon' => 'activity'],
    ]],
    ['titleKey' => 'appNav.data', 'title' => 'Dados', 'items' => [
        ['route' => 'app.segments', 'pattern' => 'app.segments', 'labelKey' => 'appNav.segments', 'label' => 'Segmentos', 'icon' => 'users'],
        ['route' => 'app.reports', 'pattern' => 'app.reports', 'labelKey' => 'appNav.reports', 'label' => 'Relatórios', 'icon' => 'file-text'],
        ['route' => 'app.alerts', 'pattern' => 'app.alerts', 'labelKey' => 'appNav.alerts', 'label' => 'Alertas', 'icon' => 'bell'],
    ]],
    ['titleKey' => 'appNav.settingsSection', 'title' => 'Conta', 'items' => [
        ['route' => 'app.settings', 'pattern' => 'app.settings', 'labelKey' => 'appNav.settings', 'label' => 'Configurações', 'icon' => 'settings'],
    ]],
])
<aside x-data
    :style="`width: ${$store.ui.sidebarCollapsed ? '90px' : '280px'}`"
    class="surface-sidebar fixed left-0 top-0 z-50 flex h-screen flex-col overflow-y-hidden border-r px-4 transition-[transform,width] duration-300 lg:static lg:translate-x-0"
    :class="$store.ui.sidebarMobileOpen ? 'translate-x-0' : '-translate-x-full'">

    <div class="flex items-center pt-7 pb-6" :class="$store.ui.sidebarCollapsed ? 'justify-center' : 'justify-between'">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-500 text-white shadow-theme-sm">
                <x-icon name="activity" :size="18" />
            </span>
            <span x-show="!$store.ui.sidebarCollapsed" data-brand-text class="text-lg font-semibold text-heading"
                data-i18n="brand" x-text="$t('brand')">Prisma Analytics</span>
        </a>
        <button type="button" x-show="!$store.ui.sidebarCollapsed" @click="$store.ui.toggleSidebar()"
            class="is-sidebar-inactive hidden h-8 w-8 items-center justify-center rounded-lg border border-themed lg:flex"
            :title="$t('appNav.collapse')">
            <x-icon name="chevron-right" :size="14" class="rotate-180" />
        </button>
    </div>

    <div class="flex flex-col gap-5 overflow-y-auto no-scrollbar pb-4">
        @foreach ($sections as $section)
            <nav>
                <h3 x-show="!$store.ui.sidebarCollapsed" class="mb-2 px-2 text-[11px] font-semibold uppercase tracking-wider text-muted"
                    data-i18n="{{ $section['titleKey'] }}" x-text="$t('{{ $section['titleKey'] }}')">{{ $section['title'] }}</h3>
                <ul class="flex flex-col gap-1">
                    @foreach ($section['items'] as $item)
                        @php($active = request()->routeIs($item['pattern']))
                        <li>
                            <a href="{{ route($item['route']) }}"
                                @click="$store.ui.toggleSidebarMobile(false)"
                                :title="$store.ui.sidebarCollapsed ? $t('{{ $item['labelKey'] }}') : null"
                                class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors {{ $active ? 'is-sidebar-active' : 'is-sidebar-inactive' }}"
                                :class="$store.ui.sidebarCollapsed ? 'justify-center' : ''">
                                <x-icon name="{{ $item['icon'] }}" :size="20" />
                                <span x-show="!$store.ui.sidebarCollapsed" class="flex-1"
                                    data-i18n="{{ $item['labelKey'] }}" x-text="$t('{{ $item['labelKey'] }}')">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endforeach
    </div>

    <div class="mt-auto space-y-3 border-t border-themed py-4">
        <div x-show="!$store.ui.sidebarCollapsed" class="rounded-xl bg-brand-50 p-4 dark:bg-brand-500/10">
            <p class="text-xs font-medium text-muted" data-i18n="appNav.proTitle" x-text="$t('appNav.proTitle')">Construtor de funil</p>
            <p class="mt-0.5 text-sm font-semibold text-heading" data-i18n="appNav.proDesc" x-text="$t('appNav.proDesc')">Descubra onde o usuário trava</p>
            <a href="{{ route('app.funnel') }}"
                class="mt-3 flex h-9 w-full items-center justify-center rounded-lg bg-brand-500 text-xs font-medium text-white transition hover:bg-brand-600"
                data-i18n="appNav.openFunnel" x-text="$t('appNav.openFunnel')">Abrir funil</a>
        </div>
        <form method="POST" action="{{ route('logout') }}" @submit="$store.auth.logout()">
            @csrf
            <button type="submit"
                :title="$store.ui.sidebarCollapsed ? $t('appNav.logout') : null"
                class="is-sidebar-inactive group flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                :class="$store.ui.sidebarCollapsed ? 'justify-center' : ''">
                <x-icon name="logout" :size="20" />
                <span x-show="!$store.ui.sidebarCollapsed" data-i18n="appNav.logout" x-text="$t('appNav.logout')">Sair</span>
            </button>
        </form>
    </div>
</aside>
