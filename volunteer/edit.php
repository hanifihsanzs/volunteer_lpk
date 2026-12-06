
<?php
require_once "../config/database.php";

$nim = $_GET['nim'] ?? '';
$error = "";

if ($nim === '') {
    header("Location: index.php");
    exit;
}

// Mengambil data dari kedua tabel
$sql = "SELECT m.nim, m.nama, m.kontak, m.angkatan,
               v.tanggal_daftar, v.status_volunteer
        FROM mahasiswa m
        INNER JOIN mahasiswa_volunteer v
        ON m.nim = v.nim
        WHERE m.nim = :nim";

$stmt = $conn->prepare($sql);
$stmt->execute([':nim' => $nim]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Data volunteer tidak ditemukan.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data['nama'] = trim($_POST['nama'] ?? '');
    $data['kontak'] = trim($_POST['kontak'] ?? '');
    $data['angkatan'] = trim($_POST['angkatan'] ?? '');
    $data['tanggal_daftar'] = $_POST['tanggal_daftar'] ?? '';
    $data['status_volunteer'] = $_POST['status_volunteer'] ?? '';

    if ($data['nama'] === "" || $data['tanggal_daftar'] === "") {

        $error = "Nama dan tanggal daftar wajib diisi.";

    } elseif (
        $data['angkatan'] !== "" &&
        (!ctype_digit($data['angkatan']) ||
         (int)$data['angkatan'] < 2000 ||
         (int)$data['angkatan'] > 2100)
    ) {

        $error = "Angkatan harus antara 2000 sampai 2100.";

    } elseif (!in_array(
        $data['status_volunteer'],
        ['Aktif', 'Nonaktif'],
        true
    )) {

        $error = "Status volunteer tidak valid.";

    } else {

        try {

            $conn->beginTransaction();

            // Update tabel mahasiswa
            $sql_mahasiswa = "UPDATE mahasiswa
                              SET nama = :nama,
                                  kontak = :kontak,
                                  angkatan = :angkatan
                              WHERE nim = :nim";

            $stmt = $conn->prepare($sql_mahasiswa);

            $stmt->execute([
                ':nama' => $data['nama'],
                ':kontak' => $data['kontak'] ?: null,
                ':angkatan' => $data['angkatan'] !== ""
                    ? (int)$data['angkatan'] : null,
                ':nim' => $nim
            ]);

            // Update tabel mahasiswa_volunteer
            $sql_volunteer = "UPDATE mahasiswa_volunteer
                              SET tanggal_daftar = :tanggal_daftar,
                                  status_volunteer = :status
                              WHERE nim = :nim";

            $stmt = $conn->prepare($sql_volunteer);

            $stmt->execute([
                ':tanggal_daftar' => $data['tanggal_daftar'],
                ':status' => $data['status_volunteer'],
                ':nim' => $nim
            ]);

            if ($stmt->rowCount() === 0) {
                throw new RuntimeException(
                    "Data volunteer sudah tidak tersedia."
                );
            }

            $conn->commit();

            header("Location: index.php?status=edit");
            exit;

        } catch (PDOException | RuntimeException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = "Gagal mengubah data volunteer.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Volunteer</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Data Volunteer</h3>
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
                       class="form-control"
                       value="<?= htmlspecialchars($data['nim']) ?>"
                       readonly>
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Mahasiswa</label>

                <input type="text"
                       name="nama"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($data['nama']) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Kontak</label>

                <input type="tel"
                       name="kontak"
                       class="form-control"
                       maxlength="15"
                       value="<?= htmlspecialchars($data['kontak'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Angkatan</label>

                <input type="number"
                       name="angkatan"
                       class="form-control"
                       min="2000"
                       max="2100"
                       value="<?= htmlspecialchars($data['angkatan'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Tanggal Daftar</label>

                <input type="date"
                       name="tanggal_daftar"
                       class="form-control"
                       value="<?= htmlspecialchars($data['tanggal_daftar']) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Status Volunteer</label>

                <select name="status_volunteer"
                        class="form-select"
                        required>

                    <option value="Aktif"
                        <?= $data['status_volunteer'] === 'Aktif'
                            ? 'selected' : '' ?>>
                        Aktif
                    </option>

                    <option value="Nonaktif"
                        <?= $data['status_volunteer'] === 'Nonaktif'
                            ? 'selected' : '' ?>>
                        Nonaktif
                    </option>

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
