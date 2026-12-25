<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Invoice\Invoice;
use App\Domain\Invoice\InvoiceRepository;
use App\Domain\Shared\Money;
use PDO;

final class PdoInvoiceRepository implements InvoiceRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function nextSequence(int $year): int
    {
        return Sql::nextCounter($this->pdo, 'invoice', $year);
    }

    public function save(Invoice $invoice, int $year, int $sequence): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO invoices (number, year, sequence, sale_id, customer_id, customer_name, customer_address, customer_vat, issued_at, issued_by)
             VALUES (:number, :year, :seq, :sale, :customer, :name, :address, :vat, :issued_at, :by)'
        );
        $stmt->execute([
            'number' => $invoice->number,
            'year' => $year,
            'seq' => $sequence,
            'sale' => $invoice->saleId,
            'customer' => $invoice->customerId,
            'name' => $invoice->customerName,
            'address' => $invoice->customerAddress,
            'vat' => $invoice->customerVatNumber,
            'issued_at' => $invoice->issuedAt->format('Y-m-d H:i:s'),
            'by' => $invoice->issuedBy,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function find(int $id): ?Invoice
    {
        return $this->findOne('id = :v', $id);
    }

    public function findBySale(int $saleId): ?Invoice
    {
        return $this->findOne('sale_id = :v', $saleId);
    }

    public function latest(int $limit = 100): array
    {
        $stmt = $this->pdo->query(
            'SELECT i.*, s.total_cents FROM invoices i JOIN sales s ON s.id = i.sale_id ORDER BY i.id DESC LIMIT ' . max(1, $limit)
        );

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    private function findOne(string $where, int $value): ?Invoice
    {
        $stmt = $this->pdo->prepare('SELECT * FROM invoices WHERE ' . $where);
        $stmt->execute(['v' => $value]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Invoice
    {
        return new Invoice(
            id: (int) $row['id'],
            number: $row['number'],
            saleId: (int) $row['sale_id'],
            customerId: (int) $row['customer_id'],
            customerName: $row['customer_name'],
            customerAddress: $row['customer_address'],
            customerVatNumber: $row['customer_vat'],
            issuedAt: new \DateTimeImmutable($row['issued_at']),
            issuedBy: (int) $row['issued_by'],
            total: isset($row['total_cents']) ? Money::fromCents((int) $row['total_cents']) : null,
        );
    }
}
