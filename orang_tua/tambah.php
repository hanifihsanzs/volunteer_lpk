<?php
require_once "../config/database.php";

$error = "";

$nama = "";
$kontak = "";
$alamat = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST['nama'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === "") {

        $error = "Nama orang tua wajib diisi.";

    } elseif (mb_strlen($nama) > 100) {

        $error = "Nama orang tua maksimal 100 karakter.";

    } elseif (mb_strlen($kontak) > 15) {

        $error = "Kontak maksimal 15 karakter.";

    } elseif (mb_strlen($alamat) > 255) {

        $error = "Alamat maksimal 255 karakter.";

    } else {

        try {

            // ID Orang Tua dibuat otomatis oleh PostgreSQL
            $sql = "INSERT INTO orang_tua
                    (nama, kontak, alamat)
                    VALUES
                    (:nama, :kontak, :alamat)
                    RETURNING id_orangtua";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':nama' => $nama,
                ':kontak' => $kontak !== '' ? $kontak : null,
                ':alamat' => $alamat !== '' ? $alamat : null
            ]);

            // Mengambil ID yang dibuat otomatis
            $id_orangtua = $stmt->fetchColumn();

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Terjadi duplikasi ID orang tua. Periksa konfigurasi ID otomatis.";

            } elseif ($e->getCode() === '23502') {

                $error = "Data wajib belum lengkap. Periksa konfigurasi ID otomatis.";

            } else {

                $error = "Gagal menambahkan data orang tua.";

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

    <title>Tambah Data Orang Tua</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

</head>

<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Data Orang Tua</h3>

        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">

                <?= htmlspecialchars($error) ?>

            </div>

        <?php endif; ?>

        <form method="POST">

            <!-- ID Orang Tua Otomatis -->

            <div class="mb-3">

                <label class="form-label">
                    ID Orang Tua
                </label>

                <input type="text"
                       class="form-control bg-light"
                       value="Dibuat otomatis oleh sistem"
                       readonly>

                <small class="text-muted">
                    ID orang tua akan dibuat secara otomatis
                    setelah data berhasil disimpan.
                </small>

            </div>

            <!-- Nama Orang Tua -->

            <div class="mb-3">

                <label class="form-label">
                    Nama Orang Tua
                    <span class="text-danger">*</span>
                </label>

                <input type="text"
                       name="nama"
                       class="form-control"
                       placeholder="Masukkan nama orang tua"
                       value="<?= htmlspecialchars($nama) ?>"
                       maxlength="100"
                       required>

            </div>

            <!-- Kontak -->

            <div class="mb-3">

                <label class="form-label">
                    Kontak
                </label>

                <input type="tel"
                       name="kontak"
                       class="form-control"
                       placeholder="Contoh: 081234567890"
                       value="<?= htmlspecialchars($kontak) ?>"
                       maxlength="15">

                <small class="text-muted">
                    Nomor kontak maksimal 15 karakter.
                </small>

            </div>

            <!-- Alamat -->

            <div class="mb-3">

                <label class="form-label">
                    Alamat
                </label>

                <textarea name="alamat"
                          class="form-control"
                          rows="4"
                          placeholder="Masukkan alamat lengkap"
                          maxlength="255"><?= htmlspecialchars($alamat) ?></textarea>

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