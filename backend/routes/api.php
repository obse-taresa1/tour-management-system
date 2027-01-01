<?php
declare(strict_types=1);

use Tour\Controllers\HealthController;
use Tour\Core\Router;
use Tour\Services\HealthService;

return static function (Router $router): void {
    $health = new HealthController(new HealthService());
    $router->add('GET', '/api/health', [$health, 'show']);
};
