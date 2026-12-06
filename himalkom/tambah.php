
<?php
require_once "../config/database.php";

$error = "";

$mode = "baru";
$nim = "";
$nim_terdaftar = "";
$nama = "";
$kontak = "";
$angkatan = "";
$jabatan = "";
$periode = "";

// Mengambil mahasiswa yang belum menjadi anggota HIMALKOM
$mahasiswa = $conn->query(
    "SELECT m.nim, m.nama
     FROM mahasiswa m
     WHERE NOT EXISTS (
         SELECT 1
         FROM mahasiswa_himalkom mh
         WHERE mh.nim = m.nim
     )
     ORDER BY m.nama ASC"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $mode = $_POST['mode'] ?? 'baru';

    $nim = trim($_POST['nim'] ?? '');
    $nim_terdaftar = trim($_POST['nim_terdaftar'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');
    $angkatan = trim($_POST['angkatan'] ?? '');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $periode = trim($_POST['periode_kepengurusan'] ?? '');

    if (!in_array($mode, ['baru', 'terdaftar'], true)) {

        $error = "Pilihan jenis mahasiswa tidak valid.";

    } elseif ($jabatan === '' || $periode === '') {

        $error = "Jabatan dan periode kepengurusan wajib diisi.";

    } elseif (mb_strlen($jabatan) > 50) {

        $error = "Jabatan maksimal 50 karakter.";

    } elseif (!preg_match('/^[0-9]{4}\/[0-9]{4}$/', $periode)) {

        $error = "Format periode harus YYYY/YYYY, contoh 2026/2027.";

    } elseif ($mode === 'baru' && ($nim === '' || $nama === '')) {

        $error = "NIM dan nama mahasiswa wajib diisi.";

    } elseif (
        $mode === 'baru' &&
        (
            mb_strlen($nim) > 15 ||
            mb_strlen($nama) > 100 ||
            mb_strlen($kontak) > 15
        )
    ) {

        $error = "Panjang data melebihi batas yang diperbolehkan.";

    } elseif (
        $mode === 'baru' &&
        $angkatan !== '' &&
        (
            !ctype_digit($angkatan) ||
            (int)$angkatan < 2000 ||
            (int)$angkatan > 2100
        )
    ) {

        $error = "Angkatan harus berada antara tahun 2000 dan 2100.";

    } elseif ($mode === 'terdaftar' && $nim_terdaftar === '') {

        $error = "Silakan pilih mahasiswa yang sudah terdaftar.";

    } else {

        try {

            // Memulai transaksi
            $conn->beginTransaction();

            if ($mode === 'baru') {

                // INSERT ke tabel superclass
                $sql = "INSERT INTO mahasiswa
                        (nim, nama, kontak, angkatan)
                        VALUES
                        (:nim, :nama, :kontak, :angkatan)";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ':nim' => $nim,
                    ':nama' => $nama,
                    ':kontak' => $kontak === '' ? null : $kontak,
                    ':angkatan' => $angkatan === ''
                        ? null : (int)$angkatan
                ]);

                $nim_final = $nim;

            } else {

                // Menggunakan mahasiswa yang sudah ada
                $nim_final = $nim_terdaftar;

            }

            // INSERT ke tabel subclass
            $sql = "INSERT INTO mahasiswa_himalkom
                    (nim, jabatan, periode_kepengurusan)
                    VALUES
                    (:nim, :jabatan, :periode)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':nim' => $nim_final,
                ':jabatan' => $jabatan,
                ':periode' => $periode
            ]);

            // Menyimpan seluruh transaksi
            $conn->commit();

            header("Location: index.php?status=tambah");
            exit;

        } catch (PDOException $e) {

            // Membatalkan transaksi apabila gagal
            if ($conn->inTransaction()) {

                $conn->rollBack();

            }

            if ($e->getCode() === '23505') {

                $error = "NIM sudah terdaftar. Jika mahasiswa sudah ada, gunakan pilihan Mahasiswa Terdaftar. Jika sudah menjadi anggota HIMALKOM, gunakan menu Edit.";

            } elseif ($e->getCode() === '23503') {

                $error = "Mahasiswa yang dipilih tidak ditemukan.";

            } else {

                $error = "Gagal menambahkan mahasiswa HIMALKOM.";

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

    <title>Tambah Mahasiswa HIMALKOM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/style.css">

</head>
<body>

<div class="container mt-5 mb-5" style="max-width: 750px;">

    <div class="card p-4">

        <h3>Tambah Mahasiswa HIMALKOM</h3>
        <hr>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label">
                    Jenis Mahasiswa
                </label>

                <select name="mode"
                        id="mode"
                        class="form-select"
                        onchange="ubahMode()">

                    <option value="baru"
                        <?= $mode === 'baru' ? 'selected' : '' ?>>

                        Mahasiswa Baru

                    </option>

                    <option value="terdaftar"
                        <?= $mode === 'terdaftar' ? 'selected' : '' ?>>

                        Mahasiswa Terdaftar

                    </option>

                </select>

            </div>

            <!-- Form mahasiswa baru -->

            <div id="form_baru">

                <h5 class="mt-4">Identitas Mahasiswa</h5>
                <hr>

                <div class="mb-3">

                    <label class="form-label">NIM</label>

                    <input type="text"
                           name="nim"
                           id="nim"
                           class="form-control"
                           maxlength="15"
                           placeholder="Masukkan NIM"
                           value="<?= htmlspecialchars($nim) ?>">

                </div>

                <div class="mb-3">

                    <label class="form-label">
                        Nama Mahasiswa
                    </label>

                    <input type="text"
                           name="nama"
                           id="nama"
                           class="form-control"
                           maxlength="100"
                           placeholder="Masukkan nama lengkap"
                           value="<?= htmlspecialchars($nama) ?>">

                </div>

                <div class="mb-3">

                    <label class="form-label">Kontak</label>

                    <input type="tel"
                           name="kontak"
                           class="form-control"
                           maxlength="15"
                           placeholder="Contoh: 081234567890"
                           value="<?= htmlspecialchars($kontak) ?>">

                </div>

                <div class="mb-3">

                    <label class="form-label">Angkatan</label>

                    <input type="number"
                           name="angkatan"
                           class="form-control"
                           min="2000"
                           max="2100"
                           placeholder="Contoh: 2025"
                           value="<?= htmlspecialchars($angkatan) ?>">

                </div>

            </div>

            <!-- Form mahasiswa terdaftar -->

            <div id="form_terdaftar" style="display: none;">

                <div class="mb-3">

                    <label class="form-label">
                        Pilih Mahasiswa
                    </label>

                    <select name="nim_terdaftar"
                            id="nim_terdaftar"
                            class="form-select">

                        <option value="">
                            -- Pilih Mahasiswa --
                        </option>

                        <?php foreach ($mahasiswa as $row): ?>

                            <option
                                value="<?= htmlspecialchars($row['nim']) ?>"
                                <?= $nim_terdaftar === $row['nim']
                                    ? 'selected' : '' ?>>

                                <?= htmlspecialchars($row['nim']) ?>
                                -
                                <?= htmlspecialchars($row['nama']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <small class="text-muted">

                        Hanya mahasiswa yang belum menjadi anggota
                        HIMALKOM yang ditampilkan.

                    </small>

                </div>

                <?php if (empty($mahasiswa)): ?>

                    <div class="alert alert-warning">

                        Tidak ada mahasiswa terdaftar yang tersedia.

                    </div>

                <?php endif; ?>

            </div>

            <!-- Data kepengurusan -->

            <h5 class="mt-4">Data Kepengurusan HIMALKOM</h5>
            <hr>

            <div class="mb-3">

                <label class="form-label">Jabatan</label>

                <input type="text"
                       name="jabatan"
                       class="form-control"
                       maxlength="50"
                       placeholder="Contoh: Anggota"
                       value="<?= htmlspecialchars($jabatan) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Periode Kepengurusan
                </label>

                <input type="text"
                       name="periode_kepengurusan"
                       class="form-control"
                       maxlength="9"
                       pattern="[0-9]{4}/[0-9]{4}"
                       placeholder="Contoh: 2026/2027"
                       value="<?= htmlspecialchars($periode) ?>"
                       required>

                <small class="text-muted">
                    Gunakan format YYYY/YYYY.
                </small>

            </div>

            <button type="submit" class="btn btn-success">
                Simpan Data
            </button>

            <a href="index.php" class="btn btn-secondary">
                Kembali
            </a>

        </form>

    </div>

</div>

<script>

function ubahMode() {

    const mode = document.getElementById("mode").value;

    const formBaru = document.getElementById("form_baru");

    const formTerdaftar =
        document.getElementById("form_terdaftar");

    const mahasiswaBaru = mode === "baru";

    formBaru.style.display =
        mahasiswaBaru ? "block" : "none";

    formTerdaftar.style.display =
        mahasiswaBaru ? "none" : "block";

    formBaru.querySelectorAll("input").forEach(function(input) {

        input.disabled = !mahasiswaBaru;

    });

    document.getElementById("nim").required = mahasiswaBaru;

    document.getElementById("nama").required = mahasiswaBaru;

    document.getElementById("nim_terdaftar").disabled =
        mahasiswaBaru;

    document.getElementById("nim_terdaftar").required =
        !mahasiswaBaru;

}

ubahMode();

</script>

</body>
</html>
