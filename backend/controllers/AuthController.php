<?php
declare(strict_types=1);

namespace Tour\Controllers;

use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Core\Session;
use Tour\Models\User;
use Tour\Utils\Input;
use Tour\Services\AuthService;

final class AuthController
{
    public function __construct(private AuthService $auth, private Session $session, private User $users) {}

    public function csrf(Request $request): Response
    {
        return Response::data(['csrf_token' => $this->session->csrfToken()]);
    }

    public function register(Request $request): Response
    {
        return Response::data(['user' => $this->auth->register($request->json())], 201);
    }

    public function login(Request $request): Response
    {
        $result = $this->auth->authenticate($request->json());
        $user = $result['user'];
        $this->session->regenerate();
        $this->session->remove('csrf_token');
        $this->session->set('user_id', $user['id']);
        $this->session->set('auth_version', $result['auth_version']);
        return Response::data(['user' => $user, 'csrf_token' => $this->session->csrfToken()]);
    }

    public function logout(Request $request): Response
    {
        $this->session->destroy();
        return Response::data(['message' => 'Logged out.']);
    }

    public function me(Request $request): Response
    {
        $user = User::publicData($request->attribute('user'));
        if ($user['role'] === 'tour_guide') {
            $user['professional_details'] = $this->users->guideDetails($user['id']);
        }
        return Response::data(['user' => $user]);
    }

    public function profile(Request $request): Response
    {
        $id = (int) $request->attribute('user')['id'];
        return Response::data(['user' => $this->auth->updateProfile($id, $request->json())]);
    }

    public function password(Request $request): Response
    {
        $id = (int) $request->attribute('user')['id'];
        $version = $this->auth->changePassword($id, $request->json());
        $this->session->set('auth_version', $version);
        $this->session->regenerate();
        $this->session->remove('csrf_token');
        return Response::data(['message' => 'Password changed.', 'csrf_token' => $this->session->csrfToken()]);
    }

    private function id(Request $request): int
    {
        return Input::integer($request->param('id'), 'id');
    }

    public function users(Request $request): Response
    {
        Input::fields($request->query, ['limit', 'offset']);
        [$limit, $offset] = Input::pagination($request->query);
        return Response::data(['users' => array_map([User::class, 'publicData'], $this->users->list($limit, $offset))]);
    }

    public function role(Request $request): Response
    {
        $user = $this->auth->changeRole((int) $request->attribute('user')['id'], $this->id($request), $request->json());
        return Response::data(['user' => $user]);
    }

    public function active(Request $request): Response
    {
        $user = $this->auth->changeActive((int) $request->attribute('user')['id'], $this->id($request), $request->json());
        return Response::data(['user' => $user]);
    }
}
