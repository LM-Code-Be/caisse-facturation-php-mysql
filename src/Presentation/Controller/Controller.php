<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Infrastructure\Container;
use App\Infrastructure\Http\Response;
use App\Infrastructure\Security\Session;
use App\Presentation\View\View;

/**
 * Classe de base des contrôleurs.
 * Un contrôleur fait trois choses : lire la requête, appeler un cas d'usage,
 * renvoyer une réponse. AUCUNE règle métier ici : elles sont dans src/Domain et src/Application.
 */
abstract class Controller
{
    public function __construct(protected readonly Container $c, protected readonly View $view)
    {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $template, array $data = [], string $layout = 'layout/app'): Response
    {
        $data += ['flashes' => Session::takeFlashes(), 'old' => Session::takeOldInput()];

        return Response::html($this->view->render($template, $data, $layout));
    }

    protected function back(string $path, string $error, array $input = []): Response
    {
        Session::flash('error', $error);
        if ($input !== []) {
            unset($input['_csrf']);
            Session::rememberInput($input);
        }

        return Response::redirect($path);
    }

    protected function success(string $path, string $message): Response
    {
        Session::flash('success', $message);

        return Response::redirect($path);
    }

    protected function notFound(): Response
    {
        return Response::html($this->view->render('errors/error', [
            'title' => 'Introuvable', 'status' => 404, 'message' => 'Cet élément n’existe pas.',
        ], 'layout/minimal'), 404);
    }
}
