<?php

declare(strict_types=1);

namespace App\Infrastructure\Demo;

use App\Domain\Shared\Clock;

/**
 * Horloge réglable, utilisée pour générer un historique de ventes
 * réparti sur plusieurs semaines.
 */
final class DemoClock implements Clock
{
    public function __construct(private \DateTimeImmutable $now)
    {
    }

    public function set(\DateTimeImmutable $now): void
    {
        $this->now = $now;
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
