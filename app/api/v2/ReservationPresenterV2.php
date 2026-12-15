<?php

namespace App\Api\V2;

/** Format v2 : date renommee, montants en objet {valeur, devise}. Meme donnee du modele qu'en v1. */
class ReservationPresenterV2
{
    public const DEVISE = 'MGA';

    /** Noms internes du modele => noms des champs v2. */
    public const CHAMPS = [
        'customer_id' => 'client_id',
        'travel_date' => 'date_voyage',
        'lines' => 'lignes',
        'status' => 'statut',
    ];

    public static function presenter(array $o): array
    {
        return [
            'id' => (int) $o['id'],
            'client_id' => (int) $o['customer_id'],
            'client' => $o['last_name'] . ' ' . $o['first_name'],
            'montant' => self::montant($o['total_amount']),
            'statut' => $o['status'],
            'date_voyage' => $o['travel_date'],
        ];
    }

    public static function ligne(array $l): array
    {
        return [
            'trajet_id' => (int) $l['product_id'],
            'trajet' => $l['departure_city'] . ' - ' . $l['arrival_city'],
            'places' => (int) $l['quantity'],
            'prix_unitaire' => self::montant($l['unit_price']),
        ];
    }

    private static function montant($valeur): array
    {
        return ['valeur' => (int) round((float) $valeur), 'devise' => self::DEVISE];
    }
}
