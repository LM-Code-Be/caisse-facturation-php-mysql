<?php

declare(strict_types=1);

namespace App\Application\Invoice;

use App\Domain\Audit\AuditLog;
use App\Domain\Customer\CustomerRepository;
use App\Domain\Invoice\Invoice;
use App\Domain\Invoice\InvoiceRepository;
use App\Domain\Sale\SaleRepository;
use App\Domain\Shared\Clock;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\TransactionManager;

/**
 * Cas d'usage : établir la facture d'une vente pour un client.
 *
 * Règles : une seule facture par vente, jamais sur une vente annulée,
 * et un numéro continu sans trou (F2026-0001, F2026-0002...).
 */
final class CreateInvoiceFromSale
{
    public function __construct(
        private readonly SaleRepository $sales,
        private readonly CustomerRepository $customers,
        private readonly InvoiceRepository $invoices,
        private readonly AuditLog $audit,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
    ) {
    }

    public function execute(int $saleId, int $customerId, int $userId): Invoice
    {
        return $this->transaction->run(function () use ($saleId, $customerId, $userId): Invoice {
            $sale = $this->sales->find($saleId) ?? throw new DomainException('Vente introuvable.');
            if ($sale->isVoided()) {
                throw new DomainException('Impossible de facturer une vente annulée.');
            }
            if ($this->invoices->findBySale($saleId) !== null) {
                throw new DomainException('Cette vente a déjà une facture.');
            }
            $customer = $this->customers->find($customerId) ?? throw new DomainException('Client introuvable.');
            if (!$customer->canBeInvoiced()) {
                throw new DomainException('Complétez d’abord l’adresse du client « ' . $customer->name . ' » : elle est obligatoire sur une facture.');
            }

            $now = $this->clock->now();
            $year = (int) $now->format('Y');
            $sequence = $this->invoices->nextSequence($year);

            $invoice = new Invoice(
                id: null,
                number: Invoice::formatNumber($year, $sequence),
                saleId: $saleId,
                customerId: $customer->id,
                customerName: $customer->name,
                customerAddress: $customer->address,
                customerVatNumber: $customer->vatNumber,
                issuedAt: $now,
                issuedBy: $userId,
            );
            $id = $this->invoices->save($invoice, $year, $sequence);

            $this->audit->record($userId, 'invoice.issued', ['invoice' => $invoice->number, 'sale' => $sale->number]);

            return $this->invoices->find($id) ?? throw new \LogicException('Facture introuvable après enregistrement.');
        });
    }
}
