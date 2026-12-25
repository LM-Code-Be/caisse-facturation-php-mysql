<?php /** Page « À propos » : version, auteur, licence et technologies. */ ?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body p-4">
                <div class="about-hero mb-4">
                    <img src="/assets/img/lm-code-logo.webp" alt="Logo LM-Code" width="96" height="96">
                    <div>
                        <h2 class="h3 fw-bold mb-1"><?= e($app['name']) ?></h2>
                        <p class="text-muted mb-2">Logiciel de caisse et de facturation pour les commerces de proximité.</p>
                        <span class="badge-soft brand">Version <?= e($app['version']) ?></span>
                        <span class="badge-soft neutral">Licence MIT</span>
                    </div>
                </div>
                <p>
                    <?= e($app['name']) ?> est conçu et développé par <strong>LM-Code</strong>.
                    Il est pensé pour les boutiques, salons de coiffure, instituts et petits commerçants
                    qui veulent une caisse simple, fiable et conforme aux bonnes pratiques comptables
                    (TVA ventilée, numérotation continue des tickets et factures, données infalsifiables).
                </p>
                <a href="<?= e($app['website']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-icon"><?= icon('globe2') ?>lm-code.be</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>Fonctionnalités</h2></div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ([
                        ['grid-3x3-gap', 'Caisse tactile', 'Catégories en couleur, recherche, lecteur de code-barres.'],
                        ['credit-card', 'Paiements', 'Espèces avec rendu de monnaie, carte bancaire, paiement mobile.'],
                        ['percent', 'Remises', 'Remise en pourcentage sur le ticket, ventilée par taux de TVA.'],
                        ['people', 'Fichier clients', 'Coordonnées, notes et historique d’achats.'],
                        ['file-earmark-text', 'Factures', 'Factures A4 numérotées, prêtes pour le PDF.'],
                        ['bar-chart-line', 'Rapports', 'Statistiques, TVA, export CSV pour le comptable.'],
                        ['box-seam', 'Stock', 'Suivi optionnel, alertes et réapprovisionnement.'],
                        ['shield-check', 'Sécurité', 'Rôles, journal d’audit, protection CSRF et XSS.'],
                    ] as [$ico, $name, $text]): ?>
                        <div class="col-md-6 d-flex gap-3">
                            <span class="kpi-icon flex-shrink-0 mb-0"><?= icon($ico) ?></span>
                            <div><strong><?= e($name) ?></strong><div class="small text-muted"><?= e($text) ?></div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h2>Informations techniques</h2></div>
            <ul class="list-clean">
                <li><span class="text-muted flex-grow-1">Version</span><strong><?= e($app['version']) ?></strong></li>
                <li><span class="text-muted flex-grow-1">PHP</span><strong><?= e(PHP_VERSION) ?></strong></li>
                <li><span class="text-muted flex-grow-1">Base de données</span><strong><?= $database === 'mysql' ? 'MySQL' : 'SQLite' ?></strong></li>
                <li><span class="text-muted flex-grow-1">Interface</span><strong>Bootstrap 5.3</strong></li>
                <li><span class="text-muted flex-grow-1">Auteur</span><strong><?= e($app['author']) ?></strong></li>
                <li><span class="text-muted flex-grow-1">Site</span><a href="<?= e($app['website']) ?>" target="_blank" rel="noopener">lm-code.be</a></li>
            </ul>
        </div>
    </div>
</div>
