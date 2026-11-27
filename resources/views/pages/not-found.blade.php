{{-- Porte de src/pages/app/NotFoundPage.tsx. --}}
<x-layout.blank :pageTitle="$pageTitle ?? null">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-16 text-center"
        style="background-color: var(--tx-body-bg)" x-data>
        <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
            <x-icon name="door" :size="30" />
        </span>

        <p class="mt-6 font-mono text-title-lg font-bold text-brand-500" x-text="$t('notFound.code')"></p>
        <h1 class="mt-2 text-title-sm font-bold text-heading" x-text="$t('notFound.title')"></h1>
        <p class="mt-3 max-w-md text-sm text-muted" x-text="$t('notFound.desc')"></p>

        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
            <a href="{{ url('/') }}"
                class="focus-ring inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 text-sm font-semibold text-white transition hover:bg-brand-600">
                <x-icon name="home" :size="16" />
                <span x-text="$t('notFound.home')"></span>
            </a>
            <template x-if="$store.auth.isAuthenticated">
                <a href="{{ url('/app') }}"
                    class="focus-ring inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-themed px-6 text-sm font-semibold text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                    <x-icon name="dashboard" :size="16" />
                    <span x-text="$t('notFound.app')"></span>
                </a>
            </template>
        </div>
    </div>
</x-layout.blank>
