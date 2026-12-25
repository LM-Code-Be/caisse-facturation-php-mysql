<?php

declare(strict_types=1);

namespace App\Domain\Category;

use App\Domain\Shared\DomainException;

/**
 * Une catégorie de produits (ex. : « Soins », « Coupes », « Accessoires »).
 *
 * Chaque catégorie a une couleur et une icône : en caisse, les boutons
 * produits prennent la couleur de leur catégorie pour être repérés d'un coup d'œil.
 */
final class Category
{
    /** Couleurs disponibles (clé => libellé). Les teintes sont définies dans app.css. */
    public const COLORS = [
        'blue' => 'Bleu',
        'indigo' => 'Indigo',
        'purple' => 'Violet',
        'pink' => 'Rose',
        'red' => 'Rouge',
        'orange' => 'Orange',
        'amber' => 'Ambre',
        'green' => 'Vert',
        'teal' => 'Turquoise',
        'cyan' => 'Cyan',
        'brown' => 'Brun',
        'slate' => 'Gris',
    ];

    /** Icônes proposées (noms Bootstrap Icons). */
    public const ICONS = [
        'tag', 'bag', 'basket', 'box-seam', 'gift', 'scissors', 'brush', 'droplet',
        'flower1', 'stars', 'heart', 'gem', 'cup-hot', 'egg-fried', 'cake2', 'apple',
        'book', 'pen', 'palette', 'lightning', 'phone', 'headphones', 'house', 'tools',
        'tree', 'sun', 'person', 'emoji-smile', 'award', 'percent',
    ];

    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly string $color,
        public readonly string $icon,
        public readonly int $position = 0,
        public readonly bool $active = true,
    ) {
        if (trim($name) === '' || mb_strlen($name) > 60) {
            throw new DomainException('Le nom de la catégorie est obligatoire (60 caractères maximum).');
        }
        if (!array_key_exists($color, self::COLORS)) {
            throw new DomainException('Couleur de catégorie invalide.');
        }
        if (!in_array($icon, self::ICONS, true)) {
            throw new DomainException('Icône de catégorie invalide.');
        }
        if ($position < 0 || $position > 999) {
            throw new DomainException('L’ordre d’affichage doit être compris entre 0 et 999.');
        }
    }
}
