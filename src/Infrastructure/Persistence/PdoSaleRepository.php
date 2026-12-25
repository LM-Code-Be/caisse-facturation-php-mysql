<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Sale\PaymentMethod;
use App\Domain\Sale\Sale;
use App\Domain\Sale\SaleLine;
use App\Domain\Sale\SaleRepository;
use App\Domain\Sale\SaleStatus;
use App\Domain\Shared\Money;
use App\Domain\Shared\VatRate;
use PDO;

final class PdoSaleRepository implements SaleRepository
{
    /** Colonnes communes à toutes les lectures : la vente, le caissier et le client. */
    private const SELECT = 'SELECT s.*, u.display_name AS cashier_name, c.name AS customer_name
        FROM sales s
        JOIN users u ON u.id = s.cashier_id
        LEFT JOIN customers c ON c.id = s.customer_id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function nextNumber(int $year): string
    {
        return sprintf('T%d-%06d', $year, Sql::nextCounter($this->pdo, 'sale', $year));
    }

    public function save(Sale $sale): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO sales (number, created_at, cashier_id, customer_id, payment_method, amount_tendered_cents,
                                discount_percent, discount_cents, total_cents, status)
             VALUES (:number, :created_at, :cashier, :customer, :method, :tendered, :discount_percent, :discount, :total, :status)'
        );
        $stmt->execute([
            'number' => $sale->number,
            'created_at' => $sale->createdAt->format('Y-m-d H:i:s'),
            'cashier' => $sale->cashierId,
            'customer' => $sale->customerId,
            'method' => $sale->paymentMethod->value,
            'tendered' => $sale->amountTendered->cents,
            'discount_percent' => $sale->discountPercent,
            'discount' => $sale->discount->cents,
            'total' => $sale->total->cents,
            'status' => $sale->status->value,
        ]);
        $saleId = (int) $this->pdo->lastInsertId();

        $line = $this->pdo->prepare(
            'INSERT INTO sale_lines (sale_id, product_id, product_name, unit_price_cents, vat_rate, quantity, discount_cents, total_cents)
             VALUES (:sale, :product, :name, :price, :vat, :qty, :discount, :total)'
        );
        foreach ($sale->lines as $l) {
            $line->execute([
                'sale' => $saleId,
                'product' => $l->productId,
                'name' => $l->productName,
                'price' => $l->unitPrice->cents,
                'vat' => $l->vatRate->value,
                'qty' => $l->quantity,
                'discount' => $l->discount->cents,
                'total' => $l->total->cents,
            ]);
        }

        return $saleId;
    }

    public function find(int $id): ?Sale
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE s.id = :id');
        $stmt->execute(['id' => $id]);

        return $this->hydrateAll($stmt->fetchAll())[0] ?? null;
    }

    public function between(\DateTimeImmutable $from, \DateTimeImmutable $to, int $limit = 500): array
    {
        $stmt = $this->pdo->prepare(
            self::SELECT . ' WHERE s.created_at BETWEEN :from AND :to ORDER BY s.id DESC LIMIT ' . max(1, $limit)
        );
        $stmt->execute(['from' => $from->format('Y-m-d H:i:s'), 'to' => $to->format('Y-m-d H:i:s')]);

        return $this->hydrateAll($stmt->fetchAll());
    }

    public function forCustomer(int $customerId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE s.customer_id = :id ORDER BY s.id DESC LIMIT ' . max(1, $limit));
        $stmt->execute(['id' => $customerId]);

        return $this->hydrateAll($stmt->fetchAll());
    }

    public function markVoided(int $saleId, int $userId, string $reason, \DateTimeImmutable $at): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE sales SET status = 'voided', voided_at = :at, voided_by = :user, void_reason = :reason
             WHERE id = :id AND status = 'completed'"
        );
        $stmt->execute(['at' => $at->format('Y-m-d H:i:s'), 'user' => $userId, 'reason' => $reason, 'id' => $saleId]);
    }

    /**
     * Transforme des lignes SQL en objets Sale.
     * Toutes les lignes de ticket sont chargées en UNE requête (on évite le piège du « N+1 »).
     *
     * @param array<int, array<string, mixed>> $rows
     * @return Sale[]
     */
    private function hydrateAll(array $rows): array
    {
        $lines = $this->linesFor(array_map(fn ($r) => (int) $r['id'], $rows));

        return array_map(fn (array $row) => $this->hydrate($row, $lines[(int) $row['id']] ?? []), $rows);
    }

    /**
     * @param int[] $saleIds
     * @return array<int, SaleLine[]>
     */
    private function linesFor(array $saleIds): array
    {
        if ($saleIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($saleIds), '?'));
        $stmt = $this->pdo->prepare("SELECT * FROM sale_lines WHERE sale_id IN ($placeholders) ORDER BY id");
        $stmt->execute($saleIds);

        $bySale = [];
        foreach ($stmt->fetchAll() as $r) {
            $bySale[(int) $r['sale_id']][] = new SaleLine(
                (int) $r['product_id'],
                $r['product_name'],
                Money::fromCents((int) $r['unit_price_cents']),
                VatRate::from((int) $r['vat_rate']),
                (int) $r['quantity'],
                Money::fromCents((int) $r['discount_cents']),
            );
        }

        return $bySale;
    }

    /**
     * @param array<string, mixed> $row
     * @param SaleLine[] $lines
     */
    private function hydrate(array $row, array $lines): Sale
    {
        return new Sale(
            id: (int) $row['id'],
            number: $row['number'],
            createdAt: new \DateTimeImmutable($row['created_at']),
            cashierId: (int) $row['cashier_id'],
            lines: $lines,
            paymentMethod: PaymentMethod::from($row['payment_method']),
            amountTendered: Money::fromCents((int) $row['amount_tendered_cents']),
            status: SaleStatus::from($row['status']),
            voidedAt: $row['voided_at'] ? new \DateTimeImmutable($row['voided_at']) : null,
            voidedBy: $row['voided_by'] !== null ? (int) $row['voided_by'] : null,
            voidReason: $row['void_reason'],
            cashierName: $row['cashier_name'] ?? null,
            discountPercent: (int) $row['discount_percent'],
            customerId: $row['customer_id'] !== null ? (int) $row['customer_id'] : null,
            customerName: $row['customer_name'] ?? null,
        );
    }
}
