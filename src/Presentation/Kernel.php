<?php

declare(strict_types=1);

namespace App\Presentation;

use App\Domain\User\Role;
use App\Domain\User\User;
use App\Infrastructure\Container;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;
use App\Infrastructure\Http\Router;
use App\Infrastructure\Security\Csrf;
use App\Infrastructure\Security\SecurityHeaders;
use App\Infrastructure\Security\Session;
use App\Presentation\View\View;

/**
 * Le noyau traite chaque requête dans cet ordre :
 *   1. démarrer la session sécurisée ;
 *   2. vérifier le jeton CSRF de tout envoi de formulaire (POST) ;
 *   3. rediriger vers l'assistant d'installation si l'application n'est pas installée ;
 *   4. trouver la route et contrôler les droits (connecté ? gérant ?) ;
 *   5. appeler le contrôleur, puis ajouter les en-têtes de sécurité.
 */
final class Kernel
{
    /** Pages accessibles avant l'installation. */
    private const SETUP_PATHS = ['/install'];

    private readonly View $view;
    private readonly Router $router;

    public function __construct(private readonly Container $container)
    {
        $this->view = new View(APP_ROOT . '/templates', [
            'appName' => $container->config['app']['name'],
            'appVersion' => $container->config['app']['version'],
        ]);
        $this->router = Routes::build($container, $this->view);
    }

    public function handle(Request $request): Response
    {
        $https = (bool) $this->container->config['app']['https'];
        Session::start($https);

        try {
            $response = $this->dispatch($request);
        } catch (\Throwable $e) {
            // Erreur inattendue : elle est journalisée, mais aucun détail technique n'est affiché.
            error_log(sprintf('[%s] %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
            $response = $this->error(500, 'Une erreur inattendue est survenue. Elle a été enregistrée dans le journal.');
        }

        return new Response($response->body, $response->status, $response->headers + SecurityHeaders::all($https));
    }

    private function dispatch(Request $request): Response
    {
        if ($request->method === 'POST' && !Csrf::isValid($request)) {
            return $this->error(419, 'Le formulaire a expiré ou n’est pas valide. Rechargez la page et réessayez.');
        }

        // Tant qu'aucun gérant n'existe, seul l'assistant d'installation est accessible.
        $installed = $this->container->installer()->isInstalled();
        $isSetupPage = in_array($request->path, self::SETUP_PATHS, true);
        if (!$installed && !$isSetupPage) {
            return Response::redirect('/install');
        }
        if ($installed && $isSetupPage) {
            return Response::redirect('/login');
        }

        $route = $this->router->match($request->method, $request->path);
        if ($route === null) {
            return $this->error(404, 'Cette page n’existe pas.');
        }
        if (isset($route['methodNotAllowed'])) {
            return $this->error(405, 'Méthode non autorisée.');
        }

        $user = $installed ? $this->currentUser() : null;
        $this->view->share('currentUser', $user);
        $this->view->share('currentPath', $request->path);
        if ($installed) {
            $this->view->share('company', $this->container->settings()->all());
        }

        if ($route['access'] !== Router::PUBLIC) {
            if ($user === null) {
                return $this->isAjax($request)
                    ? Response::json(['error' => 'Session expirée, reconnectez-vous.'], 401)
                    : Response::redirect('/login');
            }
            if ($route['access'] instanceof Role && $user->role !== $route['access'] && !$user->isManager()) {
                return $this->error(403, 'Cette page est réservée au gérant.');
            }
        }

        return ($route['handler'])($request, $route['params'], $user);
    }

    private function currentUser(): ?User
    {
        $id = Session::userId();
        if ($id === null) {
            return null;
        }
        $user = $this->container->users()->find($id);

        // Un compte désactivé pendant qu'il est connecté est déconnecté immédiatement.
        if ($user === null || !$user->active) {
            Session::destroy();

            return null;
        }

        return $user;
    }

    private function isAjax(Request $request): bool
    {
        return str_contains($request->header('Accept'), 'application/json');
    }

    private function error(int $status, string $message): Response
    {
        $titles = [403 => 'Accès refusé', 404 => 'Page introuvable', 405 => 'Non autorisé', 419 => 'Formulaire expiré', 500 => 'Erreur'];

        return Response::html($this->view->render('errors/error', [
            'title' => $titles[$status] ?? 'Erreur',
            'status' => $status,
            'message' => $message,
        ], 'layout/minimal'), $status);
    }
}
