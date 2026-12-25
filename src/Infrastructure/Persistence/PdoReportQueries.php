<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Report\ReportQueries;
use PDO;

/**
 * Statistiques calculées directement en SQL (SUM, COUNT, GROUP BY) :
 * c'est la base de données qui fait le travail, même sur des milliers de ventes.
 *
 * SUBSTR() fonctionne à l'identique en SQLite et en MySQL : les dates étant
 * stockées en texte 'AAAA-MM-JJ HH:MM:SS', on en extrait le jour ou l'heure.
 */
final class PdoReportQueries implements ReportQueries
{
    private const COMPLETED = "s.status = 'completed' AND s.created_at BETWEEN :from AND :to";

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function summary(string $from, string $to): array
    {
        $row = $this->fetchAll(
            'SELECT COUNT(*) AS count, COALESCE(SUM(s.total_cents), 0) AS total, COALESCE(SUM(s.discount_cents), 0) AS discount
             FROM sales s WHERE ' . self::COMPLETED,
            $from,
            $to,
        )[0];
        $items = $this->fetchAll(
            'SELECT COALESCE(SUM(l.quantity), 0) AS items FROM sale_lines l JOIN sales s ON s.id = l.sale_id WHERE ' . self::COMPLETED,
            $from,
            $to,
        )[0];

        return [
            'count' => (int) $row['count'],
            'total' => (int) $row['total'],
            'discount' => (int) $row['discount'],
            'items' => (int) $items['items'],
        ];
    }

    public function dailyTotals(string $from, string $to): array
    {
        $rows = $this->fetchAll(
            'SELECT SUBSTR(s.created_at, 1, 10) AS day, SUM(s.total_cents) AS total
             FROM sales s WHERE ' . self::COMPLETED . ' GROUP BY SUBSTR(s.created_at, 1, 10) ORDER BY day',
            $from,
            $to,
        );

        return array_column(array_map(fn ($r) => [$r['day'], (int) $r['total']], $rows), 1, 0);
    }

    public function byPayment(string $from, string $to): array
    {
        $result = [];
        $rows = $this->fetchAll(
            'SELECT s.payment_method AS method, COUNT(*) AS count, SUM(s.total_cents) AS total
             FROM sales s WHERE ' . self::COMPLETED . ' GROUP BY s.payment_method',
            $from,
            $to,
        );
        foreach ($rows as $r) {
            $result[$r['method']] = ['count' => (int) $r['count'], 'total' => (int) $r['total']];
        }

        return $result;
    }

    public function grossByVatRate(string $from, string $to): array
    {
        $rows = $this->fetchAll(
            'SELECT l.vat_rate AS rate, SUM(l.total_cents) AS total
             FROM sale_lines l JOIN sales s ON s.id = l.sale_id WHERE ' . self::COMPLETED . ' GROUP BY l.vat_rate',
            $from,
            $to,
        );

        return array_column(array_map(fn ($r) => [(int) $r['rate'], (int) $r['total']], $rows), 1, 0);
    }

    public function byCategory(string $from, string $to): array
    {
        $rows = $this->fetchAll(
            "SELECT COALESCE(c.name, 'Sans catégorie') AS name, COALESCE(c.color, 'slate') AS color,
                    COALESCE(c.icon, 'tag') AS icon, SUM(l.quantity) AS quantity, SUM(l.total_cents) AS total
             FROM sale_lines l
             JOIN sales s ON s.id = l.sale_id
             JOIN products p ON p.id = l.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE " . self::COMPLETED . '
             GROUP BY c.id, c.name, c.color, c.icon
             ORDER BY total DESC',
            $from,
            $to,
        );

        return array_map(fn ($r) => [
            'name' => $r['name'],
            'color' => $r['color'],
            'icon' => $r['icon'],
            'quantity' => (int) $r['quantity'],
            'total' => (int) $r['total'],
        ], $rows);
    }

    public function topProducts(string $from, string $to, int $limit = 10): array
    {
        $rows = $this->fetchAll(
            'SELECT MAX(l.product_name) AS name, SUM(l.quantity) AS quantity, SUM(l.total_cents) AS total
             FROM sale_lines l JOIN sales s ON s.id = l.sale_id
             WHERE ' . self::COMPLETED . '
             GROUP BY l.product_id
             ORDER BY total DESC
             LIMIT ' . max(1, min($limit, 100)),
            $from,
            $to,
        );

        return array_map(fn ($r) => ['name' => $r['name'], 'quantity' => (int) $r['quantity'], 'total' => (int) $r['total']], $rows);
    }

    public function byHour(string $from, string $to): array
    {
        $rows = $this->fetchAll(
            'SELECT SUBSTR(s.created_at, 12, 2) AS hour, COUNT(*) AS count, SUM(s.total_cents) AS total
             FROM sales s WHERE ' . self::COMPLETED . ' GROUP BY SUBSTR(s.created_at, 12, 2) ORDER BY hour',
            $from,
            $to,
        );

        return array_map(fn ($r) => ['hour' => (int) $r['hour'], 'count' => (int) $r['count'], 'total' => (int) $r['total']], $rows);
    }

    public function exportLines(string $from, string $to): iterable
    {
        $stmt = $this->pdo->prepare(
            "SELECT s.number, s.created_at, s.payment_method, s.status, u.display_name AS cashier,
                    COALESCE(cu.name, '') AS customer, COALESCE(c.name, '') AS category,
                    l.product_name, l.quantity, l.unit_price_cents, l.discount_cents, l.vat_rate, l.total_cents
             FROM sale_lines l
             JOIN sales s ON s.id = l.sale_id
             JOIN users u ON u.id = s.cashier_id
             LEFT JOIN customers cu ON cu.id = s.customer_id
             LEFT JOIN products p ON p.id = l.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE s.created_at BETWEEN :from AND :to
             ORDER BY s.id, l.id"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);

        // Lecture ligne par ligne : la mémoire reste stable même pour un très gros export.
        while ($row = $stmt->fetch()) {
            yield $row;
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function fetchAll(string $sql, string $from, string $to): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['from' => $from, 'to' => $to]);

        return $stmt->fetchAll();
    }
}
