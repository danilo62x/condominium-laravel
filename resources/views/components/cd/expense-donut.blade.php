@props([
    'rows' => '[]',
    'height' => 340,
])
{{-- Composição da despesa por rubrica — porte do donut de LedgerPage.tsx. --}}
<div x-data="{
        chart: null,
        get rows() { return {{ $rows }} },
        options() {
            const rows = this.rows;
            return {
                series: rows.map((r) => r.amount),
                labels: rows.map((r) => $t('ledger.categories.' + r.category)),
                chart: { type: 'donut', height: {{ $height }}, fontFamily: 'Outfit, sans-serif', background: 'transparent' },
                theme: { mode: $store.ui.darkMode ? 'dark' : 'light' },
                legend: { position: 'bottom' },
                dataLabels: { enabled: false },
                tooltip: { y: { formatter: (v) => $currency(v) } },
                colors: ['#465fff', '#12b76a', '#f79009', '#f04438', '#0ba5ec', '#7592ff', '#32d583', '#fdb022', '#f97066', '#9cb9ff', '#6ce9a6', '#fec84b'],
                plotOptions: { pie: { donut: { size: '62%' } } },
            };
        },
        render() {
            const el = this.$refs.chart;
            if (!el) return;
            if (this.chart) { this.chart.destroy(); this.chart = null; }
            this.chart = new ApexCharts(el, this.options());
            this.chart.render();
        },
        init() {
            this.$nextTick(() => this.render());
            Alpine.effect(() => {
                JSON.stringify(this.rows);
                $store.ui.darkMode;
                $store.ui.lang;
                this.$nextTick(() => this.render());
            });
        },
    }">
    <div x-ref="chart" class="min-h-[{{ $height }}px] w-full"></div>
</div>
