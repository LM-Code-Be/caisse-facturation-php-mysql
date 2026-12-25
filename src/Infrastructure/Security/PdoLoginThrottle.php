<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Auth\LoginThrottle;
use PDO;

/**
 * 5 échecs en 15 minutes (par identifiant ET par adresse IP) = blocage temporaire.
 */
final class PdoLoginThrottle implements LoginThrottle
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 900;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function isBlocked(string $username, string $ip): bool
    {
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_SECONDS);
        $stmt = $this->pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM login_attempts WHERE username = :u AND attempted_at >= :s1) AS by_user,
                (SELECT COUNT(*) FROM login_attempts WHERE ip = :ip AND attempted_at >= :s2) AS by_ip'
        );
        $stmt->execute(['u' => $username, 's1' => $since, 'ip' => $ip, 's2' => $since]);
        $row = $stmt->fetch();

        // Par IP, on tolère un peu plus (plusieurs caissiers derrière la même box).
        return (int) $row['by_user'] >= self::MAX_ATTEMPTS || (int) $row['by_ip'] >= self::MAX_ATTEMPTS * 4;
    }

    public function registerFailure(string $username, string $ip): void
    {
        $this->pdo->prepare('INSERT INTO login_attempts (username, ip, attempted_at) VALUES (:u, :ip, :at)')
            ->execute(['u' => mb_substr($username, 0, 64), 'ip' => $ip, 'at' => date('Y-m-d H:i:s')]);
    }

    public function clear(string $username, string $ip): void
    {
        $this->pdo->prepare('DELETE FROM login_attempts WHERE username = :u')->execute(['u' => $username]);
    }
}
