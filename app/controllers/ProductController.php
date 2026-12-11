<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Middleware;
use App\Core\Validator;
use App\Core\View;
use App\Models\Category;
use App\Models\Product;
use Flight;

class ProductController
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);

        $page = max(1, (int) (Flight::request()->query['page'] ?? 1));
        $search = trim((string) (Flight::request()->query['q'] ?? ''));
        $categoryId = Flight::request()->query['categorie'] ?? '';
        $categoryId = $categoryId !== '' ? (int) $categoryId : null;

        View::render('products/index', [
            'title' => 'Trajets',
            'result' => Product::paginate($page, self::PER_PAGE, $search, $categoryId),
            'search' => $search,
            'categoryId' => $categoryId,
            'categories' => Category::all(),
        ]);
    }

    public function show($id): void
    {
        Middleware::requireRole(['utilisateur', 'gestionnaire', 'administrateur']);
        $id = (int) $id;
        $product = Product::find($id);
        if (!$product) {
            Flight::notFound();
            return;
        }
        View::render('products/show', ['title' => $product['name'], 'product' => $product]);
    }

    public function createForm(): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        View::render('products/form', [
            'title' => 'Nouveau trajet',
            'product' => null,
            'errors' => [],
            'categories' => Category::all(),
        ]);
    }

    public function store(): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        [$data, $v] = $this->validate();

        if (!Csrf::verify($data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/trajets');
            return;
        }

        if ($v->fails()) {
            View::render('products/form', [
                'title' => 'Nouveau trajet', 'product' => $data, 'errors' => $v->errors(), 'categories' => Category::all(),
            ]);
            return;
        }

        $data['is_active'] = isset($data['is_active']);
        $id = Product::create($data);
        Flash::success('Trajet cree avec succes.');
        Flight::redirect('/trajets/' . $id);
    }

    public function editForm($id): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        $id = (int) $id;
        $product = Product::find($id);
        if (!$product) {
            Flight::notFound();
            return;
        }
        View::render('products/form', [
            'title' => 'Modifier le trajet', 'product' => $product, 'errors' => [], 'categories' => Category::all(),
        ]);
    }

    public function update($id): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        $id = (int) $id;
        $product = Product::find($id);
        if (!$product) {
            Flight::notFound();
            return;
        }

        [$data, $v] = $this->validate();

        if (!Csrf::verify($data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/trajets/' . $id . '/modifier');
            return;
        }

        if ($v->fails()) {
            View::render('products/form', [
                'title' => 'Modifier le trajet',
                'product' => array_merge($product, $data, ['id' => $id]),
                'errors' => $v->errors(),
                'categories' => Category::all(),
            ]);
            return;
        }

        $data['is_active'] = isset($data['is_active']);
        Product::update($id, $data);
        Flash::success('Trajet mis a jour.');
        Flight::redirect('/trajets/' . $id);
    }

    public function destroy($id): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        $id = (int) $id;

        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/trajets');
            return;
        }

        if (!Product::find($id)) {
            Flight::notFound();
            return;
        }

        if (Product::hasOrderLines($id)) {
            Flash::error('Impossible de supprimer : ce trajet a des reservations enregistrees.');
            Flight::redirect('/trajets/' . $id);
            return;
        }

        Product::delete($id);
        Flash::success('Trajet supprime.');
        Flight::redirect('/trajets');
    }

    private function validate(): array
    {
        $data = Flight::request()->data->getData();
        $v = Validator::make($data, [
            'category_id' => 'required|integer',
            'name' => 'required|max:150',
            'departure_city' => 'required|max:100',
            'arrival_city' => 'required|max:100',
            'price' => 'required|numeric',
            'duration_minutes' => 'required|integer',
            'departure_time' => 'required',
            'seats_available' => 'required|integer',
        ]);
        return [$data, $v];
    }
}
