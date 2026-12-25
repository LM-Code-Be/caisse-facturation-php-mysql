<?php

declare(strict_types=1);

namespace App\Application\Report;

/**
 * Requêtes statistiques sur les ventes VALIDÉES d'une période.
 *
 * Les bornes sont des dates-heures incluses ('2026-11-01 00:00:00' à '2026-11-30 23:59:59').
 * Tous les montants renvoyés sont en centimes.
 */
interface ReportQueries
{
    /** @return array{count:int, total:int, discount:int, items:int} */
    public function summary(string $from, string $to): array;

    /** @return array<string, int> jour 'AAAA-MM-JJ' => total (les jours sans vente sont absents) */
    public function dailyTotals(string $from, string $to): array;

    /** @return array<string, array{count:int, total:int}> moyen de paiement => totaux */
    public function byPayment(string $from, string $to): array;

    /** @return array<int, int> taux de TVA => total TTC */
    public function grossByVatRate(string $from, string $to): array;

    /** @return array<int, array{name:string, color:string, icon:string, quantity:int, total:int}> */
    public function byCategory(string $from, string $to): array;

    /** @return array<int, array{name:string, quantity:int, total:int}> */
    public function topProducts(string $from, string $to, int $limit = 10): array;

    /** @return array<int, array{hour:int, count:int, total:int}> fréquentation par heure de la journée */
    public function byHour(string $from, string $to): array;

    /**
     * Toutes les lignes de vente de la période, pour l'export comptable.
     *
     * @return iterable<array<string, mixed>>
     */
    public function exportLines(string $from, string $to): iterable;
}
