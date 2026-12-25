<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Exécute un traitement « tout ou rien ».
 * Si une erreur survient au milieu d'une vente, rien n'est enregistré :
 * ni la vente, ni la baisse du stock. Pas de demi-vente possible.
 */
interface TransactionManager
{
    /**
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    public function run(callable $operation): mixed;
}
