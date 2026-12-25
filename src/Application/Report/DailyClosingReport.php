<?php

declare(strict_types=1);

namespace App\Application\Report;

use App\Domain\Sale\PaymentMethod;
use App\Domain\Sale\SaleRepository;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;

/**
 * Cas d'usage : la clôture de caisse du jour (le « rapport Z »).
 *
 * Elle donne le total encaissé par moyen de paiement (pour compter le tiroir)
 * et par taux de TVA (pour la comptabilité). Les ventes annulées sont
 * listées à part, sans être comptées dans le chiffre d'affaires.
 */
final class DailyClosingReport
{
    public function __construct(private readonly SaleRepository $sales)
    {
    }

    /**
     * @return array{
     *   date: \DateTimeImmutable, count: int, total: Money,
     *   byPayment: array<string, array{label:string, count:int, total:Money}>,
     *   byVat: array<int, array{rate:VatRate, gross:Money, net:Money, vat:Money}>,
     *   voidedCount: int, voidedTotal: Money
     * }
     */
    public function execute(\DateTimeImmutable $day): array
    {
        $from = $day->setTime(0, 0, 0);
        $to = $day->setTime(23, 59, 59);

        $byPayment = [];
        foreach (PaymentMethod::cases() as $method) {
            $byPayment[$method->value] = ['label' => $method->label(), 'count' => 0, 'total' => Money::zero()];
        }
        $grossByRate = [];
        $count = 0;
        $total = Money::zero();
        $voidedCount = 0;
        $voidedTotal = Money::zero();

        foreach ($this->sales->between($from, $to, 100000) as $sale) {
            if ($sale->isVoided()) {
                $voidedCount++;
                $voidedTotal = $voidedTotal->add($sale->total);
                continue;
            }
            $count++;
            $total = $total->add($sale->total);
            $p = &$byPayment[$sale->paymentMethod->value];
            $p['count']++;
            $p['total'] = $p['total']->add($sale->total);
            unset($p);

            foreach ($sale->vatBreakdown() as $rate => $row) {
                $grossByRate[$rate] = ($grossByRate[$rate] ?? Money::zero())->add($row['gross']);
            }
        }

        ksort($grossByRate);
        $byVat = [];
        foreach ($grossByRate as $rateValue => $gross) {
            $rate = VatRate::from($rateValue);
            [$net, $vat] = $rate->split($gross);
            $byVat[$rateValue] = ['rate' => $rate, 'gross' => $gross, 'net' => $net, 'vat' => $vat];
        }

        return [
            'date' => $from,
            'count' => $count,
            'total' => $total,
            'byPayment' => $byPayment,
            'byVat' => $byVat,
            'voidedCount' => $voidedCount,
            'voidedTotal' => $voidedTotal,
        ];
    }
}
