<?php

declare(strict_types=1);

namespace App\Application\Auth;

/**
 * Limite les tentatives de connexion pour bloquer les attaques
 * par force brute (essayer des milliers de mots de passe).
 */
interface LoginThrottle
{
    public function isBlocked(string $username, string $ip): bool;

    public function registerFailure(string $username, string $ip): void;

    public function clear(string $username, string $ip): void;
}
