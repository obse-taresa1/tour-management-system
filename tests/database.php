<?php
declare(strict_types=1);

use Tour\Core\Database;
use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Core\Session;
use Tour\Middleware\AuthMiddleware;
use Tour\Models\User;

$config = require __DIR__ . '/../backend/bootstrap.php';
$db = new Database($config['database']);
$pdo = $db->connection();

// Temporary tables exist only on this connection and do not change the project schema.
$pdo->exec('CREATE TEMPORARY TABLE foundation_probe (id INT PRIMARY KEY, value VARCHAR(80) NOT NULL) ENGINE=InnoDB');
try {
    $db->transaction(static function (Database $db): void {
        $db->execute('INSERT INTO foundation_probe (id, value) VALUES (:id, :value)', ['id' => 1, 'value' => "x' OR 1=1 --"]);
        throw new RuntimeException('rollback-test');
    });
    throw new LogicException('Expected rollback.');
} catch (RuntimeException $error) {
    if ($error->getMessage() !== 'rollback-test') {
        throw $error;
    }
}
if ((int) $db->fetchOne('SELECT COUNT(*) AS n FROM foundation_probe')['n'] !== 0) {
    throw new RuntimeException('Transaction did not roll back.');
}
$db->execute('INSERT INTO foundation_probe (id, value) VALUES (:id, :value)', ['id' => 1, 'value' => "x' OR 1=1 --"]);
$row = $db->fetchOne('SELECT value FROM foundation_probe WHERE id = :id', ['id' => 1]);
if ($row['value'] !== "x' OR 1=1 --") {
    throw new RuntimeException('Prepared statement failed.');
}

// A temporary users table shadows the real table for this test connection only.
$pdo->exec('CREATE TEMPORARY TABLE users (id BIGINT UNSIGNED PRIMARY KEY, full_name VARCHAR(160), email VARCHAR(254), role VARCHAR(20), is_active BOOLEAN, password_hash VARCHAR(255)) ENGINE=InnoDB');
$db->execute("INSERT INTO users VALUES (1, :name, :email, :role, 1, 'test-hash')", ['name' => 'Test', 'email' => 'test@example.test', 'role' => 'manager']);
class DatabaseTestSession extends Session
{
    public function get(string $key): mixed { return match ($key) { 'user_id' => 1, 'auth_version' => hash('sha256', 'test-hash'), default => null }; }
}
$auth = new AuthMiddleware(new DatabaseTestSession(false), new User($db));
$response = $auth(new Request('GET', '/'), static fn (Request $r): Response => Response::json(['role' => $r->attribute('user')['role']]));
if (json_decode($response->body, true)['role'] !== 'manager') {
    throw new RuntimeException('Authenticated user lookup failed.');
}
echo "PDO, prepared statements, rollback and authenticated lookup passed.\n";
