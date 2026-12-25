<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Audit\AuditLog;
use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Domain\User\UserRepository;

/**
 * Cas d'usage : vérifier un identifiant et un mot de passe.
 *
 * Le message d'erreur est volontairement le même, que l'identifiant existe
 * ou non : un attaquant ne doit pas pouvoir deviner les comptes existants.
 */
final class LoginUser
{
    // Hachage factice : on calcule toujours un password_verify(), même pour un
    // compte inexistant, pour que le temps de réponse ne trahisse rien.
    private const DUMMY_HASH = '$2y$12$LR5gTZisU6L48rr2j/aPIu3/Sp/OL6bSxLwPR8ERFGFxL54lyeKF2';

    public function __construct(
        private readonly UserRepository $users,
        private readonly LoginThrottle $throttle,
        private readonly AuditLog $audit,
    ) {
    }

    public function execute(string $username, string $password, string $ip): User
    {
        $username = strtolower(trim($username));

        if ($this->throttle->isBlocked($username, $ip)) {
            throw new DomainException('Trop de tentatives. Réessayez dans 15 minutes.');
        }

        $user = $this->users->findByUsername($username);
        $valid = password_verify($password, $user?->passwordHash ?? self::DUMMY_HASH);

        if ($user === null || !$valid || !$user->active) {
            $this->throttle->registerFailure($username, $ip);
            $this->audit->record($user?->id, 'auth.failed', ['username' => mb_substr($username, 0, 32), 'ip' => $ip]);
            throw new DomainException('Identifiant ou mot de passe incorrect.');
        }

        $this->throttle->clear($username, $ip);
        $this->audit->record($user->id, 'auth.login', ['ip' => $ip]);

        return $user;
    }
}
