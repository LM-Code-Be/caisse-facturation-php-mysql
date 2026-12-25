<?php

declare(strict_types=1);

namespace App\Domain\Product;

use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;

/**
 * Un article ou une prestation vendu en caisse.
 *
 * Le stock est optionnel : null = article non suivi en stock (une prestation,
 * une coupe, une carte cadeau...). Sinon, chaque vente le diminue.
 */
final class Product
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly ?string $barcode,
        public readonly Money $price,      // prix de vente TTC
        public readonly VatRate $vatRate,
        public readonly ?int $stock,
        public readonly bool $active = true,
        public readonly ?int $categoryId = null,
    ) {
        if (trim($name) === '' || mb_strlen($name) > 120) {
            throw new DomainException('Le nom du produit est obligatoire (120 caractères maximum).');
        }
        if ($price->isNegative()) {
            throw new DomainException('Le prix ne peut pas être négatif.');
        }
        if ($barcode !== null && !preg_match('/^[0-9A-Za-z\-]{1,32}$/', $barcode)) {
            throw new DomainException('Le code-barres contient des caractères non autorisés.');
        }
        if ($stock !== null && $stock < 0) {
            throw new DomainException('Le stock ne peut pas être négatif.');
        }
    }

    public function tracksStock(): bool
    {
        return $this->stock !== null;
    }

    public function hasEnoughStock(int $quantity): bool
    {
        return !$this->tracksStock() || $this->stock >= $quantity;
    }

    /** Vrai si le stock est suivi et inférieur ou égal au seuil d'alerte. */
    public function isLowStock(int $threshold): bool
    {
        return $this->tracksStock() && $this->stock <= $threshold;
    }
}
