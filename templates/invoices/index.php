<?php /** Liste des factures émises. @var \App\Domain\Invoice\Invoice[] $invoices */ ?>
<div class="card">
    <div class="card-header">
        <h2><?= icon('file-earmark-text', 'text-brand me-1') ?>Factures émises</h2>
        <span class="ms-auto small text-muted"><?= plural(count($invoices), 'facture') ?></span>
    </div>
    <?php if ($invoices === []): ?>
        <div class="empty-state">
            <?= icon('file-earmark-plus') ?>
            Aucune facture pour l’instant.<br>
            <span class="small">Ouvrez une vente puis cliquez sur « Établir une facture ».</span>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Numéro</th><th>Date</th><th>Client</th><th>N° TVA</th><th class="num">Montant TTC</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($invoices as $invoice): ?>
                    <tr>
                        <td><span class="fw-semibold"><?= e($invoice->number) ?></span></td>
                        <td><?= date_fr($invoice->issuedAt, false) ?></td>
                        <td><a href="/customers/<?= e($invoice->customerId) ?>" class="row-link fw-normal"><?= e($invoice->customerName) ?></a></td>
                        <td class="mono"><?= e($invoice->customerVatNumber ?? '—') ?></td>
                        <td class="num fw-semibold"><?= $invoice->total ? money($invoice->total) : '' ?></td>
                        <td class="num">
                            <a href="/invoices/<?= e($invoice->id) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon"><?= icon('printer') ?>Ouvrir</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
