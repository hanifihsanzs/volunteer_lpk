
<?php
require_once "../config/database.php";

$error = "";

$orangtua = $conn->query(
    "SELECT id_orangtua, nama
     FROM orang_tua ORDER BY nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$id = "";
$id_orangtua = "";
$nama = "";
$tanggal_lahir = "";
$jenjang = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = trim($_POST['id_anak'] ?? '');
    $id_orangtua = trim($_POST['id_orangtua'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
    $jenjang = $_POST['jenjang_pendidikan'] ?? '';

    if ($id === "" || $id_orangtua === "" || $nama === "") {

        $error = "ID, nama anak, dan orang tua wajib diisi.";

    } elseif (!in_array($jenjang, ['', 'TK', 'SD', 'SMP', 'SMA'], true)) {

        $error = "Jenjang pendidikan tidak valid.";

    } else {

        try {

            $sql = "INSERT INTO anak
                    (id_anak, id_orangtua, nama,
                     tanggal_lahir, jenjang_pendidikan)
                    VALUES
                    (:id, :id_orangtua, :nama,
                     :tanggal_lahir, :jenjang)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':id' => $id,
                ':id_orangtua' => $id_orangtua,
                ':nama' => $nama,
                ':tanggal_lahir' => $tanggal_lahir ?: null,
                ':jenjang' => $jenjang ?: null
            ]);

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {
                $error = "ID atau kombinasi data anak sudah digunakan.";
            } elseif ($e->getCode() === '23503') {
                $error = "Data orang tua tidak ditemukan.";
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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Data Anak</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5" style="max-width: 750px;">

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

            <div class="mb-3">
                <label class="form-label">ID Anak</label>

                <input type="text"
                       name="id_anak"
                       class="form-control"
                       placeholder="Contoh: A007"
                       value="<?= htmlspecialchars($id) ?>"
                       maxlength="10"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Anak</label>

                <input type="text"
                       name="nama"
                       class="form-control"
                       value="<?= htmlspecialchars($nama) ?>"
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
                            <?= $id_orangtua === $row['id_orangtua'] ? 'selected' : '' ?>>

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
                       value="<?= htmlspecialchars($tanggal_lahir) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Jenjang Pendidikan</label>

                <select name="jenjang_pendidikan"
                        class="form-select">

                    <option value="">-- Pilih Jenjang --</option>

                    <?php foreach (['TK', 'SD', 'SMP', 'SMA'] as $pilihan): ?>

                        <option value="<?= $pilihan ?>"
                            <?= $jenjang === $pilihan ? 'selected' : '' ?>>

                            <?= $pilihan ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <button type="submit"
                    class="btn btn-success"
                    <?= empty($orangtua) ? 'disabled' : '' ?>>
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
