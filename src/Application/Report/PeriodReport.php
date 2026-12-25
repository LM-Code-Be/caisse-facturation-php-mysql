<?php

declare(strict_types=1);

namespace App\Application\Report;

use App\Domain\Sale\PaymentMethod;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;

/**
 * Cas d'usage : le rapport des ventes d'une période (jour, semaine, mois, année...).
 *
 * Il rassemble tout ce dont un commerçant a besoin pour piloter son activité
 * et préparer sa comptabilité : chiffre d'affaires, panier moyen, évolution
 * jour par jour, paiements, TVA, catégories et meilleures ventes.
 */
final class PeriodReport
{
    public function __construct(private readonly ReportQueries $queries)
    {
    }

    /**
     * @return array{
     *   from: \DateTimeImmutable, to: \DateTimeImmutable,
     *   count: int, total: Money, discount: Money, items: int, average: Money,
     *   net: Money, vat: Money,
     *   daily: array<string, int>,
     *   byPayment: array<string, array{method: PaymentMethod, count: int, total: Money}>,
     *   byVat: array<int, array{rate: VatRate, gross: Money, net: Money, vat: Money}>,
     *   byCategory: array<int, array{name:string, color:string, icon:string, quantity:int, total:int}>,
     *   topProducts: array<int, array{name:string, quantity:int, total:int}>,
     *   byHour: array<int, array{hour:int, count:int, total:int}>
     * }
     */
    public function execute(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $from = $from->setTime(0, 0);
        $to = $to->setTime(23, 59, 59);
        [$f, $t] = [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];

        $summary = $this->queries->summary($f, $t);

        $byPayment = [];
        $payments = $this->queries->byPayment($f, $t);
        foreach (PaymentMethod::cases() as $method) {
            $byPayment[$method->value] = [
                'method' => $method,
                'count' => $payments[$method->value]['count'] ?? 0,
                'total' => Money::fromCents($payments[$method->value]['total'] ?? 0),
            ];
        }

        $byVat = VatRate::breakdown(array_map(fn (int $cents) => Money::fromCents($cents), $this->queries->grossByVatRate($f, $t)));
        $net = array_sum(array_map(fn ($row) => $row['net']->cents, $byVat));
        $vat = array_sum(array_map(fn ($row) => $row['vat']->cents, $byVat));

        return [
            'from' => $from,
            'to' => $to,
            'count' => $summary['count'],
            'total' => Money::fromCents($summary['total']),
            'discount' => Money::fromCents($summary['discount']),
            'items' => $summary['items'],
            'average' => Money::fromCents($summary['count'] > 0 ? intdiv($summary['total'], $summary['count']) : 0),
            'net' => Money::fromCents($net),
            'vat' => Money::fromCents($vat),
            'daily' => $this->fillDays($from, $to, $this->queries->dailyTotals($f, $t)),
            'byPayment' => $byPayment,
            'byVat' => $byVat,
            'byCategory' => $this->queries->byCategory($f, $t),
            'topProducts' => $this->queries->topProducts($f, $t, 10),
            'byHour' => $this->queries->byHour($f, $t),
        ];
    }

    /**
     * Ajoute les jours sans vente (à 0) pour obtenir une courbe continue.
     *
     * @param array<string, int> $totals
     * @return array<string, int>
     */
    private function fillDays(\DateTimeImmutable $from, \DateTimeImmutable $to, array $totals): array
    {
        $days = [];
        $day = $from;
        $guard = 0;
        while ($day <= $to && $guard++ < 1000) {
            $key = $day->format('Y-m-d');
            $days[$key] = $totals[$key] ?? 0;
            $day = $day->modify('+1 day');
        }

        return $days;
    }
}
