<?php
/**
 * Détail d'une vente.
 * @var \App\Domain\Sale\Sale $sale
 * @var ?\App\Domain\Invoice\Invoice $invoice
 */
$isManager = $currentUser->isManager();
?>
<div class="mb-3"><a href="/sales?date=<?= e($sale->createdAt->format('Y-m-d')) ?>" class="text-muted small"><?= icon('arrow-left') ?> Ventes du <?= date_fr($sale->createdAt, false) ?></a></div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <h2><?= icon('receipt', 'text-brand me-1') ?><?= e($sale->number) ?></h2>
                <span class="badge-soft <?= $sale->isVoided() ? 'danger' : 'success' ?>"><?= e($sale->status->label()) ?></span>
                <?php if ($invoice): ?><span class="badge-soft brand">Facturée</span><?php endif; ?>
            </div>
            <div class="card-body border-bottom">
                <dl class="meta-grid mb-0">
                    <div><dt>Date</dt><dd><?= date_fr($sale->createdAt) ?></dd></div>
                    <div><dt>Vendeur</dt><dd><?= e($sale->cashierName) ?></dd></div>
                    <div><dt>Paiement</dt><dd><?= icon($sale->paymentMethod->icon(), 'me-1') ?><?= e($sale->paymentMethod->label()) ?></dd></div>
                    <div><dt>Client</dt><dd>
                        <?php if ($sale->customerId): ?>
                            <a href="/customers/<?= e($sale->customerId) ?>"><?= e($sale->customerName) ?></a>
                        <?php else: ?>
                            <span class="text-muted">Client de passage</span>
                        <?php endif; ?>
                    </dd></div>
                </dl>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Article</th><th class="num">Qté</th><th class="num">Prix unitaire</th><th class="num">TVA</th><?php if ($sale->hasDiscount()): ?><th class="num">Remise</th><?php endif; ?><th class="num">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($sale->lines as $line): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($line->productName) ?></td>
                            <td class="num"><?= e($line->quantity) ?></td>
                            <td class="num"><?= money($line->unitPrice) ?></td>
                            <td class="num"><?= e($line->vatRate->label()) ?></td>
                            <?php if ($sale->hasDiscount()): ?><td class="num text-success">−<?= money($line->discount) ?></td><?php endif; ?>
                            <td class="num"><?= money($line->total) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-7">
                        <h3 class="h6 fw-semibold mb-2">Détail de la TVA</h3>
                        <table class="table table-sm">
                            <thead><tr><th>Taux</th><th class="num">Base HT</th><th class="num">TVA</th><th class="num">TTC</th></tr></thead>
                            <tbody>
                            <?php foreach ($sale->vatBreakdown() as $row): ?>
                                <tr><td><?= e($row['rate']->label()) ?></td><td class="num"><?= money($row['net']) ?></td><td class="num"><?= money($row['vat']) ?></td><td class="num"><?= money($row['gross']) ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-5">
                        <ul class="list-unstyled mb-0">
                            <?php if ($sale->hasDiscount()): ?>
                                <li class="d-flex justify-content-between text-muted"><span>Sous-total</span><span><?= money($sale->subtotal) ?></span></li>
                                <li class="d-flex justify-content-between text-success"><span>Remise <?= e($sale->discountPercent) ?> %</span><span>−<?= money($sale->discount) ?></span></li>
                            <?php endif; ?>
                            <li class="d-flex justify-content-between fs-4 fw-bold mt-1"><span>Total TTC</span><span><?= money($sale->total) ?></span></li>
                            <?php if ($sale->paymentMethod->value === 'cash'): ?>
                                <li class="d-flex justify-content-between text-muted"><span>Reçu</span><span><?= money($sale->amountTendered) ?></span></li>
                                <li class="d-flex justify-content-between text-muted"><span>Rendu</span><span><?= money($sale->change) ?></span></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><h2>Actions</h2></div>
            <div class="card-body stack-actions">
                <a class="btn btn-outline-secondary btn-icon justify-content-center" href="/sales/<?= e($sale->id) ?>/ticket" target="_blank" rel="noopener"><?= icon('printer') ?>Imprimer le ticket</a>
                <?php if ($invoice): ?>
                    <a class="btn btn-primary btn-icon justify-content-center" href="/invoices/<?= e($invoice->id) ?>" target="_blank" rel="noopener"><?= icon('file-earmark-text') ?>Voir la facture <?= e($invoice->number) ?></a>
                <?php elseif (!$sale->isVoided()): ?>
                    <a class="btn btn-primary btn-icon justify-content-center" href="/sales/<?= e($sale->id) ?>/invoice"><?= icon('file-earmark-plus') ?>Établir une facture</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($sale->isVoided()): ?>
            <div class="card border-danger-subtle">
                <div class="card-header"><h2 class="text-danger"><?= icon('x-octagon', 'me-1') ?>Vente annulée</h2></div>
                <div class="card-body">
                    <p class="mb-1"><?= date_fr($sale->voidedAt) ?> par <strong><?= e($voidedBy?->displayName ?? '—') ?></strong></p>
                    <p class="text-muted mb-0">Motif : <?= e($sale->voidReason) ?></p>
                </div>
            </div>
        <?php elseif ($isManager && !$invoice): ?>
            <div class="card">
                <div class="card-header"><h2><?= icon('x-octagon', 'text-danger me-1') ?>Annuler la vente</h2></div>
                <div class="card-body">
                    <p class="text-muted small">La vente reste dans l’historique avec le statut « annulée ». Le stock est remis à jour.</p>
                    <form method="post" action="/sales/<?= e($sale->id) ?>/void" class="vstack gap-2" data-confirm="Annuler définitivement la vente <?= e($sale->number) ?> ?">
                        <?= csrf_field() ?>
                        <label class="form-label mb-0" for="reason">Motif (obligatoire)</label>
                        <input class="form-control" id="reason" name="reason" required minlength="5" maxlength="255" placeholder="Ex. : erreur de saisie, client remboursé">
                        <button class="btn btn-outline-danger">Annuler la vente</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
