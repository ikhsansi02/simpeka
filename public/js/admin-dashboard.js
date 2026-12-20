document.addEventListener('DOMContentLoaded', () => {
    const chartElement = document.getElementById('chartPresensi');

    if (!chartElement) {
        return;
    }

    const initializeChart = () => {
        if (typeof Chart === 'undefined') {
            return false;
        }

        const labels = JSON.parse(chartElement.dataset.labels || '[]');
        const values = JSON.parse(chartElement.dataset.values || '[]');

        new Chart(chartElement, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Presensi masuk',
                    data: values,
                    backgroundColor: '#4f83e5',
                    borderRadius: 6,
                    maxBarThickness: 38
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });

        return true;
    };

    const showChartFallback = () => {
        const chartWrap = chartElement.closest('.chart-wrap');

        if (!chartWrap || chartWrap.querySelector('.dashboard-chart-fallback')) {
            return;
        }

        const message = document.createElement('p');
        message.className = 'dashboard-chart-fallback';
        message.textContent = 'Grafik tren presensi tidak dapat dimuat. Ringkasan data tetap tersedia.';
        message.setAttribute('role', 'status');
        chartWrap.appendChild(message);
    };

    if (initializeChart()) {
        return;
    }

    const fallbackScript = document.createElement('script');
    fallbackScript.src = 'https://unpkg.com/chart.js@4.5.1/dist/chart.umd.js';
    fallbackScript.async = true;
    fallbackScript.onload = () => {
        if (!initializeChart()) {
            showChartFallback();
        }
    };
    fallbackScript.onerror = showChartFallback;
    document.head.appendChild(fallbackScript);
});
