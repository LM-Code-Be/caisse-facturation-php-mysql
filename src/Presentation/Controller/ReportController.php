<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Sale\PaymentMethod;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;

final class ReportController extends Controller
{
    /** Périodes rapides proposées au-dessus du rapport. */
    private const PRESETS = [
        'today' => 'Aujourd’hui',
        '7d' => '7 derniers jours',
        'month' => 'Ce mois-ci',
        'last-month' => 'Mois dernier',
        'year' => 'Cette année',
    ];

    /** Rapport des ventes d'une période. */
    public function period(Request $request, array $params, ?User $user): Response
    {
        [$from, $to, $preset] = $this->range($request);

        return $this->render('reports/period', [
            'title' => 'Rapports',
            'report' => $this->c->periodReport()->execute($from, $to),
            'presets' => self::PRESETS,
            'preset' => $preset,
        ]);
    }

    /**
     * Export CSV des lignes de vente, prêt à ouvrir dans Excel ou à transmettre
     * au comptable (séparateur « ; » et encodage UTF-8 avec BOM, comme attendu par Excel).
     */
    public function export(Request $request, array $params, ?User $user): Response
    {
        [$from, $to] = $this->range($request);
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Ticket', 'Date', 'Statut', 'Paiement', 'Caissier', 'Client', 'Catégorie', 'Article', 'Quantité',
            'Prix unitaire TTC', 'Remise', 'Total TTC', 'Taux TVA', 'Total HT', 'TVA'], ';', '"', '');

        $rows = $this->c->reports()->exportLines($from->format('Y-m-d 00:00:00'), $to->format('Y-m-d 23:59:59'));
        foreach ($rows as $row) {
            [$net, $vat] = VatRate::from((int) $row['vat_rate'])->split(Money::fromCents((int) $row['total_cents']));
            fputcsv($out, [
                $row['number'],
                $row['created_at'],
                $row['status'] === 'voided' ? 'Annulée' : 'Validée',
                PaymentMethod::from($row['payment_method'])->label(),
                $row['cashier'],
                $row['customer'],
                $row['category'],
                $row['product_name'],
                $row['quantity'],
                self::decimal((int) $row['unit_price_cents']),
                self::decimal((int) $row['discount_cents']),
                self::decimal((int) $row['total_cents']),
                $row['vat_rate'] . ' %',
                self::decimal($net->cents),
                self::decimal($vat->cents),
            ], ';', '"', '');
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        $filename = sprintf('ventes_%s_%s.csv', $from->format('Y-m-d'), $to->format('Y-m-d'));

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /** Clôture de caisse (rapport Z) d'une journée. */
    public function closing(Request $request, array $params, ?User $user): Response
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->queryString('date')) ?: $this->c->clock()->now();
        $print = $request->queryString('print') === '1';

        return $this->render('reports/closing', [
            'title' => 'Clôture de caisse',
            'report' => $this->c->closingReport()->execute($day),
            'print' => $print,
        ], $print ? 'layout/print' : 'layout/app');
    }

    public function audit(Request $request, array $params, ?User $user): Response
    {
        return $this->render('reports/audit', ['title' => 'Journal d’audit', 'entries' => $this->c->audit()->latest(300)]);
    }

    /**
     * Lit la période demandée : un raccourci (?preset=month) ou des dates (?from=...&to=...).
     *
     * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable, 2: string}
     */
    private function range(Request $request): array
    {
        $today = $this->c->clock()->now()->setTime(0, 0);
        $from = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->queryString('from'));
        $to = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->queryString('to'));

        if ($from !== false && $to !== false) {
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            // Au-delà de 3 ans, le rapport serait trop lourd à afficher.
            if ($from < $to->modify('-3 years')) {
                $from = $to->modify('-3 years');
            }

            return [$from, $to, ''];
        }

        $preset = array_key_exists($request->queryString('preset'), self::PRESETS) ? $request->queryString('preset') : 'month';

        return match ($preset) {
            'today' => [$today, $today, $preset],
            '7d' => [$today->modify('-6 days'), $today, $preset],
            'last-month' => [$today->modify('first day of last month'), $today->modify('last day of last month'), $preset],
            'year' => [$today->setDate((int) $today->format('Y'), 1, 1), $today, $preset],
            default => [$today->modify('first day of this month'), $today, 'month'],
        };
    }

    /** Montant avec virgule décimale pour Excel : 1234,50. */
    private static function decimal(int $cents): string
    {
        return str_replace('.', ',', Money::fromCents($cents)->toInput());
    }
}
