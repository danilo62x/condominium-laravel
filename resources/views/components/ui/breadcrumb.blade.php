@props(['items' => []])
{{-- Espelha condominium/react src/components/ui/Breadcrumb.tsx.
     Cada item: ['labelKey'|'label', 'href'?, 'icon'?] --}}
<nav aria-label="Breadcrumb" x-data>
    <ol class="flex flex-wrap items-center gap-1.5 text-sm">
        @foreach ($items as $i => $item)
            @php($last = $i === count($items) - 1)
            <li class="flex items-center gap-1.5">
                @if (!empty($item['href']) && !$last)
                    <a href="{{ $item['href'] }}" class="inline-flex items-center gap-1.5 text-muted transition hover:text-brand-600 dark:hover:text-brand-400">
                        @isset($item['icon'])<x-icon name="{{ $item['icon'] }}" :size="15" />@endisset
                        <span @isset($item['labelKey']) data-i18n="{{ $item['labelKey'] }}" x-text="$t('{{ $item['labelKey'] }}')" @endisset>{{ $item['label'] ?? '' }}</span>
                    </a>
                @else
                    <span @if ($last) aria-current="page" @endif class="inline-flex items-center gap-1.5 {{ $last ? 'font-medium text-heading' : 'text-muted' }}">
                        @isset($item['icon'])<x-icon name="{{ $item['icon'] }}" :size="15" />@endisset
                        <span @isset($item['labelKey']) data-i18n="{{ $item['labelKey'] }}" x-text="$t('{{ $item['labelKey'] }}')" @endisset>{{ $item['label'] ?? '' }}</span>
                    </span>
                @endif
                @unless ($last)
                    <x-icon name="chevron-right" :size="14" class="text-gray-400" />
                @endunless
            </li>
        @endforeach
    </ol>
</nav>
