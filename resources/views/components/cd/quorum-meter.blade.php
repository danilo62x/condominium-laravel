@props([
    'quorum' => 'null',
])
{{-- Quórum = soma das frações que votaram contra o mínimo da convenção — porte
     de components/cd/QuorumMeter.tsx. A marca do exigido fica desenhada na
     barra: dá para ver de longe se a ata pode ou não ser lavrada. --}}
<div x-data="{
        get q() { return {{ $quorum }} },
        get width() { return Math.min(100, Math.max(0, this.q.percent)) },
        get mark() { return Math.min(100, Math.max(0, this.q.requiredPercent)) },
    }"
    class="surface-card rounded-2xl border p-5 shadow-theme-sm">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h4 class="flex items-center gap-2 text-sm font-semibold text-heading">
            <x-icon name="scale" :size="16" class="text-brand-500" />
            <span x-text="$t('assemblies.quorumTitle')"></span>
        </h4>
        <span class="font-mono text-title-sm font-bold text-heading" x-text="q.percent.toFixed(2) + '%'"></span>
    </div>

    <div class="relative mt-4 h-3 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
        <div class="h-full rounded-full transition-[width]" :class="q.reached ? 'bg-success-500' : 'bg-warning-500'"
            :style="`width: ${width}%`"></div>
        <span class="absolute top-0 h-full w-0.5 bg-gray-500 dark:bg-gray-300" :style="`left: ${mark}%`" aria-hidden="true"></span>
    </div>

    <p class="mt-2 text-xs text-muted" x-text="$t('assemblies.quorumRequired', { percent: q.requiredPercent })"></p>

    <p class="mt-3 flex items-start gap-2 rounded-lg px-3 py-2.5 text-xs"
        :class="q.reached ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500'">
        <x-ui.icon-dyn expr="q.reached ? 'check-circle' : 'alert-triangle'" :names="['check-circle', 'alert-triangle']" :size="14" iconClass="mt-0.5 shrink-0" />
        <span x-text="q.reached ? $t('assemblies.quorumReached', { percent: q.percent.toFixed(2) }) : $t('assemblies.quorumMissing', { percent: q.missingPercent.toFixed(2) })"></span>
    </p>

    <p class="mt-2 text-xs text-muted" x-text="$t('assemblies.quorumUnits', { count: q.votedUnits }) + ' / ' + q.totalUnits"></p>
</div>
