{{-- Rodapé do site público — porte de components/layout/PublicFooter.tsx. --}}
@php
    $links = [
        ['href' => url('/'), 'key' => 'nav.home'],
        ['href' => url('/areas'), 'key' => 'nav.areas'],
        ['href' => url('/avisos'), 'key' => 'nav.notices'],
        ['href' => url('/documentos'), 'key' => 'nav.documents'],
        ['href' => url('/contato'), 'key' => 'nav.contact'],
    ];
    $settings = \App\Support\CdData::condo();
@endphp
<footer class="surface-card border-t border-themed" x-data>
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col items-start justify-between gap-8 lg:flex-row">
            <div class="max-w-sm min-w-0">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-500 text-white">
                        <x-icon name="building" :size="18" />
                    </span>
                    <span class="text-lg font-bold text-heading" x-text="$t('brand')"></span>
                </a>
                <p class="mt-4 text-sm text-muted" x-text="$t('landing.footer.tagline')"></p>
                <p class="mt-4 text-sm font-medium text-heading">{{ $settings['name'] }}</p>
                <p class="text-sm text-muted">{{ $settings['address'] }}</p>
                <p class="text-sm text-muted">{{ $settings['city'] }}</p>
            </div>
            <div class="flex min-w-0 flex-wrap gap-x-10 gap-y-2 text-sm">
                @foreach ($links as $link)
                    <a href="{{ $link['href'] }}" class="text-muted transition hover:text-brand-600"
                        x-text="$t('{{ $link['key'] }}')"></a>
                @endforeach
                <a href="{{ route('login') }}" class="text-muted transition hover:text-brand-600"
                    x-text="$t('nav.login')"></a>
            </div>
        </div>
        <div class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-themed pt-6 sm:flex-row">
            <p class="text-xs text-muted" x-text="'© {{ date('Y') }} ' + $t('brand') + '. ' + $t('landing.footer.rights')"></p>
            <div class="flex items-center gap-3">
                @foreach (['phone', 'mail', 'globe'] as $social)
                    <a href="#" onclick="event.preventDefault()" aria-label="{{ $social }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full border border-themed text-muted transition hover:text-brand-500">
                        <x-icon :name="$social" :size="16" />
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</footer>
