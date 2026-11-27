@props([
    'area' => 'area',
    'full' => 'false',
])
{{-- Cartão de área comum — porte de components/cd/AreaCard.tsx. Espera rodar
     dentro de um x-for cuja variável de loop é `area` (ou o nome passado em
     `$area`). --}}
<article class="surface-card flex h-full flex-col overflow-hidden rounded-2xl border shadow-theme-sm transition hover:shadow-theme-md"
    x-data="{ get rules() { return ({{ $full }}) ? ({{ $area }}).rules : ({{ $area }}).rules.slice(0, 2) } }">
    <div class="relative h-44 overflow-hidden">
        <img :src="cdImage(({{ $area }}).seeds[0], 800, 480)" :alt="$t('areas.items.' + ({{ $area }}).slug + '.name')"
            loading="lazy" class="h-full w-full object-cover" />
        <span class="absolute top-3 left-3 flex items-center gap-1.5 rounded-full bg-white/90 px-2.5 py-1 text-xs font-medium text-gray-900 backdrop-blur dark:bg-gray-900/80 dark:text-gray-100">
            <x-ui.icon-dyn expr="$q.AREA_ICON[({{ $area }}).slug] ?? 'calendar'"
                :names="['party', 'flame', 'ball', 'droplet', 'laptop', 'calendar']" :size="13" />
            <span x-text="({{ $area }}).feeAmount > 0 ? $currency(({{ $area }}).feeAmount) : $t('areas.free')"></span>
        </span>
    </div>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="text-base font-semibold text-heading" x-text="$t('areas.items.' + ({{ $area }}).slug + '.name')"></h3>
        <p class="mt-1.5 text-sm text-muted" x-text="$t('areas.items.' + ({{ $area }}).slug + '.desc')"></p>

        <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
            <div>
                <dt class="text-muted" x-text="$t('settings.areaCapacity')"></dt>
                <dd class="mt-0.5 font-medium text-heading" x-text="$t('areas.capacity', { count: ({{ $area }}).capacity })"></dd>
            </div>
            <div>
                <dt class="text-muted" x-text="$t('settings.areaHours')"></dt>
                <dd class="mt-0.5 font-medium text-heading" x-text="$t('areas.openHours', { open: ({{ $area }}).openHour, close: ({{ $area }}).closeHour })"></dd>
            </div>
        </dl>

        <ul class="mt-4 space-y-1.5 text-xs text-muted">
            <li class="flex items-start gap-2">
                <x-icon name="clock" :size="13" class="mt-0.5 shrink-0 text-brand-500" />
                <span x-text="$t('areas.minHours', { count: ({{ $area }}).minHours })"></span>
            </li>
            <li class="flex items-start gap-2">
                <x-icon name="calendar" :size="13" class="mt-0.5 shrink-0 text-brand-500" />
                <span x-text="$t('areas.maxPerMonth', { count: ({{ $area }}).maxPerMonth })"></span>
            </li>
            <template x-for="rule in rules" :key="rule">
                <li class="flex items-start gap-2">
                    <x-icon name="check" :size="13" class="mt-0.5 shrink-0 text-success-500" />
                    <span x-text="$t('areas.rules.' + rule)"></span>
                </li>
            </template>
        </ul>
    </div>
</article>
