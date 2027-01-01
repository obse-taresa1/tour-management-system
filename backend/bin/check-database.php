<?php
declare(strict_types=1);

use Tour\Core\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
try {
    $config = require __DIR__ . '/../bootstrap.php';
    $database = new Database($config['database']);
    $row = $database->fetchOne('SELECT 1 AS ok');
    if ((int) ($row['ok'] ?? 0) !== 1) {
        throw new RuntimeException('Unexpected database response.');
    }
    echo "Database connection OK.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Database connection failed (" . get_class($error) . "). Check private configuration and server logs.\n");
    exit(1);
}
