<?php

namespace App\Api\V1;

use App\Api\ApiAuth;
use App\Api\Reponse;
use App\Models\Order;

/**
 * API v1 des reservations. Aucun SQL ici : tout passe par le modele Order,
 * le meme que celui des pages web.
 */
class ReservationControllerV1
{
    private const LECTURE = ['utilisateur', 'gestionnaire', 'administrateur'];

    public static function lister(): void
    {
        if (!self::autorise(self::LECTURE)) {
            return;
        }
        $liste = array_map([self::class, 'formater'], Order::all());
        Reponse::ok($liste);
    }

    public static function lire($id): void
    {
        if (!self::autorise(self::LECTURE)) {
            return;
        }
        $reservation = Order::find((int) $id);
        if (!$reservation) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }
        $objet = self::formater($reservation);
        $objet['lignes'] = array_map(function (array $l): array {
            return [
                'trajet_id' => (int) $l['product_id'],
                'trajet' => $l['departure_city'] . ' - ' . $l['arrival_city'],
                'places' => (int) $l['quantity'],
                'prix_unitaire' => (int) round((float) $l['unit_price']),
            ];
        }, Order::lines((int) $id));
        Reponse::ok($objet);
    }

    /** Format v1 d'une reservation. */
    private static function formater(array $o): array
    {
        return [
            'id' => (int) $o['id'],
            'client_id' => (int) $o['customer_id'],
            'client' => $o['last_name'] . ' ' . $o['first_name'],
            'montant' => (int) round((float) $o['total_amount']),
            'statut' => $o['status'],
            'date_voy' => $o['travel_date'],
        ];
    }

    private static function autorise(array $roles): bool
    {
        $refus = ApiAuth::refus($roles);
        if ($refus === null) {
            return true;
        }
        Reponse::erreur($refus[2], $refus[0]);
        return false;
    }
}
