
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // SIDEBAR MOBILE
    // =====================================

    const sidebar = document.getElementById("sidebar");

    const menuToggle = document.getElementById("menuToggle");

    const overlay = document.getElementById("sidebarOverlay");

    if (sidebar && menuToggle && overlay) {

        function closeSidebar() {

            sidebar.classList.remove("show");

            overlay.classList.remove("show");

            menuToggle.setAttribute(
                "aria-expanded",
                "false"
            );

        }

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

        // Tutup sidebar ketika menu dipilih

        sidebar.querySelectorAll("a").forEach(function (link) {

            link.addEventListener("click", closeSidebar);

        });

    }

    // =====================================
    // KONFIRMASI HAPUS DATA
    // =====================================

    const deleteForms =
        document.querySelectorAll(".delete-form");

    deleteForms.forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const message = form.dataset.confirm ||
                "Apakah Anda yakin ingin menghapus data ini?";

            if (!window.confirm(message)) {

                event.preventDefault();

            }

        });

    });

    // =====================================
    // ALERT OTOMATIS
    // =====================================

    const alerts =
        document.querySelectorAll(".auto-dismiss");

    alerts.forEach(function (alert) {

        setTimeout(function () {

            if (
                typeof bootstrap !== "undefined" &&
                bootstrap.Alert
            ) {

                bootstrap.Alert
                    .getOrCreateInstance(alert)
                    .close();

            } else {

                alert.remove();

            }

        }, 5000);

    });

    // =====================================
    // SCROLL MENU AKTIF
    // =====================================

    const activeMenu =
        document.querySelector(".sidebar-menu a.active");

    if (activeMenu) {

        activeMenu.scrollIntoView({

            block: "nearest",

            inline: "nearest"

        });

    }

});
