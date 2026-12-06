
<?php
require_once "../config/database.php";

$error = "";

$id = "";
$nama = "";
$kontak = "";
$jabatan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = trim($_POST['id_pengurus'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');
    $jabatan = trim($_POST['jabatan'] ?? '');

    if ($id === "" || $nama === "") {

        $error = "ID pengurus dan nama wajib diisi.";

    } elseif (
        mb_strlen($id) > 10 ||
        mb_strlen($nama) > 100 ||
        mb_strlen($kontak) > 15 ||
        mb_strlen($jabatan) > 50
    ) {

        $error = "Panjang data melebihi batas yang diperbolehkan.";

    } else {

        try {

            $sql = "INSERT INTO pengurus_lpk
                    (id_pengurus, nama, kontak, jabatan)
                    VALUES
                    (:id, :nama, :kontak, :jabatan)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':id' => $id,
                ':nama' => $nama,
                ':kontak' => $kontak === '' ? null : $kontak,
                ':jabatan' => $jabatan === '' ? null : $jabatan
            ]);

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "ID pengurus sudah digunakan.";

            } else {

                $error = "Gagal menambahkan data pengurus.";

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

    <title>Tambah Pengurus LPK</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Data Pengurus LPK</h3>
        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label">
                    ID Pengurus
                </label>

                <input type="text"
                       name="id_pengurus"
                       class="form-control"
                       placeholder="Contoh: LPK06"
                       maxlength="10"
                       value="<?= htmlspecialchars($id) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Nama Pengurus
                </label>

                <input type="text"
                       name="nama"
                       class="form-control"
                       placeholder="Masukkan nama lengkap"
                       maxlength="100"
                       value="<?= htmlspecialchars($nama) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Kontak
                </label>

                <input type="tel"
                       name="kontak"
                       class="form-control"
                       placeholder="Contoh: 081234567890"
                       maxlength="15"
                       value="<?= htmlspecialchars($kontak) ?>">

                <small class="text-muted">
                    Opsional, maksimal 15 karakter.
                </small>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Jabatan
                </label>

                <input type="text"
                       name="jabatan"
                       class="form-control"
                       placeholder="Contoh: Pengurus"
                       maxlength="50"
                       value="<?= htmlspecialchars($jabatan) ?>">

                <small class="text-muted">
                    Opsional, maksimal 50 karakter.
                </small>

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
