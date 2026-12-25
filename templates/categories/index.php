<?php
/**
 * Catégories : liste et formulaire d'ajout.
 * @var \App\Domain\Category\Category[] $categories
 * @var array<int, int> $counts nombre de produits par catégorie
 */
?>
<div class="row g-3">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header">
                <h2><?= icon('tags', 'text-brand me-1') ?>Vos catégories</h2>
                <span class="ms-auto small text-muted">Elles colorent les boutons de la caisse.</span>
            </div>
            <?php if ($categories === []): ?>
                <div class="empty-state"><?= icon('tags') ?>Aucune catégorie. Créez-en une avec le formulaire.</div>
            <?php else: ?>
                <ul class="list-clean">
                    <?php foreach ($categories as $category): ?>
                        <li class="cat-<?= e($category->color) ?> <?= $category->active ? '' : 'opacity-50' ?>">
                            <span class="cat-icon"><?= icon($category->icon) ?></span>
                            <span class="flex-grow-1">
                                <a class="row-link" href="/categories/<?= e($category->id) ?>"><?= e($category->name) ?></a>
                                <small class="d-block text-muted">
                                    <?= plural($counts[$category->id] ?? 0, 'produit') ?>
                                    <?= $category->active ? '' : ' · désactivée' ?>
                                </small>
                            </span>
                            <a href="/products?category=<?= e($category->id) ?>" class="btn btn-sm btn-outline-secondary" title="Voir les produits"><?= icon('box-seam') ?></a>
                            <a href="/categories/<?= e($category->id) ?>" class="btn btn-sm btn-outline-secondary" title="Modifier"><?= icon('pencil') ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><h2><?= icon('plus-circle', 'text-brand me-1') ?>Nouvelle catégorie</h2></div>
            <div class="card-body">
                <?php $editing = null; $formAction = '/categories'; require __DIR__ . '/_fields.php'; ?>
            </div>
        </div>
    </div>
</div>
