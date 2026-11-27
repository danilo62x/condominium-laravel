{{-- Porte de src/pages/app/LedgerPage.tsx — receitas e despesas do mês por
     rubrica, saldo, comparativo com o previsto e balancete. --}}
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="ledgerPage()">
        <x-app.page-header title="$t('ledger.title')" subtitle="$t('ledger.subtitle')">
            <x-slot:action>
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.filter-select model="$store.filters.competence" label="$t('ledger.competence')">
                        <template x-for="c in CD.competences" :key="c">
                            <option :value="c" x-text="$competenceMonth(c)"></option>
                        </template>
                    </x-ui.filter-select>
                    <button type="button" @click="$store.ui.notifySuccess($t('ledger.downloaded', { competence: $competenceMonth($store.filters.competence) }))"
                        class="focus-ring inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                        <x-icon name="download" :size="16" />
                        <span x-text="$t('ledger.downloadCta')"></span>
                    </button>
                </div>
            </x-slot:action>
        </x-app.page-header>

        <template x-if="inProgress">
            <p class="mb-5 flex items-start gap-2 rounded-xl border border-warning-200 bg-warning-25 px-4 py-3 text-sm text-warning-700 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-500">
                <x-icon name="info" :size="16" class="mt-0.5 shrink-0" />
                <span x-text="$t('ledger.inProgress') + ' ' + $t('dues.count', { count: openDues }) + ' · ' + $currency(arrears.open + arrears.overdue + arrears.agreement)"></span>
            </p>
        </template>

        <template x-if="!hasEntries">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="pie-chart" title="$t('ledger.empty')" description="$t('ledger.emptyDesc')" />
            </div>
        </template>

        <template x-if="hasEntries">
            <div>
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    <x-cd.kpi-card title="$t('ledger.revenue')" value="$currency(summary.revenue)" icon="trending-up" accent="'success'" />
                    <x-cd.kpi-card title="$t('ledger.expense')" value="$currency(summary.expense)" icon="trending-down" accent="'error'" />
                    <x-cd.kpi-card title="$t('ledger.balance')" value="$currency(summary.balance)" hint="$t('ledger.balanceHint')" icon="wallet"
                        accent="summary.balance >= 0 ? 'success' : 'error'" />
                    <x-cd.kpi-card title="$t('ledger.variance')" value="$currency(summary.variance)" hint="$t('ledger.varianceHint')" icon="percent"
                        accent="summary.variance >= 0 ? 'brand' : 'warning'" />
                </div>

                <div class="mt-5 grid gap-5 xl:grid-cols-3">
                    <div class="space-y-5 xl:col-span-2">
                        <x-cd.ledger-table title="$t('ledger.revenueTitle')" rows="revenueRows" kind="receita" />
                        <x-cd.ledger-table title="$t('ledger.expenseTitle')" rows="expenseRows" kind="despesa" />
                    </div>

                    <div class="space-y-5">
                        <div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                            <h2 class="text-base font-semibold text-heading" x-text="$t('ledger.chartTitle')"></h2>
                            <p class="mt-0.5 text-sm text-muted" x-text="$t('ledger.chartSubtitle')"></p>
                            <div class="mt-4">
                                <x-cd.expense-donut rows="expenseRows" :height="340" />
                            </div>
                        </div>

                        <div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                            <h2 class="text-base font-semibold text-heading" x-text="$t('ledger.statementTitle')"></h2>
                            <p class="mt-0.5 text-sm text-muted" x-text="$t('ledger.statementSubtitle', { competence: $competenceMonth($store.filters.competence) })"></p>
                            <dl class="mt-4 divide-y divide-themed">
                                <template x-for="row in statementRows" :key="row.label">
                                    <div class="flex items-center justify-between gap-3 py-3">
                                        <dt class="text-sm" :class="row.strong ? 'font-semibold text-heading' : 'text-body'" x-text="row.label"></dt>
                                        <dd class="text-right">
                                            <span class="block font-mono text-sm" :class="row.strong ? 'font-bold text-heading' : 'font-medium text-heading'" x-text="$currency(row.value)"></span>
                                            <span class="block text-[11px] text-muted" x-text="$t('ledger.planned') + ': ' + $currency(row.planned)"></span>
                                        </dd>
                                    </div>
                                </template>
                            </dl>
                            <p class="mt-3 text-xs text-muted">
                                <span x-text="$t('dues.delinquency') + ': '"></span>
                                <span class="font-medium text-heading" x-text="arrears.rate.toFixed(1) + '%'"></span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            function ledgerPage() {
                return {
                    get summary() {
                        return $q.ledgerSummary($store.condo.entries, $store.filters.competence);
                    },
                    get revenueRows() {
                        return $q.ledgerRows($store.condo.entries, $store.filters.competence, 'receita');
                    },
                    get expenseRows() {
                        return $q.ledgerRows($store.condo.entries, $store.filters.competence, 'despesa');
                    },
                    get arrears() {
                        return $q.delinquency($store.condo.dues, { competence: $store.filters.competence });
                    },
                    get openDues() {
                        return $q.duesOfCompetence($store.condo.dues, $store.filters.competence).filter((d) => $q.dueStatus(d) !== 'paga').length;
                    },
                    get hasEntries() {
                        return this.revenueRows.length > 0 || this.expenseRows.length > 0;
                    },
                    get inProgress() {
                        return $store.filters.competence === CD.currentCompetence;
                    },
                    get statementRows() {
                        const s = this.summary;
                        return [
                            { label: $t('ledger.revenue'), value: s.revenue, planned: s.plannedRevenue },
                            { label: $t('ledger.expense'), value: -s.expense, planned: -s.plannedExpense },
                            { label: $t('ledger.balance'), value: s.balance, planned: s.plannedBalance, strong: true },
                        ];
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
