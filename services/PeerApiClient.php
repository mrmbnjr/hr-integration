<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/environment.php';

class PeerApiClient
{
    public function callTeam(string $team, string $path): array
    {
        $peersJson = (string) wms_env('INTEGRATION_PEERS', '{}');
        $peers = json_decode($peersJson, true);
        if (!is_array($peers)) {
            return $this->failure('INTEGRATION_PEERS must contain a valid JSON object.');
        }
        $peer = $peers[$team] ?? null;
        if (!is_array($peer) || empty($peer['url']) || empty($peer['key'])) {
            return $this->failure("No '$team' configuration in INTEGRATION_PEERS.");
        }

        if (
            $path === ''
            || str_starts_with($path, '//')
            || preg_match('/[\r\n]/', $path)
            || strpos($path, '://') !== false
        ) {
            return $this->failure('The API path must be relative to the configured peer URL.');
        }

        $url = rtrim((string) $peer['url'], '/') . '/' . ltrim($path, '/');
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        if (
            !isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || (!$local && $scheme !== 'https')
            || ($local && !in_array($scheme, ['http', 'https'], true))
        ) {
            return $this->failure('Peer URLs must use HTTPS except on localhost.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'X-API-Key: ' . (string) $peer['key'],
            ],
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($raw === false) {
            $message = curl_error($ch);
            curl_close($ch);
            return $this->failure('Could not connect: ' . $message, $status);
        }
        curl_close($ch);

        $body = json_decode((string) $raw, true);
        if (!is_array($body)) {
            return $this->failure("HTTP $status returned a non-JSON response.", $status);
        }
        if ($status !== 200) {
            return $this->failure((string) ($body['error'] ?? "HTTP $status"), $status);
        }

        return [
            'ok' => true,
            'status' => 200,
            'data' => $body['data'] ?? $body,
            'error' => null,
        ];
    }

    private function failure(string $message, int $status = 0): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'data' => null,
            'error' => $message,
        ];
    }
}
