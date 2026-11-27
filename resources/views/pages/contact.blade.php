{{-- Porte de src/pages/public/ContactPage.tsx — formulário validado no
     cliente, com as mesmas regras do schema Yup do React. --}}
@php
    $subjects = ['financial', 'booking', 'maintenance', 'security', 'other'];
    $channelIcons = ['office' => 'briefcase', 'concierge' => 'door', 'emergency' => 'alert-triangle'];
    $control = 'focus-ring w-full rounded-lg border bg-transparent px-3.5 py-2.5 text-sm text-body placeholder:text-muted';
@endphp
<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16" x-data="contactPage()">
        <header class="max-w-2xl">
            <h1 class="text-title-sm font-bold text-heading sm:text-title-md" x-text="$t('contact.title')"></h1>
            <p class="mt-3 text-sm text-muted sm:text-base" x-text="$t('contact.subtitle')"></p>
        </header>

        <div class="mt-10 grid gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <div class="surface-card rounded-2xl border p-6 shadow-theme-sm md:p-8">
                    <h2 class="text-lg font-semibold text-heading" x-text="$t('contact.formTitle')"></h2>

                    <form class="mt-6 space-y-5" @submit.prevent="submit()" novalidate>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="min-w-0">
                                <label class="mb-1.5 block text-sm font-medium text-heading" for="ct-name" x-text="$t('contact.name')"></label>
                                <input id="ct-name" x-model="values.name" @blur="touch('name')" autocomplete="name" class="{{ $control }}"
                                    :class="error('name') ? 'border-error-400' : 'border-themed'" />
                                <template x-if="error('name')">
                                    <p class="mt-1 text-xs text-error-500" x-text="error('name')"></p>
                                </template>
                            </div>
                            <div class="min-w-0">
                                <label class="mb-1.5 block text-sm font-medium text-heading" for="ct-email" x-text="$t('contact.email')"></label>
                                <input id="ct-email" type="email" x-model="values.email" @blur="touch('email')" autocomplete="email" class="{{ $control }}"
                                    :class="error('email') ? 'border-error-400' : 'border-themed'" />
                                <template x-if="error('email')">
                                    <p class="mt-1 text-xs text-error-500" x-text="error('email')"></p>
                                </template>
                            </div>
                            <div class="min-w-0">
                                <label class="mb-1.5 block text-sm font-medium text-heading" for="ct-phone" x-text="$t('contact.phone')"></label>
                                <input id="ct-phone" x-model="values.phone" @blur="touch('phone')" autocomplete="tel" class="{{ $control }}"
                                    :class="error('phone') ? 'border-error-400' : 'border-themed'" />
                                <template x-if="error('phone')">
                                    <p class="mt-1 text-xs text-error-500" x-text="error('phone')"></p>
                                </template>
                            </div>
                            <div class="min-w-0">
                                <label class="mb-1.5 block text-sm font-medium text-heading" for="ct-unit" x-text="$t('contact.unit')"></label>
                                <input id="ct-unit" x-model="values.unit" @blur="touch('unit')" :placeholder="$t('contact.unitPlaceholder')" class="{{ $control }}"
                                    :class="error('unit') ? 'border-error-400' : 'border-themed'" />
                                <template x-if="error('unit')">
                                    <p class="mt-1 text-xs text-error-500" x-text="error('unit')"></p>
                                </template>
                            </div>
                        </div>

                        <div class="min-w-0">
                            <label class="mb-1.5 block text-sm font-medium text-heading" for="ct-subject" x-text="$t('contact.subject')"></label>
                            <select id="ct-subject" x-model="values.subject" @blur="touch('subject')" class="{{ $control }}"
                                :class="error('subject') ? 'border-error-400' : 'border-themed'">
                                @foreach ($subjects as $s)
                                    <option value="{{ $s }}" x-text="$t('contact.subjects.{{ $s }}')"></option>
                                @endforeach
                            </select>
                        </div>

                        <div class="min-w-0">
                            <label class="mb-1.5 block text-sm font-medium text-heading" for="ct-message" x-text="$t('contact.message')"></label>
                            <textarea id="ct-message" rows="5" x-model="values.message" @blur="touch('message')" class="{{ $control }}"
                                :class="error('message') ? 'border-error-400' : 'border-themed'"></textarea>
                            <template x-if="error('message')">
                                <p class="mt-1 text-xs text-error-500" x-text="error('message')"></p>
                            </template>
                        </div>

                        <div class="min-w-0">
                            <label class="flex cursor-pointer items-start gap-2.5">
                                <input type="checkbox" x-model="values.accept" @change="touch('accept')"
                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-themed accent-brand-500" />
                                <span class="min-w-0 text-sm text-body" x-text="$t('auth.terms')"></span>
                            </label>
                            <template x-if="error('accept')">
                                <p class="mt-1 text-xs text-error-500" x-text="error('accept')"></p>
                            </template>
                        </div>

                        <button type="submit" :disabled="submitting"
                            class="focus-ring flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-500 text-sm font-semibold text-white transition hover:bg-brand-600 disabled:opacity-60">
                            <x-icon name="send" :size="16" />
                            <span x-text="submitting ? $t('contact.sending') : $t('contact.send')"></span>
                        </button>
                    </form>
                </div>
            </div>

            <aside class="space-y-6">
                <div class="surface-card rounded-2xl border p-6 shadow-theme-sm">
                    <h2 class="text-sm font-semibold tracking-wider text-muted uppercase" x-text="$t('contact.channelsTitle')"></h2>
                    <ul class="mt-4 space-y-5">
                        <template x-for="channel in ['office', 'concierge', 'emergency']" :key="channel">
                            <li class="flex gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                    <x-ui.icon-dyn expr="({ office: 'briefcase', concierge: 'door', emergency: 'alert-triangle' })[channel]"
                                        :names="['briefcase', 'door', 'alert-triangle']" :size="18" />
                                </span>
                                <div>
                                    <p class="text-sm font-medium text-heading" x-text="$t('contact.channels.' + channel + '.name')"></p>
                                    <p class="mt-0.5 text-xs text-muted" x-text="$t('contact.channels.' + channel + '.desc')"></p>
                                </div>
                            </li>
                        </template>
                    </ul>
                </div>

                <div class="surface-card rounded-2xl border p-6 shadow-theme-sm">
                    <h2 class="text-sm font-semibold tracking-wider text-muted uppercase" x-text="$t('contact.addressTitle')"></h2>
                    <p class="mt-3 text-sm font-medium text-heading" x-text="$store.condo.settings.name"></p>
                    <p class="mt-1 text-sm text-muted" x-text="$store.condo.settings.address"></p>
                    <p class="text-sm text-muted" x-text="$store.condo.settings.city"></p>
                </div>
            </aside>
        </div>
    </div>

    @push('scripts')
        <script>
            function contactPage() {
                return {
                    values: { name: '', email: '', phone: '', unit: '', subject: 'financial', message: '', accept: false },
                    touched: {},
                    submitting: false,
                    submitted: false,
                    /** Mesmas regras do schema Yup do React. */
                    get errors() {
                        const v = this.values;
                        const out = {};
                        if (v.name.trim().length < 3) out.name = v.name.trim() ? $t('validation.min', { count: 3 }) : $t('validation.required');
                        if (!v.email.trim()) out.email = $t('validation.required');
                        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.email)) out.email = $t('validation.email');
                        if (!v.phone.trim()) out.phone = $t('validation.required');
                        else if (v.phone.trim().length < 8) out.phone = $t('validation.phone');
                        if (!v.unit.trim()) out.unit = $t('validation.required');
                        if (v.message.trim().length < 15) out.message = v.message.trim() ? $t('validation.min', { count: 15 }) : $t('validation.required');
                        if (!v.accept) out.accept = $t('validation.accept');
                        return out;
                    },
                    touch(field) {
                        this.touched[field] = true;
                    },
                    /** Só mostra o erro depois que o campo foi tocado ou o envio tentado. */
                    error(field) {
                        if (!this.submitted && !this.touched[field]) return '';
                        return this.errors[field] || '';
                    },
                    async submit() {
                        this.submitted = true;
                        if (Object.keys(this.errors).length > 0) return;
                        this.submitting = true;
                        await new Promise((r) => setTimeout(r, 500));
                        this.submitting = false;
                        $store.ui.notifySuccess($t('contact.success'));
                        this.values = { name: '', email: '', phone: '', unit: '', subject: 'financial', message: '', accept: false };
                        this.touched = {};
                        this.submitted = false;
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
