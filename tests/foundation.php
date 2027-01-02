<?php
declare(strict_types=1);

use Tour\Core\Database;
use Tour\Core\ErrorHandler;
use Tour\Core\HttpException;
use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Core\Router;
use Tour\Core\Session;
use Tour\Middleware\AuthMiddleware;
use Tour\Middleware\CsrfMiddleware;
use Tour\Middleware\RoleMiddleware;
use Tour\Models\User;
use Tour\Utils\Validator;

$config = require __DIR__ . '/../backend/bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectHttp(int $status, callable $operation): void
{
    try {
        $operation();
    } catch (HttpException $error) {
        check($error->status === $status, 'Unexpected HTTP status: ' . $error->status);
        return;
    }
    throw new RuntimeException('Expected HTTP exception ' . $status);
}

class TestSession extends Session
{
    public array $values = [];
    public function get(string $key): mixed { return $this->values[$key] ?? null; }
    public function remove(string $key): void { unset($this->values[$key]); }
}

$router = new Router();
$router->add('GET', '/api/items/:id', static fn (Request $r): Response => Response::json(['id' => $r->param('id')]));
$response = $router->dispatch(new Request('GET', '/api/items/42'));
check(json_decode($response->body, true)['id'] === '42', 'Route parameter failed.');
check($router->dispatch(new Request('HEAD', '/api/items/42'))->status === 200, 'HEAD routing failed.');
expectHttp(404, static fn () => $router->dispatch(new Request('GET', '/missing')));
expectHttp(405, static fn () => $router->dispatch(new Request('POST', '/api/items/42')));
$router->add('GET', '/api/items/search', static fn (Request $r): Response => Response::json(['search' => true]));
check(json_decode($router->dispatch(new Request('GET', '/api/items/search'))->body, true)['search'] === true, 'Literal route precedence failed.');

$dbError = new PDOException('Sensitive diagnostic');
$dbError->errorInfo = ['HY000', 2002, 'Sensitive diagnostic'];
$unavailable = ErrorHandler::response($dbError);
check($unavailable->status === 503 && !str_contains($unavailable->body, 'Sensitive diagnostic'), 'Database error response failed.');
check(json_decode($unavailable->body, true)['error']['code'] === 'service_unavailable', 'Database error code failed.');

$order = [];
$router->add('POST', '/api/items', static function (Request $r) use (&$order): Response {
    $order[] = 'handler';
    return Response::json($r->json(), 201);
}, [
    static function (Request $r, callable $next) use (&$order): Response {
        $order[] = 'first';
        return $next($r);
    },
    static function (Request $r, callable $next) use (&$order): Response {
        $order[] = 'second';
        return $next($r);
    },
]);
$response = $router->dispatch(new Request('POST', '/api/items', ['Content-Type' => 'application/json'], '{"name":"A"}'));
check($response->status === 201 && $order === ['first', 'second', 'handler'], 'Middleware order failed.');
expectHttp(415, static fn () => (new Request('POST', '/', [], '{}'))->json());
expectHttp(400, static fn () => (new Request('POST', '/', ['Content-Type' => 'application/json'], '{'))->json());
expectHttp(400, static fn () => (new Request('POST', '/', ['Content-Type' => 'application/json'], '[]'))->json());
check(Validator::validate(['email' => 'a@example.test'], ['email' => ['required', 'email']])['email'] === 'a@example.test', 'Validation failed.');
expectHttp(422, static fn () => Validator::validate(['email' => 'bad'], ['email' => ['required', 'email']]));
expectHttp(422, static fn () => Validator::validate([], ['name' => ['required', 'string']]));
check(Validator::validate(['count' => '10'], ['count' => ['required', 'integer', 'min:5', 'max:12']])['count'] === '10', 'Integer bounds failed.');
expectHttp(422, static fn () => Validator::validate(['count' => '4'], ['count' => ['required', 'integer', 'min:5']]));

$session = new TestSession(false);
$auth = new AuthMiddleware($session, new User(new Database($config['database'])));
$next = static fn (Request $r): Response => Response::json(['ok' => true]);
expectHttp(401, static fn () => $auth(new Request('GET', '/'), $next));
$role = new RoleMiddleware(['admin']);
expectHttp(401, static fn () => $role(new Request('GET', '/'), $next));
expectHttp(403, static fn () => $role((new Request('GET', '/'))->withAttribute('user', ['role' => 'customer']), $next));
check($role((new Request('GET', '/'))->withAttribute('user', ['role' => 'admin']), $next)->status === 200, 'Role check failed.');
$csrf = new CsrfMiddleware($session);
$session->values['csrf_token'] = 'test-token';
expectHttp(403, static fn () => $csrf(new Request('POST', '/'), $next));
check($csrf(new Request('POST', '/', ['X-CSRF-Token' => 'test-token']), $next)->status === 200, 'CSRF check failed.');
check($csrf(new Request('GET', '/'), $next)->status === 200, 'Safe method check failed.');

$realSession = new Session(false);
$realSession->start();
$firstId = session_id();
$token = $realSession->csrfToken();
check(strlen($token) === 64 && $realSession->csrfToken() === $token, 'Session CSRF token failed.');
$realSession->regenerate();
check(session_id() !== $firstId, 'Session ID was not regenerated.');
$realSession->destroy();

echo "Foundation tests passed.\n";
