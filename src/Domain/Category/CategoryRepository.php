<?php

declare(strict_types=1);

namespace App\Domain\Category;

interface CategoryRepository
{
    public function find(int $id): ?Category;

    /** @return Category[] triées par ordre d'affichage puis par nom */
    public function all(bool $activeOnly = false): array;

    public function save(Category $category): int;

    /** Nombre de produits rattachés à la catégorie. */
    public function countProducts(int $id): int;

    public function delete(int $id): void;
}
