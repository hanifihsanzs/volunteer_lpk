
<?php

require_once __DIR__ . "/../config/database.php";

$page_title = "Data Anak";
$page_description = "Kelola informasi anak peserta kegiatan LPK Tepi Sawah.";
$active_menu = "anak";

// ==========================================
// STATISTIK ANAK
// ==========================================

$stmt = $conn->query(
    "SELECT
        COUNT(*) AS total,
        COUNT(DISTINCT id_orangtua) AS orangtua,

        COUNT(*) FILTER (
            WHERE jenjang_pendidikan = 'TK'
        ) AS tk,

        COUNT(*) FILTER (
            WHERE jenjang_pendidikan = 'SD'
        ) AS sd,

        COUNT(*) FILTER (
            WHERE jenjang_pendidikan = 'SMP'
        ) AS smp,

        COUNT(*) FILTER (
            WHERE jenjang_pendidikan = 'SMA'
        ) AS sma

     FROM anak"
);

$statistik = $stmt->fetch(PDO::FETCH_ASSOC);

// ==========================================
// PENCARIAN DAN FILTER
// ==========================================

$cari = isset($_GET["cari"]) && is_string($_GET["cari"])
    ? trim($_GET["cari"]) : "";

$jenjang = isset($_GET["jenjang"]) &&
           is_string($_GET["jenjang"])
    ? $_GET["jenjang"] : "";

if (!in_array(
    $jenjang,
    ["", "TK", "SD", "SMP", "SMA"],
    true
)) {

    $jenjang = "";

}

// ==========================================
// QUERY DATA ANAK
// ==========================================

$sql = "

    SELECT

        a.id_anak,

        a.id_orangtua,

        a.nama,

        a.tanggal_lahir,

        a.jenjang_pendidikan,

        o.nama AS nama_orangtua

    FROM anak a

    INNER JOIN orang_tua o
        ON a.id_orangtua = o.id_orangtua

    WHERE 1 = 1

";

$params = [];

if ($cari !== "") {

    $sql .= "

        AND (

            a.id_anak ILIKE :cari_id

            OR a.nama ILIKE :cari_nama

            OR o.nama ILIKE :cari_orangtua

        )

    ";

    $params[":cari_id"] = "%$cari%";
    $params[":cari_nama"] = "%$cari%";
    $params[":cari_orangtua"] = "%$cari%";

}

if ($jenjang !== "") {

    $sql .= " AND a.jenjang_pendidikan = :jenjang";

    $params[":jenjang"] = $jenjang;

}

$sql .= " ORDER BY a.id_anak ASC";

$stmt = $conn->prepare($sql);

$stmt->execute($params);

$data_anak = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// NOTIFIKASI
// ==========================================

$status = isset($_GET["status"]) &&
          is_string($_GET["status"])
    ? $_GET["status"] : "";

$notifikasi = [

    "tambah" => [
        "success",
        "Data anak berhasil ditambahkan."
    ],

    "edit" => [
        "success",
        "Data anak berhasil diperbarui."
    ],

    "hapus" => [
        "success",
        "Data anak berhasil dihapus."
    ],

    "gagal" => [
        "danger",
        "Operasi gagal dilakukan."
    ]

];

require __DIR__ . "/../includes/header.php";

?>

<!-- BREADCRUMB -->

<div class="page-breadcrumb">

    <a href="<?= $base_url ?>/index.php">

        <i class="bi bi-house-door"></i> Dashboard

    </a>

    <i class="bi bi-chevron-right"></i>

    <span>Data Anak</span>

</div>

<!-- BANNER -->

<section class="page-banner">

    <div>

        <div class="welcome-label">
            PENGELOLAAN DATA
        </div>

        <h3>Data Anak LPK Tepi Sawah</h3>

        <p>
            Kelola identitas anak, informasi orang tua,
            dan jenjang pendidikan peserta kegiatan.
        </p>

    </div>

    <div class="page-banner-icon">

        <i class="bi bi-person-raised-hand"></i>

    </div>

</section>

<!-- STATISTIK UTAMA -->

<div class="summary-grid">

    <div class="summary-card">

        <div class="summary-icon blue">

            <i class="bi bi-people-fill"></i>

        </div>

        <div>

            <div class="summary-number">

                <?= (int)$statistik["total"] ?>

            </div>

            <div class="summary-label">

                Total Anak

            </div>

        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon green">

            <i class="bi bi-person-hearts"></i>

        </div>

        <div>

            <div class="summary-number">

                <?= (int)$statistik["orangtua"] ?>

            </div>

            <div class="summary-label">

                Orang Tua Terhubung

            </div>

        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon purple">

            <i class="bi bi-mortarboard-fill"></i>

        </div>

        <div>

            <div class="summary-number">

                <?= (int)$statistik["tk"]
                    + (int)$statistik["sd"]
                    + (int)$statistik["smp"]
                    + (int)$statistik["sma"] ?>

            </div>

            <div class="summary-label">

                Jenjang Terdata

            </div>

        </div>

    </div>

</div>

<!-- STATISTIK PENDIDIKAN -->

<div class="row g-3 mb-4">

    <?php

    $pendidikan = [

        ["TK", "tk", "bi-puzzle", "#7c3aed", "#ede9fe"],

        ["SD", "sd", "bi-book", "#2563eb", "#dbeafe"],

        ["SMP", "smp", "bi-journal", "#16866e", "#dcfce7"],

        ["SMA", "sma", "bi-mortarboard", "#b45309", "#fef3c7"]

    ];

    ?>

    <?php foreach ($pendidikan as $item): ?>

        <div class="col-6 col-xl-3">

            <div class="summary-card h-100">

                <div class="summary-icon"
                     style="color:<?= e($item[3]) ?>;
                            background:<?= e($item[4]) ?>">

                    <i class="bi <?= e($item[2]) ?>"></i>

                </div>

                <div>

                    <div class="summary-number">

                        <?= (int)$statistik[$item[1]] ?>

                    </div>

                    <div class="summary-label">

                        <?= e($item[0]) ?>

                    </div>

                </div>

            </div>

        </div>

    <?php endforeach; ?>

</div>

<!-- NOTIFIKASI -->

<?php if (isset($notifikasi[$status])): ?>

    <div class="alert
                alert-<?= e($notifikasi[$status][0]) ?>
                alert-dismissible fade show auto-dismiss">

        <i class="bi bi-info-circle me-2"></i>

        <?= e($notifikasi[$status][1]) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Tutup">

        </button>

    </div>

<?php endif; ?>

<!-- DAFTAR ANAK -->

<section class="content-card">

    <div class="content-card-header">

        <div>

            <h5>Daftar Anak</h5>

            <p>
                Informasi anak peserta kegiatan LPK Tepi Sawah.
            </p>

        </div>

        <a href="tambah.php"
           class="btn btn-primary-custom">

            <i class="bi bi-plus-lg"></i>
            Tambah Anak

        </a>

    </div>

    <div class="content-card-body">

        <!-- FILTER -->

        <form method="GET" class="filter-bar">

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari anak atau orang tua..."
                       aria-label="Cari data anak"
                       value="<?= e($cari) ?>">

            </div>

            <select name="jenjang"
                    class="form-select filter-select"
                    aria-label="Filter jenjang pendidikan">

                <option value="">
                    Semua Jenjang
                </option>

                <?php foreach (
                    ["TK", "SD", "SMP", "SMA"] as $j
                ): ?>

                    <option value="<?= e($j) ?>"
                        <?= $jenjang === $j
                            ? "selected" : "" ?>>

                        <?= e($j) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit"
                    class="btn btn-primary-custom">

                <i class="bi bi-funnel"></i>
                Filter

            </button>

            <a href="index.php"
               class="btn btn-secondary-custom">

                <i class="bi bi-arrow-clockwise"></i>
                Reset

            </a>

        </form>

        <!-- TABEL -->

        <div class="table-responsive">

            <table class="table modern-table">

                <thead>

                    <tr>

                        <th>No</th>

                        <th>ID Anak</th>

                        <th>Nama Anak</th>

                        <th>Nama Orang Tua</th>

                        <th>Tanggal Lahir</th>

                        <th>Jenjang Pendidikan</th>

                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (empty($data_anak)): ?>

                    <tr>

                        <td colspan="7">

                            <div class="empty-state">

                                <i class="bi bi-inbox"></i>

                                <h6>Data anak tidak ditemukan</h6>

                                <p>
                                    Belum ada data yang sesuai.
                                </p>

                                <a href="index.php"
                                   class="btn btn-secondary-custom">

                                    Tampilkan Semua Data

                                </a>

                            </div>

                        </td>

                    </tr>

                <?php else: ?>

                    <?php $no = 1; ?>

                    <?php foreach ($data_anak as $row): ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>

                                <span class="table-id">

                                    <?= e($row["id_anak"]) ?>

                                </span>

                            </td>

                            <td>

                                <span class="table-name">

                                    <?= e($row["nama"]) ?>

                                </span>

                            </td>

                            <td>

                                <i class="bi bi-person me-1"></i>

                                <?= e($row["nama_orangtua"]) ?>

                            </td>

                            <td>

                                <?= $row["tanggal_lahir"]
                                    ? date(
                                        "d/m/Y",
                                        strtotime($row["tanggal_lahir"])
                                      )
                                    : "-" ?>

                            </td>

                            <td>

                                <?php

                                $warna = [

                                    "TK" => "text-bg-secondary",

                                    "SD" => "text-bg-primary",

                                    "SMP" => "text-bg-success",

                                    "SMA" => "text-bg-warning"

                                ];

                                $j = $row["jenjang_pendidikan"] ?? "";

                                ?>

                                <span class="badge
                                    <?= e($warna[$j]
                                        ?? "text-bg-light") ?>">

                                    <?= e($j ?: "-") ?>

                                </span>

                            </td>

                            <td>

                                <div class="action-buttons">

                                    <a href="edit.php?id=<?= urlencode($row["id_anak"]) ?>"
                                       class="btn-action btn-edit">

                                        <i class="bi bi-pencil-square"></i>

                                        Edit

                                    </a>

                                    <form action="hapus.php"
                                          method="POST"
                                          class="delete-form"
                                          data-confirm="Yakin ingin menghapus data anak ini? Seluruh riwayat kehadiran anak terkait juga akan terhapus.">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= e($row["id_anak"]) ?>">

                                        <button type="submit"
                                                class="btn-action btn-delete">

                                            <i class="bi bi-trash"></i>

                                            Hapus

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <div class="content-card-footer">

        <i class="bi bi-info-circle me-1"></i>

        Menampilkan

        <strong><?= count($data_anak) ?></strong>

        dari

        <strong><?= (int)$statistik["total"] ?></strong>

        data anak.

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
