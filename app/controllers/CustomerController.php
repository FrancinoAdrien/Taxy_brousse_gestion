<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Idempotency;
use App\Core\Middleware;
use App\Core\Validator;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Customer;
use Flight;

class CustomerController
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);

        $page = max(1, (int) (Flight::request()->query['page'] ?? 1));
        $search = trim((string) (Flight::request()->query['q'] ?? ''));

        $result = Customer::paginate($page, self::PER_PAGE, $search);

        View::render('customers/index', [
            'title' => 'Clients',
            'result' => $result,
            'search' => $search,
        ]);
    }

    public function show($id): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);

        $id = (int) $id;
        $customer = Customer::find($id);
        if (!$customer) {
            Flight::notFound();
            return;
        }

        View::render('customers/show', [
            'title' => 'Fiche client',
            'customer' => $customer,
            'orders' => Customer::ordersWithLines($id),
        ]);
    }

    public function createForm(): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        View::render('customers/form', ['title' => 'Nouveau client', 'customer' => null, 'errors' => []]);
    }

    public function store(): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        [$data, $v] = $this->validate();

        if (!Csrf::verify($data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/clients');
            return;
        }

        // Nouvel essai du meme formulaire (apres une coupure reseau) : pas de doublon.
        if ($previous = Idempotency::previous($data['_idempotency'] ?? null)) {
            Flash::success('Ce client avait deja ete enregistre.');
            Flight::redirect($previous);
            return;
        }

        if ($v->fails()) {
            View::render('customers/form', [
                'title' => 'Nouveau client',
                'customer' => $data,
                'errors' => $v->errors(),
            ]);
            return;
        }

        $id = Customer::create($data);
        Idempotency::remember($data['_idempotency'] ?? null, '/clients/' . $id);
        Flash::success('Client cree avec succes.');
        Flight::redirect('/clients/' . $id);
    }

    public function editForm($id): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        $id = (int) $id;
        $customer = Customer::find($id);
        if (!$customer) {
            Flight::notFound();
            return;
        }
        View::render('customers/form', ['title' => 'Modifier le client', 'customer' => $customer, 'errors' => []]);
    }

    public function update($id): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        $id = (int) $id;
        $customer = Customer::find($id);
        if (!$customer) {
            Flight::notFound();
            return;
        }

        [$data, $v] = $this->validate();

        if (!Csrf::verify($data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/clients/' . $id . '/modifier');
            return;
        }

        if ($v->fails()) {
            View::render('customers/form', [
                'title' => 'Modifier le client',
                'customer' => array_merge($customer, $data, ['id' => $id]),
                'errors' => $v->errors(),
            ]);
            return;
        }

        Customer::update($id, $data);
        Flash::success('Client mis a jour.');
        Flight::redirect('/clients/' . $id);
    }

    public function destroy($id): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        $id = (int) $id;

        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/clients');
            return;
        }

        $customer = Customer::find($id);
        if (!$customer) {
            Flight::notFound();
            return;
        }

        if (Customer::hasOrders($id)) {
            Flash::error('Impossible de supprimer : ce client a des reservations enregistrees (placez-les au prealable dans la corbeille).');
            Flight::redirect('/clients/' . $id);
            return;
        }

        Customer::delete($id);
        AuditLog::record('record_trashed', 'clients', $id, $customer['last_name'] . ' ' . $customer['first_name']);
        Flash::success('Client place dans la corbeille (restauration possible depuis la corbeille).');
        Flight::redirect('/clients');
    }

    /** @return array{0: array, 1: Validator} */
    private function validate(): array
    {
        $data = Flight::request()->data->getData();
        $v = Validator::make($data, [
            'first_name' => 'required|max:100',
            'last_name' => 'required|max:100',
            'phone' => 'required|max:30',
            'email' => 'email|max:150',
        ]);
        return [$data, $v];
    }
}
