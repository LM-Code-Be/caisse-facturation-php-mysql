<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\User\Role;

/**
 * Routeur minimaliste : associe « méthode + chemin » à une action de contrôleur.
 * Chaque route déclare qui peut y accéder : tout le monde, un utilisateur
 * connecté, ou uniquement un gérant.
 */
final class Router
{
    public const PUBLIC = 'public';
    public const AUTH = 'auth';

    /** @var array<int, array{method:string, regex:string, handler:callable, access:string|Role}> */
    private array $routes = [];

    public function get(string $pattern, callable $handler, string|Role $access = self::AUTH): void
    {
        $this->add('GET', $pattern, $handler, $access);
    }

    public function post(string $pattern, callable $handler, string|Role $access = self::AUTH): void
    {
        $this->add('POST', $pattern, $handler, $access);
    }

    /**
     * Trouve la route correspondante.
     * @return array{handler: callable, params: array<string, string>, access: string|Role}|null
     *         ou ['methodNotAllowed' => true] si le chemin existe avec une autre méthode
     */
    public function match(string $method, string $path): ?array
    {
        $method = $method === 'HEAD' ? 'GET' : $method; // HEAD = GET sans le contenu
        $pathExists = false;
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                $pathExists = true;
                if ($route['method'] === $method) {
                    $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                    return ['handler' => $route['handler'], 'params' => $params, 'access' => $route['access']];
                }
            }
        }

        return $pathExists ? ['methodNotAllowed' => true] : null;
    }

    private function add(string $method, string $pattern, callable $handler, string|Role $access): void
    {
        // "/products/{id}" devient une expression régulière qui n'accepte que des chiffres.
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $pattern) . '$#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler, 'access' => $access];
    }
}
