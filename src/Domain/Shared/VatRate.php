<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Taux de TVA proposés à la caisse.
 *
 * Les prix de la caisse sont saisis TTC (TVA comprise), comme en magasin.
 * La part HT et la TVA sont recalculées à partir du TTC.
 */
enum VatRate: int
{
    case Zero = 0;
    case Reduced = 6;
    case Intermediate = 12;
    case Standard = 21;

    public function label(): string
    {
        return $this->value . ' %';
    }

    /**
     * Découpe un montant TTC en [HT, TVA].
     * Exemple à 21 % : 12,10 € TTC => 10,00 € HT + 2,10 € de TVA.
     *
     * Le HT est arrondi au centime le plus proche, puis TVA = TTC − HT :
     * ainsi HT + TVA retombe TOUJOURS exactement sur le TTC.
     *
     * @return array{0: Money, 1: Money}
     */
    public function split(Money $grossAmount): array
    {
        $net = intdiv($grossAmount->cents * 100 * 2 + (100 + $this->value), (100 + $this->value) * 2);

        return [Money::fromCents($net), Money::fromCents($grossAmount->cents - $net)];
    }

    /**
     * Construit un tableau de ventilation à partir des totaux TTC par taux.
     *
     * @param array<int, Money> $grossByRate taux => total TTC
     * @return array<int, array{rate: VatRate, gross: Money, net: Money, vat: Money}>
     */
    public static function breakdown(array $grossByRate): array
    {
        ksort($grossByRate);
        $rows = [];
        foreach ($grossByRate as $rateValue => $gross) {
            $rate = self::from($rateValue);
            [$net, $vat] = $rate->split($gross);
            $rows[$rateValue] = ['rate' => $rate, 'gross' => $gross, 'net' => $net, 'vat' => $vat];
        }

        return $rows;
    }
}
