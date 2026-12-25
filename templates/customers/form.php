<?php
/**
 * Formulaire client (création et modification).
 * @var ?\App\Domain\Customer\Customer $customer
 * @var string $returnTo page de retour (facturation d'une vente) ou ''
 */
$v = fn (string $key, ?string $fromCustomer) => $old[$key] ?? (string) $fromCustomer;
$action = $customer ? '/customers/' . $customer->id : '/customers/new';
$cancel = $returnTo ?: ($customer ? '/customers/' . $customer->id : '/customers');
?>
<div class="mb-3"><a href="<?= e($cancel) ?>" class="text-muted small"><?= icon('arrow-left') ?> Retour</a></div>

<form method="post" action="<?= e($action) ?>" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="return" value="<?= e($returnTo ?? '') ?>">

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h2>Coordonnées</h2></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="name">Nom ou raison sociale</label>
                        <input class="form-control form-control-lg" id="name" name="name" value="<?= e($v('name', $customer?->name)) ?>" required maxlength="150" autofocus>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Téléphone</label>
                        <input class="form-control" id="phone" name="phone" type="tel" value="<?= e($v('phone', $customer?->phone)) ?>" maxlength="30" placeholder="0475 12 34 56">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">E-mail</label>
                        <input class="form-control" id="email" name="email" type="email" value="<?= e($v('email', $customer?->email)) ?>" maxlength="190">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address">Adresse <span class="text-muted fw-normal">(obligatoire pour une facture)</span></label>
                        <textarea class="form-control" id="address" name="address" rows="3" maxlength="300" placeholder="Rue et numéro&#10;Code postal et localité"><?= e($v('address', $customer?->address)) ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="vat">Numéro de TVA <span class="text-muted fw-normal">(entreprises)</span></label>
                        <input class="form-control mono" id="vat" name="vat" value="<?= e($v('vat', $customer?->vatNumber)) ?>" maxlength="20" placeholder="BE0123456749">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><h2><?= icon('sticky', 'text-warning me-1') ?>Notes</h2></div>
            <div class="card-body">
                <textarea class="form-control" id="notes" name="notes" rows="5" maxlength="500" placeholder="Préférences, allergies, références de couleur…" aria-label="Notes"><?= e($v('notes', $customer?->notes)) ?></textarea>
                <div class="form-text">Visibles uniquement par l’équipe.</div>
            </div>
        </div>
        <div class="d-grid gap-2">
            <button class="btn btn-primary btn-lg btn-icon justify-content-center"><?= icon('check-lg') ?>Enregistrer</button>
            <a href="<?= e($cancel) ?>" class="btn btn-outline-secondary">Annuler</a>
        </div>
    </div>
</form>
