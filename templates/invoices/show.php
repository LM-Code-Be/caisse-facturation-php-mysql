<?php
/**
 * Facture A4. Pour obtenir un PDF : bouton « Imprimer », puis « Enregistrer au format PDF ».
 * @var \App\Domain\Invoice\Invoice $invoice
 * @var \App\Domain\Sale\Sale $sale
 */
$net = 0;
$vat = 0;
foreach ($sale->vatBreakdown() as $row) {
    $net += $row['net']->cents;
    $vat += $row['vat']->cents;
}
?>
<article class="invoice">
    <header class="invoice-head">
        <div class="invoice-brand">
            <?php if ($company['company_logo'] !== ''): ?><img src="/company-logo" alt="" class="invoice-logo"><?php endif; ?>
            <div>
                <h1 class="invoice-company"><?= e($company['company_name'] ?: $appName) ?></h1>
                <?php if ($company['company_address']): ?><p><?= nl2br(e($company['company_address'])) ?></p><?php endif; ?>
                <?php if ($company['company_vat']): ?><p>TVA : <?= e($company['company_vat']) ?></p><?php endif; ?>
                <?php if ($company['company_phone']): ?><p>Tél. : <?= e($company['company_phone']) ?></p><?php endif; ?>
                <?php if ($company['company_email']): ?><p><?= e($company['company_email']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="invoice-title">
            <h2>FACTURE</h2>
            <p class="invoice-number"><?= e($invoice->number) ?></p>
            <p>Date : <?= date_fr($invoice->issuedAt, false) ?></p>
            <p class="muted">Ticket : <?= e($sale->number) ?></p>
        </div>
    </header>

    <section class="invoice-parties">
        <div class="invoice-customer">
            <span class="invoice-label">Facturé à</span>
            <strong><?= e($invoice->customerName) ?></strong>
            <p><?= nl2br(e($invoice->customerAddress)) ?></p>
            <?php if ($invoice->customerVatNumber): ?><p>TVA : <?= e($invoice->customerVatNumber) ?></p><?php endif; ?>
        </div>
    </section>

    <table class="invoice-lines">
        <thead><tr><th>Désignation</th><th class="num">Qté</th><th class="num">Prix unit. TTC</th><th class="num">TVA</th><?php if ($sale->hasDiscount()): ?><th class="num">Remise</th><?php endif; ?><th class="num">Total TTC</th></tr></thead>
        <tbody>
        <?php foreach ($sale->lines as $line): ?>
            <tr>
                <td><?= e($line->productName) ?></td>
                <td class="num"><?= e($line->quantity) ?></td>
                <td class="num"><?= money($line->unitPrice) ?></td>
                <td class="num"><?= e($line->vatRate->label()) ?></td>
                <?php if ($sale->hasDiscount()): ?><td class="num">-<?= money($line->discount) ?></td><?php endif; ?>
                <td class="num"><?= money($line->total) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="invoice-bottom">
        <div>
            <table class="invoice-vat">
                <thead><tr><th>Taux TVA</th><th class="num">Base HT</th><th class="num">TVA</th></tr></thead>
                <tbody>
                <?php foreach ($sale->vatBreakdown() as $row): ?>
                    <tr><td><?= e($row['rate']->label()) ?></td><td class="num"><?= money($row['net']) ?></td><td class="num"><?= money($row['vat']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <span class="invoice-paid">PAYÉE</span>
        </div>
        <table class="invoice-totals">
            <?php if ($sale->hasDiscount()): ?>
                <tr><td>Sous-total TTC</td><td class="num"><?= money($sale->subtotal) ?></td></tr>
                <tr class="discount"><td>Remise <?= e($sale->discountPercent) ?> %</td><td class="num">-<?= money($sale->discount) ?></td></tr>
            <?php endif; ?>
            <tr><td>Total HT</td><td class="num"><?= money($net) ?></td></tr>
            <tr><td>Total TVA</td><td class="num"><?= money($vat) ?></td></tr>
            <tr class="grand"><td>Total TTC</td><td class="num"><?= money($sale->total) ?></td></tr>
            <tr><td class="muted">Réglé par <?= e(mb_strtolower($sale->paymentMethod->label())) ?> le <?= date_fr($sale->createdAt, false) ?></td><td></td></tr>
        </table>
    </div>

    <footer class="invoice-foot">
        <div>
            <?php if ($company['invoice_footer']): ?><p><?= nl2br(e($company['invoice_footer'])) ?></p><?php endif; ?>
            <?php if ($company['company_iban']): ?><p>IBAN : <?= e($company['company_iban']) ?></p><?php endif; ?>
        </div>
        <div class="num">
            <?php if ($company['company_website']): ?><p><?= e($company['company_website']) ?></p><?php endif; ?>
            <p class="muted"><?= e($appName) ?> · lm-code.be</p>
        </div>
    </footer>
</article>
