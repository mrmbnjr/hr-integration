<?php

$host = "localhost";
$username = "root";
$password = "fb_123";
$database = "ram_yum_wms";

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);

if ($conn->connect_error) {
    die(json_encode([
        "error" => "Database connection failed",
        "message" => $conn->connect_error,
        "code" => $conn->connect_errno
    ]));
}

$conn->set_charset("utf8mb4");

?>