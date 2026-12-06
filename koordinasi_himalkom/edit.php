
<?php
require_once "../config/database.php";

$error = "";

// Primary key komposit lama
$nim_lama = $_GET['nim'] ?? '';

$id_pengurus_lama = $_GET['id_pengurus'] ?? '';

if ($nim_lama === '' || $id_pengurus_lama === '') {

    header("Location: index.php");
    exit;

}

// Mengambil data koordinasi lama
$sql = "SELECT *
        FROM mahasiswa_himalkom_pengurus

        WHERE nim = :nim
        AND id_pengurus = :id_pengurus";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ':nim' => $nim_lama,
    ':id_pengurus' => $id_pengurus_lama
]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {

    die("Data koordinasi tidak ditemukan.");

}

// Mengambil daftar mahasiswa HIMALKOM
$mahasiswa = $conn->query(
    "SELECT
        m.nim,
        m.nama,
        mh.jabatan,
        mh.periode_kepengurusan

     FROM mahasiswa_himalkom mh

     INNER JOIN mahasiswa m
        ON mh.nim = m.nim

     ORDER BY m.nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Mengambil daftar pengurus LPK
$pengurus = $conn->query(
    "SELECT id_pengurus, nama, jabatan
     FROM pengurus_lpk
     ORDER BY nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Nilai awal formulir
$nim_baru = $data['nim'];

$id_pengurus_baru = $data['id_pengurus'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nim_baru = trim($_POST['nim'] ?? '');

    $id_pengurus_baru = trim($_POST['id_pengurus'] ?? '');

    if ($nim_baru === '' || $id_pengurus_baru === '') {

        $error = "Mahasiswa HIMALKOM dan pengurus LPK wajib dipilih.";

    } else {

        try {

            $sql = "UPDATE mahasiswa_himalkom_pengurus

                    SET nim = :nim_baru,
                        id_pengurus = :id_pengurus_baru

                    WHERE nim = :nim_lama
                    AND id_pengurus = :id_pengurus_lama";

            $stmt = $conn->prepare($sql);

            $stmt->execute([

                ':nim_baru' => $nim_baru,

                ':id_pengurus_baru' => $id_pengurus_baru,

                ':nim_lama' => $nim_lama,

                ':id_pengurus_lama' => $id_pengurus_lama

            ]);

            if ($stmt->rowCount() === 0) {

                $error = "Data koordinasi tidak ditemukan.";

            } else {

                header("Location: index.php?status=edit");
                exit;

            }

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Pasangan mahasiswa dan pengurus tersebut sudah memiliki hubungan koordinasi.";

            } elseif ($e->getCode() === '23503') {

                $error = "Mahasiswa HIMALKOM atau pengurus LPK tidak ditemukan.";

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

    <title>Edit Koordinasi HIMALKOM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

</head>
<body>

<div class="container mt-5 mb-5"
     style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Koordinasi HIMALKOM</h3>

        <p class="text-muted">

            Ubah pasangan mahasiswa HIMALKOM
            dan pengurus LPK.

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

            NIM:

            <?= htmlspecialchars($nim_lama) ?>

            <br>

            ID Pengurus:

            <?= htmlspecialchars($id_pengurus_lama) ?>

        </div>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label">

                    Mahasiswa HIMALKOM

                </label>

                <select name="nim"
                        class="form-select"
                        required>

                    <option value="">

                        -- Pilih Mahasiswa HIMALKOM --

                    </option>

                    <?php foreach ($mahasiswa as $row): ?>

                        <option
                            value="<?= htmlspecialchars($row['nim']) ?>"
                            <?= $nim_baru === $row['nim']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['nim']) ?>

                            -

                            <?= htmlspecialchars($row['nama']) ?>

                            |

                            <?= htmlspecialchars($row['jabatan']) ?>

                            (<?= htmlspecialchars($row['periode_kepengurusan']) ?>)

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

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
