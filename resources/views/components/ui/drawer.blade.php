@props([
    'open' => 'false',
    'close' => '',
    'title' => "''",
    'subtitle' => null,
    'width' => 'max-w-lg',
])
{{-- Painel deslizante lateral — porte de components/ui/Drawer.tsx (usado no
     detalhe da ocorrência). $open é uma expressão Alpine; $close é o corpo do
     @click de fechar. --}}
<div x-show="{{ $open }}" x-cloak class="fixed inset-0 z-[80]">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="{{ $close }}"></div>
    <div class="absolute inset-y-0 right-0 flex w-full {{ $width }}">
        <div class="surface-card flex h-full w-full flex-col border-l shadow-theme-xl"
            x-show="{{ $open }}"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full">
            <header class="flex items-center justify-between gap-3 border-b border-themed px-5 py-4">
                <div class="min-w-0">
                    <h3 class="truncate text-base font-semibold text-heading" x-text="{{ $title }}"></h3>
                    @if ($subtitle)
                        <p class="mt-0.5 truncate text-xs text-muted" x-text="{{ $subtitle }}"></p>
                    @endif
                </div>
                <button type="button" aria-label="Fechar" @click="{{ $close }}"
                    class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                    <x-icon name="x" :size="20" />
                </button>
            </header>
            <div class="flex-1 overflow-y-auto px-5 py-5">{{ $slot }}</div>
        </div>
    </div>
</div>
