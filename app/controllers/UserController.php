<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Middleware;
use App\Core\View;
use App\Models\User;
use Flight;

class UserController
{
    public function index(): void
    {
        Middleware::requireRole(['administrateur']);
        View::render('users/index', ['title' => 'Comptes utilisateurs', 'users' => User::all()]);
    }

    public function updateRole($id): void
    {
        Middleware::requireRole(['administrateur']);
        $id = (int) $id;

        $data = Flight::request()->data->getData();
        if (!Csrf::verify($data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/comptes');
            return;
        }

        $role = $data['role'] ?? '';
        if (!in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
            Flash::error('Role invalide.');
            Flight::redirect('/comptes');
            return;
        }

        if ($id === Auth::id() && $role !== 'administrateur') {
            Flash::error('Vous ne pouvez pas retirer vos propres droits administrateur.');
            Flight::redirect('/comptes');
            return;
        }

        if (!User::find($id)) {
            Flight::notFound();
            return;
        }

        User::updateRole($id, $role);
        Flash::success('Role mis a jour.');
        Flight::redirect('/comptes');
    }

    public function destroy($id): void
    {
        Middleware::requireRole(['administrateur']);
        $id = (int) $id;

        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/comptes');
            return;
        }

        if ($id === Auth::id()) {
            Flash::error('Vous ne pouvez pas supprimer votre propre compte.');
            Flight::redirect('/comptes');
            return;
        }

        if (!User::find($id)) {
            Flight::notFound();
            return;
        }

        User::delete($id);
        Flash::success('Compte supprime.');
        Flight::redirect('/comptes');
    }
}
