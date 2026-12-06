
<?php
require_once "../config/database.php";

$id = $_GET['id'] ?? '';
$error = "";

if ($id === '') {

    header("Location: index.php");
    exit;

}

// Mengambil data pengurus
$stmt = $conn->prepare(
    "SELECT * FROM pengurus_lpk
     WHERE id_pengurus = :id"
);

$stmt->execute([
    ':id' => $id
]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {

    die("Data pengurus tidak ditemukan.");

}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data['nama'] = trim($_POST['nama'] ?? '');
    $data['kontak'] = trim($_POST['kontak'] ?? '');
    $data['jabatan'] = trim($_POST['jabatan'] ?? '');

    if ($data['nama'] === "") {

        $error = "Nama pengurus wajib diisi.";

    } elseif (
        mb_strlen($data['nama']) > 100 ||
        mb_strlen($data['kontak']) > 15 ||
        mb_strlen($data['jabatan']) > 50
    ) {

        $error = "Panjang data melebihi batas yang diperbolehkan.";

    } else {

        try {

            $sql = "UPDATE pengurus_lpk
                    SET nama = :nama,
                        kontak = :kontak,
                        jabatan = :jabatan
                    WHERE id_pengurus = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':nama' => $data['nama'],
                ':kontak' => $data['kontak'] === ''
                    ? null : $data['kontak'],
                ':jabatan' => $data['jabatan'] === ''
                    ? null : $data['jabatan'],
                ':id' => $id
            ]);

            if ($stmt->rowCount() === 0) {

                $error = "Data pengurus tidak ditemukan.";

            } else {

                header("Location: index.php?status=edit");
                exit;

            }

        } catch (PDOException $e) {

            $error = "Gagal mengubah data pengurus.";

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

    <title>Edit Pengurus LPK</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Data Pengurus LPK</h3>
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
                       class="form-control"
                       value="<?= htmlspecialchars($data['id_pengurus']) ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Nama Pengurus
                </label>

                <input type="text"
                       name="nama"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($data['nama']) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Kontak
                </label>

                <input type="tel"
                       name="kontak"
                       class="form-control"
                       maxlength="15"
                       value="<?= htmlspecialchars($data['kontak'] ?? '') ?>">

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Jabatan
                </label>

                <input type="text"
                       name="jabatan"
                       class="form-control"
                       maxlength="50"
                       value="<?= htmlspecialchars($data['jabatan'] ?? '') ?>">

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
