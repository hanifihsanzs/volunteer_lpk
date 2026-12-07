
<?php
ob_start();
require_once __DIR__ . "/../config/database.php";

$id_kegiatan = $_GET['id_kegiatan'] ?? '';
$id_anak = $_GET['id_anak'] ?? '';

$error = "";

if ($id_kegiatan === '' || $id_anak === '') {

    header("Location: index.php");
    exit;

}

// Mengambil data kehadiran
$sql = "SELECT kh.id_kegiatan,
               kh.id_anak,
               kh.status_hadir,
               a.nama AS nama_anak,
               k.materi_aktivitas,
               k.tanggal
        FROM kehadiran kh
        INNER JOIN anak a
            ON kh.id_anak = a.id_anak
        INNER JOIN kegiatan k
            ON kh.id_kegiatan = k.id_kegiatan
        WHERE kh.id_kegiatan = :id_kegiatan
        AND kh.id_anak = :id_anak";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ':id_kegiatan' => $id_kegiatan,
    ':id_anak' => $id_anak
]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {

    die("Data kehadiran tidak ditemukan.");

}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data['status_hadir'] = $_POST['status_hadir'] ?? '';

    if (!in_array(
        $data['status_hadir'],
        ['Hadir', 'Izin', 'Sakit', 'Alfa'],
        true
    )) {

        $error = "Status kehadiran tidak valid.";

    } else {

        try {

            $sql = "UPDATE kehadiran
                    SET status_hadir = :status_hadir
                    WHERE id_kegiatan = :id_kegiatan
                    AND id_anak = :id_anak";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':status_hadir' => $data['status_hadir'],
                ':id_kegiatan' => $id_kegiatan,
                ':id_anak' => $id_anak
            ]);

            if ($stmt->rowCount() === 0) {
             if (!headers_sent()) {
              header("Location: index.php?status=gagal");
             } else {
                echo '<script>
                    window.location.replace("index.php?status=gagal");
                </script>';
             }
             exit;
}

            if (!headers_sent()) {
             header("Location: index.php?status=edit");
             } else {
              echo '<script>
                 window.location.replace("index.php?status=edit");
              </script>';
            }
            exit;

        } catch (PDOException $e) {

            $error = "Gagal mengubah data kehadiran.";

        }

    }

}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Kehadiran</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Data Kehadiran</h3>
        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label">ID Kegiatan</label>

                <input type="text"
                       class="form-control"
                       value="<?= htmlspecialchars($data['id_kegiatan']) ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">Materi / Aktivitas</label>

                <input type="text"
                       class="form-control"
                       value="<?= htmlspecialchars($data['materi_aktivitas']) ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">Tanggal Kegiatan</label>

                <input type="text"
                       class="form-control"
                       value="<?= date('d-m-Y', strtotime($data['tanggal'])) ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">ID Anak</label>

                <input type="text"
                       class="form-control"
                       value="<?= htmlspecialchars($data['id_anak']) ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">Nama Anak</label>

                <input type="text"
                       class="form-control"
                       value="<?= htmlspecialchars($data['nama_anak']) ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Status Kehadiran
                </label>

                <select name="status_hadir"
                        class="form-select"
                        required>

                    <?php foreach (['Hadir', 'Izin', 'Sakit', 'Alfa'] as $pilihan): ?>

                        <option value="<?= $pilihan ?>"
                            <?= $data['status_hadir'] === $pilihan
                                ? 'selected' : '' ?>>

                            <?= $pilihan ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button type="submit" class="btn btn-warning">
                Simpan Perubahan
            </button>

            <a href="index.php" class="btn btn-secondary">
                Kembali
            </a>

        </form>

    </div>

</div>

</body>
</html>

