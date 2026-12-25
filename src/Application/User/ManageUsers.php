<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Audit\AuditLog;
use App\Domain\Shared\DomainException;
use App\Domain\User\Role;
use App\Domain\User\User;
use App\Domain\User\UserRepository;

/**
 * Cas d'usage : gestion des comptes (réservé au gérant).
 */
final class ManageUsers
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuditLog $audit,
    ) {
    }

    public function create(string $username, string $displayName, string $password, string $role, ?int $byUserId): int
    {
        $username = strtolower(trim($username));
        if ($this->users->findByUsername($username) !== null) {
            throw new DomainException('Cet identifiant est déjà utilisé.');
        }
        User::assertStrongPassword($password);
        $roleEnum = Role::tryFrom($role) ?? throw new DomainException('Rôle invalide.');

        $id = $this->users->save(new User(
            id: null,
            username: $username,
            displayName: trim($displayName),
            passwordHash: password_hash($password, PASSWORD_DEFAULT),
            role: $roleEnum,
        ));
        $this->audit->record($byUserId, 'user.created', ['user' => $id, 'role' => $roleEnum->value]);

        return $id;
    }

    public function setActive(int $userId, bool $active, int $byUserId): void
    {
        $user = $this->users->find($userId) ?? throw new DomainException('Utilisateur introuvable.');

        if ($userId === $byUserId && !$active) {
            throw new DomainException('Vous ne pouvez pas désactiver votre propre compte.');
        }
        // On garde toujours au moins un gérant actif, sinon plus personne ne peut administrer.
        if (!$active && $user->isManager() && $this->users->countActiveManagers() <= 1) {
            throw new DomainException('Impossible de désactiver le dernier gérant actif.');
        }

        $this->users->save(new User($user->id, $user->username, $user->displayName, $user->passwordHash, $user->role, $active));
        $this->audit->record($byUserId, $active ? 'user.enabled' : 'user.disabled', ['user' => $userId]);
    }

    public function changePassword(int $userId, string $current, string $new, string $confirm): void
    {
        $user = $this->users->find($userId) ?? throw new DomainException('Utilisateur introuvable.');

        if (!password_verify($current, $user->passwordHash)) {
            throw new DomainException('Le mot de passe actuel est incorrect.');
        }
        if ($new !== $confirm) {
            throw new DomainException('Les deux nouveaux mots de passe ne correspondent pas.');
        }
        User::assertStrongPassword($new);

        $this->users->save(new User($user->id, $user->username, $user->displayName, password_hash($new, PASSWORD_DEFAULT), $user->role, $user->active));
        $this->audit->record($userId, 'user.password_changed', ['user' => $userId]);
    }
}
