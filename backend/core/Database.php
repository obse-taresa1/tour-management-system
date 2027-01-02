<?php
declare(strict_types=1);

namespace Tour\Core;

use PDO;
use Throwable;
use RuntimeException;

final class Database
{
    private ?PDO $pdo = null;

    public function __construct(private array $config) {}

    public function connection(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('The pdo_mysql extension is required.');
        }
        if ($this->config['user'] === '') {
            throw new RuntimeException('Database configuration is incomplete.');
        }
        $dsn = 'mysql:host=' . $this->config['host'] . ';port=' . $this->config['port']
            . ';dbname=' . $this->config['name'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $this->config['user'], $this->config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->pdo = $pdo;
        return $pdo;
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $statement = $this->connection()->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->connection()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function execute(string $sql, array $params = []): int
    {
        $statement = $this->connection()->prepare($sql);
        $statement->execute($params);
        return $statement->rowCount();
    }

    public function transaction(callable $operation): mixed
    {
        $pdo = $this->connection();
        if ($pdo->inTransaction()) {
            throw new RuntimeException('Nested transactions are not supported.');
        }
        for ($attempt = 1; ; $attempt++) {
            $pdo->beginTransaction();
            try {
                $result = $operation($this);
                $pdo->commit();
                return $result;
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $code = $error instanceof \PDOException ? ($error->errorInfo[1] ?? null) : null;
                if ($attempt < 3 && in_array($code, [1205, 1213], true)) {
                    usleep(random_int(10000, 50000) * $attempt);
                    continue;
                }
                throw $error;
            }
        }
    }
}
