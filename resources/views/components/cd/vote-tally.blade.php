@props([
    'tally' => 'null',
])
{{-- Apuração ponderada: a barra é a fração ideal somada, não a contagem de
     cabeças — porte de components/cd/VoteTally.tsx. --}}
<div x-data="{
        get tally() { return {{ $tally }} },
        get hasVotes() { return this.tally.votedUnits > 0 },
        bar: ['bg-success-500', 'bg-error-500', 'bg-gray-400', 'bg-brand-500'],
    }"
    class="space-y-3">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h4 class="text-sm font-semibold text-heading" x-text="$t('assemblies.tallyTitle')"></h4>
        <p class="text-xs text-muted" x-text="$t('assemblies.tallySubtitle')"></p>
    </div>

    <template x-if="!hasVotes">
        <div class="rounded-xl border border-themed">
            <x-ui.empty-state icon="vote" title="$t('assemblies.tallyEmpty')" />
        </div>
    </template>

    <template x-if="hasVotes">
        <ul class="space-y-3">
            <template x-for="(option, i) in tally.options" :key="option.option">
                <li>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <span class="text-sm font-medium text-heading" x-text="$t('assemblies.options.' + option.option)"></span>
                        <span class="text-xs text-muted"
                            x-text="$t('assemblies.tallyWeight', { percent: option.weight.toFixed(2) }) + ' · ' + $t('assemblies.tallyVotes', { count: option.count })"></span>
                    </div>
                    <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                        <div class="h-full rounded-full transition-[width]" :class="bar[i % bar.length]"
                            :style="`width: ${Math.min(100, option.share)}%`"></div>
                    </div>
                </li>
            </template>
        </ul>
    </template>

    <template x-if="hasVotes && tally.leader">
        <p class="flex items-center gap-1.5 text-xs font-medium text-heading">
            <x-icon name="award" :size="14" class="text-brand-500" />
            <span x-text="$t('assemblies.tallyLeader', { option: $t('assemblies.options.' + tally.leader.option) })"></span>
        </p>
    </template>

    <template x-if="tally.discarded > 0">
        <p class="flex items-start gap-2 rounded-lg bg-warning-50 px-3 py-2 text-xs text-warning-700 dark:bg-warning-500/15 dark:text-warning-500">
            <x-icon name="alert-triangle" :size="14" class="mt-0.5 shrink-0" />
            <span x-text="$t('assemblies.discarded', { count: tally.discarded })"></span>
        </p>
    </template>
</div>
