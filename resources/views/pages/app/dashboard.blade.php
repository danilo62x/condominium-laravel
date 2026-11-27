{{-- Porte de src/pages/app/DashboardPage.tsx — KPIs, gráfico receita x
     despesa, cotas vencendo e últimas ocorrências, tudo derivado do store. --}}
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="dashboardPage()">
        <x-app.page-header title="$t('dashboard.title')"
            subtitle="$t('dashboard.subtitle', { competence: $competenceMonth($store.filters.competence) })" />

        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <x-cd.kpi-card title="$t('dashboard.kpiDelinquency')" value="arrears.rate.toFixed(1) + '%'"
                hint="$t('dashboard.kpiDelinquencyHint', { competence: $competenceMonth($store.filters.competence) })"
                icon="percent" accent="arrears.rate > 5 ? 'error' : 'success'" />
            <x-cd.kpi-card title="$t('dashboard.kpiBalance', { competence: $competenceMonth(closedCompetence) })"
                value="$currency(closedBalance.balance)" hint="$t('dashboard.kpiBalanceHint')" icon="wallet"
                accent="closedBalance.balance >= 0 ? 'success' : 'error'" />
            <x-cd.kpi-card title="$t('dashboard.kpiBookings')" value="week.length" hint="$t('dashboard.kpiBookingsHint')"
                icon="calendar" accent="'brand'" />
            <x-cd.kpi-card title="$t('dashboard.kpiTickets')" value="openTickets.length"
                hint="$t('dashboard.kpiTicketsHint', { count: late.length })" icon="wrench"
                accent="late.length > 0 ? 'warning' : 'info'" />
        </div>

        <div class="mt-5 grid gap-5 xl:grid-cols-3">
            <div class="surface-card rounded-2xl border p-5 shadow-theme-sm xl:col-span-2">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.chartTitle')"></h2>
                        <p class="mt-0.5 text-sm text-muted" x-text="$t('dashboard.chartSubtitle')"></p>
                    </div>
                    <a href="{{ url('/app/prestacao') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 dark:text-brand-400">
                        <span x-text="$t('appNav.ledger')"></span>
                        <x-icon name="arrow-right" :size="15" />
                    </a>
                </div>
                <div class="mt-4">
                    <x-cd.revenue-chart series="series" :height="320" />
                </div>
            </div>

            <div class="space-y-5">
                <x-cd.fraction-bar percent="fractionPercent" closed="fractionsClosed" units="$store.condo.units.length" />

                <div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                    <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.overdueTitle')"></h2>
                    <template x-if="overdue.length === 0">
                        <p class="mt-3 text-sm text-muted" x-text="$t('dashboard.overdueEmpty')"></p>
                    </template>
                    <template x-if="overdue.length > 0">
                        <ul class="mt-3 divide-y divide-themed">
                            <template x-for="due in overdue" :key="due.id">
                                <li class="flex items-center justify-between gap-3 py-2.5">
                                    <x-cd.unit-tag unit="$store.condo.unit(due.unitId)" link="true" />
                                    <span class="text-right">
                                        <span class="block font-mono text-sm font-medium text-error-500" x-text="$currency(due.total)"></span>
                                        <span class="block text-xs text-muted" x-text="$date(due.dueAt)"></span>
                                    </span>
                                </li>
                            </template>
                        </ul>
                    </template>
                    <a href="{{ url('/app/cotas') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 dark:text-brand-400">
                        <span x-text="$t('dashboard.seeDues')"></span>
                        <x-icon name="arrow-right" :size="15" />
                    </a>
                </div>
            </div>
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-2">
            <section class="surface-card rounded-2xl border shadow-theme-sm">
                <header class="flex flex-col gap-1 border-b border-themed px-5 py-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.dueSoonTitle')"></h2>
                        <p class="mt-0.5 text-sm text-muted" x-text="$t('dashboard.dueSoonSubtitle')"></p>
                    </div>
                </header>

                <template x-if="soon.length === 0">
                    <x-ui.empty-state icon="receipt" title="$t('dashboard.dueSoonEmpty')" description="$t('dashboard.dueSoonEmptyDesc')" />
                </template>
                <template x-if="soon.length > 0">
                    <ul class="divide-y divide-themed">
                        <template x-for="due in soon" :key="due.id">
                            <li class="flex items-center justify-between gap-3 px-5 py-3">
                                <x-cd.unit-tag unit="$store.condo.unit(due.unitId)" detailed="true" link="true" />
                                <div class="flex shrink-0 items-center gap-3">
                                    <span class="text-right">
                                        <span class="block font-mono text-sm font-medium text-heading" x-text="$currency(due.total)"></span>
                                        <span class="block text-xs text-muted" x-text="$date(due.dueAt)"></span>
                                    </span>
                                    <x-cd.pills type="due" value="$q.dueStatus(due)" />
                                </div>
                            </li>
                        </template>
                    </ul>
                </template>
            </section>

            <section class="surface-card rounded-2xl border shadow-theme-sm">
                <header class="flex flex-col gap-1 border-b border-themed px-5 py-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.ticketsTitle')"></h2>
                        <p class="mt-0.5 text-sm text-muted" x-text="$t('dashboard.ticketsSubtitle')"></p>
                    </div>
                    <a href="{{ url('/app/ocorrencias') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 dark:text-brand-400">
                        <span x-text="$t('dashboard.seeTickets')"></span>
                        <x-icon name="arrow-right" :size="15" />
                    </a>
                </header>

                <template x-if="latestTickets.length === 0">
                    <x-ui.empty-state icon="wrench" title="$t('dashboard.ticketsEmpty')" description="$t('dashboard.ticketsEmptyDesc')" />
                </template>
                <template x-if="latestTickets.length > 0">
                    <ul class="divide-y divide-themed">
                        <template x-for="ticket in latestTickets" :key="ticket.id">
                            <li class="px-5 py-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-heading" x-text="ticket.title"></p>
                                        <p class="mt-0.5 text-xs text-muted"
                                            x-text="($store.condo.unit(ticket.unitId)?.code ?? '') + ' · ' + $t('ticketKind.' + ticket.kind)"></p>
                                    </div>
                                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                                        <x-cd.pills type="ticket" value="ticket.status" />
                                        <x-cd.pills type="priority" value="ticket.priority" />
                                    </div>
                                </div>
                                <p class="mt-1.5 text-xs" :class="$q.ticketLateDays(ticket) > 0 ? 'text-error-500' : 'text-muted'"
                                    x-text="$q.ticketLateDays(ticket) > 0 ? $t('tickets.lateBy', { count: $q.ticketLateDays(ticket) }) : $t('tickets.dueAt', { date: $date(ticket.dueAt) })"></p>
                            </li>
                        </template>
                    </ul>
                </template>
            </section>
        </div>
    </div>

    @push('scripts')
        <script>
            function dashboardPage() {
                return {
                    get closedCompetence() {
                        return CD.closedCompetence;
                    },
                    get arrears() {
                        return $q.delinquency($store.condo.dues, { competence: $store.filters.competence });
                    },
                    get closedBalance() {
                        return $q.ledgerSummary($store.condo.entries, CD.closedCompetence);
                    },
                    get week() {
                        return $q.upcomingBookings($store.condo.bookings, 7);
                    },
                    get openTickets() {
                        return $q.openTickets($store.condo.tickets);
                    },
                    get late() {
                        return this.openTickets.filter((t) => $q.isTicketLate(t));
                    },
                    get soon() {
                        return $q.dueSoon($store.condo.dues, 60).slice(0, 6);
                    },
                    get overdue() {
                        return $q.overdueDues($store.condo.dues).slice(0, 6);
                    },
                    get latestTickets() {
                        return [...this.openTickets].sort((a, b) => b.openedAt.localeCompare(a.openedAt)).slice(0, 6);
                    },
                    get fractionPercent() {
                        return $q.fractionSumPercent($store.condo.units);
                    },
                    get fractionsClosed() {
                        return $q.fractionsClosed($store.condo.units);
                    },
                    get series() {
                        return $q.revenueExpenseSeries($store.condo.entries, CD.competences);
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
