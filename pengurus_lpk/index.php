
<?php

require_once __DIR__ . "/../config/database.php";

$page_title = "Data Pengurus LPK";
$page_description = "Kelola informasi pengurus LPK Tepi Sawah.";
$active_menu = "pengurus_lpk";

// STATISTIK

$statistik = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM pengurus_lpk)
            AS total_pengurus,
        (SELECT COUNT(*) FROM mahasiswa_himalkom_pengurus)
            AS total_himalkom,
        (SELECT COUNT(*) FROM pengurus_orangtua)
            AS total_orangtua
")->fetch(PDO::FETCH_ASSOC);

// PENCARIAN

$cari = trim($_GET["cari"] ?? "");
$filter_jabatan = trim($_GET["jabatan"] ?? "");

$daftar_jabatan = $conn->query("
    SELECT DISTINCT jabatan
    FROM pengurus_lpk
    WHERE jabatan IS NOT NULL
      AND jabatan <> ''
    ORDER BY jabatan ASC
")->fetchAll(PDO::FETCH_COLUMN);

$sql = "
    SELECT
        p.*,
        (
            SELECT COUNT(*)
            FROM mahasiswa_himalkom_pengurus mhp
            WHERE mhp.id_pengurus = p.id_pengurus
        ) AS jumlah_himalkom,
        (
            SELECT COUNT(*)
            FROM pengurus_orangtua po
            WHERE po.id_pengurus = p.id_pengurus
        ) AS jumlah_orangtua
    FROM pengurus_lpk p
    WHERE 1 = 1
";

$params = [];

if ($cari !== "") {

    $sql .= "
        AND (
            p.id_pengurus ILIKE :id
            OR p.nama ILIKE :nama
            OR p.kontak ILIKE :kontak
            OR p.jabatan ILIKE :cari_jabatan
        )
    ";

    $params[":id"] = "%$cari%";
    $params[":nama"] = "%$cari%";
    $params[":kontak"] = "%$cari%";
    $params[":cari_jabatan"] = "%$cari%";

}

if ($filter_jabatan !== "") {

    $sql .= " AND p.jabatan = :jabatan";
    $params[":jabatan"] = $filter_jabatan;

}

$sql .= " ORDER BY p.id_pengurus ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$data_pengurus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// NOTIFIKASI

$status = $_GET["status"] ?? "";

$notifikasi = [
    "tambah" => ["success", "Data pengurus berhasil ditambahkan."],
    "edit" => ["success", "Data pengurus berhasil diperbarui."],
    "hapus" => ["success", "Data pengurus berhasil dihapus."],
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

    <span>Data Pengurus LPK</span>

</div>

<section class="page-banner">

    <div>

        <div class="welcome-label">
            MANAJEMEN PENGURUS
        </div>

        <h3>Pengurus LPK Tepi Sawah</h3>

        <p>
            Kelola informasi pengurus LPK serta
            hubungan koordinasi dengan mahasiswa
            HIMALKOM dan orang tua peserta.
        </p>

    </div>

    <div class="page-banner-icon">
        <i class="bi bi-person-vcard-fill"></i>
    </div>

</section>

<!-- STATISTIK -->

<div class="summary-grid">

    <div class="summary-card">

        <div class="summary-icon green">
            <i class="bi bi-people-fill"></i>
        </div>

        <div>
            <div class="summary-number">
                <?= (int)$statistik["total_pengurus"] ?>
            </div>

            <div class="summary-label">
                Total Pengurus
            </div>
        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon blue">
            <i class="bi bi-mortarboard-fill"></i>
        </div>

        <div>
            <div class="summary-number">
                <?= (int)$statistik["total_himalkom"] ?>
            </div>

            <div class="summary-label">
                Koordinasi HIMALKOM
            </div>
        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon purple">
            <i class="bi bi-diagram-3-fill"></i>
        </div>

        <div>
            <div class="summary-number">
                <?= (int)$statistik["total_orangtua"] ?>
            </div>

            <div class="summary-label">
                Koordinasi Orang Tua
            </div>
        </div>

    </div>

</div>

<!-- NOTIFIKASI -->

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

<!-- TABEL PENGURUS -->

<section class="content-card">

    <div class="content-card-header">

        <div>
            <h5>Daftar Pengurus LPK</h5>
            <p>Informasi pengurus dan hubungan koordinasi.</p>
        </div>

        <a href="tambah.php"
           class="btn btn-primary-custom">

            <i class="bi bi-plus-lg"></i>
            Tambah Pengurus

        </a>

    </div>

    <div class="content-card-body">

        <form method="GET" class="filter-bar">

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari nama, ID, atau kontak..."
                       value="<?= e($cari) ?>">

            </div>

            <select name="jabatan"
                    class="form-select filter-select">

                <option value="">Semua Jabatan</option>

                <?php foreach ($daftar_jabatan as $jabatan): ?>

                    <option value="<?= e($jabatan) ?>"
                        <?= $filter_jabatan === $jabatan
                            ? "selected" : "" ?>>

                        <?= e($jabatan) ?>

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
                        <th>ID Pengurus</th>
                        <th>Nama Pengurus</th>
                        <th>Kontak</th>
                        <th>Jabatan</th>
                        <th>HIMALKOM</th>
                        <th>Orang Tua</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($data_pengurus)): ?>

                    <tr>
                        <td colspan="8">

                            <div class="empty-state">

                                <i class="bi bi-person-x"></i>

                                <h6>Data tidak ditemukan</h6>

                                <p>Belum ada pengurus yang sesuai.</p>

                            </div>

                        </td>
                    </tr>

                <?php endif; ?>

                <?php $no = 1; ?>

                <?php foreach ($data_pengurus as $row): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>
                            <span class="table-id">
                                <?= e($row["id_pengurus"]) ?>
                            </span>
                        </td>

                        <td>

                            <div class="person-profile">

                                <div class="person-avatar green">
                                    <i class="bi bi-person-fill"></i>
                                </div>

                                <div>

                                    <div class="table-name">
                                        <?= e($row["nama"]) ?>
                                    </div>

                                    <small class="text-muted">
                                        Pengurus LPK
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>

                            <i class="bi bi-telephone text-muted me-1"></i>

                            <?= e($row["kontak"] ?? "-") ?>

                        </td>

                        <td>

                            <span class="position-badge">

                                <?= e($row["jabatan"] ?? "-") ?>

                            </span>

                        </td>

                        <td>

                            <span class="relation-badge blue">

                                <i class="bi bi-mortarboard"></i>

                                <?= (int)$row["jumlah_himalkom"] ?>
                                Relasi

                            </span>

                        </td>

                        <td>

                            <span class="relation-badge purple">

                                <i class="bi bi-people"></i>

                                <?= (int)$row["jumlah_orangtua"] ?>
                                Relasi

                            </span>

                        </td>

                        <td>

                            <div class="action-buttons">

                                <a href="edit.php?id=<?= urlencode($row["id_pengurus"]) ?>"
                                   class="btn-action btn-edit">

                                    <i class="bi bi-pencil-square"></i>
                                    Edit

                                </a>

                                <form method="POST"
                                      action="hapus.php"
                                      class="delete-form"
                                      data-confirm="Yakin menghapus pengurus ini? Seluruh hubungan koordinasinya juga akan terhapus.">

                                    <input type="hidden"
                                           name="id_pengurus"
                                           value="<?= e($row["id_pengurus"]) ?>">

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
        <strong><?= count($data_pengurus) ?></strong>
        dari
        <strong><?= (int)$statistik["total_pengurus"] ?></strong>
        pengurus LPK.

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
