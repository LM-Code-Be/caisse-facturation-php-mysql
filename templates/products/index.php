<?php
/**
 * Catalogue des produits et prestations.
 * @var \App\Domain\Product\Product[] $products
 * @var array<int, \App\Domain\Category\Category> $categories
 */
$isManager = $currentUser->isManager();
?>
<div class="card">
    <div class="card-header">
        <form method="get" action="/products" class="d-flex flex-wrap gap-2 flex-grow-1">
            <div class="input-group flex-grow-1 search-max">
                <span class="input-group-text"><?= icon('search') ?></span>
                <input type="search" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Nom ou code-barres" aria-label="Rechercher">
            </div>
            <select name="category" class="form-select w-auto" data-autosubmit aria-label="Filtrer par catégorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category->id) ?>" <?= $categoryId === $category->id ? 'selected' : '' ?>><?= e($category->name) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-secondary">Rechercher</button>
        </form>
        <?php if ($isManager): ?>
            <a href="/products/new<?= $categoryId ? '?category=' . e($categoryId) : '' ?>" class="btn btn-primary btn-icon"><?= icon('plus-lg') ?>Nouveau produit</a>
        <?php endif; ?>
    </div>

    <?php if ($products === []): ?>
        <div class="empty-state">
            <?= icon('box-seam') ?>
            Aucun produit trouvé.
            <?php if ($isManager): ?><br><a href="/products/new">Ajouter un premier produit</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Produit</th><th>Catégorie</th><th class="num">Prix TTC</th><th class="num">TVA</th><th class="num">Stock</th><th>Statut</th><?php if ($isManager): ?><th></th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($products as $p):
                    $category = $categories[$p->categoryId ?? 0] ?? null; ?>
                    <tr class="<?= $p->active ? '' : 'is-muted' ?>">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="cat-icon cat-<?= e($category->color ?? 'slate') ?>"><?= icon($category->icon ?? 'tag') ?></span>
                                <div>
                                    <?php if ($isManager): ?>
                                        <a class="row-link" href="/products/<?= e($p->id) ?>"><?= e($p->name) ?></a>
                                    <?php else: ?>
                                        <span class="fw-semibold"><?= e($p->name) ?></span>
                                    <?php endif; ?>
                                    <?php if ($p->barcode): ?><div class="small text-muted mono"><?= icon('upc') ?> <?= e($p->barcode) ?></div><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($category): ?>
                                <span class="cat-badge cat-<?= e($category->color) ?>"><?= e($category->name) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="num fw-semibold"><?= money($p->price) ?></td>
                        <td class="num"><?= e($p->vatRate->label()) ?></td>
                        <td class="num">
                            <?php if (!$p->tracksStock()): ?>
                                <span class="text-muted small">Non suivi</span>
                            <?php else: ?>
                                <span class="badge-soft <?= $p->stock === 0 ? 'danger' : ($p->isLowStock($threshold) ? 'warning' : 'success') ?>"><?= e($p->stock) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge-soft <?= $p->active ? 'success' : 'neutral' ?>"><?= $p->active ? 'Actif' : 'Désactivé' ?></span></td>
                        <?php if ($isManager): ?>
                            <td class="num">
                                <?php if ($p->tracksStock()): ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#restockModal"
                                            data-action="/products/<?= e($p->id) ?>/restock" data-name="<?= e($p->name) ?>" data-stock="<?= e($p->stock) ?>"
                                            title="Réapprovisionner"><?= icon('box-arrow-in-down') ?></button>
                                <?php endif; ?>
                                <a href="/products/<?= e($p->id) ?>" class="btn btn-sm btn-outline-secondary" title="Modifier"><?= icon('pencil') ?></a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($isManager): ?>
<div class="modal fade" id="restockModal" tabindex="-1" aria-labelledby="restockTitle" aria-hidden="true" data-restock-modal>
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="/products" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title h5" id="restockTitle"><?= icon('box-arrow-in-down', 'text-brand me-1') ?>Réception de marchandise</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3"><strong data-restock-name></strong><br><span class="text-muted small">Stock actuel : <span data-restock-stock></span></span></p>
                <label class="form-label" for="restock-quantity">Quantité reçue</label>
                <input class="form-control form-control-lg" id="restock-quantity" name="quantity" type="number" min="1" max="100000" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button class="btn btn-primary">Ajouter au stock</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
