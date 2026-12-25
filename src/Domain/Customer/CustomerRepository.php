<?php

declare(strict_types=1);

namespace App\Domain\Customer;

interface CustomerRepository
{
    public function find(int $id): ?Customer;

    /** @return Customer[] */
    public function search(string $query = '', int $limit = 500): array;

    public function save(Customer $customer): int;

    /**
     * Statistiques d'achat d'un client (ventes validées uniquement).
     *
     * @return array{visits: int, total: int, last: ?string} total en centimes
     */
    public function stats(int $customerId): array;
}
