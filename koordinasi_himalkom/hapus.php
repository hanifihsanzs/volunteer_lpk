
<?php
require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: index.php");
    exit;

}

$nim = $_POST['nim'] ?? '';

$id_pengurus = $_POST['id_pengurus'] ?? '';

if ($nim === '' || $id_pengurus === '') {

    header("Location: index.php");
    exit;

}

try {

    $sql = "DELETE FROM mahasiswa_himalkom_pengurus

            WHERE nim = :nim

            AND id_pengurus = :id_pengurus";

    $stmt = $conn->prepare($sql);

    $stmt->execute([

        ':nim' => $nim,

        ':id_pengurus' => $id_pengurus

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
