
<?php
require_once "../config/database.php";

date_default_timezone_set('Asia/Jakarta');

$error = "";

$id = "";
$tanggal = date('Y-m-d');
$waktu = "09:00";
$materi = "";
$lokasi = "LPK Tepi Sawah";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = trim($_POST['id_kegiatan'] ?? '');
    $tanggal = $_POST['tanggal'] ?? '';
    $waktu = $_POST['waktu'] ?? '';
    $materi = trim($_POST['materi_aktivitas'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');

    if (
        $id === "" ||
        $tanggal === "" ||
        $waktu === "" ||
        $materi === "" ||
        $lokasi === ""
    ) {

        $error = "Seluruh data wajib diisi.";

    } else {

        try {

            $sql = "INSERT INTO kegiatan
                    (id_kegiatan, tanggal, waktu,
                     materi_aktivitas, lokasi)
                    VALUES
                    (:id, :tanggal, :waktu,
                     :materi, :lokasi)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':id' => $id,
                ':tanggal' => $tanggal,
                ':waktu' => $waktu,
                ':materi' => $materi,
                ':lokasi' => $lokasi
            ]);

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "ID kegiatan sudah digunakan atau terdapat jadwal kegiatan dengan tanggal, waktu, dan lokasi yang sama.";

            } else {

                $error = "Gagal menambahkan kegiatan. Periksa kembali data.";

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
    <title>Tambah Kegiatan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Data Kegiatan</h3>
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
                       name="id_kegiatan"
                       class="form-control"
                       placeholder="Contoh: K006"
                       maxlength="10"
                       value="<?= htmlspecialchars($id) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Tanggal Kegiatan</label>

                <input type="date"
                       name="tanggal"
                       class="form-control"
                       value="<?= htmlspecialchars($tanggal) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Waktu Kegiatan</label>

                <input type="time"
                       name="waktu"
                       class="form-control"
                       value="<?= htmlspecialchars($waktu) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Materi / Aktivitas</label>

                <textarea name="materi_aktivitas"
                          class="form-control"
                          rows="4"
                          maxlength="255"
                          placeholder="Masukkan materi atau aktivitas kegiatan"
                          required><?= htmlspecialchars($materi) ?></textarea>

            </div>

            <div class="mb-3">

                <label class="form-label">Lokasi</label>

                <input type="text"
                       name="lokasi"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($lokasi) ?>"
                       required>

            </div>

            <button type="submit" class="btn btn-success">
                Simpan Data
            </button>

            <a href="index.php" class="btn btn-secondary">
                Kembali
            </a>

        </form>

    </div>

</div>

</body>
</html>
