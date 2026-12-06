
<?php
require_once "../config/database.php";

$id = $_GET['id'] ?? '';
$error = "";

if ($id === '') {
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare(
    "SELECT * FROM anak WHERE id_anak = :id"
);

$stmt->execute([':id' => $id]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Data anak tidak ditemukan.");
}

$orangtua = $conn->query(
    "SELECT id_orangtua, nama
     FROM orang_tua ORDER BY nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data['nama'] = trim($_POST['nama'] ?? '');
    $data['id_orangtua'] = trim($_POST['id_orangtua'] ?? '');
    $data['tanggal_lahir'] = $_POST['tanggal_lahir'] ?? '';
    $data['jenjang_pendidikan'] = $_POST['jenjang_pendidikan'] ?? '';

    if ($data['nama'] === "" || $data['id_orangtua'] === "") {

        $error = "Nama anak dan orang tua wajib diisi.";

    } elseif (!in_array(
        $data['jenjang_pendidikan'],
        ['', 'TK', 'SD', 'SMP', 'SMA'],
        true
    )) {

        $error = "Jenjang pendidikan tidak valid.";

    } else {

        try {

            $sql = "UPDATE anak
                    SET nama = :nama,
                        id_orangtua = :id_orangtua,
                        tanggal_lahir = :tanggal_lahir,
                        jenjang_pendidikan = :jenjang
                    WHERE id_anak = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':nama' => $data['nama'],
                ':id_orangtua' => $data['id_orangtua'],
                ':tanggal_lahir' => $data['tanggal_lahir'] ?: null,
                ':jenjang' => $data['jenjang_pendidikan'] ?: null,
                ':id' => $id
            ]);

            header("Location: index.php?status=edit");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {
                $error = "Kombinasi data anak sudah digunakan.";
            } elseif ($e->getCode() === '23503') {
                $error = "Data orang tua tidak ditemukan.";
            } else {
                $error = "Gagal mengubah data anak.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Data Anak</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Data Anak</h3>
        <hr>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">ID Anak</label>

                <input type="text"
                       class="form-control"
                       value="<?= htmlspecialchars($data['id_anak']) ?>"
                       readonly>
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Anak</label>

                <input type="text"
                       name="nama"
                       class="form-control"
                       value="<?= htmlspecialchars($data['nama']) ?>"
                       maxlength="100"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Orang Tua</label>

                <select name="id_orangtua"
                        class="form-select"
                        required>

                    <option value="">-- Pilih Orang Tua --</option>

                    <?php foreach ($orangtua as $row): ?>

                        <option value="<?= htmlspecialchars($row['id_orangtua']) ?>"
                            <?= $row['id_orangtua'] === $data['id_orangtua']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['id_orangtua']) ?>
                            -
                            <?= htmlspecialchars($row['nama']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Tanggal Lahir</label>

                <input type="date"
                       name="tanggal_lahir"
                       class="form-control"
                       value="<?= htmlspecialchars($data['tanggal_lahir'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Jenjang Pendidikan</label>

                <select name="jenjang_pendidikan"
                        class="form-select">

                    <option value="">-- Pilih Jenjang --</option>

                    <?php foreach (['TK', 'SD', 'SMP', 'SMA'] as $jenjang): ?>

                        <option value="<?= $jenjang ?>"
                            <?= $data['jenjang_pendidikan'] === $jenjang
                                ? 'selected' : '' ?>>

                            <?= $jenjang ?>

                        </option>

                    <?php endforeach; ?>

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
