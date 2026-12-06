
<?php
require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: index.php");
    exit;

}

$nim = $_POST['nim'] ?? '';
$id_kegiatan = $_POST['id_kegiatan'] ?? '';

if ($nim === '' || $id_kegiatan === '') {

    header("Location: index.php");
    exit;

}

try {

    $sql = "DELETE FROM volunteer_kegiatan
            WHERE nim = :nim
            AND id_kegiatan = :id_kegiatan";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':nim' => $nim,
        ':id_kegiatan' => $id_kegiatan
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
