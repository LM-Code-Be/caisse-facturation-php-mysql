<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;

final class CustomerController extends Controller
{
    private const FIELDS = ['name', 'phone', 'email', 'address', 'vat', 'notes'];

    public function index(Request $request, array $params, ?User $user): Response
    {
        $q = $request->queryString('q');

        return $this->render('customers/index', [
            'title' => 'Clients',
            'q' => $q,
            'customers' => $this->c->customers()->search($q),
        ]);
    }

    /** Fiche client : coordonnées, notes, statistiques et historique d'achats. */
    public function show(Request $request, array $params, ?User $user): Response
    {
        $customer = $this->c->customers()->find((int) $params['id']);
        if ($customer === null) {
            return $this->notFound();
        }

        return $this->render('customers/show', [
            'title' => $customer->name,
            'customer' => $customer,
            'stats' => $this->c->customers()->stats($customer->id),
            'sales' => $this->c->sales()->forCustomer($customer->id, 30),
        ]);
    }

    public function create(Request $request, array $params, ?User $user): Response
    {
        return $this->render('customers/form', [
            'title' => 'Nouveau client',
            'customer' => null,
            'returnTo' => $this->safeReturn($request->queryString('return')),
        ]);
    }

    public function store(Request $request, array $params, ?User $user): Response
    {
        return $this->save(null, $request, $user, '/customers/new');
    }

    public function edit(Request $request, array $params, ?User $user): Response
    {
        $customer = $this->c->customers()->find((int) $params['id']);

        return $customer === null
            ? $this->notFound()
            : $this->render('customers/form', [
                'title' => 'Modifier ' . $customer->name,
                'customer' => $customer,
                'returnTo' => $this->safeReturn($request->queryString('return')),
            ]);
    }

    public function update(Request $request, array $params, ?User $user): Response
    {
        $id = (int) $params['id'];

        return $this->save($id, $request, $user, '/customers/' . $id . '/edit');
    }

    private function save(?int $id, Request $request, User $user, string $formPath): Response
    {
        $input = [];
        foreach (self::FIELDS as $field) {
            $input[$field] = $request->input($field);
        }
        $returnTo = $this->safeReturn($request->input('return'));

        try {
            $savedId = $this->c->saveCustomer()->execute($id, $input, $user->id);
        } catch (DomainException $e) {
            return $this->back($formPath . ($returnTo ? '?return=' . rawurlencode($returnTo) : ''), $e->getMessage(), $input);
        }

        return $this->success($returnTo ?: '/customers/' . $savedId, 'Client « ' . trim($input['name']) . ' » enregistré.');
    }

    /** N'accepte qu'un retour vers la page de facturation d'une vente (pas de redirection ouverte). */
    private function safeReturn(string $path): string
    {
        return preg_match('#^/sales/\d+/invoice$#', $path) ? $path : '';
    }
}
