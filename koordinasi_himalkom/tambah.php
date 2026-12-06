
<?php
require_once "../config/database.php";

$error = "";

$nim = "";
$id_pengurus = "";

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

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nim = trim($_POST['nim'] ?? '');

    $id_pengurus = trim($_POST['id_pengurus'] ?? '');

    if ($nim === '' || $id_pengurus === '') {

        $error = "Mahasiswa HIMALKOM dan pengurus LPK wajib dipilih.";

    } else {

        try {

            $sql = "INSERT INTO mahasiswa_himalkom_pengurus
                    (id_pengurus, nim)

                    VALUES
                    (:id_pengurus, :nim)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':id_pengurus' => $id_pengurus,
                ':nim' => $nim
            ]);

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Hubungan koordinasi antara mahasiswa dan pengurus tersebut sudah tersedia.";

            } elseif ($e->getCode() === '23503') {

                $error = "Mahasiswa HIMALKOM atau pengurus LPK tidak ditemukan.";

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

    <title>Tambah Koordinasi HIMALKOM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

</head>
<body>

<div class="container mt-5 mb-5"
     style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Koordinasi HIMALKOM</h3>

        <p class="text-muted">

            Hubungkan mahasiswa HIMALKOM dengan
            pengurus LPK Tepi Sawah.

        </p>

        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">

                <?= htmlspecialchars($error) ?>

            </div>

        <?php endif; ?>

        <?php if (empty($mahasiswa)): ?>

            <div class="alert alert-warning">

                Belum ada mahasiswa HIMALKOM.

                <a href="../himalkom/tambah.php">
                    Tambahkan mahasiswa HIMALKOM terlebih dahulu.
                </a>

            </div>

        <?php endif; ?>

        <?php if (empty($pengurus)): ?>

            <div class="alert alert-warning">

                Belum ada pengurus LPK.

                <a href="../pengurus_lpk/tambah.php">
                    Tambahkan pengurus LPK terlebih dahulu.
                </a>

            </div>

        <?php endif; ?>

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
                            <?= $nim === $row['nim']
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

                <small class="text-muted">

                    Hanya mahasiswa yang terdaftar
                    sebagai anggota HIMALKOM yang ditampilkan.

                </small>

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

            <div class="alert alert-info">

                Seorang mahasiswa HIMALKOM dapat
                berkoordinasi dengan beberapa pengurus LPK.

                Namun, pasangan mahasiswa dan pengurus
                yang sama tidak boleh dimasukkan dua kali.

            </div>

            <button type="submit"
                    class="btn btn-success"
                    <?= empty($mahasiswa) || empty($pengurus)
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
