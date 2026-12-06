
<?php
require_once "../config/database.php";

$nim_lama = $_GET['nim'] ?? '';
$id_kegiatan_lama = $_GET['id_kegiatan'] ?? '';

$error = "";

if ($nim_lama === '' || $id_kegiatan_lama === '') {

    header("Location: index.php");
    exit;

}

// Mengambil data penugasan lama
$sql = "SELECT vk.nim,
               vk.id_kegiatan,
               m.nama AS nama_volunteer,
               k.materi_aktivitas
        FROM volunteer_kegiatan vk
        INNER JOIN mahasiswa m
            ON vk.nim = m.nim
        INNER JOIN kegiatan k
            ON vk.id_kegiatan = k.id_kegiatan
        WHERE vk.nim = :nim
        AND vk.id_kegiatan = :id_kegiatan";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ':nim' => $nim_lama,
    ':id_kegiatan' => $id_kegiatan_lama
]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {

    die("Data penugasan tidak ditemukan.");

}

$nim_baru = $data['nim'];
$id_kegiatan_baru = $data['id_kegiatan'];

// Volunteer aktif dan volunteer lama
$sql_volunteer = "SELECT m.nim,
                         m.nama,
                         v.status_volunteer
                  FROM mahasiswa m
                  INNER JOIN mahasiswa_volunteer v
                      ON m.nim = v.nim
                  WHERE v.status_volunteer = 'Aktif'
                  OR m.nim = :nim_lama
                  ORDER BY m.nama ASC";

$stmt = $conn->prepare($sql_volunteer);

$stmt->execute([
    ':nim_lama' => $nim_lama
]);

$volunteer = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil daftar kegiatan
$kegiatan = $conn->query(
    "SELECT id_kegiatan, materi_aktivitas, tanggal
     FROM kegiatan
     ORDER BY tanggal DESC"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nim_baru = trim($_POST['nim'] ?? '');
    $id_kegiatan_baru = trim($_POST['id_kegiatan'] ?? '');

    if ($nim_baru === "" || $id_kegiatan_baru === "") {

        $error = "Volunteer dan kegiatan wajib dipilih.";

    } else {

        try {

            // Memeriksa volunteer tujuan
            $cek = $conn->prepare(
                "SELECT status_volunteer
                 FROM mahasiswa_volunteer
                 WHERE nim = :nim"
            );

            $cek->execute([
                ':nim' => $nim_baru
            ]);

            $status_volunteer = $cek->fetchColumn();

            // Volunteer nonaktif hanya boleh mempertahankan
            // penugasan lamanya, bukan menerima penugasan baru
            $berubah = (
                $nim_baru !== $nim_lama ||
                $id_kegiatan_baru !== $id_kegiatan_lama
            );

            if ($status_volunteer === false) {

                $error = "Volunteer tidak ditemukan.";

            } elseif (
                $berubah &&
                $status_volunteer !== 'Aktif'
            ) {

                $error = "Penugasan baru hanya diperbolehkan untuk volunteer aktif.";

            } else {

                $sql = "UPDATE volunteer_kegiatan
                        SET nim = :nim_baru,
                            id_kegiatan = :kegiatan_baru
                        WHERE nim = :nim_lama
                        AND id_kegiatan = :kegiatan_lama
                        AND (
                            EXISTS (
                                SELECT 1
                                FROM mahasiswa_volunteer
                                WHERE nim = :nim_cek
                                AND status_volunteer = 'Aktif'
                            )
                            OR (
                                nim = :nim_tetap
                                AND id_kegiatan = :kegiatan_tetap
                            )
                        )";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ':nim_baru' => $nim_baru,
                    ':kegiatan_baru' => $id_kegiatan_baru,
                    ':nim_lama' => $nim_lama,
                    ':kegiatan_lama' => $id_kegiatan_lama,
                    ':nim_cek' => $nim_baru,
                    ':nim_tetap' => $nim_baru,
                    ':kegiatan_tetap' => $id_kegiatan_baru
                ]);

                if ($stmt->rowCount() === 0) {

                    $error = "Penugasan tidak ditemukan atau volunteer tidak aktif.";

                } else {

                    header("Location: index.php?status=edit");
                    exit;

                }

            }

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {

                $error = "Kombinasi volunteer dan kegiatan tersebut sudah tersedia.";

            } elseif ($e->getCode() === '23503') {

                $error = "Volunteer atau kegiatan tidak ditemukan.";

            } else {

                $error = "Gagal mengubah penugasan volunteer.";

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
    <title>Edit Penugasan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Edit Penugasan Volunteer</h3>
        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <div class="alert alert-info">

            <strong>Penugasan sebelumnya:</strong>

            <p class="mb-1">
                Volunteer:
                <?= htmlspecialchars($data['nama_volunteer']) ?>
            </p>

            <p class="mb-0">
                Kegiatan:
                <?= htmlspecialchars($data['materi_aktivitas']) ?>
            </p>

        </div>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label">Nama Volunteer</label>

                <select name="nim"
                        class="form-select"
                        required>

                    <?php foreach ($volunteer as $row): ?>

                        <option
                            value="<?= htmlspecialchars($row['nim']) ?>"
                            <?= $nim_baru === $row['nim']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($row['nim']) ?>
                            -
                            <?= htmlspecialchars($row['nama']) ?>
                            (<?= htmlspecialchars($row['status_volunteer']) ?>)

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Kegiatan</label>

                <select name="id_kegiatan"
                        class="form-select"
                        required>

                    <?php foreach ($kegiatan as $row): ?>

                        <option
                            value="<?= htmlspecialchars($row['id_kegiatan']) ?>"
                            <?= $id_kegiatan_baru === $row['id_kegiatan']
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
