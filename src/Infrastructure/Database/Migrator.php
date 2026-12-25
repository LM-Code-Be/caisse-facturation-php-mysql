<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use PDO;

/**
 * Applique les fichiers SQL de database/migrations/<moteur>/ dans l'ordre.
 * Chaque fichier n'est exécuté qu'une fois (on garde la liste dans la table "migrations").
 *
 * Dans les fichiers, les instructions sont séparées par la ligne « -- @@ »
 * (indispensable pour les triggers, qui contiennent eux-mêmes des « ; »).
 */
final class Migrator
{
    public function __construct(private readonly PDO $pdo, private readonly string $migrationsDir)
    {
    }

    /** @return string[] la liste des migrations appliquées pendant cet appel */
    public function migrate(): array
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(190) PRIMARY KEY, applied_at VARCHAR(19) NOT NULL)');

        $done = $this->pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $files = glob($this->migrationsDir . '/' . $driver . '/*.sql') ?: [];
        sort($files);

        $applied = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $done, true)) {
                continue;
            }
            foreach (preg_split('/^\s*-- @@\s*$/m', (string) file_get_contents($file)) as $statement) {
                if (trim(preg_replace('/^\s*--.*$/m', '', $statement)) !== '') {
                    $this->pdo->exec($statement);
                }
            }
            $insert = $this->pdo->prepare('INSERT INTO migrations (name, applied_at) VALUES (?, ?)');
            $insert->execute([$name, date('Y-m-d H:i:s')]);
            $applied[] = $name;
        }

        return $applied;
    }
}
