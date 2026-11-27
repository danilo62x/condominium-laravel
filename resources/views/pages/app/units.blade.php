{{-- Porte de src/pages/app/UnitsPage.tsx — tabela por bloco/andar com
     proprietário, morador, fração ideal e situação financeira. --}}
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="unitsPage()">
        <x-app.page-header title="$t('units.title')" subtitle="$t('units.subtitle')" />

        <x-ui.filter-bar search="term" searchPlaceholder="$t('units.searchPlaceholder')">
            <x-ui.filter-select model="$store.filters.block" label="$t('units.filterBlock')">
                <option value="todos" x-text="$t('units.allBlocks')"></option>
                <template x-for="b in blocks" :key="b">
                    <option :value="b" x-text="$t('common.block') + ' ' + b"></option>
                </template>
            </x-ui.filter-select>
        </x-ui.filter-bar>

        <div class="grid gap-5 lg:grid-cols-4">
            <div class="lg:col-span-3">
                <template x-if="rows.length === 0">
                    <div class="surface-card rounded-2xl border">
                        <x-ui.empty-state icon="building" title="$t('units.empty')" description="$t('units.emptyDesc')">
                            <button type="button" @click="term = ''; $store.filters.setBlock('todos')"
                                class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                                x-text="$t('common.clearFilters')"></button>
                        </x-ui.empty-state>
                    </div>
                </template>

                <template x-if="rows.length > 0">
                    <div class="surface-card overflow-hidden rounded-2xl border shadow-theme-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[860px] text-left text-sm">
                                <thead>
                                    <tr class="border-b border-themed">
                                        <th class="px-5 py-3 font-medium text-muted" x-text="$t('units.colCode')"></th>
                                        <th class="px-5 py-3 font-medium text-muted" x-text="$t('units.colFloor')"></th>
                                        <th class="px-5 py-3 font-medium text-muted" x-text="$t('units.colKind')"></th>
                                        <th class="px-5 py-3 text-right font-medium text-muted" x-text="$t('units.colArea')"></th>
                                        <th class="px-5 py-3 text-right font-medium text-muted" x-text="$t('units.colFraction')"></th>
                                        <th class="px-5 py-3 font-medium text-muted" x-text="$t('units.colOwner')"></th>
                                        <th class="px-5 py-3 font-medium text-muted" x-text="$t('units.colResident')"></th>
                                        <th class="px-5 py-3 font-medium text-muted" x-text="$t('units.colFinance')"></th>
                                        <th class="px-5 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="unit in rows" :key="unit.id">
                                        <tr class="border-b border-themed last:border-0 hover:bg-gray-50 dark:hover:bg-white/5">
                                            <td class="px-5 py-3">
                                                <a :href="'{{ url('/app/unidades') }}/' + unit.id"
                                                    class="inline-flex items-center gap-2 font-medium text-heading hover:text-brand-600">
                                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                                        <x-ui.icon-dyn expr="$q.UNIT_KIND_ICON[unit.kind]" :names="['home', 'building', 'store', 'car']" :size="14" />
                                                    </span>
                                                    <span x-text="unit.code"></span>
                                                </a>
                                            </td>
                                            <td class="px-5 py-3 text-muted" x-text="$t($q.floorKey(unit.floor).key, $q.floorKey(unit.floor).params)"></td>
                                            <td class="px-5 py-3 text-muted" x-text="$t('unitKind.' + unit.kind)"></td>
                                            <td class="px-5 py-3 text-right font-mono text-muted" x-text="unit.areaM2 + ' ' + $t('common.sqm')"></td>
                                            <td class="px-5 py-3 text-right font-mono text-heading" x-text="$fractionPercent(unit.fraction) + '%'"></td>
                                            <td class="max-w-[180px] truncate px-5 py-3 text-body" x-text="ownerOf(unit)?.name ?? '—'"></td>
                                            <td class="max-w-[180px] px-5 py-3 text-body">
                                                <span class="block truncate" x-text="residentsOf(unit)[0]?.name ?? '—'"></span>
                                                <span class="block text-xs text-muted" x-text="unit.residentIds.includes(unit.ownerId) ? $t('units.ownerLives') : $t('units.rented')"></span>
                                            </td>
                                            <td class="px-5 py-3">
                                                <span x-data="{ get st() { return standing(unit.id) } }">
                                                    <x-ui.badge :color="'st.color'" dot>
                                                        <span x-text="$t('units.' + st.key)"></span>
                                                    </x-ui.badge>
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <a :href="'{{ url('/app/unidades') }}/' + unit.id"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-heading"
                                                    :aria-label="$t('common.details')">
                                                    <x-icon name="chevron-right" :size="15" />
                                                </a>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-themed px-5 py-3 text-sm">
                            <span class="text-muted" x-text="$t('units.sumShown', { count: rows.length })"></span>
                            <span class="flex flex-wrap items-center gap-x-5 gap-y-1">
                                <span class="text-muted">
                                    <span x-text="$t('units.totalArea') + ': '"></span>
                                    <span class="font-mono font-medium text-heading" x-text="totalArea + ' ' + $t('common.sqm')"></span>
                                </span>
                                <span class="text-muted">
                                    <span x-text="$t('units.colFraction') + ': '"></span>
                                    <span class="font-mono font-medium text-heading" x-text="filteredPercent.toFixed(4) + '%'"></span>
                                </span>
                            </span>
                        </div>
                    </div>
                </template>
            </div>

            <aside class="space-y-5">
                <x-cd.fraction-bar percent="totalPercent" closed="totalClosed" units="$store.condo.units.length"
                    note="rows.length !== $store.condo.units.length ? $t('units.sumFiltered', { count: $store.condo.units.length }) : null" />
            </aside>
        </div>
    </div>

    @push('scripts')
        <script>
            function unitsPage() {
                return {
                    term: '',
                    get blocks() {
                        return $q.blocksOf($store.condo.units);
                    },
                    ownerOf(unit) {
                        return $q.ownerOf(unit, $store.condo.people);
                    },
                    residentsOf(unit) {
                        return $q.residentsOf(unit, $store.condo.people);
                    },
                    get rows() {
                        const q = this.term.trim().toLowerCase();
                        const block = $store.filters.block;
                        return $q.sortUnits($store.condo.units).filter((u) => {
                            if (block !== 'todos' && u.block !== block) return false;
                            if (!q) return true;
                            const owner = (this.ownerOf(u)?.name ?? '').toLowerCase();
                            const residents = this.residentsOf(u).map((p) => p.name.toLowerCase()).join(' ');
                            return u.code.toLowerCase().includes(q) || owner.includes(q) || residents.includes(q);
                        });
                    },
                    get filteredPercent() {
                        return $q.fractionSumPercent(this.rows);
                    },
                    get totalPercent() {
                        return $q.fractionSumPercent($store.condo.units);
                    },
                    get totalClosed() {
                        return $q.fractionsClosed($store.condo.units);
                    },
                    get totalArea() {
                        return this.rows.reduce((sum, u) => sum + u.areaM2, 0);
                    },
                    /** Situação financeira derivada: vencido manda, depois acordo. */
                    standing(unitId) {
                        const d = $q.delinquency($store.condo.dues, { unitId });
                        if (d.overdue > 0) return { key: 'financeOverdue', color: 'error' };
                        if (d.agreement > 0) return { key: 'financeAgreement', color: 'brand' };
                        return { key: 'financeOk', color: 'success' };
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
