<?php /** Comptes utilisateurs. @var \App\Domain\User\User[] $users */ ?>
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <h2><?= icon('people', 'text-brand me-1') ?>Équipe</h2>
                <span class="ms-auto small text-muted"><?= plural(count($users), 'compte') ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Nom</th><th>Identifiant</th><th>Rôle</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr class="<?= $u->active ? '' : 'is-muted' ?>">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-light"><?= initials($u->displayName) ?></span>
                                    <span class="fw-semibold"><?= e($u->displayName) ?></span>
                                    <?php if ($u->id === $currentUser->id): ?><span class="badge-soft brand">Vous</span><?php endif; ?>
                                </div>
                            </td>
                            <td class="mono"><?= e($u->username) ?></td>
                            <td><span class="badge-soft <?= $u->isManager() ? 'brand' : 'neutral' ?>"><?= icon($u->isManager() ? 'star' : 'person') ?> <?= e($u->role->label()) ?></span></td>
                            <td><span class="badge-soft <?= $u->active ? 'success' : 'neutral' ?>"><?= $u->active ? 'Actif' : 'Désactivé' ?></span></td>
                            <td class="num">
                                <?php if ($u->id !== $currentUser->id): ?>
                                    <form method="post" action="/users/<?= e($u->id) ?>/toggle">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="active" value="<?= $u->active ? '0' : '1' ?>">
                                        <button class="btn btn-sm <?= $u->active ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $u->active ? 'Désactiver' : 'Réactiver' ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="alert alert-info mt-3">
            <?= icon('info-circle-fill') ?>
            <div><strong>Gérant</strong> : accès complet (produits, rapports, paramètres, annulations).
                <strong>Caissier</strong> : encaisse, consulte les ventes, gère les clients et établit des factures.</div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-header"><h2><?= icon('person-plus', 'text-brand me-1') ?>Nouveau compte</h2></div>
            <div class="card-body">
                <form method="post" action="/users" class="vstack gap-3">
                    <?= csrf_field() ?>
                    <div><label class="form-label" for="display_name">Nom affiché</label><input class="form-control" id="display_name" name="display_name" value="<?= e($old['display_name'] ?? '') ?>" required maxlength="80"></div>
                    <div><label class="form-label" for="new-username">Identifiant</label><input class="form-control mono" id="new-username" name="username" value="<?= e($old['username'] ?? '') ?>" required pattern="[a-z0-9._\-]{3,32}" maxlength="32"></div>
                    <div>
                        <label class="form-label" for="new-password">Mot de passe</label>
                        <input class="form-control" type="password" id="new-password" name="password" required minlength="10" autocomplete="new-password">
                        <div class="form-text">10 caractères minimum, avec une lettre et un chiffre.</div>
                    </div>
                    <div>
                        <label class="form-label" for="role">Rôle</label>
                        <select class="form-select" id="role" name="role">
                            <option value="cashier" <?= ($old['role'] ?? '') !== 'manager' ? 'selected' : '' ?>>Caissier</option>
                            <option value="manager" <?= ($old['role'] ?? '') === 'manager' ? 'selected' : '' ?>>Gérant</option>
                        </select>
                    </div>
                    <button class="btn btn-primary btn-icon justify-content-center"><?= icon('check-lg') ?>Créer le compte</button>
                </form>
            </div>
        </div>
    </div>
</div>
