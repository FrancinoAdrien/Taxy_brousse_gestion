<?php

// Recree la base SQLite a partir de schema.sql et seed.sql.
// Usage : php database/migrate.php

require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$relativePath = $_ENV['DB_DATABASE'] ?? 'database/database.sqlite';
$path = dirname(__DIR__) . '/' . $relativePath;

if (file_exists($path)) {
    unlink($path);
}

$pdo = new PDO('sqlite:' . $path);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));

echo "Base SQLite (re)creee : $path\n";
