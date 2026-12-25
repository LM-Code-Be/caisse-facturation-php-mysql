<?php

declare(strict_types=1);

/**
 * Caisse LM : point d'entrée UNIQUE du site, toutes les pages passent par ici.
 * Auteur : LM-Code (https://lm-code.be)
 *
 * Seul le dossier public/ doit être accessible depuis le navigateur :
 * le code, la base de données et le fichier .env restent hors de portée.
 */

use App\Infrastructure\Container;
use App\Infrastructure\Http\Request;
use App\Presentation\Kernel;

$config = require dirname(__DIR__) . '/bootstrap.php';

// Avec le serveur intégré de PHP (php -S), les fichiers statiques existants
// (CSS, JS, images, polices) sont servis directement.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $real = realpath($file);
    if ($real !== false && is_file($real)
        && (str_starts_with($real, realpath(__DIR__ . '/assets') . DIRECTORY_SEPARATOR) || basename($real) === 'favicon.png')) {
        return false;
    }
}

$kernel = new Kernel(new Container($config));
$kernel->handle(Request::fromGlobals())->send();
