<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Shared\DomainException;
use App\Domain\User\User;
use App\Infrastructure\Demo\DemoSeeder;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;
use App\Infrastructure\Security\Session;

/**
 * Assistant d'installation, affiché au premier lancement.
 *
 * Il vérifie l'environnement (version de PHP, extensions, droits d'écriture),
 * crée la base de données et le compte gérant, puis connecte directement
 * l'utilisateur. Il devient inaccessible une fois l'installation terminée.
 */
final class InstallController extends Controller
{
    private const FIELDS = ['company_name', 'display_name', 'username', 'demo'];

    public function show(Request $request, array $params, ?User $user): Response
    {
        return $this->render('install/index', [
            'title' => 'Installation',
            'checks' => $this->checks(),
            'presets' => DemoSeeder::PRESETS,
            'driver' => $this->c->config['database']['driver'],
        ], 'layout/minimal');
    }

    public function install(Request $request, array $params, ?User $user): Response
    {
        $input = [];
        foreach ([...self::FIELDS, 'password', 'password_confirm'] as $field) {
            $input[$field] = $request->input($field);
        }

        try {
            $managerId = $this->c->installer()->install($input);
        } catch (DomainException $e) {
            return $this->back('/install', $e->getMessage(), array_intersect_key($input, array_flip(self::FIELDS)));
        }

        Session::login($managerId);

        return $this->success('/', 'Installation terminée. Bienvenue dans votre caisse !');
    }

    /**
     * Contrôles de l'environnement : chaque ligne indique si l'exigence est remplie.
     *
     * @return array<int, array{label:string, ok:bool, help:string}>
     */
    private function checks(): array
    {
        $storage = APP_ROOT . '/storage';
        $driver = $this->c->config['database']['driver'];

        return [
            ['label' => 'PHP 8.2 ou plus récent (actuel : ' . PHP_VERSION . ')', 'ok' => PHP_VERSION_ID >= 80200, 'help' => 'Mettez PHP à jour.'],
            ['label' => 'Extension PDO ' . ($driver === 'mysql' ? 'MySQL' : 'SQLite'), 'ok' => extension_loaded($driver === 'mysql' ? 'pdo_mysql' : 'pdo_sqlite'), 'help' => 'Activez l’extension dans php.ini.'],
            ['label' => 'Extension mbstring', 'ok' => extension_loaded('mbstring'), 'help' => 'Activez l’extension mbstring dans php.ini.'],
            ['label' => 'Dossier storage/ accessible en écriture', 'ok' => is_writable($storage), 'help' => 'Donnez les droits d’écriture au dossier storage/.'],
        ];
    }
}
