
<?php
require_once "../config/database.php";

$error = "";

// Primary key komposit lama
$id_pengurus_lama = $_GET['id_pengurus'] ?? '';

$id_orangtua_lama = $_GET['id_orangtua'] ?? '';

if ($id_pengurus_lama === '' || $id_orangtua_lama === '') {

    header("Location: index.php");
    exit;

}

// Mengambil data koordinasi sebelumnya
$sql = "SELECT *
        FROM pengurus_orangtua

        WHERE id_pengurus = :id_pengurus

        AND id_orangtua = :id_orangtua";

$stmt = $conn->prepare($sql);

$stmt->execute([

    ':id_pengurus' => $id_pengurus_lama,

    ':id_orangtua' => $id_orangtua_lama

]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {

    die("Data koordinasi tidak ditemukan.");

}

// Mengambil daftar pengurus
$pengurus = $conn->query(
    "SELECT id_pengurus, nama, jabatan
     FROM pengurus_lpk
     ORDER BY nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Mengambil daftar orang tua
$orangtua = $conn->query(
    "SELECT
        o.id_orangtua,
        o.nama,

        (SELECT COUNT(*)
         FROM anak a
         WHERE a.id_orangtua = o.id_orangtua)
            AS jumlah_anak

     FROM orang_tua o

     ORDER BY o.nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Nilai awal formulir
$id_pengurus_baru = $data['id_pengurus'];

$id_orangtua_baru = $data['id_orangtua'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_pengurus_baru =
        trim($_POST['id_pengurus'] ?? '');

    $id_orangtua_baru =
        trim($_POST['id_orangtua'] ?? '');

    if ($id_pengurus_baru === '' || $id_orangtua_baru === '') {

        $error = "Pengurus LPK dan orang tua wajib dipilih.";

    } else {

        try {

            $sql = "UPDATE pengurus_orangtua

                    SET id_pengurus = :id_pengurus_baru,

                        id_orangtua = :id_orangtua_baru

                    WHERE id_pengurus = :id_pengurus_lama

                    AND id_orangtua = :id_orangtua_lama";

            $stmt = $conn->prepare($sql);

            $stmt->execute([

                ':id_pengurus_baru' => $id_pengurus_baru,

                ':id_orangtua_baru' => $id_orangtua_baru,

                ':id_pengurus_lama' => $id_pengurus_lama,

                ':id_orangtua_lama' => $id_orangtua_lama

            ]);

            if ($stmt->rowCount() === 0) {

                $error = "Data koordinasi tidak ditemukan.";

            } else {

                header("Location: index.php?status=edit");
                exit;

            }

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Pasangan pengurus dan orang tua tersebut sudah memiliki hubungan koordinasi.";

            } elseif ($e->getCode() === '23503') {

                $error = "Pengurus LPK atau orang tua tidak ditemukan.";

            } else {

                $error = "Gagal mengubah hubungan koordinasi.";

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

    <title>Edit Koordinasi Orang Tua</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

</head>
<body>

<div class="container mt-5 mb-5"
     style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Koordinasi Orang Tua</h3>

        <p class="text-muted">

            Ubah pasangan pengurus LPK dan orang tua.

        </p>

        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">

                <?= htmlspecialchars($error) ?>

            </div>

        <?php endif; ?>

        <div class="alert alert-secondary">

            <strong>Data koordinasi sebelumnya:</strong>

            <br>

            ID Pengurus:

            <?= htmlspecialchars($id_pengurus_lama) ?>

            <br>

            ID Orang Tua:

            <?= htmlspecialchars($id_orangtua_lama) ?>

        </div>

        <form method="POST">

            <!-- Pilih pengurus -->

            <div class="mb-3">

                <label class="form-label">

                    Pengurus LPK

                </label>

                <select name="id_pengurus"
                        class="form-select"
                        required>

                    <option value="">

                        -- Pilih Pengurus LPK --

                    </option>

                    <?php foreach ($pengurus as $row): ?>

                        <option
                            value="<?= htmlspecialchars($row['id_pengurus']) ?>"
                            <?= $id_pengurus_baru === $row['id_pengurus']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['id_pengurus']) ?>

                            -

                            <?= htmlspecialchars($row['nama']) ?>

                            |

                            <?= htmlspecialchars($row['jabatan'] ?? '-') ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Pilih orang tua -->

            <div class="mb-3">

                <label class="form-label">

                    Orang Tua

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
                            <?= $id_orangtua_baru === $row['id_orangtua']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['id_orangtua']) ?>

                            -

                            <?= htmlspecialchars($row['nama']) ?>

                            (<?= (int)$row['jumlah_anak'] ?> anak)

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button type="submit"
                    class="btn btn-warning">

                Simpan Perubahan

            </button>

            <a href="index.php"
               class="btn btn-secondary">

                Kembali

            </a>

        </form>

    </div>

</div>

</body>
</html>
