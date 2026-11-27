{{-- Porte de src/pages/app/TicketsPage.tsx — chamados dos moradores por tipo
     e prioridade, com responsável, prazo e histórico. --}}
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="ticketsPage()">
        <x-app.page-header title="$t('tickets.title')" subtitle="$t('tickets.subtitle')">
            <x-slot:action>
                <button type="button" @click="formOpen = true"
                    class="focus-ring inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="16" />
                    <span x-text="$t('tickets.newCta')"></span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <div class="surface-card mb-5 rounded-xl border p-4">
            <h2 class="text-xs font-semibold tracking-wider text-muted uppercase" x-text="$t('tickets.slaTitle')"></h2>
            <div class="mt-3 flex flex-wrap gap-3">
                <template x-for="p in CD.priorities" :key="p">
                    <span class="flex items-center gap-2 rounded-lg bg-gray-50 px-3 py-1.5 dark:bg-gray-800/60">
                        <x-cd.pills type="priority" value="p" />
                        <span class="text-xs text-muted" x-text="$t('tickets.slaDays', { count: CD.slaDays[p] })"></span>
                    </span>
                </template>
            </div>
            <p class="mt-3 text-xs text-muted" x-text="$t('tickets.slaHint')"></p>
        </div>

        <x-ui.filter-bar search="term" searchPlaceholder="$t('tickets.searchPlaceholder')">
            <x-ui.filter-select model="status" label="$t('tickets.filterStatus')">
                <option value="todas" x-text="$t('common.allF')"></option>
                <template x-for="s in CD.ticketStatuses" :key="s">
                    <option :value="s" x-text="$t('ticketStatus.' + s)"></option>
                </template>
            </x-ui.filter-select>
            <x-ui.filter-select model="priority" label="$t('tickets.filterPriority')">
                <option value="todas" x-text="$t('common.allF')"></option>
                <template x-for="p in CD.priorities" :key="p">
                    <option :value="p" x-text="$t('priority.' + p)"></option>
                </template>
            </x-ui.filter-select>
            <x-ui.filter-select model="kind" label="$t('tickets.filterKind')">
                <option value="todos" x-text="$t('common.all')"></option>
                <template x-for="k in CD.ticketKinds" :key="k">
                    <option :value="k" x-text="$t('ticketKind.' + k)"></option>
                </template>
            </x-ui.filter-select>
        </x-ui.filter-bar>

        <p class="mb-3 text-xs text-muted">
            <span x-text="$t('tickets.count', { count: rows.length })"></span>
            <template x-if="lateCount > 0">
                <span> · <span class="text-error-500" x-text="$t('tickets.lateCount', { count: lateCount })"></span></span>
            </template>
        </p>

        <template x-if="rows.length === 0">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="wrench" title="$t('tickets.empty')" description="$t('tickets.emptyDesc')">
                    <button type="button" @click="term = ''; status = 'todas'; priority = 'todas'; kind = 'todos'"
                        class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('common.clearFilters')"></button>
                </x-ui.empty-state>
            </div>
        </template>

        <template x-if="rows.length > 0">
            <ul class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <template x-for="ticket in rows" :key="ticket.id">
                    <li x-data="{
                            get owner() { return $q.personById($store.condo.people, ticket.ownerId) },
                            get deadline() { return deadlineText(ticket) },
                        }">
                        <button type="button" @click="detailId = ticket.id"
                            class="surface-card focus-ring flex h-full w-full flex-col rounded-2xl border p-5 text-left shadow-theme-sm transition hover:shadow-theme-md">
                            <div class="flex items-start justify-between gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                    <x-ui.icon-dyn expr="$q.TICKET_KIND_ICON[ticket.kind]" :names="['wrench', 'volume', 'shield', 'broom', 'inbox']" :size="17" />
                                </span>
                                <div class="flex flex-col items-end gap-1.5">
                                    <x-cd.pills type="ticket" value="ticket.status" />
                                    <x-cd.pills type="priority" value="ticket.priority" />
                                </div>
                            </div>

                            <h3 class="mt-3 text-sm font-semibold text-heading" x-text="ticket.title"></h3>
                            <p class="mt-1.5 line-clamp-2 text-xs text-muted" x-text="ticket.description"></p>

                            <div class="mt-4 flex items-center justify-between gap-3">
                                <x-cd.unit-tag unit="$store.condo.unit(ticket.unitId)" />
                                <span class="text-xs text-muted" x-text="$date(ticket.openedAt)"></span>
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-3 border-t border-themed pt-3">
                                <span class="flex min-w-0 items-center gap-2">
                                    <x-ui.avatar src="owner?.avatar" name="owner?.name" size="xs" />
                                    <span class="truncate text-xs text-muted" x-text="owner?.name ?? '—'"></span>
                                </span>
                                <span class="shrink-0 text-xs font-medium" :class="deadline.late ? 'text-error-500' : 'text-muted'" x-text="deadline.text"></span>
                            </div>
                        </button>
                    </li>
                </template>
            </ul>
        </template>

        {{-- Detalhe --}}
        <x-ui.drawer open="detail !== null" close="detailId = null" title="detail?.title ?? ''"
            subtitle="detail ? (($store.condo.unit(detail.unitId)?.code ?? '') + ' · ' + $t('ticketKind.' + detail.kind)) : ''">
            <template x-if="detail">
                <div class="space-y-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-cd.pills type="ticket" value="detail.status" />
                        <x-cd.pills type="priority" value="detail.priority" />
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium"
                            :class="deadlineText(detail).late ? 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'"
                            x-text="deadlineText(detail).text"></span>
                    </div>

                    <p class="text-sm text-body" x-text="detail.description"></p>

                    <dl class="grid grid-cols-2 gap-3 text-xs">
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                            <dt class="text-muted" x-text="$t('tickets.openedBy')"></dt>
                            <dd class="mt-1 font-medium text-heading" x-text="$q.personById($store.condo.people, detail.openedById)?.name ?? '—'"></dd>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                            <dt class="text-muted" x-text="$t('tickets.owner')"></dt>
                            <dd class="mt-1 font-medium text-heading" x-text="$q.personById($store.condo.people, detail.ownerId)?.name ?? '—'"></dd>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                            <dt class="text-muted" x-text="$t('common.date')"></dt>
                            <dd class="mt-1 font-medium text-heading" x-text="$date(detail.openedAt)"></dd>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                            <dt class="text-muted" x-text="$t('tickets.slaTitle')"></dt>
                            <dd class="mt-1 font-medium text-heading" x-text="$t('tickets.slaDays', { count: CD.slaDays[detail.priority] })"></dd>
                        </div>
                    </dl>

                    <div>
                        <h4 class="text-sm font-semibold text-heading" x-text="$t('tickets.moveTo')"></h4>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="s in CD.ticketStatuses" :key="s">
                                <button type="button" :disabled="detail.status === s" @click="moveTo(s)"
                                    class="focus-ring rounded-lg border border-themed px-3 py-1.5 text-xs font-medium text-body transition hover:bg-gray-50 disabled:opacity-40 dark:hover:bg-gray-800"
                                    x-text="$t('ticketStatus.' + s)"></button>
                            </template>
                        </div>
                    </div>

                    <label class="block space-y-1.5">
                        <span class="block text-sm font-semibold text-heading" x-text="$t('tickets.assign')"></span>
                        <select x-model.number="assignTo" @change="doAssign()"
                            class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body">
                            <template x-for="p in staff" :key="p.id">
                                <option :value="p.id" x-text="p.name"></option>
                            </template>
                        </select>
                    </label>

                    <div>
                        <h4 class="text-sm font-semibold text-heading" x-text="$t('tickets.historyTitle')"></h4>
                        <ol class="mt-3 space-y-3 border-l border-themed pl-4">
                            <template x-for="(entry, i) in detail.log" :key="i">
                                <li class="relative">
                                    <span class="absolute -left-[21px] top-1.5 h-2 w-2 rounded-full bg-brand-500"></span>
                                    <p class="text-sm text-body">
                                        <x-cd.seeded-text text="entry.text" scope="tickets.log" />
                                    </p>
                                    <p class="mt-0.5 text-xs text-muted"
                                        x-text="($q.personById($store.condo.people, entry.byId)?.name ?? '—') + ' · ' + $datetime(entry.at)"></p>
                                </li>
                            </template>
                        </ol>

                        <div class="mt-4 flex gap-2">
                            <input x-model="note" :placeholder="$t('tickets.notePlaceholder')"
                                class="focus-ring min-w-0 flex-1 rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body placeholder:text-muted" />
                            <button type="button" :disabled="!note.trim()" @click="addNote()"
                                class="focus-ring shrink-0 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600 disabled:opacity-50"
                                x-text="$t('tickets.addNote')"></button>
                        </div>
                    </div>
                </div>
            </template>
        </x-ui.drawer>

        {{-- Nova ocorrência --}}
        <x-ui.modal open="formOpen" close="formOpen = false" title="$t('tickets.newTitle')" subtitle="$t('tickets.newSubtitle')" size="lg">
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('tickets.fieldUnit')"></span>
                    <select x-model.number="draft.unitId" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body">
                        <template x-for="u in sortedUnits" :key="u.id">
                            <option :value="u.id" x-text="u.code"></option>
                        </template>
                    </select>
                </label>

                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('tickets.fieldKind')"></span>
                    <select x-model="draft.kind" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body">
                        <template x-for="k in CD.ticketKinds" :key="k">
                            <option :value="k" x-text="$t('ticketKind.' + k)"></option>
                        </template>
                    </select>
                </label>

                <label class="space-y-1.5 sm:col-span-2">
                    <span class="block text-sm font-medium text-heading" x-text="$t('tickets.fieldTitle')"></span>
                    <input x-model="draft.title" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body" />
                </label>

                <label class="space-y-1.5 sm:col-span-2">
                    <span class="block text-sm font-medium text-heading" x-text="$t('tickets.fieldDescription')"></span>
                    <textarea rows="4" x-model="draft.description" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body"></textarea>
                </label>

                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('tickets.fieldPriority')"></span>
                    <select x-model="draft.priority" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body">
                        <template x-for="p in CD.priorities" :key="p">
                            <option :value="p" x-text="$t('priority.' + p)"></option>
                        </template>
                    </select>
                </label>

                <label class="space-y-1.5">
                    <span class="block text-sm font-medium text-heading" x-text="$t('tickets.fieldOwner')"></span>
                    <select x-model.number="draft.ownerId" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body">
                        <template x-for="p in staff" :key="p.id">
                            <option :value="p.id" x-text="p.name"></option>
                        </template>
                    </select>
                </label>
            </div>

            <p class="mt-4 flex items-start gap-2 rounded-lg bg-brand-50 px-3 py-2.5 text-xs text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">
                <x-icon name="clock" :size="15" class="mt-0.5 shrink-0" />
                <span x-text="$t('tickets.slaHint') + ' ' + $t('tickets.slaDays', { count: CD.slaDays[draft.priority] })"></span>
            </p>

            <x-slot:footer>
                <button type="button" @click="formOpen = false"
                    class="focus-ring rounded-lg border border-themed px-4 py-2 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                    x-text="$t('common.cancel')"></button>
                <button type="button" @click="submitDraft()" :disabled="!draft.title.trim()"
                    class="focus-ring rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600 disabled:opacity-50"
                    x-text="$t('tickets.submit')"></button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function ticketsPage() {
                const sortedUnits = $q.sortUnits($store.condo.units);
                return {
                    term: '',
                    status: 'todas',
                    priority: 'todas',
                    kind: 'todos',
                    detailId: null,
                    formOpen: false,
                    note: '',
                    assignTo: null,
                    draft: {
                        unitId: sortedUnits[0]?.id ?? 1,
                        kind: 'manutencao',
                        title: '',
                        description: '',
                        priority: 'media',
                        ownerId: 2,
                    },
                    get sortedUnits() {
                        return sortedUnits;
                    },
                    get staff() {
                        return $store.condo.people.filter((p) => p.role === 'sindico' || p.role === 'zelador' || p.role === 'conselho');
                    },
                    get rows() {
                        const q = this.term.trim().toLowerCase();
                        return $store.condo.tickets
                            .filter((ticket) => {
                                if (this.status !== 'todas' && ticket.status !== this.status) return false;
                                if (this.priority !== 'todas' && ticket.priority !== this.priority) return false;
                                if (this.kind !== 'todos' && ticket.kind !== this.kind) return false;
                                if (!q) return true;
                                const code = ($store.condo.unit(ticket.unitId)?.code ?? '').toLowerCase();
                                return ticket.title.toLowerCase().includes(q) || ticket.description.toLowerCase().includes(q) || code.includes(q);
                            })
                            .sort((a, b) => b.openedAt.localeCompare(a.openedAt));
                    },
                    get lateCount() {
                        return this.rows.filter((r) => $q.isTicketLate(r)).length;
                    },
                    get detail() {
                        const t = this.detailId ? $store.condo.tickets.find((x) => x.id === this.detailId) : null;
                        if (t) this.assignTo = t.ownerId;
                        return t ?? null;
                    },
                    deadlineText(ticket) {
                        const lateDays = $q.ticketLateDays(ticket);
                        if (lateDays > 0) return { text: $t('tickets.lateBy', { count: lateDays }), late: true };
                        const hours = $q.ticketHoursLeft(ticket);
                        if (ticket.status === 'resolvida' || ticket.status === 'cancelada') return { text: $t('tickets.onTime'), late: false };
                        if (hours <= 48) return { text: $t('tickets.hoursLeft', { count: Math.max(0, hours) }), late: false };
                        return { text: $t('tickets.dueAt', { date: $date(ticket.dueAt) }), late: false };
                    },
                    moveTo(s) {
                        $store.condo.moveTicket(this.detail.id, s);
                        $store.ui.notifySuccess($t('tickets.moved', { status: $t('ticketStatus.' + s) }));
                    },
                    doAssign() {
                        $store.condo.assignTicket(this.detail.id, this.assignTo);
                        $store.ui.notifySuccess($t('tickets.assigned'));
                    },
                    addNote() {
                        if (!this.note.trim()) return;
                        $store.condo.addTicketNote(this.detail.id, 1, this.note.trim());
                        this.note = '';
                        $store.ui.notifySuccess($t('tickets.noteAdded'));
                    },
                    submitDraft() {
                        if (!this.draft.title.trim()) return;
                        const ticket = $store.condo.openTicket(this.draft);
                        const unit = $store.condo.unit(ticket.unitId);
                        $store.ui.notifySuccess($t('tickets.created', { code: unit?.code ?? '' }));
                        this.formOpen = false;
                        this.draft.title = '';
                        this.draft.description = '';
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
