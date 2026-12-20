document.addEventListener('DOMContentLoaded', () => {
    const chartElement = document.getElementById('chartPresensi');

    if (!chartElement || typeof Chart === 'undefined') {
        return;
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
});
