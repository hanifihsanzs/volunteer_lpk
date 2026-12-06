
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // SIDEBAR MOBILE
    // =====================================

    const sidebar = document.getElementById("sidebar");
    const menuToggle = document.getElementById("menuToggle");
    const overlay = document.getElementById("sidebarOverlay");

    function closeSidebar() {

        sidebar.classList.remove("show");
        overlay.classList.remove("show");

        menuToggle.setAttribute("aria-expanded", "false");

    }

    if (menuToggle && sidebar && overlay) {

        menuToggle.addEventListener("click", function () {

            sidebar.classList.toggle("show");
            overlay.classList.toggle("show");

            menuToggle.setAttribute(
                "aria-expanded",
                sidebar.classList.contains("show")
            );

        });

        overlay.addEventListener("click", closeSidebar);

        document.addEventListener("keydown", function (event) {

            if (event.key === "Escape") {
                closeSidebar();
            }

        });

        window.addEventListener("resize", function () {

            if (window.innerWidth > 900) {
                closeSidebar();
            }

        });

    }

    // =====================================
    // VALIDASI CHART.JS
    // =====================================

    if (typeof Chart === "undefined") {

        document.querySelectorAll(".chart-container")
            .forEach(function (container) {

                container.textContent =
                    "Grafik gagal dimuat. Periksa koneksi internet.";

            });

        console.error("Chart.js gagal dimuat.");

        return;

    }

    if (!window.dashboardData) {

        console.error("Data dashboard tidak ditemukan.");

        return;

    }

    const data = window.dashboardData;

    // =====================================
    // PENGATURAN GLOBAL CHART.JS
    // =====================================

    Chart.defaults.font.family =
        "'Segoe UI', Arial, sans-serif";

    Chart.defaults.font.size = 12;

    Chart.defaults.color = "#64748b";

    const warna = {
        hijau: "#16a34a",
        kuning: "#f59e0b",
        biru: "#2563eb",
        cyan: "#0ea5e9",
        merah: "#ef4444",
        ungu: "#7c3aed",
        pink: "#db2777",
        abu: "#94a3b8",
        primary: "#16866e"
    };

    // =====================================
    // PLUGIN JIKA DATA KOSONG
    // =====================================

    const emptyDataPlugin = {

        id: "emptyData",

        afterDraw(chart) {

            const values =
                chart.data.datasets.flatMap(
                    dataset => dataset.data
                );

            const total = values.reduce(
                (sum, value) => sum + Number(value),
                0
            );

            if (total === 0) {

                const ctx = chart.ctx;

                const area = chart.chartArea;

                if (!area) return;

                ctx.save();

                ctx.fillStyle = "#64748b";

                ctx.font = "13px Segoe UI, Arial";

                ctx.textAlign = "center";

                ctx.textBaseline = "middle";

                ctx.fillText(
                    "Belum ada data",
                    (area.left + area.right) / 2,
                    (area.top + area.bottom) / 2
                );

                ctx.restore();

            }

        }

    };

    Chart.register(emptyDataPlugin);

    // =====================================
    // GRAFIK 1: KEHADIRAN ANAK
    // =====================================

    const chartKehadiran =
        document.getElementById("chartKehadiran");

    if (chartKehadiran) {

        new Chart(chartKehadiran, {

            type: "doughnut",

            data: {

                labels: data.kehadiran.labels,

                datasets: [{

                    data: data.kehadiran.values,

                    backgroundColor: [
                        warna.hijau,
                        warna.kuning,
                        warna.cyan,
                        warna.merah
                    ],

                    borderColor: "#ffffff",

                    borderWidth: 4,

                    hoverOffset: 7

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: "70%",

                plugins: {

                    legend: {

                        position: "bottom",

                        labels: {

                            usePointStyle: true,

                            padding: 18,

                            boxWidth: 9

                        }

                    },

                    tooltip: {

                        callbacks: {

                            label: function (context) {

                                const jumlah =
                                    Number(context.raw);

                                const total =
                                    context.dataset.data.reduce(
                                        (a, b) => a + Number(b),
                                        0
                                    );

                                const persen = total > 0
                                    ? (jumlah / total * 100)
                                        .toFixed(1)
                                    : 0;

                                return context.label +
                                    ": " + jumlah +
                                    " (" + persen + "%)";

                            }

                        }

                    }

                }

            }

        });

    }

    // =====================================
    // GRAFIK 2: KEGIATAN PER BULAN
    // =====================================

    const chartKegiatan =
        document.getElementById("chartKegiatan");

    if (chartKegiatan) {

        new Chart(chartKegiatan, {

            type: "bar",

            data: {

                labels: data.kegiatan.labels,

                datasets: [{

                    label: "Jumlah Kegiatan",

                    data: data.kegiatan.values,

                    backgroundColor: warna.primary,

                    hoverBackgroundColor: "#116b58",

                    borderRadius: 6,

                    maxBarThickness: 35

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {

                        display: false

                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {

                            precision: 0

                        },

                        grid: {

                            color: "#e2e8f0"

                        }

                    },

                    x: {

                        grid: {

                            display: false

                        }

                    }

                }

            }

        });

    }

    // =====================================
    // GRAFIK 3: STATUS VOLUNTEER
    // =====================================

    const chartVolunteer =
        document.getElementById("chartVolunteer");

    if (chartVolunteer) {

        new Chart(chartVolunteer, {

            type: "doughnut",

            data: {

                labels: data.volunteer.labels,

                datasets: [{

                    data: data.volunteer.values,

                    backgroundColor: [
                        warna.hijau,
                        warna.merah
                    ],

                    borderColor: "#ffffff",

                    borderWidth: 4,

                    hoverOffset: 7

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: "70%",

                plugins: {

                    legend: {

                        position: "bottom",

                        labels: {

                            usePointStyle: true,

                            padding: 18,

                            boxWidth: 9

                        }

                    }

                }

            }

        });

    }

    // =====================================
    // GRAFIK 4: JENJANG PENDIDIKAN
    // =====================================

    const chartPendidikan =
        document.getElementById("chartPendidikan");

    if (chartPendidikan) {

        new Chart(chartPendidikan, {

            type: "bar",

            data: {

                labels: data.pendidikan.labels,

                datasets: [{

                    label: "Jumlah Anak",

                    data: data.pendidikan.values,

                    backgroundColor: [
                        warna.cyan,
                        warna.hijau,
                        warna.biru,
                        warna.ungu,
                        warna.abu
                    ],

                    borderRadius: 6,

                    maxBarThickness: 40

                }]

            },

            options: {

                indexAxis: "y",

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {

                        display: false

                    }

                },

                scales: {

                    x: {

                        beginAtZero: true,

                        ticks: {

                            precision: 0

                        },

                        grid: {

                            color: "#e2e8f0"

                        }

                    },

                    y: {

                        grid: {

                            display: false

                        }

                    }

                }

            }

        });

    }

});
