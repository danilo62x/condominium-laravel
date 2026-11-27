{{-- Porte de src/pages/app/UnitDetailPage.tsx — abas Cadastro, Cotas,
     Reservas e Ocorrências de uma unidade. --}}
@php
    $unitTabs = [
        ['label' => "\$t('unitDetail.tabProfile')", 'icon' => 'user'],
        ['label' => "\$t('unitDetail.tabDues')", 'icon' => 'receipt'],
        ['label' => "\$t('unitDetail.tabBookings')", 'icon' => 'calendar'],
        ['label' => "\$t('unitDetail.tabTickets')", 'icon' => 'wrench'],
    ];
    $unitCrumbs = [
        ['labelKey' => 'appNav.units', 'href' => url('/app/unidades')],
    ];
@endphp
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="unitDetailPage({{ $unitId }})">
        <template x-if="!unit">
            <div>
                <x-app.page-header title="$t('unitDetail.notFound')" />
                <div class="surface-card rounded-2xl border">
                    <x-ui.empty-state icon="building" title="$t('unitDetail.notFound')" description="$t('unitDetail.notFoundDesc')">
                        <a href="{{ url('/app/unidades') }}"
                            class="focus-ring inline-flex rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                            x-text="$t('unitDetail.back')"></a>
                    </x-ui.empty-state>
                </div>
            </div>
        </template>

        <template x-if="unit">
            <div>
                <x-app.page-header title="unit?.code ?? ''"
                    subtitle="unit ? $t('unitDetail.subtitle', { kind: $t('unitKind.' + unit.kind), area: unit.areaM2, fraction: $fractionPercent(unit.fraction) }) : ''"
                    :crumbs="$unitCrumbs">
                    <x-slot:action>
                        <a href="{{ url('/app/unidades') }}"
                            class="focus-ring inline-flex h-10 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                            <x-icon name="chevron-left" :size="16" />
                            <span x-text="$t('unitDetail.back')"></span>
                        </a>
                    </x-slot:action>
                </x-app.page-header>

                <x-ui.tabs model="tab" :tabs="$unitTabs" />

                {{-- Cadastro --}}
                <div x-show="tab === 0" class="mt-5 grid gap-5 lg:grid-cols-2">
                    <div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                        <h3 class="text-sm font-semibold tracking-wider text-muted uppercase" x-text="$t('unitDetail.ownerTitle')"></h3>
                        <template x-if="owner">
                            <div class="mt-4 flex items-center gap-3">
                                <x-ui.avatar src="owner?.avatar" name="owner?.name" size="lg" />
                                <div class="min-w-0">
                                    <p class="font-medium text-heading" x-text="owner.name"></p>
                                    <p class="text-xs text-muted" x-text="$t('personRole.' + owner.role)"></p>
                                    <p class="mt-1 truncate text-xs text-muted" x-text="owner.email"></p>
                                    <p class="text-xs text-muted" x-text="owner.phone"></p>
                                </div>
                            </div>
                        </template>
                        <template x-if="!owner">
                            <p class="mt-3 text-sm text-muted" x-text="$t('common.none')"></p>
                        </template>
                    </div>

                    <div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                        <h3 class="text-sm font-semibold tracking-wider text-muted uppercase" x-text="$t('unitDetail.residentsTitle')"></h3>
                        <template x-if="residents.length === 0">
                            <p class="mt-3 text-sm text-muted" x-text="$t('unitDetail.residentsEmpty')"></p>
                        </template>
                        <template x-if="residents.length > 0">
                            <ul class="mt-4 space-y-3">
                                <template x-for="person in residents" :key="person.id">
                                    <li class="flex items-center gap-3">
                                        <x-ui.avatar src="person.avatar" name="person.name" size="sm" />
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-heading" x-text="person.name"></p>
                                            <p class="truncate text-xs text-muted" x-text="$t('personRole.' + person.role) + ' · ' + person.phone"></p>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </template>
                    </div>

                    <div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                        <h3 class="text-sm font-semibold tracking-wider text-muted uppercase" x-text="$t('unitDetail.vehiclesTitle')"></h3>
                        <template x-if="unit.vehicles.length === 0">
                            <p class="mt-3 text-sm text-muted" x-text="$t('unitDetail.vehiclesEmpty')"></p>
                        </template>
                        <template x-if="unit.vehicles.length > 0">
                            <ul class="mt-4 space-y-2">
                                <template x-for="v in unit.vehicles" :key="v.plate">
                                    <li class="flex items-center justify-between gap-3 text-sm">
                                        <span class="flex items-center gap-2 text-body">
                                            <x-icon name="car" :size="16" class="text-muted" />
                                            <span x-text="v.model"></span>
                                        </span>
                                        <span class="rounded-lg border border-themed px-2 py-0.5 font-mono text-xs text-heading" x-text="v.plate"></span>
                                    </li>
                                </template>
                            </ul>
                        </template>
                    </div>

                    <div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                        <h3 class="text-sm font-semibold tracking-wider text-muted uppercase" x-text="$t('unitDetail.petsTitle')"></h3>
                        <template x-if="unit.pets.length === 0">
                            <p class="mt-3 text-sm text-muted" x-text="$t('unitDetail.petsEmpty')"></p>
                        </template>
                        <template x-if="unit.pets.length > 0">
                            <ul class="mt-4 space-y-2">
                                <template x-for="p in unit.pets" :key="p.name">
                                    <li class="flex items-center gap-2 text-sm text-body">
                                        <x-icon name="paw" :size="16" class="text-muted" />
                                        <span x-text="p.name"></span>
                                        <span class="text-xs text-muted" x-text="$t('pet.' + p.kind)"></span>
                                    </li>
                                </template>
                            </ul>
                        </template>
                    </div>
                </div>

                {{-- Cotas --}}
                <div x-show="tab === 1" class="mt-5 space-y-5">
                    <div class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                        <h3 class="text-sm font-semibold text-heading" x-text="$t('unitDetail.delinquencyTitle')"></h3>
                        <template x-if="arrears.overdue > 0">
                            <div>
                                <p class="mt-2 text-title-sm font-bold text-error-500" x-text="arrears.rate.toFixed(1) + '%'"></p>
                                <p class="mt-1 text-sm text-muted" x-text="$t('unitDetail.delinquencyRate', { rate: arrears.rate.toFixed(1) })"></p>
                            </div>
                        </template>
                        <template x-if="arrears.overdue <= 0">
                            <p class="mt-2 text-sm text-muted" x-text="$t('unitDetail.delinquencyNone')"></p>
                        </template>
                        <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                            <template x-for="item in [
                                    { label: $t('dues.issued'), value: arrears.issued },
                                    { label: $t('dues.collected'), value: arrears.paid },
                                    { label: $t('dues.openValue'), value: arrears.open },
                                    { label: $t('dues.overdueValue'), value: arrears.overdue },
                                    { label: $t('dues.agreementValue'), value: arrears.agreement },
                                ]" :key="item.label">
                                <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                                    <dt class="text-xs text-muted" x-text="item.label"></dt>
                                    <dd class="mt-1 font-mono text-sm font-medium text-heading" x-text="$currency(item.value)"></dd>
                                </div>
                            </template>
                        </dl>
                    </div>

                    <template x-if="unitDues.length === 0">
                        <div class="surface-card rounded-2xl border">
                            <x-ui.empty-state icon="receipt" title="$t('unitDetail.duesEmpty')" />
                        </div>
                    </template>
                    <template x-if="unitDues.length > 0">
                        <div class="surface-card overflow-hidden rounded-2xl border shadow-theme-sm">
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[560px] text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-themed">
                                            <th class="px-5 py-3 font-medium text-muted" x-text="$t('dues.competence')"></th>
                                            <th class="px-5 py-3 text-right font-medium text-muted" x-text="$t('dues.ordinary')"></th>
                                            <th class="px-5 py-3 text-right font-medium text-muted" x-text="$t('dues.reserveFund')"></th>
                                            <th class="px-5 py-3 text-right font-medium text-muted" x-text="$t('common.total')"></th>
                                            <th class="px-5 py-3 font-medium text-muted" x-text="$t('dues.dueAt')"></th>
                                            <th class="px-5 py-3 font-medium text-muted" x-text="$t('common.status')"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="due in unitDues" :key="due.id">
                                            <tr class="border-b border-themed last:border-0">
                                                <td class="px-5 py-3 font-medium text-heading" x-text="$competenceMonth(due.competence)"></td>
                                                <td class="px-5 py-3 text-right font-mono text-muted" x-text="$currency(due.ordinary)"></td>
                                                <td class="px-5 py-3 text-right font-mono text-muted" x-text="$currency(due.reserveFund)"></td>
                                                <td class="px-5 py-3 text-right font-mono font-medium text-heading" x-text="$currency(due.total)"></td>
                                                <td class="px-5 py-3 text-muted" x-text="$date(due.dueAt)"></td>
                                                <td class="px-5 py-3">
                                                    <x-cd.pills type="due" value="$q.dueStatus(due)" />
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Reservas --}}
                <div x-show="tab === 2" class="mt-5">
                    <template x-if="unitBookings.length === 0">
                        <div class="surface-card rounded-2xl border">
                            <x-ui.empty-state icon="calendar" title="$t('unitDetail.bookingsEmpty')" description="$t('unitDetail.bookingsEmptyDesc')" />
                        </div>
                    </template>
                    <template x-if="unitBookings.length > 0">
                        <ul class="surface-card divide-y divide-themed rounded-2xl border shadow-theme-sm">
                            <template x-for="booking in unitBookings" :key="booking.id">
                                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-heading"
                                            x-text="$q.areaById($store.condo.areas, booking.areaId) ? $t('areas.items.' + $q.areaById($store.condo.areas, booking.areaId).slug + '.name') : '—'"></p>
                                        <p class="mt-0.5 text-xs text-muted"
                                            x-text="$date(booking.date) + ' · ' + $t('bookings.hours', { start: booking.startHour, end: booking.endHour })"></p>
                                        <template x-if="booking.note">
                                            <p class="mt-0.5 text-xs text-muted">
                                                <x-cd.seeded-text text="booking.note" scope="bookings.notes" fallback="" />
                                            </p>
                                        </template>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="font-mono text-sm text-heading" x-text="booking.fee > 0 ? $currency(booking.fee) : $t('bookings.free')"></span>
                                        <x-cd.pills type="booking" value="booking.status" />
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </template>
                </div>

                {{-- Ocorrências --}}
                <div x-show="tab === 3" class="mt-5">
                    <template x-if="unitTickets.length === 0">
                        <div class="surface-card rounded-2xl border">
                            <x-ui.empty-state icon="wrench" title="$t('unitDetail.ticketsEmpty')" description="$t('unitDetail.ticketsEmptyDesc')" />
                        </div>
                    </template>
                    <template x-if="unitTickets.length > 0">
                        <ul class="surface-card divide-y divide-themed rounded-2xl border shadow-theme-sm">
                            <template x-for="ticket in unitTickets" :key="ticket.id">
                                <li class="px-5 py-3">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-heading" x-text="ticket.title"></p>
                                            <p class="mt-0.5 text-xs text-muted" x-text="$t('ticketKind.' + ticket.kind) + ' · ' + $date(ticket.openedAt)"></p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <x-cd.pills type="priority" value="ticket.priority" />
                                            <x-cd.pills type="ticket" value="ticket.status" />
                                        </div>
                                    </div>
                                    <p class="mt-1.5 text-xs" :class="$q.ticketLateDays(ticket) > 0 ? 'text-error-500' : 'text-muted'"
                                        x-text="$q.ticketLateDays(ticket) > 0 ? $t('tickets.lateBy', { count: $q.ticketLateDays(ticket) }) : $t('tickets.dueAt', { date: $date(ticket.dueAt) })"></p>
                                </li>
                            </template>
                        </ul>
                    </template>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            function unitDetailPage(unitId) {
                return {
                    tab: 0,
                    unitId,
                    get unit() {
                        return $store.condo.unit(this.unitId);
                    },
                    get owner() {
                        return this.unit ? $q.ownerOf(this.unit, $store.condo.people) : undefined;
                    },
                    get residents() {
                        return this.unit ? $q.residentsOf(this.unit, $store.condo.people) : [];
                    },
                    get unitDues() {
                        return this.unit ? $q.duesOfUnit($store.condo.dues, this.unit.id) : [];
                    },
                    get unitBookings() {
                        return this.unit ? $q.bookingsOfUnit($store.condo.bookings, this.unit.id) : [];
                    },
                    get unitTickets() {
                        return this.unit ? $q.ticketsOfUnit($store.condo.tickets, this.unit.id) : [];
                    },
                    get arrears() {
                        return this.unit
                            ? $q.delinquency($store.condo.dues, { unitId: this.unit.id })
                            : { issued: 0, paid: 0, open: 0, overdue: 0, agreement: 0, rate: 0 };
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
