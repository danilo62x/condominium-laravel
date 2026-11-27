{{-- Porte de src/pages/app/AssembliesPage.tsx — convocação, pauta, votação
     por unidade com peso da fração, quórum e ata gerada. --}}
<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="assembliesPage()">
        <x-app.page-header title="$t('assemblies.title')" subtitle="$t('assemblies.subtitle')" />

        <template x-if="!assembly">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="gavel" title="$t('assemblies.empty')" description="$t('assemblies.emptyDesc')" />
            </div>
        </template>

        <template x-if="assembly">
            <div class="grid gap-5 xl:grid-cols-4">
                {{-- Convocações --}}
                <aside class="xl:col-span-1">
                    <h2 class="mb-3 text-sm font-semibold tracking-wider text-muted uppercase" x-text="$t('assemblies.listTitle')"></h2>
                    <ul class="space-y-3">
                        <template x-for="row in $store.condo.assemblies" :key="row.id">
                            <li x-data="{ get phase() { return $q.assemblyPhase(row) } }">
                                <button type="button" @click="selectedId = row.id"
                                    class="focus-ring w-full rounded-2xl border p-4 text-left transition"
                                    :class="row.id === assembly.id ? 'border-brand-500 bg-brand-25 dark:bg-brand-500/10' : 'surface-card hover:border-brand-300'">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.badge :color="'({ convocada: \'warning\', \'em-votacao\': \'brand\', encerrada: \'gray\' })[phase]'" dot>
                                            <span x-text="$t('assemblyPhase.' + phase)"></span>
                                        </x-ui.badge>
                                        <span class="font-mono text-xs text-muted" x-text="row.code"></span>
                                    </div>
                                    <p class="mt-2 text-sm font-medium text-heading" x-text="row.title"></p>
                                    <p class="mt-1 text-xs text-muted" x-text="$t('assemblies.happensAt', { date: $date(row.happensAt) })"></p>
                                </button>
                            </li>
                        </template>
                    </ul>
                </aside>

                {{-- Assembleia selecionada --}}
                <div class="space-y-5 xl:col-span-3">
                    <section class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :color="'({ convocada: \'warning\', \'em-votacao\': \'brand\', encerrada: \'gray\' })[phase]'" dot>
                                <span x-text="$t('assemblyPhase.' + phase)"></span>
                            </x-ui.badge>
                            <x-ui.badge color="'gray'">
                                <span x-text="$t('assemblyKind.' + assembly.kind)"></span>
                            </x-ui.badge>
                            <span class="font-mono text-xs text-muted" x-text="assembly.code"></span>
                        </div>
                        <h2 class="mt-3 text-lg font-semibold text-heading" x-text="assembly.title"></h2>
                        <ul class="mt-3 grid gap-2 text-sm text-muted sm:grid-cols-3">
                            <li class="flex items-center gap-2">
                                <x-icon name="megaphone" :size="15" class="shrink-0 text-brand-500" />
                                <span x-text="$t('assemblies.calledAt', { date: $date(assembly.calledAt) })"></span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="calendar" :size="15" class="shrink-0 text-brand-500" />
                                <span x-text="$t('assemblies.happensAt', { date: $date(assembly.happensAt) })"></span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="scale" :size="15" class="shrink-0 text-brand-500" />
                                <span x-text="$t('assemblies.quorumRequired', { percent: assembly.quorumPercent })"></span>
                            </li>
                        </ul>
                    </section>

                    <div class="grid gap-5 lg:grid-cols-3">
                        <div class="lg:col-span-1">
                            <x-cd.quorum-meter quorum="quorum" />
                        </div>

                        {{-- Voto --}}
                        <div class="surface-card rounded-2xl border p-5 shadow-theme-sm lg:col-span-2">
                            <h3 class="text-sm font-semibold text-heading" x-text="$t('assemblies.voteTitle')"></h3>

                            <label class="mt-4 block space-y-1.5">
                                <span class="block text-sm font-medium text-heading" x-text="$t('assemblies.voteUnit')"></span>
                                <select x-model.number="voterId" class="focus-ring w-full rounded-lg border border-themed bg-transparent px-3.5 py-2.5 text-sm text-body sm:max-w-xs">
                                    <template x-for="u in sortedUnits" :key="u.id">
                                        <option :value="u.id" x-text="u.code"></option>
                                    </template>
                                </select>
                            </label>

                            <template x-if="voter">
                                <p class="mt-2 text-xs text-muted" x-text="$t('assemblies.voteWeight', { percent: $fractionPercent(voter.fraction) })"></p>
                            </template>

                            <template x-if="voter && !firstItemEligibility.allowed">
                                <p class="mt-3 flex items-start gap-2 rounded-lg bg-error-50 px-3 py-2.5 text-xs text-error-700 dark:bg-error-500/15 dark:text-error-500">
                                    <x-icon name="user-x" :size="15" class="mt-0.5 shrink-0" />
                                    <span x-text="$t('assemblies.blocked.' + firstItemEligibility.reason, { value: $currency(firstItemEligibility.overdue ?? 0) })"></span>
                                </p>
                            </template>
                        </div>
                    </div>

                    {{-- Pauta --}}
                    <section>
                        <h3 class="mb-3 text-sm font-semibold tracking-wider text-muted uppercase" x-text="$t('assemblies.agendaTitle')"></h3>

                        <div class="space-y-5">
                            <template x-for="(item, index) in assembly.agenda" :key="item.id">
                                <article class="surface-card rounded-2xl border p-5 shadow-theme-sm"
                                    x-data="{
                                        get tally() { return $q.tallyItem(assembly, item.id, $store.condo.units, $store.condo.dues) },
                                        get eligibility() { return voter ? $q.voteEligibility(voter, assembly, item.id, $store.condo.dues) : { allowed: false, reason: 'inactive' } },
                                    }">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                            x-text="$t('assemblies.agendaItem', { n: index + 1 })"></span>
                                        <h4 class="text-base font-semibold text-heading" x-text="$t('assemblies.agenda.' + item.title)"></h4>
                                    </div>
                                    <p class="mt-2 text-sm text-muted" x-text="item.description"></p>

                                    <div class="mt-5 grid gap-5 lg:grid-cols-2">
                                        <x-cd.vote-tally tally="tally" />

                                        <div>
                                            <h5 class="text-sm font-semibold text-heading" x-text="$t('assemblies.voteOption')"></h5>
                                            <div class="mt-3 flex flex-wrap gap-2">
                                                <template x-for="option in item.options" :key="option">
                                                    <button type="button" :disabled="!eligibility.allowed" @click="choice[item.id] = option"
                                                        class="focus-ring rounded-lg border px-3.5 py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50"
                                                        :class="choice[item.id] === option ? 'border-brand-500 bg-brand-500 text-white' : 'border-themed text-body hover:bg-gray-50 dark:hover:bg-gray-800'"
                                                        x-text="$t('assemblies.options.' + option)"></button>
                                                </template>
                                            </div>

                                            <button type="button" :disabled="!eligibility.allowed || !choice[item.id]" @click="onVote(item.id)"
                                                class="focus-ring mt-4 inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600 disabled:opacity-50">
                                                <x-icon name="vote" :size="16" />
                                                <span x-text="$t('assemblies.voteCta')"></span>
                                            </button>

                                            <template x-if="!eligibility.allowed">
                                                <p class="mt-3 text-xs text-muted"
                                                    x-text="$t('assemblies.blocked.' + eligibility.reason, { value: $currency(eligibility.overdue ?? 0) })"></p>
                                            </template>
                                        </div>
                                    </div>
                                </article>
                            </template>
                        </div>
                    </section>

                    {{-- Ata --}}
                    <section class="surface-card rounded-2xl border p-5 shadow-theme-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h3 class="flex items-center gap-2 text-sm font-semibold text-heading">
                                <x-icon name="gavel" :size="16" class="text-brand-500" />
                                <span x-text="$t('assemblies.minutesTitle')"></span>
                            </h3>
                            <template x-if="!assembly.minutes">
                                <button type="button" @click="onIssueMinutes()" :disabled="!canIssue"
                                    class="focus-ring inline-flex h-10 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600 disabled:opacity-50">
                                    <x-icon name="file-text" :size="16" />
                                    <span x-text="$t('assemblies.minutesIssue')"></span>
                                </button>
                            </template>
                        </div>

                        <template x-if="assembly.minutes">
                            <p class="mt-4 text-sm leading-relaxed text-body" x-text="assembly.minutes"></p>
                        </template>
                        <template x-if="!assembly.minutes">
                            <div>
                                <p class="mt-4 text-sm text-muted" x-text="$t('assemblies.minutesEmpty')"></p>
                                <template x-if="!canIssue">
                                    <p class="mt-3 flex items-start gap-2 rounded-lg bg-warning-50 px-3 py-2.5 text-xs text-warning-700 dark:bg-warning-500/15 dark:text-warning-500">
                                        <x-icon name="alert-triangle" :size="15" class="mt-0.5 shrink-0" />
                                        <span x-text="$t('assemblies.minutesBlocked')"></span>
                                    </p>
                                </template>
                            </div>
                        </template>
                    </section>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            function assembliesPage() {
                const sortedUnits = $q.sortUnits($store.condo.units);
                const openAssembly = $store.condo.assemblies.find((a) => $q.assemblyPhase(a) === 'em-votacao') ?? $store.condo.assemblies[0];
                return {
                    selectedId: openAssembly?.id ?? 0,
                    voterId: sortedUnits[0]?.id ?? 1,
                    choice: {},
                    get sortedUnits() {
                        return $q.sortUnits($store.condo.units);
                    },
                    get assembly() {
                        return $store.condo.assemblies.find((a) => a.id === this.selectedId) ?? openAssembly;
                    },
                    get phase() {
                        return this.assembly ? $q.assemblyPhase(this.assembly) : 'convocada';
                    },
                    get quorum() {
                        return this.assembly ? $q.assemblyQuorum(this.assembly, $store.condo.units, $store.condo.dues) : null;
                    },
                    get voter() {
                        return $store.condo.unit(this.voterId);
                    },
                    get canIssue() {
                        return this.assembly ? $q.canIssueMinutes(this.assembly, $store.condo.units, $store.condo.dues) : false;
                    },
                    get firstItemEligibility() {
                        if (!this.voter || !this.assembly) return { allowed: true };
                        return $q.voteEligibility(this.voter, this.assembly, this.assembly.agenda[0].id, $store.condo.dues);
                    },
                    onVote(itemId) {
                        if (!this.voter) return;
                        const option = this.choice[itemId];
                        if (!option) return;
                        const result = $store.condo.castVote(this.assembly.id, itemId, this.voter.id, option);
                        if (!result.ok) {
                            const reason = result.eligibility.reason ?? 'closed';
                            $store.ui.notifyError($t('assemblies.blocked.' + reason, { value: $currency(result.eligibility.overdue ?? 0) }));
                            return;
                        }
                        $store.ui.notifySuccess($t('assemblies.voted', { code: this.voter.code }));
                    },
                    onIssueMinutes() {
                        const text = $t('assemblies.minutesGenerated', { code: this.assembly.code, percent: this.quorum.percent.toFixed(2) });
                        if ($store.condo.issueMinutes(this.assembly.id, text)) $store.ui.notifySuccess($t('assemblies.minutesDone'));
                        else $store.ui.notifyError($t('assemblies.minutesBlocked'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
