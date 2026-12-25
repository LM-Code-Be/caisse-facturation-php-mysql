<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;

final class UserController extends Controller
{
    public function index(Request $request, array $params, ?User $user): Response
    {
        return $this->render('users/index', ['title' => 'Utilisateurs', 'users' => $this->c->users()->all()]);
    }

    public function store(Request $request, array $params, ?User $user): Response
    {
        $input = [
            'username' => $request->input('username'),
            'display_name' => $request->input('display_name'),
            'role' => $request->input('role'),
        ];
        try {
            $this->c->manageUsers()->create($input['username'], $input['display_name'], $request->input('password'), $input['role'], $user->id);
        } catch (DomainException $e) {
            return $this->back('/users', $e->getMessage(), $input);
        }

        return $this->success('/users', 'Compte « ' . $input['username'] . ' » créé.');
    }

    public function toggle(Request $request, array $params, ?User $user): Response
    {
        try {
            $this->c->manageUsers()->setActive((int) $params['id'], $request->input('active') === '1', $user->id);
        } catch (DomainException $e) {
            return $this->back('/users', $e->getMessage());
        }

        return $this->success('/users', 'Compte mis à jour.');
    }

    public function passwordForm(Request $request, array $params, ?User $user): Response
    {
        return $this->render('users/password', ['title' => 'Mon mot de passe']);
    }

    public function changePassword(Request $request, array $params, ?User $user): Response
    {
        try {
            $this->c->manageUsers()->changePassword($user->id, $request->input('current'), $request->input('new'), $request->input('confirm'));
        } catch (DomainException $e) {
            return $this->back('/account/password', $e->getMessage());
        }

        return $this->success('/', 'Votre mot de passe a été modifié.');
    }
}
