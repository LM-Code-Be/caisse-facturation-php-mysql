<?php

declare(strict_types=1);

namespace App\Domain\Audit;

/**
 * Journal d'audit : chaque action sensible y est inscrite
 * (connexion, vente, annulation, changement de prix...).
 *
 * Il est en AJOUT SEULEMENT : la base de données refuse toute
 * modification ou suppression de ses lignes (voir les migrations).
 */
interface AuditLog
{
    /** @param array<string, scalar|null> $details */
    public function record(?int $userId, string $action, array $details = []): void;

    /** @return array<int, array{id:int, created_at:string, user:?string, action:string, details:string}> */
    public function latest(int $limit = 200): array;
}
