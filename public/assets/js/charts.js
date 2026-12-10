/**
 * CareerLog Chart.js Visualizations
 * Reads JSON data-* attributes injected safely by PHP views.
 */
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const palette = ['#2f5496', '#0dcaf0', '#ffc107', '#fd7e14', '#6f42c1', '#198754', '#dc3545', '#6c757d'];

    const statusCanvas = document.getElementById('statusDoughnutChart');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: JSON.parse(statusCanvas.dataset.labels || '[]'),
                datasets: [{
                    data: JSON.parse(statusCanvas.dataset.values || '[]'),
                    backgroundColor: palette,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    const funnelCanvas = document.getElementById('funnelBarChart');
    if (funnelCanvas) {
        new Chart(funnelCanvas, {
            type: 'bar',
            data: {
                labels: JSON.parse(funnelCanvas.dataset.labels || '[]'),
                datasets: [{
                    label: 'Applications Reaching Stage',
                    data: JSON.parse(funnelCanvas.dataset.values || '[]'),
                    backgroundColor: ['#2f5496', '#0dcaf0', '#ffc107', '#198754'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const trendCanvas = document.getElementById('monthlyTrendChart');
    if (trendCanvas) {
        new Chart(trendCanvas, {
            type: 'bar',
            data: {
                labels: JSON.parse(trendCanvas.dataset.labels || '[]'),
                datasets: [
                    {
                        type: 'bar',
                        label: 'Monthly Applications',
                        data: JSON.parse(trendCanvas.dataset.monthly || '[]'),
                        backgroundColor: 'rgba(47, 84, 150, 0.75)',
                        borderRadius: 4,
                        yAxisID: 'y'
                    },
                    {
                        type: 'line',
                        label: 'Cumulative Running Total',
                        data: JSON.parse(trendCanvas.dataset.cumulative || '[]'),
                        borderColor: '#198754',
                        backgroundColor: '#198754',
                        tension: 0.25,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Monthly' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Cumulative' } }
                }
            }
        });
    }

    const skillsCanvas = document.getElementById('topSkillsChart');
    if (skillsCanvas) {
        new Chart(skillsCanvas, {
            type: 'bar',
            data: {
                labels: JSON.parse(skillsCanvas.dataset.labels || '[]'),
                datasets: [{
                    label: 'Jobs Requiring Skill',
                    data: JSON.parse(skillsCanvas.dataset.values || '[]'),
                    backgroundColor: '#2f5496',
                    borderRadius: 4
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
});
