<?php
require_once __DIR__ . "/../config/database.php";
date_default_timezone_set('Asia/Jakarta');
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$error = "";
$nim = $_GET['nim'] ?? '';
if (!is_string($nim) || trim($nim) === '') {
    header("Location: index.php");
    exit;
}
$stmt = $conn->prepare("SELECT v.id_volunteer, m.nim, m.nama, m.kontak, m.angkatan,
                              v.tanggal_daftar, v.status_volunteer
                       FROM mahasiswa m JOIN mahasiswa_volunteer v ON v.nim = m.nim
                       WHERE m.nim = :nim");
$stmt->execute([':nim' => $nim]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$data) {
    http_response_code(404);
    exit("Data volunteer tidak ditemukan.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['nama', 'kontak', 'angkatan', 'tanggal_daftar', 'status_volunteer'] as $field) {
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
            $stmt = $conn->prepare("UPDATE mahasiswa SET nama = :nama, kontak = :kontak, angkatan = :angkatan WHERE nim = :nim");
            $stmt->execute([
                ':nim' => $data['nim'], ':nama' => $data['nama'],
                ':kontak' => $data['kontak'] === '' ? null : $data['kontak'],
                ':angkatan' => $tahun === '' ? null : (int)$tahun
            ]);

            $stmt = $conn->prepare("UPDATE mahasiswa_volunteer SET tanggal_daftar = :tanggal, status_volunteer = :status WHERE nim = :nim RETURNING id_volunteer");
            $stmt->execute([
                ':nim' => $data['nim'], ':tanggal' => $data['tanggal_daftar'],
                ':status' => $data['status_volunteer']
            ]);
            $id = $stmt->fetchColumn();
            if ($id === false) {
                throw new RuntimeException('Data volunteer sudah tidak tersedia.');
            }
            $conn->commit();
            header("Location: index.php?status=edit", true, 303);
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
    <title>Edit Volunteer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container mt-5 mb-5" style="max-width: 750px;">
    <div class="card p-4">
        <h3>Edit Data Volunteer</h3>
        <hr>
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= $esc($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label for="kode" class="form-label">ID Volunteer</label>