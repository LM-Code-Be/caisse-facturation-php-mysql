<?php

declare(strict_types=1);

/**
 * Fonctionnalités commerciales : remises, paiement mobile, clients, catégories,
 * stock, rapports, installation et données de démonstration.
 */

use App\Domain\Sale\PaymentMethod;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Infrastructure\Database\Connection;
use App\Infrastructure\Container;

function category(Container $c, string $name = 'Soins', string $color = 'teal'): int
{
    return $c->manageCategories()->save(null, ['name' => $name, 'color' => $color, 'icon' => 'droplet', 'position' => '1', 'active' => '1'], 1);
}

test('une remise de 10 % est appliquée ligne par ligne et ventilée par taux de TVA', function () {
    $c = makeApp();
    $coupe = addProduct($c, 'Coupe', '45.00', 21);
    $shampoing = addProduct($c, 'Shampoing', '16.90', 6);
    $sale = $c->checkoutSale()->execute(
        [['productId' => $coupe, 'quantity' => 1], ['productId' => $shampoing, 'quantity' => 2]],
        PaymentMethod::Cash, Money::fromInput('100'), 2, 10,
    );

    assertSame(7880, $sale->subtotal->cents);
    assertSame(788, $sale->discount->cents, '4,50 € + 3,38 €');
    assertSame(7092, $sale->total->cents);
    assertSame(2908, $sale->change->cents);
    assertSame(10, $sale->discountPercent);

    $vat = $sale->vatBreakdown();
    assertSame(3042, $vat[6]['gross']->cents, '33,80 € − 3,38 € à 6 %');
    assertSame(4050, $vat[21]['gross']->cents, '45,00 € − 4,50 € à 21 %');
});

test('une remise invalide (négative ou supérieure à 100 %) est refusée', function () {
    $c = makeApp();
    $p = addProduct($c, 'Coupe', '25.00');
    foreach ([-5, 101] as $percent) {
        assertThrows(DomainException::class, fn () => $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2, $percent), 'remise');
    }
});

test('un paiement mobile est enregistré sans rendu de monnaie', function () {
    $c = makeApp();
    $p = addProduct($c, 'Brushing', '28.00');
    $sale = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Mobile, null, 2);
    assertSame('mobile', $sale->paymentMethod->value);
    assertSame(0, $sale->change->cents);

    $report = $c->closingReport()->execute(new DateTimeImmutable('2026-11-17'));
    assertSame(2800, $report['byPayment']['mobile']['total']->cents);
});

test('une vente rattachée à un client alimente son historique et ses statistiques', function () {
    $c = makeApp();
    $p = addProduct($c, 'Coupe', '25.00');
    $client = $c->saveCustomer()->execute(null, ['name' => 'Isabelle Dupont', 'phone' => '0475 12 34 56', 'notes' => 'Coloration 6.1'], 1);
    $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2, 0, $client);
    $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 2]], PaymentMethod::Card, null, 2, 0, $client);

    $stats = $c->customers()->stats($client);
    assertSame(2, $stats['visits']);
    assertSame(7500, $stats['total']);
    assertSame(2, count($c->sales()->forCustomer($client)));
    assertSame('Isabelle Dupont', $c->sales()->forCustomer($client)[0]->customerName);
    assertThrows(DomainException::class, fn () => $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2, 0, 999), 'client');
});

test('un client sans adresse peut être enregistré, mais pas facturé', function () {
    $c = makeApp();
    $p = addProduct($c, 'Coupe', '25.00');
    $client = $c->saveCustomer()->execute(null, ['name' => 'Thomas Lejeune', 'phone' => '0486 55 44 33'], 1);
    $sale = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);

    assertThrows(DomainException::class, fn () => $c->createInvoice()->execute($sale->id, $client, 2), 'adresse');
    $c->saveCustomer()->execute($client, ['name' => 'Thomas Lejeune', 'phone' => '0486 55 44 33', 'address' => 'Rue Haute 8, 4000 Liège'], 1);
    assertSame('F2026-0001', $c->createInvoice()->execute($sale->id, $client, 2)->number);
});

test('un numéro de téléphone invalide est refusé', function () {
    $c = makeApp();
    assertThrows(DomainException::class, fn () => $c->saveCustomer()->execute(null, ['name' => 'X', 'phone' => '<script>'], 1), 'téléphone');
});

test('catégories : création, filtre des produits et suppression protégée', function () {
    $c = makeApp();
    $soins = category($c);
    $p = addProduct($c, 'Soin kératine', '22.00', 21, null, $soins);
    addProduct($c, 'Coupe', '25.00');

    assertSame($soins, $c->products()->find($p)->categoryId);
    assertSame(1, count($c->products()->search('', false, $soins)));
    assertThrows(DomainException::class, fn () => $c->manageCategories()->delete($soins, 1), 'contient encore');

    $vide = category($c, 'Vide', 'pink');
    $c->manageCategories()->delete($vide, 1);
    assertSame(null, $c->categories()->find($vide));
});

test('une couleur ou une icône de catégorie inconnue est refusée', function () {
    $c = makeApp();
    assertThrows(DomainException::class, fn () => $c->manageCategories()->save(null, ['name' => 'X', 'color' => 'fluo', 'icon' => 'tag'], 1), 'Couleur');
    assertThrows(DomainException::class, fn () => $c->manageCategories()->save(null, ['name' => 'X', 'color' => 'blue', 'icon' => '"><script>'], 1), 'Icône');
});

test('réapprovisionnement : le stock augmente et l’opération est tracée', function () {
    $c = makeApp();
    $p = addProduct($c, 'Laque', '13.50', 21, 2);
    assertSame(14, $c->saveProduct()->restock($p, '12', 1));
    assertSame(14, $c->products()->find($p)->stock);
    assertTrue(in_array('product.restocked', array_column($c->audit()->latest(), 'action'), true));

    $service = addProduct($c, 'Coupe', '25.00');
    assertThrows(DomainException::class, fn () => $c->saveProduct()->restock($service, '5', 1), 'pas suivi');
    assertThrows(DomainException::class, fn () => $c->saveProduct()->restock($p, '-3', 1), 'quantité');
});

test('le rapport de période totalise paiements, catégories, TVA et meilleures ventes', function () {
    $clock = new FixedClock(new DateTimeImmutable('2026-11-16 10:00:00'));
    $c = makeApp($clock);
    $soins = category($c);
    $soin = addProduct($c, 'Soin', '20.00', 21, null, $soins);
    $livre = addProduct($c, 'Livre', '10.60', 6);

    $c->checkoutSale()->execute([['productId' => $soin, 'quantity' => 2]], PaymentMethod::Card, null, 2);
    $clock->now = new DateTimeImmutable('2026-11-17 11:00:00');
    $c->checkoutSale()->execute([['productId' => $livre, 'quantity' => 1]], PaymentMethod::Cash, Money::fromInput('20'), 2);
    $voided = $c->checkoutSale()->execute([['productId' => $soin, 'quantity' => 5]], PaymentMethod::Card, null, 2);
    $c->voidSale()->execute($voided->id, 1, 'Erreur de saisie');

    $r = $c->periodReport()->execute(new DateTimeImmutable('2026-11-16'), new DateTimeImmutable('2026-11-17'));
    assertSame(2, $r['count'], 'la vente annulée est exclue');
    assertSame(5060, $r['total']->cents);
    assertSame(2530, $r['average']->cents);
    assertSame(['2026-11-16' => 4000, '2026-11-17' => 1060], $r['daily']);
    assertSame(4000, $r['byPayment']['card']['total']->cents);
    assertSame(1060, $r['byPayment']['cash']['total']->cents);
    assertSame('Soins', $r['byCategory'][0]['name']);
    assertSame('Sans catégorie', $r['byCategory'][1]['name']);
    assertSame('Soin', $r['topProducts'][0]['name']);
    assertSame($r['total']->cents, $r['net']->cents + $r['vat']->cents, 'HT + TVA = TTC');
    assertSame(3, count(iterator_to_array($c->reports()->exportLines('2026-11-16 00:00:00', '2026-11-17 23:59:59'))), 'l’export contient aussi la vente annulée');
});

test('le tableau de bord compare aujourd’hui à hier', function () {
    $clock = new FixedClock(new DateTimeImmutable('2026-11-16 10:00:00'));
    $c = makeApp($clock);
    $p = addProduct($c, 'Coupe', '20.00');
    $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $clock->now = new DateTimeImmutable('2026-11-17 10:00:00');
    $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 2]], PaymentMethod::Card, null, 2);

    $o = $c->dashboardOverview()->execute($clock->now);
    assertSame(4000, $o['today']['total']->cents);
    assertSame(100.0, $o['today']['trend'], '+100 % par rapport à hier');
    assertSame(14, count($o['last14']));
    assertSame(6000, $o['week']['total']->cents);
});

test('installation : base créée, gérant connecté, données de démo générées', function () {
    $pdo = Connection::create(['driver' => 'sqlite', 'sqlite_path' => ':memory:']);
    $c = new Container(['app' => ['name' => 'Test', 'https' => false], 'database' => ['driver' => 'sqlite']], $pdo, new FixedClock(new DateTimeImmutable('2026-11-17 17:00:00')));

    assertTrue(!$c->installer()->isInstalled(), 'pas encore installée');
    assertThrows(DomainException::class, fn () => $c->installer()->install([
        'company_name' => 'Salon', 'display_name' => 'Marie', 'username' => 'gerant', 'password' => 'Gerant2026!', 'password_confirm' => 'Autre2026!',
    ]), 'correspondent');

    $id = $c->installer()->install([
        'company_name' => 'Salon Élégance', 'display_name' => 'Marie Dupont', 'username' => 'gerant',
        'password' => 'Gerant2026!', 'password_confirm' => 'Gerant2026!', 'demo' => 'salon',
    ]);
    assertTrue($c->installer()->isInstalled());
    assertSame('Salon Élégance', $c->settings()->get('company_name'), 'le nom saisi prime sur la démo');
    assertTrue($c->users()->find($id)->isManager());
    assertTrue(count($c->categories()->all()) >= 5, 'catégories de démonstration');
    assertTrue((int) $pdo->query('SELECT COUNT(*) FROM sales')->fetchColumn() > 200, 'historique de ventes');
    assertTrue((int) $pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn() > 0, 'factures de démonstration');
    assertThrows(DomainException::class, fn () => $c->installer()->install(['company_name' => 'Pirate']), 'déjà installée');
});
