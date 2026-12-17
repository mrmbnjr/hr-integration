<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$allowedScopes = [
    'attendance_summary',
    'attendance_details',
    'leave_balances',
    'leave_requests',
    'schedules',
];
$team = strtolower(trim((string) ($argv[1] ?? '')));
$scopes = preg_split('/[\s,]+/', implode(' ', array_slice($argv, 2)), -1, PREG_SPLIT_NO_EMPTY);

if (
    !preg_match('/^[a-z0-9][a-z0-9_-]{0,29}$/', $team)
    || !$scopes
    || array_diff($scopes, $allowedScopes)
) {
    fwrite(
        STDERR,
        "Usage: php tools/make_api_key.php <team> <permissions>\n"
            . 'Permissions: ' . implode(', ', $allowedScopes) . "\n"
    );
    exit(2);
}

require_once __DIR__ . '/../config/database.php';

$key = bin2hex(random_bytes(32));
$keyHash = hash('sha256', $key);
$scopeList = implode(',', array_values(array_unique($scopes)));
$stmt = $conn->prepare(
    'INSERT INTO wms_api_clients (team_code, key_hash, scopes)
     VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE
        key_hash = VALUES(key_hash),
        scopes = VALUES(scopes),
        is_active = 1'
);
if (!$stmt) {
    throw new RuntimeException('Could not prepare API key update.');
}
$stmt->bind_param('sss', $team, $keyHash, $scopeList);
if (!$stmt->execute()) {
    throw new RuntimeException('Could not save API client.');
}
$stmt->close();

fwrite(STDOUT, "API key for $team (shown only once; share it privately):\n$key\n");
