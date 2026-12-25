<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use PDO;

/**
 * Crée la connexion PDO à partir de la configuration.
 * Deux moteurs sont supportés : SQLite (par défaut, zéro installation) et MySQL.
 */
final class Connection
{
    /** @param array{driver:string, sqlite_path?:string, host?:string, port?:int, name?:string, user?:string, password?:string} $config */
    public static function create(array $config): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // toute erreur SQL lève une exception
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,               // vraies requêtes préparées
        ];

        if ($config['driver'] === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $config['host'] ?? '127.0.0.1',
                $config['port'] ?? 3306,
                $config['name'] ?? 'caisse',
            );
            // FOUND_ROWS : rowCount() compte les lignes trouvées, même si leur valeur ne change pas
            // (sinon MySQL renvoie 0 et la vente d'un produit sans suivi de stock échouerait).
            // PHP 8.4+ : Pdo\Mysql::ATTR_FOUND_ROWS (l'ancienne constante est dépréciée depuis 8.5).
            $options[class_exists(\Pdo\Mysql::class) ? \Pdo\Mysql::ATTR_FOUND_ROWS : PDO::MYSQL_ATTR_FOUND_ROWS] = true;
            $pdo = new PDO($dsn, $config['user'] ?? 'root', $config['password'] ?? '', $options);
            $pdo->exec("SET sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE'"); // refuse les données invalides au lieu de les tronquer

            return $pdo;
        }

        $path = $config['sqlite_path'] ?? 'storage/database/caisse.sqlite';
        $directory = dirname($path);
        if ($path !== ':memory:' && !is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $path, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');   // SQLite n'active pas les clés étrangères par défaut
        $pdo->exec('PRAGMA busy_timeout = 5000'); // attend jusqu'à 5 s si la base est occupée
        $pdo->exec('PRAGMA journal_mode = WAL');  // meilleures performances en lecture/écriture simultanées

        return $pdo;
    }
}
