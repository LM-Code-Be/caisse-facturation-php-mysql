<?php

declare(strict_types=1);

namespace App\Domain\User;

interface UserRepository
{
    public function find(int $id): ?User;

    public function findByUsername(string $username): ?User;

    /** @return User[] */
    public function all(): array;

    public function save(User $user): int;

    public function countActiveManagers(): int;
}
