<?php

namespace App\Core;

use Flight;

class Middleware
{
    public static function requireAuth(): void
    {
        if (!Auth::check()) {
            Flight::redirect('/connexion');
            exit;
        }
    }

    /**
     * Bloque l'acces si le role de l'utilisateur connecte n'est pas dans $roles.
     * Authentification (qui est connecte) et autorisation sont verifiees separement.
     * 
     * @param string[] $roles
     */
    public static function requireRole(array $roles): void
    {
        self::requireAuth();

        // Niveau 3 : tant que l'adresse e-mail n'est pas verifiee, seules la page profil
        // (renvoi du lien) et la deconnexion restent accessibles.
        if (!Auth::isVerified()) {
            Flash::error('Veuillez verifier votre adresse e-mail (lien recu par e-mail) pour acceder a cette page.');
            Flight::redirect('/profil');
            exit;
        }

        if (!Auth::hasRole($roles)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Acces refuse']);
            exit;
        }
    }
}
