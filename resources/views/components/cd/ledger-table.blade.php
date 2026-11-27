@props([
    'title' => "''",
    'rows' => '[]',
    'kind' => 'despesa',
])
{{-- Rubrica por rubrica, com realizado, previsto e a variação — porte de
     components/cd/LedgerTable.tsx. Em despesa, gastar mais que o previsto é
     ruim; em receita, arrecadar menos é ruim — a cor segue essa leitura. --}}
<div class="surface-card overflow-hidden rounded-2xl border shadow-theme-sm"
    x-data="{
        get rows() { return {{ $rows }} },
        get total() { return this.rows.reduce((s, r) => s + r.amount, 0) },
        get planned() { return this.rows.reduce((s, r) => s + r.planned, 0) },
        get variance() { return Math.round((this.total - this.planned) * 100) / 100 },
        good(v) { return '{{ $kind }}' === 'despesa' ? v <= 0 : v >= 0 },
        varianceClass(v) { return v === 0 ? 'text-muted' : this.good(v) ? 'text-success-600' : 'text-error-500' },
    }">
    <header class="border-b border-themed px-5 py-4">
        <h3 class="text-base font-semibold text-heading" x-text="{{ $title }}"></h3>
    </header>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[520px] text-left text-sm">
            <thead>
                <tr class="border-b border-themed">
                    <th class="px-5 py-2.5 font-medium text-muted" x-text="$t('ledger.colCategory')"></th>
                    <th class="px-5 py-2.5 text-right font-medium text-muted" x-text="$t('ledger.colActual')"></th>
                    <th class="px-5 py-2.5 text-right font-medium text-muted" x-text="$t('ledger.colPlanned')"></th>
                    <th class="px-5 py-2.5 text-right font-medium text-muted" x-text="$t('ledger.colVariance')"></th>
                </tr>
            </thead>
            <tbody>
                <template x-for="row in rows" :key="row.category">
                    <tr class="border-b border-themed last:border-0">
                        <td class="px-5 py-2.5">
                            <span class="block text-body" x-text="$t('ledger.categories.' + row.category)"></span>
                            <span class="block text-xs text-muted" x-text="$t('ledger.labels.' + row.label)"></span>
                        </td>
                        <td class="px-5 py-2.5 text-right font-mono font-medium text-heading" x-text="$currency(row.amount)"></td>
                        <td class="px-5 py-2.5 text-right font-mono text-muted" x-text="$currency(row.planned)"></td>
                        <td class="px-5 py-2.5 text-right font-mono font-medium" :class="varianceClass(row.variance)">
                            <span x-text="(row.variance > 0 ? '+' : '') + $currency(row.variance)"></span>
                            <template x-if="row.planned > 0">
                                <span class="ml-1 text-[11px] font-normal"
                                    x-text="'(' + (row.variancePercent > 0 ? '+' : '') + row.variancePercent.toFixed(1) + '%)'"></span>
                            </template>
                        </td>
                    </tr>
                </template>
            </tbody>
            <tfoot>
                <tr class="border-t border-themed bg-gray-50 dark:bg-gray-800/60">
                    <td class="px-5 py-3 font-semibold text-heading" x-text="$t('common.total')"></td>
                    <td class="px-5 py-3 text-right font-mono font-bold text-heading" x-text="$currency(total)"></td>
                    <td class="px-5 py-3 text-right font-mono text-muted" x-text="$currency(planned)"></td>
                    <td class="px-5 py-3 text-right font-mono font-bold" :class="varianceClass(variance)"
                        x-text="(variance > 0 ? '+' : '') + $currency(variance)"></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <footer class="flex items-center gap-2 border-t border-themed px-5 py-3 text-xs text-muted">
        <x-ui.icon-dyn expr="good(variance) ? 'check-circle' : 'alert-triangle'" :names="['check-circle', 'alert-triangle']" :size="14"
            x-bind:class="good(variance) ? 'text-success-600' : 'text-warning-600'" />
        <span x-text="variance === 0 ? $t('ledger.onBudget') : (good(variance) ? $t('ledger.underBudget') : $t('ledger.overBudget'))"></span>
    </footer>
</div>
