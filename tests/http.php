<?php
declare(strict_types=1);

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
function request(string $url, string $method = 'GET'): array
{
    $context = stream_context_create(['http' => [
        'method' => $method, 'ignore_errors' => true, 'timeout' => 10,
    ]]);
    $body = file_get_contents($url, false, $context);
    $headers = $http_response_header ?? [];
    if (!isset($headers[0]) || !preg_match('~\s(\d{3})\s~', $headers[0], $match)) {
        throw new RuntimeException('HTTP request failed.');
    }
    return [(int) $match[1], $body, $headers];
}
function checkHttp(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}
[$status, $body] = request($base . '/api/health?test=1');
checkHttp($status === 200 && json_decode($body, true)['data']['status'] === 'ok', 'Health failed.');
[$status, $body] = request($base . '/api/missing');
checkHttp($status === 404 && json_decode($body, true)['error']['code'] === 'not_found', '404 failed.');
[$status, $body, $headers] = request($base . '/api/health', 'POST');
checkHttp($status === 405 && json_decode($body, true)['error']['code'] === 'method_not_allowed', '405 failed.');
checkHttp(count(array_filter($headers, static fn ($h) => stripos($h, 'Allow:') === 0)) > 0, 'Allow header missing.');
[$status, $body] = request($base . '/api/health', 'HEAD');
checkHttp($status === 200 && $body === '', 'HEAD failed.');
echo "HTTP routing tests passed.\n";
