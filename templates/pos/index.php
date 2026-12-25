<?php
/**
 * Écran de caisse : catalogue à gauche, ticket en cours à droite.
 * Toute l'interactivité est gérée par public/assets/js/pos.js.
 *
 * @var \App\Domain\Category\Category[] $categories
 * @var \App\Domain\Sale\PaymentMethod[] $methods
 */
?>
<div class="pos" data-pos data-csrf="<?= e(\App\Infrastructure\Security\Csrf::token()) ?>">
    <section class="pos-catalog card" aria-label="Catalogue">
        <div class="pos-toolbar">
            <div class="pos-search">
                <?= icon('search') ?>
                <input type="search" class="form-control" placeholder="Rechercher un produit ou scanner un code-barres…" data-search autocomplete="off" aria-label="Rechercher un produit">
            </div>
            <div class="pos-cats" role="tablist" aria-label="Catégories">
                <button type="button" class="pos-cat active" data-category="">
                    <?= icon('grid') ?>Tout
                </button>
                <?php foreach ($categories as $category): ?>
                    <button type="button" class="pos-cat cat-<?= e($category->color) ?>" data-category="<?= e($category->id) ?>">
                        <?= icon($category->icon) ?><?= e($category->name) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="pos-grid-wrap">
            <div class="pos-grid" data-grid aria-live="polite">
                <p class="pos-empty">Chargement des produits…</p>
            </div>
        </div>
    </section>

    <section class="pos-ticket card" aria-label="Ticket en cours">
        <div class="card-header">
            <h2><?= icon('receipt', 'text-brand me-1') ?>Ticket en cours</h2>
            <button type="button" class="btn btn-sm btn-outline-danger btn-icon" data-clear><?= icon('trash3') ?>Vider</button>
        </div>

        <div class="pos-customer">
            <div data-customer-search>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><?= icon('person-plus') ?></span>
                    <input type="search" class="form-control" placeholder="Associer un client (facultatif)" data-customer-input autocomplete="off" aria-label="Rechercher un client">
                </div>
                <div class="pos-customer-results" data-customer-results hidden></div>
            </div>
            <div class="pos-customer-chip" data-customer-chip hidden>
                <span class="avatar avatar-light" data-customer-initials></span>
                <strong data-customer-name></strong>
                <button type="button" class="btn-close btn-sm" data-customer-remove aria-label="Retirer le client"></button>
            </div>
        </div>

        <ul class="pos-lines" data-lines></ul>

        <div class="pos-summary">
            <div class="pos-summary-row"><span>Sous-total</span><span data-subtotal>0,00 €</span></div>
            <div class="pos-summary-row discount" data-discount-row hidden><span data-discount-label>Remise</span><span data-discount-amount></span></div>
            <div class="pos-total"><span>Total TTC</span><strong data-total>0,00 €</strong></div>
        </div>

        <div class="pos-pay">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="small fw-semibold"><?= icon('percent') ?> Remise</span>
                <div class="discount-picker" data-discounts>
                    <?php foreach ([0, 5, 10, 15, 20] as $percent): ?>
                        <button type="button" class="btn btn-sm <?= $percent === 0 ? 'btn-primary' : 'btn-outline-secondary' ?>" data-discount="<?= $percent ?>"><?= $percent === 0 ? 'Aucune' : $percent . ' %' ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pay-methods" role="radiogroup" aria-label="Moyen de paiement">
                <?php foreach ($methods as $i => $method): ?>
                    <label class="pay-method">
                        <input type="radio" name="method" value="<?= e($method->value) ?>" <?= $i === 0 ? 'checked' : '' ?> data-method>
                        <span><?= icon($method->icon()) ?><?= e($method->label()) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div data-cash-field>
                <div class="input-group">
                    <span class="input-group-text"><?= icon('cash') ?></span>
                    <input class="form-control form-control-lg" inputmode="decimal" placeholder="Montant reçu" data-tendered autocomplete="off" aria-label="Montant reçu en euros">
                    <span class="input-group-text">€</span>
                </div>
                <div class="quick-cash mt-2" data-quick-cash>
                    <button type="button" class="btn btn-outline-secondary" data-cash="exact">Appoint</button>
                    <?php foreach ([5, 10, 20, 50] as $note): ?>
                        <button type="button" class="btn btn-outline-secondary" data-cash="<?= $note ?>"><?= $note ?> €</button>
                    <?php endforeach; ?>
                </div>
            </div>
            <p class="pos-change" data-change hidden><span>À rendre</span><span data-change-amount></span></p>
            <div class="alert alert-danger py-2 mb-0" data-error hidden></div>
            <button type="button" class="btn btn-primary btn-checkout btn-icon justify-content-center" data-checkout disabled>
                <?= icon('check2-circle') ?><span data-checkout-label>Encaisser</span>
            </button>
        </div>
    </section>
</div>

<div class="modal fade" id="saleSuccess" tabindex="-1" aria-labelledby="saleSuccessTitle" aria-hidden="true" data-success-modal>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center p-3">
            <div class="modal-body">
                <div class="success-check"><?= icon('check-lg') ?></div>
                <h2 class="h4 fw-bold" id="saleSuccessTitle">Vente enregistrée</h2>
                <p class="text-muted mb-1" data-success-number></p>
                <p class="success-total mb-1" data-success-total></p>
                <p class="success-change" data-success-change></p>
                <div class="d-grid gap-2 mt-4">
                    <a class="btn btn-outline-secondary btn-icon justify-content-center" data-success-ticket href="/sales" target="_blank" rel="noopener"><?= icon('printer') ?>Imprimer le ticket</a>
                    <a class="btn btn-outline-secondary btn-icon justify-content-center" data-success-invoice href="/invoices"><?= icon('file-earmark-text') ?>Établir une facture</a>
                    <button type="button" class="btn btn-primary btn-lg btn-icon justify-content-center" data-bs-dismiss="modal"><?= icon('plus-lg') ?>Nouvelle vente</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="/assets/js/pos.js"></script>
