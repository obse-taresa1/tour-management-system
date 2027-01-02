<?php
declare(strict_types=1);
namespace Tour\Integrations;

use Tour\Core\HttpException;

final class HttpClient
{
    public function __construct(
        private string $baseUrl,
        private array $headers = [],
        private int $connectMs = 2000,
        private int $timeoutMs = 8000,
        private bool $production = true
    ) {
        $url = parse_url($baseUrl);
        if (!$url || empty($url['host']) || !in_array($url['scheme'] ?? '', ['http','https'], true)
            || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])
            || ($production && $url['scheme'] !== 'https') || $connectMs < 1 || $timeoutMs < $connectMs) {
            throw new HttpException(503, 'external_configuration', 'External service is not configured.');
        }
    }

    public function request(string $method, string $path, array $query = [], ?array $body = null): array
    {
        $method = strtoupper($method);
        $decoded = rawurldecode($path);
        if (!in_array($method, ['GET','POST','PUT','PATCH','DELETE'], true)
            || $path === '' || str_starts_with($path, '/') || str_contains($decoded, '\\')
            || preg_match('~(^|/)\.\.?(/|$)|[?#\x00-\x20]|://~', $decoded)
            || ($method === 'GET' && $body !== null)) {
            throw new HttpException(500, 'external_contract', 'External service contract is invalid.');
        }
        if (!extension_loaded('curl')) {
            throw new HttpException(503, 'external_unavailable', 'External service is unavailable.');
        }
        $headers = ['Accept: application/json'];
        foreach ($this->headers as $name => $value) {
            if (!is_string($name) || !preg_match('/^[A-Za-z0-9-]+$/D', $name)
                || !is_string($value) || preg_match('/[\r\n\x00]/', $value)
                || in_array(strtolower($name), ['host','content-length','connection'], true)) {
                throw new HttpException(503, 'external_configuration', 'External service is not configured.');
            }
            $headers[] = $name . ': ' . $value;
        }
        $url = rtrim($this->baseUrl, '/') . '/' . $path;
        if ($query) { $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986); }
        $encoded = null;
        if ($body !== null) {
            try { $encoded = json_encode($body, JSON_THROW_ON_ERROR); }
            catch (\JsonException) { throw new HttpException(422, 'invalid_request', 'Invalid request data.'); }
            $headers[] = 'Content-Type: application/json';
        }
        $handle = curl_init($url);
        if ($handle === false) { throw new HttpException(503, 'external_unavailable', 'External service is unavailable.'); }
        $response = '';
        $oversize = false;
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT_MS => $this->connectMs, CURLOPT_TIMEOUT_MS => $this->timeoutMs,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$response, &$oversize): int {
                if (strlen($response) + strlen($chunk) > 1048576) { $oversize = true; return 0; }
                $response .= $chunk;
                return strlen($chunk);
            }
        ]);
        if ($encoded !== null) { curl_setopt($handle, CURLOPT_POSTFIELDS, $encoded); }
        $ok = curl_exec($handle);
        $errno = curl_errno($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);
        if ($oversize) { $this->fail('response_size', 502, 'external_invalid_response', 'Invalid external service response.'); }
        if ($ok === false) {
            if ($errno === CURLE_OPERATION_TIMEDOUT) { $this->fail('timeout', 504, 'external_timeout', 'External service timed out.'); }
            $this->fail('network', 503, 'external_unavailable', 'External service is unavailable.');
        }
        if ($status < 200 || $status >= 300) {
            $this->fail('http_' . $status, 502, 'external_error', 'External service could not complete the request.');
        }
        try { $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { $data = null; }
        if (!is_array($data)) { $this->fail('invalid_json', 502, 'external_invalid_response', 'Invalid external service response.'); }
        return $data;
    }

    private function fail(string $category, int $status, string $code, string $message): never
    {
        // No URLs, headers, payloads or provider error bodies are logged.
        error_log('External HTTP failure: ' . $category);
        throw new HttpException($status, $code, $message);
    }
}
