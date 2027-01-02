<?php
declare(strict_types=1);

// Copy to local.php for XAMPP development. Keep local.php out of public access and Git.
return [
    'APP_ENV' => 'local',
    // Set to '/tour-management-system/public' for that XAMPP URL, or leave null for auto-detection.
    'APP_BASE_PATH' => null,
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => 3306,
    'DB_NAME' => 'tour_management',
    'DB_USER' => 'root',
    'DB_PASSWORD' => '',
];
