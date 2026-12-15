<?php

/**
 * Routes de l'API REST (TP webservice). Charge depuis public/index.php.
 * Ressource principale : les reservations (equivalent des "commandes" du sujet).
 */

use App\Api\V1\ReservationControllerV1;

Flight::group('/api/v1', function () {
    Flight::route('GET /reservations', [ReservationControllerV1::class, 'lister']);
    Flight::route('GET /reservations/@id:[0-9]+', [ReservationControllerV1::class, 'lire']);
});
