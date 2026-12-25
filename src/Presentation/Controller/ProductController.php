<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;

final class ProductController extends Controller
{
    private const FIELDS = ['name', 'category', 'barcode', 'price', 'vat', 'stock', 'active'];

    public function index(Request $request, array $params, ?User $user): Response
    {
        $q = $request->queryString('q');
        $categoryId = (int) $request->queryString('category') ?: null;

        return $this->render('products/index', [
            'title' => 'Produits & prestations',
            'q' => $q,
            'categoryId' => $categoryId,
            'products' => $this->c->products()->search($q, false, $categoryId),
            'categories' => $this->categoriesById(),
            'threshold' => $this->c->settings()->lowStockThreshold(),
        ]);
    }

    public function create(Request $request, array $params, ?User $user): Response
    {
        return $this->render('products/form', [
            'title' => 'Nouveau produit',
            'product' => null,
            'categories' => $this->c->categories()->all(),
            'preselectedCategory' => (int) $request->queryString('category') ?: null,
        ]);
    }

    public function store(Request $request, array $params, ?User $user): Response
    {
        return $this->save(null, $request, $user, '/products/new');
    }

    public function edit(Request $request, array $params, ?User $user): Response
    {
        $product = $this->c->products()->find((int) $params['id']);

        return $product === null
            ? $this->notFound()
            : $this->render('products/form', [
                'title' => $product->name,
                'product' => $product,
                'categories' => $this->c->categories()->all(),
                'preselectedCategory' => null,
            ]);
    }

    public function update(Request $request, array $params, ?User $user): Response
    {
        $id = (int) $params['id'];

        return $this->save($id, $request, $user, '/products/' . $id);
    }

    /** Réception de marchandise : ajoute des unités au stock. */
    public function restock(Request $request, array $params, ?User $user): Response
    {
        $id = (int) $params['id'];
        try {
            $stock = $this->c->saveProduct()->restock($id, $request->input('quantity'), $user->id);
        } catch (DomainException $e) {
            return $this->back('/products', $e->getMessage());
        }

        return $this->success('/products', 'Stock mis à jour : ' . $stock . ' unité(s) disponible(s).');
    }

    private function save(?int $id, Request $request, User $user, string $formPath): Response
    {
        $input = [];
        foreach (self::FIELDS as $field) {
            $input[$field] = $request->input($field);
        }
        $input['active'] = $request->input('active') === '1' ? '1' : '0';

        try {
            $this->c->saveProduct()->execute($id, $input, $user->id);
        } catch (DomainException $e) {
            return $this->back($formPath, $e->getMessage(), $input);
        }

        return $this->success('/products', '« ' . trim($input['name']) . ' » a été enregistré.');
    }

    /** @return array<int, \App\Domain\Category\Category> */
    private function categoriesById(): array
    {
        $byId = [];
        foreach ($this->c->categories()->all() as $category) {
            $byId[$category->id] = $category;
        }

        return $byId;
    }
}
