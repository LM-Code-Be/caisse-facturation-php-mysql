<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Sale\PaymentMethod;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\Money;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;

/**
 * L'écran de caisse. La page est affichée en HTML, puis le JavaScript
 * (public/assets/js/pos.js) gère le panier et envoie la vente en JSON.
 */
final class PosController extends Controller
{
    public function index(Request $request, array $params, ?User $user): Response
    {
        return $this->render('pos/index', [
            'title' => 'Caisse',
            'bodyClass' => 'pos-page',
            'categories' => $this->c->categories()->all(true),
            'methods' => PaymentMethod::cases(),
        ]);
    }

    /** Produits actifs pour la caisse (JSON). */
    public function products(Request $request, array $params, ?User $user): Response
    {
        $categories = [];
        foreach ($this->c->categories()->all() as $category) {
            $categories[$category->id] = $category;
        }

        $products = array_filter(
            $this->c->products()->search($request->queryString('q'), true),
            // Les produits d'une catégorie désactivée ne sont plus proposés en caisse.
            fn ($p) => $p->categoryId === null || ($categories[$p->categoryId]->active ?? false),
        );

        return Response::json(['products' => array_values(array_map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'barcode' => $p->barcode,
            'price' => $p->price->cents,
            'priceLabel' => $p->price->format(),
            'vat' => $p->vatRate->value,
            'stock' => $p->stock,
            'categoryId' => $p->categoryId,
            'color' => $categories[$p->categoryId ?? 0]->color ?? 'slate',
            'icon' => $categories[$p->categoryId ?? 0]->icon ?? 'tag',
        ], $products))]);
    }

    /** Recherche de clients pour les rattacher à la vente (JSON). */
    public function customers(Request $request, array $params, ?User $user): Response
    {
        $query = trim($request->queryString('q'));
        $customers = mb_strlen($query) < 2 ? [] : $this->c->customers()->search($query, 8);

        return Response::json(['customers' => array_map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'detail' => $c->phone ?? $c->email ?? $c->vatNumber ?? '',
        ], $customers)]);
    }

    /**
     * Encaisse le panier. Le navigateur envoie UNIQUEMENT des identifiants, des
     * quantités et un pourcentage de remise : les prix sont relus en base.
     */
    public function checkout(Request $request, array $params, ?User $user): Response
    {
        $data = $request->json();

        try {
            $items = [];
            foreach (is_array($data['items'] ?? null) ? $data['items'] : [] as $item) {
                if (!is_array($item) || !is_int($item['productId'] ?? null) || !is_int($item['quantity'] ?? null)) {
                    throw new DomainException('Panier invalide.');
                }
                $items[] = ['productId' => $item['productId'], 'quantity' => $item['quantity']];
            }

            $method = PaymentMethod::tryFrom((string) ($data['paymentMethod'] ?? ''))
                ?? throw new DomainException('Moyen de paiement invalide.');
            $tendered = $method === PaymentMethod::Cash
                ? Money::fromInput((string) ($data['amountTendered'] ?? ''))
                : null;

            $discount = $data['discountPercent'] ?? 0;
            $customerId = $data['customerId'] ?? null;
            if (!is_int($discount) || ($customerId !== null && !is_int($customerId))) {
                throw new DomainException('Données de vente invalides.');
            }

            $sale = $this->c->checkoutSale()->execute($items, $method, $tendered, $user->id, $discount, $customerId);
        } catch (DomainException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }

        return Response::json([
            'saleId' => $sale->id,
            'number' => $sale->number,
            'total' => $sale->total->format(),
            'change' => $sale->change->format(),
            'paymentMethod' => $sale->paymentMethod->value,
            'ticketUrl' => '/sales/' . $sale->id . '/ticket',
            'invoiceUrl' => '/sales/' . $sale->id . '/invoice',
        ]);
    }
}
