/**
 * CareerLog Chart.js Visualizations (Theme-Aware Light/Dark Sync)
 * Reads JSON data-* attributes injected safely by PHP views.
 */
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const instances = [];

    function getThemeColors() {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return {
            text: isDark ? '#cbd5e1' : '#334155',
            grid: isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(15, 23, 42, 0.08)',
            palette: ['#4f46e5', '#0ea5e9', '#f59e0b', '#fb923c', '#8b5cf6', '#10b981', '#ef4444', '#64748b'],
        };
    }

    function applyChartTheme() {
        const c = getThemeColors();
        Chart.defaults.color = c.text;
        Chart.defaults.borderColor = c.grid;
        instances.forEach((chart) => {
            if (chart.options.scales) {
                Object.values(chart.options.scales).forEach((scale) => {
                    if (scale.ticks) scale.ticks.color = c.text;
                    if (scale.title) scale.title.color = c.text;
                    if (scale.grid) scale.grid.color = c.grid;
                });
            }
            if (chart.options.plugins?.legend?.labels) {
                chart.options.plugins.legend.labels.color = c.text;
            }
            chart.update();
        });
    }

    const c = getThemeColors();
    Chart.defaults.color = c.text;
    Chart.defaults.borderColor = c.grid;

    const statusCanvas = document.getElementById('statusDoughnutChart');
    if (statusCanvas) {
        instances.push(new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: JSON.parse(statusCanvas.dataset.labels || '[]'),
                datasets: [{
                    data: JSON.parse(statusCanvas.dataset.values || '[]'),
                    backgroundColor: c.palette,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom', labels: { color: c.text } } }
            }
        }));
    }

    const funnelCanvas = document.getElementById('funnelBarChart');
    if (funnelCanvas) {
        instances.push(new Chart(funnelCanvas, {
            type: 'bar',
            data: {
                labels: JSON.parse(funnelCanvas.dataset.labels || '[]'),
                datasets: [{
                    label: 'Applications Reaching Stage',
                    data: JSON.parse(funnelCanvas.dataset.values || '[]'),
                    backgroundColor: ['#4f46e5', '#6366f1', '#0ea5e9', '#10b981'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0, color: c.text }, grid: { color: c.grid } }, x: { ticks: { color: c.text }, grid: { display: false } } }
            }
        }));
    }

    const trendCanvas = document.getElementById('monthlyTrendChart');
    if (trendCanvas) {
        instances.push(new Chart(trendCanvas, {
            type: 'bar',
            data: {
                labels: JSON.parse(trendCanvas.dataset.labels || '[]'),
                datasets: [
                    {
                        type: 'bar',
                        label: 'Monthly Applications',
                        data: JSON.parse(trendCanvas.dataset.monthly || '[]'),
                        backgroundColor: 'rgba(79, 70, 229, 0.8)',
                        borderRadius: 5,
                        yAxisID: 'y'
                    },
                    {
                        type: 'line',
                        label: 'Cumulative Running Total',
                        data: JSON.parse(trendCanvas.dataset.cumulative || '[]'),
                        borderColor: '#10b981',
                        backgroundColor: '#10b981',
                        tension: 0.3,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { labels: { color: c.text } } },
                scales: {
                    x: { ticks: { color: c.text }, grid: { display: false } },
                    y: { beginAtZero: true, position: 'left', ticks: { color: c.text }, grid: { color: c.grid }, title: { display: true, text: 'Monthly', color: c.text } },
                    y1: { beginAtZero: true, position: 'right', ticks: { color: c.text }, grid: { drawOnChartArea: false }, title: { display: true, text: 'Cumulative', color: c.text } }
                }
            }
        }));
    }

    const skillsCanvas = document.getElementById('topSkillsChart');
    if (skillsCanvas) {
        instances.push(new Chart(skillsCanvas, {
            type: 'bar',
            data: {
                labels: JSON.parse(skillsCanvas.dataset.labels || '[]'),
                datasets: [{
                    label: 'Jobs Requiring Skill',
                    data: JSON.parse(skillsCanvas.dataset.values || '[]'),
                    backgroundColor: '#4f46e5',
                    borderRadius: 5
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { precision: 0, color: c.text }, grid: { color: c.grid } }, y: { ticks: { color: c.text }, grid: { display: false } } }
            }
        }));
    }

    window.addEventListener('careerlog:themechange', applyChartTheme);
});
