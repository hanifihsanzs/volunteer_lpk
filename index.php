
<?php
require_once "config/database.php";

date_default_timezone_set("Asia/Jakarta");

// Fungsi keamanan output HTML
function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==========================================
// STATISTIK SELURUH 11 TABEL
// ==========================================

$daftar_tabel = [
    'mahasiswa' => [
        'Mahasiswa', 'bi-mortarboard', 'blue', null
    ],
    'mahasiswa_himalkom' => [
        'Mahasiswa HIMALKOM', 'bi-people', 'purple',
        'himalkom/index.php'
    ],
    'mahasiswa_volunteer' => [
        'Volunteer', 'bi-person-heart', 'green',
        'volunteer/index.php'
    ],
    'pengurus_lpk' => [
        'Pengurus LPK', 'bi-person-badge', 'orange',
        'pengurus_lpk/index.php'
    ],
    'orang_tua' => [
        'Orang Tua', 'bi-person-standing', 'cyan',
        'orang_tua/index.php'
    ],
    'anak' => [
        'Data Anak', 'bi-person-raised-hand', 'pink',
        'anak/index.php'
    ],
    'kegiatan' => [
        'Kegiatan', 'bi-calendar-event', 'blue',
        'kegiatan/index.php'
    ],
    'kehadiran' => [
        'Data Kehadiran', 'bi-clipboard-check', 'green',
        'kehadiran/index.php'
    ],
    'volunteer_kegiatan' => [
        'Penugasan Volunteer', 'bi-list-task', 'purple',
        'penugasan/index.php'
    ],
    'mahasiswa_himalkom_pengurus' => [
        'Koordinasi HIMALKOM', 'bi-diagram-3', 'orange',
        'koordinasi_himalkom/index.php'
    ],
    'pengurus_orangtua' => [
        'Koordinasi Orang Tua', 'bi-chat-dots', 'cyan',
        'koordinasi_orangtua/index.php'
    ]
];

$statistik = [];

foreach ($daftar_tabel as $tabel => $info) {

    $stmt = $conn->query(
        "SELECT COUNT(*) FROM $tabel"
    );

    $statistik[$tabel] = (int)$stmt->fetchColumn();

}

// ==========================================
// STATISTIK KEHADIRAN
// ==========================================

$kehadiran = [
    'Hadir' => 0,
    'Izin' => 0,
    'Sakit' => 0,
    'Alfa' => 0
];

$stmt = $conn->query(
    "SELECT status_hadir, COUNT(*) AS jumlah
     FROM kehadiran
     GROUP BY status_hadir"
);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

    $kehadiran[$row['status_hadir']] =
        (int)$row['jumlah'];

}

$total_kehadiran = array_sum($kehadiran);

$persentase_hadir = $total_kehadiran > 0
    ? round(
        $kehadiran['Hadir'] / $total_kehadiran * 100,
        1
      )
    : 0;

// ==========================================
// STATISTIK VOLUNTEER
// ==========================================

$volunteer = [
    'Aktif' => 0,
    'Nonaktif' => 0
];

$stmt = $conn->query(
    "SELECT status_volunteer, COUNT(*) AS jumlah
     FROM mahasiswa_volunteer
     GROUP BY status_volunteer"
);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

    $volunteer[$row['status_volunteer']] =
        (int)$row['jumlah'];

}

// ==========================================
// STATISTIK JENJANG PENDIDIKAN
// ==========================================

$pendidikan = [
    'TK' => 0,
    'SD' => 0,
    'SMP' => 0,
    'SMA' => 0,
    'Belum Diisi' => 0
];

$stmt = $conn->query(
    "SELECT
        COALESCE(
            jenjang_pendidikan,
            'Belum Diisi'
        ) AS jenjang,

        COUNT(*) AS jumlah

     FROM anak

     GROUP BY COALESCE(
        jenjang_pendidikan,
        'Belum Diisi'
     )"
);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

    $pendidikan[$row['jenjang']] =
        (int)$row['jumlah'];

}

// ==========================================
// GRAFIK KEGIATAN PER BULAN
// 12 BULAN PADA TAHUN YANG DIPILIH
// ==========================================

$tahun_sekarang = (int)date('Y');

$tahun = filter_input(
    INPUT_GET,
    'tahun',
    FILTER_VALIDATE_INT
);

if (!$tahun || $tahun < 1900 || $tahun > 9998) {
    $tahun = $tahun_sekarang;
}

$daftar_tahun = $conn->query(
    "SELECT DISTINCT
        EXTRACT(YEAR FROM tanggal)::INT AS tahun
     FROM kegiatan
     ORDER BY tahun DESC"
)->fetchAll(PDO::FETCH_COLUMN);

$daftar_tahun = array_map('intval', $daftar_tahun);

$daftar_tahun[] = $tahun_sekarang;
$daftar_tahun[] = $tahun;

$daftar_tahun = array_unique($daftar_tahun);

rsort($daftar_tahun);

$bulan = [
    'Jan', 'Feb', 'Mar', 'Apr',
    'Mei', 'Jun', 'Jul', 'Agu',
    'Sep', 'Okt', 'Nov', 'Des'
];

$jumlah_kegiatan_bulanan = array_fill(0, 12, 0);

$stmt = $conn->prepare(
    "SELECT
        EXTRACT(MONTH FROM tanggal)::INT AS bulan,
        COUNT(*) AS jumlah

     FROM kegiatan

     WHERE tanggal >= :awal
     AND tanggal < :akhir

     GROUP BY EXTRACT(MONTH FROM tanggal)

     ORDER BY bulan ASC"
);

$stmt->execute([
    ':awal' => sprintf('%04d-01-01', $tahun),
    ':akhir' => sprintf('%04d-01-01', $tahun + 1)
]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

    $index = (int)$row['bulan'] - 1;

    $jumlah_kegiatan_bulanan[$index] =
        (int)$row['jumlah'];

}

// ==========================================
// LIMA KEGIATAN TERBARU
// ==========================================

$kegiatan_terbaru = $conn->query(
    "SELECT
        k.id_kegiatan,
        k.tanggal,
        k.waktu,
        k.materi_aktivitas,
        k.lokasi,

        (SELECT COUNT(*)
         FROM volunteer_kegiatan vk
         WHERE vk.id_kegiatan = k.id_kegiatan)
            AS jumlah_volunteer,

        (SELECT COUNT(*)
         FROM kehadiran kh
         WHERE kh.id_kegiatan = k.id_kegiatan
         AND kh.status_hadir = 'Hadir')
            AS jumlah_hadir

     FROM kegiatan k

     ORDER BY k.tanggal DESC,
              k.waktu DESC,
              k.id_kegiatan ASC

     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// REKAPITULASI PENUGASAN
// ==========================================

$rekap_penugasan = $conn->query(
    "SELECT
        COUNT(*) AS total_penugasan,
        COUNT(DISTINCT nim) AS volunteer_terlibat,
        COUNT(DISTINCT id_kegiatan) AS kegiatan_terisi
     FROM volunteer_kegiatan"
)->fetch(PDO::FETCH_ASSOC);

// ==========================================
// REKAPITULASI KOORDINASI HIMALKOM
// ==========================================

$rekap_himalkom = $conn->query(
    "SELECT
        COUNT(*) AS total_koordinasi,
        COUNT(DISTINCT nim) AS mahasiswa_terlibat,
        COUNT(DISTINCT id_pengurus) AS pengurus_terlibat
     FROM mahasiswa_himalkom_pengurus"
)->fetch(PDO::FETCH_ASSOC);

// ==========================================
// REKAPITULASI KOORDINASI ORANG TUA
// ==========================================

$rekap_orangtua = $conn->query(
    "SELECT
        COUNT(*) AS total_koordinasi,
        COUNT(DISTINCT id_orangtua) AS orangtua_terlibat,
        COUNT(DISTINCT id_pengurus) AS pengurus_terlibat
     FROM pengurus_orangtua"
)->fetch(PDO::FETCH_ASSOC);

// ==========================================
// MENU SIDEBAR
// ==========================================

$menu = [
    ['Dashboard', 'index.php', 'bi-grid-1x2-fill'],
    ['Data Anak', 'anak/index.php', 'bi-person-raised-hand'],
    ['Data Orang Tua', 'orang_tua/index.php', 'bi-people'],
    ['Data Volunteer', 'volunteer/index.php', 'bi-person-heart'],
    ['Data Kegiatan', 'kegiatan/index.php', 'bi-calendar-event'],
    ['Data Kehadiran', 'kehadiran/index.php', 'bi-clipboard-check'],
    ['Penugasan Volunteer', 'penugasan/index.php', 'bi-list-task'],
    ['Data Pengurus LPK', 'pengurus_lpk/index.php', 'bi-person-badge'],
    ['Data Mahasiswa HIMALKOM', 'himalkom/index.php', 'bi-mortarboard'],
    ['Koordinasi HIMALKOM', 'koordinasi_himalkom/index.php', 'bi-diagram-3'],
    ['Koordinasi Orang Tua', 'koordinasi_orangtua/index.php', 'bi-chat-dots']
];

// Data untuk Chart.js
$data_grafik = [
    'kehadiran' => [
        'labels' => array_keys($kehadiran),
        'values' => array_values($kehadiran)
    ],
    'volunteer' => [
        'labels' => array_keys($volunteer),
        'values' => array_values($volunteer)
    ],
    'pendidikan' => [
        'labels' => array_keys($pendidikan),
        'values' => array_values($pendidikan)
    ],
    'kegiatan' => [
        'labels' => $bulan,
        'values' => $jumlah_kegiatan_bulanan
    ]
];

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Dashboard | Volunteer LPK Tepi Sawah</title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- CSS Dashboard -->

    <link rel="stylesheet"
          href="assets/dashboard.css">

</head>

<body>

<!-- Overlay Mobile -->

<div id="sidebarOverlay"
     class="sidebar-overlay"></div>

<!-- ===================================== -->
<!-- SIDEBAR -->
<!-- ===================================== -->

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

        <?php foreach ($menu as $index => $item): ?>

            <a href="<?= e($item[1]) ?>"
               class="<?= $index === 0 ? 'active' : '' ?>">

                <i class="bi <?= e($item[2]) ?>"></i>

                <span><?= e($item[0]) ?></span>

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

<!-- ===================================== -->
<!-- MAIN CONTENT -->
<!-- ===================================== -->

<main class="main-content">

    <!-- Header -->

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

                <h2>Dashboard</h2>

                <p>Sistem Informasi Volunteer LPK</p>

            </div>

        </div>

        <div class="header-right">

            <div class="database-status">

                <span class="status-dot"></span>

                Database Terhubung

            </div>

            <div class="date-info">

                <i class="bi bi-calendar3"></i>

                <?= date('d/m/Y') ?>

            </div>

        </div>

    </header>

    <!-- Welcome Banner -->

    <section class="welcome-banner">

        <div>

            <div class="welcome-label">

                SISTEM INFORMASI VOLUNTEER

            </div>

            <h2>Selamat Datang!</h2>

            <p>

                Dashboard pengelolaan kegiatan Volunteer
                HIMALKOM di LPK Tepi Sawah.

                Pantau data, kehadiran, kegiatan,
                penugasan, dan koordinasi dalam satu sistem.

            </p>

            <a href="kegiatan/index.php"
               class="btn btn-light">

                <i class="bi bi-calendar-event me-2"></i>

                Lihat Kegiatan

            </a>

        </div>

        <div class="welcome-icon">

            <i class="bi bi-people-fill"></i>

        </div>

    </section>

    <!-- ================================= -->
    <!-- STATISTIK 11 TABEL -->
    <!-- ================================= -->

    <div class="section-heading">

        <div>

            <h4>Ringkasan Database</h4>

            <p>Statistik seluruh 11 tabel PostgreSQL</p>

        </div>

        <span class="section-tag">

            <i class="bi bi-database"></i>

            11 Tabel

        </span>

    </div>

    <div class="stats-grid">

        <?php foreach ($daftar_tabel as $tabel => $info): ?>

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon <?= e($info[2]) ?>">

                        <i class="bi <?= e($info[1]) ?>"></i>

                    </div>

                    <?php if ($info[3] !== null): ?>

                        <a href="<?= e($info[3]) ?>"
                           class="stat-link"
                           aria-label="<?= e($info[0]) ?>">

                            <i class="bi bi-arrow-up-right"></i>

                        </a>

                    <?php endif; ?>

                </div>

                <div class="stat-number">

                    <?= number_format(
                        $statistik[$tabel],
                        0, ',', '.'
                    ) ?>

                </div>

                <div class="stat-label">

                    <?= e($info[0]) ?>

                </div>

                <div class="stat-description">

                    <?= e($tabel) ?>

                </div>

            </div>

        <?php endforeach; ?>

        <!-- Kartu Persentase Kehadiran -->

        <div class="stat-card attendance-card">

            <div class="stat-top">

                <div class="stat-icon green">

                    <i class="bi bi-graph-up-arrow"></i>

                </div>

            </div>

            <div class="stat-number">

                <?= $total_kehadiran > 0
                    ? number_format(
                        $persentase_hadir, 1, ',', '.'
                      ) . '%'
                    : '-' ?>

            </div>

            <div class="stat-label">

                Persentase Kehadiran

            </div>

            <div class="progress mt-3"
                 style="height: 7px;">

                <div class="progress-bar bg-success"
                     role="progressbar"
                     aria-label="Persentase kehadiran"
                     aria-valuenow="<?= $persentase_hadir ?>"
                     aria-valuemin="0"
                     aria-valuemax="100"
                     style="width: <?= $persentase_hadir ?>%">

                </div>

            </div>

            <small class="text-muted mt-2 d-block">

                <?= $kehadiran['Hadir'] ?> hadir dari
                <?= $total_kehadiran ?> catatan

            </small>

        </div>

    </div>

    <!-- ================================= -->
    <!-- GRAFIK STATISTIK -->
    <!-- ================================= -->

    <div class="section-heading">

        <div>

            <h4>Grafik dan Analisis</h4>

            <p>Visualisasi data menggunakan Chart.js</p>

        </div>

    </div>

    <div class="charts-grid">

        <!-- Grafik Kehadiran -->

        <section class="panel">

            <div class="panel-header">

                <div>

                    <h5>Statistik Kehadiran Anak</h5>

                    <p>Distribusi status kehadiran</p>

                </div>

                <i class="bi bi-pie-chart panel-icon"></i>

            </div>

            <div class="chart-container">

                <canvas id="chartKehadiran"
                        role="img"
                        aria-label="Grafik status kehadiran">

                </canvas>

            </div>

            <div class="attendance-summary">

                <?php
                $warna_status = [
                    'Hadir' => 'green',
                    'Izin' => 'orange',
                    'Sakit' => 'cyan',
                    'Alfa' => 'red'
                ];
                ?>

                <?php foreach ($kehadiran as $label => $jumlah): ?>

                    <div>

                        <span class="summary-dot <?= $warna_status[$label] ?>"></span>

                        <small><?= e($label) ?></small>

                        <strong><?= $jumlah ?></strong>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- Grafik Kegiatan -->

        <section class="panel">

            <div class="panel-header">

                <div>

                    <h5>Kegiatan per Bulan</h5>

                    <p>Jumlah kegiatan tahun <?= $tahun ?></p>

                </div>

                <form method="GET">

                    <select name="tahun"
                            class="form-select form-select-sm"
                            aria-label="Pilih tahun"
                            onchange="this.form.submit()">

                        <?php foreach ($daftar_tahun as $th): ?>

                            <option value="<?= $th ?>"
                                <?= $tahun === $th
                                    ? 'selected' : '' ?>>

                                <?= $th ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </form>

            </div>

            <div class="chart-container">

                <canvas id="chartKegiatan"
                        role="img"
                        aria-label="Grafik kegiatan per bulan">

                </canvas>

            </div>

            <div class="chart-footer">

                Total kegiatan tahun <?= $tahun ?>:

                <strong>

                    <?= array_sum(
                        $jumlah_kegiatan_bulanan
                    ) ?>

                </strong>

            </div>

        </section>

        <!-- Grafik Volunteer -->

        <section class="panel">

            <div class="panel-header">

                <div>

                    <h5>Status Volunteer</h5>

                    <p>Volunteer aktif dan nonaktif</p>

                </div>

                <i class="bi bi-person-heart panel-icon"></i>

            </div>

            <div class="chart-container">

                <canvas id="chartVolunteer"
                        role="img"
                        aria-label="Grafik status volunteer">

                </canvas>

            </div>

            <div class="attendance-summary">

                <div>

                    <span class="summary-dot green"></span>

                    <small>Aktif</small>

                    <strong><?= $volunteer['Aktif'] ?></strong>

                </div>

                <div>

                    <span class="summary-dot red"></span>

                    <small>Nonaktif</small>

                    <strong><?= $volunteer['Nonaktif'] ?></strong>

                </div>

            </div>

        </section>

        <!-- Grafik Pendidikan -->

        <section class="panel">

            <div class="panel-header">

                <div>

                    <h5>Jenjang Pendidikan Anak</h5>

                    <p>Distribusi tingkat pendidikan</p>

                </div>

                <i class="bi bi-mortarboard panel-icon"></i>

            </div>

            <div class="chart-container">

                <canvas id="chartPendidikan"
                        role="img"
                        aria-label="Grafik jenjang pendidikan">

                </canvas>

            </div>

            <div class="chart-footer">

                Total anak terdaftar:

                <strong><?= array_sum($pendidikan) ?></strong>

            </div>

        </section>

    </div>

    <!-- ================================= -->
    <!-- KEGIATAN TERBARU -->
    <!-- ================================= -->

    <div class="section-heading">

        <div>

            <h4>Kegiatan Terbaru</h4>

            <p>Lima kegiatan berdasarkan tanggal paling akhir</p>

        </div>

        <a href="kegiatan/index.php"
           class="btn btn-outline-success btn-sm">

            Lihat Semua

            <i class="bi bi-arrow-right ms-1"></i>

        </a>

    </div>

    <section class="panel">

        <div class="table-responsive">

            <table class="table dashboard-table align-middle">

                <thead>

                    <tr>

                        <th>No</th>
                        <th>ID Kegiatan</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Materi Kegiatan</th>
                        <th>Lokasi</th>
                        <th>Volunteer</th>
                        <th>Anak Hadir</th>

                    </tr>

                </thead>

                <tbody>

                    <?php $no = 1; ?>

                    <?php foreach ($kegiatan_terbaru as $row): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>

                            <span class="id-label">

                                <?= e($row['id_kegiatan']) ?>

                            </span>

                        </td>

                        <td>

                            <?= date(
                                'd/m/Y',
                                strtotime($row['tanggal'])
                            ) ?>

                        </td>

                        <td>

                            <?= date(
                                'H:i',
                                strtotime($row['waktu'])
                            ) ?> WIB

                        </td>

                        <td class="fw-semibold">

                            <?= e($row['materi_aktivitas']) ?>

                        </td>

                        <td>

                            <?= e($row['lokasi']) ?>

                        </td>

                        <td>

                            <span class="number-label blue">

                                <?= (int)$row['jumlah_volunteer'] ?>

                            </span>

                        </td>

                        <td>

                            <span class="number-label green">

                                <?= (int)$row['jumlah_hadir'] ?>

                            </span>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                    <?php if (empty($kegiatan_terbaru)): ?>

                        <tr>

                            <td colspan="8"
                                class="text-center py-5">

                                Belum ada data kegiatan.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- ================================= -->
    <!-- REKAPITULASI RELASI -->
    <!-- ================================= -->

    <div class="section-heading">

        <div>

            <h4>Rekapitulasi Relasi Database</h4>

            <p>Penugasan dan hubungan koordinasi</p>

        </div>

    </div>

    <div class="relation-grid">

        <!-- Penugasan -->

        <section class="panel relation-card">

            <div class="stat-icon purple">

                <i class="bi bi-list-task"></i>

            </div>

            <h5>Penugasan Volunteer</h5>

            <div class="relation-number">

                <?= (int)$rekap_penugasan['total_penugasan'] ?>

            </div>

            <p>Total penugasan</p>

            <hr>

            <div class="relation-item">

                <span>Volunteer terlibat</span>

                <strong>

                    <?= (int)$rekap_penugasan['volunteer_terlibat'] ?>

                </strong>

            </div>

            <div class="relation-item">

                <span>Kegiatan dengan volunteer</span>

                <strong>

                    <?= (int)$rekap_penugasan['kegiatan_terisi'] ?>

                </strong>

            </div>

            <a href="penugasan/index.php"
               class="btn btn-outline-success w-100 mt-3">

                Kelola Penugasan

            </a>

        </section>

        <!-- Koordinasi HIMALKOM -->

        <section class="panel relation-card">

            <div class="stat-icon orange">

                <i class="bi bi-diagram-3"></i>

            </div>

            <h5>Koordinasi HIMALKOM</h5>

            <div class="relation-number">

                <?= (int)$rekap_himalkom['total_koordinasi'] ?>

            </div>

            <p>Total koordinasi</p>

            <hr>

            <div class="relation-item">

                <span>Mahasiswa terlibat</span>

                <strong>

                    <?= (int)$rekap_himalkom['mahasiswa_terlibat'] ?>

                </strong>

            </div>

            <div class="relation-item">

                <span>Pengurus terlibat</span>

                <strong>

                    <?= (int)$rekap_himalkom['pengurus_terlibat'] ?>

                </strong>

            </div>

            <a href="koordinasi_himalkom/index.php"
               class="btn btn-outline-success w-100 mt-3">

                Kelola Koordinasi

            </a>

        </section>

        <!-- Koordinasi Orang Tua -->

        <section class="panel relation-card">

            <div class="stat-icon cyan">

                <i class="bi bi-chat-dots"></i>

            </div>

            <h5>Koordinasi Orang Tua</h5>

            <div class="relation-number">

                <?= (int)$rekap_orangtua['total_koordinasi'] ?>

            </div>

            <p>Total koordinasi</p>

            <hr>

            <div class="relation-item">

                <span>Orang tua terlibat</span>

                <strong>

                    <?= (int)$rekap_orangtua['orangtua_terlibat'] ?>

                </strong>

            </div>

            <div class="relation-item">

                <span>Pengurus terlibat</span>

                <strong>

                    <?= (int)$rekap_orangtua['pengurus_terlibat'] ?>

                </strong>

            </div>

            <a href="koordinasi_orangtua/index.php"
               class="btn btn-outline-success w-100 mt-3">

                Kelola Koordinasi

            </a>

        </section>

    </div>

    <!-- Footer -->

    <footer class="dashboard-footer">

        <p>

            &copy; <?= date('Y') ?>

            Sistem Informasi Volunteer HIMALKOM -
            LPK Tepi Sawah

        </p>

        <small>

            Project Fase 4 Basis Data |
            PHP Native & PostgreSQL

        </small>

    </footer>

</main>

<!-- ===================================== -->
<!-- DATA PHP KE JAVASCRIPT -->
<!-- ===================================== -->

<script>

    window.dashboardData = <?= json_encode(
        $data_grafik,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT
    ) ?>;

</script>

<!-- Chart.js -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<!-- JavaScript Dashboard -->

<script src="assets/dashboard.js"></script>

</body>

</html>
