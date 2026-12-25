<?php

declare(strict_types=1);

/**
 * Ajoute des données de démonstration à une installation existante et vide
 * (catégories, produits, clients, un caissier et trois mois de ventes).
 *
 *   php bin/demo-data.php            profil « boutique »
 *   php bin/demo-data.php salon      profil « salon de coiffure »
 *
 * À NE PAS lancer sur une base de production.
 */

use App\Domain\Shared\DomainException;
use App\Infrastructure\Container;
use App\Infrastructure\Demo\DemoSeeder;

if (PHP_SAPI !== 'cli') {
    exit("Ce script se lance en ligne de commande.\n");
}

$config = require dirname(__DIR__) . '/bootstrap.php';
$c = new Container($config);

$manager = null;
foreach ($c->users()->all() as $user) {
    if ($user->isManager()) {
        $manager = $user;
        break;
    }
}
if ($manager === null) {
    exit("Installez d'abord l'application : php bin/install.php\n");
}

$preset = $argv[1] ?? 'shop';
try {
    $result = (new DemoSeeder($c))->run($preset, $manager->id);
} catch (DomainException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

echo "Données de démonstration ajoutées (" . DemoSeeder::PRESETS[$preset] . ") :\n";
echo "- {$result['products']} produits, {$result['customers']} clients, {$result['sales']} ventes\n";
echo '- compte caissier : identifiant « ' . DemoSeeder::CASHIER_USERNAME . ' », mot de passe « ' . DemoSeeder::CASHIER_PASSWORD . " »\n";
