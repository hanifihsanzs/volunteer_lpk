
<?php

require_once __DIR__ . "/../config/database.php";

$page_title = "Penugasan Volunteer";
$page_description = "Kelola pembagian tugas volunteer pada setiap kegiatan.";
$active_menu = "penugasan";

// STATISTIK

$statistik = $conn->query("
    SELECT
        COUNT(*) AS total,
        COUNT(DISTINCT nim) AS total_volunteer,
        COUNT(DISTINCT id_kegiatan) AS total_kegiatan
    FROM volunteer_kegiatan
")->fetch(PDO::FETCH_ASSOC);

// DAFTAR VOLUNTEER

$daftar_volunteer = $conn->query("
    SELECT m.nim, m.nama, v.status_volunteer
    FROM mahasiswa_volunteer v
    INNER JOIN mahasiswa m ON v.nim = m.nim
    ORDER BY m.nama ASC
")->fetchAll(PDO::FETCH_ASSOC);

// DAFTAR KEGIATAN

$daftar_kegiatan = $conn->query("
    SELECT id_kegiatan, materi_aktivitas, tanggal
    FROM kegiatan
    ORDER BY tanggal DESC, waktu DESC
")->fetchAll(PDO::FETCH_ASSOC);

// FILTER

$filter_volunteer = trim($_GET["volunteer"] ?? "");
$filter_kegiatan = trim($_GET["kegiatan"] ?? "");
$cari = trim($_GET["cari"] ?? "");

$sql = "
    SELECT
        vk.nim,
        vk.id_kegiatan,
        m.nama,
        m.angkatan,
        v.status_volunteer,
        k.materi_aktivitas,
        k.tanggal,
        k.waktu,
        k.lokasi
    FROM volunteer_kegiatan vk
    INNER JOIN mahasiswa_volunteer v
        ON vk.nim = v.nim
    INNER JOIN mahasiswa m
        ON v.nim = m.nim
    INNER JOIN kegiatan k
        ON vk.id_kegiatan = k.id_kegiatan
    WHERE 1 = 1
";

$params = [];

if ($filter_volunteer !== "") {

    $sql .= " AND vk.nim = :nim";
    $params[":nim"] = $filter_volunteer;

}

if ($filter_kegiatan !== "") {

    $sql .= " AND vk.id_kegiatan = :kegiatan";
    $params[":kegiatan"] = $filter_kegiatan;

}

if ($cari !== "") {

    $sql .= "
        AND (
            m.nama ILIKE :nama
            OR m.nim ILIKE :cari_nim
            OR k.materi_aktivitas ILIKE :materi
            OR k.lokasi ILIKE :lokasi
        )
    ";

    $params[":nama"] = "%$cari%";
    $params[":cari_nim"] = "%$cari%";
    $params[":materi"] = "%$cari%";
    $params[":lokasi"] = "%$cari%";

}

$sql .= " ORDER BY k.tanggal DESC, k.waktu DESC, m.nama ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$data_penugasan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// NOTIFIKASI

$status = $_GET["status"] ?? "";

$notifikasi = [
    "tambah" => ["success", "Penugasan volunteer berhasil ditambahkan."],
    "edit" => ["success", "Penugasan volunteer berhasil diperbarui."],
    "hapus" => ["success", "Penugasan volunteer berhasil dihapus."],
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

    <span>Penugasan Volunteer</span>

</div>

<section class="page-banner">

    <div>

        <div class="welcome-label">
            MANAJEMEN PENUGASAN
        </div>

        <h3>Penugasan Volunteer LPK</h3>

        <p>
            Atur keterlibatan mahasiswa volunteer
            dalam kegiatan pembelajaran dan
            aktivitas LPK Tepi Sawah.
        </p>

    </div>

    <div class="page-banner-icon">
        <i class="bi bi-list-task"></i>
    </div>

</section>

<!-- STATISTIK -->

<div class="summary-grid">

    <div class="summary-card">

        <div class="summary-icon blue">
            <i class="bi bi-clipboard-data-fill"></i>
        </div>

        <div>
            <div class="summary-number">
                <?= (int)$statistik["total"] ?>
            </div>

            <div class="summary-label">
                Total Penugasan
            </div>
        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon green">
            <i class="bi bi-people-fill"></i>
        </div>

        <div>
            <div class="summary-number">
                <?= (int)$statistik["total_volunteer"] ?>
            </div>

            <div class="summary-label">
                Volunteer Terlibat
            </div>
        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon purple">
            <i class="bi bi-calendar-event-fill"></i>
        </div>

        <div>
            <div class="summary-number">
                <?= (int)$statistik["total_kegiatan"] ?>
            </div>

            <div class="summary-label">
                Kegiatan Terhubung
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
            <h5>Daftar Penugasan Volunteer</h5>
            <p>Hubungan volunteer dengan kegiatan yang diikuti.</p>
        </div>

        <a href="tambah.php"
           class="btn btn-primary-custom">

            <i class="bi bi-plus-lg"></i>
            Tambah Penugasan

        </a>

    </div>

    <div class="content-card-body">

        <form method="GET" class="filter-bar">

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari volunteer atau kegiatan..."
                       value="<?= e($cari) ?>">

            </div>

            <select name="volunteer"
                    class="form-select filter-select">

                <option value="">Semua Volunteer</option>

                <?php foreach ($daftar_volunteer as $v): ?>

                    <option value="<?= e($v["nim"]) ?>"
                        <?= $filter_volunteer === $v["nim"]
                            ? "selected" : "" ?>>

                        <?= e($v["nama"]) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <select name="kegiatan"
                    class="form-select filter-select">

                <option value="">Semua Kegiatan</option>

                <?php foreach ($daftar_kegiatan as $k): ?>

                    <option value="<?= e($k["id_kegiatan"]) ?>"
                        <?= $filter_kegiatan === $k["id_kegiatan"]
                            ? "selected" : "" ?>>

                        <?= e($k["materi_aktivitas"]) ?>
                        (<?= date("d/m/Y", strtotime($k["tanggal"])) ?>)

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
                        <th>Nama Volunteer</th>
                        <th>Status Volunteer</th>
                        <th>Kegiatan</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Lokasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($data_penugasan)): ?>

                    <tr>
                        <td colspan="9">

                            <div class="empty-state">

                                <i class="bi bi-clipboard-x"></i>

                                <h6>Penugasan tidak ditemukan</h6>

                                <p>Belum ada penugasan yang sesuai.</p>

                            </div>

                        </td>
                    </tr>

                <?php endif; ?>

                <?php $no = 1; ?>

                <?php foreach ($data_penugasan as $row): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>
                            <span class="table-id">
                                <?= e($row["nim"]) ?>
                            </span>
                        </td>

                        <td>
                            <span class="table-name">
                                <?= e($row["nama"]) ?>
                            </span>

                            <small class="text-muted d-block">
                                Angkatan <?= e($row["angkatan"] ?? "-") ?>
                            </small>
                        </td>

                        <td>

                            <span class="badge text-bg-<?= 
                                $row["status_volunteer"] === "Aktif"
                                ? "success" : "secondary"
                            ?>">

                                <?= e($row["status_volunteer"]) ?>

                            </span>

                        </td>

                        <td>

                            <?= e($row["materi_aktivitas"]) ?>

                            <small class="text-muted d-block">
                                <?= e($row["id_kegiatan"]) ?>
                            </small>

                        </td>

                        <td>
                            <?= date("d/m/Y", strtotime($row["tanggal"])) ?>
                        </td>

                        <td>
                            <?= substr($row["waktu"], 0, 5) ?> WIB
                        </td>

                        <td>
                            <?= e($row["lokasi"]) ?>
                        </td>

                        <td>

                            <div class="action-buttons">

                                <a href="edit.php?nim=<?= urlencode($row["nim"]) ?>&amp;id_kegiatan=<?= urlencode($row["id_kegiatan"]) ?>"
                                   class="btn-action btn-edit">

                                    <i class="bi bi-pencil-square"></i>
                                    Edit

                                </a>

                                <form method="POST"
                                      action="hapus.php"
                                      class="delete-form"
                                      data-confirm="Yakin ingin menghapus penugasan volunteer ini?">

                                    <input type="hidden"
                                           name="nim"
                                           value="<?= e($row["nim"]) ?>">

                                    <input type="hidden"
                                           name="id_kegiatan"
                                           value="<?= e($row["id_kegiatan"]) ?>">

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
        <strong><?= count($data_penugasan) ?></strong>
        dari
        <strong><?= (int)$statistik["total"] ?></strong>
        penugasan volunteer.

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
