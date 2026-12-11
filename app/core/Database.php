<?php

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $config = require __DIR__ . '/../config/config.php';
            $path = $config['db']['path'];

            try {
                self::$connection = new PDO('sqlite:' . $path, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                self::$connection->exec('PRAGMA foreign_keys = ON;');
            } catch (PDOException $e) {
                error_log('Erreur de connexion DB: ' . $e->getMessage());
                throw new PDOException('Impossible de se connecter a la base de donnees.');
            }
        }

        return self::$connection;
    }
}
