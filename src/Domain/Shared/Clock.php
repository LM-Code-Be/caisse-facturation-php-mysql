<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Donne l'heure actuelle. Passer par une interface permet, dans les tests,
 * de figer l'heure (par exemple pour tester le changement d'année).
 */
interface Clock
{
    public function now(): \DateTimeImmutable;
}
