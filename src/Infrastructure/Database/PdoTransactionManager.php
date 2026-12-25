<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Domain\Shared\TransactionManager;
use PDO;

/**
 * Transaction SQL : tout est validé (commit) ou tout est annulé (rollback).
 * Si une transaction est déjà ouverte, on la réutilise simplement.
 */
final class PdoTransactionManager implements TransactionManager
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function run(callable $operation): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $operation();
        }

        $this->pdo->beginTransaction();
        try {
            $result = $operation();
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
