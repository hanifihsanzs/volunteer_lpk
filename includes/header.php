
<?php

$page_title = $page_title ?? "Dashboard";
$page_description = $page_description ?? "Sistem Informasi Volunteer LPK";
$active_menu = $active_menu ?? "dashboard";

$base_url = getenv("RAILWAY_ENVIRONMENT")
    ? ""
    : "/volunteer_lpk";

date_default_timezone_set("Asia/Jakarta");

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars(
            (string)$value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= e($page_title) ?> | Volunteer LPK
    </title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <!-- Desain Dashboard -->
    <link rel="stylesheet"
          href="<?= $base_url ?>/assets/dashboard.css">

    <!-- Desain Halaman CRUD -->
    <link rel="stylesheet"
          href="<?= $base_url ?>/assets/layout.css">

</head>

<body>

<div class="sidebar-overlay"
     id="sidebarOverlay"></div>

<?php require __DIR__ . "/sidebar.php"; ?>

<main class="main-content">

    <header class="topbar">

        <div class="d-flex align-items-center gap-3">

            <button type="button"
                    class="menu-toggle"
                    id="menuToggle"
                    aria-label="Buka menu"
                    aria-controls="sidebar"
                    aria-expanded="false">

                <i class="bi bi-list"></i>

            </button>

            <div>

                <h2><?= e($page_title) ?></h2>

                <p><?= e($page_description) ?></p>

            </div>

        </div>

        <div class="header-right">

            <?php if (isset($conn) && $conn instanceof PDO): ?>

                <div class="database-status">

                    <span class="status-dot"></span>

                    Database Terhubung

                </div>

            <?php endif; ?>

            <div class="date-info">

                <i class="bi bi-calendar3"></i>

                <?= date("d/m/Y") ?>

            </div>

        </div>

    </header>
