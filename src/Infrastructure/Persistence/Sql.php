<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

/**
 * Petits utilitaires SQL partagés, pour gérer les différences SQLite / MySQL.
 */
final class Sql
{
    /** Vrai si l'erreur vient d'une contrainte UNIQUE (doublon). */
    public static function isUniqueViolation(\PDOException $e): bool
    {
        return $e->getCode() === '23000' && (
            str_contains($e->getMessage(), 'UNIQUE') || str_contains($e->getMessage(), 'Duplicate')
        );
    }

    /**
     * Prépare un motif de recherche LIKE « contient ».
     * Les caractères spéciaux % et _ tapés par l'utilisateur sont neutralisés
     * avec le caractère d'échappement « ! » (compatible SQLite et MySQL).
     * À utiliser avec : ... LIKE :q ESCAPE '!'
     */
    public static function likeContains(string $text): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text) . '%';
    }

    /**
     * Incrémente un compteur (tickets, factures) et renvoie la nouvelle valeur.
     * À appeler DANS une transaction : l'UPDATE verrouille la ligne, donc deux
     * caisses ne peuvent jamais obtenir le même numéro.
     */
    public static function nextCounter(PDO $pdo, string $name, int $year): int
    {
        $insertIgnore = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? 'INSERT IGNORE' : 'INSERT OR IGNORE';
        $pdo->prepare($insertIgnore . ' INTO counters (name, year, value) VALUES (:n, :y, 0)')
            ->execute(['n' => $name, 'y' => $year]);

        $pdo->prepare('UPDATE counters SET value = value + 1 WHERE name = :n AND year = :y')
            ->execute(['n' => $name, 'y' => $year]);

        $stmt = $pdo->prepare('SELECT value FROM counters WHERE name = :n AND year = :y');
        $stmt->execute(['n' => $name, 'y' => $year]);

        return (int) $stmt->fetchColumn();
    }
}
