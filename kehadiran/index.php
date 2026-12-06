
<?php

require_once __DIR__ . "/../config/database.php";

$page_title = "Data Kehadiran";
$page_description = "Kelola kehadiran anak pada setiap kegiatan.";
$active_menu = "kehadiran";

// STATISTIK KEHADIRAN

$statistik = $conn->query("
    SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE status_hadir = 'Hadir') AS hadir,
        COUNT(*) FILTER (WHERE status_hadir = 'Izin') AS izin,
        COUNT(*) FILTER (WHERE status_hadir = 'Sakit') AS sakit,
        COUNT(*) FILTER (WHERE status_hadir = 'Alfa') AS alfa
    FROM kehadiran
")->fetch(PDO::FETCH_ASSOC);

// DAFTAR KEGIATAN

$daftar_kegiatan = $conn->query("
    SELECT id_kegiatan, materi_aktivitas, tanggal
    FROM kegiatan
    ORDER BY tanggal DESC, waktu DESC
")->fetchAll(PDO::FETCH_ASSOC);

// FILTER DAN PENCARIAN

$filter_kegiatan = trim($_GET["kegiatan"] ?? "");
$filter_status = trim($_GET["filter_status"] ?? "");
$cari = trim($_GET["cari"] ?? "");

$status_valid = ["Hadir", "Izin", "Sakit", "Alfa"];

$sql = "
    SELECT
        kh.id_kegiatan,
        kh.id_anak,
        kh.status_hadir,
        a.nama AS nama_anak,
        a.jenjang_pendidikan,
        k.materi_aktivitas,
        k.tanggal,
        k.waktu
    FROM kehadiran kh
    INNER JOIN anak a
        ON kh.id_anak = a.id_anak
    INNER JOIN kegiatan k
        ON kh.id_kegiatan = k.id_kegiatan
    WHERE 1 = 1
";

$params = [];

if ($filter_kegiatan !== "") {
    $sql .= " AND kh.id_kegiatan = :kegiatan";
    $params[":kegiatan"] = $filter_kegiatan;
}

if (in_array($filter_status, $status_valid, true)) {
    $sql .= " AND kh.status_hadir = :status";
    $params[":status"] = $filter_status;
}

if ($cari !== "") {

    $sql .= "
        AND (
            a.nama ILIKE :nama
            OR a.id_anak ILIKE :id
            OR k.materi_aktivitas ILIKE :materi
        )
    ";

    $params[":nama"] = "%$cari%";
    $params[":id"] = "%$cari%";
    $params[":materi"] = "%$cari%";
}

$sql .= " ORDER BY k.tanggal DESC, k.waktu DESC, a.nama ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$data_kehadiran = $stmt->fetchAll(PDO::FETCH_ASSOC);

// NOTIFIKASI

$status = $_GET["status"] ?? "";

$notifikasi = [
    "tambah" => ["success", "Data kehadiran berhasil ditambahkan."],
    "edit" => ["success", "Data kehadiran berhasil diperbarui."],
    "hapus" => ["success", "Data kehadiran berhasil dihapus."],
    "gagal" => ["danger", "Operasi gagal dilakukan."]
];

$warna_status = [
    "Hadir" => "success",
    "Izin" => "primary",
    "Sakit" => "warning",
    "Alfa" => "danger"
];

require __DIR__ . "/../includes/header.php";

?>

<div class="page-breadcrumb">
    <a href="<?= $base_url ?>/index.php">
        <i class="bi bi-house-door"></i>
        Dashboard
    </a>
    <i class="bi bi-chevron-right"></i>
    <span>Data Kehadiran</span>
</div>

<section class="page-banner">

    <div>
        <div class="welcome-label">
            MONITORING KEHADIRAN
        </div>

        <h3>Kehadiran Peserta Kegiatan</h3>

        <p>
            Pantau dan kelola kehadiran anak
            dalam setiap kegiatan Volunteer
            HIMALKOM - LPK Tepi Sawah.
        </p>
    </div>

    <div class="page-banner-icon">
        <i class="bi bi-clipboard-check-fill"></i>
    </div>

</section>

<!-- STATISTIK -->

<div class="attendance-grid">

    <?php

    $cards = [
        ["hadir", "Hadir", "green", "check-circle-fill"],
        ["izin", "Izin", "blue", "envelope-fill"],
        ["sakit", "Sakit", "orange", "heart-pulse-fill"],
        ["alfa", "Alfa", "red", "x-circle-fill"]
    ];

    ?>

    <?php foreach ($cards as $card): ?>

        <div class="summary-card">

            <div class="summary-icon <?= e($card[2]) ?>">
                <i class="bi bi-<?= e($card[3]) ?>"></i>
            </div>

            <div>
                <div class="summary-number">
                    <?= (int)$statistik[$card[0]] ?>
                </div>

                <div class="summary-label">
                    <?= e($card[1]) ?>
                </div>
            </div>

        </div>

    <?php endforeach; ?>

</div>

<!-- PERSENTASE KEHADIRAN -->

<?php

$persentase = (int)$statistik["total"] > 0
    ? round(
        $statistik["hadir"] / $statistik["total"] * 100,
        1
    )
    : 0;

?>

<section class="content-card mb-4">

    <div class="content-card-body">

        <div class="d-flex justify-content-between mb-3">

            <div>
                <h6 class="fw-bold mb-1">
                    Persentase Kehadiran
                </h6>

                <small class="text-muted">
                    Berdasarkan seluruh catatan kehadiran
                </small>
            </div>

            <h4 class="text-success fw-bold">
                <?= $persentase ?>%
            </h4>

        </div>

        <div class="progress" style="height: 12px;">

            <div class="progress-bar bg-success"
                 role="progressbar"
                 aria-label="Persentase kehadiran"
                 aria-valuenow="<?= $persentase ?>"
                 aria-valuemin="0"
                 aria-valuemax="100"
                 style="width: <?= $persentase ?>%">
            </div>

        </div>

        <small class="text-muted d-block mt-2">
            <?= (int)$statistik["hadir"] ?> hadir dari
            <?= (int)$statistik["total"] ?> catatan.
        </small>

    </div>

</section>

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

<!-- TABEL KEHADIRAN -->

<section class="content-card">

    <div class="content-card-header">

        <div>
            <h5>Daftar Kehadiran</h5>
            <p>Catatan kehadiran peserta setiap kegiatan.</p>
        </div>

        <a href="tambah.php"
           class="btn btn-primary-custom">

            <i class="bi bi-plus-lg"></i>
            Tambah Kehadiran

        </a>

    </div>

    <div class="content-card-body">

        <form method="GET" class="filter-bar">

            <div class="search-box">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari anak atau kegiatan..."
                       value="<?= e($cari) ?>">

            </div>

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

            <select name="filter_status"
                    class="form-select filter-select">

                <option value="">Semua Status</option>

                <?php foreach ($status_valid as $s): ?>

                    <option value="<?= e($s) ?>"
                        <?= $filter_status === $s
                            ? "selected" : "" ?>>

                        <?= e($s) ?>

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
                        <th>ID Anak</th>
                        <th>Nama Anak</th>
                        <th>Jenjang</th>
                        <th>Kegiatan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($data_kehadiran)): ?>

                    <tr>
                        <td colspan="8">

                            <div class="empty-state">

                                <i class="bi bi-clipboard-x"></i>

                                <h6>Data tidak ditemukan</h6>

                                <p>Belum ada catatan kehadiran yang sesuai.</p>

                            </div>

                        </td>
                    </tr>

                <?php endif; ?>

                <?php $no = 1; ?>

                <?php foreach ($data_kehadiran as $row): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>
                            <span class="table-id">
                                <?= e($row["id_anak"]) ?>
                            </span>
                        </td>

                        <td>
                            <span class="table-name">
                                <?= e($row["nama_anak"]) ?>
                            </span>
                        </td>

                        <td>
                            <?= e($row["jenjang_pendidikan"] ?? "-") ?>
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

                            <span class="badge text-bg-<?= e(
                                $warna_status[$row["status_hadir"]] ?? "secondary"
                            ) ?>">

                                <?= e($row["status_hadir"]) ?>

                            </span>

                        </td>

                        <td>

                            <div class="action-buttons">

                                <a href="edit.php?id_kegiatan=<?= urlencode($row["id_kegiatan"]) ?>&amp;id_anak=<?= urlencode($row["id_anak"]) ?>"
                                   class="btn-action btn-edit">

                                    <i class="bi bi-pencil-square"></i>
                                    Edit

                                </a>

                                <form method="POST"
                                      action="hapus.php"
                                      class="delete-form"
                                      data-confirm="Yakin ingin menghapus catatan kehadiran ini?">

                                    <input type="hidden"
                                           name="id_kegiatan"
                                           value="<?= e($row["id_kegiatan"]) ?>">

                                    <input type="hidden"
                                           name="id_anak"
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

                </tbody>

            </table>

        </div>

    </div>

    <div class="content-card-footer">

        Menampilkan
        <strong><?= count($data_kehadiran) ?></strong>
        dari
        <strong><?= (int)$statistik["total"] ?></strong>
        catatan kehadiran.

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
