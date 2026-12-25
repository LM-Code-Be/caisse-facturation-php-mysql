<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Audit\AuditLog;
use PDO;

final class PdoAuditLog implements AuditLog
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function record(?int $userId, string $action, array $details = []): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO audit_log (created_at, user_id, action, details) VALUES (:at, :user, :action, :details)');
        $stmt->execute([
            'at' => date('Y-m-d H:i:s'),
            'user' => $userId,
            'action' => $action,
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    public function latest(int $limit = 200): array
    {
        $stmt = $this->pdo->query(
            'SELECT a.id, a.created_at, u.display_name AS user, a.action, a.details
             FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT ' . max(1, $limit)
        );

        return $stmt->fetchAll();
    }
}
