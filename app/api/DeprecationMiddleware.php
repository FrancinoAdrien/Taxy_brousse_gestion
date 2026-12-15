<?php

namespace App\Api;

use Flight;

/**
 * Annonce le retrait de la v1 (TP webservice, partie 8) : applique au groupe /api/v1 seulement.
 * Le corps des reponses v1 ne change pas ; seuls ces en-tetes sont ajoutes.
 */
class DeprecationMiddleware
{
    /** Date de retrait prevue de la v1 (format HTTP, en GMT). */
    public const SUNSET = 'Wed, 30 Jun 2027 23:59:59 GMT';

    public function before(): void
    {
        $r = Flight::response();
        $r->header('Deprecation', 'true');
        $r->header('Sunset', self::SUNSET);
        $r->header('Link', '</api/v2>; rel="successor-version"');
    }
}
