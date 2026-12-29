<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Cloudflare D1 REST API client (/query endpoint) with parameterized SQLite bindings,
 * atomic batch() execution, cURL primary transport, and TLS stream fallback.
 */
class D1Client
{
    private string $accountId;
    private string $apiToken;
    private string $databaseId;
    private string $endpoint;
    private int $lastInsertId = 0;
    private int $lastChanges = 0;

    public function __construct(?string $accountId = null, ?string $apiToken = null, ?string $databaseId = null)
    {
        $this->accountId = $accountId ?? envVar('CF_ACCOUNT_ID', 'CLOUDFLARE_ACCOUNT_ID');
        $this->apiToken = $apiToken ?? envVar('CF_API_TOKEN', 'CLOUDFLARE_API_TOKEN');
        $this->databaseId = $databaseId ?? envVar('CF_D1_DATABASE_ID', 'CLOUDFLARE_D1_DATABASE_ID');

        if ($this->accountId === '' || $this->apiToken === '' || $this->databaseId === '') {
            throw new RuntimeException('Cloudflare D1 credentials are not configured in environment.');
        }

        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    /**
     * Execute a single parameterized SQL query against Cloudflare D1.
     *
     * @param string $sql
     * @param array<int, mixed> $params
     * @return array{results: array<int, array<string, mixed>>, meta: array<string, mixed>, success: bool}
     */
    public function query(string $sql, array $params = []): array
    {
        $payload = ['sql' => $sql];
        if (!empty($params)) {
            $payload['params'] = array_values($params);
        }

        $decoded = $this->request($payload);
        $first = $decoded['result'][0] ?? null;
        if (!is_array($first) || empty($first['success'])) {
            throw new RuntimeException('Unexpected D1 query response.');
        }

        $meta = is_array($first['meta'] ?? null) ? $first['meta'] : [];
        $this->lastInsertId = (int) ($meta['last_row_id'] ?? 0);
        $this->lastChanges = (int) ($meta['changes'] ?? 0);

        return [
            'results' => is_array($first['results'] ?? null) ? $first['results'] : [],
            'meta' => $meta,
            'success' => true,
        ];
    }

    /**
     * Execute multiple parameterized statements atomically using D1 batch API.
     *
     * @param array<int, array{sql: string, params?: array<int, mixed>}> $statements
     * @return array<int, array<string, mixed>>
     */
    public function batch(array $statements): array
    {
        if (empty($statements)) {
            return [];
        }

        $batchPayload = [];
        foreach ($statements as $stmt) {
            $entry = ['sql' => (string) ($stmt['sql'] ?? '')];
            if (!empty($stmt['params']) && is_array($stmt['params'])) {
                $entry['params'] = array_values($stmt['params']);
            }
            $batchPayload[] = $entry;
        }

        $decoded = $this->request(['batch' => $batchPayload]);
        $results = $decoded['result'] ?? [];
        if (!is_array($results)) {
            throw new RuntimeException('Unexpected D1 batch response.');
        }

        $last = end($results);
        if (is_array($last) && is_array($last['meta'] ?? null)) {
            $this->lastInsertId = (int) ($last['meta']['last_row_id'] ?? 0);
            $this->lastChanges = (int) ($last['meta']['changes'] ?? 0);
        }

        return $results;
    }

    /**
     * Fetch all rows from a SELECT query.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)['results'];
    }

    /**
     * Fetch the first row from a SELECT query, or null if empty.
     *
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? null;
    }

    /**
     * Execute an INSERT, UPDATE, or DELETE query and return affected row count.
     */
    public function execute(string $sql, array $params = []): int
    {
        $res = $this->query($sql, $params);
        return (int) ($res['meta']['changes'] ?? 0);
    }

    public function lastInsertId(): int
    {
        return $this->lastInsertId;
    }

    public function lastChanges(): int
    {
        return $this->lastChanges;
    }

    /**
     * Verify connectivity to Cloudflare D1.
     */
    public function ping(): bool
    {
        $row = $this->fetchOne('SELECT 1 AS ok');
        return isset($row['ok']) && (int) $row['ok'] === 1;
    }

    /**
     * Send JSON payload to Cloudflare D1 REST API via cURL or TLS stream fallback.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function request(array $payload): array
    {
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($jsonBody === false) {
            throw new RuntimeException('Failed to encode D1 request payload.');
        }

        if (function_exists('curl_init') && extension_loaded('curl')) {
            [$statusCode, $rawResponse] = $this->sendWithCurl($jsonBody);
        } else {
            [$statusCode, $rawResponse] = $this->sendWithStream($jsonBody);
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Invalid JSON response from Cloudflare D1 (HTTP {$statusCode}).");
        }

        if ($statusCode >= 400 || empty($decoded['success'])) {
            $errMsg = 'Cloudflare D1 request failed.';
            if (!empty($decoded['errors'][0]['message'])) {
                $errMsg = (string) $decoded['errors'][0]['message'];
            }
            throw new RuntimeException($errMsg . " (HTTP {$statusCode})");
        }

        return $decoded;
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function sendWithCurl(string $jsonBody): array
    {
        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL for D1 request.');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS => $jsonBody,
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('D1 transport error: ' . ($curlError !== '' ? $curlError : 'cURL failed'));
        }

        return [$statusCode, (string) $response];
    }

    /**
     * TLS-verified file_get_contents stream fallback when cURL is unavailable.
     *
     * @return array{0: int, 1: string}
     */
    private function sendWithStream(string $jsonBody): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", [
                    'Authorization: Bearer ' . $this->apiToken,
                    'Content-Type: application/json',
                    'Accept: application/json',
                ]),
                'content' => $jsonBody,
                'timeout' => 15,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $response = @file_get_contents($this->endpoint, false, $context);
        if ($response === false) {
            throw new RuntimeException('D1 stream transport failed.');
        }

        $statusCode = 200;
        if (!empty($http_response_header[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $http_response_header[0], $m)) {
            $statusCode = (int) $m[1];
        }

        return [$statusCode, $response];
    }
}
