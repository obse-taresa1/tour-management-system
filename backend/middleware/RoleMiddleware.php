<?php
declare(strict_types=1);

namespace Tour\Middleware;

use Tour\Core\HttpException;
use Tour\Core\Request;
use Tour\Core\Response;

final class RoleMiddleware
{
    public function __construct(private array $allowedRoles) {}

    public function __invoke(Request $request, callable $next): Response
    {
        $user = $request->attribute('user');
        if (!is_array($user) || !isset($user['role'])) {
            throw new HttpException(401, 'unauthenticated', 'Authentication required.');
        }
        if (!in_array($user['role'], $this->allowedRoles, true)) {
            throw new HttpException(403, 'forbidden', 'You do not have permission for this operation.');
        }
        return $next($request);
    }
}
