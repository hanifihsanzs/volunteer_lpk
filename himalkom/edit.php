
<?php
require_once "../config/database.php";

$nim = $_GET['nim'] ?? '';
$error = "";

if ($nim === '') {

    header("Location: index.php");
    exit;

}

// Mengambil data mahasiswa HIMALKOM
$sql = "SELECT m.nim,
               m.nama,
               m.kontak,
               m.angkatan,
               mh.jabatan,
               mh.periode_kepengurusan

        FROM mahasiswa m
        INNER JOIN mahasiswa_himalkom mh
            ON m.nim = mh.nim

        WHERE m.nim = :nim";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ':nim' => $nim
]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {

    die("Data mahasiswa HIMALKOM tidak ditemukan.");

}

// Memeriksa apakah mahasiswa juga merupakan volunteer
$stmt = $conn->prepare(
    "SELECT COUNT(*)
     FROM mahasiswa_volunteer
     WHERE nim = :nim"
);

$stmt->execute([
    ':nim' => $nim
]);

$merupakan_volunteer = (int)$stmt->fetchColumn() > 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data['nama'] = trim($_POST['nama'] ?? '');
    $data['kontak'] = trim($_POST['kontak'] ?? '');
    $data['angkatan'] = trim($_POST['angkatan'] ?? '');
    $data['jabatan'] = trim($_POST['jabatan'] ?? '');

    $data['periode_kepengurusan'] =
        trim($_POST['periode_kepengurusan'] ?? '');

    if (
        $data['nama'] === '' ||
        $data['jabatan'] === '' ||
        $data['periode_kepengurusan'] === ''
    ) {

        $error = "Nama, jabatan, dan periode wajib diisi.";

    } elseif (
        mb_strlen($data['nama']) > 100 ||
        mb_strlen($data['kontak']) > 15 ||
        mb_strlen($data['jabatan']) > 50
    ) {

        $error = "Panjang data melebihi batas yang diperbolehkan.";

    } elseif (
        !preg_match(
            '/^[0-9]{4}\/[0-9]{4}$/',
            $data['periode_kepengurusan']
        )
    ) {

        $error = "Format periode harus YYYY/YYYY.";

    } elseif (
        $data['angkatan'] !== '' &&
        (
            !ctype_digit($data['angkatan']) ||
            (int)$data['angkatan'] < 2000 ||
            (int)$data['angkatan'] > 2100
        )
    ) {

        $error = "Angkatan harus berada antara tahun 2000 dan 2100.";

    } else {

        try {

            // Memulai transaksi
            $conn->beginTransaction();

            // UPDATE tabel superclass
            $sql = "UPDATE mahasiswa
                    SET nama = :nama,
                        kontak = :kontak,
                        angkatan = :angkatan
                    WHERE nim = :nim";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':nama' => $data['nama'],

                ':kontak' => $data['kontak'] === ''
                    ? null : $data['kontak'],

                ':angkatan' => $data['angkatan'] === ''
                    ? null : (int)$data['angkatan'],

                ':nim' => $nim
            ]);

            if ($stmt->rowCount() === 0) {

                throw new RuntimeException(
                    "Data mahasiswa tidak ditemukan."
                );

            }

            // UPDATE tabel subclass
            $sql = "UPDATE mahasiswa_himalkom
                    SET jabatan = :jabatan,
                        periode_kepengurusan = :periode
                    WHERE nim = :nim";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':jabatan' => $data['jabatan'],

                ':periode' =>
                    $data['periode_kepengurusan'],

                ':nim' => $nim
            ]);

            if ($stmt->rowCount() === 0) {

                throw new RuntimeException(
                    "Keanggotaan HIMALKOM tidak ditemukan."
                );

            }

            // Menyimpan perubahan
            $conn->commit();

            header("Location: index.php?status=edit");
            exit;

        } catch (Exception $e) {

            if ($conn->inTransaction()) {

                $conn->rollBack();

            }

            $error = "Gagal mengubah data mahasiswa HIMALKOM.";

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

    <title>Edit Mahasiswa HIMALKOM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Mahasiswa HIMALKOM</h3>
        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($merupakan_volunteer): ?>

            <div class="alert alert-info">

                Mahasiswa ini juga terdaftar sebagai volunteer.

                Perubahan nama, kontak, dan angkatan akan
                memengaruhi identitas pada Data Volunteer.

            </div>

        <?php endif; ?>

        <form method="POST">

            <h5>Identitas Mahasiswa</h5>
            <hr>

            <div class="mb-3">

                <label class="form-label">NIM</label>

                <input type="text"
                       class="form-control"
                       value="<?= htmlspecialchars($data['nim']) ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Nama Mahasiswa
                </label>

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

            <h5 class="mt-4">Data Kepengurusan HIMALKOM</h5>
            <hr>

            <div class="mb-3">

                <label class="form-label">Jabatan</label>

                <input type="text"
                       name="jabatan"
                       class="form-control"
                       maxlength="50"
                       value="<?= htmlspecialchars($data['jabatan']) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Periode Kepengurusan
                </label>

                <input type="text"
                       name="periode_kepengurusan"
                       class="form-control"
                       maxlength="9"
                       pattern="[0-9]{4}/[0-9]{4}"
                       value="<?= htmlspecialchars($data['periode_kepengurusan']) ?>"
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
