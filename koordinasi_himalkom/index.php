
<?php

require_once __DIR__ . "/../config/database.php";

$page_title = "Koordinasi HIMALKOM";
$page_description = "Kelola koordinasi mahasiswa HIMALKOM dengan pengurus LPK.";
$active_menu = "koordinasi_himalkom";

// STATISTIK

$statistik = $conn->query("
    SELECT
        COUNT(*) AS total_koordinasi,
        COUNT(DISTINCT nim) AS total_mahasiswa,
        COUNT(DISTINCT id_pengurus) AS total_pengurus
    FROM mahasiswa_himalkom_pengurus
")->fetch(PDO::FETCH_ASSOC);

// DATA FILTER

$daftar_pengurus = $conn->query("
    SELECT id_pengurus, nama
    FROM pengurus_lpk
    ORDER BY nama ASC
")->fetchAll(PDO::FETCH_ASSOC);

$daftar_mahasiswa = $conn->query("
    SELECT m.nim, m.nama
    FROM mahasiswa m
    INNER JOIN mahasiswa_himalkom mh
        ON m.nim = mh.nim
    ORDER BY m.nama ASC
")->fetchAll(PDO::FETCH_ASSOC);

// PENCARIAN DAN FILTER

$cari = trim($_GET["cari"] ?? "");
$filter_pengurus = trim($_GET["pengurus"] ?? "");
$filter_mahasiswa = trim($_GET["mahasiswa"] ?? "");

$sql = "
    SELECT
        mhp.id_pengurus,
        mhp.nim,
        m.nama AS nama_mahasiswa,
        mh.jabatan AS jabatan_himalkom,
        mh.periode_kepengurusan,
        p.nama AS nama_pengurus,
        p.jabatan AS jabatan_pengurus
    FROM mahasiswa_himalkom_pengurus mhp
    INNER JOIN mahasiswa_himalkom mh
        ON mhp.nim = mh.nim
    INNER JOIN mahasiswa m
        ON mh.nim = m.nim
    INNER JOIN pengurus_lpk p
        ON mhp.id_pengurus = p.id_pengurus
    WHERE 1 = 1
";

$params = [];

if ($cari !== "") {

    $sql .= "
        AND (
            m.nama ILIKE :nama_mahasiswa
            OR m.nim ILIKE :nim
            OR p.nama ILIKE :nama_pengurus
            OR p.id_pengurus ILIKE :id_pengurus
        )
    ";

    $params[":nama_mahasiswa"] = "%$cari%";
    $params[":nim"] = "%$cari%";
    $params[":nama_pengurus"] = "%$cari%";
    $params[":id_pengurus"] = "%$cari%";

}

if ($filter_pengurus !== "") {

    $sql .= " AND mhp.id_pengurus = :pengurus";
    $params[":pengurus"] = $filter_pengurus;

}

if ($filter_mahasiswa !== "") {

    $sql .= " AND mhp.nim = :mahasiswa";
    $params[":mahasiswa"] = $filter_mahasiswa;

}

$sql .= " ORDER BY m.nama ASC, p.nama ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$data_koordinasi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// NOTIFIKASI

$status = $_GET["status"] ?? "";

$notifikasi = [
    "tambah" => ["success", "Koordinasi berhasil ditambahkan."],
    "edit" => ["success", "Koordinasi berhasil diperbarui."],
    "hapus" => ["success", "Koordinasi berhasil dihapus."],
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

    <span>Koordinasi HIMALKOM</span>

</div>

<section class="page-banner">

    <div>

        <div class="welcome-label">
            MANAJEMEN KOORDINASI
        </div>

        <h3>Koordinasi HIMALKOM & LPK</h3>

        <p>
            Kelola hubungan koordinasi antara
            mahasiswa HIMALKOM dan pengurus
            LPK Tepi Sawah.
        </p>

    </div>

    <div class="page-banner-icon">
        <i class="bi bi-diagram-3-fill"></i>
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
            <i class="bi bi-mortarboard-fill"></i>
        </div>

        <div>

            <div class="summary-number">
                <?= (int)$statistik["total_mahasiswa"] ?>
            </div>

            <div class="summary-label">
                Mahasiswa Terlibat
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

<section class="content-card">

    <div class="content-card-header">

        <div>

            <h5>Daftar Koordinasi HIMALKOM</h5>

            <p>
                Hubungan mahasiswa HIMALKOM
                dengan pengurus LPK.
            </p>

        </div>

        <a href="tambah.php"
           class="btn btn-primary-custom">

            <i class="bi bi-plus-lg"></i>
            Tambah Koordinasi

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
                       placeholder="Cari mahasiswa atau pengurus..."
                       value="<?= e($cari) ?>">

            </div>

            <select name="mahasiswa"
                    class="form-select filter-select">

                <option value="">Semua Mahasiswa</option>

                <?php foreach ($daftar_mahasiswa as $m): ?>

                    <option value="<?= e($m["nim"]) ?>"
                        <?= $filter_mahasiswa === $m["nim"]
                            ? "selected" : "" ?>>

                        <?= e($m["nama"]) ?>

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

        <!-- TABEL -->

        <div class="table-responsive">

            <table class="table modern-table">

                <thead>

                    <tr>
                        <th>No</th>
                        <th>Mahasiswa HIMALKOM</th>
                        <th>Jabatan HIMALKOM</th>
                        <th>Periode</th>
                        <th>Pengurus LPK</th>
                        <th>Jabatan LPK</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (empty($data_koordinasi)): ?>

                    <tr>

                        <td colspan="7">

                            <div class="empty-state">

                                <i class="bi bi-diagram-3"></i>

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
                                    <i class="bi bi-mortarboard-fill"></i>
                                </div>

                                <div>

                                    <div class="table-name">
                                        <?= e($row["nama_mahasiswa"]) ?>
                                    </div>

                                    <small class="text-muted">
                                        <?= e($row["nim"]) ?>
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>

                            <span class="position-badge">

                                <?= e($row["jabatan_himalkom"]) ?>

                            </span>

                        </td>

                        <td>

                            <span class="period-badge">

                                <i class="bi bi-calendar3"></i>

                                <?= e($row["periode_kepengurusan"]) ?>

                            </span>

                        </td>

                        <td>

                            <div class="person-profile">

                                <div class="person-avatar green">
                                    <i class="bi bi-person-fill"></i>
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

                            <?= e($row["jabatan_pengurus"] ?? "-") ?>

                        </td>

                        <td>

                            <div class="action-buttons">

                                <a href="edit.php?id_pengurus=<?= urlencode($row["id_pengurus"]) ?>&amp;nim=<?= urlencode($row["nim"]) ?>"
                                   class="btn-action btn-edit">

                                    <i class="bi bi-pencil-square"></i>
                                    Edit

                                </a>

                                <form method="POST"
                                      action="hapus.php"
                                      class="delete-form"
                                      data-confirm="Yakin menghapus hubungan koordinasi ini?">

                                    <input type="hidden"
                                           name="id_pengurus"
                                           value="<?= e($row["id_pengurus"]) ?>">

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
        <strong><?= count($data_koordinasi) ?></strong>
        dari
        <strong><?= (int)$statistik["total_koordinasi"] ?></strong>
        hubungan koordinasi.

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
