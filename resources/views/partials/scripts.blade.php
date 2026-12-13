{{-- Alpine components used across pages. Registered before Livewire starts Alpine. --}}
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('responseChart', (initial) => {
            let chart = null; // kept outside Alpine's reactivity on purpose

            const toData = (data) => ({
                labels: data.labels,
                datasets: [{
                    label: 'ms',
                    data: data.values,
                    borderColor: '#0e9f6e',
                    backgroundColor: 'rgba(14, 159, 110, .12)',
                    fill: true,
                    tension: .3,
                    pointRadius: 0,
                    borderWidth: 2,
                    spanGaps: false,
                }],
            });

            return {
                init() {
                    chart = new Chart(this.$refs.canvas, {
                        type: 'line',
                        data: toData(initial),
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { ticks: { maxTicksLimit: 8, autoSkip: true }, grid: { display: false } },
                                y: { beginAtZero: true, ticks: { callback: (v) => v + 'ms' } },
                            },
                        },
                    });
                },
                update(data) {
                    if (!chart) return;
                    chart.data = toData(data);
                    chart.update('none');
                },
            };
        });
    });
</script>
