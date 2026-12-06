
<?php

$host = "localhost";
$port = "5432";
$dbname = "volunteer_lpk";
$username = "postgres";
$password = "PASSWORD_POSTGRESQL_KAMU";

try {

    $conn = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $username,
        $password
    );

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $conn->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    error_log($e->getMessage());

    die("Koneksi database gagal. Periksa konfigurasi PostgreSQL.");

}
