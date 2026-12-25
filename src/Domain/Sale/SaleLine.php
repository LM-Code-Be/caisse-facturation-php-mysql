<?php

declare(strict_types=1);

namespace App\Domain\Sale;

use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;

/**
 * Une ligne de ticket.
 *
 * Le nom, le prix et le taux de TVA du produit sont recopiés AU MOMENT de la vente :
 * si le prix change plus tard, le ticket déjà émis reste identique.
 *
 * total = prix unitaire × quantité − remise
 */
final class SaleLine
{
    public readonly Money $gross;   // avant remise
    public readonly Money $discount;
    public readonly Money $total;   // après remise, TVA comprise

    public function __construct(
        public readonly int $productId,
        public readonly string $productName,
        public readonly Money $unitPrice,
        public readonly VatRate $vatRate,
        public readonly int $quantity,
        ?Money $discount = null,
    ) {
        if ($quantity < 1 || $quantity > 9999) {
            throw new DomainException('Quantité invalide pour « ' . $productName . ' » (entre 1 et 9999).');
        }
        if ($unitPrice->isNegative()) {
            throw new DomainException('Prix invalide pour « ' . $productName . ' ».');
        }

        $this->gross = $unitPrice->multiply($quantity);
        $this->discount = $discount ?? Money::zero();

        if ($this->discount->isNegative() || $this->gross->isLessThan($this->discount)) {
            throw new DomainException('Remise invalide pour « ' . $productName . ' ».');
        }
        $this->total = $this->gross->subtract($this->discount);
    }

    public function hasDiscount(): bool
    {
        return $this->discount->cents > 0;
    }
}
