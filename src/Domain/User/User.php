<?php

declare(strict_types=1);

namespace App\Domain\User;

use App\Domain\Shared\DomainException;

/**
 * Un utilisateur de la caisse.
 * On ne stocke JAMAIS le mot de passe, seulement son hachage (password_hash).
 */
final class User
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $username,
        public readonly string $displayName,
        public readonly string $passwordHash,
        public readonly Role $role,
        public readonly bool $active = true,
    ) {
        if (!preg_match('/^[a-z0-9._-]{3,32}$/', $username)) {
            throw new DomainException('Identifiant invalide : 3 à 32 caractères parmi a-z, 0-9, point, tiret et underscore.');
        }
        if (trim($displayName) === '' || mb_strlen($displayName) > 80) {
            throw new DomainException('Le nom affiché est obligatoire (80 caractères maximum).');
        }
    }

    public function isManager(): bool
    {
        return $this->role === Role::Manager;
    }

    /**
     * Règle de mot de passe : 10 caractères minimum, avec au moins
     * une lettre et un chiffre. Simple à retenir, difficile à deviner.
     */
    public static function assertStrongPassword(string $password): void
    {
        if (mb_strlen($password) < 10 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new DomainException('Le mot de passe doit contenir au moins 10 caractères, dont une lettre et un chiffre.');
        }
    }
}
