<?php

return [
    'app' => [
        'name' => $_ENV['APP_NAME'] ?? 'Taxi-Brousse Gestion',
        'env' => $_ENV['APP_ENV'] ?? 'development',
        'debug' => filter_var($_ENV['APP_DEBUG'] ?? true, FILTER_VALIDATE_BOOLEAN),
        'url' => $_ENV['APP_URL'] ?? 'http://localhost:8000',
    ],
    'db' => [
        // Chemin du fichier SQLite, relatif a la racine du projet (ou absolu).
        'path' => __DIR__ . '/../../' . ($_ENV['DB_DATABASE'] ?? 'database/database.sqlite'),
    ],
    'session' => [
        'name' => $_ENV['SESSION_NAME'] ?? 'taxibrousse_session',
    ],
    'mail' => [
        'host' => $_ENV['MAIL_HOST'] ?? '',
        'port' => (int) ($_ENV['MAIL_PORT'] ?? 587),
        'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
        'username' => $_ENV['MAIL_USERNAME'] ?? '',
        'password' => str_replace(' ', '', $_ENV['MAIL_PASSWORD'] ?? ''),
        'from_address' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'no-reply@taxibrousse.mg',
        'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'Taxi-Brousse Gestion',
    ],
    'pagination' => [
        'per_page' => 10,
    ],
];
