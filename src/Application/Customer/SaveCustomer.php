<?php

declare(strict_types=1);

namespace App\Application\Customer;

use App\Domain\Audit\AuditLog;
use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerRepository;
use App\Domain\Shared\DomainException;

/**
 * Cas d'usage : créer ou modifier un client.
 */
final class SaveCustomer
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly AuditLog $audit,
    ) {
    }

    /**
     * @param array{name?:string, address?:string, phone?:string, vat?:string, email?:string, notes?:string} $input
     */
    public function execute(?int $id, array $input, int $userId): int
    {
        if ($id !== null && $this->customers->find($id) === null) {
            throw new DomainException('Client introuvable.');
        }

        // Un champ facultatif laissé vide est enregistré comme NULL.
        $optional = static function (string $key) use ($input): ?string {
            $value = trim((string) ($input[$key] ?? ''));

            return $value === '' ? null : $value;
        };

        $customer = new Customer(
            id: $id,
            name: trim((string) ($input['name'] ?? '')),
            address: $optional('address'),
            vatNumber: Customer::normalizeVat($input['vat'] ?? null),
            email: $optional('email'),
            phone: $optional('phone'),
            notes: $optional('notes'),
        );

        $savedId = $this->customers->save($customer);
        $this->audit->record($userId, $id === null ? 'customer.created' : 'customer.updated', ['customer' => $savedId]);

        return $savedId;
    }
}
