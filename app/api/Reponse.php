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

    /** Reponse sans corps (204 apres une suppression). */
    public static function vide(int $code = 204): void
    {
        Flight::response()->status($code);
    }
}
