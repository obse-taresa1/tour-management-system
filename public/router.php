<?php
declare(strict_types=1);

// Development server only. Apache serves the frontend through public/.htaccess.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if ($path === '/') { $path = '/index.html'; }
if (in_array($path, ['/index.html', '/tourist.html'], true) || preg_match('~^/assets/(?:css|js|img)/[a-zA-Z0-9_.-]+$~D', $path)) {
    $file = realpath(__DIR__ . $path);
    if ($file !== false && strncasecmp($file, __DIR__ . DIRECTORY_SEPARATOR, strlen(__DIR__) + 1) === 0 && is_file($file)) {
        $types = ['html' => 'text/html; charset=utf-8', 'css' => 'text/css; charset=utf-8',
            'js' => 'text/javascript; charset=utf-8', 'svg' => 'image/svg+xml'];
        $type = $types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
        if ($type !== null) {
            header('Content-Type: ' . $type);
            readfile($file);
            return true;
        }
    }
}
require __DIR__ . '/index.php';
