<?php

declare(strict_types=1);

namespace App\Domain\Sale;

interface SaleRepository
{
    /** Prochain numéro de ticket de l'année, sans trou : T2026-000001, T2026-000002... */
    public function nextNumber(int $year): string;

    public function save(Sale $sale): int;

    public function find(int $id): ?Sale;

    /** @return Sale[] du plus récent au plus ancien */
    public function between(\DateTimeImmutable $from, \DateTimeImmutable $to, int $limit = 500): array;

    /** @return Sale[] les dernières ventes d'un client */
    public function forCustomer(int $customerId, int $limit = 50): array;

    public function markVoided(int $saleId, int $userId, string $reason, \DateTimeImmutable $at): void;
}
