<?php
declare(strict_types=1);

use Tour\Core\Database;
use Tour\Services\AuthService;
use Tour\Models\User;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
try {
    $options = getopt('', ['email:', 'name:']);
    $password = getenv('TOUR_BOOTSTRAP_PASSWORD');
    if (!isset($options['email'], $options['name']) || $password === false) {
        throw new RuntimeException('Provide --email, --name and TOUR_BOOTSTRAP_PASSWORD.');
    }
    $config = require __DIR__ . '/../bootstrap.php';
    $database = new Database($config['database']);
    $service = new AuthService($database, new User($database));
    $service->createFirstAdmin([
        'full_name' => $options['name'], 'email' => $options['email'], 'password' => $password,
    ]);
    echo "Initial administrator created.\n";
} catch (Throwable $error) {
    // Do not print database errors or credentials.
    if ($error instanceof \Tour\Core\HttpException || $error instanceof RuntimeException && get_class($error) === RuntimeException::class) {
        fwrite(STDERR, $error->getMessage() . "\n");
    } else {
        fwrite(STDERR, "Administrator creation failed. Check the private configuration.\n");
    }
    exit(1);
}
