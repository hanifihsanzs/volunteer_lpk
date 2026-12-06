
<?php
require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: index.php");
    exit;

}

$id_kegiatan = $_POST['id_kegiatan'] ?? '';
$id_anak = $_POST['id_anak'] ?? '';

if ($id_kegiatan === '' || $id_anak === '') {

    header("Location: index.php");
    exit;

}

try {

    $sql = "DELETE FROM kehadiran
            WHERE id_kegiatan = :id_kegiatan
            AND id_anak = :id_anak";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':id_kegiatan' => $id_kegiatan,
        ':id_anak' => $id_anak
    ]);

    if ($stmt->rowCount() > 0) {

        header("Location: index.php?status=hapus");

    } else {

        header("Location: index.php?status=gagal");

    }

    exit;

} catch (PDOException $e) {

    header("Location: index.php?status=gagal");
    exit;

}
