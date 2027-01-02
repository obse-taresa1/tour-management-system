<?php
declare(strict_types=1);

use Tour\Controllers\AuthController;
use Tour\Controllers\ExternalController;
use Tour\Integrations\ExternalGateway;
use Tour\Controllers\ManagementController;
use Tour\Services\ManagementService;
use Tour\Controllers\BookingController;
use Tour\Controllers\GuideController;
use Tour\Controllers\GuideApplicationController;
use Tour\Controllers\PlaceController;
use Tour\Controllers\TourPlanController;
use Tour\Controllers\TourPackageController;
use Tour\Controllers\TourScheduleController;
use Tour\Services\BookingService;
use Tour\Services\CatalogService;
use Tour\Controllers\HealthController;
use Tour\Core\Database;
use Tour\Core\Router;
use Tour\Core\Session;
use Tour\Middleware\AuthMiddleware;
use Tour\Middleware\ApprovedGuideMiddleware;
use Tour\Middleware\CsrfMiddleware;
use Tour\Middleware\RoleMiddleware;
use Tour\Models\User;
use Tour\Services\AuthService;
use Tour\Services\GuideApplicationService;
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

    $catalog = new CatalogService($database);
    $places = new PlaceController($catalog);
    $tours = new TourPlanController($catalog);
    $packages = new TourPackageController($catalog);
    $schedules = new TourScheduleController($catalog);
    $guides = new GuideController($catalog);
    $bookings = new BookingController(new BookingService($database));
    $management = new RoleMiddleware(['admin', 'manager']);
    $overview = new ManagementController(new ManagementService($database));
    $router->add('GET', '/api/management/overview', [$overview, 'overview'], [$auth, $management]);
    $approved = new ApprovedGuideMiddleware($database);
    $applications = new GuideApplicationController(new GuideApplicationService($database));
    $guide = new RoleMiddleware(['tour_guide']);
    $customer = new RoleMiddleware(['customer']);
    $external = new ExternalController(new ExternalGateway($config['external'], $session, new \Tour\Models\ExternalRequestHistory($database)));
    $router->add('GET', '/api/external/history', [$external, 'history'], [$auth, $customer]);
    $router->add('GET', '/api/external/services', [$external, 'services'], [$auth, $customer]);
    $router->add('GET', '/api/external/:service/:operation', [$external, 'operation'], [$auth, $customer]);
    $router->add('POST', '/api/external/:service/:operation', [$external, 'operation'], [$auth, $customer, $csrf]);

    foreach (['places' => $places, 'tours' => $tours, 'packages' => $packages, 'schedules' => $schedules] as $path => $resource) {
        $role = $path === 'tours' ? new RoleMiddleware(['tour_guide', 'manager', 'admin']) : $management;
        $router->add('GET', '/api/' . $path, [$resource, 'index']);
        $router->add('GET', '/api/' . $path . '/:id', [$resource, 'show']);
        $write = $path === 'tours' ? [$auth, $role, $approved, $csrf] : [$auth, $role, $csrf];
        $router->add('POST', '/api/' . $path, [$resource, 'create'], $write);
        $router->add('PUT', '/api/' . $path . '/:id', [$resource, 'update'], $write);
        $router->add('PATCH', '/api/' . $path . '/:id', [$resource, 'update'], $write);
        $router->add('DELETE', '/api/' . $path . '/:id', [$resource, 'delete'], $write);
    }
    foreach (['packages' => $packages, 'schedules' => $schedules] as $path => $resource) {
        $router->add('GET', '/api/management/' . $path, [$resource, 'manageIndex'], [$auth, $management]);
        $router->add('GET', '/api/management/' . $path . '/:id', [$resource, 'manageShow'], [$auth, $management]);
    }
    $router->add('GET', '/api/guides', [$guides, 'index'], [$auth, $management]);
    $router->add('GET', '/api/guides/:id', [$guides, 'show'], [$auth, $management]);
    $router->add('GET', '/api/guides/me/tours', [$guides, 'plans'], [$auth, $guide, $approved]);
    $router->add('GET', '/api/guides/me/schedules', [$guides, 'schedules'], [$auth, $guide, $approved]);
    $router->add('POST', '/api/schedules/:id/guides', [$guides, 'assign'], [$auth, $management, $csrf]);
    $router->add('DELETE', '/api/schedules/:id/guides/:guideId', [$guides, 'unassign'], [$auth, $management, $csrf]);
    $router->add('GET', '/api/schedules/:id/participants', [$bookings, 'scheduleParticipants'], [$auth]);
    $router->add('GET', '/api/bookings', [$bookings, 'index'], [$auth]);
    $router->add('GET', '/api/bookings/:id', [$bookings, 'show'], [$auth]);
    $router->add('POST', '/api/bookings', [$bookings, 'create'], [$auth, $customer, $csrf]);
    $router->add('PATCH', '/api/bookings/:id/status', [$bookings, 'status'], [$auth, $csrf]);
    $router->add('PUT', '/api/bookings/:id/participants', [$bookings, 'participants'], [$auth, $csrf]);

    $router->add('GET', '/api/guide-applications', [$applications, 'index'], [$auth, $admin]);
    $router->add('GET', '/api/guide-applications/:id', [$applications, 'show'], [$auth, $admin]);
    $router->add('PATCH', '/api/guide-applications/:id', [$applications, 'review'], [$auth, $admin, $csrf]);
    $router->add('GET', '/api/guide-application/me', [$applications, 'own'], [$auth, $guide]);
    $router->add('PUT', '/api/guide-application/me', [$applications, 'updateOwn'], [$auth, $guide, $csrf]);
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
