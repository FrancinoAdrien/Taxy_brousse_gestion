<?php

namespace App\Core;

/**
 * Evite les doublons quand un formulaire est renvoye (nouvel essai apres une coupure reseau).
 * Chaque formulaire POST porte un identifiant unique "_idempotency" (ajoute par app.js) ;
 * le serveur memorise en session les identifiants deja traites et l'adresse obtenue.
 */
class Idempotency
{
    private const MAX_KEYS = 50;

    /** Adresse deja obtenue pour cet identifiant, ou null s'il n'a jamais ete traite. */
    public static function previous(?string $key): ?string
    {
        if (!self::isValid($key)) {
            return null;
        }
        return $_SESSION['_idempotency'][$key] ?? null;
    }

    public static function remember(?string $key, string $redirectUrl): void
    {
        if (!self::isValid($key)) {
            return;
        }
        $_SESSION['_idempotency'][$key] = $redirectUrl;
        if (count($_SESSION['_idempotency']) > self::MAX_KEYS) {
            array_shift($_SESSION['_idempotency']);
        }
    }

    private static function isValid(?string $key): bool
    {
        return is_string($key) && preg_match('/^[A-Za-z0-9-]{16,64}$/', $key) === 1;
    }
}
