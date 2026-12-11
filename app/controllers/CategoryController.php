<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Idempotency;
use App\Core\Middleware;
use App\Core\Validator;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Category;
use Flight;

class CategoryController
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);

        $page = max(1, (int) (Flight::request()->query['page'] ?? 1));
        $search = trim((string) (Flight::request()->query['q'] ?? ''));

        View::render('categories/index', [
            'title' => 'Compagnies de transport',
            'result' => Category::paginate($page, self::PER_PAGE, $search),
            'search' => $search,
        ]);
    }

    public function show($id): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        $id = (int) $id;
        $category = Category::find($id);
        if (!$category) {
            Flight::notFound();
            return;
        }
        View::render('categories/show', ['title' => $category['name'], 'category' => $category]);
    }

    public function createForm(): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        View::render('categories/form', ['title' => 'Nouvelle compagnie', 'category' => null, 'errors' => []]);
    }

    public function store(): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        [$data, $v] = $this->validate();

        if (!Csrf::verify($data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/compagnies');
            return;
        }

        if ($previous = Idempotency::previous($data['_idempotency'] ?? null)) {
            Flash::success('Cette compagnie avait deja ete enregistree.');
            Flight::redirect($previous);
            return;
        }

        if ($v->fails()) {
            View::render('categories/form', ['title' => 'Nouvelle compagnie', 'category' => $data, 'errors' => $v->errors()]);
            return;
        }

        $id = Category::create($data);
        Idempotency::remember($data['_idempotency'] ?? null, '/compagnies/' . $id);
        Flash::success('Compagnie creee avec succes.');
        Flight::redirect('/compagnies/' . $id);
    }

    public function editForm($id): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        $id = (int) $id;
        $category = Category::find($id);
        if (!$category) {
            Flight::notFound();
            return;
        }
        View::render('categories/form', ['title' => 'Modifier la compagnie', 'category' => $category, 'errors' => []]);
    }

    public function update($id): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        $id = (int) $id;
        $category = Category::find($id);
        if (!$category) {
            Flight::notFound();
            return;
        }

        [$data, $v] = $this->validate();

        if (!Csrf::verify($data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/compagnies/' . $id . '/modifier');
            return;
        }

        if ($v->fails()) {
            View::render('categories/form', [
                'title' => 'Modifier la compagnie',
                'category' => array_merge($category, $data, ['id' => $id]),
                'errors' => $v->errors(),
            ]);
            return;
        }

        Category::update($id, $data);
        Flash::success('Compagnie mise a jour.');
        Flight::redirect('/compagnies/' . $id);
    }

    public function destroy($id): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        $id = (int) $id;

        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/compagnies');
            return;
        }

        $category = Category::find($id);
        if (!$category) {
            Flight::notFound();
            return;
        }

        if (Category::hasProducts($id)) {
            Flash::error('Impossible de supprimer : cette compagnie propose encore des trajets.');
            Flight::redirect('/compagnies/' . $id);
            return;
        }

        Category::delete($id);
        AuditLog::record('record_trashed', 'compagnies', $id, $category['name']);
        Flash::success('Compagnie placee dans la corbeille (restauration possible depuis la corbeille).');
        Flight::redirect('/compagnies');
    }

    private function validate(): array
    {
        $data = Flight::request()->data->getData();
        $v = Validator::make($data, [
            'name' => 'required|max:100',
            'description' => 'max:255',
        ]);
        return [$data, $v];
    }
}
