<?php

namespace App\Api\V2;

use App\Api\ReservationControllerBase;
use App\Api\Reponse;
use App\Models\Order;
use Flight;

/**
 * API v2 des reservations : enveloppe {data, meta}, pagination, filtre par statut,
 * date renommee, montant en objet, erreurs detaillees par champ.
 */
class ReservationControllerV2 extends ReservationControllerBase
{
    private const LIMITE_DEFAUT = 10;
    private const LIMITE_MAX = 100;

    /** GET /api/v2/reservations?page=1&limite=10&statut=confirmee */
    public static function lister(): void
    {
        if (!static::autorise(self::LECTURE)) {
            return;
        }
        $query = Flight::request()->query;

        $erreurs = [];
        $page = self::entier($query['page'] ?? null, 1);
        $limite = self::entier($query['limite'] ?? null, self::LIMITE_DEFAUT);
        if ($page === null || $page < 1) {
            $erreurs['page'] = 'entier superieur ou egal a 1 attendu';
        }
        if ($limite === null || $limite < 1 || $limite > self::LIMITE_MAX) {
            $erreurs['limite'] = 'entier entre 1 et ' . self::LIMITE_MAX . ' attendu';
        }
        $statut = $query['statut'] ?? null;
        if ($statut !== null && !in_array($statut, Order::STATUSES, true)) {
            $erreurs['status'] = 'valeur parmi ' . implode(', ', Order::STATUSES) . ' attendue';
        }
        if ($erreurs) {
            static::erreur(400, 'VALIDATION', 'Parametres invalides', $erreurs);
            return;
        }

        // Meme requete que la liste paginee du site (Order::paginate) : aucun SQL duplique.
        $resultat = Order::paginate($page, $limite, '', $statut);
        Reponse::ok([
            'data' => array_map([ReservationPresenterV2::class, 'presenter'], $resultat['data']),
            'meta' => ['page' => $page, 'limite' => $limite, 'total' => $resultat['total']],
        ]);
    }

    protected static function presentateur(): string
    {
        return ReservationPresenterV2::class;
    }

    protected static function version(): string
    {
        return 'v2';
    }

    protected static function erreur(int $http, string $code, string $message, array $champs = []): void
    {
        $publics = [];
        foreach ($champs as $champ => $detail) {
            $publics[ReservationPresenterV2::CHAMPS[$champ] ?? $champ] = $detail;
        }
        Reponse::erreurV2($code, $message, $http, $publics);
    }

    /** Entier depuis l'adresse (?page=2), valeur par defaut si absent, null si invalide. */
    private static function entier($valeur, int $defaut): ?int
    {
        if ($valeur === null || $valeur === '') {
            return $defaut;
        }
        $entier = filter_var($valeur, FILTER_VALIDATE_INT);
        return $entier === false ? null : $entier;
    }
}
