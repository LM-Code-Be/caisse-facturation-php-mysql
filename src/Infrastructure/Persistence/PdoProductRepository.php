<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Product\Product;
use App\Domain\Product\ProductRepository;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;
use PDO;

final class PdoProductRepository implements ProductRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $id): ?Product
    {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function search(string $query = '', bool $activeOnly = false, ?int $categoryId = null): array
    {
        $sql = "SELECT * FROM products WHERE (name LIKE :q ESCAPE '!' OR barcode = :exact)";
        $params = ['q' => Sql::likeContains($query), 'exact' => $query];
        if ($activeOnly) {
            $sql .= ' AND active = 1';
        }
        if ($categoryId !== null) {
            $sql .= ' AND category_id = :category';
            $params['category'] = $categoryId;
        }
        $sql .= ' ORDER BY name LIMIT 500';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function save(Product $product): int
    {
        $now = date('Y-m-d H:i:s');
        $params = [
            'category' => $product->categoryId,
            'name' => $product->name,
            'barcode' => $product->barcode,
            'price' => $product->price->cents,
            'vat' => $product->vatRate->value,
            'stock' => $product->stock,
            'active' => $product->active ? 1 : 0,
            'now' => $now,
        ];

        try {
            if ($product->id === null) {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO products (category_id, name, barcode, price_cents, vat_rate, stock, active, created_at, updated_at)
                     VALUES (:category, :name, :barcode, :price, :vat, :stock, :active, :created, :now)'
                );
                $stmt->execute($params + ['created' => $now]);

                return (int) $this->pdo->lastInsertId();
            }

            $stmt = $this->pdo->prepare(
                'UPDATE products SET category_id = :category, name = :name, barcode = :barcode, price_cents = :price, vat_rate = :vat,
                 stock = :stock, active = :active, updated_at = :now WHERE id = :id'
            );
            $stmt->execute($params + ['id' => $product->id]);

            return $product->id;
        } catch (\PDOException $e) {
            if (Sql::isUniqueViolation($e)) {
                throw new DomainException('Ce code-barres est déjà utilisé par un autre produit.');
            }
            throw $e;
        }
    }

    public function decrementStock(int $productId, int $quantity): bool
    {
        // La condition "stock >= :qty" rend l'opération sûre même avec deux caisses :
        // si le stock a changé entre-temps, aucune ligne n'est modifiée.
        $stmt = $this->pdo->prepare(
            'UPDATE products SET stock = stock - :qty WHERE id = :id AND (stock IS NULL OR stock >= :qty2)'
        );
        $stmt->execute(['qty' => $quantity, 'qty2' => $quantity, 'id' => $productId]);

        // Pour un produit sans suivi de stock, "stock - qty" reste NULL : c'est voulu.
        return $stmt->rowCount() === 1;
    }

    public function incrementStock(int $productId, int $quantity): void
    {
        $stmt = $this->pdo->prepare('UPDATE products SET stock = stock + :qty WHERE id = :id AND stock IS NOT NULL');
        $stmt->execute(['qty' => $quantity, 'id' => $productId]);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Product
    {
        return new Product(
            id: (int) $row['id'],
            name: $row['name'],
            barcode: $row['barcode'],
            price: Money::fromCents((int) $row['price_cents']),
            vatRate: VatRate::from((int) $row['vat_rate']),
            stock: $row['stock'] === null ? null : (int) $row['stock'],
            active: (bool) $row['active'],
            categoryId: $row['category_id'] === null ? null : (int) $row['category_id'],
        );
    }
}
