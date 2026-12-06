
<?php
require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: index.php");
    exit;

}

$id = $_POST['id'] ?? '';

if ($id === '') {

    header("Location: index.php");
    exit;

}

try {

    $sql = "DELETE FROM pengurus_lpk
            WHERE id_pengurus = :id";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':id' => $id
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
