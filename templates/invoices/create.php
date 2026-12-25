<?php
/**
 * Choix du client à facturer.
 * @var \App\Domain\Sale\Sale $sale
 * @var \App\Domain\Customer\Customer[] $customers
 */
$returnUrl = '/sales/' . $sale->id . '/invoice';
?>
<div class="mb-3"><a href="/sales/<?= e($sale->id) ?>" class="text-muted small"><?= icon('arrow-left') ?> Retour à la vente</a></div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('receipt', 'text-brand me-1') ?>Vente <?= e($sale->number) ?></h2></div>
            <div class="card-body">
                <p class="text-muted mb-1"><?= date_fr($sale->createdAt) ?> · <?= plural($sale->itemCount(), 'article') ?></p>
                <p class="display-6 fw-bold mb-3"><?= money($sale->total) ?></p>
                <ul class="list-unstyled small mb-0">
                    <?php foreach ($sale->lines as $line): ?>
                        <li class="d-flex justify-content-between"><span><?= e($line->quantity) ?> × <?= e($line->productName) ?></span><span><?= money($line->total) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('person-vcard', 'text-brand me-1') ?>Client à facturer</h2></div>
            <div class="card-body">
                <?php if ($customers === []): ?>
                    <div class="empty-state"><?= icon('people') ?>Aucun client enregistré.</div>
                <?php else: ?>
                    <form method="post" action="/sales/<?= e($sale->id) ?>/invoice" class="vstack gap-3">
                        <?= csrf_field() ?>
                        <div>
                            <label class="form-label" for="customer_id">Client</label>
                            <select class="form-select form-select-lg" id="customer_id" name="customer_id" required>
                                <option value="">— Choisir un client —</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?= e($customer->id) ?>" <?= $customer->id === $sale->customerId ? 'selected' : '' ?>>
                                        <?= e($customer->name) ?><?= $customer->vatNumber ? ' · ' . e($customer->vatNumber) : '' ?><?= $customer->canBeInvoiced() ? '' : ' (adresse manquante)' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">L’adresse du client est obligatoire sur une facture.</div>
                        </div>
                        <div class="alert alert-info small mb-0">
                            <?= icon('info-circle-fill') ?>
                            <div>Une facture émise ne peut plus être modifiée ni supprimée. Son numéro suit la séquence de l’année.</div>
                        </div>
                        <button class="btn btn-primary btn-lg btn-icon justify-content-center"><?= icon('file-earmark-check') ?>Créer la facture</button>
                    </form>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-3 mt-3 small">
                    <a href="/customers/new?return=<?= e(rawurlencode($returnUrl)) ?>"><?= icon('person-plus') ?> Nouveau client</a>
                    <?php if ($sale->customerId): ?>
                        <a href="/customers/<?= e($sale->customerId) ?>/edit?return=<?= e(rawurlencode($returnUrl)) ?>"><?= icon('pencil') ?> Compléter la fiche de <?= e($sale->customerName) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
