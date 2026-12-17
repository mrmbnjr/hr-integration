<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../services/PeerApiClient.php';

$peersJson = (string) wms_env('INTEGRATION_PEERS', '{}');
$peers = json_decode($peersJson, true);
if (!is_array($peers)) {
    fwrite(STDERR, "INTEGRATION_PEERS must contain a valid JSON object.\n");
    exit(2);
}
$client = new PeerApiClient();

if (isset($argv[1], $argv[2])) {
    $result = $client->callTeam((string) $argv[1], (string) $argv[2]);
    fwrite(
        $result['ok'] ? STDOUT : STDERR,
        $result['ok']
            ? json_encode($result['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"
            : "FAILED: {$result['error']}\n"
    );
    exit($result['ok'] ? 0 : 1);
}

if ($peers === []) {
    fwrite(STDOUT, "No peer systems configured in INTEGRATION_PEERS.\n");
    exit(0);
}

$failed = false;
foreach (array_keys($peers) as $team) {
    $result = $client->callTeam((string) $team, 'health');
    fwrite(
        $result['ok'] ? STDOUT : STDERR,
        str_pad((string) $team, 12)
            . ($result['ok'] ? "CONNECTED\n" : "FAILED - {$result['error']}\n")
    );
    $failed = $failed || !$result['ok'];
}
exit($failed ? 1 : 0);
