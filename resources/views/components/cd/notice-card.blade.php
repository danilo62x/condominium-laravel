@props([
    'notice' => 'notice',
    'compact' => 'false',
])
{{-- Comunicado da administração — porte de components/cd/NoticeCard.tsx.
     Espera rodar dentro de um x-for cuja variável de loop é `notice`. --}}
<article class="surface-card flex h-full flex-col rounded-2xl border p-5 shadow-theme-sm">
    <div class="flex flex-wrap items-center gap-2">
        <span x-data="{
                get color() { return ({ manutencao: 'warning', seguranca: 'error', evento: 'brand', geral: 'gray' })[({{ $notice }}).category] },
                get icon() { return ({ manutencao: 'wrench', seguranca: 'shield', evento: 'party', geral: 'megaphone' })[({{ $notice }}).category] },
            }"
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
            :class="({ brand: 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400', success: 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500', warning: 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500', error: 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500', gray: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' })[color]">
            <x-ui.icon-dyn expr="icon" :names="['wrench', 'shield', 'party', 'megaphone']" :size="12" :strokeWidth="2.2" />
            <span x-text="$t('noticeCategory.' + ({{ $notice }}).category)"></span>
        </span>
        <span class="text-xs text-muted" x-text="$date(({{ $notice }}).at)"></span>
    </div>

    <h3 class="mt-3 text-base font-semibold text-heading" x-text="({{ $notice }}).title"></h3>
    <p class="mt-2 text-sm text-muted" :class="({{ $compact }}) ? 'line-clamp-3' : ''" x-text="({{ $notice }}).body"></p>

    <template x-if="({{ $notice }}).attachment">
        <a href="#" @click.prevent :title="$t('notices.attachment') + ': ' + ({{ $notice }}).attachment"
            class="mt-4 inline-flex items-center gap-2 self-start rounded-lg border border-themed px-3 py-1.5 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
            <x-icon name="file-text" :size="14" />
            <span class="max-w-[220px] truncate" x-text="({{ $notice }}).attachment"></span>
        </a>
    </template>
</article>
