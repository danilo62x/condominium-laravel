@props([
    'percent' => '0',
    'closed' => 'false',
    'units' => '0',
    'note' => null,
])
{{-- A conferência das frações ideais — porte de components/cd/FractionBar.tsx.
     Verde só quando fecha 100%; se não fechar, o rateio inteiro sai errado. --}}
<div x-data="{
        get percent() { return {{ $percent }} },
        get closed() { return {{ $closed }} },
        get width() { return Math.min(100, Math.max(0, this.percent)) },
    }"
    class="rounded-xl border p-4"
    :class="closed ? 'border-success-200 bg-success-25 dark:border-success-500/30 dark:bg-success-500/10' : 'border-warning-200 bg-warning-25 dark:border-warning-500/30 dark:bg-warning-500/10'">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="flex items-center gap-2 text-sm font-semibold text-heading">
            <x-ui.icon-dyn expr="closed ? 'check-circle' : 'alert-triangle'" :names="['check-circle', 'alert-triangle']" :size="16"
                x-bind:class="closed ? 'text-success-600' : 'text-warning-600'" />
            <span x-text="$t('units.sumTitle')"></span>
        </p>
        <p class="font-mono text-sm font-semibold text-heading" x-text="percent.toFixed(4) + '%'"></p>
    </div>

    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-white/70 dark:bg-gray-900/40">
        <div class="h-full rounded-full transition-[width]" :class="closed ? 'bg-success-500' : 'bg-warning-500'"
            :style="`width: ${width}%`"></div>
    </div>

    <p class="mt-2 text-xs text-muted" x-text="closed ? $t('units.sumOk') : $t('units.sumFail')"></p>
    <p class="mt-1 text-xs text-muted" x-text="$t('apportion.unitsCounted', { count: {{ $units }} })"></p>
    @if ($note)
        <p class="mt-1 text-xs text-muted" x-text="{{ $note }}"></p>
    @endif
</div>
