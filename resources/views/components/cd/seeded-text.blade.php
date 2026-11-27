@props([
    'text' => "''",
    'scope' => 'bookings.notes',
    'fallback' => '—',
])
{{-- Texto de exemplo chega como `#chave` e é traduzido; o que o síndico digita
     aparece exatamente como digitou. Porte de components/cd/SeededText.tsx. --}}
<span x-data="{
        get raw() { return {{ $text }} },
        get token() { return $q.seededToken(this.raw) },
    }"
    x-text="!raw ? '{{ $fallback }}' : (token ? $t('{{ $scope }}.' + token) : raw)"></span>
