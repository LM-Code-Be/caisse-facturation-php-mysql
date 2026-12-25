<?php /** Modification d'une catégorie. @var \App\Domain\Category\Category $editing */ ?>
<div class="mb-3"><a href="/categories" class="text-muted small"><?= icon('arrow-left') ?> Retour aux catégories</a></div>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h2>Modifier la catégorie</h2></div>
            <div class="card-body">
                <?php $formAction = '/categories/' . $editing->id; require __DIR__ . '/_fields.php'; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="text-danger"><?= icon('trash3', 'me-1') ?>Supprimer</h2></div>
            <div class="card-body">
                <p class="small text-muted">Possible uniquement si aucun produit n’est rattaché à cette catégorie. Sinon, désactivez-la.</p>
                <form method="post" action="/categories/<?= e($editing->id) ?>/delete" data-confirm="Supprimer la catégorie « <?= e($editing->name) ?> » ?">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-danger w-100">Supprimer la catégorie</button>
                </form>
            </div>
        </div>
    </div>
</div>
