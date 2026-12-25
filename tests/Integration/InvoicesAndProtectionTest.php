<?php

declare(strict_types=1);

use App\Domain\Sale\PaymentMethod;
use App\Domain\Shared\DomainException;

function customer(\App\Infrastructure\Container $c): int
{
    return $c->saveCustomer()->execute(null, ['name' => 'Client SRL', 'address' => 'Rue 1, 1000 Bruxelles', 'vat' => 'BE0477472701', 'email' => ''], 1);
}

test('les factures sont numérotées en continu : F2026-0001, F2026-0002', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $cust = customer($c);
    $s1 = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $s2 = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);

    assertSame('F2026-0001', $c->createInvoice()->execute($s1->id, $cust, 2)->number);
    assertSame('F2026-0002', $c->createInvoice()->execute($s2->id, $cust, 2)->number);
});

test('la numérotation repart à 0001 au changement d’année', function () {
    $clock = new FixedClock(new DateTimeImmutable('2026-12-31 18:00:00'));
    $c = makeApp($clock);
    $p = addProduct($c, 'Café', '2.20', 12);
    $cust = customer($c);
    $s1 = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    assertSame('F2026-0001', $c->createInvoice()->execute($s1->id, $cust, 2)->number);

    $clock->now = new DateTimeImmutable('2027-01-02 09:00:00');
    $s2 = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    assertSame('T2027-000001', $s2->number);
    assertSame('F2027-0001', $c->createInvoice()->execute($s2->id, $cust, 2)->number);
});

test('une vente ne peut avoir qu’une seule facture', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $cust = customer($c);
    $s = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $c->createInvoice()->execute($s->id, $cust, 2);
    assertThrows(DomainException::class, fn () => $c->createInvoice()->execute($s->id, $cust, 2), 'déjà une facture');
});

test('on ne facture pas une vente annulée, on n’annule pas une vente facturée', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $cust = customer($c);
    $s1 = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $c->voidSale()->execute($s1->id, 1, 'Erreur de saisie');
    assertThrows(DomainException::class, fn () => $c->createInvoice()->execute($s1->id, $cust, 2), 'annulée');

    $s2 = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $c->createInvoice()->execute($s2->id, $cust, 2);
    assertThrows(DomainException::class, fn () => $c->voidSale()->execute($s2->id, 1, 'Trop tard'), 'note de crédit');
});

test('la facture garde l’adresse du client au moment de l’émission', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $cust = customer($c);
    $s = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $invoice = $c->createInvoice()->execute($s->id, $cust, 2);
    $c->saveCustomer()->execute($cust, ['name' => 'Client SRL', 'address' => 'Nouvelle adresse 99', 'vat' => '', 'email' => ''], 1);
    assertSame('Rue 1, 1000 Bruxelles', $c->invoices()->find($invoice->id)->customerAddress);
});

test('la base refuse de supprimer ou falsifier une vente', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $s = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $pdo = $c->pdo();
    assertThrows(PDOException::class, fn () => $pdo->exec('DELETE FROM sales WHERE id = ' . $s->id), 'supprimée');
    assertThrows(PDOException::class, fn () => $pdo->exec('UPDATE sales SET total_cents = 1 WHERE id = ' . $s->id), 'modifiée');
    assertThrows(PDOException::class, fn () => $pdo->exec('UPDATE sale_lines SET unit_price_cents = 1'), 'lecture seule');
    assertThrows(PDOException::class, fn () => $pdo->exec('DELETE FROM sale_lines'), 'lecture seule');
});

test('la base refuse de modifier une facture ou le journal d’audit', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $s = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $c->createInvoice()->execute($s->id, customer($c), 2);
    $pdo = $c->pdo();
    assertThrows(PDOException::class, fn () => $pdo->exec("UPDATE invoices SET customer_name = 'X'"), 'facture');
    assertThrows(PDOException::class, fn () => $pdo->exec('DELETE FROM invoices'), 'facture');
    assertThrows(PDOException::class, fn () => $pdo->exec('DELETE FROM audit_log'), 'audit');
    assertThrows(PDOException::class, fn () => $pdo->exec("UPDATE audit_log SET action = 'x'"), 'audit');
});

test('chaque action sensible est inscrite au journal d’audit', function () {
    $c = makeApp();
    $p = addProduct($c, 'Café', '2.20', 12);
    $c->saveProduct()->execute($p, ['name' => 'Café', 'barcode' => '', 'price' => '2.50', 'vat' => '12', 'stock' => '', 'active' => '1'], 1);
    $s = $c->checkoutSale()->execute([['productId' => $p, 'quantity' => 1]], PaymentMethod::Card, null, 2);
    $c->voidSale()->execute($s->id, 1, 'Erreur de saisie');

    $actions = array_column($c->audit()->latest(), 'action');
    foreach (['product.created', 'product.updated', 'sale.completed', 'sale.voided'] as $expected) {
        assertTrue(in_array($expected, $actions, true), "action « {$expected} » absente du journal");
    }
    $update = array_values(array_filter($c->audit()->latest(), fn ($e) => $e['action'] === 'product.updated'))[0];
    assertContains('"old_price":220', $update['details'], 'l’ancien prix est tracé');
});

test('connexion : message identique pour un compte inconnu, blocage après 5 échecs', function () {
    $c = makeApp();
    $login = $c->loginUser();
    assertThrows(DomainException::class, fn () => $login->execute('inconnu', 'x', '10.0.0.1'), 'Identifiant ou mot de passe incorrect');
    assertThrows(DomainException::class, fn () => $login->execute('gerant', 'mauvais', '10.0.0.1'), 'Identifiant ou mot de passe incorrect');
    for ($i = 0; $i < 4; $i++) {
        try { $login->execute('gerant', 'mauvais', '10.0.0.1'); } catch (DomainException) {}
    }
    assertThrows(DomainException::class, fn () => $login->execute('gerant', 'Gerant2026!', '10.0.0.1'), 'Trop de tentatives');
});

test('on ne peut pas désactiver le dernier gérant ni son propre compte', function () {
    $c = makeApp();
    assertThrows(DomainException::class, fn () => $c->manageUsers()->setActive(1, false, 1), 'propre compte');
    assertThrows(DomainException::class, fn () => $c->manageUsers()->setActive(1, false, 2), 'dernier gérant');
});

test('recherche : les caractères % et _ sont cherchés littéralement', function () {
    $c = makeApp();
    addProduct($c, 'Remise 10%', '1.00');
    addProduct($c, 'Café', '2.00');
    assertSame(1, count($c->products()->search('%')));
    assertSame(0, count($c->products()->search('_x')));
});

test('aucune requête SQL n’utilise deux fois le même paramètre nommé (requis par MySQL)', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT . '/src/Infrastructure'));
    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $code = file_get_contents($file->getPathname());
        preg_match_all("/prepare\(\s*(['\"])(.*?)\\1\s*[.)]/s", $code, $matches);
        foreach ($matches[2] as $sql) {
            preg_match_all('/(?<!:):([a-z_][a-z0-9_]*)/i', $sql, $params);
            $dupes = array_diff_assoc($params[1], array_unique($params[1]));
            if ($dupes !== []) {
                throw new RuntimeException(basename($file) . ' : paramètre répété « :' . reset($dupes) . ' » dans ' . trim(preg_replace('/\s+/', ' ', $sql)));
            }
        }
    }
    assertTrue(true);
});
