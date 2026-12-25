<?php

declare(strict_types=1);

/**
 * Point de démarrage commun au site web, aux scripts (bin/) et aux tests.
 * Rôles : charger les classes, lire le .env, régler l'heure et les erreurs.
 */

define('APP_ROOT', __DIR__);

// 1. Chargement automatique des classes (PSR-4) : App\Domain\Sale\Sale => src/Domain/Sale/Sale.php
//    Si Composer est utilisé, son autoloader est pris en priorité.
if (is_file(APP_ROOT . '/vendor/autoload.php')) {
    require APP_ROOT . '/vendor/autoload.php';
} else {
    spl_autoload_register(static function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            $file = APP_ROOT . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
}
require APP_ROOT . '/src/Presentation/View/helpers.php';

// 2. Lecture du fichier .env (format simple : CLE=valeur, # pour les commentaires).
$envFile = APP_ROOT . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if (!array_key_exists($key, $_ENV) && getenv($key) === false) {
            $_ENV[$key] = $value;
        }
    }
}

$config = require APP_ROOT . '/config/config.php';

// 3. Sous-dossier dans lequel le site est servi (ex. : http://localhost/caisse-facturation).
//    APP_BASE_PATH dans le .env impose la valeur ; sinon elle est déduite automatiquement.
//    Elle est vide avec « php -S » ou un VirtualHost dédié.
if (!defined('BASE_PATH')) {
    $base = $_ENV['APP_BASE_PATH'] ?? getenv('APP_BASE_PATH');
    if ($base === false || $base === null) {
        $base = '';
        if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'cli-server') {
            $base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
            $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            // Projet copié tel quel dans le dossier www : le .htaccess racine redirige vers public/
            // sans que « /public » apparaisse dans l'adresse. Le sous-dossier est alors le parent.
            if (str_ends_with($base, '/public') && $uri !== $base && !str_starts_with($uri, $base . '/')) {
                $base = substr($base, 0, -strlen('/public'));
            }
        }
    }
    define('BASE_PATH', rtrim((string) $base, '/'));
}

// 4. Fuseau horaire et affichage des erreurs.
date_default_timezone_set($config['app']['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', $config['app']['env'] === 'development' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php-errors.log');

return $config;
