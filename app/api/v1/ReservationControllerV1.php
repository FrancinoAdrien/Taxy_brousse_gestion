<?php

namespace App\Api\V1;

use App\Api\ApiAuth;
use App\Api\Reponse;
use App\Controllers\OrderController;
use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\Order;
use Flight;

/**
 * API v1 des reservations. Aucun SQL ici : tout passe par le modele Order,
 * le meme que celui des pages web.
 */
class ReservationControllerV1
{
    private const LECTURE = ['utilisateur', 'gestionnaire', 'administrateur'];
    private const SUPPRESSION = ['gestionnaire', 'administrateur'];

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
        $objet = self::detail((int) $id);
        if ($objet === null) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }
        Reponse::ok($objet);
    }

    /** POST /api/v1/reservations : {"client_id", "date_voy", "lignes": [{"trajet_id", "places"}]} */
    public static function creer(): void
    {
        if (!self::autorise(self::LECTURE)) {
            return;
        }
        $data = self::corps();
        if ($data === null) {
            return;
        }
        if (empty($data['client_id']) || empty($data['date_voy']) || empty($data['lignes']) || !is_array($data['lignes'])) {
            Reponse::erreur('client_id, date_voy et lignes sont obligatoires', 400);
            return;
        }

        $lines = Order::prepareLines(array_map(function ($l): array {
            return ['product_id' => (int) ($l['trajet_id'] ?? 0), 'quantity' => (int) ($l['places'] ?? 1)];
        }, $data['lignes']));
        $id = Order::createWithLines([
            'customer_id' => (int) $data['client_id'],
            'user_id' => Auth::id(),
            'travel_date' => (string) $data['date_voy'],
            'status' => 'en_attente',
        ], $lines);

        Flight::response()->header('Location', "/api/v1/reservations/$id");
        Reponse::ok(self::detail($id), 201);
    }

    /** PUT /api/v1/reservations/@id : {"client_id", "date_voy", "statut"} */
    public static function modifier($id): void
    {
        if (!self::autorise(self::LECTURE)) {
            return;
        }
        $id = (int) $id;
        $reservation = Order::find($id);
        if (!$reservation) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }
        $data = self::corps();
        if ($data === null) {
            return;
        }
        if (empty($data['client_id']) || empty($data['date_voy']) || empty($data['statut'])) {
            Reponse::erreur('client_id, date_voy et statut sont obligatoires', 400);
            return;
        }

        $statut = (string) $data['statut'];
        $refus = Order::transitionRefusal($reservation['status'], $statut, Auth::role());
        if ($refus === 'role') {
            Reponse::erreur('statut : changement non autorise pour votre role', 403);
            return;
        }
        if ($refus === 'interdite') {
            Reponse::erreur('statut : passage de ' . $reservation['status'] . ' a ' . $statut . ' interdit', 400);
            return;
        }

        Order::updateDetails($id, (int) $data['client_id'], (string) $data['date_voy']);
        if ($statut !== $reservation['status']) {
            Order::updateStatus($id, $statut, $reservation['status'], Auth::id());
            AuditLog::record('order_status_changed', 'reservations', $id, $reservation['status'] . ' -> ' . $statut . ' (API v1)');
            OrderController::notifyCreator($reservation, $statut);
        }
        Reponse::ok(self::detail($id));
    }

    /** DELETE /api/v1/reservations/@id : mise a la corbeille (comme sur le site). */
    public static function supprimer($id): void
    {
        if (!self::autorise(self::SUPPRESSION)) {
            return;
        }
        $id = (int) $id;
        $reservation = Order::find($id);
        if (!$reservation) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }
        Order::delete($id);
        AuditLog::record('record_trashed', 'reservations', $id,
            'Reservation de ' . $reservation['last_name'] . ' ' . $reservation['first_name'] . ' du ' . $reservation['travel_date'] . ' (API v1)');
        Reponse::vide(204);
    }

    /** Detail v1 (avec les lignes), ou null si la reservation n'existe pas. */
    private static function detail(int $id): ?array
    {
        $reservation = Order::find($id);
        if (!$reservation) {
            return null;
        }
        $objet = self::formater($reservation);
        $objet['lignes'] = array_map(function (array $l): array {
            return [
                'trajet_id' => (int) $l['product_id'],
                'trajet' => $l['departure_city'] . ' - ' . $l['arrival_city'],
                'places' => (int) $l['quantity'],
                'prix_unitaire' => (int) round((float) $l['unit_price']),
            ];
        }, Order::lines($id));
        return $objet;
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

    /**
     * Corps JSON de la requete. Exige l'en-tete Content-Type: application/json
     * (un formulaire d'un autre site ne peut pas l'envoyer : protection contre le CSRF).
     */
    private static function corps(): ?array
    {
        if (stripos((string) Flight::request()->type, 'application/json') === false) {
            Reponse::erreur('En-tete Content-Type: application/json obligatoire', 415);
            return null;
        }
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        return $data;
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
