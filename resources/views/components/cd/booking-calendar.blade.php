@props([
    'cells' => '[]',
    'areas' => '[]',
    'units' => '[]',
    'selected' => "''",
    'onSelect' => '',
])
{{-- Grade do mês — porte de components/cd/BookingCalendar.tsx. No celular a
     grade rola dentro do próprio contêiner em vez de esticar a página. --}}
<div class="surface-card overflow-hidden rounded-2xl border shadow-theme-sm"
    x-data="{
        get cells() { return {{ $cells }} },
        get areasList() { return {{ $areas }} },
        get unitsList() { return {{ $units }} },
        weekdays() {
            const locale = { 'pt-BR': 'pt-BR', en: 'en-US', es: 'es-ES' }[$lang] || 'pt-BR';
            const fmt = new Intl.DateTimeFormat(locale, { weekday: 'short' });
            return Array.from({ length: 7 }, (_, i) => fmt.format(new Date(2024, 8, 1 + i)));
        },
        areaOf(id) { return this.areasList.find((a) => a.id === id) },
        codeOf(id) { return this.unitsList.find((u) => u.id === id)?.code ?? '—' },
        chip(status) {
            return {
                solicitada: 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500',
                aprovada: 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',
                recusada: 'bg-error-50 text-error-700 line-through dark:bg-error-500/15 dark:text-error-500',
                cancelada: 'bg-gray-100 text-gray-500 line-through dark:bg-gray-800 dark:text-gray-400',
            }[status];
        },
    }">
    <div class="overflow-x-auto">
        <div class="min-w-[640px]">
            <div class="grid grid-cols-7 border-b border-themed">
                <template x-for="label in weekdays()" :key="label">
                    <div class="px-2 py-2.5 text-center text-xs font-medium text-muted capitalize" x-text="label"></div>
                </template>
            </div>

            <div class="grid grid-cols-7">
                <template x-for="cell in cells" :key="cell.date">
                    <button type="button" @click="{{ $selected }} = cell.date"
                        class="flex min-h-[104px] flex-col gap-1 border-r border-b border-themed p-1.5 text-left transition last:border-r-0"
                        :class="[cell.date === ({{ $selected }}) ? 'bg-brand-50 dark:bg-brand-500/10' : 'hover:bg-gray-50 dark:hover:bg-white/5', cell.inMonth ? '' : 'opacity-45']">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-medium"
                            :class="cell.isToday ? 'bg-brand-500 text-white' : (cell.isPast ? 'text-muted' : 'text-heading')"
                            x-text="cell.day"></span>

                        <span class="flex min-w-0 flex-col gap-1">
                            <template x-for="b in cell.bookings.slice(0, 3)" :key="b.id">
                                <span class="flex min-w-0 items-center gap-1 rounded px-1 py-0.5 text-[10px] leading-tight" :class="chip(b.status)"
                                    :title="(areaOf(b.areaId)?.name ?? '') + ' ' + codeOf(b.unitId) + ' ' + b.startHour + '-' + b.endHour">
                                    <x-ui.icon-dyn expr="$q.AREA_ICON[areaOf(b.areaId)?.slug ?? ''] ?? 'calendar'"
                                        :names="['party', 'flame', 'ball', 'droplet', 'laptop', 'calendar']" :size="10" />
                                    <span class="truncate" x-text="b.startHour + '-' + b.endHour + ' ' + codeOf(b.unitId)"></span>
                                </span>
                            </template>
                            <template x-if="cell.bookings.length > 3">
                                <span class="px-1 text-[10px] text-muted" x-text="'+' + (cell.bookings.length - 3)"></span>
                            </template>
                        </span>
                    </button>
                </template>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-themed px-4 py-3">
        <span class="text-xs font-medium text-muted" x-text="$t('bookings.legendTitle')"></span>
        <template x-for="status in ['aprovada', 'solicitada', 'recusada', 'cancelada']" :key="status">
            <span class="flex items-center gap-1.5 text-xs text-muted">
                <span class="h-3 w-3 rounded" :class="chip(status).split(' ')[0]"></span>
                <span x-text="$t('bookingStatus.' + status)"></span>
            </span>
        </template>
    </div>
</div>
