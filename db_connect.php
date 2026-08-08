<?php

echo "DB_CONNECT FILE IS LOADING<br>";

mysqli_report(MYSQLI_REPORT_OFF);

$host     = getenv("DB_HOST");
$user     = getenv("DB_USER");
$password = getenv("DB_PASS");
$database = getenv("DB_NAME");
$port     = getenv("DB_PORT");

echo "HOST: " . var_export($host, true) . "<br>";
echo "PORT: " . var_export($port, true) . "<br>";

$ca_cert = __DIR__ . "/ca.pem";

$conn = mysqli_init();

if (!$conn) {
    die("MySQL initialization failed");
}

mysqli_ssl_set(
    $conn,
    NULL,
    NULL,
    $ca_cert,
    NULL,
    NULL
);

$success = mysqli_real_connect(
    $conn,
    $host,
    $user,
    $password,
    $database,
    (int) $port,
    NULL,
    MYSQLI_CLIENT_SSL
);

if (!$success) {
    die("Database connection failed: " . mysqli_connect_error());
}

echo "DB CONNECTED SUCCESSFULLY<br>";

$conn->set_charset("utf8mb4");

?>