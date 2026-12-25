<?php
/**
 * Rapport des ventes d'une période.
 * @var array $report voir PeriodReport::execute()
 * @var array<string, string> $presets
 */
$from = $report['from']->format('Y-m-d');
$to = $report['to']->format('Y-m-d');
$dayLabel = fn (string $d) => (new DateTimeImmutable($d))->format('d/m');
$categoryTotal = max(1, array_sum(array_column($report['byCategory'], 'total')));
$paymentTotal = max(1, $report['total']->cents);
$maxHour = max([1, ...array_column($report['byHour'], 'count')]);
?>
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <nav class="preset-nav" aria-label="Périodes rapides">
            <?php foreach ($presets as $key => $label): ?>
                <a href="/reports?preset=<?= e($key) ?>" class="btn btn-sm <?= $preset === $key ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="get" action="/reports" class="d-flex flex-wrap align-items-center gap-2 ms-xl-auto">
            <label class="small text-muted" for="from">Du</label>
            <input type="date" class="form-control form-control-sm w-auto" id="from" name="from" value="<?= e($from) ?>">
            <label class="small text-muted" for="to">au</label>
            <input type="date" class="form-control form-control-sm w-auto" id="to" name="to" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-secondary">Afficher</button>
        </form>
        <a href="/reports/export?from=<?= e($from) ?>&amp;to=<?= e($to) ?>" class="btn btn-sm btn-success btn-icon"><?= icon('file-earmark-spreadsheet') ?>Exporter (Excel / CSV)</a>
    </div>
</div>

<p class="text-muted">Période du <strong><?= date_long($report['from'], false) ?></strong> au <strong><?= date_long($report['to'], false) ?></strong> · ventes validées uniquement.</p>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi kpi-hero">
            <div class="kpi-icon"><?= icon('cash-stack') ?></div>
            <div class="kpi-label">Chiffre d’affaires TTC</div>
            <div class="kpi-value"><?= money($report['total']) ?></div>
            <div class="kpi-sub">HT : <?= money($report['net']) ?> · TVA : <?= money($report['vat']) ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi">
            <div class="kpi-icon success"><?= icon('receipt') ?></div>
            <div class="kpi-label">Nombre de ventes</div>
            <div class="kpi-value"><?= e($report['count']) ?></div>
            <div class="kpi-sub"><?= plural($report['items'], 'article vendu', 'articles vendus') ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi">
            <div class="kpi-icon info"><?= icon('basket') ?></div>
            <div class="kpi-label">Panier moyen</div>
            <div class="kpi-value"><?= money($report['average']) ?></div>
            <div class="kpi-sub">par vente</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi">
            <div class="kpi-icon warning"><?= icon('percent') ?></div>
            <div class="kpi-label">Remises accordées</div>
            <div class="kpi-value"><?= money($report['discount']) ?></div>
            <div class="kpi-sub">déjà déduites du chiffre d’affaires</div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h2><?= icon('graph-up', 'text-brand me-1') ?>Évolution du chiffre d’affaires</h2></div>
    <div class="card-body">
        <?php if ($report['count'] === 0): ?>
            <div class="empty-state"><?= icon('bar-chart') ?>Aucune vente sur cette période.</div>
        <?php else: ?>
            <?= bar_chart($report['daily'], $dayLabel) ?>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('wallet2', 'text-brand me-1') ?>Par moyen de paiement</h2></div>
            <ul class="list-clean">
                <?php foreach ($report['byPayment'] as $p): ?>
                    <li class="d-block">
                        <div class="d-flex justify-content-between mb-1">
                            <span><?= icon($p['method']->icon(), 'text-muted me-1') ?><?= e($p['method']->label()) ?> <small class="text-muted">· <?= plural($p['count'], 'vente') ?></small></span>
                            <strong><?= money($p['total']) ?></strong>
                        </div>
                        <?= progress_bar($p['total']->cents / $paymentTotal * 100) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('tags', 'text-brand me-1') ?>Par catégorie</h2></div>
            <?php if ($report['byCategory'] === []): ?>
                <div class="empty-state"><?= icon('tags') ?>Aucune donnée.</div>
            <?php else: ?>
                <ul class="list-clean">
                    <?php foreach ($report['byCategory'] as $cat): ?>
                        <li class="d-block cat-<?= e($cat['color']) ?>">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="d-flex align-items-center gap-2"><span class="cat-dot"></span><?= e($cat['name']) ?> <small class="text-muted">· <?= plural($cat['quantity'], 'article') ?></small></span>
                                <strong><?= money($cat['total']) ?></strong>
                            </div>
                            <?= progress_bar($cat['total'] / $categoryTotal * 100) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('trophy', 'text-brand me-1') ?>Top 10 des ventes</h2></div>
            <?php if ($report['topProducts'] === []): ?>
                <div class="empty-state"><?= icon('trophy') ?>Aucune donnée.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>#</th><th>Article</th><th class="num">Qté</th><th class="num">Total TTC</th></tr></thead>
                        <tbody>
                        <?php foreach ($report['topProducts'] as $i => $product): ?>
                            <tr><td class="text-muted"><?= e($i + 1) ?></td><td class="fw-semibold"><?= e($product['name']) ?></td><td class="num"><?= e($product['quantity']) ?></td><td class="num"><?= money($product['total']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('bank', 'text-brand me-1') ?>Récapitulatif TVA</h2></div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Taux</th><th class="num">Base HT</th><th class="num">TVA</th><th class="num">TTC</th></tr></thead>
                    <tbody>
                    <?php foreach ($report['byVat'] as $row): ?>
                        <tr><td><?= e($row['rate']->label()) ?></td><td class="num"><?= money($row['net']) ?></td><td class="num"><?= money($row['vat']) ?></td><td class="num"><?= money($row['gross']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if ($report['byVat'] === []): ?><tr><td colspan="4" class="text-muted text-center">Aucune donnée</td></tr><?php endif; ?>
                    </tbody>
                    <tfoot><tr class="fw-bold"><td>Total</td><td class="num"><?= money($report['net']) ?></td><td class="num"><?= money($report['vat']) ?></td><td class="num"><?= money($report['total']) ?></td></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-3">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('clock', 'text-brand me-1') ?>Affluence par heure</h2></div>
            <?php if ($report['byHour'] === []): ?>
                <div class="empty-state"><?= icon('clock') ?>Aucune donnée.</div>
            <?php else: ?>
                <ul class="list-clean">
                    <?php foreach ($report['byHour'] as $h): ?>
                        <li class="py-2">
                            <span class="small text-muted nowrap"><?= e(sprintf('%02dh', $h['hour'])) ?></span>
                            <span class="flex-grow-1"><?= progress_bar($h['count'] / $maxHour * 100) ?></span>
                            <span class="small fw-semibold"><?= e($h['count']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
