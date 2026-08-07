<?php

mysqli_report(MYSQLI_REPORT_OFF);

$host     = getenv("DB_HOST");
$user     = getenv("DB_USER");
$password = getenv("DB_PASSWORD");
$database = getenv("DB_NAME");
$port     = getenv("DB_PORT");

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

$conn->set_charset("utf8mb4");

?><?php

mysqli_report(MYSQLI_REPORT_OFF);

$host     = getenv("DB_HOST");
$user     = getenv("DB_USER");
$password = getenv("DB_PASSWORD");
$database = getenv("DB_NAME");
$port     = getenv("DB_PORT");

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

$conn->set_charset("utf8mb4");

?>