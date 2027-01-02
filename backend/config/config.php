<?php
declare(strict_types=1);

// Environment variables override the optional private local configuration.
$localFile = __DIR__ . '/local.php';
$local = is_file($localFile) ? require $localFile : [];
if (!is_array($local)) {
    throw new RuntimeException('Invalid private configuration.');
}
$env = static function (string $key, mixed $fallback) use ($local): mixed {
    $value = getenv($key);
    return $value !== false ? $value : ($local[$key] ?? $fallback);
};
$environment = (string) $env('APP_ENV', 'production');
if (!in_array($environment, ['local', 'production'], true)) {
    throw new RuntimeException('Invalid application environment.');
}
$basePath = $env('APP_BASE_PATH', null);
if ($basePath !== null && ($basePath === '' || $basePath === '/')) {
    $basePath = '';
}
return [
    'app' => ['environment' => $environment, 'base_path' => $basePath],
    'database' => [
        'host' => (string) $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', 3306),
        'name' => (string) $env('DB_NAME', 'tour_management'),
        'user' => (string) $env('DB_USER', ''),
        'password' => (string) $env('DB_PASSWORD', ''),
    ],
    'external' => [
        'mode' => in_array($env('EXTERNAL_MODE', 'disabled'), ['disabled','mock','real'], true)
            && !($environment === 'production' && $env('EXTERNAL_MODE', 'disabled') === 'mock')
            ? $env('EXTERNAL_MODE', 'disabled') : 'disabled',
        'production' => $environment === 'production',
        'scenario' => (string) $env('EXTERNAL_MOCK_SCENARIO', 'success'),
        'connect_ms' => (int) $env('EXTERNAL_CONNECT_MS', 2000),
        'timeout_ms' => (int) $env('EXTERNAL_TIMEOUT_MS', 8000),
        'providers' => array_combine(['hotel','restaurant','taxi'], array_map(
            static fn ($name) => [
                'base_url' => (string) $env($name . '_API_BASE_URL', ''),
                'header_name' => (string) $env($name . '_API_HEADER_NAME', ''),
                'header_value' => (string) $env($name . '_API_HEADER_VALUE', ''),
            ], ['HOTEL','RESTAURANT','TAXI']
        )),
    ],
    'session' => ['secure' => $environment === 'production'],
];
