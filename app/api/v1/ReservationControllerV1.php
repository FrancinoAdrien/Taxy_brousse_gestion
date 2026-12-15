<?php

namespace App\Api\V1;

use App\Api\ReservationControllerBase;
use App\Api\Reponse;
use App\Models\Order;

/**
 * API v1 des reservations (depreciee, voir partie 8). Le format de reponse ne doit plus
 * changer : il est controle par tests/v1.sh. Lecture, creation, modification et
 * suppression sont dans ReservationControllerBase ; ici seulement le format v1.
 */
class ReservationControllerV1 extends ReservationControllerBase
{
    public static function lister(): void
    {
        if (!static::autorise(self::LECTURE)) {
            return;
        }
        Reponse::ok(array_map([ReservationPresenterV1::class, 'presenter'], Order::all()));
    }

    protected static function presentateur(): string
    {
        return ReservationPresenterV1::class;
    }

    protected static function version(): string
    {
        return 'v1';
    }

    /** Format d'erreur v1 impose : un simple message, ex. "date_voy : obligatoire ; lignes : ...". */
    protected static function erreur(int $http, string $code, string $message, array $champs = []): void
    {
        if ($champs) {
            $parts = [];
            foreach ($champs as $champ => $detail) {
                $parts[] = (ReservationPresenterV1::CHAMPS[$champ] ?? $champ) . ' : ' . $detail;
            }
            $message = implode(' ; ', $parts);
        }
        Reponse::erreur($message, $http);
    }
}
