@props([
    'unit' => 'null',
    'detailed' => false,
    'link' => false,
])
{{-- O código da unidade com o ícone do tipo — porte de components/cd/UnitTag.tsx. --}}
<span x-data="{ get u() { return {{ $unit }} } }">
    <template x-if="!u">
        <span class="text-muted">—</span>
    </template>
    <template x-if="u">
        @if ($link)
            <a :href="'{{ url('/app/unidades') }}/' + u.id" class="inline-flex min-w-0 items-center gap-2 transition hover:opacity-80">
        @else
            <span class="inline-flex min-w-0 items-center gap-2">
        @endif
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                <x-ui.icon-dyn expr="$q.UNIT_KIND_ICON[u.kind]" :names="['home', 'building', 'store', 'car']" :size="14" />
            </span>
            <span class="min-w-0">
                <span class="block font-medium text-heading" x-text="u.code"></span>
                @if ($detailed)
                    <span class="block text-xs text-muted"
                        x-text="$t('unitKind.' + u.kind) + ' · ' + $t($q.floorKey(u.floor).key, $q.floorKey(u.floor).params)"></span>
                @endif
            </span>
        @if ($link)
            </a>
        @else
            </span>
        @endif
    </template>
</span>
