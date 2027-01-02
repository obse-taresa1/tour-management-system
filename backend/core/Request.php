<?php
declare(strict_types=1);

namespace Tour\Core;

final class Request
{
    public const MAX_BODY_BYTES = 1048576;
    private array $attributes = [];
    private array $params = [];

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private array $headers = [],
        private string $body = '',
        public readonly array $query = []
    ) {
        $this->headers = array_change_key_case($headers, CASE_LOWER);
    }

    public static function fromGlobals(?string $configuredBasePath): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $rawPath = parse_url($uri, PHP_URL_PATH);
        if (!is_string($rawPath) || !str_starts_with($rawPath, '/') || str_starts_with($rawPath, '//')
            || preg_match('/%(?![0-9a-fA-F]{2})/', $rawPath)) {
            throw new HttpException(400, 'invalid_path', 'Invalid request path.');
        }
        $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $base = $configuredBasePath ?? (basename($script) === 'index.php' ? dirname($script) : '');
        $base = rtrim(str_replace('\\', '/', $base), '/');
        if ($base === '.') {
            $base = '';
        }
        if ($base !== '' && !str_starts_with($base, '/')) {
            throw new \RuntimeException('Invalid application base path.');
        }
        if ($base !== '') {
            if ($rawPath !== $base && !str_starts_with($rawPath, $base . '/')) {
                throw new HttpException(404, 'not_found', 'Route not found.');
            }
            $rawPath = substr($rawPath, strlen($base)) ?: '/';
        }
        $segments = explode('/', $rawPath);
        foreach ($segments as &$segment) {
            $segment = rawurldecode($segment);
            if ($segment === '.' || $segment === '..' || str_contains($segment, '/')
                || str_contains($segment, '\\') || str_contains($segment, "\0")) {
                throw new HttpException(400, 'invalid_path', 'Invalid request path.');
            }
        }
        unset($segment);
        $path = rtrim(implode('/', $segments), '/') ?: '/';
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headers[str_replace('_', '-', substr($key, 5))] = (string) $value;
            }
        }
        foreach (['CONTENT_TYPE', 'CONTENT_LENGTH'] as $key) {
            if (isset($_SERVER[$key])) {
                $headers[str_replace('_', '-', $key)] = (string) $_SERVER[$key];
            }
        }
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > self::MAX_BODY_BYTES) {
            throw new HttpException(413, 'body_too_large', 'Request body is too large.');
        }
        $body = file_get_contents('php://input', false, null, 0, self::MAX_BODY_BYTES + 1);
        if ($body === false) {
            throw new \RuntimeException('Unable to read request body.');
        }
        if (strlen($body) > self::MAX_BODY_BYTES) {
            throw new HttpException(413, 'body_too_large', 'Request body is too large.');
        }
        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $path, $headers, $body, $_GET);
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function json(): array
    {
        $type = strtolower(trim(explode(';', $this->header('content-type') ?? '')[0]));
        if ($type !== 'application/json') {
            throw new HttpException(415, 'unsupported_media_type', 'Content-Type must be application/json.');
        }
        try {
            $object = json_decode($this->body, false, 512, JSON_THROW_ON_ERROR);
            if (!is_object($object)) {
                throw new HttpException(400, 'invalid_json', 'The JSON body must be an object.');
            }
            return json_decode($this->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new HttpException(400, 'invalid_json', 'Malformed JSON body.');
        }
    }

    public function withParams(array $params): self
    {
        $copy = clone $this;
        $copy->params = $params;
        return $copy;
    }

    public function param(string $name): ?string
    {
        return $this->params[$name] ?? null;
    }

    public function withAttribute(string $name, mixed $value): self
    {
        $copy = clone $this;
        $copy->attributes[$name] = $value;
        return $copy;
    }

    public function attribute(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }
}
