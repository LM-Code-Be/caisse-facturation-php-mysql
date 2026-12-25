<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Domain\Shared\Clock;

final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now');
    }
}
