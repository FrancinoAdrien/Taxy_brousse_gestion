<?php

namespace App\Api;

use App\Controllers\OrderController;
use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\Order;
use Flight;

/**
 * Logique commune aux versions de l'API des reservations (lecture d'un element, creation,
 * modification, suppression). Chaque version ne fournit que son format : presentateur,
 * noms des champs et format d'erreur. Aucun SQL ici : tout passe par le modele Order.
 */
abstract class ReservationControllerBase
{
    protected const LECTURE = ['utilisateur', 'gestionnaire', 'administrateur'];
    protected const SUPPRESSION = ['gestionnaire', 'administrateur'];

    /** Classe du presentateur de la version (methodes presenter(), ligne(), constante CHAMPS). */
    abstract protected static function presentateur(): string;

    /** Prefixe de la version, ex. "v1". */
    abstract protected static function version(): string;

    /**
     * Reponse d'erreur au format de la version.
     * @param array<string, string> $champs erreurs par champ, avec les noms internes du modele
     */
    abstract protected static function erreur(int $http, string $code, string $message, array $champs = []): void;

    public static function lire($id): void
    {
        if (!static::autorise(self::LECTURE)) {
            return;
        }
        $objet = static::detail((int) $id);
        if ($objet === null) {
            static::erreur(404, 'NON_TROUVE', 'Reservation introuvable');
            return;
        }
        Reponse::ok($objet);
    }

    /** POST : {"client_id", "<date>", "lignes": [{"trajet_id", "places"}]} */
    public static function creer(): void
    {
        if (!static::autorise(self::LECTURE)) {
            return;
        }
        $data = static::corps();
        if ($data === null) {
            return;
        }
        $champs = static::presentateur()::CHAMPS;
        $lines = is_array($data[$champs['lines']] ?? null) ? array_map(function ($l) {
            return is_array($l) ? ['product_id' => $l['trajet_id'] ?? null, 'quantity' => $l['places'] ?? null] : $l;
        }, $data[$champs['lines']]) : null;

        $erreurs = Order::validate([
            'customer_id' => $data[$champs['customer_id']] ?? null,
            'travel_date' => $data[$champs['travel_date']] ?? null,
            'lines' => $lines,
        ]);
        if ($erreurs) {
            static::erreur(400, 'VALIDATION', 'Donnees invalides', $erreurs);
            return;
        }

        $id = Order::createWithLines([
            'customer_id' => (int) $data[$champs['customer_id']],
            'user_id' => Auth::id(),
            'travel_date' => (string) $data[$champs['travel_date']],
            'status' => 'en_attente',
        ], Order::prepareLines($lines));

        Flight::response()->header('Location', '/api/' . static::version() . "/reservations/$id");
        Reponse::ok(static::detail($id), 201);
    }

    /** PUT : {"client_id", "<date>", "statut"} */
    public static function modifier($id): void
    {
        if (!static::autorise(self::LECTURE)) {
            return;
        }
        $id = (int) $id;
        $reservation = Order::find($id);
        if (!$reservation) {
            static::erreur(404, 'NON_TROUVE', 'Reservation introuvable');
            return;
        }
        $data = static::corps();
        if ($data === null) {
            return;
        }
        $champs = static::presentateur()::CHAMPS;
        $erreurs = Order::validate([
            'customer_id' => $data[$champs['customer_id']] ?? null,
            'travel_date' => $data[$champs['travel_date']] ?? null,
            'status' => $data[$champs['status']] ?? null,
        ], false);
        if ($erreurs) {
            static::erreur(400, 'VALIDATION', 'Donnees invalides', $erreurs);
            return;
        }

        $statut = (string) $data[$champs['status']];
        $refus = Order::transitionRefusal($reservation['status'], $statut, Auth::role());
        if ($refus === 'role') {
            static::erreur(403, 'ACCES_REFUSE', 'Changement de statut non autorise',
                ['status' => 'changement non autorise pour votre role']);
            return;
        }
        if ($refus === 'interdite') {
            static::erreur(400, 'TRANSITION_INTERDITE', 'Changement de statut interdit',
                ['status' => 'passage de ' . $reservation['status'] . ' a ' . $statut . ' interdit']);
            return;
        }

        Order::updateDetails($id, (int) $data[$champs['customer_id']], (string) $data[$champs['travel_date']]);
        if ($statut !== $reservation['status']) {
            Order::updateStatus($id, $statut, $reservation['status'], Auth::id());
            AuditLog::record('order_status_changed', 'reservations', $id,
                $reservation['status'] . ' -> ' . $statut . ' (API ' . static::version() . ')');
            OrderController::notifyCreator($reservation, $statut);
        }
        Reponse::ok(static::detail($id));
    }

    /** DELETE : mise a la corbeille (comme sur le site). */
    public static function supprimer($id): void
    {
        if (!static::autorise(self::SUPPRESSION)) {
            return;
        }
        $id = (int) $id;
        $reservation = Order::find($id);
        if (!$reservation) {
            static::erreur(404, 'NON_TROUVE', 'Reservation introuvable');
            return;
        }
        Order::delete($id);
        AuditLog::record('record_trashed', 'reservations', $id,
            'Reservation de ' . $reservation['last_name'] . ' ' . $reservation['first_name']
            . ' du ' . $reservation['travel_date'] . ' (API ' . static::version() . ')');
        Reponse::vide(204);
    }

    /** Detail au format de la version (avec les lignes), ou null si la reservation n'existe pas. */
    protected static function detail(int $id): ?array
    {
        $reservation = Order::find($id);
        if (!$reservation) {
            return null;
        }
        $presentateur = static::presentateur();
        $objet = $presentateur::presenter($reservation);
        $objet['lignes'] = array_map([$presentateur, 'ligne'], Order::lines($id));
        return $objet;
    }

    /**
     * Corps JSON de la requete. Exige l'en-tete Content-Type: application/json
     * (un formulaire d'un autre site ne peut pas l'envoyer : protection contre le CSRF).
     */
    protected static function corps(): ?array
    {
        if (stripos((string) Flight::request()->type, 'application/json') === false) {
            static::erreur(415, 'TYPE_CONTENU', 'En-tete Content-Type: application/json obligatoire');
            return null;
        }
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            static::erreur(400, 'JSON_INVALIDE', 'Corps JSON invalide');
            return null;
        }
        return $data;
    }

    protected static function autorise(array $roles): bool
    {
        $refus = ApiAuth::refus($roles);
        if ($refus === null) {
            return true;
        }
        static::erreur($refus[0], $refus[1], $refus[2]);
        return false;
    }
}
