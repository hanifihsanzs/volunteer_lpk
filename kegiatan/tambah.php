<?php
require_once "../config/database.php";

date_default_timezone_set('Asia/Jakarta');

$error = "";

$tanggal = date('Y-m-d');
$waktu = "09:00";
$materi = "";
$lokasi = "LPK Tepi Sawah";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tanggal = $_POST['tanggal'] ?? '';
    $waktu = $_POST['waktu'] ?? '';
    $materi = trim($_POST['materi_aktivitas'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');

    if (
        $tanggal === "" ||
        $waktu === "" ||
        $materi === "" ||
        $lokasi === ""
    ) {

        $error = "Seluruh data kegiatan wajib diisi.";

    } elseif (mb_strlen($materi) > 255) {

        $error = "Materi atau aktivitas maksimal 255 karakter.";

    } elseif (mb_strlen($lokasi) > 100) {

        $error = "Lokasi maksimal 100 karakter.";

    } else {

        try {

            // ID kegiatan dibuat otomatis oleh PostgreSQL
            $sql = "INSERT INTO kegiatan
                    (tanggal, waktu,
                     materi_aktivitas, lokasi)
                    VALUES
                    (:tanggal, :waktu,
                     :materi, :lokasi)
                    RETURNING id_kegiatan";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':tanggal' => $tanggal,
                ':waktu' => $waktu,
                ':materi' => $materi,
                ':lokasi' => $lokasi
            ]);

            // Mengambil ID kegiatan yang dibuat otomatis
            $id_kegiatan = $stmt->fetchColumn();

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Jadwal kegiatan dengan tanggal, waktu, dan lokasi yang sama sudah tersedia atau terjadi duplikasi ID.";

            } elseif ($e->getCode() === '23502') {

                $error = "Data wajib belum lengkap. Periksa konfigurasi ID otomatis.";

            } elseif (
                $e->getCode() === '22007' ||
                $e->getCode() === '22008'
            ) {

                $error = "Tanggal atau waktu kegiatan tidak valid.";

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

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Tambah Kegiatan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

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

            <!-- ID Kegiatan Otomatis -->

            <div class="mb-3">

                <label class="form-label">
                    ID Kegiatan
                </label>

                <input type="text"
                       class="form-control bg-light"
                       value="Dibuat otomatis oleh sistem"
                       readonly>

                <small class="text-muted">
                    ID kegiatan akan dibuat secara otomatis
                    setelah data berhasil disimpan.
                </small>

            </div>

            <!-- Tanggal Kegiatan -->

            <div class="mb-3">

                <label class="form-label">
                    Tanggal Kegiatan
                    <span class="text-danger">*</span>
                </label>

                <input type="date"
                       name="tanggal"
                       class="form-control"
                       value="<?= htmlspecialchars($tanggal) ?>"
                       required>

            </div>

            <!-- Waktu Kegiatan -->

            <div class="mb-3">

                <label class="form-label">
                    Waktu Kegiatan
                    <span class="text-danger">*</span>
                </label>

                <input type="time"
                       name="waktu"
                       class="form-control"
                       value="<?= htmlspecialchars($waktu) ?>"
                       required>

            </div>

            <!-- Materi atau Aktivitas -->

            <div class="mb-3">

                <label class="form-label">
                    Materi / Aktivitas
                    <span class="text-danger">*</span>
                </label>

                <textarea name="materi_aktivitas"
                          class="form-control"
                          rows="4"
                          maxlength="255"
                          placeholder="Masukkan materi atau aktivitas kegiatan"
                          required><?= htmlspecialchars($materi) ?></textarea>

                <small class="text-muted">
                    Maksimal 255 karakter.
                </small>

            </div>

            <!-- Lokasi Kegiatan -->

            <div class="mb-3">

                <label class="form-label">
                    Lokasi
                    <span class="text-danger">*</span>
                </label>

                <input type="text"
                       name="lokasi"
                       class="form-control"
                       maxlength="100"
                       placeholder="Masukkan lokasi kegiatan"
                       value="<?= htmlspecialchars($lokasi) ?>"
                       required>

            </div>

            <!-- Tombol -->

            <div class="mt-4">

                <button type="submit"
                        class="btn btn-success">

                    Simpan Data

                </button>

                <a href="index.php"
                   class="btn btn-secondary">

                    Kembali

                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>