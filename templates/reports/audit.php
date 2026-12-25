<?php
/**
 * Journal d'audit (lecture seule).
 * @var array<int, array{created_at:string, user:?string, action:string, details:string}> $entries
 */
$labels = [
    'auth.login' => ['Connexion', 'box-arrow-in-right', 'neutral'],
    'auth.logout' => ['Déconnexion', 'box-arrow-right', 'neutral'],
    'auth.failed' => ['Échec de connexion', 'shield-exclamation', 'danger'],
    'sale.completed' => ['Vente', 'cart-check', 'success'],
    'sale.voided' => ['Vente annulée', 'x-octagon', 'danger'],
    'invoice.issued' => ['Facture émise', 'file-earmark-text', 'brand'],
    'product.created' => ['Produit créé', 'plus-circle', 'brand'],
    'product.updated' => ['Produit modifié', 'pencil', 'warning'],
    'product.restocked' => ['Réapprovisionnement', 'box-arrow-in-down', 'brand'],
    'category.created' => ['Catégorie créée', 'tags', 'brand'],
    'category.updated' => ['Catégorie modifiée', 'tags', 'warning'],
    'category.deleted' => ['Catégorie supprimée', 'trash3', 'danger'],
    'customer.created' => ['Client créé', 'person-plus', 'brand'],
    'customer.updated' => ['Client modifié', 'person', 'warning'],
    'user.created' => ['Compte créé', 'person-badge', 'brand'],
    'user.enabled' => ['Compte réactivé', 'person-check', 'success'],
    'user.disabled' => ['Compte désactivé', 'person-x', 'danger'],
    'user.password_changed' => ['Mot de passe modifié', 'key', 'warning'],
    'settings.updated' => ['Paramètres modifiés', 'gear', 'warning'],
    'settings.logo_deleted' => ['Logo supprimé', 'image', 'warning'],
    'app.installed' => ['Installation', 'rocket-takeoff', 'brand'],
];
?>
<div class="alert alert-info">
    <?= icon('shield-lock-fill') ?>
    <div>Les 300 dernières actions. Ce journal est protégé par la base de données : il ne peut être ni modifié ni effacé.</div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle">
            <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Détails</th></tr></thead>
            <tbody>
            <?php foreach ($entries as $entry):
                [$label, $ico, $tone] = $labels[$entry['action']] ?? [$entry['action'], 'dot', 'neutral']; ?>
                <tr>
                    <td class="nowrap"><?= date_fr($entry['created_at']) ?></td>
                    <td><?= e($entry['user'] ?? '—') ?></td>
                    <td class="nowrap"><span class="badge-soft <?= e($tone) ?>"><?= icon($ico) ?> <?= e($label) ?></span></td>
                    <td class="mono small text-muted text-break"><?= e($entry['details'] === '[]' ? '' : $entry['details']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
