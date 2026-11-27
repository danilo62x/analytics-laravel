@php
    use App\Support\AnData;

    $plans = AnData::plans();
    $subjects = ['demo', 'pricing', 'migration', 'support', 'other'];
    $channels = [
        ['icon' => 'mail', 'labelKey' => 'contact.channels.email', 'value' => 'contato@prisma.com'],
        ['icon' => 'phone', 'labelKey' => 'contact.channels.phone', 'value' => '+55 11 4003-7788'],
        ['icon' => 'map-pin', 'labelKey' => 'contact.channels.address', 'value' => 'Av. Faria Lima, 2200 — São Paulo, SP'],
        ['icon' => 'clock', 'labelKey' => 'contact.channels.hours', 'value' => 'Seg a sex, 9h às 19h (BRT)'],
    ];
    $input = 'focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3.5 text-sm text-body';
@endphp
<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:py-16 lg:px-8" x-data>
        <header class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-500"
                data-i18n="contact.eyebrow" x-text="$t('contact.eyebrow')">Contato</p>
            <h1 class="mt-2 font-bold text-heading text-title-sm sm:text-title-md" data-i18n="contact.title" x-text="$t('contact.title')"></h1>
            <p class="mt-3 text-muted" data-i18n="contact.subtitle" x-text="$t('contact.subtitle')"></p>
        </header>

        <div class="mt-10 grid gap-8 lg:grid-cols-5">
            <div class="lg:col-span-3">
                <div class="surface-card rounded-2xl border p-6 shadow-theme-sm md:p-8">
                    <form class="space-y-5" x-data="contactForm()" @submit.prevent="submit()" novalidate>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.name" x-text="$t('contact.form.name')">Seu nome</label>
                                <input x-model="form.name" @blur="touch('name')" placeholder="Marina Duarte" class="{{ $input }}" />
                                <p x-show="errors.name" x-cloak class="mt-1 text-xs text-error-500" x-text="errors.name"></p>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.email" x-text="$t('contact.form.email')">E-mail de trabalho</label>
                                <input type="email" x-model="form.email" @blur="touch('email')" placeholder="marina@empresa.com" class="{{ $input }}" />
                                <p x-show="errors.email" x-cloak class="mt-1 text-xs text-error-500" x-text="errors.email"></p>
                            </div>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.company" x-text="$t('contact.form.company')">Empresa</label>
                                <input x-model="form.company" @blur="touch('company')" placeholder="Empresa" class="{{ $input }}" />
                                <p x-show="errors.company" x-cloak class="mt-1 text-xs text-error-500" x-text="errors.company"></p>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.subject" x-text="$t('contact.form.subject')">Assunto</label>
                                <select x-model="form.subject" class="{{ $input }}">
                                    @foreach ($subjects as $s)
                                        <option value="{{ $s }}" x-text="$t('contact.subjects.{{ $s }}')"></option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.plan" x-text="$t('contact.form.plan')">Plano de interesse</label>
                                <select x-model="form.plan" class="{{ $input }}">
                                    <option value="" x-text="$t('contact.form.planPlaceholder')"></option>
                                    @foreach ($plans as $p)
                                        <option value="{{ $p['key'] }}" x-text="$t('plans.{{ $p['key'] }}.name')"></option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading"
                                    data-i18n="contact.form.volume" x-text="$t('contact.form.volume')">Eventos por mês</label>
                                <input type="number" min="0" x-model="form.volume" @blur="touch('volume')" placeholder="500000" class="{{ $input }}" />
                                <p class="mt-1 text-xs text-muted" data-i18n="contact.form.volumeHint" x-text="$t('contact.form.volumeHint')"></p>
                                <p x-show="errors.volume" x-cloak class="mt-1 text-xs text-error-500" x-text="errors.volume"></p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading"
                                data-i18n="contact.form.message" x-text="$t('contact.form.message')">Mensagem</label>
                            <textarea x-model="form.message" @blur="touch('message')" rows="5" :placeholder="$t('contact.form.messagePlaceholder')"
                                class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body"></textarea>
                            <p x-show="errors.message" x-cloak class="mt-1 text-xs text-error-500" x-text="errors.message"></p>
                        </div>

                        <div>
                            <label class="flex items-start gap-2 text-sm text-body">
                                <input type="checkbox" x-model="form.accept" @change="touch('accept')"
                                    class="mt-0.5 h-4 w-4 rounded border-themed accent-brand-500" />
                                <span data-i18n="contact.form.accept" x-text="$t('contact.form.accept')"></span>
                            </label>
                            <p x-show="errors.accept" x-cloak class="mt-1 text-xs text-error-500" x-text="errors.accept"></p>
                        </div>

                        <button type="submit" :disabled="sending"
                            class="inline-flex h-12 items-center gap-2 rounded-xl bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600 disabled:opacity-60">
                            <span data-i18n="contact.form.submit" x-text="$t('contact.form.submit')">Enviar mensagem</span>
                            <x-icon name="arrow-right" :size="18" />
                        </button>
                    </form>
                </div>
            </div>

            <aside class="space-y-4 lg:col-span-2">
                @foreach ($channels as $c)
                    <div class="surface-card flex gap-4 rounded-2xl border p-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                            <x-icon name="{{ $c['icon'] }}" :size="20" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs uppercase tracking-wider text-muted"
                                data-i18n="{{ $c['labelKey'] }}" x-text="$t('{{ $c['labelKey'] }}')"></p>
                            <p class="mt-1 text-sm font-medium text-heading">{{ $c['value'] }}</p>
                        </div>
                    </div>
                @endforeach

                <div class="surface-card rounded-2xl border p-5">
                    <p class="text-sm font-semibold text-heading" data-i18n="contact.sla.title" x-text="$t('contact.sla.title')"></p>
                    <p class="mt-1 text-sm text-muted" data-i18n="contact.sla.desc" x-text="$t('contact.sla.desc')"></p>
                    <ul class="mt-4 space-y-2 text-sm text-body">
                        @foreach (['first', 'demo', 'migration'] as $key)
                            <li class="flex items-start gap-2">
                                <x-icon name="clock" :size="16" class="mt-0.5 shrink-0 text-brand-500" />
                                <span data-i18n="contact.sla.items.{{ $key }}" x-text="$t('contact.sla.items.{{ $key }}')"></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </aside>
        </div>
    </div>

    @push('scripts')
        <script>
            function contactForm() {
                const EMPTY = {
                    name: '', email: '', company: '', subject: 'demo',
                    plan: '', volume: '', message: '', accept: false,
                };
                return {
                    form: { ...EMPTY },
                    touched: {},
                    sending: false,

                    // Mesmas regras do schema Yup do gêmeo em React.
                    validate() {
                        const t = this.$t;
                        const f = this.form;
                        const out = {};
                        if (!f.name.trim()) out.name = t('validation.required');
                        else if (f.name.trim().length < 3) out.name = t('validation.min', { min: 3 });
                        if (!f.email.trim()) out.email = t('validation.required');
                        else if (!/.+@.+\..+/.test(f.email)) out.email = t('validation.email');
                        if (!f.company.trim()) out.company = t('validation.required');
                        if (!f.subject) out.subject = t('validation.required');
                        if (f.volume === '' || f.volume === null) out.volume = t('validation.required');
                        else if (!Number.isFinite(Number(f.volume)) || Number(f.volume) < 0) out.volume = t('validation.number');
                        if (!f.message.trim()) out.message = t('validation.required');
                        else if (f.message.trim().length < 20) out.message = t('validation.min', { min: 20 });
                        if (!f.accept) out.accept = t('validation.accept');
                        return out;
                    },
                    get errors() {
                        const all = this.validate();
                        const shown = {};
                        Object.keys(all).forEach((k) => {
                            if (this.touched[k]) shown[k] = all[k];
                        });
                        return shown;
                    },
                    touch(field) {
                        this.touched = { ...this.touched, [field]: true };
                    },
                    submit() {
                        const all = this.validate();
                        if (Object.keys(all).length > 0) {
                            const touched = {};
                            Object.keys(all).forEach((k) => (touched[k] = true));
                            this.touched = { ...this.touched, ...touched };
                            return;
                        }
                        this.sending = true;
                        this.$store.ui.notifySuccess(this.$t('contact.success'));
                        this.form = { ...EMPTY };
                        this.touched = {};
                        this.sending = false;
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
