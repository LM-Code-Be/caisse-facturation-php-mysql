<?php

declare(strict_types=1);

namespace App\Domain\Invoice;

use App\Domain\Shared\Money;

/**
 * Une facture établie à partir d'une vente.
 *
 * Les coordonnées du client sont recopiées sur la facture : si le client
 * déménage, la facture déjà émise ne doit pas changer.
 * Une facture émise n'est jamais modifiée ni supprimée.
 */
final class Invoice
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $number,
        public readonly int $saleId,
        public readonly int $customerId,
        public readonly string $customerName,
        public readonly string $customerAddress,
        public readonly ?string $customerVatNumber,
        public readonly \DateTimeImmutable $issuedAt,
        public readonly int $issuedBy,
        public readonly ?Money $total = null,   // total TTC de la vente (chargé pour les listes)
    ) {
    }

    /** Format du numéro : F2026-0001. */
    public static function formatNumber(int $year, int $sequence): string
    {
        return sprintf('F%d-%04d', $year, $sequence);
    }
}
