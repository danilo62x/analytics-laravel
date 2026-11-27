@php
    $crumbs = [
        ['key' => 'appNav.overview', 'fallback' => 'Visão geral', 'href' => route('dashboard'), 'icon' => 'dashboard'],
        ['key' => 'settings.title', 'fallback' => 'Configurações'],
    ];
    $input = 'focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body';
    $tabs = [
        ['labelKey' => 'settings.tabs.profile', 'icon' => 'user'],
        ['labelKey' => 'settings.tabs.project', 'icon' => 'folder'],
        ['labelKey' => 'settings.tabs.apiKeys', 'icon' => 'key'],
        ['labelKey' => 'settings.tabs.notifications', 'icon' => 'bell'],
        ['labelKey' => 'settings.tabs.appearance', 'icon' => 'sun'],
    ];
    $notificationKeys = ['alertFired', 'weeklyDigest', 'quotaWarning', 'newMember'];
@endphp
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="settingsPage()">
        <x-app.page-header title="settings.title" titleFallback="Configurações"
            subtitle="settings.subtitle" subtitleFallback="Perfil, projeto, chaves de API, notificações e aparência."
            :crumbs="$crumbs" />

        <div class="surface-card rounded-2xl border p-5 md:p-6">
            <div class="flex gap-1 overflow-x-auto border-b border-themed no-scrollbar" role="tablist">
                @foreach ($tabs as $i => $tabItem)
                    <button type="button" role="tab" @click="tab = {{ $i }}" :aria-selected="tab === {{ $i }}"
                        class="-mb-px inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition"
                        :class="tab === {{ $i }}
                            ? 'border-brand-500 text-brand-600 dark:text-brand-400'
                            : 'border-transparent text-muted hover:border-gray-300 hover:text-body dark:hover:border-gray-700'">
                        <x-icon name="{{ $tabItem['icon'] }}" :size="16" />
                        <span data-i18n="{{ $tabItem['labelKey'] }}" x-text="$t('{{ $tabItem['labelKey'] }}')"></span>
                    </button>
                @endforeach
            </div>

            <div class="pt-5 text-sm text-body" role="tabpanel">
                {{-- Perfil --}}
                <form x-show="tab === 0" @submit.prevent="saveProfile()" class="max-w-lg space-y-4">
                    <h3 class="font-semibold text-heading" data-i18n="settings.profile.title" x-text="$t('settings.profile.title')">Seus dados</h3>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="settings.profile.name" x-text="$t('settings.profile.name')">Nome</label>
                        <input x-model="name" class="{{ $input }}" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="settings.profile.email" x-text="$t('settings.profile.email')">E-mail</label>
                        <input type="email" x-model="email" class="{{ $input }}" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="settings.profile.role" x-text="$t('settings.profile.role')">Papel no projeto</label>
                        <input :value="$store.auth.user?.role ?? ''" disabled class="{{ $input }} opacity-60" />
                    </div>
                    <button type="submit" class="h-11 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
                        data-i18n="common.save" x-text="$t('common.save')">Salvar</button>
                </form>

                {{-- Projeto --}}
                <form x-show="tab === 1" x-cloak @submit.prevent="saveProject()" class="max-w-lg space-y-4">
                    <h3 class="font-semibold text-heading" data-i18n="settings.project.title" x-text="$t('settings.project.title')">Projeto ativo</h3>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading"
                            data-i18n="settings.project.name" x-text="$t('settings.project.name')">Nome do projeto</label>
                        <input x-model="project" class="{{ $input }}" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="settings.project.timezone" x-text="$t('settings.project.timezone')">Fuso horário</label>
                            <select x-model="timezone" class="{{ $input }}">
                                <option value="America/Sao_Paulo">America/Sao_Paulo (UTC-3)</option>
                                <option value="Europe/Lisbon">Europe/Lisbon (UTC+0)</option>
                                <option value="America/Mexico_City">America/Mexico_City (UTC-6)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="settings.project.sampling" x-text="$t('settings.project.sampling')">Amostragem</label>
                            <select x-model="sampling" class="{{ $input }}">
                                <option value="100">100%</option>
                                <option value="50">50%</option>
                                <option value="10">10%</option>
                            </select>
                            <p class="mt-1 text-xs text-muted" data-i18n="settings.project.samplingHint" x-text="$t('settings.project.samplingHint')"></p>
                        </div>
                    </div>
                    <button type="submit" class="h-11 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
                        data-i18n="common.save" x-text="$t('common.save')">Salvar</button>
                </form>

                {{-- Chaves de API --}}
                <div x-show="tab === 2" x-cloak class="space-y-4">
                    <div>
                        <h3 class="font-semibold text-heading" data-i18n="settings.apiKeys.title" x-text="$t('settings.apiKeys.title')">Chaves de API</h3>
                        <p class="mt-1 text-sm text-muted" data-i18n="settings.apiKeys.desc" x-text="$t('settings.apiKeys.desc')"></p>
                    </div>
                    <ul class="space-y-3">
                        <template x-for="key in apiKeys" :key="key.id">
                            <li class="flex flex-col gap-3 rounded-xl border border-themed p-4 sm:flex-row sm:items-center">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-medium text-heading" x-text="key.label"></p>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                                            :class="key.token.startsWith('sk_')
                                                ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500'
                                                : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                            x-text="key.token.startsWith('sk_') ? $t('settings.apiKeys.secret') : $t('settings.apiKeys.public')"></span>
                                    </div>
                                    <code class="mt-1 block text-xs text-muted"
                                        x-text="revealed === key.id ? key.token : key.token.slice(0, 8) + '••••••••••••'"></code>
                                    <p class="mt-1 text-xs text-muted"
                                        x-text="$t('settings.apiKeys.meta', { created: $date(key.createdAt), used: $date(key.lastUsedAt) })"></p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <button type="button" @click="revealed = revealed === key.id ? null : key.id"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-themed px-3 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <template x-if="revealed === key.id"><x-icon name="eye-off" :size="14" /></template>
                                        <template x-if="revealed !== key.id"><x-icon name="eye" :size="14" /></template>
                                        <span x-text="revealed === key.id ? $t('settings.apiKeys.hide') : $t('settings.apiKeys.reveal')"></span>
                                    </button>
                                    <button type="button" @click="$store.ui.notifySuccess($t('settings.apiKeys.copied'))"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-themed px-3 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <x-icon name="copy" :size="14" />
                                        <span data-i18n="common.copy" x-text="$t('common.copy')">Copiar</span>
                                    </button>
                                </div>
                            </li>
                        </template>
                    </ul>
                    <p class="rounded-lg bg-warning-50 px-3 py-2 text-xs text-warning-700 dark:bg-warning-500/10 dark:text-warning-500"
                        data-i18n="settings.apiKeys.warning" x-text="$t('settings.apiKeys.warning')"></p>
                </div>

                {{-- Notificações --}}
                <div x-show="tab === 3" x-cloak class="max-w-lg space-y-1">
                    <h3 class="mb-4 font-semibold text-heading" data-i18n="settings.notifications.title" x-text="$t('settings.notifications.title')"></h3>
                    @foreach ($notificationKeys as $key)
                        <div class="flex items-center justify-between border-b border-themed py-4 last:border-0">
                            <div class="pr-4">
                                <p class="text-sm font-medium text-heading"
                                    data-i18n="settings.notifications.{{ $key }}" x-text="$t('settings.notifications.{{ $key }}')"></p>
                                <p class="text-xs text-muted"
                                    data-i18n="settings.notifications.{{ $key }}Desc" x-text="$t('settings.notifications.{{ $key }}Desc')"></p>
                            </div>
                            <x-ui.switch-toggle checked="notifications.{{ $key }}"
                                onChange="notifications.{{ $key }} = !notifications.{{ $key }}; $store.ui.notifySuccess($t('settings.saved'))" />
                        </div>
                    @endforeach
                </div>

                {{-- Aparência --}}
                <div x-show="tab === 4" x-cloak class="max-w-lg space-y-6">
                    <div>
                        <h3 class="font-semibold text-heading" data-i18n="settings.appearance.title" x-text="$t('settings.appearance.title')"></h3>
                        <p class="mt-1 text-sm text-muted" data-i18n="settings.appearance.desc" x-text="$t('settings.appearance.desc')"></p>
                    </div>

                    <div class="flex items-center justify-between border-b border-themed pb-4">
                        <div>
                            <p class="text-sm font-medium text-heading" data-i18n="settings.appearance.darkMode" x-text="$t('settings.appearance.darkMode')"></p>
                            <p class="text-xs text-muted" data-i18n="settings.appearance.darkModeHint" x-text="$t('settings.appearance.darkModeHint')"></p>
                        </div>
                        <x-ui.switch-toggle checked="$store.ui.darkMode" onChange="$store.ui.toggleDarkMode()" />
                    </div>

                    <div>
                        <p class="mb-2 text-sm font-medium text-heading" data-i18n="settings.appearance.language" x-text="$t('settings.appearance.language')"></p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="lang in $store.ui.languages" :key="lang.code">
                                <button type="button" @click="$store.ui.setLang(lang.code); $store.ui.notifySuccess($t('settings.saved'))"
                                    class="inline-flex h-10 items-center gap-2 rounded-lg border px-4 text-sm font-medium transition"
                                    :class="$store.ui.lang === lang.code
                                        ? 'border-brand-500 bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400'
                                        : 'border-themed text-body hover:bg-gray-50 dark:hover:bg-gray-800'">
                                    <span aria-hidden="true" x-text="lang.flag"></span>
                                    <span x-text="lang.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="rounded-xl border border-themed p-4">
                        <p class="text-sm font-medium text-heading" data-i18n="settings.appearance.resetTitle" x-text="$t('settings.appearance.resetTitle')"></p>
                        <p class="mt-1 text-xs text-muted" data-i18n="settings.appearance.resetDesc" x-text="$t('settings.appearance.resetDesc')"></p>
                        <button type="button" @click="resetData()"
                            class="mt-3 inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                            <x-icon name="refresh-cw" :size="16" />
                            <span data-i18n="settings.appearance.resetCta" x-text="$t('settings.appearance.resetCta')">Restaurar</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <p class="mt-4 inline-flex items-center gap-2 text-xs text-muted">
            <x-icon name="info" :size="14" />
            <span data-i18n="auth.demoHint" x-text="$t('auth.demoHint')"></span>
        </p>
    </div>

    @push('scripts')
        <script>
            function settingsPage() {
                return {
                    tab: 0,
                    name: '',
                    email: '',
                    project: '',
                    timezone: 'America/Sao_Paulo',
                    sampling: '100',
                    revealed: null,
                    notifications: {
                        alertFired: true,
                        weeklyDigest: true,
                        quotaWarning: true,
                        newMember: false,
                    },

                    get apiKeys() {
                        return window.AN.apiKeys || [];
                    },

                    init() {
                        const user = this.$store.auth.user;
                        this.name = user?.name ?? '';
                        this.email = user?.email ?? '';
                        this.project = user?.project || 'Prisma — Produção';
                    },
                    saveProfile() {
                        this.$store.auth.updateProfile({ name: this.name, email: this.email });
                        this.$store.ui.notifySuccess(this.$t('settings.profile.saved'));
                    },
                    saveProject() {
                        this.$store.auth.updateProfile({ project: this.project });
                        this.$store.ui.notifySuccess(this.$t('settings.project.saved'));
                    },
                    resetData() {
                        this.$store.an.reset();
                        this.$store.ui.notifySuccess(this.$t('settings.appearance.resetDone'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
