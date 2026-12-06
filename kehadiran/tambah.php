
<?php
require_once "../config/database.php";

$error = "";

$id_kegiatan = "";
$id_anak = "";
$status_hadir = "Hadir";

// Mengambil pilihan kegiatan
$kegiatan = $conn->query(
    "SELECT id_kegiatan, materi_aktivitas, tanggal
     FROM kegiatan
     ORDER BY tanggal DESC"
)->fetchAll(PDO::FETCH_ASSOC);

// Mengambil pilihan anak
$anak = $conn->query(
    "SELECT id_anak, nama
     FROM anak
     ORDER BY nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_kegiatan = trim($_POST['id_kegiatan'] ?? '');
    $id_anak = trim($_POST['id_anak'] ?? '');
    $status_hadir = $_POST['status_hadir'] ?? '';

    if ($id_kegiatan === "" || $id_anak === "") {

        $error = "Kegiatan dan nama anak wajib dipilih.";

    } elseif (!in_array(
        $status_hadir,
        ['Hadir', 'Izin', 'Sakit', 'Alfa'],
        true
    )) {

        $error = "Status kehadiran tidak valid.";

    } else {

        try {

            $sql = "INSERT INTO kehadiran
                    (id_kegiatan, id_anak, status_hadir)
                    VALUES
                    (:id_kegiatan, :id_anak, :status_hadir)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':id_kegiatan' => $id_kegiatan,
                ':id_anak' => $id_anak,
                ':status_hadir' => $status_hadir
            ]);

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Anak tersebut sudah memiliki data kehadiran pada kegiatan ini. Gunakan fitur Edit untuk mengubah status.";

            } elseif ($e->getCode() === '23503') {

                $error = "Data anak atau kegiatan tidak ditemukan.";

            } else {

                $error = "Gagal menambahkan data kehadiran.";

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
    <title>Tambah Kehadiran</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Data Kehadiran</h3>
        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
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

        <?php if (empty($anak)): ?>

            <div class="alert alert-warning">
                Belum ada data anak.

                <a href="../anak/tambah.php">
                    Tambahkan anak terlebih dahulu.
                </a>
            </div>

        <?php endif; ?>

        <form method="POST">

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

            <div class="mb-3">

                <label class="form-label">Nama Anak</label>

                <select name="id_anak"
                        class="form-select"
                        required>

                    <option value="">
                        -- Pilih Anak --
                    </option>

                    <?php foreach ($anak as $row): ?>

                        <option
                            value="<?= htmlspecialchars($row['id_anak']) ?>"
                            <?= $id_anak === $row['id_anak']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['id_anak']) ?>
                            -
                            <?= htmlspecialchars($row['nama']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Status Kehadiran
                </label>

                <select name="status_hadir"
                        class="form-select"
                        required>

                    <?php foreach (['Hadir', 'Izin', 'Sakit', 'Alfa'] as $pilihan): ?>

                        <option value="<?= $pilihan ?>"
                            <?= $status_hadir === $pilihan
                                ? 'selected' : '' ?>>

                            <?= $pilihan ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button type="submit"
                    class="btn btn-success"
                    <?= empty($anak) || empty($kegiatan)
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
