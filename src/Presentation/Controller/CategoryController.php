<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;

/**
 * Gestion des catégories (couleur et icône des boutons de la caisse).
 * La liste et le formulaire d'ajout sont sur la même page.
 */
final class CategoryController extends Controller
{
    private const FIELDS = ['name', 'color', 'icon', 'position', 'active'];

    public function index(Request $request, array $params, ?User $user): Response
    {
        $categories = $this->c->categories()->all();
        $counts = [];
        foreach ($categories as $category) {
            $counts[$category->id] = $this->c->categories()->countProducts($category->id);
        }

        return $this->render('categories/index', [
            'title' => 'Catégories',
            'categories' => $categories,
            'counts' => $counts,
            'editing' => null,
        ]);
    }

    public function edit(Request $request, array $params, ?User $user): Response
    {
        $category = $this->c->categories()->find((int) $params['id']);
        if ($category === null) {
            return $this->notFound();
        }

        return $this->render('categories/form', ['title' => 'Modifier « ' . $category->name . ' »', 'editing' => $category]);
    }

    public function store(Request $request, array $params, ?User $user): Response
    {
        return $this->save(null, $request, $user, '/categories');
    }

    public function update(Request $request, array $params, ?User $user): Response
    {
        $id = (int) $params['id'];

        return $this->save($id, $request, $user, '/categories/' . $id);
    }

    public function delete(Request $request, array $params, ?User $user): Response
    {
        try {
            $this->c->manageCategories()->delete((int) $params['id'], $user->id);
        } catch (DomainException $e) {
            return $this->back('/categories', $e->getMessage());
        }

        return $this->success('/categories', 'Catégorie supprimée.');
    }

    private function save(?int $id, Request $request, User $user, string $formPath): Response
    {
        $input = [];
        foreach (self::FIELDS as $field) {
            $input[$field] = $request->input($field);
        }
        $input['active'] = $request->input('active') === '1' ? '1' : '0';

        try {
            $this->c->manageCategories()->save($id, $input, $user->id);
        } catch (DomainException $e) {
            return $this->back($formPath, $e->getMessage(), $input);
        }

        return $this->success('/categories', 'Catégorie « ' . trim($input['name']) . ' » enregistrée.');
    }
}
