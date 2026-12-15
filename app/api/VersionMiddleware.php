<?php

namespace App\Api;

use Flight;

/** Ajoute l'en-tete X-API-Version sur toutes les reponses d'une version (partie 10). */
class VersionMiddleware
{
    private string $version;

    public function __construct(string $version)
    {
        $this->version = $version;
    }

    public function before(): void
    {
        Flight::response()->header('X-API-Version', $this->version);
    }
}
