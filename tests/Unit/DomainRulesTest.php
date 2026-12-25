<?php

declare(strict_types=1);

use App\Domain\Customer\Customer;
use App\Domain\Product\Product;
use App\Domain\Sale\PaymentMethod;
use App\Domain\Sale\Sale;
use App\Domain\Sale\SaleLine;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;
use App\Domain\User\User;

function sampleSale(PaymentMethod $method, int $tendered): Sale
{
    return new Sale(null, 'T2026-000001', new DateTimeImmutable(), 1, [
        new SaleLine(1, 'Café', Money::fromCents(220), VatRate::Intermediate, 2),   // 4,40 € à 12 %
        new SaleLine(2, 'Croissant', Money::fromCents(130), VatRate::Reduced, 3),  // 3,90 € à 6 %
        new SaleLine(3, 'Bière', Money::fromCents(240), VatRate::Standard, 1),     // 2,40 € à 21 %
    ], $method, Money::fromCents($tendered));
}

test('une vente calcule son total et le rendu de monnaie', function () {
    $sale = sampleSale(PaymentMethod::Cash, 2000);
    assertSame(1070, $sale->total->cents);
    assertSame(930, $sale->change->cents);
});

test('refuse un paiement en espèces insuffisant', function () {
    assertThrows(DomainException::class, fn () => sampleSale(PaymentMethod::Cash, 1000), 'insuffisant');
});

test('refuse un paiement par carte différent du total', function () {
    assertThrows(DomainException::class, fn () => sampleSale(PaymentMethod::Card, 2000), 'carte');
});

test('refuse un ticket vide', function () {
    assertThrows(DomainException::class, fn () => new Sale(null, 'T', new DateTimeImmutable(), 1, [], PaymentMethod::Card, Money::zero()), 'vide');
});

test('refuse une quantité nulle, négative ou démesurée', function () {
    foreach ([0, -1, 10000] as $qty) {
        assertThrows(DomainException::class, fn () => new SaleLine(1, 'X', Money::fromCents(100), VatRate::Standard, $qty), 'Quantité');
    }
});

test('ventile la TVA par taux, triée et cohérente avec le total', function () {
    $breakdown = sampleSale(PaymentMethod::Card, 1070)->vatBreakdown();
    assertSame([6, 12, 21], array_keys($breakdown));
    assertSame(390, $breakdown[6]['gross']->cents);
    assertSame(440, $breakdown[12]['gross']->cents);
    $sum = array_sum(array_map(fn ($r) => $r['net']->cents + $r['vat']->cents, $breakdown));
    assertSame(1070, $sum, 'HT + TVA de tous les taux = total');
});

test('un produit refuse un nom vide, un prix négatif ou un code-barres suspect', function () {
    assertThrows(DomainException::class, fn () => new Product(null, '  ', null, Money::fromCents(100), VatRate::Standard, null));
    assertThrows(DomainException::class, fn () => new Product(null, 'X', null, Money::fromCents(-1), VatRate::Standard, null));
    assertThrows(DomainException::class, fn () => new Product(null, 'X', "12'; DROP", Money::fromCents(1), VatRate::Standard, null));
});

test('valide les numéros de TVA belges avec le modulo 97', function () {
    assertTrue(Customer::isValidVatFormat('BE0477472701'));
    assertTrue(Customer::isValidVatFormat('BE 0477.472.701'));
    assertTrue(!Customer::isValidVatFormat('BE0477472702'), 'chiffre de contrôle faux');
    assertTrue(!Customer::isValidVatFormat('BE12345'), 'trop court');
    assertTrue(Customer::isValidVatFormat('FR40303265045'), 'format européen accepté');
});

test('impose un mot de passe d’au moins 10 caractères avec lettre et chiffre', function () {
    foreach (['court1', 'uniquementdeslettres', '12345678901'] as $weak) {
        assertThrows(DomainException::class, fn () => User::assertStrongPassword($weak));
    }
    User::assertStrongPassword('Caisse2026ok');
    assertTrue(true);
});
