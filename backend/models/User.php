<?php
declare(strict_types=1);

namespace Tour\Models;

use Tour\Core\Database;

final class User
{
    private const PUBLIC_FIELDS = 'id, full_name, email, role, is_active';

    public function __construct(private Database $database) {}

    public function findActiveById(int $id): ?array
    {
        return $this->database->fetchOne(
            'SELECT ' . self::PUBLIC_FIELDS . ' FROM users WHERE id = :id AND is_active = 1',
            ['id' => $id]
        );
    }

    public function findById(int $id, bool $lock = false): ?array
    {
        return $this->database->fetchOne(
            'SELECT ' . self::PUBLIC_FIELDS . ' FROM users WHERE id = :id' . ($lock ? ' FOR UPDATE' : ''),
            ['id' => $id]
        );
    }

    public function findSessionUser(int $id): ?array
    {
        return $this->database->fetchOne(
            'SELECT ' . self::PUBLIC_FIELDS . ', password_hash FROM users WHERE id = :id AND is_active = 1',
            ['id' => $id]
        );
    }

    public function guideDetails(int $id): ?string
    {
        $row = $this->database->fetchOne(
            'SELECT professional_details FROM guide_profiles WHERE user_id = :id', ['id' => $id]
        );
        return $row['professional_details'] ?? null;
    }

    public function findCredentials(string $email): ?array
    {
        return $this->database->fetchOne(
            'SELECT ' . self::PUBLIC_FIELDS . ', password_hash FROM users WHERE email = :email',
            ['email' => $email]
        );
    }

    public function create(string $name, string $email, string $hash, string $role): int
    {
        $this->database->execute(
            'INSERT INTO users (full_name, email, password_hash, role) VALUES (:name, :email, :hash, :role)',
            ['name' => $name, 'email' => $email, 'hash' => $hash, 'role' => $role]
        );
        return (int) $this->database->connection()->lastInsertId();
    }

    public function saveGuideDetails(int $id, string $details): void
    {
        $this->database->execute(
            'INSERT INTO guide_profiles (user_id, professional_details) VALUES (:id, :details)
             ON DUPLICATE KEY UPDATE professional_details = :updated',
            ['id' => $id, 'details' => $details, 'updated' => $details]
        );
    }

    public function hasGuideProfile(int $id): bool
    {
        return $this->database->fetchOne('SELECT id FROM guide_profiles WHERE user_id = :id', ['id' => $id]) !== null;
    }

    public function updateProfile(int $id, string $name, string $email): void
    {
        $this->database->execute(
            'UPDATE users SET full_name = :name, email = :email WHERE id = :id',
            ['id' => $id, 'name' => $name, 'email' => $email]
        );
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->database->execute('UPDATE users SET password_hash = :hash WHERE id = :id', ['id' => $id, 'hash' => $hash]);
    }

    public function setRole(int $id, string $role): void
    {
        $this->database->execute('UPDATE users SET role = :role WHERE id = :id', ['id' => $id, 'role' => $role]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->database->execute('UPDATE users SET is_active = :active WHERE id = :id', ['id' => $id, 'active' => (int) $active]);
    }

    public function lockActiveAdmins(): array
    {
        return $this->database->fetchAll("SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id FOR UPDATE");
    }

    public function list(int $limit, int $offset): array
    {
        return $this->database->fetchAll(
            'SELECT ' . self::PUBLIC_FIELDS . ' FROM users ORDER BY id LIMIT ' . $limit . ' OFFSET ' . $offset
        );
    }

    public static function publicData(array $user): array
    {
        return [
            'id' => (int) $user['id'], 'full_name' => $user['full_name'],
            'email' => $user['email'], 'role' => $user['role'], 'is_active' => (bool) $user['is_active'],
        ];
    }
}
