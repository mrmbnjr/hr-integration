<?php

session_start();
require_once __DIR__ . '/../config/environment.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SESSION['authenticated'] ?? false) !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

$apiKey = wms_env('WEATHER_API_KEY', '');
if ($apiKey === '') {
    http_response_code(503);
    echo json_encode(['error' => 'Weather service is not configured']);
    exit;
}

$lat = $_GET['lat'] ?? null;
$lon = $_GET['lon'] ?? null;
$location = $_GET['location'] ?? null;

if (is_string($location) && trim($location) !== '' && strlen($location) <= 120) {
    $query = trim($location);
} elseif (
    is_string($lat)
    && is_string($lon)
    && is_numeric($lat)
    && is_numeric($lon)
    && (float) $lat >= -90
    && (float) $lat <= 90
    && (float) $lon >= -180
    && (float) $lon <= 180
) {
    $query = $lat . ',' . $lon;
} else {
    http_response_code(400);
    echo json_encode(['error' => 'A valid location or coordinate pair is required']);
    exit;
}

$url = 'https://api.weatherapi.com/v1/forecast.json?'
    . http_build_query([
        'key' => $apiKey,
        'q' => $query,
        'days' => 7,
        'aqi' => 'no',
        'alerts' => 'yes',
    ]);

$curl = curl_init($url);
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_CONNECTTIMEOUT => 5,
]);

$result = curl_exec($curl);
$httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
if ($result === false) {
    error_log('Weather API request failed: ' . curl_error($curl));
    curl_close($curl);
    http_response_code(502);
    echo json_encode(['error' => 'Weather service request failed']);
    exit;
}
curl_close($curl);

if ($httpCode !== 200) {
    http_response_code(502);
    echo json_encode(['error' => 'Weather service returned an error']);
    exit;
}

echo $result;
