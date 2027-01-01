<?php
declare(strict_types=1);

use Tour\Controllers\AuthController;
use Tour\Controllers\HealthController;
use Tour\Core\Database;
use Tour\Core\Router;
use Tour\Core\Session;
use Tour\Middleware\AuthMiddleware;
use Tour\Middleware\CsrfMiddleware;
use Tour\Middleware\RoleMiddleware;
use Tour\Models\User;
use Tour\Services\AuthService;
use Tour\Services\HealthService;

return static function (Router $router, array $config): void {
    $database = new Database($config['database']);
    $session = new Session($config['session']['secure'], $config['app']['base_path'] ?: '/');
    $users = new User($database);
    $controller = new AuthController(new AuthService($database, $users), $session, $users);
    $auth = new AuthMiddleware($session, $users);
    $csrf = new CsrfMiddleware($session);
    $admin = new RoleMiddleware(['admin']);
    $health = new HealthController(new HealthService());

    $router->add('GET', '/api/health', [$health, 'show']);
    $router->add('GET', '/api/auth/csrf', [$controller, 'csrf']);
    $router->add('POST', '/api/auth/register', [$controller, 'register'], [$csrf]);
    $router->add('POST', '/api/auth/login', [$controller, 'login'], [$csrf]);
    $router->add('POST', '/api/auth/logout', [$controller, 'logout'], [$auth, $csrf]);
    $router->add('GET', '/api/auth/me', [$controller, 'me'], [$auth]);
    $router->add('PATCH', '/api/auth/profile', [$controller, 'profile'], [$auth, $csrf]);
    $router->add('PATCH', '/api/auth/password', [$controller, 'password'], [$auth, $csrf]);
    $router->add('GET', '/api/users', [$controller, 'users'], [$auth, $admin]);
    $router->add('PATCH', '/api/users/:id/role', [$controller, 'role'], [$auth, $admin, $csrf]);
    $router->add('PATCH', '/api/users/:id/status', [$controller, 'active'], [$auth, $admin, $csrf]);
};
