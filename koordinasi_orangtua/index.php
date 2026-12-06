
<?php

require_once __DIR__ . "/../config/database.php";

$page_title = "Koordinasi Orang Tua";
$page_description = "Kelola koordinasi orang tua dengan pengurus LPK.";
$active_menu = "koordinasi_orangtua";

// STATISTIK

$statistik = $conn->query("
    SELECT
        COUNT(*) AS total_koordinasi,
        COUNT(DISTINCT id_orangtua) AS total_orangtua,
        COUNT(DISTINCT id_pengurus) AS total_pengurus
    FROM pengurus_orangtua
")->fetch(PDO::FETCH_ASSOC);

// DATA FILTER

$daftar_orangtua = $conn->query("
    SELECT id_orangtua, nama
    FROM orang_tua
    ORDER BY nama ASC
")->fetchAll(PDO::FETCH_ASSOC);

$daftar_pengurus = $conn->query("
    SELECT id_pengurus, nama
    FROM pengurus_lpk
    ORDER BY nama ASC
")->fetchAll(PDO::FETCH_ASSOC);

// PENCARIAN DAN FILTER

$cari = trim($_GET["cari"] ?? "");
$filter_orangtua = trim($_GET["orangtua"] ?? "");
$filter_pengurus = trim($_GET["pengurus"] ?? "");

$sql = "
    SELECT
        po.id_pengurus,
        po.id_orangtua,
        o.nama AS nama_orangtua,
        o.kontak AS kontak_orangtua,
        p.nama AS nama_pengurus,
        p.kontak AS kontak_pengurus,
        p.jabatan AS jabatan_pengurus,
        (
            SELECT COUNT(*)
            FROM anak a
            WHERE a.id_orangtua = o.id_orangtua
        ) AS jumlah_anak
    FROM pengurus_orangtua po
    INNER JOIN orang_tua o
        ON po.id_orangtua = o.id_orangtua
    INNER JOIN pengurus_lpk p
        ON po.id_pengurus = p.id_pengurus
    WHERE 1 = 1
";

$params = [];

if ($cari !== "") {

    $sql .= "
        AND (
            o.nama ILIKE :nama_orangtua
            OR o.id_orangtua ILIKE :id_orangtua
            OR p.nama ILIKE :nama_pengurus
            OR p.id_pengurus ILIKE :id_pengurus
        )
    ";

    $params[":nama_orangtua"] = "%$cari%";
    $params[":id_orangtua"] = "%$cari%";
    $params[":nama_pengurus"] = "%$cari%";
    $params[":id_pengurus"] = "%$cari%";

}

if ($filter_orangtua !== "") {

    $sql .= " AND po.id_orangtua = :orangtua";
    $params[":orangtua"] = $filter_orangtua;

}

if ($filter_pengurus !== "") {

    $sql .= " AND po.id_pengurus = :pengurus";
    $params[":pengurus"] = $filter_pengurus;

}

$sql .= " ORDER BY o.nama ASC, p.nama ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$data_koordinasi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// NOTIFIKASI

$status = $_GET["status"] ?? "";

$notifikasi = [
    "tambah" => ["success", "Koordinasi orang tua berhasil ditambahkan."],
    "edit" => ["success", "Koordinasi orang tua berhasil diperbarui."],
    "hapus" => ["success", "Koordinasi orang tua berhasil dihapus."],
    "gagal" => ["danger", "Operasi gagal dilakukan."]
];

require __DIR__ . "/../includes/header.php";

?>

<div class="page-breadcrumb">

    <a href="<?= $base_url ?>/index.php">

        <i class="bi bi-house-door"></i>
        Dashboard

    </a>

    <i class="bi bi-chevron-right"></i>

    <span>Koordinasi Orang Tua</span>

</div>

<section class="page-banner">

    <div>

        <div class="welcome-label">
            MANAJEMEN KOORDINASI
        </div>

        <h3>Koordinasi Orang Tua & LPK</h3>

        <p>
            Kelola hubungan koordinasi antara
            pengurus LPK dan orang tua peserta
            kegiatan LPK Tepi Sawah.
        </p>

    </div>

    <div class="page-banner-icon">
        <i class="bi bi-chat-dots-fill"></i>
    </div>

</section>

<!-- STATISTIK -->

<div class="summary-grid">

    <div class="summary-card">

        <div class="summary-icon green">
            <i class="bi bi-diagram-3-fill"></i>
        </div>

        <div>

            <div class="summary-number">
                <?= (int)$statistik["total_koordinasi"] ?>
            </div>

            <div class="summary-label">
                Total Koordinasi
            </div>

        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon blue">
            <i class="bi bi-people-fill"></i>
        </div>

        <div>

            <div class="summary-number">
                <?= (int)$statistik["total_orangtua"] ?>
            </div>

            <div class="summary-label">
                Orang Tua Terlibat
            </div>

        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon purple">
            <i class="bi bi-person-vcard-fill"></i>
        </div>

        <div>

            <div class="summary-number">
                <?= (int)$statistik["total_pengurus"] ?>
            </div>

            <div class="summary-label">
                Pengurus Terlibat
            </div>

        </div>

    </div>

</div>

<?php if (isset($notifikasi[$status])): ?>

    <div class="alert alert-<?= e($notifikasi[$status][0]) ?>
                alert-dismissible fade show">

        <i class="bi bi-info-circle me-2"></i>

        <?= e($notifikasi[$status][1]) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php endif; ?>

<section class="content-card">

    <div class="content-card-header">

        <div>

            <h5>Daftar Koordinasi Orang Tua</h5>

            <p>
                Hubungan koordinasi pengurus
                dengan keluarga peserta.
            </p>

        </div>

        <a href="tambah.php"
           class="btn btn-primary-custom">

            <i class="bi bi-plus-lg"></i>
            Tambah Koordinasi

        </a>

    </div>

    <div class="content-card-body">

        <form method="GET" class="filter-bar">

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari orang tua atau pengurus..."
                       value="<?= e($cari) ?>">

            </div>

            <select name="orangtua"
                    class="form-select filter-select">

                <option value="">Semua Orang Tua</option>

                <?php foreach ($daftar_orangtua as $o): ?>

                    <option value="<?= e($o["id_orangtua"]) ?>"
                        <?= $filter_orangtua === $o["id_orangtua"]
                            ? "selected" : "" ?>>

                        <?= e($o["nama"]) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <select name="pengurus"
                    class="form-select filter-select">

                <option value="">Semua Pengurus</option>

                <?php foreach ($daftar_pengurus as $p): ?>

                    <option value="<?= e($p["id_pengurus"]) ?>"
                        <?= $filter_pengurus === $p["id_pengurus"]
                            ? "selected" : "" ?>>

                        <?= e($p["nama"]) ?>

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

        <div class="table-responsive">

            <table class="table modern-table">

                <thead>

                    <tr>
                        <th>No</th>
                        <th>Orang Tua</th>
                        <th>Kontak Orang Tua</th>
                        <th>Jumlah Anak</th>
                        <th>Pengurus LPK</th>
                        <th>Jabatan Pengurus</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (empty($data_koordinasi)): ?>

                    <tr>

                        <td colspan="7">

                            <div class="empty-state">

                                <i class="bi bi-chat-dots"></i>

                                <h6>Data tidak ditemukan</h6>

                                <p>
                                    Belum ada koordinasi yang sesuai.
                                </p>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                <?php $no = 1; ?>

                <?php foreach ($data_koordinasi as $row): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>

                            <div class="person-profile">

                                <div class="person-avatar blue">
                                    <i class="bi bi-people-fill"></i>
                                </div>

                                <div>

                                    <div class="table-name">
                                        <?= e($row["nama_orangtua"]) ?>
                                    </div>

                                    <small class="text-muted">
                                        <?= e($row["id_orangtua"]) ?>
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>

                            <i class="bi bi-telephone text-muted me-1"></i>

                            <?= e($row["kontak_orangtua"] ?? "-") ?>

                        </td>

                        <td>

                            <span class="relation-badge blue">

                                <i class="bi bi-person-fill"></i>

                                <?= (int)$row["jumlah_anak"] ?>
                                Anak

                            </span>

                        </td>

                        <td>

                            <div class="person-profile">

                                <div class="person-avatar green">
                                    <i class="bi bi-person-vcard-fill"></i>
                                </div>

                                <div>

                                    <div class="table-name">
                                        <?= e($row["nama_pengurus"]) ?>
                                    </div>

                                    <small class="text-muted">
                                        <?= e($row["id_pengurus"]) ?>
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>

                            <span class="position-badge">

                                <?= e($row["jabatan_pengurus"] ?? "-") ?>

                            </span>

                        </td>

                        <td>

                            <div class="action-buttons">

                                <a href="edit.php?id_pengurus=<?= urlencode($row["id_pengurus"]) ?>&amp;id_orangtua=<?= urlencode($row["id_orangtua"]) ?>"
                                   class="btn-action btn-edit">

                                    <i class="bi bi-pencil-square"></i>
                                    Edit

                                </a>

                                <form method="POST"
                                      action="hapus.php"
                                      class="delete-form"
                                      data-confirm="Yakin menghapus hubungan koordinasi orang tua ini?">

                                    <input type="hidden"
                                           name="id_pengurus"
                                           value="<?= e($row["id_pengurus"]) ?>">

                                    <input type="hidden"
                                           name="id_orangtua"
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

                </tbody>

            </table>

        </div>

    </div>

    <div class="content-card-footer">

        Menampilkan
        <strong><?= count($data_koordinasi) ?></strong>
        dari
        <strong><?= (int)$statistik["total_koordinasi"] ?></strong>
        hubungan koordinasi.

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
