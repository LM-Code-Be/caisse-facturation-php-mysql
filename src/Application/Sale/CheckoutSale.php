<?php

declare(strict_types=1);

namespace App\Application\Sale;

use App\Domain\Audit\AuditLog;
use App\Domain\Customer\CustomerRepository;
use App\Domain\Product\ProductRepository;
use App\Domain\Sale\PaymentMethod;
use App\Domain\Sale\Sale;
use App\Domain\Sale\SaleLine;
use App\Domain\Sale\SaleRepository;
use App\Domain\Shared\Clock;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Domain\Shared\TransactionManager;

/**
 * Cas d'usage : encaisser une vente.
 *
 * RÈGLE DE SÉCURITÉ : le navigateur n'envoie que des identifiants de produits,
 * des quantités et un pourcentage de remise. Les PRIX sont toujours relus en
 * base de données : modifier la page dans le navigateur ne permet pas de tricher.
 */
final class CheckoutSale
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly SaleRepository $sales,
        private readonly CustomerRepository $customers,
        private readonly AuditLog $audit,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @param array<int, array{productId:int, quantity:int}> $items
     */
    public function execute(
        array $items,
        PaymentMethod $method,
        ?Money $amountTendered,
        int $cashierId,
        int $discountPercent = 0,
        ?int $customerId = null,
    ): Sale {
        if ($items === [] || count($items) > 200) {
            throw new DomainException('Le ticket doit contenir entre 1 et 200 lignes.');
        }
        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new DomainException('La remise doit être comprise entre 0 et 100 %.');
        }
        if ($customerId !== null && $this->customers->find($customerId) === null) {
            throw new DomainException('Le client sélectionné n’existe plus.');
        }

        return $this->transaction->run(function () use ($items, $method, $amountTendered, $cashierId, $discountPercent, $customerId): Sale {
            // 1. Regrouper les quantités d'un même produit (scanné deux fois, par exemple).
            $quantities = [];
            foreach ($items as $item) {
                $quantities[$item['productId']] = ($quantities[$item['productId']] ?? 0) + $item['quantity'];
            }

            // 2. Construire les lignes avec les prix officiels de la base, remise comprise.
            $lines = [];
            foreach ($quantities as $productId => $quantity) {
                $product = $this->products->find($productId);
                if ($product === null || !$product->active) {
                    throw new DomainException('Un article du ticket n’existe plus ou a été désactivé.');
                }
                if (!$product->hasEnoughStock($quantity)) {
                    throw new DomainException(sprintf('Stock insuffisant pour « %s » (%d disponible(s)).', $product->name, $product->stock));
                }
                $lines[] = new SaleLine(
                    $product->id,
                    $product->name,
                    $product->price,
                    $product->vatRate,
                    $quantity,
                    Sale::discountFor($product->price->multiply($quantity), $discountPercent),
                );
            }

            // 3. Créer la vente : c'est l'entité Sale qui vérifie le paiement.
            $now = $this->clock->now();
            $total = array_reduce($lines, fn (Money $sum, SaleLine $l) => $sum->add($l->total), Money::zero());
            $tendered = $method->isElectronic() ? $total : ($amountTendered ?? Money::zero());

            $sale = new Sale(
                id: null,
                number: $this->sales->nextNumber((int) $now->format('Y')),
                createdAt: $now,
                cashierId: $cashierId,
                lines: $lines,
                paymentMethod: $method,
                amountTendered: $tendered,
                discountPercent: $discountPercent,
                customerId: $customerId,
            );
            $saleId = $this->sales->save($sale);

            // 4. Sortir le stock. Le « false » protège contre deux caisses qui
            //    vendraient le dernier article au même moment.
            foreach ($lines as $line) {
                if (!$this->products->decrementStock($line->productId, $line->quantity)) {
                    throw new DomainException('Stock insuffisant pour « ' . $line->productName . ' ».');
                }
            }

            $this->audit->record($cashierId, 'sale.completed', [
                'sale' => $sale->number,
                'total' => $sale->total->cents,
                'payment' => $method->value,
                'discount' => $discountPercent,
            ]);

            return $this->sales->find($saleId) ?? throw new \LogicException('Vente introuvable après enregistrement.');
        });
    }
}
