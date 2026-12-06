
<?php

require_once __DIR__ . "/../config/database.php";

date_default_timezone_set("Asia/Jakarta");

$page_title = "Data Kegiatan";
$page_description = "Kelola jadwal dan aktivitas Volunteer LPK.";
$active_menu = "kegiatan";

$sekarang = date("Y-m-d H:i:s");

// ==========================================
// STATISTIK KEGIATAN
// ==========================================

$stmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,

        COUNT(*) FILTER (
            WHERE tanggal + waktu >= CAST(:now1 AS timestamp)
        ) AS mendatang,

        COUNT(*) FILTER (
            WHERE tanggal + waktu < CAST(:now2 AS timestamp)
        ) AS lewat

     FROM kegiatan"
);

$stmt->execute([
    ":now1" => $sekarang,
    ":now2" => $sekarang
]);

$statistik = $stmt->fetch(PDO::FETCH_ASSOC);

// ==========================================
// PENCARIAN DAN FILTER
// ==========================================

$cari = isset($_GET["cari"]) && is_string($_GET["cari"])
    ? trim($_GET["cari"]) : "";

$filter = isset($_GET["filter"]) && is_string($_GET["filter"])
    ? $_GET["filter"] : "";

if (!in_array(
    $filter,
    ["", "mendatang", "lewat"],
    true
)) {

    $filter = "";

}

$sql = "
    SELECT
        k.*,

        (SELECT COUNT(*)
         FROM volunteer_kegiatan v
         WHERE v.id_kegiatan = k.id_kegiatan
        ) AS jumlah_volunteer,

        (SELECT COUNT(*)
         FROM kehadiran kh
         WHERE kh.id_kegiatan = k.id_kegiatan
        ) AS jumlah_kehadiran,

        (SELECT COUNT(*)
         FROM kehadiran kh
         WHERE kh.id_kegiatan = k.id_kegiatan
         AND kh.status_hadir = 'Hadir'
        ) AS jumlah_hadir

    FROM kegiatan k
    WHERE 1 = 1
";

$params = [];

if ($cari !== "") {

    $sql .= "
        AND (
            k.id_kegiatan ILIKE :id
            OR k.materi_aktivitas ILIKE :materi
            OR k.lokasi ILIKE :lokasi
        )
    ";

    $params[":id"] = "%$cari%";
    $params[":materi"] = "%$cari%";
    $params[":lokasi"] = "%$cari%";

}

if ($filter === "mendatang") {

    $sql .= "
        AND k.tanggal + k.waktu
        >= CAST(:sekarang AS timestamp)
    ";

    $params[":sekarang"] = $sekarang;

} elseif ($filter === "lewat") {

    $sql .= "
        AND k.tanggal + k.waktu
        < CAST(:sekarang AS timestamp)
    ";

    $params[":sekarang"] = $sekarang;

}

$sql .= " ORDER BY k.tanggal DESC, k.waktu DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$data_kegiatan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// NOTIFIKASI
// ==========================================

$status = isset($_GET["status"]) &&
          is_string($_GET["status"])
    ? $_GET["status"] : "";

$notifikasi = [

    "tambah" => [
        "success",
        "Data kegiatan berhasil ditambahkan."
    ],

    "edit" => [
        "success",
        "Data kegiatan berhasil diperbarui."
    ],

    "hapus" => [
        "success",
        "Data kegiatan berhasil dihapus."
    ],

    "gagal" => [
        "danger",
        "Operasi gagal dilakukan."
    ]

];

require __DIR__ . "/../includes/header.php";

?>

<div class="page-breadcrumb">

    <a href="<?= $base_url ?>/index.php">

        <i class="bi bi-house-door"></i>
        Dashboard

    </a>

    <i class="bi bi-chevron-right"></i>

    <span>Data Kegiatan</span>

</div>

<!-- BANNER -->

<section class="page-banner">

    <div>

        <div class="welcome-label">
            MANAJEMEN KEGIATAN
        </div>

        <h3>Kegiatan LPK Tepi Sawah</h3>

        <p>
            Kelola jadwal, materi pembelajaran,
            lokasi, dan aktivitas volunteer
            dalam satu sistem.
        </p>

    </div>

    <div class="page-banner-icon">

        <i class="bi bi-calendar-event-fill"></i>

    </div>

</section>

<!-- STATISTIK -->

<div class="summary-grid">

    <div class="summary-card">

        <div class="summary-icon blue">

            <i class="bi bi-calendar-event"></i>

        </div>

        <div>

            <div class="summary-number">

                <?= (int)$statistik["total"] ?>

            </div>

            <div class="summary-label">
                Total Kegiatan
            </div>

        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon orange">

            <i class="bi bi-clock-history"></i>

        </div>

        <div>

            <div class="summary-number">

                <?= (int)$statistik["mendatang"] ?>

            </div>

            <div class="summary-label">
                Kegiatan Mendatang
            </div>

        </div>

    </div>

    <div class="summary-card">

        <div class="summary-icon green">

            <i class="bi bi-calendar-check"></i>

        </div>

        <div>

            <div class="summary-number">

                <?= (int)$statistik["lewat"] ?>

            </div>

            <div class="summary-label">
                Jadwal Sudah Lewat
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

<!-- DAFTAR KEGIATAN -->

<section class="content-card">

    <div class="content-card-header">

        <div>

            <h5>Daftar Kegiatan</h5>

            <p>
                Jadwal kegiatan volunteer
                HIMALKOM - LPK Tepi Sawah.
            </p>

        </div>

        <a href="tambah.php"
           class="btn btn-primary-custom">

            <i class="bi bi-plus-lg"></i>
            Tambah Kegiatan

        </a>

    </div>

    <div class="content-card-body">

        <form method="GET" class="filter-bar">

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari materi atau lokasi..."
                       value="<?= e($cari) ?>">

            </div>

            <select name="filter"
                    class="form-select filter-select">

                <option value="">
                    Semua Kegiatan
                </option>

                <option value="mendatang"
                    <?= $filter === "mendatang"
                        ? "selected" : "" ?>>

                    Mendatang

                </option>

                <option value="lewat"
                    <?= $filter === "lewat"
                        ? "selected" : "" ?>>

                    Sudah Lewat

                </option>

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
                        <th>ID Kegiatan</th>
                        <th>Materi / Aktivitas</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Lokasi</th>
                        <th>Volunteer</th>
                        <th>Kehadiran</th>
                        <th>Status Jadwal</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (empty($data_kegiatan)): ?>

                    <tr>

                        <td colspan="10">

                            <div class="empty-state">

                                <i class="bi bi-calendar-x"></i>

                                <h6>Kegiatan tidak ditemukan</h6>

                                <p>
                                    Belum ada kegiatan yang sesuai.
                                </p>

                            </div>

                        </td>

                    </tr>

                <?php else: ?>

                    <?php $no = 1; ?>

                    <?php foreach ($data_kegiatan as $row): ?>

                        <?php

                        $jadwal = strtotime(
                            $row["tanggal"] . " " . $row["waktu"]
                        );

                        $mendatang =
                            $jadwal >= strtotime($sekarang);

                        ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>

                                <span class="table-id">

                                    <?= e($row["id_kegiatan"]) ?>

                                </span>

                            </td>

                            <td>

                                <span class="table-name">

                                    <?= e($row["materi_aktivitas"]) ?>

                                </span>

                            </td>

                            <td>

                                <i class="bi bi-calendar3 me-1"></i>

                                <?= date(
                                    "d/m/Y",
                                    strtotime($row["tanggal"])
                                ) ?>

                            </td>

                            <td>

                                <?= date(
                                    "H:i",
                                    strtotime($row["waktu"])
                                ) ?> WIB

                            </td>

                            <td>

                                <i class="bi bi-geo-alt me-1"></i>

                                <?= e($row["lokasi"]) ?>

                            </td>

                            <td>

                                <span class="badge text-bg-primary">

                                    <?= (int)$row["jumlah_volunteer"] ?>
                                    Orang

                                </span>

                            </td>

                            <td>

                                <span class="badge text-bg-success">

                                    <?= (int)$row["jumlah_hadir"] ?>

                                    /

                                    <?= (int)$row["jumlah_kehadiran"] ?>

                                    Hadir

                                </span>

                            </td>

                            <td>

                                <?php if ($mendatang): ?>

                                    <span class="badge text-bg-warning">

                                        <i class="bi bi-clock"></i>
                                        Mendatang

                                    </span>

                                <?php else: ?>

                                    <span class="badge text-bg-secondary">

                                        Sudah Lewat

                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <div class="action-buttons">

                                    <a href="edit.php?id=<?= urlencode($row["id_kegiatan"]) ?>"
                                       class="btn-action btn-edit">

                                        <i class="bi bi-pencil-square"></i>
                                        Edit

                                    </a>

                                    <form method="POST"
                                          action="hapus.php"
                                          class="delete-form"
                                          data-confirm="Yakin ingin menghapus kegiatan ini? Seluruh data kehadiran dan penugasan volunteer terkait akan ikut terhapus.">

                                        <input type="hidden"
                                               name="id"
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

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <div class="content-card-footer">

        <i class="bi bi-info-circle me-1"></i>

        Menampilkan

        <strong><?= count($data_kegiatan) ?></strong>

        dari

        <strong><?= (int)$statistik["total"] ?></strong>

        kegiatan.

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
