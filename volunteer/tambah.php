
<?php
require_once "../config/database.php";

$error = "";

$nim = "";
$nama = "";
$kontak = "";
$angkatan = "";
$tanggal_daftar = date('Y-m-d');
$status_volunteer = "Aktif";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nim = trim($_POST['nim'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');
    $angkatan = trim($_POST['angkatan'] ?? '');
    $tanggal_daftar = $_POST['tanggal_daftar'] ?? '';
    $status_volunteer = $_POST['status_volunteer'] ?? '';

    if ($nim === "" || $nama === "" || $tanggal_daftar === "") {

        $error = "NIM, nama, dan tanggal daftar wajib diisi.";

    } elseif (
        $angkatan !== "" &&
        (!ctype_digit($angkatan) ||
         (int)$angkatan < 2000 ||
         (int)$angkatan > 2100)
    ) {

        $error = "Angkatan harus antara 2000 sampai 2100.";

    } elseif (!in_array($status_volunteer, ['Aktif', 'Nonaktif'], true)) {

        $error = "Status volunteer tidak valid.";

    } else {

        try {

            // Memulai transaksi
            $conn->beginTransaction();

            // Periksa apakah sudah menjadi volunteer
            $cek = $conn->prepare(
                "SELECT nim FROM mahasiswa_volunteer
                 WHERE nim = :nim"
            );

            $cek->execute([':nim' => $nim]);

            if ($cek->fetch()) {

                throw new RuntimeException(
                    "NIM tersebut sudah terdaftar sebagai volunteer."
                );

            }

            // Tambahkan mahasiswa jika belum tersedia
            $sql_mahasiswa = "INSERT INTO mahasiswa
                              (nim, nama, kontak, angkatan)
                              VALUES
                              (:nim, :nama, :kontak, :angkatan)
                              ON CONFLICT (nim) DO NOTHING";

            $stmt = $conn->prepare($sql_mahasiswa);

            $stmt->execute([
                ':nim' => $nim,
                ':nama' => $nama,
                ':kontak' => $kontak ?: null,
                ':angkatan' => $angkatan !== ""
                    ? (int)$angkatan : null
            ]);

            // Tambahkan data volunteer
            $sql_volunteer = "INSERT INTO mahasiswa_volunteer
                              (nim, tanggal_daftar, status_volunteer)
                              VALUES
                              (:nim, :tanggal_daftar, :status)";

            $stmt = $conn->prepare($sql_volunteer);

            $stmt->execute([
                ':nim' => $nim,
                ':tanggal_daftar' => $tanggal_daftar,
                ':status' => $status_volunteer
            ]);

            // Simpan seluruh transaksi
            $conn->commit();

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            if ($e->getCode() === '23505') {
                $error = "NIM volunteer sudah digunakan.";
            } else {
                $error = "Gagal menambahkan volunteer. Periksa kembali data.";
            }

        } catch (RuntimeException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $e->getMessage();

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Volunteer</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Data Volunteer</h3>
        <hr>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">NIM</label>

                <input type="text"
                       name="nim"
                       class="form-control"
                       placeholder="Contoh: M0403251001"
                       maxlength="15"
                       value="<?= htmlspecialchars($nim) ?>"
                       required>

                <small class="text-muted">
                    Jika NIM sudah terdaftar sebagai mahasiswa,
                    identitas mahasiswa yang lama akan digunakan.
                </small>
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Mahasiswa</label>

                <input type="text"
                       name="nama"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($nama) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Kontak</label>

                <input type="tel"
                       name="kontak"
                       class="form-control"
                       maxlength="15"
                       value="<?= htmlspecialchars($kontak) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Angkatan</label>

                <input type="number"
                       name="angkatan"
                       class="form-control"
                       min="2000"
                       max="2100"
                       placeholder="Contoh: 2025"
                       value="<?= htmlspecialchars($angkatan) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Tanggal Daftar</label>

                <input type="date"
                       name="tanggal_daftar"
                       class="form-control"
                       value="<?= htmlspecialchars($tanggal_daftar) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Status Volunteer</label>

                <select name="status_volunteer"
                        class="form-select"
                        required>

                    <option value="Aktif"
                        <?= $status_volunteer === 'Aktif' ? 'selected' : '' ?>>
                        Aktif
                    </option>

                    <option value="Nonaktif"
                        <?= $status_volunteer === 'Nonaktif' ? 'selected' : '' ?>>
                        Nonaktif
                    </option>

                </select>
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
