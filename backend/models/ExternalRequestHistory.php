<?php
declare(strict_types=1);
namespace Tour\Models;

use Tour\Core\Database;

final class ExternalRequestHistory
{
    public function __construct(private Database $db) {}

    public function record(int $user, string $service, string $mode, array $reservation): void
    {
        $this->db->execute(
            'INSERT INTO external_request_history (user_id, service, mode, reference_id, status_snapshot)
             VALUES (:user, :service, :mode, :reference, :status)
             ON DUPLICATE KEY UPDATE status_snapshot = :updated',
            ['user'=>$user, 'service'=>$service, 'mode'=>$mode, 'reference'=>$reservation['id'],
             'status'=>$reservation['status'], 'updated'=>$reservation['status']]
        );
    }

    public function find(int $user, string $service, string $mode, string $reference): ?array
    {
        return $this->db->fetchOne(
            'SELECT reference_id, status_snapshot, service, mode FROM external_request_history
             WHERE user_id = :user AND service = :service AND mode = :mode AND reference_id = :reference',
            ['user'=>$user, 'service'=>$service, 'mode'=>$mode, 'reference'=>$reference]
        );
    }

    public function list(int $user, int $limit, int $offset): array
    {
        return $this->db->fetchAll(
            'SELECT id, service, mode, reference_id, status_snapshot, created_at, updated_at
             FROM external_request_history WHERE user_id = :user ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            ['user'=>$user]
        );
    }
}
