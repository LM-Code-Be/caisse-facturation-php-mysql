<?php

declare(strict_types=1);

namespace App\Domain\Sale;

use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;

/**
 * Une vente (un ticket de caisse).
 *
 * Toutes les règles de calcul sont centralisées ici :
 * sous-total, remise, total, rendu de monnaie et ventilation de la TVA.
 */
final class Sale
{
    public readonly Money $subtotal;   // somme des lignes avant remise
    public readonly Money $discount;   // remise totale accordée
    public readonly Money $total;      // montant à payer, TVA comprise
    public readonly Money $change;     // monnaie à rendre (espèces uniquement)

    /**
     * @param SaleLine[] $lines
     */
    public function __construct(
        public readonly ?int $id,
        public readonly string $number,
        public readonly \DateTimeImmutable $createdAt,
        public readonly int $cashierId,
        public readonly array $lines,
        public readonly PaymentMethod $paymentMethod,
        public readonly Money $amountTendered,
        public readonly SaleStatus $status = SaleStatus::Completed,
        public readonly ?\DateTimeImmutable $voidedAt = null,
        public readonly ?int $voidedBy = null,
        public readonly ?string $voidReason = null,
        public readonly ?string $cashierName = null,
        public readonly int $discountPercent = 0,
        public readonly ?int $customerId = null,
        public readonly ?string $customerName = null,
    ) {
        if ($lines === []) {
            throw new DomainException('Le ticket est vide : ajoutez au moins un article.');
        }
        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new DomainException('La remise doit être comprise entre 0 et 100 %.');
        }

        $subtotal = Money::zero();
        $discount = Money::zero();
        foreach ($lines as $line) {
            $subtotal = $subtotal->add($line->gross);
            $discount = $discount->add($line->discount);
        }
        $this->subtotal = $subtotal;
        $this->discount = $discount;
        $this->total = $subtotal->subtract($discount);

        // Paiement électronique : le montant payé est exactement le total.
        if ($paymentMethod->isElectronic() && !$amountTendered->equals($this->total)) {
            throw new DomainException('Pour un paiement par carte ou mobile, le montant payé doit être égal au total.');
        }
        // Paiement en espèces : le client doit donner au moins le total.
        if ($amountTendered->isLessThan($this->total)) {
            throw new DomainException('Montant reçu insuffisant : il manque ' . $this->total->subtract($amountTendered)->format() . '.');
        }

        $this->change = $amountTendered->subtract($this->total);
    }

    public function isVoided(): bool
    {
        return $this->status === SaleStatus::Voided;
    }

    public function hasDiscount(): bool
    {
        return $this->discount->cents > 0;
    }

    /** Nombre total d'articles du ticket (somme des quantités). */
    public function itemCount(): int
    {
        return array_sum(array_map(fn (SaleLine $line) => $line->quantity, $this->lines));
    }

    /**
     * Ventilation de la TVA par taux, obligatoire sur un ticket et une facture.
     *
     * Les montants TTC (après remise) sont additionnés par taux, puis chaque total
     * est découpé en HT + TVA : c'est plus juste que d'arrondir ligne par ligne.
     *
     * @return array<int, array{rate: VatRate, gross: Money, net: Money, vat: Money}>
     */
    public function vatBreakdown(): array
    {
        $grossByRate = [];
        foreach ($this->lines as $line) {
            $key = $line->vatRate->value;
            $grossByRate[$key] = ($grossByRate[$key] ?? Money::zero())->add($line->total);
        }

        return VatRate::breakdown($grossByRate);
    }

    /**
     * Calcule la remise d'une ligne pour un pourcentage donné, arrondie au centime.
     * Exemple : 10 % de 12,35 € = 1,24 €.
     */
    public static function discountFor(Money $gross, int $percent): Money
    {
        return Money::fromCents(intdiv($gross->cents * $percent + 50, 100));
    }
}
