<?php

declare(strict_types=1);

namespace App\Application\Report;

use App\Domain\Shared\Money;

/**
 * Cas d'usage : les chiffres clés du tableau de bord.
 *
 * Chaque indicateur est comparé à la période précédente équivalente
 * (aujourd'hui / hier, ce mois / le même nombre de jours le mois dernier)
 * pour voir d'un coup d'œil si l'activité progresse.
 */
final class DashboardOverview
{
    public function __construct(private readonly ReportQueries $queries)
    {
    }

    /**
     * @return array{
     *   today: array{total: Money, count: int, average: Money, trend: ?float},
     *   month: array{total: Money, count: int, average: Money, trend: ?float},
     *   week: array{total: Money, count: int},
     *   last14: array<string, int>,
     *   topProducts: array<int, array{name:string, quantity:int, total:int}>,
     *   byCategory: array<int, array{name:string, color:string, icon:string, quantity:int, total:int}>
     * }
     */
    public function execute(\DateTimeImmutable $now): array
    {
        $today = $now->setTime(0, 0);
        $endOfDay = $now->setTime(23, 59, 59);
        $monthStart = $today->modify('first day of this month');

        // Mois précédent, limité au même nombre de jours (comparaison équitable).
        $previousMonthStart = $monthStart->modify('-1 month');
        $sameDays = min((int) $today->format('j'), (int) $previousMonthStart->format('t'));
        $previousMonthEnd = $previousMonthStart->modify('+' . ($sameDays - 1) . ' days')->setTime(23, 59, 59);

        $todayStats = $this->stats($today, $endOfDay);
        $yesterdayStats = $this->stats($today->modify('-1 day'), $endOfDay->modify('-1 day'));
        $monthStats = $this->stats($monthStart, $endOfDay);
        $previousMonthStats = $this->stats($previousMonthStart, $previousMonthEnd);
        $weekStats = $this->stats($today->modify('-6 days'), $endOfDay);

        $daily = $this->queries->dailyTotals($this->format($today->modify('-13 days')), $this->format($endOfDay));
        $last14 = [];
        for ($i = 13; $i >= 0; $i--) {
            $key = $today->modify("-{$i} days")->format('Y-m-d');
            $last14[$key] = $daily[$key] ?? 0;
        }

        return [
            'today' => $todayStats + ['trend' => $this->trend($todayStats['total']->cents, $yesterdayStats['total']->cents)],
            'month' => $monthStats + ['trend' => $this->trend($monthStats['total']->cents, $previousMonthStats['total']->cents)],
            'week' => $weekStats,
            'last14' => $last14,
            'topProducts' => $this->queries->topProducts($this->format($monthStart), $this->format($endOfDay), 5),
            'byCategory' => $this->queries->byCategory($this->format($monthStart), $this->format($endOfDay)),
        ];
    }

    /** @return array{total: Money, count: int, average: Money} */
    private function stats(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $s = $this->queries->summary($this->format($from), $this->format($to));

        return [
            'total' => Money::fromCents($s['total']),
            'count' => $s['count'],
            'average' => Money::fromCents($s['count'] > 0 ? intdiv($s['total'], $s['count']) : 0),
        ];
    }

    /** Évolution en pourcentage, ou null s'il n'y a pas de point de comparaison. */
    private function trend(int $current, int $previous): ?float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null;
    }

    private function format(\DateTimeImmutable $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
