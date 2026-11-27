{{-- Porte de src/pages/public/NoticesPage.tsx — comunicados por categoria,
     mais recentes primeiro. --}}
<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16" x-data="{
            category: 'todas',
            get list() { return $q.noticesByCategory($store.condo.notices, this.category) },
            tabs: [
                { id: 'todas', icon: 'inbox' },
                { id: 'manutencao', icon: 'wrench' },
                { id: 'seguranca', icon: 'shield' },
                { id: 'evento', icon: 'party' },
                { id: 'geral', icon: 'megaphone' },
            ],
        }">
        <header class="max-w-2xl">
            <h1 class="text-title-sm font-bold text-heading sm:text-title-md" x-text="$t('notices.title')"></h1>
            <p class="mt-3 text-sm text-muted sm:text-base" x-text="$t('notices.subtitle')"></p>
        </header>

        <p class="mt-8 text-xs font-semibold tracking-wider text-muted uppercase" x-text="$t('notices.filterCategory')"></p>

        <div class="mt-2 -mx-1 overflow-x-auto pb-1">
            <div class="flex min-w-max gap-2 px-1">
                <template x-for="tab in tabs" :key="tab.id">
                    <button type="button" @click="category = tab.id"
                        class="focus-ring inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium transition"
                        :class="category === tab.id ? 'border-brand-500 bg-brand-500 text-white' : 'border-themed text-body hover:bg-gray-50 dark:hover:bg-gray-800'">
                        <x-ui.icon-dyn expr="tab.icon" :names="['inbox', 'wrench', 'shield', 'party', 'megaphone']" :size="15" />
                        <span x-text="tab.id === 'todas' ? $t('common.allF') : $t('noticeCategory.' + tab.id)"></span>
                    </button>
                </template>
            </div>
        </div>

        <p class="mt-4 text-xs text-muted" x-text="$t('notices.count', { count: list.length })"></p>

        <template x-if="list.length === 0">
            <div class="surface-card mt-6 rounded-2xl border">
                <x-ui.empty-state icon="megaphone" title="$t('notices.empty')" description="$t('notices.emptyDesc')">
                    <button type="button" @click="category = 'todas'"
                        class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('common.clearFilters')"></button>
                </x-ui.empty-state>
            </div>
        </template>

        <template x-if="list.length > 0">
            <div class="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <template x-for="notice in list" :key="notice.id">
                    <x-cd.notice-card />
                </template>
            </div>
        </template>
    </div>
</x-layout.public>
