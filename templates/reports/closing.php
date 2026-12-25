<?php
/**
 * Clôture de caisse (rapport Z) d'une journée.
 * Avec ?print=1, la page s'affiche dans la mise en page d'impression.
 * @var array $report voir DailyClosingReport::execute()
 */
$date = $report['date']->format('Y-m-d');
$cash = $report['byPayment']['cash'];
?>
<?php if ($print): ?>
<article class="report">
    <h1><?= e($company['company_name'] ?: $appName) ?></h1>
    <p class="muted"><?= nl2br(e($company['company_address'])) ?><?= $company['company_vat'] ? ' · TVA ' . e($company['company_vat']) : '' ?></p>
    <h2>Clôture de caisse du <?= date_fr($report['date'], false) ?></h2>

    <div class="report-kpis">
        <div class="report-kpi accent"><span>Total encaissé</span><strong><?= money($report['total']) ?></strong><span><?= plural($report['count'], 'vente') ?></span></div>
        <?php foreach ($report['byPayment'] as $p): ?>
            <div class="report-kpi"><span><?= e($p['label']) ?></span><strong><?= money($p['total']) ?></strong><span><?= plural($p['count'], 'paiement') ?></span></div>
        <?php endforeach; ?>
    </div>

    <h3>Ventilation de la TVA</h3>
    <table>
        <thead><tr><th>Taux</th><th class="num">Base HT</th><th class="num">TVA</th><th class="num">Total TTC</th></tr></thead>
        <tbody>
        <?php foreach ($report['byVat'] as $row): ?>
            <tr><td><?= e($row['rate']->label()) ?></td><td class="num"><?= money($row['net']) ?></td><td class="num"><?= money($row['vat']) ?></td><td class="num"><?= money($row['gross']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="muted">Ventes annulées : <?= e($report['voidedCount']) ?> (<?= money($report['voidedTotal']) ?>), non comprises dans les totaux.</p>
    <p><strong>Espèces attendues dans le tiroir : <?= money($cash['total']) ?></strong> (hors fond de caisse).</p>

    <div class="report-sign"><div>Compté par</div><div>Signature</div></div>
    <p class="muted small">Édité le <?= e(date('d/m/Y à H:i')) ?> · <?= e($appName) ?></p>
</article>
<?php else: ?>
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap align-items-center gap-2">
        <form method="get" action="/reports/closing" class="d-flex gap-2">
            <input type="date" class="form-control" name="date" value="<?= e($date) ?>" aria-label="Jour">
            <button class="btn btn-outline-secondary">Afficher</button>
        </form>
        <h2 class="h5 fw-semibold mb-0 ms-md-2"><?= date_long($report['date']) ?></h2>
        <a class="btn btn-primary btn-icon ms-auto" target="_blank" rel="noopener" href="/reports/closing?print=1&amp;date=<?= e($date) ?>"><?= icon('printer') ?>Imprimer la clôture</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi kpi-hero"><div class="kpi-icon"><?= icon('calculator') ?></div><div class="kpi-label">Total encaissé</div><div class="kpi-value"><?= money($report['total']) ?></div><div class="kpi-sub"><?= plural($report['count'], 'vente') ?></div></div>
    </div>
    <?php foreach ($report['byPayment'] as $key => $p): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card kpi">
                <div class="kpi-icon <?= $key === 'cash' ? 'success' : 'info' ?>"><?= icon(\App\Domain\Sale\PaymentMethod::from($key)->icon()) ?></div>
                <div class="kpi-label"><?= e($p['label']) ?></div>
                <div class="kpi-value"><?= money($p['total']) ?></div>
                <div class="kpi-sub"><?= plural($p['count'], 'paiement') ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><h2>Ventilation de la TVA</h2></div>
            <?php if ($report['byVat'] === []): ?>
                <div class="empty-state"><?= icon('receipt') ?>Aucune vente validée ce jour-là.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Taux</th><th class="num">Base HT</th><th class="num">TVA</th><th class="num">Total TTC</th></tr></thead>
                        <tbody>
                        <?php foreach ($report['byVat'] as $row): ?>
                            <tr><td><?= e($row['rate']->label()) ?></td><td class="num"><?= money($row['net']) ?></td><td class="num"><?= money($row['vat']) ?></td><td class="num"><?= money($row['gross']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('cash-coin', 'text-success me-1') ?>Contrôle du tiroir-caisse</h2></div>
            <div class="card-body">
                <p class="mb-2">Espèces encaissées aujourd’hui :</p>
                <p class="display-6 fw-bold"><?= money($cash['total']) ?></p>
                <p class="small text-muted mb-0">Comptez le tiroir, retirez le fond de caisse : le montant restant doit correspondre à ce total.</p>
                <hr>
                <p class="small mb-0 text-muted">Ventes annulées : <?= e($report['voidedCount']) ?> (<?= money($report['voidedTotal']) ?>), non comprises dans les totaux.</p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
