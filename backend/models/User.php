<?php
declare(strict_types=1);

namespace Tour\Models;

use Tour\Core\Database;

final class User
{
    public function __construct(private Database $database) {}

    public function findActiveById(int $id): ?array
    {
        return $this->database->fetchOne(
            'SELECT id, full_name, email, role, is_active FROM users WHERE id = :id AND is_active = 1',
            ['id' => $id]
        );
    }
}
