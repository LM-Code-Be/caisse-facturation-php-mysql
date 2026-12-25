<?php
/**
 * Assistant d'installation (premier lancement).
 * @var array<int, array{label:string, ok:bool, help:string}> $checks
 * @var array<string, string> $presets
 */
$ready = !in_array(false, array_column($checks, 'ok'), true);
$demo = $old['demo'] ?? 'shop';
$presetIcons = ['shop' => 'shop', 'salon' => 'scissors'];
?>
<div class="install-page">
    <div class="install-box">
        <div class="text-center mb-4">
            <img src="/assets/img/lm-code-logo.webp" alt="Logo LM-Code" class="auth-logo mb-3" width="64" height="64">
            <h1 class="h2 fw-bold mb-1">Bienvenue dans <?= e($appName) ?></h1>
            <p class="text-muted">Trois minutes suffisent pour configurer votre caisse.</p>
        </div>

        <?php require __DIR__ . '/../partials/flashes.php'; ?>

        <div class="card mb-4">
            <div class="card-header"><span class="badge rounded-pill text-bg-primary">1</span><h2>Vérification de l’ordinateur</h2></div>
            <div class="card-body py-2">
                <ul class="list-unstyled check-list mb-0">
                    <?php foreach ($checks as $check): ?>
                        <li>
                            <?= icon($check['ok'] ? 'check-circle-fill' : 'x-circle-fill', $check['ok'] ? 'text-success' : 'text-danger') ?>
                            <span><?= e($check['label']) ?></span>
                            <?php if (!$check['ok']): ?><span class="text-danger small ms-auto"><?= e($check['help']) ?></span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                    <li class="text-muted small">
                        <?= icon('database') ?>
                        Base de données : <?= $driver === 'mysql' ? 'MySQL (configurée dans le fichier .env)' : 'SQLite (fichier local, aucune configuration nécessaire)' ?>
                    </li>
                </ul>
            </div>
        </div>

        <form method="post" action="/install" class="vstack gap-4" data-install-form>
            <?= csrf_field() ?>

            <div class="card">
                <div class="card-header"><span class="badge rounded-pill text-bg-primary">2</span><h2>Votre commerce</h2></div>
                <div class="card-body">
                    <label class="form-label" for="company_name">Nom du commerce</label>
                    <input class="form-control form-control-lg" id="company_name" name="company_name" value="<?= e($old['company_name'] ?? '') ?>" required maxlength="120" placeholder="Ex. : Salon Élégance">
                    <div class="form-text">Il apparaît sur les tickets et les factures. Vous compléterez l’adresse et le n° de TVA dans les paramètres.</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><span class="badge rounded-pill text-bg-primary">3</span><h2>Compte gérant</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="display_name">Votre nom</label>
                            <input class="form-control" id="display_name" name="display_name" value="<?= e($old['display_name'] ?? '') ?>" required maxlength="80" placeholder="Marie Dupont">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="username">Identifiant de connexion</label>
                            <input class="form-control mono" id="username" name="username" value="<?= e($old['username'] ?? 'gerant') ?>" required pattern="[a-z0-9._\-]{3,32}" maxlength="32">
                            <div class="form-text">Minuscules, chiffres, point ou tiret (3 à 32 caractères).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password">Mot de passe</label>
                            <input class="form-control" type="password" id="password" name="password" required minlength="10" autocomplete="new-password">
                            <div class="form-text">10 caractères minimum, avec au moins une lettre et un chiffre.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password_confirm">Confirmer le mot de passe</label>
                            <input class="form-control" type="password" id="password_confirm" name="password_confirm" required minlength="10" autocomplete="new-password">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><span class="badge rounded-pill text-bg-primary">4</span><h2>Données de démonstration</h2></div>
                <div class="card-body">
                    <p class="text-muted small">Pour découvrir l’application avec des produits, des clients et six semaines de ventes. Vous pourrez tout modifier ensuite.</p>
                    <div class="row g-3">
                        <?php foreach ($presets as $key => $label): ?>
                            <div class="col-md-4">
                                <input class="choice-input visually-hidden" type="radio" name="demo" id="demo-<?= e($key) ?>" value="<?= e($key) ?>" <?= $demo === $key ? 'checked' : '' ?>>
                                <label class="choice-card" for="demo-<?= e($key) ?>">
                                    <?= icon($presetIcons[$key] ?? 'shop') ?>
                                    <strong class="d-block mt-2"><?= e($label) ?></strong>
                                    <span class="small text-muted">Catalogue et historique d’exemple</span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-md-4">
                            <input class="choice-input visually-hidden" type="radio" name="demo" id="demo-none" value="" <?= $demo === '' ? 'checked' : '' ?>>
                            <label class="choice-card" for="demo-none">
                                <?= icon('file-earmark') ?>
                                <strong class="d-block mt-2">Démarrer à vide</strong>
                                <span class="small text-muted">Je saisis mes propres produits</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <button class="btn btn-primary btn-lg btn-icon justify-content-center" <?= $ready ? '' : 'disabled' ?> data-loading-text="Installation en cours…">
                <?= icon('rocket-takeoff') ?>Installer et démarrer
            </button>
        </form>

        <p class="text-center text-muted small mt-4">
            <?= e($appName) ?> <?= e($appVersion) ?> · Une création <a href="https://lm-code.be" target="_blank" rel="noopener">LM-Code</a> · Licence MIT
        </p>
    </div>
</div>
