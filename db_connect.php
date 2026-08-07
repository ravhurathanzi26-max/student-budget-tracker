<?php

mysqli_report(MYSQLI_REPORT_OFF);

$host = getenv("mysql-150ccb7f-studentbudgettracker.h.aivencloud.com");
$user = getenv("avnadmin");
$password = getenv("AVNS_OT8F6I2RUXnDGwBYSct");
$database = getenv("defaultdb");
$port = getenv("14321");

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
    $port,
    NULL,
    MYSQLI_CLIENT_SSL
);

if (!$success) {
    die("Database connection failed: " . mysqli_connect_error());
}

$conn->set_charset("utf8mb4");

?>