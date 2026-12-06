
<?php
require_once "../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = trim($_POST['id_orangtua']);
    $nama = trim($_POST['nama']);
    $kontak = trim($_POST['kontak']);
    $alamat = trim($_POST['alamat']);

    if ($id === "" || $nama === "") {
        $error = "ID dan nama wajib diisi.";
    } else {
        try {
            $sql = "INSERT INTO orang_tua
                    (id_orangtua, nama, kontak, alamat)
                    VALUES (:id, :nama, :kontak, :alamat)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':id' => $id,
                ':nama' => $nama,
                ':kontak' => $kontak ?: null,
                ':alamat' => $alamat ?: null
            ]);

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {
            $error = "Gagal menambahkan data. Pastikan ID belum digunakan dan data sesuai ketentuan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Data Orang Tua</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Data Orang Tua</h3>
        <hr>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">ID Orang Tua</label>
                <input type="text" name="id_orangtua"
                       class="form-control"
                       placeholder="Contoh: OT001"
                       maxlength="10" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Orang Tua</label>
                <input type="text" name="nama"
                       class="form-control"
                       maxlength="100" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Kontak</label>
                <input type="tel" name="kontak"
                       class="form-control"
                       maxlength="15">
            </div>

            <div class="mb-3">
                <label class="form-label">Alamat</label>
                <textarea name="alamat"
                          class="form-control"
                          rows="4"
                          maxlength="255"></textarea>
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
