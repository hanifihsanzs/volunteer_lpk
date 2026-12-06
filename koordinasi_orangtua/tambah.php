
<?php
require_once "../config/database.php";

$error = "";

$id_pengurus = "";
$id_orangtua = "";

// Mengambil daftar pengurus LPK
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

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_pengurus = trim($_POST['id_pengurus'] ?? '');

    $id_orangtua = trim($_POST['id_orangtua'] ?? '');

    if ($id_pengurus === '' || $id_orangtua === '') {

        $error = "Pengurus LPK dan orang tua wajib dipilih.";

    } else {

        try {

            $sql = "INSERT INTO pengurus_orangtua
                    (id_pengurus, id_orangtua)

                    VALUES
                    (:id_pengurus, :id_orangtua)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([

                ':id_pengurus' => $id_pengurus,

                ':id_orangtua' => $id_orangtua

            ]);

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Hubungan koordinasi antara pengurus dan orang tua tersebut sudah tersedia.";

            } elseif ($e->getCode() === '23503') {

                $error = "Pengurus LPK atau orang tua tidak ditemukan.";

            } else {

                $error = "Gagal menambahkan hubungan koordinasi.";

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

    <title>Tambah Koordinasi Orang Tua</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

</head>
<body>

<div class="container mt-5 mb-5"
     style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Koordinasi Orang Tua</h3>

        <p class="text-muted">

            Hubungkan pengurus LPK dengan orang tua anak.

        </p>

        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">

                <?= htmlspecialchars($error) ?>

            </div>

        <?php endif; ?>

        <?php if (empty($pengurus)): ?>

            <div class="alert alert-warning">

                Belum ada pengurus LPK.

                <a href="../pengurus_lpk/tambah.php">

                    Tambahkan pengurus terlebih dahulu.

                </a>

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
                            <?= $id_pengurus === $row['id_pengurus']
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
                            <?= $id_orangtua === $row['id_orangtua']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['id_orangtua']) ?>

                            -

                            <?= htmlspecialchars($row['nama']) ?>

                            (<?= (int)$row['jumlah_anak'] ?> anak)

                        </option>

                    <?php endforeach; ?>

                </select>

                <small class="text-muted">

                    Jumlah anak dihitung berdasarkan
                    data anak yang terdaftar.

                </small>

            </div>

            <div class="alert alert-info">

                Satu pengurus LPK dapat berkoordinasi
                dengan beberapa orang tua.

                Namun, pasangan pengurus dan orang tua
                yang sama tidak boleh dimasukkan dua kali.

            </div>

            <button type="submit"
                    class="btn btn-success"
                    <?= empty($pengurus) || empty($orangtua)
                        ? 'disabled' : '' ?>>

                Simpan Data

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
