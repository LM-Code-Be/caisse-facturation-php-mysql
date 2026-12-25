<?php /** Ticket de caisse, largeur 80 mm (imprimante thermique). @var \App\Domain\Sale\Sale $sale */ ?>
<article class="ticket">
    <header class="ticket-head">
        <?php if ($company['company_logo'] !== ''): ?><img src="/company-logo" alt="" class="ticket-logo"><?php endif; ?>
        <strong><?= e($company['company_name'] ?: $appName) ?></strong>
        <?php if ($company['company_address']): ?><span><?= nl2br(e($company['company_address'])) ?></span><?php endif; ?>
        <?php if ($company['company_phone']): ?><span>Tél. <?= e($company['company_phone']) ?></span><?php endif; ?>
        <?php if ($company['company_vat']): ?><span>TVA <?= e($company['company_vat']) ?></span><?php endif; ?>
    </header>

    <p class="ticket-meta">
        <span><?= e($sale->number) ?></span>
        <span><?= date_fr($sale->createdAt) ?></span>
    </p>
    <?php if ($sale->customerName): ?><p class="ticket-customer">Client : <?= e($sale->customerName) ?></p><?php endif; ?>
    <?php if ($sale->isVoided()): ?><p class="ticket-void">*** VENTE ANNULÉE ***</p><?php endif; ?>

    <table class="ticket-lines">
        <?php foreach ($sale->lines as $line): ?>
            <tr><td colspan="2"><?= e($line->productName) ?></td></tr>
            <tr class="ticket-sub">
                <td><?= e($line->quantity) ?> × <?= money($line->unitPrice) ?> (<?= e($line->vatRate->label()) ?>)</td>
                <td class="num"><?= money($line->gross) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php if ($sale->hasDiscount()): ?>
        <p class="ticket-row"><span>Sous-total</span><span><?= money($sale->subtotal) ?></span></p>
        <p class="ticket-row"><span>Remise <?= e($sale->discountPercent) ?> %</span><span>-<?= money($sale->discount) ?></span></p>
    <?php endif; ?>
    <p class="ticket-total"><span>TOTAL TTC</span><span><?= money($sale->total) ?></span></p>
    <p class="ticket-row"><span><?= e($sale->paymentMethod->label()) ?></span><span><?= money($sale->amountTendered) ?></span></p>
    <?php if ($sale->change->cents > 0): ?>
        <p class="ticket-row"><span>Rendu</span><span><?= money($sale->change) ?></span></p>
    <?php endif; ?>

    <table class="ticket-vat">
        <tr><th>TVA</th><th>HT</th><th>TVA</th><th>TTC</th></tr>
        <?php foreach ($sale->vatBreakdown() as $row): ?>
            <tr>
                <td><?= e($row['rate']->label()) ?></td>
                <td><?= money($row['net']) ?></td>
                <td><?= money($row['vat']) ?></td>
                <td><?= money($row['gross']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <footer class="ticket-foot">
        <span>Vous avez été servi(e) par <?= e($sale->cashierName) ?></span>
        <span><?= e($company['ticket_footer'] ?: 'Merci de votre visite !') ?></span>
        <?php if ($company['company_website']): ?><span><?= e($company['company_website']) ?></span><?php endif; ?>
        <span class="ticket-credit"><?= e($appName) ?> · lm-code.be</span>
    </footer>
</article>
