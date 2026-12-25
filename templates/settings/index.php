<?php
/**
 * Paramètres de l'entreprise.
 * @var array<string, string> $values valeurs enregistrées
 */
$v = fn (string $key) => $old[$key] ?? $values[$key];
$hasLogo = $values['company_logo'] !== '';
?>
<form method="post" action="/settings" enctype="multipart/form-data" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-header"><h2><?= icon('shop', 'text-brand me-1') ?>Votre entreprise</h2><span class="ms-auto small text-muted">Imprimé sur les tickets et les factures</span></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="company_name">Nom de l’entreprise</label>
                        <input class="form-control" id="company_name" name="company_name" value="<?= e($v('company_name')) ?>" maxlength="120" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="company_vat">Numéro de TVA</label>
                        <input class="form-control mono" id="company_vat" name="company_vat" value="<?= e($v('company_vat')) ?>" maxlength="20" placeholder="BE0123456749">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="company_address">Adresse</label>
                        <textarea class="form-control" id="company_address" name="company_address" rows="2" maxlength="300"><?= e($v('company_address')) ?></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="company_phone">Téléphone</label>
                        <input class="form-control" id="company_phone" name="company_phone" value="<?= e($v('company_phone')) ?>" maxlength="30">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="company_email">E-mail</label>
                        <input class="form-control" type="email" id="company_email" name="company_email" value="<?= e($v('company_email')) ?>" maxlength="190">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="company_website">Site web</label>
                        <input class="form-control" id="company_website" name="company_website" value="<?= e($v('company_website')) ?>" maxlength="120" placeholder="www.mon-commerce.be">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="company_iban">IBAN</label>
                        <input class="form-control mono" id="company_iban" name="company_iban" value="<?= e($v('company_iban')) ?>" maxlength="34" placeholder="BE68 5390 0754 7034">
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><?= icon('receipt', 'text-brand me-1') ?>Tickets, factures et stock</h2></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="ticket_footer">Message en bas du ticket</label>
                        <input class="form-control" id="ticket_footer" name="ticket_footer" value="<?= e($v('ticket_footer')) ?>" maxlength="200" placeholder="Merci de votre visite !">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="low_stock_threshold">Seuil d’alerte de stock</label>
                        <div class="input-group">
                            <input class="form-control" type="number" min="0" max="1000" id="low_stock_threshold" name="low_stock_threshold" value="<?= e($v('low_stock_threshold')) ?>">
                            <span class="input-group-text">unités</span>
                        </div>
                        <div class="form-text">Les produits sous ce seuil apparaissent dans le tableau de bord.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="invoice_footer">Mentions en bas de facture</label>
                        <textarea class="form-control" id="invoice_footer" name="invoice_footer" rows="2" maxlength="400" placeholder="Conditions de paiement, mentions légales…"><?= e($v('invoice_footer')) ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><h2><?= icon('image', 'text-brand me-1') ?>Logo</h2></div>
            <div class="card-body">
                <div class="d-flex gap-3 align-items-center mb-3">
                    <div class="logo-preview">
                        <?php if ($hasLogo): ?>
                            <img src="/company-logo" alt="Logo actuel">
                        <?php else: ?>
                            <?= icon('image', 'fs-2 text-muted') ?>
                        <?php endif; ?>
                    </div>
                    <p class="small text-muted mb-0">Affiché sur les tickets, les factures et la page de connexion.<br>PNG, JPEG ou WebP, 1 Mo maximum.</p>
                </div>
                <input class="form-control" type="file" name="logo" accept="image/png,image/jpeg,image/webp" aria-label="Choisir un logo">
            </div>
        </div>
        <div class="d-grid gap-2">
            <button class="btn btn-primary btn-lg btn-icon justify-content-center"><?= icon('check-lg') ?>Enregistrer</button>
        </div>
    </div>
</form>

<?php if ($hasLogo): ?>
    <form method="post" action="/settings/logo/delete" class="mt-3 text-xl-end" data-confirm="Supprimer le logo ?">
        <?= csrf_field() ?>
        <button class="btn btn-link text-danger p-0"><?= icon('trash3') ?> Supprimer le logo actuel</button>
    </form>
<?php endif; ?>
