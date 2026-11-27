@props([
    'apportionment' => 'null',
    'competence' => "''",
    'entryCount' => '0',
    'reserveFundPercent' => '0',
    'preview' => 8,
])
{{-- A memória do rateio, linha a linha — porte de components/cd/ApportionTable.tsx.
     No pé, a conferência: a soma das cotas ordinárias tem de bater exatamente
     com a despesa rateável do mês, e o resíduo de arredondamento aparece
     nomeado, não escondido. --}}
<div class="surface-card rounded-2xl border shadow-theme-sm"
    x-data="{
        expanded: false,
        get ap() { return {{ $apportionment }} },
        get lines() { return this.expanded ? this.ap.lines : this.ap.lines.slice(0, {{ $preview }}) },
        get adjustedCode() { return this.ap.lines.find((l) => l.unitId === this.ap.adjustedUnitId)?.code ?? '—' },
    }">
    <header class="border-b border-themed px-5 py-4">
        <h3 class="flex items-center gap-2 text-base font-semibold text-heading">
            <x-icon name="calculator" :size="18" class="text-brand-500" />
            <span x-text="$t('apportion.title')"></span>
        </h3>
        <p class="mt-1 text-sm text-muted" x-text="$t('apportion.subtitle', { competence: {{ $competence }} })"></p>
    </header>

    <div class="flex flex-wrap items-end justify-between gap-3 border-b border-themed px-5 py-4">
        <div>
            <p class="text-xs text-muted" x-text="$t('apportion.expense')"></p>
            <p class="mt-1 text-title-sm font-bold text-heading" x-text="$currency(ap.expense)"></p>
        </div>
        <p class="text-xs text-muted" x-text="$t('apportion.expenseHint', { count: {{ $entryCount }} })"></p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[520px] text-left text-sm">
            <thead>
                <tr class="border-b border-themed">
                    <th class="px-5 py-2.5 font-medium text-muted" x-text="$t('apportion.colUnit')"></th>
                    <th class="px-5 py-2.5 text-right font-medium text-muted" x-text="$t('apportion.colFraction')"></th>
                    <th class="px-5 py-2.5 text-right font-medium text-muted" x-text="$t('apportion.colRaw')"></th>
                    <th class="px-5 py-2.5 text-right font-medium text-muted" x-text="$t('apportion.colAmount')"></th>
                </tr>
            </thead>
            <tbody>
                <template x-for="line in lines" :key="line.unitId">
                    <tr class="border-b border-themed last:border-0">
                        <td class="px-5 py-2.5 font-medium text-heading" x-text="line.code"></td>
                        <td class="px-5 py-2.5 text-right font-mono text-xs text-muted" x-text="$fractionPercent(line.fraction) + '%'"></td>
                        <td class="px-5 py-2.5 text-right font-mono text-xs text-muted" x-text="$currency(Math.round(line.raw * 10000) / 10000)"></td>
                        <td class="px-5 py-2.5 text-right font-mono font-medium text-heading">
                            <span x-text="$currency(line.amount)"></span>
                            <template x-if="line.adjustment !== 0">
                                <span class="ml-1 text-[11px] font-normal text-brand-500"
                                    x-text="'(' + (line.adjustment > 0 ? '+' : '') + $currency(line.adjustment) + ')'"></span>
                            </template>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <template x-if="ap.lines.length > {{ $preview }}">
        <div class="border-t border-themed px-5 py-3">
            <button type="button" @click="expanded = !expanded"
                class="focus-ring inline-flex items-center gap-1.5 rounded-lg text-sm font-medium text-brand-600 dark:text-brand-400">
                <x-ui.icon-dyn expr="expanded ? 'chevron-down' : 'chevron-right'" :names="['chevron-down', 'chevron-right']" :size="14" />
                <span x-text="expanded ? $t('apportion.showLess') : $t('apportion.showAll', { count: ap.lines.length })"></span>
            </button>
        </div>
    </template>

    <footer class="space-y-2 border-t border-themed px-5 py-4">
        <div class="flex items-center justify-between gap-3 text-sm">
            <span class="text-body" x-text="$t('apportion.sum')"></span>
            <span class="font-mono font-semibold text-heading" x-text="$currency(ap.total)"></span>
        </div>
        <div class="flex items-center justify-between gap-3 text-sm">
            <span class="text-body" x-text="$t('apportion.difference')"></span>
            <span class="font-mono font-semibold" :class="ap.closed ? 'text-success-600' : 'text-error-500'" x-text="$currency(ap.difference)"></span>
        </div>
        <template x-if="ap.residue !== 0">
            <div class="flex items-center justify-between gap-3 text-xs">
                <span class="text-muted" x-text="$t('apportion.residue')"></span>
                <span class="font-mono text-muted" x-text="$currency(ap.residue)"></span>
            </div>
        </template>

        <div class="mt-3 flex items-start gap-2 rounded-lg px-3 py-2.5 text-xs"
            :class="ap.closed ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500' : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-500'">
            <x-ui.icon-dyn expr="ap.closed ? 'check-circle' : 'alert-triangle'" :names="['check-circle', 'alert-triangle']" :size="15" iconClass="mt-0.5 shrink-0" />
            <span x-text="ap.closed ? $t('apportion.closed') : $t('apportion.notClosed')"></span>
        </div>

        <template x-if="ap.residue !== 0">
            <p class="text-xs text-muted" x-text="$t('apportion.residueNote', { code: adjustedCode })"></p>
        </template>
        <p class="text-xs text-muted" x-text="$t('apportion.reserveFundNote', { percent: {{ $reserveFundPercent }} })"></p>
    </footer>
</div>
