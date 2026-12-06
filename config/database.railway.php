
<?php

date_default_timezone_set("Asia/Jakarta");

$host = getenv("PGHOST");
$port = getenv("PGPORT") ?: "5432";
$dbname = getenv("PGDATABASE");
$username = getenv("PGUSER");
$password = getenv("PGPASSWORD");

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

    http_response_code(500);

    die("Koneksi database gagal.");

}
