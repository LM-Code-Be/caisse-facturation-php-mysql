<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Infrastructure\Http\Request;

/**
 * Protection CSRF (Cross-Site Request Forgery).
 *
 * Chaque formulaire contient un jeton secret lié à la session. Un site pirate
 * peut pousser le navigateur à envoyer un formulaire, mais il ne connaît pas
 * ce jeton : la requête est donc refusée.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }

    public static function isValid(Request $request): bool
    {
        $sent = $request->input('_csrf') ?: $request->header('X-CSRF-Token');
        $expected = $_SESSION['csrf'] ?? '';

        // hash_equals compare en temps constant : pas de fuite d'information par le chrono.
        return $expected !== '' && is_string($sent) && hash_equals($expected, $sent);
    }
}
