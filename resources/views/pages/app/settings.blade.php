{{-- Porte de src/pages/app/SettingsPage.tsx — perfil, condomínio, áreas e
     regras, taxas, tema, idioma. --}}
@php
    $field = 'focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body';
    $settingsTabs = [
        ['label' => "\$t('settings.tabProfile')", 'icon' => 'user'],
        ['label' => "\$t('settings.tabCondo')", 'icon' => 'building'],
        ['label' => "\$t('settings.tabAreas')", 'icon' => 'layers'],
        ['label' => "\$t('settings.tabFees')", 'icon' => 'percent'],
        ['label' => "\$t('settings.tabAppearance')", 'icon' => 'sun'],
    ];
@endphp
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="settingsPage()">
        <x-app.page-header title="$t('settings.title')" subtitle="$t('settings.subtitle')" />

        <x-ui.tabs model="tab" :tabs="$settingsTabs" />

        {{-- Perfil --}}
        <div x-show="tab === 0" class="surface-card mt-5 max-w-2xl rounded-2xl border p-5 shadow-theme-sm md:p-6">
            <h3 class="text-base font-semibold text-heading" x-text="$t('settings.profileTitle')"></h3>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.profileName')"></span>
                    <input x-model="profile.name" class="{{ $field }}" />
                </label>
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.profileEmail')"></span>
                    <input type="email" x-model="profile.email" class="{{ $field }}" />
                </label>
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.profileRole')"></span>
                    <input x-model="profile.role" class="{{ $field }}" />
                </label>
            </div>
            <button type="button" @click="saveProfile()"
                class="focus-ring mt-5 inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                <x-icon name="check" :size="16" />
                <span x-text="$t('common.save')"></span>
            </button>
        </div>

        {{-- Condomínio --}}
        <div x-show="tab === 1" class="surface-card mt-5 max-w-2xl rounded-2xl border p-5 shadow-theme-sm md:p-6">
            <h3 class="text-base font-semibold text-heading" x-text="$t('settings.condoTitle')"></h3>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.condoName')"></span>
                    <input x-model="condo.name" class="{{ $field }}" />
                </label>
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.condoCnpj')"></span>
                    <input x-model="condo.cnpj" class="{{ $field }}" />
                </label>
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.condoAddress')"></span>
                    <input x-model="condo.address" class="{{ $field }}" />
                </label>
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.condoCity')"></span>
                    <input x-model="condo.city" class="{{ $field }}" />
                </label>
            </div>
            <button type="button" @click="saveCondo()"
                class="focus-ring mt-5 inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                <x-icon name="check" :size="16" />
                <span x-text="$t('common.save')"></span>
            </button>
        </div>

        {{-- Áreas --}}
        <div x-show="tab === 2" class="mt-5">
            <h3 class="text-base font-semibold text-heading" x-text="$t('settings.areasTitle')"></h3>
            <p class="mt-1 text-sm text-muted" x-text="$t('settings.areasSubtitle')"></p>

            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <template x-for="area in $store.condo.areas" :key="area.id">
                    <div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                <x-ui.icon-dyn expr="$q.AREA_ICON[area.slug] ?? 'calendar'" :names="['party', 'flame', 'ball', 'droplet', 'laptop', 'calendar']" :size="18" />
                            </span>
                            <h4 class="text-sm font-semibold text-heading" x-text="$t('areas.items.' + area.slug + '.name')"></h4>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
                            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                                <dt class="text-muted" x-text="$t('settings.areaCapacity')"></dt>
                                <dd class="mt-1 font-medium text-heading" x-text="area.capacity"></dd>
                            </div>
                            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                                <dt class="text-muted" x-text="$t('settings.areaFee')"></dt>
                                <dd class="mt-1 font-medium text-heading" x-text="area.feeAmount > 0 ? $currency(area.feeAmount) : $t('areas.free')"></dd>
                            </div>
                            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                                <dt class="text-muted" x-text="$t('settings.areaMinHours')"></dt>
                                <dd class="mt-1 font-medium text-heading" x-text="$t('areas.minHours', { count: area.minHours })"></dd>
                            </div>
                            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                                <dt class="text-muted" x-text="$t('settings.areaMaxPerMonth')"></dt>
                                <dd class="mt-1 font-medium text-heading" x-text="$t('areas.maxPerMonth', { count: area.maxPerMonth })"></dd>
                            </div>
                        </dl>

                        <p class="mt-3 text-xs text-muted" x-text="$t('areas.openHours', { open: area.openHour, close: area.closeHour })"></p>

                        <ul class="mt-3 space-y-1 text-xs text-muted">
                            <template x-for="rule in area.rules" :key="rule">
                                <li class="flex items-start gap-2">
                                    <x-icon name="check" :size="12" class="mt-0.5 shrink-0 text-success-500" />
                                    <span x-text="$t('areas.rules.' + rule)"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
        </div>

        {{-- Taxas --}}
        <div x-show="tab === 3" class="surface-card mt-5 max-w-2xl rounded-2xl border p-5 shadow-theme-sm md:p-6">
            <h3 class="text-base font-semibold text-heading" x-text="$t('settings.feesTitle')"></h3>
            <p class="mt-1 text-sm text-muted" x-text="$t('settings.feesSubtitle')"></p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.reserveFundPercent')"></span>
                    <input type="number" x-model="fees.reserveFundPercent" class="{{ $field }}" />
                </label>
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.finePercent')"></span>
                    <input type="number" x-model="fees.finePercent" class="{{ $field }}" />
                </label>
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.monthlyInterestPercent')"></span>
                    <input type="number" x-model="fees.monthlyInterestPercent" class="{{ $field }}" />
                </label>
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('settings.dueDay')"></span>
                    <input type="number" x-model="fees.dueDay" class="{{ $field }}" />
                </label>
            </div>

            <p class="mt-5 flex items-start gap-2 rounded-lg bg-brand-50 px-3 py-2.5 text-xs text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">
                <x-icon name="calculator" :size="15" class="mt-0.5 shrink-0" />
                <span x-text="$t('settings.feesPreview', { value: $currency(preview.base), days: preview.days, total: $currency(preview.total) })"></span>
            </p>

            <button type="button" @click="saveFees()"
                class="focus-ring mt-5 inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                <x-icon name="check" :size="16" />
                <span x-text="$t('common.save')"></span>
            </button>
        </div>

        {{-- Aparência --}}
        <div x-show="tab === 4" class="mt-5 max-w-2xl space-y-5">
            <div class="surface-card rounded-2xl border p-5 shadow-theme-sm md:p-6">
                <h3 class="text-base font-semibold text-heading" x-text="$t('settings.appearanceTitle')"></h3>

                <div class="mt-5 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-heading" x-text="$t('settings.darkMode')"></p>
                        <p class="mt-0.5 text-xs text-muted" x-text="$t('settings.darkModeHint')"></p>
                    </div>
                    <x-ui.switch-toggle checked="$store.ui.darkMode" change="$store.ui.toggleDarkMode()" />
                </div>

                <div class="mt-6 border-t border-themed pt-5">
                    <p class="text-sm font-medium text-heading" x-text="$t('settings.language')"></p>
                    <p class="mt-0.5 text-xs text-muted" x-text="$t('settings.languageHint')"></p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <template x-for="lang in $store.ui.languages" :key="lang.code">
                            <button type="button" @click="$store.ui.setLang(lang.code)"
                                class="focus-ring inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-medium transition"
                                :class="$store.ui.lang === lang.code ? 'border-brand-500 bg-brand-500 text-white' : 'border-themed text-body hover:bg-gray-50 dark:hover:bg-gray-800'">
                                <span aria-hidden="true" x-text="lang.flag"></span>
                                <span x-text="lang.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <div class="surface-card rounded-2xl border p-5 shadow-theme-sm md:p-6">
                <h3 class="text-base font-semibold text-heading" x-text="$t('settings.resetTitle')"></h3>
                <p class="mt-1 text-sm text-muted" x-text="$t('settings.resetHint')"></p>
                <button type="button" @click="$store.condo.resetDemo(); $store.ui.notifySuccess($t('settings.resetDone'))"
                    class="focus-ring mt-4 inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                    <x-icon name="refresh-cw" :size="16" />
                    <span x-text="$t('settings.resetCta')"></span>
                </button>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function settingsPage() {
                return {
                    tab: 0,
                    profile: {
                        name: $store.auth.user?.name ?? '',
                        email: $store.auth.user?.email ?? '',
                        role: $store.auth.user?.role ?? '',
                    },
                    condo: {
                        name: $store.condo.settings.name,
                        cnpj: $store.condo.settings.cnpj,
                        address: $store.condo.settings.address,
                        city: $store.condo.settings.city,
                    },
                    fees: {
                        reserveFundPercent: String($store.condo.settings.reserveFundPercent),
                        finePercent: String($store.condo.settings.finePercent),
                        monthlyInterestPercent: String($store.condo.settings.monthlyInterestPercent),
                        dueDay: String($store.condo.settings.dueDay),
                    },
                    /** Prévia da cobrança com os parâmetros digitados — 30 dias de atraso. */
                    get preview() {
                        const base = 1450;
                        const days = 30;
                        const fine = (base * Number(this.fees.finePercent || 0)) / 100;
                        const interest = (base * (Number(this.fees.monthlyInterestPercent || 0) / 30) * days) / 100;
                        return { base, days, total: Math.round((base + fine + interest) * 100) / 100 };
                    },
                    saveProfile() {
                        $store.auth.updateProfile(this.profile);
                        $store.ui.notifySuccess($t('settings.profileSaved'));
                    },
                    saveCondo() {
                        $store.condo.updateSettings(this.condo);
                        $store.ui.notifySuccess($t('settings.condoSaved'));
                    },
                    saveFees() {
                        $store.condo.updateSettings({
                            reserveFundPercent: Number(this.fees.reserveFundPercent) || 0,
                            finePercent: Number(this.fees.finePercent) || 0,
                            monthlyInterestPercent: Number(this.fees.monthlyInterestPercent) || 0,
                            dueDay: Number(this.fees.dueDay) || 10,
                        });
                        $store.ui.notifySuccess($t('settings.feesSaved'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
