@props([
    'series' => '{ labels: [], revenue: [], expense: [], balance: [] }',
    'height' => 320,
])
{{-- Receita x despesa x saldo, competência a competência — porte do gráfico
     de components/cd/DashboardPage.tsx (a mesma série que revenueExpenseSeries
     devolve, sem cálculo próprio aqui). --}}
<div x-data="{
        chart: null,
        get series() { return {{ $series }} },
        options() {
            const s = this.series;
            return {
                series: [
                    { name: $t('dashboard.seriesRevenue'), data: s.revenue },
                    { name: $t('dashboard.seriesExpense'), data: s.expense },
                    { name: $t('dashboard.seriesBalance'), data: s.balance },
                ],
                chart: { type: 'bar', stacked: false, height: {{ $height }}, fontFamily: 'Outfit, sans-serif', toolbar: { show: false }, background: 'transparent' },
                theme: { mode: $store.ui.darkMode ? 'dark' : 'light' },
                dataLabels: { enabled: false },
                xaxis: { categories: s.labels.map((c) => $competenceMonth(c)), axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { labels: { formatter: (v) => $currency(v) } },
                grid: { borderColor: $store.ui.darkMode ? '#1d2939' : '#e4e7ec', strokeDashArray: 4 },
                plotOptions: { bar: { columnWidth: '45%', borderRadius: 4 } },
                colors: ['#12b76a', '#f04438', '#465fff'],
                legend: { show: true, position: 'top', horizontalAlign: 'right' },
                tooltip: { y: { formatter: (v) => $currency(v) } },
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
            // Refaz o gráfico quando mudam os dados, o tema ou o idioma.
            Alpine.effect(() => {
                JSON.stringify(this.series);
                $store.ui.darkMode;
                $store.ui.lang;
                this.$nextTick(() => this.render());
            });
        },
    }">
    <div x-ref="chart" class="min-h-[{{ $height }}px] w-full"></div>
</div>
