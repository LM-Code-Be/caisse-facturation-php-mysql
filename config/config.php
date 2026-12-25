<?php

declare(strict_types=1);

/**
 * Configuration de l'application.
 *
 * Les valeurs proviennent du fichier .env (jamais publié sur GitHub).
 * Sans fichier .env, l'application fonctionne avec SQLite : aucune base à créer.
 */

$env = static function (string $key, string $default = ''): string {
    $value = $_ENV[$key] ?? getenv($key);

    return $value === false || $value === null ? $default : (string) $value;
};

return [
    'app' => [
        'env' => $env('APP_ENV', 'production'),        // "production" ou "development"
        'name' => $env('APP_NAME', 'Caisse LM'),
        'version' => '1.0.0',
        'author' => 'LM-Code',
        'website' => 'https://lm-code.be',
        'timezone' => $env('APP_TIMEZONE', 'Europe/Brussels'),
        'https' => $env('APP_HTTPS', 'false') === 'true', // true si le site est servi en HTTPS
    ],
    'database' => [
        'driver' => $env('DB_DRIVER', 'sqlite'),       // "sqlite" ou "mysql"
        'sqlite_path' => $env('DB_SQLITE_PATH', dirname(__DIR__) . '/storage/database/caisse.sqlite'),
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', '3306'),
        'name' => $env('DB_NAME', 'caisse'),
        'user' => $env('DB_USER', 'root'),
        'password' => $env('DB_PASSWORD', ''),
    ],
];
