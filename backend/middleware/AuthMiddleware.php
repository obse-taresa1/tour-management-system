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
        if (!is_int($id) || $id < 1) {
            throw new HttpException(401, 'unauthenticated', 'Authentication required.');
        }
        $user = $this->users->findActiveById($id);
        if ($user === null) {
            $this->session->remove('user_id');
            throw new HttpException(401, 'unauthenticated', 'Authentication required.');
        }
        return $next($request->withAttribute('user', $user));
    }
}
