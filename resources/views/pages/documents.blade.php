{{-- Porte de src/pages/public/DocumentsPage.tsx — convenção, regimento
     interno, atas e balancetes, abertos para leitura. --}}
<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16" x-data="{
            reading: null,
            get grouped() {
                const order = ['convencao', 'regimento', 'ata', 'balancete'];
                const icons = { convencao: 'scale', regimento: 'clipboard', ata: 'gavel', balancete: 'pie-chart' };
                return order
                    .map((category) => ({
                        category,
                        icon: icons[category],
                        rows: $store.condo.documents.filter((d) => d.category === category).sort((a, b) => b.at.localeCompare(a.at)),
                    }))
                    .filter((g) => g.rows.length > 0);
            },
        }">
        <header class="max-w-2xl">
            <h1 class="text-title-sm font-bold text-heading sm:text-title-md" x-text="$t('documents.title')"></h1>
            <p class="mt-3 text-sm text-muted sm:text-base" x-text="$t('documents.subtitle')"></p>
        </header>

        <div class="mt-10 space-y-8">
            <template x-for="group in grouped" :key="group.category">
                <section>
                    <h2 class="flex items-center gap-2 text-sm font-semibold tracking-wider text-muted uppercase">
                        <x-ui.icon-dyn expr="group.icon" :names="['scale', 'clipboard', 'gavel', 'pie-chart']" :size="16" />
                        <span x-text="$t('documents.categories.' + group.category)"></span>
                    </h2>

                    <ul class="surface-card mt-3 divide-y divide-themed rounded-2xl border shadow-theme-sm">
                        <template x-for="doc in group.rows" :key="doc.id">
                            <li class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                        <x-icon name="file-text" :size="18" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-medium text-heading" x-text="$t('documents.items.' + doc.slug)"></p>
                                        <p class="mt-0.5 text-xs text-muted"
                                            x-text="$date(doc.at) + ' · ' + $t('documents.pages', { count: doc.pages }) + ' · ' + $t('documents.size', { size: doc.sizeKb })"></p>
                                    </div>
                                </div>

                                <button type="button" @click="reading = doc"
                                    class="focus-ring inline-flex h-10 shrink-0 items-center gap-2 self-start rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 sm:self-auto dark:hover:bg-gray-800">
                                    <x-icon name="eye" :size="16" />
                                    <span x-text="$t('documents.read')"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </section>
            </template>
        </div>

        <x-ui.modal open="reading !== null" close="reading = null" title="reading ? $t('documents.items.' + reading.slug) : ''"
            subtitle="reading ? ($date(reading.at) + ' · ' + $t('documents.pages', { count: reading.pages })) : ''" size="lg">
            <p class="text-sm leading-relaxed text-body" x-text="$t('documents.excerpt')"></p>
            <p class="mt-4 text-xs text-muted" x-text="$t('documents.readerNote')"></p>
            <x-slot:footer>
                <button type="button" @click="reading = null"
                    class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                    x-text="$t('common.close')"></button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
</x-layout.public>
