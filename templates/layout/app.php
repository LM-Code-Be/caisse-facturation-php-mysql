<?php
/**
 * Mise en page principale : menu latéral, barre de titre, messages et contenu.
 *
 * Variables : $title, $content, $currentUser, $currentPath, $company, $flashes
 * Optionnelles : $subtitle (sous-titre), $actions (boutons HTML à droite du titre), $bodyClass
 */
$isManager = $currentUser?->isManager() ?? false;
$path = $currentPath ?? '/';
$companyName = ($company['company_name'] ?? '') ?: 'Mon commerce';
$alertIcons = ['success' => 'check-circle-fill', 'error' => 'exclamation-triangle-fill', 'info' => 'info-circle-fill'];
$alertClasses = ['success' => 'success', 'error' => 'danger', 'info' => 'info'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="LM-Code — https://lm-code.be">
    <title><?= e($title ?? '') ?> · <?= e($appName) ?></title>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/js/theme.js"></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<div class="app-shell">
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Menu principal">
        <div class="offcanvas-body">
            <a class="brand" href="/">
                <img src="/assets/img/lm-code-logo.webp" alt="" class="brand-logo" width="42" height="42">
                <span>
                    <span class="brand-name"><?= e($appName) ?></span>
                    <span class="brand-sub"><?= e($companyName) ?></span>
                </span>
            </a>

            <nav class="sidebar-nav">
                <a class="sidebar-link sidebar-cta<?= nav_active($path, '/pos') ?>" href="/pos"><?= icon('grid-3x3-gap-fill') ?>Ouvrir la caisse</a>
                <a class="sidebar-link<?= nav_active($path, '/') ?>" href="/"><?= icon('speedometer2') ?>Tableau de bord</a>
                <a class="sidebar-link<?= nav_active($path, '/sales') ?>" href="/sales"><?= icon('receipt') ?>Ventes</a>
                <a class="sidebar-link<?= nav_active($path, '/invoices') ?>" href="/invoices"><?= icon('file-earmark-text') ?>Factures</a>
                <a class="sidebar-link<?= nav_active($path, '/customers') ?>" href="/customers"><?= icon('people') ?>Clients</a>
                <a class="sidebar-link<?= nav_active($path, '/products') ?>" href="/products"><?= icon('box-seam') ?>Produits</a>

                <?php if ($isManager): ?>
                    <p class="sidebar-section">Gestion</p>
                    <a class="sidebar-link<?= nav_active($path, '/categories') ?>" href="/categories"><?= icon('tags') ?>Catégories</a>
                    <a class="sidebar-link<?= nav_active($path, '/reports') && !str_starts_with($path, '/reports/') ? ' active' : '' ?>" href="/reports"><?= icon('bar-chart-line') ?>Rapports</a>
                    <a class="sidebar-link<?= nav_active($path, '/reports/closing') ?>" href="/reports/closing"><?= icon('calculator') ?>Clôture de caisse</a>
                    <a class="sidebar-link<?= nav_active($path, '/users') ?>" href="/users"><?= icon('person-badge') ?>Utilisateurs</a>
                    <a class="sidebar-link<?= nav_active($path, '/settings') ?>" href="/settings"><?= icon('gear') ?>Paramètres</a>
                    <a class="sidebar-link<?= nav_active($path, '/reports/audit') ?>" href="/reports/audit"><?= icon('shield-check') ?>Journal d’audit</a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-foot">
                <div class="dropup">
                    <button class="user-chip btn p-0 border-0 text-start w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= initials($currentUser?->displayName ?? '?') ?></span>
                        <span class="flex-grow-1">
                            <strong><?= e($currentUser?->displayName) ?></strong>
                            <small><?= e($currentUser?->role->label()) ?></small>
                        </span>
                        <?= icon('three-dots-vertical') ?>
                    </button>
                    <ul class="dropdown-menu shadow">
                        <li><a class="dropdown-item" href="/account/password"><?= icon('key', 'me-2') ?>Mon mot de passe</a></li>
                        <li><a class="dropdown-item" href="/about"><?= icon('info-circle', 'me-2') ?>À propos</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="/logout">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item text-danger"><?= icon('box-arrow-right', 'me-2') ?>Se déconnecter</button>
                            </form>
                        </li>
                    </ul>
                </div>
                <p class="sidebar-credit">
                    <img src="/assets/img/lm-code-logo.webp" alt="" width="18" height="18">
                    <span>Conçu par <a href="https://lm-code.be" target="_blank" rel="noopener">LM-Code</a></span>
                </p>
            </div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Ouvrir le menu">
                <?= icon('list') ?>
            </button>
            <div class="min-w-0">
                <h1 class="text-truncate"><?= e($title ?? '') ?></h1>
                <?php if (!empty($subtitle)): ?><div class="breadcrumb-sub"><?= e($subtitle) ?></div><?php endif; ?>
            </div>
            <div class="topbar-actions">
                <?= $actions ?? '' ?>
                <button type="button" class="icon-btn" data-theme-toggle aria-label="Changer de thème (clair / sombre)" title="Thème clair / sombre">
                    <?= icon('moon-stars', 'theme-icon-dark') ?><?= icon('sun', 'theme-icon-light') ?>
                </button>
            </div>
        </header>

        <main class="content">
            <?php foreach ($flashes ?? [] as $flash): ?>
                <div class="alert alert-<?= e($alertClasses[$flash['type']] ?? 'info') ?> alert-dismissible fade show" role="status">
                    <?= icon($alertIcons[$flash['type']] ?? 'info-circle-fill') ?>
                    <div><?= e($flash['message']) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endforeach; ?>

            <?= $content ?>
        </main>

        <?php if (($bodyClass ?? '') !== 'pos-page'): ?>
            <footer class="app-footer">
                <span><?= e($appName) ?> <?= e($appVersion) ?> · Logiciel de caisse et de facturation</span>
                <span>Une création <a href="https://lm-code.be" target="_blank" rel="noopener">LM-Code</a> · lm-code.be</span>
            </footer>
        <?php endif; ?>
    </div>
</div>
<script src="/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
