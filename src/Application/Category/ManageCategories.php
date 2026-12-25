<?php

declare(strict_types=1);

namespace App\Application\Category;

use App\Domain\Audit\AuditLog;
use App\Domain\Category\Category;
use App\Domain\Category\CategoryRepository;
use App\Domain\Shared\DomainException;

/**
 * Cas d'usage : créer, modifier et supprimer les catégories (réservé au gérant).
 */
final class ManageCategories
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly AuditLog $audit,
    ) {
    }

    /**
     * @param array{name?:string, color?:string, icon?:string, position?:string, active?:string} $input
     */
    public function save(?int $id, array $input, int $userId): int
    {
        if ($id !== null && $this->categories->find($id) === null) {
            throw new DomainException('Catégorie introuvable.');
        }
        $position = trim((string) ($input['position'] ?? '0'));
        if ($position !== '' && !ctype_digit($position)) {
            throw new DomainException('L’ordre d’affichage doit être un nombre entier.');
        }

        $category = new Category(
            id: $id,
            name: trim((string) ($input['name'] ?? '')),
            color: (string) ($input['color'] ?? ''),
            icon: (string) ($input['icon'] ?? ''),
            position: (int) $position,
            active: ($input['active'] ?? '1') === '1',
        );
        $savedId = $this->categories->save($category);
        $this->audit->record($userId, $id === null ? 'category.created' : 'category.updated', ['category' => $savedId, 'name' => $category->name]);

        return $savedId;
    }

    /** Une catégorie qui contient encore des produits ne peut pas être supprimée. */
    public function delete(int $id, int $userId): void
    {
        $category = $this->categories->find($id) ?? throw new DomainException('Catégorie introuvable.');
        $count = $this->categories->countProducts($id);
        if ($count > 0) {
            throw new DomainException(sprintf(
                'La catégorie « %s » contient encore %d produit(s). Déplacez-les ou désactivez la catégorie.',
                $category->name,
                $count,
            ));
        }
        $this->categories->delete($id);
        $this->audit->record($userId, 'category.deleted', ['category' => $id, 'name' => $category->name]);
    }
}
