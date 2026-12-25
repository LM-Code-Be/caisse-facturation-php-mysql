<?php

declare(strict_types=1);

namespace App\Application\Sale;

use App\Domain\Audit\AuditLog;
use App\Domain\Invoice\InvoiceRepository;
use App\Domain\Product\ProductRepository;
use App\Domain\Sale\SaleRepository;
use App\Domain\Shared\Clock;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\TransactionManager;
use App\Domain\User\UserRepository;

/**
 * Cas d'usage : annuler une vente (réservé au gérant).
 *
 * La vente n'est pas supprimée : elle passe au statut « annulée »,
 * avec l'auteur, la date et le motif. Le stock est remis en rayon.
 */
final class VoidSale
{
    public function __construct(
        private readonly SaleRepository $sales,
        private readonly InvoiceRepository $invoices,
        private readonly ProductRepository $products,
        private readonly UserRepository $users,
        private readonly AuditLog $audit,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
    ) {
    }

    public function execute(int $saleId, int $userId, string $reason): void
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            throw new DomainException('Indiquez un motif d’annulation (5 à 255 caractères).');
        }

        $user = $this->users->find($userId);
        if ($user === null || !$user->isManager()) {
            throw new DomainException('Seul un gérant peut annuler une vente.');
        }

        $this->transaction->run(function () use ($saleId, $userId, $reason): void {
            $sale = $this->sales->find($saleId) ?? throw new DomainException('Vente introuvable.');

            if ($sale->isVoided()) {
                throw new DomainException('Cette vente est déjà annulée.');
            }
            // Une facture émise ne s'efface pas : il faudrait une note de crédit.
            if ($this->invoices->findBySale($saleId) !== null) {
                throw new DomainException('Cette vente a déjà été facturée : elle ne peut plus être annulée (il faut établir une note de crédit).');
            }

            $this->sales->markVoided($saleId, $userId, $reason, $this->clock->now());

            foreach ($sale->lines as $line) {
                $product = $this->products->find($line->productId);
                if ($product !== null && $product->tracksStock()) {
                    $this->products->incrementStock($line->productId, $line->quantity);
                }
            }

            $this->audit->record($userId, 'sale.voided', [
                'sale' => $sale->number,
                'total' => $sale->total->cents,
                'reason' => $reason,
            ]);
        });
    }
}
