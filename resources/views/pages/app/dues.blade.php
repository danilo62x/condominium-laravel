{{-- Porte de src/pages/app/DuesPage.tsx — geração da cota do mês por rateio,
     baixa de pagamento e segunda via. --}}
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="duesPage()">
        <x-app.page-header title="$t('dues.title')" subtitle="$t('dues.subtitle')">
            <x-slot:action>
                <button type="button" @click="onGenerate()"
                    class="focus-ring inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="calculator" :size="16" />
                    <span x-text="$t('dues.generateCta')"></span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <x-cd.kpi-card title="$t('dues.issued')" value="$currency(arrears.issued)" icon="receipt" accent="'brand'" />
            <x-cd.kpi-card title="$t('dues.collected')" value="$currency(arrears.paid)" icon="banknote" accent="'success'" />
            <x-cd.kpi-card title="$t('dues.overdueValue')" value="$currency(arrears.overdue)" icon="alert-triangle" accent="'error'" />
            <x-cd.kpi-card title="$t('dues.delinquency')" value="arrears.rate.toFixed(1) + '%'" hint="$t('dues.delinquencyHint')"
                icon="percent" accent="arrears.rate > 5 ? 'error' : 'success'" />
        </div>

        <div class="mt-5">
            <x-ui.filter-bar search="term" searchPlaceholder="$t('dues.searchPlaceholder')">
                <x-ui.filter-select model="$store.filters.competence" label="$t('dues.competence')">
                    <template x-for="c in CD.competences" :key="c">
                        <option :value="c" x-text="$competenceMonth(c)"></option>
                    </template>
                </x-ui.filter-select>
                <x-ui.filter-select model="$store.filters.block" label="$t('units.filterBlock')">
                    <option value="todos" x-text="$t('units.allBlocks')"></option>
                    <template x-for="b in $q.blocksOf($store.condo.units)" :key="b">
                        <option :value="b" x-text="$t('common.block') + ' ' + b"></option>
                    </template>
                </x-ui.filter-select>
                <x-ui.filter-select model="status" label="$t('dues.filterStatus')">
                    <option value="todas" x-text="$t('common.allF')"></option>
                    <template x-for="s in CD.dueStatuses" :key="s">
                        <option :value="s" x-text="$t('dueStatus.' + s)"></option>
                    </template>
                </x-ui.filter-select>
            </x-ui.filter-bar>
        </div>

        <div class="grid gap-5 xl:grid-cols-5">
            <div class="xl:col-span-2">
                <x-cd.apportion-table apportionment="ap" competence="$competenceMonth($store.filters.competence)"
                    entry-count="expenseCount" reserve-fund-percent="$store.condo.settings.reserveFundPercent" />
            </div>

            <div class="xl:col-span-3">
                <template x-if="rows.length === 0">
                    <div class="surface-card rounded-2xl border">
                        <x-ui.empty-state icon="receipt" title="$t('dues.empty')" description="$t('dues.emptyDesc')">
                            <button type="button" @click="term = ''; status = 'todas'; $store.filters.setBlock('todos')"
                                class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                                x-text="$t('common.clearFilters')"></button>
                        </x-ui.empty-state>
                    </div>
                </template>

                <template x-if="rows.length > 0">
                    <div class="surface-card overflow-hidden rounded-2xl border shadow-theme-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[720px] text-left text-sm">
                                <thead>
                                    <tr class="border-b border-themed">
                                        <th class="px-5 py-3 font-medium text-muted" x-text="$t('common.unit')"></th>
                                        <th class="px-5 py-3 text-right font-medium text-muted" x-text="$t('dues.ordinary')"></th>
                                        <th class="px-5 py-3 text-right font-medium text-muted" x-text="$t('common.total')"></th>
                                        <th class="px-5 py-3 font-medium text-muted" x-text="$t('dues.dueAt')"></th>
                                        <th class="px-5 py-3 font-medium text-muted" x-text="$t('common.status')"></th>
                                        <th class="px-5 py-3 text-right font-medium text-muted" x-text="$t('common.actions')"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="due in rows" :key="due.id">
                                        <tr class="border-b border-themed last:border-0 hover:bg-gray-50 dark:hover:bg-white/5"
                                            x-data="{ get st() { return $q.dueStatus(due) } }">
                                            <td class="px-5 py-3">
                                                <x-cd.unit-tag unit="$store.condo.unit(due.unitId)" link="true" />
                                            </td>
                                            <td class="px-5 py-3 text-right font-mono text-muted" x-text="$currency(due.ordinary)"></td>
                                            <td class="px-5 py-3 text-right font-mono font-medium text-heading" x-text="$currency(due.total)"></td>
                                            <td class="px-5 py-3 text-muted" x-text="$date(due.dueAt)"></td>
                                            <td class="px-5 py-3">
                                                <x-cd.pills type="due" value="st" />
                                            </td>
                                            <td class="px-5 py-3">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <button type="button" @click="slip = due" :title="$t('dues.secondCopy')"
                                                        class="focus-ring flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-heading">
                                                        <x-icon name="printer" :size="15" />
                                                    </button>
                                                    <template x-if="st === 'paga'">
                                                        <button type="button" @click="reopenDue(due)" :title="$t('dues.reopen')"
                                                            class="focus-ring flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-heading">
                                                            <x-icon name="refresh-cw" :size="15" />
                                                        </button>
                                                    </template>
                                                    <template x-if="st !== 'paga'">
                                                        <span class="contents">
                                                            <button type="button" @click="onPay(due)" :title="$t('dues.pay')"
                                                                class="focus-ring flex h-8 w-8 items-center justify-center rounded-lg border border-success-200 text-success-600 transition hover:bg-success-50 dark:border-success-500/30 dark:hover:bg-success-500/10">
                                                                <x-icon name="check" :size="15" />
                                                            </button>
                                                            <button type="button" @click="toggleAgreement(due, st)"
                                                                :title="st === 'acordo' ? $t('dues.agreementOff') : $t('dues.agreement')"
                                                                class="focus-ring flex h-8 w-8 items-center justify-center rounded-lg border transition"
                                                                :class="st === 'acordo' ? 'border-brand-300 text-brand-600 dark:border-brand-500/40 dark:text-brand-400' : 'border-themed text-muted hover:text-heading'">
                                                                <x-icon name="scale" :size="15" />
                                                            </button>
                                                        </span>
                                                    </template>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-themed px-5 py-3 text-sm text-muted">
                            <span x-text="$t('dues.count', { count: rows.length })"></span>
                            <span class="font-mono text-heading" x-text="$currency(rows.reduce((s, d) => s + d.total, 0))"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Segunda via --}}
        <x-ui.modal open="slip !== null" close="slip = null" title="$t('dues.secondCopyTitle', { code: slipUnit?.code ?? '' })"
            subtitle="slip ? $t('dues.secondCopySubtitle', { competence: $competenceMonth(slip.competence), date: $date(slip.dueAt) }) : ''" size="lg">
            <template x-if="slip && slipCharge">
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <h4 class="text-sm font-semibold text-heading" x-text="$t('dues.composition')"></h4>
                        <ul class="mt-3 divide-y divide-themed rounded-xl border border-themed">
                            <li class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs">
                                <span class="text-body" x-text="$t('dues.ordinary')"></span>
                                <span class="font-mono text-heading" x-text="$currency(slip.ordinary)"></span>
                            </li>
                            <li class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs">
                                <span class="text-body" x-text="$t('dues.reserveFund')"></span>
                                <span class="font-mono text-heading" x-text="$currency(slip.reserveFund)"></span>
                            </li>
                            <template x-for="extra in slip.extras" :key="extra.label">
                                <li class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs">
                                    <span class="text-body" x-text="$t('dues.extrasLabels.' + extra.label)"></span>
                                    <span class="font-mono text-heading" x-text="$currency(extra.amount)"></span>
                                </li>
                            </template>
                            <li class="flex items-center justify-between gap-3 bg-gray-50 px-3.5 py-2.5 text-xs dark:bg-gray-800/60">
                                <span class="font-semibold text-heading" x-text="$t('common.total')"></span>
                                <span class="font-mono font-bold text-heading" x-text="$currency(slip.total)"></span>
                            </li>
                            <template x-if="slip.paidAt">
                                <li class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs">
                                    <span class="text-body" x-text="$t('dues.paidAt')"></span>
                                    <span class="text-success-600" x-text="$date(slip.paidAt)"></span>
                                </li>
                            </template>
                        </ul>
                        <p class="mt-3 text-xs text-muted" x-text="$t('dues.printHint')"></p>
                    </div>

                    <x-cd.interest-breakdown charge="slipCharge" charged-on-pay="slip.paidAt ? slip.interest : null" />
                </div>
            </template>

            <x-slot:footer>
                <button type="button" @click="slip = null"
                    class="focus-ring rounded-lg border border-themed px-4 py-2 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                    x-text="$t('common.close')"></button>
                <template x-if="slip && $q.dueStatus(slip) !== 'paga'">
                    <button type="button" @click="onPay(slip); slip = null"
                        class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('dues.pay')"></button>
                </template>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function duesPage() {
                return {
                    term: '',
                    status: 'todas',
                    slip: null,
                    get expense() {
                        return $q.rateableExpense($store.condo.entries, $store.filters.competence);
                    },
                    get expenseCount() {
                        return $store.condo.entries.filter((e) => e.competence === $store.filters.competence && e.kind === 'despesa').length;
                    },
                    get ap() {
                        return $q.apportion(this.expense, $store.condo.units);
                    },
                    get arrears() {
                        return $q.delinquency($store.condo.dues, { competence: $store.filters.competence });
                    },
                    get rows() {
                        const q = this.term.trim().toLowerCase();
                        const block = $store.filters.block;
                        return $q.duesOfCompetence($store.condo.dues, $store.filters.competence)
                            .filter((due) => {
                                const unit = $store.condo.unit(due.unitId);
                                if (!unit) return false;
                                if (block !== 'todos' && unit.block !== block) return false;
                                if (this.status !== 'todas' && $q.dueStatus(due) !== this.status) return false;
                                if (!q) return true;
                                const owner = ($q.ownerOf(unit, $store.condo.people)?.name ?? '').toLowerCase();
                                return unit.code.toLowerCase().includes(q) || owner.includes(q);
                            })
                            .sort((a, b) => {
                                const ua = $store.condo.unit(a.unitId);
                                const ub = $store.condo.unit(b.unitId);
                                return (ua?.code ?? '').localeCompare(ub?.code ?? '');
                            });
                    },
                    get slipUnit() {
                        return this.slip ? $store.condo.unit(this.slip.unitId) : undefined;
                    },
                    get slipCharge() {
                        return this.slip ? $q.computeInterest(this.slip, $store.condo.settings) : null;
                    },
                    onGenerate() {
                        const result = $store.condo.generateDues($store.filters.competence);
                        if (result.duplicated) $store.ui.notifyWarning($t('dues.generateDuplicated'));
                        else $store.ui.notifySuccess($t('dues.generateDone', { count: result.created }));
                    },
                    onPay(due) {
                        const unit = $store.condo.unit(due.unitId);
                        $store.condo.payDue(due.id);
                        $store.ui.notifySuccess($t('dues.paid', { code: unit?.code ?? '' }));
                    },
                    reopenDue(due) {
                        $store.condo.reopenDue(due.id);
                        $store.ui.notifySuccess($t('dues.reopened'));
                    },
                    toggleAgreement(due, st) {
                        $store.condo.setAgreement(due.id, st !== 'acordo');
                        $store.ui.notifySuccess($t('dues.agreementDone'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
