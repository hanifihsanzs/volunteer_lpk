<?php
require_once __DIR__ . "/../config/database.php";
date_default_timezone_set('Asia/Jakarta');
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$error = "";
$data = [
    'nim' => '', 'nama' => '', 'kontak' => '', 'angkatan' => '',
    'tanggal_daftar' => date('Y-m-d'), 'status_volunteer' => 'Aktif'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['nim', 'nama', 'kontak', 'angkatan', 'tanggal_daftar', 'status_volunteer'] as $field) {
        $data[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }
    $tgl = DateTimeImmutable::createFromFormat('!Y-m-d', $data['tanggal_daftar']);
    $tahun = $data['angkatan'];
    if ($data['nim'] === '' || $data['nama'] === '' || $data['tanggal_daftar'] === '') {
        $error = 'NIM, nama, dan tanggal daftar wajib diisi.';
    } elseif (mb_strlen($data['nim']) > 15 || mb_strlen($data['kontak']) > 15 || mb_strlen($data['nama']) > 100) {
        $error = 'NIM dan kontak maksimal 15 karakter. Nama maksimal 100 karakter.';
    } elseif (!$tgl || $tgl->format('Y-m-d') !== $data['tanggal_daftar']) {
        $error = 'Tanggal daftar tidak valid.';
    } elseif ($tahun !== '' && (!ctype_digit($tahun) || (int)$tahun < 2000 || (int)$tahun > 2100)) {
        $error = 'Angkatan harus antara 2000 dan 2100.';
    } elseif (!in_array($data['status_volunteer'], ['Aktif', 'Nonaktif'], true)) {
        $error = 'Status volunteer tidak valid.';
    } else {
        try {
            $conn->beginTransaction();
            $stmt = $conn->prepare("INSERT INTO mahasiswa (nim, nama, kontak, angkatan) VALUES (:nim, :nama, :kontak, :angkatan) ON CONFLICT (nim) DO NOTHING");
            $stmt->execute([
                ':nim' => $data['nim'], ':nama' => $data['nama'],
                ':kontak' => $data['kontak'] === '' ? null : $data['kontak'],
                ':angkatan' => $tahun === '' ? null : (int)$tahun
            ]);

            $stmt = $conn->prepare("INSERT INTO mahasiswa_volunteer (nim, tanggal_daftar, status_volunteer) VALUES (:nim, :tanggal, :status) ON CONFLICT (nim) DO NOTHING RETURNING id_volunteer");
            $stmt->execute([
                ':nim' => $data['nim'], ':tanggal' => $data['tanggal_daftar'],
                ':status' => $data['status_volunteer']
            ]);
            $id = $stmt->fetchColumn();
            if ($id === false) {
                throw new RuntimeException('NIM tersebut sudah terdaftar sebagai volunteer.');
            }
            $conn->commit();
            header("Location: index.php?status=tambah&baru=" . rawurlencode($id), true, 303);
            exit;
        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = $e->getCode() === '23505'
                ? 'ID volunteer sudah digunakan. Periksa urutan ID di PostgreSQL.'
                : 'Gagal menyimpan data volunteer. Periksa data dan konfigurasi database.';
        } catch (RuntimeException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}
$esc = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Volunteer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container mt-5 mb-5" style="max-width: 750px;">
    <div class="card p-4">
        <h3>Tambah Data Volunteer</h3>
        <hr>
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= $esc($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label for="kode" class="form-label">ID Volunteer</label>
                <input id="kode" class="form-control bg-light" value="Dibuat otomatis saat data disimpan" readonly>
            </div>
            <div class="mb-3">
                <label for="nim" class="form-label">NIM</label>
                <input id="nim" class="form-control" value="<?= $esc($data['nim']) ?>" name="nim" maxlength="15" placeholder="Contoh: M0403251001" required>
                <small class="text-muted">Jika NIM sudah terdaftar, sistem memakai nama, kontak, dan angkatan dari data mahasiswa yang tersimpan.</small>
            </div>
                     <div class="mb-3">
                <label for="nama" class="form-label">
                    Nama Mahasiswa
                </label>

                <input id="nama"
                       type="text"
                       name="nama"
                       class="form-control"
                       maxlength="100"
                       value="<?= $esc($data['nama']) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label for="kontak" class="form-label">
                    Kontak
                </label>

                <input id="kontak"
                       type="tel"
                       name="kontak"
                       class="form-control"
                       maxlength="15"
                       value="<?= $esc($data['kontak']) ?>">
            </div>

            <div class="mb-3">
                <label for="angkatan" class="form-label">
                    Angkatan
                </label>

                <input id="angkatan"
                       type="number"
                       name="angkatan"
                       class="form-control"
                       min="2000"
                       max="2100"
                       placeholder="Contoh: 2025"
                       value="<?= $esc($data['angkatan']) ?>">
            </div>

            <div class="mb-3">
                <label for="tanggal" class="form-label">
                    Tanggal Daftar
                </label>

                <input id="tanggal"
                       type="date"
                       name="tanggal_daftar"
                       class="form-control"
                       value="<?= $esc($data['tanggal_daftar']) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label for="status" class="form-label">
                    Status Volunteer
                </label>

                <select id="status"
                        name="status_volunteer"
                        class="form-select"
                        required>

                    <option value="Aktif"
                        <?= $data['status_volunteer'] === 'Aktif'
                            ? 'selected' : '' ?>>
                        Aktif
                    </option>

                    <option value="Nonaktif"
                        <?= $data['status_volunteer'] === 'Nonaktif'
                            ? 'selected' : '' ?>>
                        Nonaktif
                    </option>

                </select>
            </div>

            <!-- Tombol Simpan dan Kembali -->

            <div class="mt-4 d-flex gap-2">

                <button type="submit"
                        class="btn btn-success">

                    Simpan Data

                </button>

                <a href="index.php"
                   class="btn btn-secondary">

                    Kembali

                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>