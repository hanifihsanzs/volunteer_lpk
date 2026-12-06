
<?php
require_once "../config/database.php";

$id = $_GET['id'] ?? '';
$error = "";

if ($id === '') {
    header("Location: index.php");
    exit;
}

// Mengambil data kegiatan berdasarkan ID
$stmt = $conn->prepare(
    "SELECT * FROM kegiatan
     WHERE id_kegiatan = :id"
);

$stmt->execute([
    ':id' => $id
]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Data kegiatan tidak ditemukan.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data['tanggal'] = $_POST['tanggal'] ?? '';
    $data['waktu'] = $_POST['waktu'] ?? '';
    $data['materi_aktivitas'] = trim($_POST['materi_aktivitas'] ?? '');
    $data['lokasi'] = trim($_POST['lokasi'] ?? '');

    if (
        $data['tanggal'] === "" ||
        $data['waktu'] === "" ||
        $data['materi_aktivitas'] === "" ||
        $data['lokasi'] === ""
    ) {

        $error = "Seluruh data wajib diisi.";

    } else {

        try {

            $sql = "UPDATE kegiatan
                    SET tanggal = :tanggal,
                        waktu = :waktu,
                        materi_aktivitas = :materi,
                        lokasi = :lokasi
                    WHERE id_kegiatan = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':tanggal' => $data['tanggal'],
                ':waktu' => $data['waktu'],
                ':materi' => $data['materi_aktivitas'],
                ':lokasi' => $data['lokasi'],
                ':id' => $id
            ]);

            header("Location: index.php?status=edit");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Sudah terdapat kegiatan dengan tanggal, waktu, dan lokasi yang sama.";

            } else {

                $error = "Gagal mengubah data kegiatan.";

            }

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Kegiatan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Data Kegiatan</h3>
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

                <label class="form-label">Tanggal Kegiatan</label>

                <input type="date"
                       name="tanggal"
                       class="form-control"
                       value="<?= htmlspecialchars($data['tanggal']) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Waktu Kegiatan</label>

                <input type="time"
                       name="waktu"
                       class="form-control"
                       step="1"
                       value="<?= htmlspecialchars($data['waktu']) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Materi / Aktivitas</label>

                <textarea name="materi_aktivitas"
                          class="form-control"
                          rows="4"
                          maxlength="255"
                          required><?= htmlspecialchars($data['materi_aktivitas']) ?></textarea>

            </div>

            <div class="mb-3">

                <label class="form-label">Lokasi</label>

                <input type="text"
                       name="lokasi"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($data['lokasi']) ?>"
                       required>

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

