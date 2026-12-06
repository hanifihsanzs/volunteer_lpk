
<?php

require_once __DIR__ . "/../config/database.php";

$page_title = "Data Mahasiswa HIMALKOM";
$page_description = "Kelola anggota kepengurusan HIMALKOM.";
$active_menu = "himalkom";

// STATISTIK

$statistik = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM mahasiswa_himalkom)
            AS total_anggota,
        (
            SELECT COUNT(DISTINCT periode_kepengurusan)
            FROM mahasiswa_himalkom
        ) AS total_periode,
        (
            SELECT COUNT(*)
            FROM mahasiswa_himalkom_pengurus
        ) AS total_koordinasi
")->fetch(PDO::FETCH_ASSOC);

// DAFTAR PERIODE

$daftar_periode = $conn->query("
    SELECT DISTINCT periode_kepengurusan
    FROM mahasiswa_himalkom
    ORDER BY periode_kepengurusan DESC
")->fetchAll(PDO::FETCH_COLUMN);

// DAFTAR JABATAN

$daftar_jabatan = $conn->query("
    SELECT DISTINCT jabatan
    FROM mahasiswa_himalkom
    ORDER BY jabatan ASC
")->fetchAll(PDO::FETCH_COLUMN);

// FILTER

$cari = trim($_GET["cari"] ?? "");
$filter_periode = trim($_GET["periode"] ?? "");
$filter_jabatan = trim($_GET["jabatan"] ?? "");

$sql = "
    SELECT
        m.nim,
        m.nama,
        m.kontak,
        m.angkatan,
        mh.jabatan,
        mh.periode_kepengurusan,
        (
            SELECT COUNT(*)
            FROM mahasiswa_himalkom_pengurus mhp
            WHERE mhp.nim = mh.nim
        ) AS jumlah_koordinasi,
        CASE
            WHEN EXISTS (
                SELECT 1
                FROM mahasiswa_volunteer mv
                WHERE mv.nim = m.nim
            )
            THEN 1
            ELSE 0
        END AS juga_volunteer
    FROM mahasiswa_himalkom mh
    INNER JOIN mahasiswa m
        ON mh.nim = m.nim
    WHERE 1 = 1
";

$params = [];

if ($cari !== "") {

    $sql .= "
        AND (
            m.nim ILIKE :nim
            OR m.nama ILIKE :nama
            OR mh.jabatan ILIKE :cari_jabatan
        )
    ";

    $params[":nim"] = "%$cari%";
    $params[":nama"] = "%$cari%";
    $params[":cari_jabatan"] = "%$cari%";

}

if ($filter_periode !== "") {

    $sql .= " AND mh.periode_kepengurusan = :periode";
    $params[":periode"] = $filter_periode;

}

if ($filter_jabatan !== "") {

    $sql .= " AND mh.jabatan = :jabatan";
    $params[":jabatan"] = $filter_jabatan;

}

$sql .= "
    ORDER BY
        mh.periode_kepengurusan DESC,
        m.nama ASC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$data_himalkom = $stmt->fetchAll(PDO::FETCH_ASSOC);

// NOTIFIKASI

$status = $_GET["status"] ?? "";

$notifikasi = [
    "tambah" => ["success", "Anggota HIMALKOM berhasil ditambahkan."],
    "edit" => ["success", "Data anggota berhasil diperbarui."],
    "hapus" => ["success", "Peran HIMALKOM berhasil dihapus."],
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

    <span>Data Mahasiswa HIMALKOM</span>

</div>

<section class="page-banner">

    <div>

        <div class="welcome-label">
            MANAJEMEN ORGANISASI
        </div>

        <h3>Mahasiswa HIMALKOM</h3>

        <p>
            Kelola identitas anggota, jabatan,
            periode kepengurusan, dan hubungan
            koordinasi dengan LPK Tepi Sawah.
        </p>

    </div>

    <div class="page-banner-icon">
        <i class="bi bi-mortarboard-fill"></i>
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
                <?= (int)$statistik["total_anggota"] ?>
            </div>

            <div class="summary-label">
                Total Anggota
            </div>
        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon blue">
            <i class="bi bi-calendar-range-fill"></i>
        </div>

        <div>
            <div class="summary-number">
                <?= (int)$statistik["total_periode"] ?>
            </div>

            <div class="summary-label">
                Periode Kepengurusan
            </div>
        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon purple">
            <i class="bi bi-diagram-3-fill"></i>
        </div>

        <div>
            <div class="summary-number">
                <?= (int)$statistik["total_koordinasi"] ?>
            </div>

            <div class="summary-label">
                Koordinasi LPK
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
            <h5>Daftar Mahasiswa HIMALKOM</h5>
            <p>Informasi anggota dan kepengurusan organisasi.</p>
        </div>

        <a href="tambah.php"
           class="btn btn-primary-custom">

            <i class="bi bi-plus-lg"></i>
            Tambah Anggota

        </a>

    </div>

    <div class="content-card-body">

        <form method="GET" class="filter-bar">

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari nama atau NIM..."
                       value="<?= e($cari) ?>">

            </div>

            <select name="periode"
                    class="form-select filter-select">

                <option value="">Semua Periode</option>

                <?php foreach ($daftar_periode as $periode): ?>

                    <option value="<?= e($periode) ?>"
                        <?= $filter_periode === $periode
                            ? "selected" : "" ?>>

                        <?= e($periode) ?>

                    </option>

                <?php endforeach; ?>

            </select>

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
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Kontak</th>
                        <th>Angkatan</th>
                        <th>Jabatan</th>
                        <th>Periode</th>
                        <th>Koordinasi LPK</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($data_himalkom)): ?>

                    <tr>
                        <td colspan="9">

                            <div class="empty-state">

                                <i class="bi bi-person-x"></i>

                                <h6>Data tidak ditemukan</h6>

                                <p>Belum ada anggota yang sesuai.</p>

                            </div>

                        </td>
                    </tr>

                <?php endif; ?>

                <?php $no = 1; ?>

                <?php foreach ($data_himalkom as $row): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>

                            <span class="table-id">
                                <?= e($row["nim"]) ?>
                            </span>

                        </td>

                        <td>

                            <div class="person-profile">

                                <div class="person-avatar blue">
                                    <i class="bi bi-mortarboard-fill"></i>
                                </div>

                                <div>

                                    <div class="table-name">
                                        <?= e($row["nama"]) ?>
                                    </div>

                                    <?php if ((int)$row["juga_volunteer"] === 1): ?>

                                        <small class="text-success">
                                            <i class="bi bi-heart-fill"></i>
                                            Juga Volunteer
                                        </small>

                                    <?php else: ?>

                                        <small class="text-muted">
                                            Anggota HIMALKOM
                                        </small>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </td>

                        <td>
                            <?= e($row["kontak"] ?? "-") ?>
                        </td>

                        <td>
                            <?= e($row["angkatan"] ?? "-") ?>
                        </td>

                        <td>

                            <span class="position-badge">
                                <?= e($row["jabatan"]) ?>
                            </span>

                        </td>

                        <td>

                            <span class="period-badge">

                                <i class="bi bi-calendar3"></i>

                                <?= e($row["periode_kepengurusan"]) ?>

                            </span>

                        </td>

                        <td>

                            <span class="relation-badge purple">

                                <i class="bi bi-diagram-3"></i>

                                <?= (int)$row["jumlah_koordinasi"] ?>
                                Relasi

                            </span>

                        </td>

                        <td>

                            <div class="action-buttons">

                                <a href="edit.php?nim=<?= urlencode($row["nim"]) ?>"
                                   class="btn-action btn-edit">

                                    <i class="bi bi-pencil-square"></i>
                                    Edit

                                </a>

                                <form method="POST"
                                      action="hapus.php"
                                      class="delete-form"
                                      data-confirm="Yakin menghapus peran HIMALKOM mahasiswa ini? Hubungan koordinasi LPK akan terhapus, tetapi identitas mahasiswa tetap tersimpan.">

                                    <input type="hidden"
                                           name="nim"
                                           value="<?= e($row["nim"]) ?>">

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
        <strong><?= count($data_himalkom) ?></strong>
        dari
        <strong><?= (int)$statistik["total_anggota"] ?></strong>
        anggota HIMALKOM.

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
