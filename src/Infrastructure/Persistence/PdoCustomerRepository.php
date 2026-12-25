<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerRepository;
use PDO;

final class PdoCustomerRepository implements CustomerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $id): ?Customer
    {
        $stmt = $this->pdo->prepare('SELECT * FROM customers WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function search(string $query = '', int $limit = 500): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM customers
             WHERE name LIKE :q1 ESCAPE '!' OR vat_number LIKE :q2 ESCAPE '!' OR phone LIKE :q3 ESCAPE '!'
             ORDER BY name LIMIT " . max(1, min($limit, 500))
        );
        $pattern = Sql::likeContains($query);
        $stmt->execute(['q1' => $pattern, 'q2' => $pattern, 'q3' => $pattern]);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function save(Customer $customer): int
    {
        $params = [
            'name' => $customer->name,
            'address' => $customer->address,
            'phone' => $customer->phone,
            'vat' => $customer->vatNumber,
            'email' => $customer->email,
            'notes' => $customer->notes,
        ];
        if ($customer->id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO customers (name, address, phone, vat_number, email, notes, created_at)
                 VALUES (:name, :address, :phone, :vat, :email, :notes, :now)'
            );
            $stmt->execute($params + ['now' => date('Y-m-d H:i:s')]);

            return (int) $this->pdo->lastInsertId();
        }
        $stmt = $this->pdo->prepare(
            'UPDATE customers SET name = :name, address = :address, phone = :phone, vat_number = :vat,
             email = :email, notes = :notes WHERE id = :id'
        );
        $stmt->execute($params + ['id' => $customer->id]);

        return $customer->id;
    }

    public function stats(int $customerId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS visits, COALESCE(SUM(total_cents), 0) AS total, MAX(created_at) AS last
             FROM sales WHERE customer_id = :id AND status = 'completed'"
        );
        $stmt->execute(['id' => $customerId]);
        $row = $stmt->fetch();

        return ['visits' => (int) $row['visits'], 'total' => (int) $row['total'], 'last' => $row['last']];
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Customer
    {
        return new Customer(
            id: (int) $row['id'],
            name: $row['name'],
            address: $row['address'],
            vatNumber: $row['vat_number'],
            email: $row['email'],
            phone: $row['phone'],
            notes: $row['notes'],
        );
    }
}
