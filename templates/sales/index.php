<?php
/**
 * Ventes d'une journée.
 * @var \DateTimeImmutable $day
 * @var \App\Domain\Sale\Sale[] $sales
 * @var array $report résumé de la journée (DailyClosingReport)
 */
$previous = $day->modify('-1 day')->format('Y-m-d');
$next = $day->modify('+1 day');
$isToday = $day->format('Y-m-d') === $today->format('Y-m-d');
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="btn-group">
        <a class="btn btn-outline-secondary" href="/sales?date=<?= e($previous) ?>" aria-label="Jour précédent"><?= icon('chevron-left') ?></a>
        <?php if (!$isToday): ?>
            <a class="btn btn-outline-secondary" href="/sales?date=<?= e($next->format('Y-m-d')) ?>" aria-label="Jour suivant"><?= icon('chevron-right') ?></a>
        <?php endif; ?>
    </div>
    <form method="get" action="/sales" class="d-flex gap-2">
        <input type="date" class="form-control" name="date" value="<?= e($day->format('Y-m-d')) ?>" max="<?= e($today->format('Y-m-d')) ?>" aria-label="Choisir un jour">
        <button class="btn btn-outline-secondary">Afficher</button>
    </form>
    <h2 class="h5 fw-semibold mb-0 ms-md-2 text-capitalize"><?= date_long($day) ?></h2>
    <?php if (!$isToday): ?><a href="/sales" class="ms-auto">Revenir à aujourd’hui</a><?php endif; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card kpi"><div class="kpi-label">Total encaissé</div><div class="kpi-value"><?= money($report['total']) ?></div><div class="kpi-sub"><?= plural($report['count'], 'vente') ?></div></div>
    </div>
    <?php foreach ($report['byPayment'] as $payment): ?>
        <div class="col-6 col-lg-3">
            <div class="card kpi"><div class="kpi-label"><?= e($payment['label']) ?></div><div class="kpi-value"><?= money($payment['total']) ?></div><div class="kpi-sub"><?= plural($payment['count'], 'paiement') ?></div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <?php if ($sales === []): ?>
        <div class="empty-state"><?= icon('receipt') ?>Aucune vente ce jour-là.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr><th>Ticket</th><th>Heure</th><th>Client</th><th>Vendeur</th><th>Paiement</th><th>Statut</th><th class="num">Total</th></tr>
                </thead>
                <tbody>
                <?php foreach ($sales as $sale): ?>
                    <tr class="<?= $sale->isVoided() ? 'is-voided' : '' ?>">
                        <td><a class="row-link" href="/sales/<?= e($sale->id) ?>"><?= e($sale->number) ?></a></td>
                        <td><?= e($sale->createdAt->format('H:i')) ?></td>
                        <td><?= $sale->customerName ? e($sale->customerName) : '<span class="text-muted">—</span>' ?></td>
                        <td><?= e($sale->cashierName) ?></td>
                        <td><?= icon($sale->paymentMethod->icon(), 'text-muted me-1') ?><?= e($sale->paymentMethod->label()) ?></td>
                        <td>
                            <span class="badge-soft <?= $sale->isVoided() ? 'danger' : 'success' ?>"><?= e($sale->status->label()) ?></span>
                            <?php if ($sale->hasDiscount()): ?><span class="badge-soft brand">−<?= e($sale->discountPercent) ?> %</span><?php endif; ?>
                        </td>
                        <td class="num fw-semibold"><?= money($sale->total) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
