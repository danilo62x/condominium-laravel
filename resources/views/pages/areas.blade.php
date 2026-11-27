{{-- Porte de src/pages/public/AreasPage.tsx — salão, churrasqueira, quadra,
     piscina e coworking, com capacidade, regra de uso, taxa e disponibilidade. --}}
<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16" x-data="areasPage()">
        <header class="max-w-2xl">
            <h1 class="text-title-sm font-bold text-heading sm:text-title-md" x-text="$t('areas.title')"></h1>
            <p class="mt-3 text-sm text-muted sm:text-base" x-text="$t('areas.subtitle')"></p>
        </header>

        <div class="mt-10 space-y-8">
            <template x-for="area in $store.condo.areas" :key="area.id">
                <article class="surface-card overflow-hidden rounded-2xl border shadow-theme-sm lg:flex">
                    <div class="lg:w-2/5">
                        <img :src="cdImage(area.seeds[0], 900, 640)" :alt="$t('areas.items.' + area.slug + '.name')" loading="lazy"
                            class="h-56 w-full object-cover lg:h-full" />
                    </div>

                    <div class="flex-1 p-6">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                <x-ui.icon-dyn expr="$q.AREA_ICON[area.slug] ?? 'calendar'"
                                    :names="['party', 'flame', 'ball', 'droplet', 'laptop', 'calendar']" :size="20" />
                            </span>
                            <h2 class="text-lg font-semibold text-heading" x-text="$t('areas.items.' + area.slug + '.name')"></h2>
                            <span class="ml-auto rounded-full bg-gray-100 px-3 py-1 text-sm font-semibold text-heading dark:bg-gray-800"
                                x-text="area.feeAmount > 0 ? $currency(area.feeAmount) : $t('areas.free')"></span>
                        </div>

                        <p class="mt-3 text-sm text-muted" x-text="$t('areas.items.' + area.slug + '.desc')"></p>

                        <dl class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div class="min-w-0 rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                                <dt class="text-xs text-muted" x-text="$t('settings.areaCapacity')"></dt>
                                <dd class="mt-1 text-xs font-medium text-heading" x-text="$t('areas.capacity', { count: area.capacity })"></dd>
                            </div>
                            <div class="min-w-0 rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                                <dt class="text-xs text-muted" x-text="$t('areas.fee')"></dt>
                                <dd class="mt-1 text-xs font-medium text-heading"
                                    x-text="area.feeAmount > 0 ? $currency(area.feeAmount) : $t('areas.free')"></dd>
                            </div>
                            <div class="min-w-0 rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                                <dt class="text-xs text-muted" x-text="$t('settings.areaMinHours')"></dt>
                                <dd class="mt-1 text-xs font-medium text-heading" x-text="$t('areas.minHours', { count: area.minHours })"></dd>
                            </div>
                            <div class="min-w-0 rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                                <dt class="text-xs text-muted" x-text="$t('settings.areaMaxPerMonth')"></dt>
                                <dd class="mt-1 text-xs font-medium text-heading" x-text="$t('areas.maxPerMonth', { count: area.maxPerMonth })"></dd>
                            </div>
                        </dl>

                        <div class="mt-5">
                            <h3 class="text-xs font-semibold tracking-wider text-muted uppercase" x-text="$t('areas.rulesTitle')"></h3>
                            <ul class="mt-2 grid gap-1.5 sm:grid-cols-2">
                                <template x-for="rule in area.rules" :key="rule">
                                    <li class="flex items-start gap-2 text-xs text-body">
                                        <x-icon name="check" :size="13" class="mt-0.5 shrink-0 text-success-500" />
                                        <span x-text="$t('areas.rules.' + rule)"></span>
                                    </li>
                                </template>
                            </ul>
                            <p class="mt-2 text-xs text-muted" x-text="$t('areas.openHours', { open: area.openHour, close: area.closeHour })"></p>
                        </div>

                        <div class="mt-5">
                            <h3 class="text-xs font-semibold tracking-wider text-muted uppercase" x-text="$t('areas.availabilityTitle')"></h3>
                            <div class="mt-2 -mx-1 overflow-x-auto pb-1">
                                <div class="flex min-w-max gap-2 px-1">
                                    <template x-for="day in days" :key="day.date">
                                        <span class="flex w-16 shrink-0 flex-col items-center rounded-xl border px-2 py-2 text-center"
                                            :class="busyDates(area.id).has(day.date) ? 'border-warning-200 bg-warning-50 dark:border-warning-500/30 dark:bg-warning-500/10' : 'border-success-200 bg-success-50 dark:border-success-500/30 dark:bg-success-500/10'">
                                            <span class="text-sm font-semibold text-heading" x-text="day.label"></span>
                                            <span class="mt-0.5 text-[10px] font-medium"
                                                :class="busyDates(area.id).has(day.date) ? 'text-warning-700 dark:text-warning-500' : 'text-success-700 dark:text-success-500'"
                                                x-text="busyDates(area.id).has(day.date) ? $t('areas.availabilityBusy') : $t('areas.availabilityFree')"></span>
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <a href="{{ url('/contato') }}"
                            class="mt-6 inline-flex h-11 items-center gap-2 rounded-xl bg-brand-500 px-5 text-sm font-semibold text-white transition hover:bg-brand-600">
                            <x-icon name="calendar" :size="16" />
                            <span x-text="$t('areas.bookCta')"></span>
                        </a>
                    </div>
                </article>
            </template>
        </div>
    </div>

    @push('scripts')
        <script>
            function areasPage() {
                return {
                    /** Sete dias a partir de hoje, resolvidos numa passada só. */
                    days: Array.from({ length: 7 }, (_, i) => {
                        const d = new Date();
                        d.setDate(d.getDate() + i);
                        const pad = (n) => String(n).padStart(2, '0');
                        return { date: `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`, label: d.getDate() };
                    }),
                    busyDates(areaId) {
                        const active = $q.blockingBookings($store.condo.bookings).filter((b) => b.areaId === areaId);
                        return new Set(active.map((b) => b.date));
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
