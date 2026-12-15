<?php

namespace App\Api\V1;

/** Format v1 : transforme une ligne du modele en objet JSON v1 (inchange depuis la partie 2). */
class ReservationPresenterV1
{
    /** Noms internes du modele => noms des champs v1. */
    public const CHAMPS = [
        'customer_id' => 'client_id',
        'travel_date' => 'date_voy',
        'lines' => 'lignes',
        'status' => 'statut',
    ];

    public static function presenter(array $o): array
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

    public static function ligne(array $l): array
    {
        return [
            'trajet_id' => (int) $l['product_id'],
            'trajet' => $l['departure_city'] . ' - ' . $l['arrival_city'],
            'places' => (int) $l['quantity'],
            'prix_unitaire' => (int) round((float) $l['unit_price']),
        ];
    }
}
