
<?php
require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: index.php");
    exit;

}

$nim = $_POST['nim'] ?? '';

if ($nim === '') {

    header("Location: index.php");
    exit;

}

try {

    // Hanya menghapus keanggotaan HIMALKOM
    $sql = "DELETE FROM mahasiswa_himalkom
            WHERE nim = :nim";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':nim' => $nim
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
