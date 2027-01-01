<?php
declare(strict_types=1);

use Tour\Core\ErrorHandler;
use Tour\Core\Request;
use Tour\Core\Router;

ini_set('display_errors', '0');
try {
    $config = require __DIR__ . '/../backend/bootstrap.php';
    $request = Request::fromGlobals($config['app']['base_path']);
    $router = new Router();
    $register = require __DIR__ . '/../backend/routes/api.php';
    $register($router, $config);
    $response = $router->dispatch($request);
} catch (Throwable $error) {
    if (!class_exists(ErrorHandler::class)) {
        error_log('Tour API bootstrap failed.');
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo '{"error":{"code":"internal_error","message":"Internal server error."}}';
        exit;
    }
    $response = ErrorHandler::response($error);
}
$response->send(($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD');
