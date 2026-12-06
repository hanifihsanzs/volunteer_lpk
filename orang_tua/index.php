
<?php

require_once __DIR__ . "/../config/database.php";

$page_title = "Data Orang Tua";
$page_description = "Kelola informasi orang tua peserta kegiatan LPK.";
$active_menu = "orang_tua";

// ==========================================
// STATISTIK
// ==========================================

$stmt = $conn->query(
    "SELECT
        (SELECT COUNT(*) FROM orang_tua) AS total,
        (SELECT COUNT(*) FROM anak) AS total_anak,
        (SELECT COUNT(*) FROM pengurus_orangtua) AS koordinasi"
);

$statistik = $stmt->fetch(PDO::FETCH_ASSOC);

// ==========================================
// PENCARIAN
// ==========================================

$cari = isset($_GET["cari"]) && is_string($_GET["cari"])
    ? trim($_GET["cari"]) : "";

$sql = "
    SELECT
        o.*,

        (SELECT COUNT(*)
         FROM anak a
         WHERE a.id_orangtua = o.id_orangtua
        ) AS jumlah_anak,

        (SELECT COUNT(*)
         FROM pengurus_orangtua p
         WHERE p.id_orangtua = o.id_orangtua
        ) AS jumlah_koordinasi

    FROM orang_tua o
    WHERE 1 = 1
";

$params = [];

if ($cari !== "") {

    $sql .= "
        AND (
            o.id_orangtua ILIKE :id
            OR o.nama ILIKE :nama
            OR o.kontak ILIKE :kontak
            OR o.alamat ILIKE :alamat
        )
    ";

    $params = [
        ":id" => "%$cari%",
        ":nama" => "%$cari%",
        ":kontak" => "%$cari%",
        ":alamat" => "%$cari%"
    ];

}

$sql .= " ORDER BY o.id_orangtua ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$data_orangtua = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// NOTIFIKASI
// ==========================================

$status = isset($_GET["status"]) &&
          is_string($_GET["status"])
    ? $_GET["status"] : "";

$notifikasi = [

    "tambah" => [
        "success",
        "Data orang tua berhasil ditambahkan."
    ],

    "edit" => [
        "success",
        "Data orang tua berhasil diperbarui."
    ],

    "hapus" => [
        "success",
        "Data orang tua berhasil dihapus."
    ],

    "relasi" => [
        "warning",
        "Data tidak dapat dihapus karena masih terhubung dengan data anak."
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
        <i class="bi bi-house-door"></i>
        Dashboard
    </a>

    <i class="bi bi-chevron-right"></i>

    <span>Data Orang Tua</span>

</div>

<!-- BANNER -->

<section class="page-banner">

    <div>

        <div class="welcome-label">
            PENGELOLAAN DATA
        </div>

        <h3>Data Orang Tua LPK Tepi Sawah</h3>

        <p>
            Kelola informasi orang tua, hubungan
            dengan peserta kegiatan, dan koordinasi
            bersama pengurus LPK.
        </p>

    </div>

    <div class="page-banner-icon">

        <i class="bi bi-people-fill"></i>

    </div>

</section>

<!-- STATISTIK -->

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
                Total Orang Tua
            </div>

        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon green">
            <i class="bi bi-person-raised-hand"></i>
        </div>

        <div>

            <div class="summary-number">
                <?= (int)$statistik["total_anak"] ?>
            </div>

            <div class="summary-label">
                Total Anak
            </div>

        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon purple">
            <i class="bi bi-diagram-3-fill"></i>
        </div>

        <div>

            <div class="summary-number">
                <?= (int)$statistik["koordinasi"] ?>
            </div>

            <div class="summary-label">
                Koordinasi LPK
            </div>

        </div>

    </div>

</div>

<!-- NOTIFIKASI -->

<?php if (isset($notifikasi[$status])): ?>

    <div class="alert
                alert-<?= e($notifikasi[$status][0]) ?>
                alert-dismissible fade show">

        <i class="bi bi-info-circle me-2"></i>

        <?= e($notifikasi[$status][1]) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php endif; ?>

<!-- DAFTAR ORANG TUA -->

<section class="content-card">

    <div class="content-card-header">

        <div>

            <h5>Daftar Orang Tua</h5>

            <p>
                Informasi orang tua yang terdaftar
                pada database.
            </p>

        </div>

        <a href="tambah.php"
           class="btn btn-primary-custom">

            <i class="bi bi-plus-lg"></i>
            Tambah Orang Tua

        </a>

    </div>

    <div class="content-card-body">

        <!-- PENCARIAN -->

        <form method="GET" class="filter-bar">

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari nama, ID, kontak..."
                       value="<?= e($cari) ?>">

            </div>

            <button type="submit"
                    class="btn btn-primary-custom">

                <i class="bi bi-search"></i>
                Cari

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
                        <th>ID Orang Tua</th>
                        <th>Nama</th>
                        <th>Kontak</th>
                        <th>Alamat</th>
                        <th>Jumlah Anak</th>
                        <th>Koordinasi</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (empty($data_orangtua)): ?>

                    <tr>

                        <td colspan="8">

                            <div class="empty-state">

                                <i class="bi bi-inbox"></i>

                                <h6>Data tidak ditemukan</h6>

                                <p>
                                    Belum ada data orang tua
                                    yang sesuai.
                                </p>

                            </div>

                        </td>

                    </tr>

                <?php else: ?>

                    <?php $no = 1; ?>

                    <?php foreach ($data_orangtua as $row): ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>

                                <span class="table-id">

                                    <?= e($row["id_orangtua"]) ?>

                                </span>

                            </td>

                            <td>

                                <span class="table-name">

                                    <?= e($row["nama"]) ?>

                                </span>

                            </td>

                            <td>

                                <i class="bi bi-telephone me-1"></i>

                                <?= e($row["kontak"] ?: "-") ?>

                            </td>

                            <td>

                                <?= e($row["alamat"] ?: "-") ?>

                            </td>

                            <td>

                                <span class="badge text-bg-primary">

                                    <?= (int)$row["jumlah_anak"] ?>
                                    Anak

                                </span>

                            </td>

                            <td>

                                <span class="badge text-bg-success">

                                    <?= (int)$row["jumlah_koordinasi"] ?>

                                </span>

                            </td>

                            <td>

                                <div class="action-buttons">

                                    <a href="edit.php?id=<?= urlencode($row["id_orangtua"]) ?>"
                                       class="btn-action btn-edit">

                                        <i class="bi bi-pencil-square"></i>
                                        Edit

                                    </a>

                                    <form method="POST"
                                          action="hapus.php"
                                          class="delete-form"
                                          data-confirm="Yakin ingin menghapus orang tua ini? Relasi koordinasi terkait juga akan terhapus.">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= e($row["id_orangtua"]) ?>">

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

        <strong><?= count($data_orangtua) ?></strong>

        dari

        <strong><?= (int)$statistik["total"] ?></strong>

        data orang tua.

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
