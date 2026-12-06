
<?php
require_once "../config/database.php";

$error = "";

$nim = "";
$id_kegiatan = "";

// Mengambil volunteer aktif
$volunteer = $conn->query(
    "SELECT m.nim, m.nama
     FROM mahasiswa m
     INNER JOIN mahasiswa_volunteer v
         ON m.nim = v.nim
     WHERE v.status_volunteer = 'Aktif'
     ORDER BY m.nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Mengambil daftar kegiatan
$kegiatan = $conn->query(
    "SELECT id_kegiatan, materi_aktivitas, tanggal
     FROM kegiatan
     ORDER BY tanggal DESC"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nim = trim($_POST['nim'] ?? '');
    $id_kegiatan = trim($_POST['id_kegiatan'] ?? '');

    if ($nim === "" || $id_kegiatan === "") {

        $error = "Volunteer dan kegiatan wajib dipilih.";

    } else {

        try {

            // Menambahkan penugasan jika volunteer aktif
            $sql = "INSERT INTO volunteer_kegiatan
                    (nim, id_kegiatan)
                    SELECT nim, :id_kegiatan
                    FROM mahasiswa_volunteer
                    WHERE nim = :nim
                    AND status_volunteer = 'Aktif'";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':nim' => $nim,
                ':id_kegiatan' => $id_kegiatan
            ]);

            if ($stmt->rowCount() === 0) {

                $error = "Volunteer tidak ditemukan atau berstatus Nonaktif.";

            } else {

                header("Location: index.php?status=tambah");
                exit;

            }

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Volunteer tersebut sudah ditugaskan pada kegiatan ini.";

            } elseif ($e->getCode() === '23503') {

                $error = "Data volunteer atau kegiatan tidak ditemukan.";

            } else {

                $error = "Gagal menambahkan penugasan volunteer.";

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
    <title>Tambah Penugasan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Penugasan Volunteer</h3>
        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <?php if (empty($volunteer)): ?>

            <div class="alert alert-warning">
                Belum ada volunteer aktif.

                <a href="../volunteer/index.php">
                    Kelola data volunteer.
                </a>
            </div>

        <?php endif; ?>

        <?php if (empty($kegiatan)): ?>

            <div class="alert alert-warning">
                Belum ada kegiatan.

                <a href="../kegiatan/tambah.php">
                    Tambahkan kegiatan terlebih dahulu.
                </a>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label">Nama Volunteer</label>

                <select name="nim"
                        class="form-select"
                        required>

                    <option value="">
                        -- Pilih Volunteer --
                    </option>

                    <?php foreach ($volunteer as $row): ?>

                        <option
                            value="<?= htmlspecialchars($row['nim']) ?>"
                            <?= $nim === $row['nim']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['nim']) ?>
                            -
                            <?= htmlspecialchars($row['nama']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <small class="text-muted">
                    Hanya volunteer berstatus Aktif yang ditampilkan.
                </small>

            </div>

            <div class="mb-3">

                <label class="form-label">Kegiatan</label>

                <select name="id_kegiatan"
                        class="form-select"
                        required>

                    <option value="">
                        -- Pilih Kegiatan --
                    </option>

                    <?php foreach ($kegiatan as $row): ?>

                        <option
                            value="<?= htmlspecialchars($row['id_kegiatan']) ?>"
                            <?= $id_kegiatan === $row['id_kegiatan']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['id_kegiatan']) ?>
                            -
                            <?= htmlspecialchars($row['materi_aktivitas']) ?>
                            -
                            <?= date('d-m-Y', strtotime($row['tanggal'])) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button type="submit"
                    class="btn btn-success"
                    <?= empty($volunteer) || empty($kegiatan)
                        ? 'disabled' : '' ?>>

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
