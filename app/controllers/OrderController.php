<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Idempotency;
use App\Core\Mailer;
use App\Core\Middleware;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Flight;

class OrderController
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);

        $page = max(1, (int) (Flight::request()->query['page'] ?? 1));
        $search = trim((string) (Flight::request()->query['q'] ?? ''));
        $status = (string) (Flight::request()->query['statut'] ?? '');

        // Filtres supplementaires (niveau 3) : lies aux alertes du tableau de bord.
        $date = (string) (Flight::request()->query['date'] ?? '');
        if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = '';
        }
        $trajet = (int) (Flight::request()->query['trajet'] ?? 0);
        $retard = (string) (Flight::request()->query['retard'] ?? '') === '1';
        $filters = ['date' => $date, 'trajet' => $trajet ?: null, 'retard' => $retard];

        View::render('orders/index', [
            'title' => 'Reservations',
            'result' => Order::paginate($page, self::PER_PAGE, $search, $status, $filters),
            'search' => $search,
            'status' => $status,
            'statuses' => Order::STATUSES,
            'date' => $date,
            'trajet' => $trajet ?: null,
            'trajetInfo' => $trajet ? Product::find($trajet) : null,
            'retard' => $retard,
        ]);
    }

    public function show($id): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        $id = (int) $id;
        $order = Order::find($id);
        if (!$order) {
            Flight::notFound();
            return;
        }
        View::render('orders/show', [
            'title' => 'Reservation #' . $id,
            'order' => $order,
            'lines' => Order::lines($id),
            'statuses' => Order::STATUSES,
            'nextStatuses' => Order::allowedNextStatuses($order['status'], Auth::role()),
            'history' => Order::history($id),
        ]);
    }

    public function createForm(): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        View::render('orders/form', [
            'title' => 'Nouvelle reservation',
            'customers' => Customer::paginate(1, 1000)['data'],
            'products' => Product::all(),
            'errors' => [],
            'old' => [],
        ]);
    }

    public function store(): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        $data = Flight::request()->data->getData();

        if (!Csrf::verify($data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/reservations');
            return;
        }

        // Nouvel essai du meme formulaire (apres une coupure reseau) : la reservation deja
        // creee est reaffichee au lieu d'en creer une deuxieme.
        if ($previous = Idempotency::previous($data['_idempotency'] ?? null)) {
            Flash::success('Cette reservation avait deja ete enregistree.');
            Flight::redirect($previous);
            return;
        }

        // Lignes du formulaire (product_id[] / quantity[]) ; une ligne sans trajet choisi est ignoree,
        // une quantite vide vaut 1 place (comportement d'origine du formulaire).
        $formLines = [];
        foreach ((array) ($data['product_id'] ?? []) as $i => $productId) {
            if ($productId === '' || $productId === null) {
                continue;
            }
            $quantity = $data['quantity'][$i] ?? '';
            $formLines[] = ['product_id' => $productId, 'quantity' => $quantity === '' ? 1 : $quantity];
        }

        // Meme validation que l'API (Order::validate, TP webservice partie 5).
        $errors = Order::validate([
            'customer_id' => $data['customer_id'] ?? '',
            'travel_date' => $data['travel_date'] ?? '',
            'lines' => $formLines,
        ]);

        if ($errors) {
            Flash::error('Veuillez corriger les erreurs du formulaire'
                . (isset($errors['lines']) ? ' (trajets : ' . $errors['lines'] . ').' : '.'));
            View::render('orders/form', [
                'title' => 'Nouvelle reservation',
                'customers' => Customer::paginate(1, 1000)['data'],
                'products' => Product::all(),
                'errors' => array_map(fn (string $message): array => [ucfirst($message) . '.'], $errors),
                'old' => $data,
            ]);
            return;
        }

        $lines = Order::prepareLines($formLines);

        $id = Order::createWithLines([
            'customer_id' => (int) $data['customer_id'],
            'user_id' => Auth::id(),
            'travel_date' => $data['travel_date'],
            'status' => 'en_attente',
        ], $lines);

        Idempotency::remember($data['_idempotency'] ?? null, '/reservations/' . $id);
        Flash::success('Reservation creee avec succes.');
        Flight::redirect('/reservations/' . $id);
    }

    public function updateStatus($id): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        $id = (int) $id;

        $data = Flight::request()->data->getData();
        if (!Csrf::verify($data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/reservations/' . $id);
            return;
        }

        $order = Order::find($id);
        if (!$order) {
            Flight::notFound();
            return;
        }

        $status = $data['status'] ?? '';
        if (!in_array($status, Order::STATUSES, true)) {
            Flash::error('Statut invalide.');
            Flight::redirect('/reservations/' . $id);
            return;
        }

        // Niveau 3 : seules les transitions prevues pour le role connecte sont acceptees.
        if (!in_array($status, Order::allowedNextStatuses($order['status'], Auth::role()), true)) {
            Flash::error('Changement de statut non autorise : "' . str_replace('_', ' ', $order['status'])
                . '" vers "' . str_replace('_', ' ', $status) . '" n\'est pas permis pour votre role.');
            Flight::redirect('/reservations/' . $id);
            return;
        }

        Order::updateStatus($id, $status, $order['status'], Auth::id());
        AuditLog::record('order_status_changed', 'reservations', $id, $order['status'] . ' -> ' . $status);
        self::notifyCreator($order, $status);

        Flash::success('Statut de la reservation mis a jour.');
        Flight::redirect('/reservations/' . $id);
    }

    /**
     * Preference "notifications" : l'agent qui a cree la reservation recoit un e-mail quand
     * quelqu'un d'autre en change le statut (si son adresse est verifiee).
     */
    public static function notifyCreator(array $order, string $newStatus): void
    {
        if ((int) $order['user_id'] === Auth::id()) {
            return;
        }
        $creator = User::find((int) $order['user_id']);
        if (!$creator || empty($creator['notifications_enabled']) || empty($creator['email_verified_at'])) {
            return;
        }
        $html = '<p>Bonjour ' . htmlspecialchars($creator['name']) . ',</p>'
            . '<p>Le statut de la reservation #' . (int) $order['id'] . ' ('
            . htmlspecialchars($order['last_name'] . ' ' . $order['first_name']) . ') est passe de "'
            . htmlspecialchars(str_replace('_', ' ', $order['status'])) . '" a "'
            . htmlspecialchars(str_replace('_', ' ', $newStatus)) . '".</p>'
            . '<p>Vous pouvez desactiver ces e-mails dans votre profil (Preferences).</p>';
        Mailer::send($creator['email'], $creator['name'], 'Reservation #' . (int) $order['id'] . ' : statut modifie', $html);
    }

    public function destroy($id): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        $id = (int) $id;

        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/reservations');
            return;
        }

        $order = Order::find($id);
        if (!$order) {
            Flight::notFound();
            return;
        }

        Order::delete($id);
        AuditLog::record('record_trashed', 'reservations', $id,
            'Reservation de ' . $order['last_name'] . ' ' . $order['first_name'] . ' du ' . $order['travel_date']);
        Flash::success('Reservation placee dans la corbeille (restauration possible depuis la corbeille).');
        Flight::redirect('/reservations');
    }
}
