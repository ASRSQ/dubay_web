import {
    ArcElement, BarController, BarElement, CategoryScale, Chart, DoughnutController,
    Legend, LinearScale, LineController, LineElement, PointElement, Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement, BarController, BarElement, CategoryScale, DoughnutController,
    Legend, LinearScale, LineController, LineElement, PointElement, Tooltip,
);

const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const gold = '#edc88e';
const palette = [gold, '#83bfed', '#67cbb5', '#bbb0ec'];
const muted = '#c4d2dd';
const money = (cents) => currency.format(cents / 100);

for (const canvas of document.querySelectorAll('canvas[data-chart]')) {
    const rows = JSON.parse(canvas.dataset.chart);
    const type = canvas.dataset.chartType;
    const doughnut = type === 'doughnut';
    const line = type === 'line';
    const ticks = { color: muted };
    const axis = { ticks, grid: { color: '#30475b' } };
    const moneyAxis = { ...axis, beginAtZero: !line, ticks: { ...ticks, maxTicksLimit: 5, callback: money } };

    new Chart(canvas, {
        type,
        data: {
            labels: rows.map(({ label }) => label),
            datasets: [{
                data: rows.map(({ cents }) => cents),
                backgroundColor: line ? gold : rows.map((_, index) => palette[index % palette.length]),
                borderColor: line ? gold : '#162638',
                borderWidth: 2,
                spanGaps: false,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            indexAxis: type === 'bar' ? 'y' : 'x',
            scales: doughnut ? {} : {
                x: line ? axis : moneyAxis,
                y: line ? moneyAxis : axis,
            },
            plugins: {
                legend: { display: doughnut, labels: { color: muted, usePointStyle: true } },
                tooltip: {
                    callbacks: {
                        label: ({ raw, label }) => doughnut ? `${label}: ${money(raw)}` : money(raw),
                    },
                },
            },
        },
    });
}
