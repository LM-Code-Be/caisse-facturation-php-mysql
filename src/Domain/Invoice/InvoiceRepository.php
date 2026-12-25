<?php

declare(strict_types=1);

namespace App\Domain\Invoice;

interface InvoiceRepository
{
    /**
     * Prochain numéro de séquence de l'année. La loi impose une numérotation
     * continue, sans trou : à appeler DANS une transaction.
     */
    public function nextSequence(int $year): int;

    public function save(Invoice $invoice, int $year, int $sequence): int;

    public function find(int $id): ?Invoice;

    public function findBySale(int $saleId): ?Invoice;

    /** @return Invoice[] */
    public function latest(int $limit = 100): array;
}
