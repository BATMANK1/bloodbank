/**
 * Draws every chart rendered by the <x-chart> Blade component and wires its
 * "View as table" toggle. The data comes as JSON from the controller.
 *
 * Colours: categorical slots in a fixed order (never cycled), validated for
 * colour-blind separation. Every chart also has a legend or a single-series
 * title and a table view, so colour is never the only way to read it.
 */
const SERIES = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647', '#7a7a7a'];
const SURFACE = '#ffffff';
const TEXT = '#191919';
const TEXT_SECONDARY = '#666666';
const GRID = '#e6e6e6';

function buildConfig(chart) {
    const isRound = chart.type === 'pie' || chart.type === 'doughnut';
    const isLine = chart.type === 'line';
    const multiple = chart.datasets.length > 1;
    const rtl = document.documentElement.dir === 'rtl';

    const datasets = chart.datasets.map((dataset, index) => {
        if (isRound) {
            return {
                ...dataset,
                backgroundColor: chart.labels.map((_, i) => SERIES[i % SERIES.length]),
                borderColor: SURFACE,
                borderWidth: 2,
            };
        }

        const color = SERIES[index % SERIES.length];

        return {
            ...dataset,
            backgroundColor: color,
            borderColor: isLine ? color : SURFACE,
            borderWidth: isLine ? 2 : { top: 0, right: 0, bottom: 2, left: 0 },
            borderRadius: isLine ? 0 : 4,
            borderSkipped: 'start',
            maxBarThickness: 36,
            pointRadius: isLine ? 4 : undefined,
            pointHoverRadius: isLine ? 6 : undefined,
            tension: isLine ? 0.25 : undefined,
        };
    });

    const axis = {
        stacked: Boolean(chart.stacked),
        grid: { color: GRID },
        border: { display: false },
        ticks: { color: TEXT_SECONDARY, precision: 0 },
    };

    return {
        type: chart.type,
        data: { labels: chart.labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            locale: document.documentElement.lang || 'en',
            interaction: isLine ? { mode: 'index', intersect: false } : { mode: 'nearest', intersect: true },
            plugins: {
                legend: {
                    display: isRound || multiple,
                    position: 'bottom',
                    rtl,
                    labels: { color: TEXT, usePointStyle: true, boxWidth: 10 },
                },
                tooltip: { rtl, textDirection: rtl ? 'rtl' : 'ltr' },
            },
            scales: isRound
                ? {}
                : {
                      x: { ...axis, grid: { display: false }, reverse: rtl },
                      y: { ...axis, beginAtZero: true, position: rtl ? 'right' : 'left' },
                  },
        },
    };
}

function initChart(figure) {
    const data = JSON.parse(figure.querySelector('[data-chart-data]').textContent);
    const canvas = figure.querySelector('canvas');
    new window.Chart(canvas, buildConfig(data));

    const toggle = figure.querySelector('[data-chart-toggle]');
    const table = figure.querySelector('[data-chart-table]');
    const chartBox = figure.querySelector('[data-chart-canvas]');

    toggle.addEventListener('click', () => {
        const showTable = table.hidden;
        table.hidden = !showTable;
        chartBox.hidden = showTable;
        toggle.setAttribute('aria-expanded', String(showTable));
        toggle.querySelector('span').textContent = showTable ? toggle.dataset.labelHide : toggle.dataset.labelShow;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-chart]').forEach(initChart);
});
