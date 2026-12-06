
<?php
require_once "../config/database.php";

$id = $_GET['id'] ?? '';
$error = "";

if ($id === '') {
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare(
    "SELECT * FROM orang_tua WHERE id_orangtua = :id"
);

$stmt->execute([':id' => $id]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Data orang tua tidak ditemukan.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST['nama']);
    $kontak = trim($_POST['kontak']);
    $alamat = trim($_POST['alamat']);

    if ($nama === "") {
        $error = "Nama wajib diisi.";
    } else {
        try {
            $sql = "UPDATE orang_tua
                    SET nama = :nama,
                        kontak = :kontak,
                        alamat = :alamat
                    WHERE id_orangtua = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':nama' => $nama,
                ':kontak' => $kontak ?: null,
                ':alamat' => $alamat ?: null,
                ':id' => $id
            ]);

            header("Location: index.php?status=edit");
            exit;

        } catch (PDOException $e) {
            $error = "Gagal mengubah data orang tua.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Data Orang Tua</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Data Orang Tua</h3>
        <hr>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">ID Orang Tua</label>
                <input type="text"
                       class="form-control"
                       value="<?= htmlspecialchars($data['id_orangtua']) ?>"
                       readonly>
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Orang Tua</label>
                <input type="text" name="nama"
                       class="form-control"
                       value="<?= htmlspecialchars($data['nama']) ?>"
                       maxlength="100" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Kontak</label>
                <input type="tel" name="kontak"
                       class="form-control"
                       value="<?= htmlspecialchars($data['kontak'] ?? '') ?>"
                       maxlength="15">
            </div>

            <div class="mb-3">
                <label class="form-label">Alamat</label>
                <textarea name="alamat"
                          class="form-control"
                          rows="4"
                          maxlength="255"><?= htmlspecialchars($data['alamat'] ?? '') ?></textarea>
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
