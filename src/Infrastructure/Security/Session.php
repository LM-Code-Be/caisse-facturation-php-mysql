<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

/**
 * Gestion sécurisée de la session PHP.
 *
 * - cookie HttpOnly : inaccessible au JavaScript (protège contre le vol par XSS)
 * - SameSite=Lax : pas envoyé par les formulaires d'autres sites (aide contre le CSRF)
 * - Secure en HTTPS : jamais transmis en clair
 * - mode strict : PHP refuse un identifiant de session qu'il n'a pas créé
 * - déconnexion automatique après 30 minutes d'inactivité
 */
final class Session
{
    private const IDLE_TIMEOUT = 1800;

    public static function start(bool $secureCookie): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('CAISSESESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => (defined('BASE_PATH') && BASE_PATH !== '' ? BASE_PATH : '') . '/',
            'secure' => $secureCookie,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $now = time();
        if (isset($_SESSION['last_activity']) && $now - $_SESSION['last_activity'] > self::IDLE_TIMEOUT) {
            self::destroy();
            session_start();
            $_SESSION['flash'][] = ['type' => 'info', 'message' => 'Votre session a expiré après 30 minutes d’inactivité.'];
        }
        $_SESSION['last_activity'] = $now;
    }

    /** À appeler juste après la connexion : nouvel identifiant = pas de fixation de session. */
    public static function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        unset($_SESSION['csrf']); // nouveau jeton CSRF pour la nouvelle session
    }

    public static function userId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'secure' => $params['secure'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_destroy();
        }
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return array<int, array{type:string, message:string}> */
    public static function takeFlashes(): array
    {
        $flashes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        return $flashes;
    }

    /** Mémorise les valeurs saisies pour réafficher un formulaire après une erreur. */
    public static function rememberInput(array $input): void
    {
        $_SESSION['old_input'] = array_map(fn ($v) => is_string($v) ? mb_substr($v, 0, 500) : '', $input);
    }

    /** @return array<string, string> */
    public static function takeOldInput(): array
    {
        $old = $_SESSION['old_input'] ?? [];
        unset($_SESSION['old_input']);

        return $old;
    }
}
