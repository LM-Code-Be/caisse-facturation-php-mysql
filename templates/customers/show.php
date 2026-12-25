<?php
/**
 * Fiche client : coordonnées, notes, statistiques et historique d'achats.
 * @var \App\Domain\Customer\Customer $customer
 * @var array{visits:int, total:int, last:?string} $stats
 * @var \App\Domain\Sale\Sale[] $sales
 */
$average = $stats['visits'] > 0 ? intdiv($stats['total'], $stats['visits']) : 0;
?>
<div class="mb-3"><a href="/customers" class="text-muted small"><?= icon('arrow-left') ?> Retour aux clients</a></div>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-body text-center pt-4">
                <span class="avatar avatar-lg avatar-light mb-2"><?= initials($customer->name) ?></span>
                <h2 class="h5 fw-bold mb-0"><?= e($customer->name) ?></h2>
                <?php if ($customer->vatNumber): ?><p class="text-muted small mono mb-0">TVA <?= e($customer->vatNumber) ?></p><?php endif; ?>
            </div>
            <ul class="list-clean border-top">
                <li><?= icon('telephone', 'text-muted') ?><span><?= e($customer->phone ?? '—') ?></span></li>
                <li><?= icon('envelope', 'text-muted') ?><span class="text-break"><?= e($customer->email ?? '—') ?></span></li>
                <li><?= icon('geo-alt', 'text-muted') ?><span><?= $customer->address ? nl2br(e($customer->address)) : '<span class="text-muted">Adresse non renseignée</span>' ?></span></li>
            </ul>
            <div class="card-body border-top">
                <a href="/customers/<?= e($customer->id) ?>/edit" class="btn btn-outline-secondary w-100 btn-icon justify-content-center"><?= icon('pencil') ?>Modifier la fiche</a>
            </div>
        </div>
        <?php if ($customer->notes): ?>
            <div class="card">
                <div class="card-header"><h2><?= icon('sticky', 'text-warning me-1') ?>Notes</h2></div>
                <div class="card-body"><?= nl2br(e($customer->notes)) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-xl-8">
        <div class="row g-3 mb-3">
            <div class="col-sm-4"><div class="card kpi"><div class="kpi-icon"><?= icon('bag-check') ?></div><div class="kpi-label">Achats</div><div class="kpi-value"><?= e($stats['visits']) ?></div></div></div>
            <div class="col-sm-4"><div class="card kpi"><div class="kpi-icon success"><?= icon('cash-stack') ?></div><div class="kpi-label">Total dépensé</div><div class="kpi-value"><?= money($stats['total']) ?></div><div class="kpi-sub">Panier moyen : <?= money($average) ?></div></div></div>
            <div class="col-sm-4"><div class="card kpi"><div class="kpi-icon info"><?= icon('calendar-check') ?></div><div class="kpi-label">Dernière visite</div><div class="kpi-value fs-5"><?= $stats['last'] ? date_fr($stats['last'], false) : '—' ?></div></div></div>
        </div>

        <div class="card">
            <div class="card-header"><h2><?= icon('clock-history', 'text-brand me-1') ?>Historique d’achats</h2></div>
            <?php if ($sales === []): ?>
                <div class="empty-state"><?= icon('receipt') ?>Aucun achat enregistré pour ce client.<br><span class="small">Associez-le à une vente depuis l’écran de caisse.</span></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>Ticket</th><th>Date</th><th>Articles</th><th>Statut</th><th class="num">Total</th></tr></thead>
                        <tbody>
                        <?php foreach ($sales as $sale): ?>
                            <tr class="<?= $sale->isVoided() ? 'is-voided' : '' ?>">
                                <td><a class="row-link" href="/sales/<?= e($sale->id) ?>"><?= e($sale->number) ?></a></td>
                                <td class="nowrap"><?= date_fr($sale->createdAt) ?></td>
                                <td class="small text-muted"><?= e(implode(', ', array_map(fn ($l) => $l->productName, $sale->lines))) ?></td>
                                <td><span class="badge-soft <?= $sale->isVoided() ? 'danger' : 'success' ?>"><?= e($sale->status->label()) ?></span></td>
                                <td class="num fw-semibold"><?= money($sale->total) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
