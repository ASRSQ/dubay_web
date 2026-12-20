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
    const multiDataset = Array.isArray(rows.datasets);
    const hasNumericData = multiDataset && rows.datasets.some((dataset) => dataset.data.some((value) => Number.isFinite(Number(value)) && value !== null));
    const indexAxis = rows.indexAxis || (type === 'bar' ? 'y' : 'x');
    const formatValue = (value) => scale === 'quantidade' ? integer.format(value) : scale === 'percent' ? `${Number(value).toLocaleString('pt-BR', { maximumFractionDigits: 1 })}%` : money(value);
    const doughnut = type === 'doughnut';
    const line = type === 'line';
    const ticks = { color: muted };
    const axis = { ticks, grid: { color: '#e2e5e9' } };
    const valueAxis = { ...axis, beginAtZero: !line, max: scale === 'percent' ? 100 : undefined, ticks: { ...ticks, maxTicksLimit: 5, callback: formatValue } };
    const dailyGoalMarkers = {
        id: 'dubayDailyGoalMarkers',
        beforeDatasetsDraw(chart) {
            if (!Number.isInteger(rows.todayIndex) || rows.todayIndex < 0) return;
            const x = chart.scales.x.getPixelForValue(rows.todayIndex);
            const { top, right, bottom } = chart.chartArea;
            chart.ctx.save();
            chart.ctx.fillStyle = 'rgba(195, 163, 105, 0.075)';
            chart.ctx.fillRect(x, top, right - x, bottom - top);
            chart.ctx.restore();
        },
        afterDatasetsDraw(chart) {
            if (!Number.isInteger(rows.todayIndex) || rows.todayIndex < 0) return;
            const x = chart.scales.x.getPixelForValue(rows.todayIndex);
            const { top, bottom } = chart.chartArea;
            chart.ctx.save();
            chart.ctx.strokeStyle = '#c3a369';
            chart.ctx.setLineDash([3, 4]);
            chart.ctx.beginPath();
            chart.ctx.moveTo(x, top);
            chart.ctx.lineTo(x, bottom);
            chart.ctx.stroke();
            chart.ctx.restore();
        },
    };
    const emptyChartMessage = {
        id: 'dubayEmptyChartMessage',
        afterDraw(chart) {
            if (!multiDataset || hasNumericData || !rows.emptyMessage) return;
            const { left, right, top, bottom } = chart.chartArea;
            chart.ctx.save();
            chart.ctx.fillStyle = muted;
            chart.ctx.font = '500 14px "Instrument Sans", Arial, sans-serif';
            chart.ctx.textAlign = 'center';
            chart.ctx.textBaseline = 'middle';
            chart.ctx.fillText(rows.emptyMessage, (left + right) / 2, (top + bottom) / 2, right - left - 24);
            chart.ctx.restore();
        },
    };
    const barValueLabels = {
        id: 'dubayBarValueLabels',
        afterDatasetsDraw(chart) {
            if (chart.config.type !== 'bar' || !rows.showBarValues) return;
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
        plugins: [barValueLabels, dailyGoalMarkers, emptyChartMessage],
        type,
        data: {
            labels: multiDataset ? rows.labels : rows.map(({ label }) => label),
            datasets: multiDataset ? rows.datasets.map((dataset) => ({
                type: dataset.type || type,
                label: dataset.label,
                data: dataset.data,
                borderColor: dataset.color,
                backgroundColor: (dataset.type || type) === 'bar' ? `${dataset.color}cc` : `${dataset.color}22`,
                borderWidth: dataset.borderWidth ?? ((dataset.type || type) === 'line' ? 2 : 1),
                borderDash: dataset.borderDash ?? [],
                pointRadius: dataset.pointRadius ?? ((dataset.type || type) === 'line' ? 3 : 0),
                tension: (dataset.type || type) === 'line' ? 0.25 : 0,
                borderRadius: (dataset.type || type) === 'bar' ? 3 : 0,
                maxBarThickness: (dataset.type || type) === 'bar' ? (dataset.maxBarThickness ?? 24) : undefined,
                spanGaps: false,
            })) : [{
                data: rows.map(({ cents }) => cents),
                backgroundColor: line ? gold : rows.map(({ color }, index) => color || palette[index % palette.length]),
                borderColor: line ? gold : doughnut ? '#ffffff' : '#162638',
                borderWidth: doughnut ? 4 : 2,
                cutout: doughnut ? '76%' : undefined,
                spacing: doughnut ? 3 : 0,
                hoverOffset: doughnut ? 5 : 0,
                borderRadius: type === 'bar' ? 5 : 0,
                maxBarThickness: type === 'bar' ? 34 : undefined,
                spanGaps: false,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            indexAxis,
            layout: { padding: doughnut ? 7 : { right: indexAxis === 'y' ? 88 : 0 } },
            scales: doughnut ? {} : !hasNumericData ? { x: { display: false }, y: { display: false } } : {
                x: line || indexAxis === 'x' ? axis : valueAxis,
                y: line || indexAxis === 'x' ? valueAxis : axis,
            },
            plugins: {
                legend: {
                    display: (doughnut && canvas.dataset.chartLegend !== 'false') || (multiDataset && rows.datasets.length > 1),
                    labels: {
                        color: muted,
                        usePointStyle: true,
                        filter: (item, data) => data.datasets[item.datasetIndex ?? 0]?.data?.some((value) => value !== null) ?? false,
                    },
                },
                tooltip: {
                    callbacks: {
                    label: ({ raw, label, dataset }) => `${multiDataset ? `${dataset.label}: ` : doughnut ? `${label}: ` : ''}${raw === null ? 'sem dado' : formatValue(raw)}`,
                    afterBody: (items) => {
                        if (!items.length || !rows.details?.[items[0].dataIndex]) return [];
                        const detail = rows.details[items[0].dataIndex];
                        const state = ({ real: 'coleta válida', partial: 'coleta parcial', real_parcial: 'coleta parcial', unavailable: 'fonte indisponível', indisponivel: 'fonte indisponível', no_collection: 'sem coleta', scope_unavailable: 'sem detalhe diário neste escopo', estimated_distribution: 'média estimada distribuída; não é valor registrado nesta data', outside_selected_range: 'fora do intervalo consultado' })[detail.state] || detail.state;
                        const lines = [`Data: ${detail.date}`, `Categoria: ${detail.category}`, `Estado: ${state}`];
                        if (detail.daily !== undefined && detail.daily !== null) lines.push(`No dia: ${formatValue(detail.daily)}`);
                        if (detail.cumulative !== undefined && detail.cumulative !== null) lines.push(`Acumulado: ${formatValue(detail.cumulative)}`);
                        if (detail.requiredDaily !== undefined && detail.requiredDaily !== null) lines.push(`Necessário neste dia útil: ${formatValue(detail.requiredDaily)}`);
                        if (detail.requiredCumulative !== undefined && detail.requiredCumulative !== null) lines.push(`Acumulado necessário até esta data: ${formatValue(detail.requiredCumulative)}`);
                        return lines;
                    },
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

document.querySelectorAll('[data-composition-pillar]').forEach((button) => {
    button.addEventListener('click', () => {
        const key = button.dataset.compositionPillar;
        const target = document.querySelector(`#${CSS.escape(button.getAttribute('aria-controls'))}`);
        const shouldOpen = target?.classList.contains('hidden');
        document.querySelectorAll('[data-composition-chart-panel]').forEach((panel) => panel.classList.add('hidden'));
        document.querySelectorAll('[data-composition-pillar]').forEach((item) => item.setAttribute('aria-expanded', 'false'));
        if (shouldOpen && target) {
            target.classList.remove('hidden');
            button.setAttribute('aria-expanded', 'true');
            target.querySelectorAll('canvas[data-chart]').forEach(renderChart);
        }
    });
});

const meeting = document.querySelector('[data-meeting-toggle]');
meeting?.addEventListener('click', () => {
    const active = document.body.dataset.meeting !== 'true';
    if (active) {
        document.querySelector('[data-dashboard-tabs] a[href="#visao-geral"]')?.click();
    }
    document.body.dataset.meeting = String(active);
    meeting.setAttribute('aria-pressed', String(active));
    meeting.setAttribute('aria-label', active ? 'Sair do modo reunião' : 'Ativar modo reunião');
    meeting.title = active ? 'Sair do modo reunião' : 'Ativar modo reunião';
    meeting.textContent = active ? 'Sair' : 'Modo reunião';
});

const goalMetric = document.querySelector('#goal-metric');
const goalTarget = document.querySelector('[data-goal-target]');
const goalUnitLabel = document.querySelector('[data-goal-unit-label]');
const syncGoalInput = () => {
    const option = goalMetric?.selectedOptions[0];
    if (!option || !goalTarget) return;
    goalTarget.step = option.dataset.step || '0.01';
    goalTarget.max = option.dataset.max || '9999999999.99';
    if (goalUnitLabel) goalUnitLabel.textContent = option.dataset.unit || '';
};
goalMetric?.addEventListener('change', syncGoalInput);
syncGoalInput();

const goalScopeUnit = document.querySelector('#goal-unit-filter');
const goalScopeProfessional = document.querySelector('#goal-professional-filter');
const syncGoalProfessionals = () => {
    if (!goalScopeUnit || !goalScopeProfessional) return;
    const unit = goalScopeUnit.value;
    [...goalScopeProfessional.options].forEach((option) => {
        if (option.value === 'todos') {
            option.hidden = false;
            return;
        }
        option.hidden = unit === 'todas' || option.dataset.unit !== unit;
    });
    const selected = goalScopeProfessional.selectedOptions[0];
    if (selected?.hidden) goalScopeProfessional.value = 'todos';
};
goalScopeUnit?.addEventListener('change', syncGoalProfessionals);
syncGoalProfessionals();

const goalWizard = document.querySelector('[data-goal-wizard]');
if (goalWizard) {
    const goalUnitSelect = goalWizard.querySelector('#wizard-unit');
    const goalProfessionalSelect = goalWizard.querySelector('#wizard-professional');
    const loadProfessionals = async () => {
        const unit = goalUnitSelect?.value;
        goalProfessionalSelect.replaceChildren(new Option('Empresa/unidade inteira', 'todos'));
        if (!unit || unit === 'todas') return;
        goalProfessionalSelect.disabled = true;
        goalProfessionalSelect.add(new Option('Carregando profissionais…', ''));
        try {
            const url = new URL(goalUnitSelect.dataset.professionalEndpoint, window.location.origin);
            url.searchParams.set('unit', unit);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            goalProfessionalSelect.replaceChildren(new Option('Empresa/unidade inteira', 'todos'));
            for (const person of data.professionals || []) {
                goalProfessionalSelect.add(new Option(person.label, person.key));
            }
            const preferred = goalProfessionalSelect.dataset.selectedProfessional;
            if ([...goalProfessionalSelect.options].some((option) => option.value === preferred)) {
                goalProfessionalSelect.value = preferred;
            }
        } catch {
            goalProfessionalSelect.replaceChildren(new Option('Não foi possível carregar; tente novamente', 'todos'));
        } finally {
            goalProfessionalSelect.disabled = false;
        }
    };
    goalUnitSelect?.addEventListener('change', loadProfessionals);
    const clients = goalWizard.querySelector('[data-estimate-clients]');
    const ticket = goalWizard.querySelector('[data-estimate-ticket]');
    const revenue = goalWizard.querySelector('[data-estimated-revenue]');
    const pillarInputs = [...goalWizard.querySelectorAll('[data-pillar-percent]')];
    const pillarTotal = goalWizard.querySelector('[data-pillar-total]');
    const moneyBR = (value) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
    const refreshGoalPreview = () => {
        const clientCount = Number(clients?.value);
        const ticketValue = Number(ticket?.value);
        revenue.textContent = clients?.value && ticket?.value ? moneyBR(clientCount * ticketValue) : 'Preencha clientes e ticket médio';
        const total = pillarInputs.reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        pillarTotal.textContent = `${total.toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}%`;
        pillarTotal.closest('p')?.classList.toggle('text-red-700', total > 100.00001);
        const submit = goalWizard.querySelector('button[type="submit"]');
        if (submit) submit.disabled = total > 100.00001;
    };
    [clients, ticket, ...pillarInputs].forEach((input) => input?.addEventListener('input', refreshGoalPreview));
    refreshGoalPreview();
}

