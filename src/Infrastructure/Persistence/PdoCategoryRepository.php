<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Category\Category;
use App\Domain\Category\CategoryRepository;
use PDO;

final class PdoCategoryRepository implements CategoryRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $id): ?Category
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function all(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM categories' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY position, name';

        return array_map(fn (array $row) => $this->hydrate($row), $this->pdo->query($sql)->fetchAll());
    }

    public function save(Category $category): int
    {
        $params = [
            'name' => $category->name,
            'color' => $category->color,
            'icon' => $category->icon,
            'position' => $category->position,
            'active' => $category->active ? 1 : 0,
        ];

        if ($category->id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO categories (name, color, icon, position, active, created_at)
                 VALUES (:name, :color, :icon, :position, :active, :now)'
            );
            $stmt->execute($params + ['now' => date('Y-m-d H:i:s')]);

            return (int) $this->pdo->lastInsertId();
        }

        $stmt = $this->pdo->prepare(
            'UPDATE categories SET name = :name, color = :color, icon = :icon, position = :position, active = :active
             WHERE id = :id'
        );
        $stmt->execute($params + ['id' => $category->id]);

        return $category->id;
    }

    public function countProducts(int $id): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => $id]);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Category
    {
        return new Category(
            id: (int) $row['id'],
            name: $row['name'],
            color: $row['color'],
            icon: $row['icon'],
            position: (int) $row['position'],
            active: (bool) $row['active'],
        );
    }
}
