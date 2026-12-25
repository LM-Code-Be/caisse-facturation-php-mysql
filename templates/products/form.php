<?php
/**
 * Formulaire produit (création et modification).
 * Après une erreur, la saisie ($old) est réaffichée plutôt que les valeurs en base.
 * @var ?\App\Domain\Product\Product $product
 * @var \App\Domain\Category\Category[] $categories
 */
$v = fn (string $key, string $fromProduct) => $old[$key] ?? $fromProduct;
$action = $product ? '/products/' . $product->id : '/products/new';
$vat = (int) $v('vat', $product ? (string) $product->vatRate->value : '21');
$active = $v('active', $product ? ($product->active ? '1' : '0') : '1');
$category = (int) $v('category', (string) ($product->categoryId ?? $preselectedCategory ?? ''));
$vatHelp = [0 => 'Exonéré (cartes cadeaux…)', 6 => 'Alimentation, livres…', 12 => 'Restauration…', 21 => 'Taux normal (services, produits)'];
?>
<div class="mb-3"><a href="/products" class="text-muted small"><?= icon('arrow-left') ?> Retour aux produits</a></div>

<form method="post" action="<?= e($action) ?>" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h2>Informations</h2></div>
            <div class="card-body vstack gap-3">
                <div>
                    <label class="form-label" for="name">Nom du produit ou de la prestation</label>
                    <input class="form-control form-control-lg" id="name" name="name" value="<?= e($v('name', $product->name ?? '')) ?>" required maxlength="120" autofocus placeholder="Ex. : Coupe + brushing">
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="price">Prix de vente TTC</label>
                        <div class="input-group">
                            <input class="form-control" id="price" name="price" value="<?= e($v('price', $product ? $product->price->toInput() : '')) ?>" required inputmode="decimal" placeholder="25,00">
                            <span class="input-group-text">€</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="vat">Taux de TVA</label>
                        <select class="form-select" id="vat" name="vat">
                            <?php foreach (\App\Domain\Shared\VatRate::cases() as $rate): ?>
                                <option value="<?= e($rate->value) ?>" <?= $rate->value === $vat ? 'selected' : '' ?>><?= e($rate->label()) ?> — <?= e($vatHelp[$rate->value]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="category">Catégorie</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">Sans catégorie</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= e($c->id) ?>" <?= $c->id === $category ? 'selected' : '' ?>><?= e($c->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text"><a href="/categories">Gérer les catégories</a></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="barcode">Code-barres <span class="text-muted fw-normal">(facultatif)</span></label>
                        <input class="form-control mono" id="barcode" name="barcode" value="<?= e($v('barcode', $product->barcode ?? '')) ?>" maxlength="32" placeholder="Scannez ou saisissez">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><h2>Stock</h2></div>
            <div class="card-body">
                <label class="form-label" for="stock">Quantité en stock</label>
                <input class="form-control" id="stock" name="stock" value="<?= e($v('stock', $product && $product->stock !== null ? (string) $product->stock : '')) ?>" inputmode="numeric" pattern="\d*" placeholder="Non suivi">
                <div class="form-text">Laissez vide pour une prestation ou un article dont le stock n’est pas suivi.</div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-body">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="active" name="active" value="1" <?= $active === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="active">Visible en caisse</label>
                </div>
                <div class="form-text">Un produit désactivé reste dans l’historique des ventes.</div>
            </div>
        </div>
        <div class="d-grid gap-2">
            <button class="btn btn-primary btn-lg btn-icon justify-content-center"><?= icon('check-lg') ?>Enregistrer</button>
            <a href="/products" class="btn btn-outline-secondary">Annuler</a>
        </div>
    </div>
</form>
