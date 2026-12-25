<?php
/**
 * Tableau de bord.
 * @var array $overview  chiffres clés (voir DashboardOverview)
 * @var \App\Domain\Sale\Sale[] $latest
 * @var \App\Domain\Product\Product[] $lowStock
 */
$hour = (int) $now->format('G');
$greeting = $hour < 12 ? 'Bonjour' : ($hour < 18 ? 'Bon après-midi' : 'Bonsoir');
$firstName = explode(' ', $currentUser->displayName)[0];
$todayKey = $now->format('Y-m-d');
$categoryTotal = max(1, array_sum(array_column($overview['byCategory'], 'total')));
$shortDay = fn (string $day) => (new DateTimeImmutable($day))->format('d/m');
?>
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= e($greeting) ?>, <?= e($firstName) ?> 👋</h2>
        <p class="text-muted mb-0">Voici l’activité de <?= e($company['company_name'] ?: 'votre commerce') ?> · <?= date_long($now) ?></p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($currentUser->isManager()): ?>
            <a href="/reports" class="btn btn-outline-secondary btn-icon"><?= icon('bar-chart-line') ?>Rapports</a>
        <?php endif; ?>
        <a href="/pos" class="btn btn-primary btn-icon"><?= icon('plus-lg') ?>Nouvelle vente</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi kpi-hero">
            <div class="kpi-icon"><?= icon('cash-stack') ?></div>
            <div class="kpi-label">Chiffre d’affaires du jour</div>
            <div class="kpi-value"><?= money($overview['today']['total']) ?></div>
            <?= trend_badge($overview['today']['trend'], 'vs hier') ?>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi">
            <div class="kpi-icon success"><?= icon('receipt') ?></div>
            <div class="kpi-label">Ventes aujourd’hui</div>
            <div class="kpi-value"><?= e($overview['today']['count']) ?></div>
            <div class="kpi-sub">Panier moyen : <strong><?= money($overview['today']['average']) ?></strong></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi">
            <div class="kpi-icon info"><?= icon('calendar-week') ?></div>
            <div class="kpi-label">7 derniers jours</div>
            <div class="kpi-value"><?= money($overview['week']['total']) ?></div>
            <div class="kpi-sub"><?= plural($overview['week']['count'], 'vente') ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi">
            <div class="kpi-icon warning"><?= icon('calendar3') ?></div>
            <div class="kpi-label">Ce mois-ci</div>
            <div class="kpi-value"><?= money($overview['month']['total']) ?></div>
            <?= trend_badge($overview['month']['trend'], 'vs mois dernier') ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header">
                <h2><?= icon('graph-up', 'text-brand me-1') ?>Chiffre d’affaires des 14 derniers jours</h2>
            </div>
            <div class="card-body">
                <?php if (array_sum($overview['last14']) === 0): ?>
                    <div class="empty-state"><?= icon('bar-chart') ?>Le graphique se remplira avec vos premières ventes.</div>
                <?php else: ?>
                    <?= bar_chart($overview['last14'], $shortDay, $todayKey) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('pie-chart', 'text-brand me-1') ?>Ventes par catégorie</h2><span class="ms-auto small text-muted">ce mois</span></div>
            <?php if ($overview['byCategory'] === []): ?>
                <div class="empty-state"><?= icon('tags') ?>Aucune vente ce mois-ci.</div>
            <?php else: ?>
                <ul class="list-clean">
                    <?php foreach (array_slice($overview['byCategory'], 0, 6) as $cat): ?>
                        <li class="cat-<?= e($cat['color']) ?> d-block">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="d-flex align-items-center gap-2"><span class="cat-dot"></span><?= e($cat['name']) ?></span>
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
            <div class="card-header">
                <h2><?= icon('clock-history', 'text-brand me-1') ?>Dernières ventes du jour</h2>
                <a href="/sales" class="ms-auto small">Tout voir</a>
            </div>
            <?php if ($latest === []): ?>
                <div class="empty-state"><?= icon('cart') ?>Aucune vente aujourd’hui.<br><a href="/pos">Ouvrir la caisse</a></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <tbody>
                        <?php foreach ($latest as $sale): ?>
                            <tr class="<?= $sale->isVoided() ? 'is-voided' : '' ?>">
                                <td>
                                    <a class="row-link" href="/sales/<?= e($sale->id) ?>"><?= e($sale->number) ?></a>
                                    <div class="small text-muted"><?= e($sale->createdAt->format('H:i')) ?> · <?= e($sale->customerName ?? 'Client de passage') ?></div>
                                </td>
                                <td class="text-muted small"><?= icon($sale->paymentMethod->icon()) ?> <?= e($sale->paymentMethod->label()) ?></td>
                                <td class="num fw-semibold"><?= money($sale->total) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-header"><h2><?= icon('trophy', 'text-brand me-1') ?>Meilleures ventes du mois</h2></div>
            <?php if ($overview['topProducts'] === []): ?>
                <div class="empty-state"><?= icon('trophy') ?>Pas encore de classement.</div>
            <?php else: ?>
                <ul class="list-clean">
                    <?php foreach ($overview['topProducts'] as $i => $product): ?>
                        <li>
                            <span class="avatar avatar-light"><?= e($i + 1) ?></span>
                            <span class="flex-grow-1 min-w-0">
                                <span class="d-block text-truncate fw-semibold"><?= e($product['name']) ?></span>
                                <small class="text-muted"><?= plural($product['quantity'], 'vendu') ?></small>
                            </span>
                            <strong><?= money($product['total']) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-6 col-xl-3">
        <div class="card h-100">
            <div class="card-header">
                <h2><?= icon('exclamation-triangle', 'text-warning me-1') ?>Stock faible</h2>
                <?php if ($lowStockCount > 0): ?><span class="badge-soft warning ms-auto"><?= e($lowStockCount) ?></span><?php endif; ?>
            </div>
            <?php if ($lowStock === []): ?>
                <div class="empty-state"><?= icon('check2-circle') ?>Tous les stocks sont suffisants.</div>
            <?php else: ?>
                <ul class="list-clean">
                    <?php foreach ($lowStock as $p): ?>
                        <li>
                            <span class="flex-grow-1 text-truncate"><?= e($p->name) ?></span>
                            <span class="badge-soft <?= $p->stock === 0 ? 'danger' : 'warning' ?>"><?= $p->stock === 0 ? 'Épuisé' : e($p->stock) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($currentUser->isManager()): ?>
                    <div class="card-body pt-2"><a href="/products" class="btn btn-sm btn-outline-secondary w-100">Gérer les stocks</a></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
