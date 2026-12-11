<?php

namespace App\Core;

/**
 * Messages de succes/erreur.
 */
class Flash
{
    public static function success(string $message): void
    {
        $_SESSION['_flash']['success'][] = $message;
    }

    public static function error(string $message): void
    {
        $_SESSION['_flash']['error'][] = $message;
    }

    public static function pull(): array
    {
        $flash = $_SESSION['_flash'] ?? ['success' => [], 'error' => []];
        unset($_SESSION['_flash']);
        return [
            'success' => $flash['success'] ?? [],
            'error' => $flash['error'] ?? [],
        ];
    }
}
