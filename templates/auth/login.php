<?php
/** Page de connexion : carte centrée avec la présentation du logiciel à gauche et le formulaire à droite. */
$companyName = $company['company_name'] ?? '';
$hasLogo = ($company['company_logo'] ?? '') !== '';
?>
<div class="auth-page">
<div class="auth-card">
    <section class="auth-hero d-flex">
        <div>
            <div class="d-flex align-items-center gap-3 mb-5">
                <img src="/assets/img/lm-code-logo.webp" alt="Logo LM-Code" class="auth-logo" width="64" height="64">
                <div>
                    <div class="fs-4 fw-bold"><?= e($appName) ?></div>
                    <div class="small opacity-75">Caisse &amp; facturation</div>
                </div>
            </div>
            <h2 class="mb-3">La caisse simple et complète pour votre commerce.</h2>
            <p class="mb-5">Encaissez, facturez et suivez votre activité au quotidien, depuis un ordinateur ou une tablette.</p>

            <div class="auth-feature"><?= icon('lightning-charge') ?><div><strong>Encaissement rapide</strong><span>Écran tactile, catégories en couleur, lecteur de code-barres.</span></div></div>
            <div class="auth-feature"><?= icon('file-earmark-text') ?><div><strong>Tickets et factures</strong><span>Numérotation continue, TVA ventilée, PDF en un clic.</span></div></div>
            <div class="auth-feature"><?= icon('graph-up-arrow') ?><div><strong>Suivi de l’activité</strong><span>Tableau de bord, rapports et export pour le comptable.</span></div></div>
            <div class="auth-feature"><?= icon('shield-lock') ?><div><strong>Données protégées</strong><span>Ventes infalsifiables et journal d’audit.</span></div></div>
        </div>
        <div class="auth-credit">
            <img src="/assets/img/lm-code-logo.webp" alt="" width="34" height="34">
            <span>Une création <a href="https://lm-code.be" target="_blank" rel="noopener">LM-Code</a> · lm-code.be</span>
        </div>
    </section>

    <section class="auth-form">
        <div class="auth-box">
            <div class="text-center mb-4">
                <?php if ($hasLogo): ?>
                    <img src="/company-logo" alt="<?= e($companyName) ?>" class="company-logo mb-3">
                <?php else: ?>
                    <img src="/assets/img/lm-code-logo.webp" alt="" class="auth-logo mb-3 d-lg-none" width="64" height="64">
                <?php endif; ?>
                <h1 class="h3 fw-bold mb-1">Connexion</h1>
                <p class="text-muted mb-0"><?= e($companyName ?: $appName) ?></p>
            </div>

            <?php require __DIR__ . '/../partials/flashes.php'; ?>

            <form method="post" action="/login" autocomplete="on" class="vstack gap-3">
                <?= csrf_field() ?>
                <div>
                    <label class="form-label" for="username">Identifiant</label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text"><?= icon('person') ?></span>
                        <input class="form-control" id="username" name="username" value="<?= e($old['username'] ?? '') ?>" required autofocus autocomplete="username" maxlength="64">
                    </div>
                </div>
                <div>
                    <label class="form-label" for="password">Mot de passe</label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text"><?= icon('lock') ?></span>
                        <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password" maxlength="200">
                        <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password" aria-label="Afficher le mot de passe"><?= icon('eye') ?></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100 btn-icon justify-content-center mt-2">
                    Se connecter <?= icon('arrow-right') ?>
                </button>
            </form>
            <p class="text-center text-muted small mt-4 mb-0"><?= e($appName) ?> <?= e($appVersion) ?> · © <?= date('Y') ?> LM-Code</p>
        </div>
    </section>
</div>
</div>
