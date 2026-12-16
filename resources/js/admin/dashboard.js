import {
    ArcElement, BarController, BarElement, CategoryScale, Chart, DoughnutController,
    Legend, LinearScale, LineController, LineElement, PointElement, Tooltip,
} from 'chart.js';
import { setupDashboardTabs, setupIndicatorCarousel } from './dashboard-navigation';

const filters = document.querySelector('[data-dashboard-filters]');
if (filters) {
    const apply = filters.querySelector('button[type="submit"]');
    const clear = filters.querySelector('[data-clear-filters]');
    const spinner = document.querySelector('[data-filter-spinner]');
    const status = document.querySelector('[data-filter-status]');
    let pending = false;

    const setPending = (message = '') => {
        pending = message !== '';
        filters.setAttribute('aria-busy', String(pending));
        apply.disabled = pending;
        if (pending) {
            clear.setAttribute('aria-disabled', 'true');
        } else {
            clear.removeAttribute('aria-disabled');
        }
        spinner.hidden = !pending;
        status.textContent = message;
    };

    setPending();
    filters.addEventListener('submit', (event) => {
        if (pending) {
            event.preventDefault();
        } else if (!event.defaultPrevented) {
            setPending('Aplicando filtros…');
        }
    });
    clear.addEventListener('click', (event) => {
        if (pending) {
            event.preventDefault();
        } else if (!event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            setPending('Limpando filtros…');
        }
    });
    clear.addEventListener('auxclick', (event) => {
        if (pending) event.preventDefault();
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) setPending();
    });
}

Chart.register(
    ArcElement, BarController, BarElement, CategoryScale, DoughnutController,
    Legend, LinearScale, LineController, LineElement, PointElement, Tooltip,
);

const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const integer = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 0 });
const gold = '#edc88e';
const palette = ['#c9a45c', '#082754', '#315887', '#8fa4bf'];
const muted = '#63738a';
const money = (cents) => currency.format(cents / 100);

function renderChart(canvas) {
    const existing = Chart.getChart(canvas);
    if (existing) {
        existing.resize();
        return;
    }
    const rows = JSON.parse(canvas.dataset.chart);
    const type = canvas.dataset.chartType;
    const scale = canvas.dataset.chartScale || 'centavos';
    const formatValue = (value) => scale === 'quantidade' ? integer.format(value) : money(value);
    const doughnut = type === 'doughnut';
    const line = type === 'line';
    const ticks = { color: muted };
    const axis = { ticks, grid: { color: '#e2e5e9' } };
    const valueAxis = { ...axis, beginAtZero: !line, ticks: { ...ticks, maxTicksLimit: 5, callback: formatValue } };
    const barValueLabels = {
        id: 'dubayBarValueLabels',
        afterDatasetsDraw(chart) {
            if (chart.config.type !== 'bar') return;
            const context = chart.ctx;
            const bars = chart.getDatasetMeta(0).data;
            context.save();
            context.font = '600 11px "Instrument Sans", Arial, sans-serif';
            context.fillStyle = '#082754';
            context.textAlign = 'left';
            context.textBaseline = 'middle';
            chart.data.datasets[0].data.forEach((value, index) => {
                if (!Number.isFinite(Number(value))) return;
                const { x, y } = bars[index].tooltipPosition();
                context.fillText(formatValue(value), x + 6, y);
            });
            context.restore();
        },
    };

    new Chart(canvas, {
        plugins: [barValueLabels],
        type,
        data: {
            labels: rows.map(({ label }) => label),
            datasets: [{
                data: rows.map(({ cents }) => cents),
                backgroundColor: line ? gold : rows.map(({ color }, index) => color || palette[index % palette.length]),
                borderColor: line ? gold : '#162638',
                borderWidth: 2,
                borderRadius: type === 'bar' ? 5 : 0,
                maxBarThickness: type === 'bar' ? 34 : undefined,
                spanGaps: false,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            indexAxis: type === 'bar' ? 'y' : 'x',
            layout: { padding: { right: type === 'bar' ? 88 : 0 } },
            scales: doughnut ? {} : {
                x: line ? axis : valueAxis,
                y: line ? valueAxis : axis,
            },
            plugins: {
                legend: { display: doughnut && canvas.dataset.chartLegend !== 'false', labels: { color: muted, usePointStyle: true } },
                tooltip: {
                    callbacks: {
                    label: ({ raw, label }) => doughnut ? `${label}: ${money(raw)}` : formatValue(raw),
                    },
                },
            },
        },
    });
}

let chartPanel;
setupDashboardTabs((panel) => {
    if (chartPanel && chartPanel !== panel) {
        chartPanel.querySelectorAll('canvas[data-chart]').forEach((canvas) => Chart.getChart(canvas)?.destroy());
    }
    panel.querySelectorAll('canvas[data-chart]').forEach(renderChart);
    chartPanel = panel;
});
document.querySelectorAll('.dubay-service-chart canvas[data-chart]').forEach(renderChart);
document.querySelectorAll('[data-kpi-carousel]').forEach(setupIndicatorCarousel);

const meeting = document.querySelector('[data-meeting-toggle]');
meeting?.addEventListener('click', () => {
    const active = document.body.dataset.meeting !== 'true';
    document.body.dataset.meeting = String(active);
    meeting.setAttribute('aria-pressed', String(active));
    meeting.textContent = active ? 'Sair do modo reunião' : 'Modo reunião';
});

