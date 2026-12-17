<?php

require_once __DIR__ . '/environment.php';

$host = wms_env('DB_HOST', 'localhost');
$username = wms_env('DB_USER', '');
$password = wms_env('DB_PASSWORD', '');
$database = wms_env('DB_NAME', '');
$port = (int) wms_env('DB_PORT', '3306');

if ($username === '' || $database === '' || $port < 1 || $port > 65535) {
    error_log('Database configuration is incomplete.');
    http_response_code(500);
    exit('Database configuration is incomplete.');
}

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database,
    $port
);

if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('Database connection failed.');
}

$conn->set_charset('utf8mb4');
