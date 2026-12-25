<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;

final class InvoiceController extends Controller
{
    public function index(Request $request, array $params, ?User $user): Response
    {
        return $this->render('invoices/index', ['title' => 'Factures', 'invoices' => $this->c->invoices()->latest(200)]);
    }

    /** Formulaire : choix du client à facturer (le client de la vente est présélectionné). */
    public function create(Request $request, array $params, ?User $user): Response
    {
        $sale = $this->c->sales()->find((int) $params['id']);
        if ($sale === null) {
            return $this->notFound();
        }
        $existing = $this->c->invoices()->findBySale($sale->id);
        if ($existing !== null) {
            return Response::redirect('/invoices/' . $existing->id);
        }

        return $this->render('invoices/create', [
            'title' => 'Facturer ' . $sale->number,
            'sale' => $sale,
            'customers' => $this->c->customers()->search(''),
        ]);
    }

    public function store(Request $request, array $params, ?User $user): Response
    {
        $saleId = (int) $params['id'];
        try {
            $invoice = $this->c->createInvoice()->execute($saleId, (int) $request->input('customer_id'), $user->id);
        } catch (DomainException $e) {
            return $this->back('/sales/' . $saleId . '/invoice', $e->getMessage());
        }

        return $this->success('/sales/' . $saleId, 'Facture ' . $invoice->number . ' créée.');
    }

    /** Facture A4, prête à imprimer ou à enregistrer en PDF depuis le navigateur. */
    public function show(Request $request, array $params, ?User $user): Response
    {
        $invoice = $this->c->invoices()->find((int) $params['id']);
        if ($invoice === null) {
            return $this->notFound();
        }

        return $this->render('invoices/show', [
            'title' => 'Facture ' . $invoice->number,
            'invoice' => $invoice,
            'sale' => $this->c->sales()->find($invoice->saleId),
        ], 'layout/print');
    }
}
