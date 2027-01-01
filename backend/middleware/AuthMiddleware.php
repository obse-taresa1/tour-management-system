<?php
declare(strict_types=1);

namespace Tour\Middleware;

use Tour\Core\HttpException;
use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Core\Session;
use Tour\Models\User;

final class AuthMiddleware
{
    public function __construct(private Session $session, private User $users) {}

    public function __invoke(Request $request, callable $next): Response
    {
        $id = $this->session->get('user_id');
        $version = $this->session->get('auth_version');
        if (!is_int($id) || $id < 1 || !is_string($version)) {
            throw new HttpException(401, 'unauthenticated', 'Authentication required.');
        }
        $user = $this->users->findSessionUser($id);
        if ($user === null || !hash_equals(hash('sha256', $user['password_hash']), $version)) {
            $this->session->remove('user_id');
            $this->session->remove('auth_version');
            throw new HttpException(401, 'unauthenticated', 'Authentication required.');
        }
        unset($user['password_hash']);
        return $next($request->withAttribute('user', $user));
    }
}
