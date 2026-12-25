<?php

declare(strict_types=1);

use App\Domain\Sale\PaymentMethod;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;

test('encaisser une vente enregistre le ticket et sort le stock', function () {
    $c = makeApp();
    $p = addProduct($c, 'Croissant', '1.30', 6, 10);
    $sale = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 3]], PaymentMethod::Cash, Money::fromInput('5'), 2);

    assertSame('T2026-000001', $sale->number);
    assertSame(390, $sale->total->cents);
    assertSame(110, $sale->change->cents);
    assertSame(7, $c->products()->find($p)->stock);
});

test('les numéros de ticket se suivent sans trou', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $numbers = [];
    for ($i = 0; $i < 3; $i++) {
        $numbers[] = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2)->number;
    }
    assertSame(['T2026-000001', 'T2026-000002', 'T2026-000003'], $numbers);
});

test('le même produit ajouté deux fois est regroupé en une ligne', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $sale = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1], ['productId' => $p, 'quantity' => 2]], PaymentMethod::Card, null, 2);
    assertSame(1, count($sale->lines));
    assertSame(3, $sale->lines[0]->quantity);
});

test('stock insuffisant : rien n’est enregistré (transaction annulée)', function () {
    $c = makeApp();
    $ok = addProduct($c, 'Pain', '2.10', 6, 5);
    $rare = addProduct($c, 'Jus', '3.20', 6, 1);

    assertThrows(DomainException::class, fn () => $c->checkoutSale()->execute(
        [['productId' => $ok, 'quantity' => 2], ['productId' => $rare, 'quantity' => 2]],
        PaymentMethod::Card, null, 2,
    ), 'Stock insuffisant');

    assertSame(5, $c->products()->find($ok)->stock, 'le stock du premier produit est intact');
    assertSame(0, (int) $c->pdo()->query('SELECT COUNT(*) FROM sales')->fetchColumn(), 'aucune vente');
});

test('un produit désactivé ne peut pas être vendu', function () {
    $c = makeApp();
    $p = addProduct($c, 'Ancien', '1.00');
    $c->saveProduct()->execute($p, ['name' => 'Ancien', 'barcode' => '', 'price' => '1', 'vat' => '21', 'stock' => '', 'active' => '0'], 1);
    assertThrows(DomainException::class, fn () => $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2), 'désactivé');
});

test('un produit sans suivi de stock se vend sans limite', function () {
    $c = makeApp();
    $p = addProduct($c, 'Service', '15.00', 21, null);
    $sale = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 500]], PaymentMethod::Card, null, 2);
    assertSame(750000, $sale->total->cents);
    assertSame(null, $c->products()->find($p)->stock);
});

test('le gérant peut annuler une vente : statut, motif et stock remis', function () {
    $c = makeApp();
    $p = addProduct($c, 'Croissant', '1.30', 6, 10);
    $sale = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 4]], PaymentMethod::Card, null, 2);
    $c->voidSale()->execute($sale->id, 1, 'Erreur de saisie');

    $voided = $c->sales()->find($sale->id);
    assertTrue($voided->isVoided());
    assertSame('Erreur de saisie', $voided->voidReason);
    assertSame(10, $c->products()->find($p)->stock);
    assertThrows(DomainException::class, fn () => $c->voidSale()->execute($sale->id, 1, 'Encore une fois'), 'déjà annulée');
});

test('un caissier ne peut pas annuler une vente', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $sale = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    assertThrows(DomainException::class, fn () => $c->voidSale()->execute($sale->id, 2, 'Je veux annuler'), 'gérant');
});

test('la clôture de caisse totalise par paiement et par TVA, sans les ventes annulées', function () {
    $c = makeApp();
    $cafe = addProduct($c, 'Café', '2.20', 12);
    $biere = addProduct($c, 'Bière', '2.40', 21);
    $c->checkoutSale()->execute([['productId' => $cafe, 'quantity' => 2]], PaymentMethod::Cash, Money::fromInput('10'), 2);
    $c->checkoutSale()->execute([['productId' => $biere, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $annulee = $c->checkoutSale()->execute([['productId' => $biere, 'quantity' => 5]], PaymentMethod::Card, null, 2);
    $c->voidSale()->execute($annulee->id, 1, 'Test annulation');

    $r = $c->closingReport()->execute(new DateTimeImmutable('2026-11-17'));
    assertSame(2, $r['count']);
    assertSame(680, $r['total']->cents);
    assertSame(440, $r['byPayment']['cash']['total']->cents);
    assertSame(240, $r['byPayment']['card']['total']->cents);
    assertSame(1, $r['voidedCount']);
    assertSame(1200, $r['voidedTotal']->cents);
    assertSame([12, 21], array_keys($r['byVat']));
});
