<?php

declare(strict_types=1);

namespace App\Infrastructure\Setup;

use App\Domain\Shared\DomainException;
use App\Infrastructure\Container;
use App\Infrastructure\Database\Migrator;
use App\Infrastructure\Demo\DemoSeeder;

/**
 * Installation de l'application, utilisée par l'assistant web (/install)
 * et par le script en ligne de commande (bin/install.php).
 *
 * Étapes : création des tables, du compte gérant, des coordonnées de
 * l'entreprise et, si demandé, des données de démonstration.
 */
final class Installer
{
    public function __construct(private readonly Container $c)
    {
    }

    /** L'application est installée dès qu'un gérant actif existe. */
    public function isInstalled(): bool
    {
        try {
            return $this->c->users()->countActiveManagers() > 0;
        } catch (\Throwable) {
            return false; // base absente, tables manquantes ou connexion impossible
        }
    }

    /** @return string[] les migrations appliquées */
    public function migrate(): array
    {
        return (new Migrator($this->c->pdo(), APP_ROOT . '/database/migrations'))->migrate();
    }

    /**
     * @param array{company_name?:string, display_name?:string, username?:string, password?:string, password_confirm?:string, demo?:string} $input
     * @return int identifiant du compte gérant créé
     */
    public function install(array $input): int
    {
        if ($this->isInstalled()) {
            throw new DomainException('L’application est déjà installée.');
        }
        $company = trim((string) ($input['company_name'] ?? ''));
        if ($company === '' || mb_strlen($company) > 120) {
            throw new DomainException('Indiquez le nom de votre commerce (120 caractères maximum).');
        }
        if (($input['password'] ?? '') !== ($input['password_confirm'] ?? '')) {
            throw new DomainException('Les deux mots de passe ne correspondent pas.');
        }
        $demo = (string) ($input['demo'] ?? '');
        if ($demo !== '' && !array_key_exists($demo, DemoSeeder::PRESETS)) {
            throw new DomainException('Choix des données de démonstration invalide.');
        }

        try {
            $this->migrate();
        } catch (\PDOException $e) {
            error_log('[install] ' . $e->getMessage());
            throw new DomainException('Impossible de préparer la base de données. Vérifiez la configuration du fichier .env.');
        }

        $managerId = $this->c->manageUsers()->create(
            (string) ($input['username'] ?? ''),
            (string) ($input['display_name'] ?? ''),
            (string) ($input['password'] ?? ''),
            'manager',
            null,
        );

        if ($demo !== '') {
            @set_time_limit(300); // la génération de l'historique prend quelques secondes
            (new DemoSeeder($this->c))->run($demo, $managerId);
        }
        // Le nom saisi dans l'assistant prime sur celui des données de démonstration.
        $this->c->settings()->set('company_name', $company);
        $this->c->audit()->record($managerId, 'app.installed', ['demo' => $demo ?: 'none']);

        return $managerId;
    }
}
