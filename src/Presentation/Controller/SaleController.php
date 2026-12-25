<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;

final class SaleController extends Controller
{
    /** Ventes d'une journée, avec navigation jour précédent / suivant. */
    public function index(Request $request, array $params, ?User $user): Response
    {
        $day = $this->parseDay($request->queryString('date'));
        $sales = $this->c->sales()->between($day->setTime(0, 0), $day->setTime(23, 59, 59));

        return $this->render('sales/index', [
            'title' => 'Ventes',
            'day' => $day,
            'today' => $this->c->clock()->now()->setTime(0, 0),
            'sales' => $sales,
            'report' => $this->c->closingReport()->execute($day),
        ]);
    }

    public function show(Request $request, array $params, ?User $user): Response
    {
        $sale = $this->c->sales()->find((int) $params['id']);
        if ($sale === null) {
            return $this->notFound();
        }

        return $this->render('sales/show', [
            'title' => 'Vente ' . $sale->number,
            'sale' => $sale,
            'invoice' => $this->c->invoices()->findBySale($sale->id),
            'voidedBy' => $sale->voidedBy ? $this->c->users()->find($sale->voidedBy) : null,
        ]);
    }

    /** Ticket au format imprimante thermique 80 mm. */
    public function ticket(Request $request, array $params, ?User $user): Response
    {
        $sale = $this->c->sales()->find((int) $params['id']);
        if ($sale === null) {
            return $this->notFound();
        }

        return $this->render('sales/ticket', [
            'title' => 'Ticket ' . $sale->number,
            'sale' => $sale,
        ], 'layout/print');
    }

    public function void(Request $request, array $params, ?User $user): Response
    {
        $id = (int) $params['id'];
        try {
            $this->c->voidSale()->execute($id, $user->id, $request->input('reason'));
        } catch (DomainException $e) {
            return $this->back('/sales/' . $id, $e->getMessage());
        }

        return $this->success('/sales/' . $id, 'La vente a été annulée et le stock remis à jour.');
    }

    private function parseDay(string $input): \DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $input);

        return $day !== false ? $day : $this->c->clock()->now()->setTime(0, 0);
    }
}
