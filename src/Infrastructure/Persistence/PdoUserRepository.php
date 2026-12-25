<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\User\Role;
use App\Domain\User\User;
use App\Domain\User\UserRepository;
use PDO;

final class PdoUserRepository implements UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function find(int $id): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function findByUsername(string $username): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE username = :u');
        $stmt->execute(['u' => $username]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function all(): array
    {
        return array_map(fn (array $row) => $this->hydrate($row), $this->pdo->query('SELECT * FROM users ORDER BY display_name')->fetchAll());
    }

    public function save(User $user): int
    {
        $params = [
            'username' => $user->username,
            'name' => $user->displayName,
            'hash' => $user->passwordHash,
            'role' => $user->role->value,
            'active' => $user->active ? 1 : 0,
        ];
        if ($user->id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO users (username, display_name, password_hash, role, active, created_at)
                 VALUES (:username, :name, :hash, :role, :active, :now)'
            );
            $stmt->execute($params + ['now' => date('Y-m-d H:i:s')]);

            return (int) $this->pdo->lastInsertId();
        }
        $stmt = $this->pdo->prepare(
            'UPDATE users SET username = :username, display_name = :name, password_hash = :hash, role = :role, active = :active WHERE id = :id'
        );
        $stmt->execute($params + ['id' => $user->id]);

        return $user->id;
    }

    public function countActiveManagers(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'manager' AND active = 1")->fetchColumn();
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): User
    {
        return new User(
            (int) $row['id'],
            $row['username'],
            $row['display_name'],
            $row['password_hash'],
            Role::from($row['role']),
            (bool) $row['active'],
        );
    }
}
