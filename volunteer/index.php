<?php
require_once __DIR__ . "/../config/database.php";
// ==========================================
// KONFIGURASI HALAMAN
// ==========================================
$page_title = "Data Volunteer";
$page_description =
    "Kelola data mahasiswa volunteer LPK Tepi Sawah.";
$active_menu = "volunteer";
// ==========================================
// STATISTIK VOLUNTEER
// ==========================================
$stmt = $conn->query(
    "SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (
            WHERE status_volunteer = 'Aktif'
        ) AS aktif,
        COUNT(*) FILTER (
            WHERE status_volunteer = 'Nonaktif'
        ) AS nonaktif
     FROM mahasiswa_volunteer"
);
$statistik = $stmt->fetch(PDO::FETCH_ASSOC);
// ==========================================
// PENCARIAN DAN FILTER
// ==========================================
$cari = isset($_GET['cari']) && is_string($_GET['cari'])
    ? trim($_GET['cari'])
    : '';
$filter_status =
    isset($_GET['filter_status']) &&
    is_string($_GET['filter_status'])
        ? $_GET['filter_status']
        : '';
if (!in_array(
    $filter_status,
    ['', 'Aktif', 'Nonaktif'],
    true
)) {
    $filter_status = '';
}
// ==========================================
// QUERY DATA VOLUNTEER
// ==========================================
$sql = "
    SELECT
        v.id_volunteer,
        m.nim,
        m.nama,
        m.kontak,
        m.angkatan,
        v.tanggal_daftar,
        v.status_volunteer
    FROM mahasiswa m
    INNER JOIN mahasiswa_volunteer v
        ON m.nim = v.nim
    WHERE 1 = 1
";
$params = [];
// Pencarian ID, nama, NIM, dan kontak
if ($cari !== '') {
    $sql .= "
        AND (
            v.id_volunteer ILIKE :cari_id OR m.nim ILIKE :cari_nim
            OR m.nama ILIKE :cari_nama
            OR m.kontak ILIKE :cari_kontak
        )
    ";
    $params[':cari_id'] = "%$cari%";
    $params[':cari_nim'] = "%$cari%";
    $params[':cari_nama'] = "%$cari%";
    $params[':cari_kontak'] = "%$cari%";
}
// Filter status volunteer
if ($filter_status !== '') {
    $sql .= "
        AND v.status_volunteer = :status
    ";
    $params[':status'] = $filter_status;
}
$sql .= " ORDER BY m.nim ASC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_volunteer = $stmt->fetchAll(PDO::FETCH_ASSOC);
// ==========================================
// NOTIFIKASI CRUD
// ==========================================
$status = isset($_GET['status']) &&
          is_string($_GET['status'])
    ? $_GET['status']
    : '';
$notifikasi = [
    'tambah' => [
        'success',
        'Data volunteer berhasil ditambahkan.'
    ],
    'edit' => [
        'success',
        'Data volunteer berhasil diperbarui.'
    ],
    'hapus' => [
        'success',
        'Data volunteer berhasil dihapus.'
    ],
    'gagal' => [
        'danger',
        'Operasi gagal dilakukan.'
    ]
];
// ==========================================
// Tampilkan ID hasil INSERT setelah pengalihan.
$idBaru = $_GET['baru'] ?? '';
if ($status === 'tambah' && is_string($idBaru)
    && preg_match('/^V[0-9]{3,9}$/D', $idBaru)) {
    $notifikasi['tambah'][1] = "Volunteer berhasil ditambahkan dengan ID $idBaru.";
}
// HEADER DAN SIDEBAR
// ==========================================
require __DIR__ . "/../includes/header.php";
?>
<!-- ===================================== -->
<!-- BREADCRUMB -->
<!-- ===================================== -->
<div class="page-breadcrumb">
    <a href="<?= $base_url ?>/index.php">
        <i class="bi bi-house-door"></i>
        Dashboard
    </a>
    <i class="bi bi-chevron-right"></i>
    <span>Data Volunteer</span>
</div>
<!-- ===================================== -->
<!-- BANNER -->
<!-- ===================================== -->
<section class="page-banner">
    <div>
        <div class="welcome-label">
            PENGELOLAAN DATA
        </div>
        <h3>Data Volunteer HIMALKOM</h3>
        <p>
            Kelola informasi mahasiswa volunteer,
            status keaktifan, dan tanggal pendaftaran
            dalam kegiatan LPK Tepi Sawah.
        </p>
    </div>
    <div class="page-banner-icon">
        <i class="bi bi-person-heart"></i>
    </div>
</section>
<!-- ===================================== -->
<!-- STATISTIK -->
<!-- ===================================== -->
<div class="summary-grid">
    <!-- Total Volunteer -->
    <div class="summary-card">
        <div class="summary-icon blue">
            <i class="bi bi-people-fill"></i>
        </div>
        <div>
            <div class="summary-number">
                <?= (int)$statistik['total'] ?>
            </div>
            <div class="summary-label">
                Total Volunteer
            </div>
        </div>
    </div>
    <!-- Volunteer Aktif -->
    <div class="summary-card">
        <div class="summary-icon green">
            <i class="bi bi-person-check-fill"></i>
        </div>
        <div>
            <div class="summary-number">
                <?= (int)$statistik['aktif'] ?>
            </div>
            <div class="summary-label">
                Volunteer Aktif
            </div>
        </div>
    </div>
    <!-- Volunteer Nonaktif -->
    <div class="summary-card">
        <div class="summary-icon red">
            <i class="bi bi-person-dash-fill"></i>
        </div>
        <div>
            <div class="summary-number">
                <?= (int)$statistik['nonaktif'] ?>
            </div>
            <div class="summary-label">
                Volunteer Nonaktif
            </div>
        </div>
    </div>
</div>
<!-- ===================================== -->
<!-- NOTIFIKASI -->
<!-- ===================================== -->
<?php if (isset($notifikasi[$status])): ?>
    <div class="alert
                alert-<?= e($notifikasi[$status][0]) ?>
                alert-dismissible
                fade show
                auto-dismiss"
         role="alert">
        <i class="bi <?= $notifikasi[$status][0] === 'success'
            ? 'bi-check-circle-fill'
            : 'bi-exclamation-circle-fill' ?> me-2"></i>
        <?= e($notifikasi[$status][1]) ?>
        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Tutup">
        </button>
    </div>
<?php endif; ?>
<!-- ===================================== -->
<!-- DAFTAR VOLUNTEER -->
<!-- ===================================== -->
<section class="content-card">
    <div class="content-card-header">
        <div>
            <h5>Daftar Volunteer</h5>
            <p>
                Informasi seluruh mahasiswa volunteer
                yang terdaftar.
            </p>
        </div>
        <a href="tambah.php"
           class="btn btn-primary-custom">
            <i class="bi bi-plus-lg"></i>
            Tambah Volunteer
        </a>
    </div>
    <div class="content-card-body">
        <!-- Pencarian dan Filter -->
        <form method="GET"
              class="filter-bar">
            <div class="search-box">
                <i class="bi bi-search"></i>
                <input type="text"
                       name="cari"
                       class="form-control"
                       aria-label="Cari volunteer"
                       placeholder="Cari ID, nama, NIM, atau kontak"
                       value="<?= e($cari) ?>">
            </div>
            <select name="filter_status"
                    class="form-select filter-select"
                    aria-label="Filter status volunteer">
                <option value="">
                    Semua Status
                </option>
                <option value="Aktif"
                    <?= $filter_status === 'Aktif'
                        ? 'selected' : '' ?>>
                    Aktif
                </option>
                <option value="Nonaktif"
                    <?= $filter_status === 'Nonaktif'
                        ? 'selected' : '' ?>>
                    Nonaktif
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
        <!-- Tabel Volunteer -->
        <div class="table-responsive">
            <table class="table modern-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Volunteer</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Kontak</th>
                        <th>Angkatan</th>
                        <th>Tanggal Daftar</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($data_volunteer)): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h6>Data tidak ditemukan</h6>
                                <p>
                                    Belum ada data volunteer
                                    yang sesuai.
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
                    <?php foreach ($data_volunteer as $row): ?>
                        <tr>
                            <!-- Nomor -->
                            <td>
                                <?= $no++ ?>
                            </td>
                            <td><span class="table-id"><?= e($row['id_volunteer']) ?></span></td>
                            <!-- NIM -->
                            <td>
                                <span class="table-id">
                                    <?= e($row['nim']) ?>
                                </span>
                            </td>
                            <!-- Nama -->
                            <td>
                                <span class="table-name">
                                    <?= e($row['nama']) ?>
                                </span>
                            </td>
                            <!-- Kontak -->
                            <td>
                                <?= e($row['kontak'] ?: '-') ?>
                            </td>
                            <!-- Angkatan -->
                            <td>
                                <?= e($row['angkatan'] ?? '-') ?>
                            </td>
                            <!-- Tanggal Daftar -->
                            <td>
                                <?= date(
                                    'd/m/Y',
                                    strtotime($row['tanggal_daftar'])
                                ) ?>
                            </td>
                            <!-- Status -->
                            <td>
                                <span class="status-badge
                                    <?= $row['status_volunteer'] === 'Aktif'
                                        ? 'status-active'
                                        : 'status-inactive' ?>">
                                    <?= e($row['status_volunteer']) ?>
                                </span>
                            </td>
                            <!-- Aksi -->
                            <td>
                                <div class="action-buttons">
                                    <a href="edit.php?nim=<?= urlencode($row['nim']) ?>"
                                       class="btn-action btn-edit">
                                        <i class="bi bi-pencil-square"></i>
                                        Edit
                                    </a>
                                    <form action="hapus.php"
                                          method="POST"
                                          class="delete-form"
                                          data-confirm="Yakin ingin menghapus volunteer ini? Seluruh penugasan volunteer terkait juga akan terhapus.">
                                        <input type="hidden"
                                               name="nim"
                                               value="<?= e($row['nim']) ?>">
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
    <!-- Jumlah Data -->
    <div class="content-card-footer">
        <i class="bi bi-info-circle me-1"></i>
        Menampilkan
        <strong><?= count($data_volunteer) ?></strong>
        dari
        <strong><?= (int)$statistik['total'] ?></strong>
        data volunteer.
    </div>
</section>
<?php
require __DIR__ . "/../includes/footer.php";
?>
