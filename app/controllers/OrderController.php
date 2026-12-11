<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Middleware;
use App\Core\Validator;
use App\Core\View;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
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

        View::render('orders/index', [
            'title' => 'Reservations',
            'result' => Order::paginate($page, self::PER_PAGE, $search, $status),
            'search' => $search,
            'status' => $status,
            'statuses' => Order::STATUSES,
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

        $v = Validator::make($data, [
            'customer_id' => 'required|integer',
            'travel_date' => 'required|date',
        ]);

        $productIds = $data['product_id'] ?? [];
        $quantities = $data['quantity'] ?? [];
        if (empty($productIds)) {
            $v->errors();
        }

        if ($v->fails() || empty($productIds)) {
            Flash::error('Veuillez corriger les erreurs du formulaire (au moins un trajet est requis).');
            View::render('orders/form', [
                'title' => 'Nouvelle reservation',
                'customers' => Customer::paginate(1, 1000)['data'],
                'products' => Product::all(),
                'errors' => $v->errors(),
                'old' => $data,
            ]);
            return;
        }

        $lines = [];
        foreach ($productIds as $i => $productId) {
            $product = Product::find((int) $productId);
            if (!$product) {
                continue;
            }
            $qty = max(1, (int) ($quantities[$i] ?? 1));
            $lines[] = [
                'product_id' => (int) $productId,
                'quantity' => $qty,
                'unit_price' => $product['price'],
            ];
        }

        if (empty($lines)) {
            Flash::error('Aucun trajet valide selectionne.');
            Flight::redirect('/reservations/nouvelle');
            return;
        }

        $id = Order::createWithLines([
            'customer_id' => (int) $data['customer_id'],
            'user_id' => Auth::id(),
            'travel_date' => $data['travel_date'],
            'status' => 'en_attente',
        ], $lines);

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

        if (!Order::find($id)) {
            Flight::notFound();
            return;
        }

        $status = $data['status'] ?? '';
        if (!in_array($status, Order::STATUSES, true)) {
            Flash::error('Statut invalide.');
            Flight::redirect('/reservations/' . $id);
            return;
        }

        Order::updateStatus($id, $status);
        Flash::success('Statut de la reservation mis a jour.');
        Flight::redirect('/reservations/' . $id);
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

        if (!Order::find($id)) {
            Flight::notFound();
            return;
        }

        Order::delete($id);
        Flash::success('Reservation supprimee.');
        Flight::redirect('/reservations');
    }
}
