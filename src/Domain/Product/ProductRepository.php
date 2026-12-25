<?php

declare(strict_types=1);

namespace App\Domain\Product;

/**
 * Contrat d'accès aux produits.
 *
 * Le domaine ne sait pas COMMENT les produits sont stockés (SQLite, MySQL...) :
 * il ne connaît que cette interface. C'est le principe de la clean architecture.
 */
interface ProductRepository
{
    public function find(int $id): ?Product;

    /** @return Product[] */
    public function search(string $query = '', bool $activeOnly = false, ?int $categoryId = null): array;

    public function save(Product $product): int;

    /** Retire $quantity du stock. Retourne false si le stock est insuffisant. */
    public function decrementStock(int $productId, int $quantity): bool;

    public function incrementStock(int $productId, int $quantity): void;
}
