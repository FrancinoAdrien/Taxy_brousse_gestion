<?php

namespace App\Api;

use App\Core\Auth;
use Flight;

/**
 * Routes de l'API communes a toutes les versions (TP webservice, partie 10) :
 * liste des versions et ouverture / fermeture de session en JSON.
 */
class ApiController
{
    /** GET /api : versions disponibles et leur etat. */
    public static function versions(): void
    {
        Reponse::ok([
            'versions' => [
                ['version' => 'v1', 'url' => '/api/v1', 'etat' => 'depreciee', 'retrait' => DeprecationMiddleware::SUNSET],
                ['version' => 'v2', 'url' => '/api/v2', 'etat' => 'stable'],
            ],
            'documentation' => 'docs/API.md',
        ]);
    }

    /** POST /api/session : {"email", "mot_de_passe"} -> ouvre la session (cookie). */
    public static function connexion(): void
    {
        if (stripos((string) Flight::request()->type, 'application/json') === false) {
            Reponse::erreurV2('TYPE_CONTENU', 'En-tete Content-Type: application/json obligatoire', 415);
            return;
        }
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data) || !is_string($data['email'] ?? null) || !is_string($data['mot_de_passe'] ?? null)) {
            Reponse::erreurV2('VALIDATION', 'email et mot_de_passe sont obligatoires', 400);
            return;
        }
        // Meme verification que le formulaire du site (mot de passe hache, echec journalise).
        if (!Auth::attempt(trim($data['email']), $data['mot_de_passe'])) {
            Reponse::erreurV2('IDENTIFIANTS_INCORRECTS', 'Identifiants incorrects', 401);
            return;
        }
        $user = Auth::user();
        Reponse::ok(['utilisateur' => [
            'id' => (int) $user['id'],
            'nom' => $user['name'],
            'role' => $user['role'],
            'email_verifie' => !empty($user['email_verified_at']),
        ]]);
    }

    /** DELETE /api/session : ferme la session. */
    public static function deconnexion(): void
    {
        Auth::logout();
        Reponse::vide(204);
    }
}
