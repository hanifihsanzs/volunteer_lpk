<?php
require_once "../config/database.php";

$error = "";

$orangtua = $conn->query(
    "SELECT id_orangtua, nama
     FROM orang_tua ORDER BY nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$id_orangtua = "";
$nama = "";
$tanggal_lahir = "";
$jenjang = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_orangtua = trim($_POST['id_orangtua'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
    $jenjang = $_POST['jenjang_pendidikan'] ?? '';

    if ($id_orangtua === "" || $nama === "") {

        $error = "Nama anak dan orang tua wajib diisi.";

    } elseif (mb_strlen($nama) > 100) {

        $error = "Nama anak maksimal 100 karakter.";

    } elseif (!in_array($jenjang, ['', 'TK', 'SD', 'SMP', 'SMA'], true)) {

        $error = "Jenjang pendidikan tidak valid.";

    } else {

        try {

            // ID anak dibuat otomatis oleh PostgreSQL
            $sql = "INSERT INTO anak
                    (id_orangtua, nama,
                     tanggal_lahir, jenjang_pendidikan)
                    VALUES
                    (:id_orangtua, :nama,
                     :tanggal_lahir, :jenjang)
                    RETURNING id_anak";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':id_orangtua' => $id_orangtua,
                ':nama' => $nama,
                ':tanggal_lahir' => $tanggal_lahir ?: null,
                ':jenjang' => $jenjang ?: null
            ]);

            // Mengambil ID yang dibuat otomatis
            $id_anak = $stmt->fetchColumn();

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Data anak sudah terdaftar atau terjadi duplikasi ID.";

            } elseif ($e->getCode() === '23503') {

                $error = "Data orang tua tidak ditemukan.";

            } elseif ($e->getCode() === '23502') {

                $error = "Data wajib belum lengkap. Periksa konfigurasi ID otomatis.";

            } else {

                $error = "Gagal menambahkan data anak.";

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

    <title>Tambah Data Anak</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Data Anak</h3>

        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <?php if (empty($orangtua)): ?>

            <div class="alert alert-warning">

                Belum ada data orang tua.

                <a href="../orang_tua/tambah.php">
                    Tambahkan orang tua terlebih dahulu.
                </a>

            </div>

        <?php endif; ?>

        <form method="POST">

            <!-- ID Anak Otomatis -->

            <div class="mb-3">

                <label class="form-label">
                    ID Anak
                </label>

                <input type="text"
                       class="form-control bg-light"
                       value="Dibuat otomatis oleh sistem"
                       readonly>

                <small class="text-muted">
                    ID anak akan dibuat secara otomatis
                    setelah data berhasil disimpan.
                </small>

            </div>

            <!-- Nama Anak -->

            <div class="mb-3">

                <label class="form-label">
                    Nama Anak
                    <span class="text-danger">*</span>
                </label>

                <input type="text"
                       name="nama"
                       class="form-control"
                       placeholder="Masukkan nama anak"
                       value="<?= htmlspecialchars($nama) ?>"
                       maxlength="100"
                       required>

            </div>

            <!-- Nama Orang Tua -->

            <div class="mb-3">

                <label class="form-label">
                    Nama Orang Tua
                    <span class="text-danger">*</span>
                </label>

                <select name="id_orangtua"
                        class="form-select"
                        required>

                    <option value="">
                        -- Pilih Orang Tua --
                    </option>

                    <?php foreach ($orangtua as $row): ?>

                        <option
                            value="<?= htmlspecialchars($row['id_orangtua']) ?>"
                            <?= $id_orangtua === $row['id_orangtua']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['id_orangtua']) ?>
                            -
                            <?= htmlspecialchars($row['nama']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Tanggal Lahir -->

            <div class="mb-3">

                <label class="form-label">
                    Tanggal Lahir
                </label>

                <input type="date"
                       name="tanggal_lahir"
                       class="form-control"
                       value="<?= htmlspecialchars($tanggal_lahir) ?>">

            </div>

            <!-- Jenjang Pendidikan -->

            <div class="mb-3">

                <label class="form-label">
                    Jenjang Pendidikan
                </label>

                <select name="jenjang_pendidikan"
                        class="form-select">

                    <option value="">
                        -- Pilih Jenjang --
                    </option>

                    <?php foreach (['TK', 'SD', 'SMP', 'SMA'] as $pilihan): ?>

                        <option value="<?= $pilihan ?>"
                            <?= $jenjang === $pilihan
                                ? 'selected' : '' ?>>

                            <?= $pilihan ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Tombol -->

            <div class="mt-4">

                <button type="submit"
                        class="btn btn-success"
                        <?= empty($orangtua) ? 'disabled' : '' ?>>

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