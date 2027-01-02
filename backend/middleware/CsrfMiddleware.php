<?php
declare(strict_types=1);

namespace Tour\Middleware;

use Tour\Core\HttpException;
use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Core\Session;

final class CsrfMiddleware
{
    public function __construct(private Session $session) {}

    public function __invoke(Request $request, callable $next): Response
    {
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }
        $expected = $this->session->get('csrf_token');
        $provided = $request->header('x-csrf-token');
        if (!is_string($expected) || $provided === null || !hash_equals($expected, $provided)) {
            throw new HttpException(403, 'csrf_failed', 'A valid CSRF token is required.');
        }
        return $next($request);
    }
}
