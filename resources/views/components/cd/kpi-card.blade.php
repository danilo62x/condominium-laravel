@props([
    'title' => "''",
    'value' => "''",
    'hint' => null,
    'icon' => 'info',
    'accent' => "'brand'",
])
{{-- Indicador da administração — porte de components/cd/KpiCard.tsx. --}}
<div class="surface-card rounded-2xl border p-5 shadow-theme-sm"
    x-data="{
        get accentBg() { return ({ brand: 'bg-brand-50 dark:bg-brand-500/15', success: 'bg-success-50 dark:bg-success-500/15', warning: 'bg-warning-50 dark:bg-warning-500/15', error: 'bg-error-50 dark:bg-error-500/15', info: 'bg-blue-light-50 dark:bg-blue-light-500/15' })[{{ $accent }}] },
        get accentFg() { return ({ brand: 'text-brand-500', success: 'text-success-600', warning: 'text-warning-600', error: 'text-error-500', info: 'text-blue-light-500' })[{{ $accent }}] },
    }">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm leading-snug text-muted" x-text="{{ $title }}"></p>
            <p class="mt-2 text-title-sm font-bold break-words text-heading" x-text="{{ $value }}"></p>
        </div>
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" :class="accentBg">
            <x-icon name="{{ $icon }}" :size="20" x-bind:class="accentFg" />
        </span>
    </div>
    @if ($hint)
        <p class="mt-3 text-xs text-muted" x-text="{{ $hint }}"></p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
