<?php

namespace App\Api;

use Flight;

/** Aides pour les reponses JSON de l'API (evite de repeter le code dans les controleurs). */
class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        Flight::json($data, $code, true, 'utf-8', JSON_UNESCAPED_UNICODE);
    }

    /** Format d'erreur v1 : un simple message. */
    public static function erreur(string $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code, true, 'utf-8', JSON_UNESCAPED_UNICODE);
    }

    /**
     * Format d'erreur v2 : {"erreur": {"code", "message", "champs"}}.
     * @param array<string, string> $champs detail par champ (objet vide si aucun)
     */
    public static function erreurV2(string $code, string $message, int $http, array $champs = []): void
    {
        Flight::json(
            ['erreur' => ['code' => $code, 'message' => $message, 'champs' => (object) $champs]],
            $http,
            true,
            'utf-8',
            JSON_UNESCAPED_UNICODE
        );
    }

    /**
     * Erreur au format de la version demandee dans l'adresse : v1 pour /api/v1/...,
     * v2 (format actuel) pour tout le reste de /api, y compris une version inconnue.
     */
    public static function erreurSelonVersion(string $code, string $message, int $http): void
    {
        $path = parse_url(Flight::request()->url, PHP_URL_PATH) ?: '';
        if ($path === '/api/v1' || str_starts_with($path, '/api/v1/')) {
            self::erreur($message, $http);
            return;
        }
        self::erreurV2($code, $message, $http);
    }

    /** Reponse sans corps (204 apres une suppression). */
    public static function vide(int $code = 204): void
    {
        Flight::response()->status($code);
    }
}
