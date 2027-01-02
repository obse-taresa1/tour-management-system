<?php
declare(strict_types=1);

use Tour\Core\Router;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$config = require __DIR__ . '/../bootstrap.php';
$router = new Router();
$register = require __DIR__ . '/../routes/api.php';
$register($router, $config);
echo json_encode($router->definitions(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
