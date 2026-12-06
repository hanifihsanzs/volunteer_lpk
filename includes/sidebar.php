
<?php

$sidebar_menu = [

    [
        "dashboard",
        "Dashboard",
        "/index.php",
        "bi-grid-1x2-fill"
    ],

    [
        "anak",
        "Data Anak",
        "/anak/index.php",
        "bi-person-raised-hand"
    ],

    [
        "orang_tua",
        "Data Orang Tua",
        "/orang_tua/index.php",
        "bi-people"
    ],

    [
        "volunteer",
        "Data Volunteer",
        "/volunteer/index.php",
        "bi-person-heart"
    ],

    [
        "kegiatan",
        "Data Kegiatan",
        "/kegiatan/index.php",
        "bi-calendar-event"
    ],

    [
        "kehadiran",
        "Data Kehadiran",
        "/kehadiran/index.php",
        "bi-clipboard-check"
    ],

    [
        "penugasan",
        "Penugasan Volunteer",
        "/penugasan/index.php",
        "bi-list-task"
    ],

    [
        "pengurus_lpk",
        "Data Pengurus LPK",
        "/pengurus_lpk/index.php",
        "bi-person-badge"
    ],

    [
        "himalkom",
        "Data Mahasiswa HIMALKOM",
        "/himalkom/index.php",
        "bi-mortarboard"
    ],

    [
        "koordinasi_himalkom",
        "Koordinasi HIMALKOM",
        "/koordinasi_himalkom/index.php",
        "bi-diagram-3"
    ],

    [
        "koordinasi_orangtua",
        "Koordinasi Orang Tua",
        "/koordinasi_orangtua/index.php",
        "bi-chat-dots"
    ]

];

?>

<aside class="sidebar" id="sidebar">

    <div class="brand">

        <div class="brand-icon">

            <i class="bi bi-heart-fill"></i>

        </div>

        <div>

            <h4>Volunteer LPK</h4>

            <small>HIMALKOM - Tepi Sawah</small>

        </div>

    </div>

    <div class="menu-title">

        MENU UTAMA

    </div>

    <nav class="sidebar-menu">

        <?php foreach ($sidebar_menu as $item): ?>

            <a href="<?= e($base_url . $item[2]) ?>"
               class="<?= $active_menu === $item[0]
                   ? 'active' : '' ?>"
               <?= $active_menu === $item[0]
                   ? 'aria-current="page"' : '' ?>>

                <i class="bi <?= e($item[3]) ?>"></i>

                <span><?= e($item[1]) ?></span>

            </a>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-footer">

        <i class="bi bi-database-check"></i>

        <div>

            <strong>Basis Data Fase 4</strong>

            <small>PHP & PostgreSQL</small>

        </div>

    </div>

</aside>
