<?php

namespace App\Api;

use App\Core\Auth;

/**
 * Controle d'acces de l'API : memes regles que les pages web (session + roles,
 * adresse e-mail verifiee), mais reponse JSON au lieu d'une redirection ou d'une page 403.
 */
class ApiAuth
{
    /**
     * @param string[] $roles roles autorises
     * @return array{0: int, 1: string, 2: string}|null null si l'acces est autorise,
     *         sinon [code HTTP, code d'erreur, message]
     */
    public static function refus(array $roles): ?array
    {
        if (!Auth::check()) {
            return [401, 'NON_AUTHENTIFIE', 'Connexion requise'];
        }
        if (!Auth::isVerified()) {
            return [403, 'EMAIL_NON_VERIFIE', 'Adresse e-mail non verifiee'];
        }
        if (!Auth::hasRole($roles)) {
            return [403, 'ACCES_REFUSE', 'Acces refuse pour votre role'];
        }
        return null;
    }
}
