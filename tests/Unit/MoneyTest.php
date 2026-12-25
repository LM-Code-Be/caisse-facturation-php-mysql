<?php

declare(strict_types=1);

use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;

test('convertit les saisies utilisateur en centimes', function () {
    assertSame(1250, Money::fromInput('12,50')->cents);
    assertSame(1250, Money::fromInput('12.5')->cents);
    assertSame(1200, Money::fromInput(' 12 ')->cents);
    assertSame(5, Money::fromInput('0,05')->cents);
    assertSame(123456, Money::fromInput('1 234,56')->cents);
});

test('refuse les montants invalides', function () {
    foreach (['', 'abc', '12,345', '1e3', '12,5,0', '--3'] as $input) {
        assertThrows(DomainException::class, fn () => Money::fromInput($input), 'Montant invalide');
    }
});

test('formate au format français', function () {
    assertSame('1 234,50 €', Money::fromCents(123450)->format());
    assertSame('0,05 €', Money::fromCents(5)->format());
    assertSame('-3,00 €', Money::fromCents(-300)->format());
});

test('calcule sans erreur d’arrondi (0,10 + 0,20 = 0,30)', function () {
    assertSame(30, Money::fromInput('0.10')->add(Money::fromInput('0.20'))->cents);
});

test('découpe le TTC en HT + TVA (exemples connus)', function () {
    [$net, $vat] = VatRate::Standard->split(Money::fromCents(1210));
    assertSame([1000, 210], [$net->cents, $vat->cents], '12,10 € à 21 %');
    [$net, $vat] = VatRate::Reduced->split(Money::fromCents(130));
    assertSame([123, 7], [$net->cents, $vat->cents], '1,30 € à 6 %');
    [$net, $vat] = VatRate::Zero->split(Money::fromCents(2500));
    assertSame([2500, 0], [$net->cents, $vat->cents], '25,00 € à 0 %');
});

test('HT + TVA retombe toujours exactement sur le TTC (100 000 cas)', function () {
    foreach (VatRate::cases() as $rate) {
        for ($cents = 0; $cents <= 25_000; $cents++) {
            [$net, $vat] = $rate->split(Money::fromCents($cents));
            if ($net->cents + $vat->cents !== $cents || $vat->cents < 0) {
                throw new RuntimeException("Écart pour {$cents} centimes à {$rate->value} %");
            }
        }
    }
    assertTrue(true);
});
