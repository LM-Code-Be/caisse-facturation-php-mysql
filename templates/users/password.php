<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h2><?= icon('key', 'text-brand me-1') ?>Changer mon mot de passe</h2></div>
            <div class="card-body">
                <form method="post" action="/account/password" class="vstack gap-3">
                    <?= csrf_field() ?>
                    <div><label class="form-label" for="current">Mot de passe actuel</label><input class="form-control" type="password" id="current" name="current" required autocomplete="current-password"></div>
                    <div><label class="form-label" for="new">Nouveau mot de passe</label><input class="form-control" type="password" id="new" name="new" required minlength="10" autocomplete="new-password"></div>
                    <div><label class="form-label" for="confirm">Confirmer le nouveau mot de passe</label><input class="form-control" type="password" id="confirm" name="confirm" required minlength="10" autocomplete="new-password"></div>
                    <p class="form-text mb-0">10 caractères minimum, avec au moins une lettre et un chiffre.</p>
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="/" class="btn btn-outline-secondary">Annuler</a>
                        <button class="btn btn-primary">Modifier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
