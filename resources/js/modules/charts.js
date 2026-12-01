import Chart from 'chart.js/auto';

const PALETTE = ['#2f5bd3', '#2fb37a', '#e0a800', '#d9502f', '#8f7bff', '#0b5c63'];

/**
 * Grafik dari atribut data-chart (JSON). Mendukung: type, indexAxis, max, scales.
 * Setiap grafik disertai tabel/daftar data alternatif di view untuk pembaca layar.
 */
export function initCharts() {
    const reduceMotion = document.documentElement.classList.contains('a11y-reduce-motion')
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        let config;
        try {
            config = JSON.parse(canvas.dataset.chart);
        } catch (e) {
            return;
        }

        const type = config.type || canvas.dataset.chartType || 'line';
        const datasets = (config.datasets || []).map((ds, i) => ({
            borderColor: PALETTE[i % PALETTE.length],
            backgroundColor: type === 'line' ? `${PALETTE[i % PALETTE.length]}22` : PALETTE[i % PALETTE.length],
            borderRadius: type === 'bar' ? 8 : 0,
            pointRadius: 4,
            pointHoverRadius: 6,
            borderWidth: 2,
            tension: 0.3,
            spanGaps: true,
            fill: false,
            ...ds,
        }));

        const valueAxis = config.indexAxis === 'y' ? 'x' : 'y';
        const scales = config.scales || (config.max ? { [valueAxis]: { min: 0, max: config.max } } : { [valueAxis]: { beginAtZero: true } });

        new Chart(canvas, {
            type,
            data: { labels: config.labels || [], datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: config.indexAxis || 'x',
                animation: reduceMotion ? false : { duration: 600 },
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } },
                scales,
            },
        });
    });
}
