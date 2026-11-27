{{-- Porte de src/pages/app/BookingsPage.tsx — calendário das áreas, com
     aprovação, conflito bloqueado e taxa. --}}
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="bookingsPage()">
        <x-app.page-header title="$t('bookings.title')" subtitle="$t('bookings.subtitle')">
            <x-slot:action>
                <button type="button" @click="formOpen = true"
                    class="focus-ring inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span x-text="$t('bookings.newCta')"></span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="surface-card mb-5 flex flex-col gap-3 rounded-xl border p-4 lg:flex-row lg:items-center">
            <label class="flex items-center gap-2 text-sm text-muted">
                <span class="whitespace-nowrap" x-text="$t('bookings.filterArea')"></span>
                <select x-model="areaFilter"
                    class="focus-ring rounded-lg border border-themed bg-transparent px-3 py-2 text-sm text-body">
                    <option value="todas" x-text="$t('bookings.allAreas')"></option>
                    <template x-for="a in $store.condo.areas" :key="a.id">
                        <option :value="a.id" x-text="$t('areas.items.' + a.slug + '.name')"></option>
                    </template>
                </select>
            </label>

            <div class="flex items-center gap-2 lg:ml-auto">
                <button type="button" @click="shiftMonth(-1)" :aria-label="$t('bookings.monthPrev')"
                    class="focus-ring flex h-10 w-10 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-heading">
                    <x-icon name="chevron-left" :size="16" />
                </button>
                <span class="min-w-[120px] text-center text-sm font-medium text-heading first-letter:uppercase" x-text="$competenceMonth(month)"></span>
                <button type="button" @click="shiftMonth(1)" :aria-label="$t('bookings.monthNext')"
                    class="focus-ring flex h-10 w-10 items-center justify-center rounded-lg border border-themed text-muted transition hover:text-heading">
                    <x-icon name="chevron-right" :size="16" />
                </button>
            </div>
        </div>

        <div class="grid gap-5 xl:grid-cols-3">
            <div class="xl:col-span-2">
                <template x-if="monthBookings === 0">
                    <div class="surface-card rounded-2xl border">
                        <x-ui.empty-state icon="calendar" title="$t('bookings.empty')" description="$t('bookings.emptyDesc')">
                            <button type="button" @click="areaFilter = 'todas'; month = defaultMonth()"
                                class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                                x-text="$t('common.clearFilters')"></button>
                        </x-ui.empty-state>
                    </div>
                </template>
                <template x-if="monthBookings > 0">
                    <x-cd.booking-calendar cells="cells" areas="$store.condo.areas" units="$store.condo.units" selected="selected" />
                </template>
            </div>

            <div class="space-y-5">
                <section class="surface-card rounded-2xl border shadow-theme-sm">
                    <header class="border-b border-themed px-5 py-4">
                        <h2 class="text-base font-semibold text-heading" x-text="$t('bookings.dayTitle', { date: $date(selected) })"></h2>
                    </header>

                    <template x-if="dayBookings.length === 0">
                        <x-ui.empty-state icon="calendar" title="$t('bookings.dayEmpty')" description="$t('bookings.dayEmptyDesc')" />
                    </template>
                    <template x-if="dayBookings.length > 0">
                        <ul class="divide-y divide-themed">
                            <template x-for="booking in dayBookings" :key="booking.id">
                                <li class="px-5 py-4" x-data="{ get area() { return $q.areaById($store.condo.areas, booking.areaId) } }">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="flex items-center gap-2 text-sm font-medium text-heading">
                                                <x-ui.icon-dyn expr="$q.AREA_ICON[area?.slug ?? ''] ?? 'calendar'"
                                                    :names="['party', 'flame', 'ball', 'droplet', 'laptop', 'calendar']" :size="15" iconClass="text-brand-500" />
                                                <span x-text="area ? $t('areas.items.' + area.slug + '.name') : '—'"></span>
                                            </p>
                                            <p class="mt-1 text-xs text-muted"
                                                x-text="$t('bookings.hours', { start: booking.startHour, end: booking.endHour }) + ' · ' + $t('bookings.duration', { count: booking.endHour - booking.startHour })"></p>
                                            <template x-if="booking.note">
                                                <p class="mt-0.5 text-xs text-muted">
                                                    <x-cd.seeded-text text="booking.note" scope="bookings.notes" fallback="" />
                                                </p>
                                            </template>
                                        </div>
                                        <x-cd.pills type="booking" value="booking.status" />
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                        <x-cd.unit-tag unit="$store.condo.unit(booking.unitId)" link="true" />
                                        <span class="font-mono text-sm text-heading" x-text="booking.fee > 0 ? $currency(booking.fee) : $t('bookings.free')"></span>
                                    </div>

                                    <template x-if="booking.status === 'solicitada' || booking.status === 'aprovada'">
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <template x-if="booking.status === 'solicitada'">
                                                <span class="contents">
                                                    <button type="button" @click="onApprove(booking.id)"
                                                        class="focus-ring inline-flex items-center gap-1.5 rounded-lg bg-success-500 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-success-600">
                                                        <x-icon name="check" :size="13" />
                                                        <span x-text="$t('bookings.approve')"></span>
                                                    </button>
                                                    <button type="button" @click="$store.condo.rejectBooking(booking.id); $store.ui.notifySuccess($t('bookings.rejected'))"
                                                        class="focus-ring inline-flex items-center gap-1.5 rounded-lg border border-themed px-3 py-1.5 text-xs font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                                                        <x-icon name="x" :size="13" />
                                                        <span x-text="$t('bookings.reject')"></span>
                                                    </button>
                                                </span>
                                            </template>
                                            <button type="button" @click="$store.condo.cancelBooking(booking.id); $store.ui.notifySuccess($t('bookings.cancelled'))"
                                                class="focus-ring inline-flex items-center gap-1.5 rounded-lg border border-themed px-3 py-1.5 text-xs font-medium text-error-600 transition hover:bg-error-50 dark:hover:bg-error-500/10">
                                                <x-icon name="trash" :size="13" />
                                                <span x-text="$t('bookings.cancel')"></span>
                                            </button>
                                        </div>
                                    </template>
                                </li>
                            </template>
                        </ul>
                    </template>
                </section>

                <section class="surface-card rounded-2xl border shadow-theme-sm">
                    <header class="border-b border-themed px-5 py-4">
                        <h2 class="text-base font-semibold text-heading" x-text="$t('bookings.weekTitle')"></h2>
                    </header>
                    <template x-if="week.length === 0">
                        <p class="px-5 py-6 text-sm text-muted" x-text="$t('bookings.weekEmpty')"></p>
                    </template>
                    <template x-if="week.length > 0">
                        <ul class="divide-y divide-themed">
                            <template x-for="booking in week.slice(0, 8)" :key="booking.id">
                                <li class="flex items-center justify-between gap-3 px-5 py-2.5" x-data="{ get area() { return $q.areaById($store.condo.areas, booking.areaId) } }">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm text-body" x-text="area ? $t('areas.items.' + area.slug + '.name') : '—'"></span>
                                        <span class="block text-xs text-muted"
                                            x-text="$date(booking.date) + ' · ' + $t('bookings.hours', { start: booking.startHour, end: booking.endHour })"></span>
                                    </span>
                                    <span class="shrink-0 text-xs font-medium text-heading" x-text="$store.condo.unit(booking.unitId)?.code"></span>
                                </li>
                            </template>
                        </ul>
                    </template>
                </section>
            </div>
        </div>

        {{-- Nova reserva --}}
        <x-ui.modal open="formOpen" close="formOpen = false" title="$t('bookings.newTitle')" subtitle="$t('bookings.newSubtitle')" size="lg">
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('bookings.area')"></span>
                    <select x-model.number="draft.areaId" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body">
                        <template x-for="a in $store.condo.areas" :key="a.id">
                            <option :value="a.id" x-text="$t('areas.items.' + a.slug + '.name')"></option>
                        </template>
                    </select>
                </label>

                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('bookings.unit')"></span>
                    <select x-model.number="draft.unitId" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body">
                        <template x-for="u in sortedUnits" :key="u.id">
                            <option :value="u.id" x-text="u.code"></option>
                        </template>
                    </select>
                </label>

                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('bookings.date')"></span>
                    <input type="date" x-model="draft.date" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body" />
                </label>

                <div class="grid grid-cols-2 gap-3">
                    <label class="space-y-1.5">
                        <span class="block text-sm font-medium text-heading" x-text="$t('bookings.start')"></span>
                        <select x-model.number="draft.startHour" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body">
                            <template x-for="h in hours" :key="h">
                                <option :value="h" x-text="String(h).padStart(2, '0') + $t('common.hoursShort')"></option>
                            </template>
                        </select>
                    </label>
                    <label class="space-y-1.5">
                        <span class="block text-sm font-medium text-heading" x-text="$t('bookings.end')"></span>
                        <select x-model.number="draft.endHour" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body">
                            <template x-for="h in hours" :key="h">
                                <option :value="h" x-text="String(h).padStart(2, '0') + $t('common.hoursShort')"></option>
                            </template>
                        </select>
                    </label>
                </div>

                <label class="space-y-1.5 sm:col-span-2">
                    <span class="block text-sm font-medium text-heading" x-text="$t('bookings.note')"></span>
                    <input x-model="draft.note" :placeholder="$t('bookings.notePlaceholder')"
                        class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body placeholder:text-muted" />
                </label>
            </div>

            <template x-if="draftArea">
                <div class="mt-5 rounded-xl border border-themed p-4">
                    <h4 class="text-xs font-semibold tracking-wider text-muted uppercase" x-text="$t('bookings.ruleTitle')"></h4>
                    <ul class="mt-2 space-y-1 text-xs text-muted">
                        <li x-text="$t('areas.openHours', { open: draftArea.openHour, close: draftArea.closeHour })"></li>
                        <li x-text="$t('areas.minHours', { count: draftArea.minHours })"></li>
                        <li x-text="$t('areas.maxPerMonth', { count: draftArea.maxPerMonth })"></li>
                        <li x-text="$t('bookings.usedThisMonth', { count: usedInMonth })"></li>
                        <li x-text="$t('bookings.fee') + ': ' + (draftArea.feeAmount > 0 ? $currency(draftArea.feeAmount) : $t('bookings.free'))"></li>
                    </ul>
                </div>
            </template>

            <div class="mt-4 flex items-start gap-2 rounded-lg px-3 py-2.5 text-xs"
                :class="check.ok ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500' : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-500'">
                <x-ui.icon-dyn expr="check.ok ? 'check-circle' : 'alert-triangle'" :names="['check-circle', 'alert-triangle']" :size="15" iconClass="mt-0.5 shrink-0" />
                <span x-text="check.ok ? $t('bookings.duration', { count: Math.max(0, draft.endHour - draft.startHour) }) : $t('bookings.issues.' + check.issue, check.params ?? {})"></span>
            </div>

            <x-slot:footer>
                <button type="button" @click="formOpen = false"
                    class="focus-ring rounded-lg border border-themed px-4 py-2 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                    x-text="$t('common.cancel')"></button>
                <button type="button" @click="submitDraft()" :disabled="!check.ok"
                    class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600 disabled:opacity-50"
                    x-text="$t('bookings.submit')"></button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function bookingsPage() {
                function todayIso() {
                    const d = new Date();
                    const pad = (n) => String(n).padStart(2, '0');
                    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
                }
                function defaultMonth() {
                    const d = new Date();
                    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
                }
                return {
                    month: defaultMonth(),
                    selected: todayIso(),
                    formOpen: false,
                    areaFilter: 'todas',
                    hours: Array.from({ length: 17 }, (_, i) => i + 7),
                    draft: {
                        areaId: 1,
                        unitId: $q.sortUnits($store.condo.units)[0]?.id ?? 1,
                        date: todayIso(),
                        startHour: 18,
                        endHour: 22,
                        note: '',
                    },
                    defaultMonth,
                    get sortedUnits() {
                        return $q.sortUnits($store.condo.units);
                    },
                    get cells() {
                        return $q.bookingCalendar($store.condo.bookings, this.month, this.areaFilter);
                    },
                    get monthBookings() {
                        return this.cells.filter((c) => c.inMonth).reduce((sum, c) => sum + c.bookings.length, 0);
                    },
                    get dayBookings() {
                        const list = $q.bookingsOfDate($store.condo.bookings, this.selected);
                        return this.areaFilter === 'todas' ? list : list.filter((b) => b.areaId === this.areaFilter);
                    },
                    get week() {
                        return $q.upcomingBookings($store.condo.bookings, 7);
                    },
                    get draftArea() {
                        return $q.areaById($store.condo.areas, this.draft.areaId);
                    },
                    get check() {
                        return $q.checkBooking(this.draft, this.draftArea, $store.condo.bookings, $store.condo.units);
                    },
                    get usedInMonth() {
                        return $q.bookingsInMonth($store.condo.bookings, this.draft.unitId, this.draft.areaId, this.draft.date).length;
                    },
                    shiftMonth(delta) {
                        const [y, m] = this.month.split('-').map(Number);
                        const d = new Date(y, m - 1 + delta, 1);
                        this.month = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
                    },
                    onApprove(id) {
                        const result = $store.condo.approveBooking(id);
                        if (!result.ok) $store.ui.notifyError($t('bookings.issues.' + result.issue, result.params ?? {}));
                        else $store.ui.notifySuccess($t('bookings.approved'));
                    },
                    submitDraft() {
                        const result = $store.condo.requestBooking(this.draft);
                        if (!result.ok) {
                            $store.ui.notifyError($t('bookings.issues.' + result.issue, result.params ?? {}));
                            return;
                        }
                        const unit = $store.condo.unit(this.draft.unitId);
                        $store.ui.notifySuccess($t('bookings.created', { code: unit?.code ?? '' }));
                        this.formOpen = false;
                        this.selected = this.draft.date;
                        this.month = this.draft.date.slice(0, 7);
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
