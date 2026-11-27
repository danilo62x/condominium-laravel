@props([
    'charge' => 'null',
    'chargedOnPay' => 'null',
])
{{-- A memória de multa e juros de uma cota vencida — porte de
     components/cd/InterestBreakdown.tsx. O `interest` gravado na cota só
     existe depois da baixa; até lá tudo aqui vem do cálculo. --}}
<div x-data="{
        get charge() { return {{ $charge }} },
        get chargedOnPay() { return {{ $chargedOnPay }} },
        localeOf() { return { 'pt-BR': 'pt-BR', en: 'en-US', es: 'es-ES' }[$lang] || 'pt-BR' },
        numberFmt(v, digits = 4) {
            return new Intl.NumberFormat(this.localeOf(), { minimumFractionDigits: 0, maximumFractionDigits: digits }).format(v);
        },
        lineLabel(line) {
            if (line.key === 'principal') return $t('interest.principal');
            if (line.key === 'fine') return $t('interest.fine', { percent: this.numberFmt(line.params?.percent ?? 0, 2) });
            if (line.key === 'interest') return $t('interest.interest', { count: line.params?.count ?? 0 });
            return $t('interest.total');
        },
    }"
    class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h4 class="flex items-center gap-2 text-sm font-semibold text-heading">
            <x-icon name="calculator" :size="16" class="text-brand-500" />
            <span x-text="$t('interest.title')"></span>
        </h4>
        <template x-if="charge.days > 0">
            <span class="rounded-full bg-error-50 px-2.5 py-1 text-xs font-medium text-error-600 dark:bg-error-500/15 dark:text-error-500"
                x-text="$t('interest.lateBy', { count: charge.days })"></span>
        </template>
    </div>

    <template x-if="charge.days === 0">
        <div class="flex items-start gap-2 rounded-lg bg-success-50 px-3 py-2.5 text-xs text-success-700 dark:bg-success-500/15 dark:text-success-500">
            <x-icon name="check-circle" :size="16" class="mt-0.5 shrink-0" />
            <span x-text="$t('interest.onTime')"></span>
        </div>
    </template>

    <ul class="divide-y divide-themed rounded-xl border border-themed">
        <template x-for="(line, i) in charge.lines" :key="line.key + '-' + i">
            <li class="flex items-start justify-between gap-3 px-3.5 py-2.5" :class="line.check ? 'bg-gray-50 dark:bg-gray-800/60' : ''">
                <span class="min-w-0 text-xs" :class="line.check ? 'font-semibold text-heading' : 'text-body'">
                    <span x-text="lineLabel(line)"></span>
                    <template x-if="line.key === 'interest'">
                        <span class="mt-0.5 block text-[11px] text-muted"
                            x-text="$t('interest.interestHint', { monthly: numberFmt(line.params?.monthly ?? 0, 2), daily: numberFmt(line.params?.daily ?? 0, 4) })"></span>
                    </template>
                </span>
                <span class="shrink-0 font-mono text-sm" :class="line.check ? 'font-bold text-heading' : 'font-medium text-heading'"
                    x-text="$currency(line.amount)"></span>
            </li>
        </template>
    </ul>

    <p class="text-xs text-muted" x-text="$t('interest.chargedNote')"></p>
    <template x-if="chargedOnPay != null && chargedOnPay > 0">
        <p class="text-xs text-muted" x-text="$t('interest.chargedOnPay', { value: $currency(chargedOnPay) })"></p>
    </template>
</div>
