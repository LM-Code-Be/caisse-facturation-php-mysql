<?php

declare(strict_types=1);

/**
 * Installation en ligne de commande (alternative à l'assistant web /install).
 *
 *   php bin/install.php
 *
 * Options, pour une installation automatique :
 *   --company="Mon commerce" --username=gerant --name="Marie Dupont" --password=MotDePasse2026
 *   --demo=shop|salon   ajoute des données de démonstration
 */

use App\Domain\Shared\DomainException;
use App\Infrastructure\Container;

if (PHP_SAPI !== 'cli') {
    exit("Ce script se lance en ligne de commande.\n");
}

$config = require dirname(__DIR__) . '/bootstrap.php';
$container = new Container($config);
$installer = $container->installer();

echo "== Installation de {$config['app']['name']} ==\n";
echo 'Base de données : ' . $config['database']['driver'] . "\n\n";

if ($installer->isInstalled()) {
    $applied = $installer->migrate();
    echo $applied === [] ? "Déjà installé : tables à jour.\n" : 'Migrations appliquées : ' . implode(', ', $applied) . "\n";
    exit(0);
}

$options = getopt('', ['company:', 'username:', 'name:', 'password:', 'demo:']);
$ask = static function (string $question): string {
    echo $question;

    return trim((string) fgets(STDIN));
};

$password = $options['password'] ?? $ask('Mot de passe du gérant (10 caractères min., lettre + chiffre) : ');
$input = [
    'company_name' => $options['company'] ?? $ask('Nom du commerce : '),
    'display_name' => $options['name'] ?? $ask('Nom du gérant (ex. : Marie Dupont) : '),
    'username' => $options['username'] ?? $ask('Identifiant de connexion (ex. : gerant) : '),
    'password' => $password,
    'password_confirm' => $password,
    'demo' => $options['demo'] ?? '',
];

try {
    $installer->install($input);
} catch (DomainException $e) {
    fwrite(STDERR, 'Erreur : ' . $e->getMessage() . "\n");
    exit(1);
}

echo "\nInstallation terminée ! Compte gérant « {$input['username']} » créé.\n";
if ($input['demo'] !== '') {
    echo "Données de démonstration ajoutées (compte caissier : caissier / Caissier2026!).\n";
}
echo "Lancez l'application avec : php -S localhost:8000 -t public\n";
