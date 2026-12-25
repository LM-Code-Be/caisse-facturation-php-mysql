<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Domain\Audit\AuditLog;
use App\Domain\Category\CategoryRepository;
use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;

/**
 * Cas d'usage : créer ou modifier un produit, et réapprovisionner son stock
 * (réservé au gérant). Chaque changement de prix ou de stock est inscrit
 * dans le journal d'audit.
 */
final class SaveProduct
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
        private readonly AuditLog $audit,
    ) {
    }

    /**
     * @param array{name?:string, category?:string, barcode?:string, price?:string, vat?:string, stock?:string, active?:string} $input
     */
    public function execute(?int $id, array $input, int $userId): int
    {
        $existing = $id !== null ? $this->products->find($id) : null;
        if ($id !== null && $existing === null) {
            throw new DomainException('Produit introuvable.');
        }

        $vat = VatRate::tryFrom((int) ($input['vat'] ?? -1))
            ?? throw new DomainException('Taux de TVA invalide.');

        $stockInput = trim((string) ($input['stock'] ?? ''));
        if ($stockInput !== '' && !ctype_digit($stockInput)) {
            throw new DomainException('Le stock doit être un nombre entier positif, ou vide pour ne pas suivre le stock.');
        }

        $categoryId = (int) ($input['category'] ?? 0) ?: null;
        if ($categoryId !== null && $this->categories->find($categoryId) === null) {
            throw new DomainException('Catégorie introuvable.');
        }

        $barcode = trim((string) ($input['barcode'] ?? ''));

        $product = new Product(
            id: $id,
            name: trim((string) ($input['name'] ?? '')),
            barcode: $barcode === '' ? null : $barcode,
            price: Money::fromInput((string) ($input['price'] ?? '')),
            vatRate: $vat,
            stock: $stockInput === '' ? null : (int) $stockInput,
            active: ($input['active'] ?? '1') === '1',
            categoryId: $categoryId,
        );

        $savedId = $this->products->save($product);

        $details = ['product' => $savedId, 'name' => $product->name, 'price' => $product->price->cents];
        if ($existing !== null && !$existing->price->equals($product->price)) {
            $details['old_price'] = $existing->price->cents;
        }
        $this->audit->record($userId, $existing === null ? 'product.created' : 'product.updated', $details);

        return $savedId;
    }

    /** Ajoute des unités au stock (réception de marchandise). */
    public function restock(int $id, string $quantityInput, int $userId): int
    {
        $product = $this->products->find($id) ?? throw new DomainException('Produit introuvable.');
        if (!$product->tracksStock()) {
            throw new DomainException('Le stock de ce produit n’est pas suivi. Indiquez d’abord un stock dans sa fiche.');
        }
        $quantity = trim($quantityInput);
        if (!ctype_digit($quantity) || (int) $quantity < 1 || (int) $quantity > 100000) {
            throw new DomainException('Indiquez une quantité entre 1 et 100 000.');
        }

        $this->products->incrementStock($id, (int) $quantity);
        $this->audit->record($userId, 'product.restocked', ['product' => $id, 'name' => $product->name, 'added' => (int) $quantity]);

        return $product->stock + (int) $quantity;
    }
}
