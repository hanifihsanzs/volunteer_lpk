
<?php
require_once "../config/database.php";

// Hanya menerima request POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: index.php");
    exit;

}

$id_pengurus = $_POST['id_pengurus'] ?? '';

$id_orangtua = $_POST['id_orangtua'] ?? '';

if ($id_pengurus === '' || $id_orangtua === '') {

    header("Location: index.php");
    exit;

}

try {

    $sql = "DELETE FROM pengurus_orangtua

            WHERE id_pengurus = :id_pengurus

            AND id_orangtua = :id_orangtua";

    $stmt = $conn->prepare($sql);

    $stmt->execute([

        ':id_pengurus' => $id_pengurus,

        ':id_orangtua' => $id_orangtua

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
