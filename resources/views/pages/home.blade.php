{{-- Porte de src/pages/public/HomePage.tsx — a página do condomínio: o que o
     morador vê antes de entrar. Todo número do herói é derivado dos dados. --}}
<x-layout.public :pageTitle="$pageTitle ?? null">
    <div x-data="homePage()">
        {{-- Herói --}}
        <section class="relative isolate overflow-hidden">
            <img :src="cdImage(homeSeeds.hero, 1600, 900)" alt="" class="absolute inset-0 h-full w-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-r from-gray-900/95 via-gray-900/80 to-gray-900/45"></div>

            <div class="relative mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white ring-1 ring-white/25 backdrop-blur">
                        <span class="h-2 w-2 rounded-full bg-success-400"></span>
                        <span x-text="$t('home.heroBadge', { count: $store.condo.units.length })"></span>
                    </span>
                    <h1 class="mt-5 text-title-md font-bold text-white sm:text-title-lg" x-text="$t('home.heroTitle')"></h1>
                    <p class="mt-4 max-w-xl text-base text-gray-200 sm:text-lg" x-text="$t('home.heroSubtitle')"></p>
                    <p class="mt-3 text-sm font-medium text-gray-300">
                        <span x-text="$store.condo.settings.name"></span> · <span x-text="$store.condo.settings.city"></span>
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ url('/areas') }}"
                            class="flex h-12 items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 text-sm font-semibold text-white transition hover:bg-brand-600">
                            <x-icon name="layers" :size="18" />
                            <span x-text="$t('home.heroCta')"></span>
                        </a>
                        <a href="{{ url('/contato') }}"
                            class="flex h-12 items-center justify-center gap-2 rounded-xl border border-white/25 px-6 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/10">
                            <x-icon name="mail" :size="18" />
                            <span x-text="$t('home.heroSecondary')"></span>
                        </a>
                    </div>

                    <dl class="mt-10 grid max-w-xl grid-cols-2 gap-4 sm:grid-cols-4">
                        <template x-for="item in stats" :key="item.k">
                            <div class="min-w-0 rounded-xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur">
                                <dt class="text-xs text-gray-300" x-text="item.label"></dt>
                                <dd class="mt-1 text-title-sm font-bold text-white" x-text="item.value"></dd>
                            </div>
                        </template>
                    </dl>
                </div>
            </div>
        </section>

        {{-- O condomínio --}}
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
            <div class="grid items-center gap-10 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl">
                    <img :src="cdImage(homeSeeds.about, 960, 720)" :alt="$store.condo.settings.name" loading="lazy"
                        class="h-72 w-full object-cover sm:h-96" />
                </div>
                <div>
                    <span class="text-xs font-semibold tracking-wider text-brand-500 uppercase" x-text="$t('home.aboutEyebrow')"></span>
                    <h2 class="mt-2 text-title-sm font-bold text-heading sm:text-title-md" x-text="$t('home.aboutTitle')"></h2>
                    <p class="mt-4 text-sm text-muted sm:text-base" x-text="$t('home.aboutText')"></p>
                    <ul class="mt-6 space-y-3">
                        <template x-for="key in ['aboutPoint1', 'aboutPoint2', 'aboutPoint3']" :key="key">
                            <li class="flex items-start gap-3 text-sm text-body">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-success-50 text-success-600 dark:bg-success-500/15">
                                    <x-icon name="check" :size="14" :strokeWidth="2.5" />
                                </span>
                                <span x-text="$t('home.' + key)"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </section>

        {{-- Áreas comuns --}}
        <section class="border-y border-themed bg-gray-50 py-16 lg:py-20 dark:bg-gray-900/40">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-title-sm font-bold text-heading" x-text="$t('home.areasTitle')"></h2>
                        <p class="mt-1 text-sm text-muted" x-text="$t('home.areasSubtitle')"></p>
                    </div>
                    <a href="{{ url('/areas') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 dark:text-brand-400">
                        <span x-text="$t('home.areasCta')"></span>
                        <x-icon name="arrow-right" :size="16" />
                    </a>
                </div>

                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <template x-for="area in $store.condo.areas.slice(0, 3)" :key="area.id">
                        <x-cd.area-card />
                    </template>
                </div>
            </div>
        </section>

        {{-- Avisos --}}
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-title-sm font-bold text-heading" x-text="$t('home.noticesTitle')"></h2>
                    <p class="mt-1 text-sm text-muted" x-text="$t('home.noticesSubtitle')"></p>
                </div>
                <a href="{{ url('/avisos') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 dark:text-brand-400">
                    <span x-text="$t('home.noticesCta')"></span>
                    <x-icon name="arrow-right" :size="16" />
                </a>
            </div>

            <div class="mt-8 grid gap-6 md:grid-cols-3">
                <template x-for="notice in latestNotices" :key="notice.id">
                    <x-cd.notice-card compact="true" />
                </template>
            </div>
        </section>

        {{-- Próxima assembleia --}}
        <section class="border-y border-themed bg-gray-50 py-16 lg:py-20 dark:bg-gray-900/40">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-title-sm font-bold text-heading" x-text="$t('home.assemblyTitle')"></h2>
                <p class="mt-1 text-sm text-muted" x-text="$t('home.assemblySubtitle')"></p>

                <template x-if="nextAssembly">
                    <article class="surface-card mt-8 rounded-2xl border p-6 shadow-theme-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-400"
                                x-text="$t('assemblyKind.' + nextAssembly.kind)"></span>
                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                x-text="nextAssembly.code"></span>
                        </div>
                        <h3 class="mt-3 text-lg font-semibold text-heading" x-text="nextAssembly.title"></h3>
                        <ul class="mt-4 grid gap-2 text-sm text-muted sm:grid-cols-3">
                            <li class="flex items-center gap-2">
                                <x-icon name="megaphone" :size="15" class="shrink-0 text-brand-500" />
                                <span x-text="$t('assemblies.calledAt', { date: $date(nextAssembly.calledAt) })"></span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="calendar" :size="15" class="shrink-0 text-brand-500" />
                                <span x-text="$t('assemblies.happensAt', { date: $date(nextAssembly.happensAt) })"></span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="scale" :size="15" class="shrink-0 text-brand-500" />
                                <span x-text="$t('home.assemblyQuorum', { percent: nextAssembly.quorumPercent })"></span>
                            </li>
                        </ul>
                        <ul class="mt-5 space-y-2">
                            <template x-for="(item, i) in nextAssembly.agenda" :key="item.id">
                                <li class="flex items-start gap-3 text-sm text-body">
                                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                        x-text="i + 1"></span>
                                    <span x-text="$t('assemblies.agenda.' + item.title)"></span>
                                </li>
                            </template>
                        </ul>
                        <p class="mt-5 text-xs text-muted" x-text="$t('home.assemblyAgenda', { count: nextAssembly.agenda.length })"></p>
                    </article>
                </template>
                <template x-if="!nextAssembly">
                    <p class="mt-8 text-sm text-muted" x-text="$t('home.assemblyNone')"></p>
                </template>
            </div>
        </section>

        {{-- Falar com a administração --}}
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
            <div class="text-center">
                <h2 class="text-title-sm font-bold text-heading" x-text="$t('home.contactTitle')"></h2>
                <p class="mt-1 text-sm text-muted" x-text="$t('home.contactSubtitle')"></p>
            </div>

            <div class="mt-8 grid gap-6 md:grid-cols-3">
                <template x-for="channel in ['office', 'concierge', 'emergency']" :key="channel">
                    <div class="surface-card rounded-2xl border p-6 shadow-theme-sm">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                            <x-ui.icon-dyn expr="({ office: 'briefcase', concierge: 'door', emergency: 'alert-triangle' })[channel]"
                                :names="['briefcase', 'door', 'alert-triangle']" :size="20" />
                        </span>
                        <h3 class="mt-4 text-base font-semibold text-heading" x-text="$t('contact.channels.' + channel + '.name')"></h3>
                        <p class="mt-1.5 text-sm text-muted" x-text="$t('contact.channels.' + channel + '.desc')"></p>
                    </div>
                </template>
            </div>

            <div class="mt-10 text-center">
                <a href="{{ url('/contato') }}"
                    class="inline-flex h-12 items-center gap-2 rounded-xl bg-brand-500 px-6 text-sm font-semibold text-white transition hover:bg-brand-600">
                    <x-icon name="send" :size="18" />
                    <span x-text="$t('home.contactCta')"></span>
                </a>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            function homePage() {
                return {
                    get homeSeeds() {
                        return CD.homeSeeds;
                    },
                    get blocks() {
                        return $q.blocksOf($store.condo.units);
                    },
                    get residents() {
                        const ids = new Set();
                        for (const u of $store.condo.units) for (const id of u.residentIds) ids.add(id);
                        return ids.size;
                    },
                    get latestNotices() {
                        return $q.recentNotices($store.condo.notices, 3);
                    },
                    get nextAssembly() {
                        const upcoming = $store.condo.assemblies
                            .filter((a) => $q.assemblyPhase(a) !== 'encerrada')
                            .sort((a, b) => a.happensAt.localeCompare(b.happensAt));
                        return upcoming[0];
                    },
                    get stats() {
                        return [
                            { k: 'statUnits', value: $store.condo.units.length, label: $t('home.statUnits') },
                            { k: 'statBlocks', value: this.blocks.length, label: $t('home.statBlocks') },
                            { k: 'statAreas', value: $store.condo.areas.length, label: $t('home.statAreas') },
                            { k: 'statResidents', value: this.residents, label: $t('home.statResidents') },
                        ];
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
