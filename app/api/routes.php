<?php

/**
 * Routes de l'API REST (TP webservice). Charge depuis public/index.php.
 * Ressource principale : les reservations (equivalent des "commandes" du sujet).
 */

use App\Api\ApiController;
use App\Api\DeprecationMiddleware;
use App\Api\VersionMiddleware;
use App\Api\V1\ReservationControllerV1;
use App\Api\V2\ReservationControllerV2;

Flight::group('/api/v1', function () {
    Flight::route('GET /reservations', [ReservationControllerV1::class, 'lister']);
    Flight::route('GET /reservations/@id:[0-9]+', [ReservationControllerV1::class, 'lire']);
    Flight::route('POST /reservations', [ReservationControllerV1::class, 'creer']);
    Flight::route('PUT /reservations/@id:[0-9]+', [ReservationControllerV1::class, 'modifier']);
    Flight::route('DELETE /reservations/@id:[0-9]+', [ReservationControllerV1::class, 'supprimer']);
}, [new VersionMiddleware('1'), new DeprecationMiddleware()]);  // v1 depreciee : Deprecation, Sunset, Link

Flight::group('/api/v2', function () {
    Flight::route('GET /reservations', [ReservationControllerV2::class, 'lister']);
    Flight::route('GET /reservations/@id:[0-9]+', [ReservationControllerV2::class, 'lire']);
    Flight::route('POST /reservations', [ReservationControllerV2::class, 'creer']);
    Flight::route('PUT /reservations/@id:[0-9]+', [ReservationControllerV2::class, 'modifier']);
    Flight::route('DELETE /reservations/@id:[0-9]+', [ReservationControllerV2::class, 'supprimer']);
}, [new VersionMiddleware('2')]);

// Routes communes a toutes les versions (partie 10) : liste des versions, session JSON.
Flight::route('GET /api', [ApiController::class, 'versions']);
Flight::route('POST /api/session', [ApiController::class, 'connexion']);
Flight::route('DELETE /api/session', [ApiController::class, 'deconnexion']);
