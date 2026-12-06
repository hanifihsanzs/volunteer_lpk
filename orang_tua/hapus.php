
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

    $sql = "DELETE FROM orang_tua
            WHERE id_orangtua = :id";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $id]);

    header("Location: index.php?status=hapus");
    exit;

} catch (PDOException $e) {

    if ($e->getCode() === '23503') {
        $pesan = "Data tidak dapat dihapus karena masih terhubung dengan tabel lain.";
    } else {
        $pesan = "Terjadi kesalahan saat menghapus data.";
    }

    echo "<script>
        alert(" . json_encode($pesan) . ");
        window.location.href = 'index.php';
    </script>";
}
?>
