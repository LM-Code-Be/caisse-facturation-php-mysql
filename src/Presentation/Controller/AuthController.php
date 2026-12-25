<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;
use App\Infrastructure\Security\Session;

final class AuthController extends Controller
{
    public function showLogin(Request $request, array $params, ?User $user): Response
    {
        if ($user !== null) {
            return Response::redirect('/');
        }

        return $this->render('auth/login', [], 'layout/minimal');
    }

    public function login(Request $request, array $params, ?User $user): Response
    {
        $username = mb_substr($request->input('username'), 0, 64);

        try {
            $logged = $this->c->loginUser()->execute($username, $request->input('password'), $request->ip);
        } catch (DomainException $e) {
            return $this->back('/login', $e->getMessage(), ['username' => $username]);
        }

        Session::login($logged->id);

        return $this->success('/', 'Bienvenue, ' . $logged->displayName . ' !');
    }

    public function logout(Request $request, array $params, ?User $user): Response
    {
        if ($user !== null) {
            $this->c->audit()->record($user->id, 'auth.logout');
        }
        Session::destroy();

        return Response::redirect('/login');
    }
}
