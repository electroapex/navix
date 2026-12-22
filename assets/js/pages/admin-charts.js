/*
| Admin charts (Chart.js 4, vendored). Colours follow the current theme.
*/
document.addEventListener("DOMContentLoaded", function () {
    const charts = (NAVIX_CONFIG.charts || {});
    let dailyChart = null;
    let statusChart = null;

    if (typeof Chart === "undefined") {
        return;
    }

    function themeColors() {
        const dark = document.documentElement.getAttribute("data-theme") === "dark";
        return { text: dark ? "#8094B2" : "#64748B", grid: dark ? "#1B2B45" : "#E2E8F2" };
    }

    function build() {
        const colors = themeColors();
        Chart.defaults.font.family = "Inter, system-ui, sans-serif";
        Chart.defaults.color = colors.text;

        const dailyCanvas = document.getElementById("chart-daily");

        if (dailyCanvas && charts.daily) {
            if (dailyChart) { dailyChart.destroy(); }

            const datasets = [{
                type: "bar",
                label: "Bookings",
                data: charts.daily.counts,
                backgroundColor: "rgba(23, 107, 255, 0.85)",
                borderRadius: 6,
                maxBarThickness: 26,
                yAxisID: "y"
            }];

            if (charts.revenue) {
                datasets.push({
                    type: "line",
                    label: "Revenue (Rs)",
                    data: charts.daily.revenue,
                    borderColor: "#F59E0B",
                    backgroundColor: "#F59E0B",
                    tension: 0.35,
                    pointRadius: 2,
                    yAxisID: "y1"
                });
            }

            const scales = {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: colors.grid } }
            };

            if (charts.revenue) {
                scales.y1 = { beginAtZero: true, position: "right", grid: { display: false } };
            }

            dailyChart = new Chart(dailyCanvas, {
                data: { labels: charts.daily.labels, datasets: datasets },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: Boolean(charts.revenue) } }, scales: scales }
            });
        }

        const statusCanvas = document.getElementById("chart-status");

        if (statusCanvas && charts.status) {
            if (statusChart) { statusChart.destroy(); }

            const labels = [];
            const values = [];
            const palette = { pending: "#F59E0B", assigned: "#0EA5E9", dispatched: "#38BDF8", in_transit: "#176BFF", delivered: "#10B981", failed: "#EF4444", cancelled: "#94A3B8" };
            const backgrounds = [];

            for (const status in charts.status) {
                labels.push(status.replace("_", " "));
                values.push(charts.status[status]);
                backgrounds.push(palette[status] || "#94A3B8");
            }

            statusChart = new Chart(statusCanvas, {
                type: "doughnut",
                data: { labels: labels, datasets: [{ data: values, backgroundColor: backgrounds, borderWidth: 0 }] },
                options: { responsive: true, maintainAspectRatio: false, cutout: "68%", plugins: { legend: { position: "bottom", labels: { boxWidth: 10, usePointStyle: true } } } }
            });
        }
    }

    build();
    document.addEventListener("navix:themechange", build);
});
