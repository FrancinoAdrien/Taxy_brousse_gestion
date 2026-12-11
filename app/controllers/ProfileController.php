<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Middleware;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;
use Flight;

class ProfileController
{
    public function show(): void
    {
        Middleware::requireAuth();
        View::render('profile/show', [
            'title' => 'Mon profil',
            'user' => Auth::user(),
        ]);
    }

    public function updateProfile(): void
    {
        Middleware::requireAuth();
        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/profil');
            return;
        }

        $data = Flight::request()->data->getData();
        $v = Validator::make($data, [
            'name' => 'required|max:100',
            'email' => 'required|email|max:150',
        ]);

        $emailChanged = $data['email'] !== Auth::user()['email'];
        if ($emailChanged) {
            if (User::emailExists($data['email'], Auth::id())) {
                Flash::error('Cette adresse e-mail est deja utilisee.');
                Flight::redirect('/profil');
                return;
            }
            $currentPassword = (string) ($data['current_password'] ?? '');
            $fullUser = User::findByEmail(Auth::user()['email']);
            if ($currentPassword === '' || !password_verify($currentPassword, $fullUser['password_hash'])) {
                Flash::error('Mot de passe actuel requis pour changer l\'adresse e-mail.');
                Flight::redirect('/profil');
                return;
            }
        }

        if ($v->fails()) {
            Flash::error('Veuillez corriger les erreurs du formulaire.');
            Flight::redirect('/profil');
            return;
        }

        User::updateProfile(Auth::id(), $data['name'], $data['email']);
        $_SESSION['user_name'] = $data['name'];
        Flash::success('Profil mis a jour.');
        Flight::redirect('/profil');
    }

    public function updatePassword(): void
    {
        Middleware::requireAuth();
        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/profil');
            return;
        }

        $data = Flight::request()->data->getData();
        $v = Validator::make($data, [
            'current_password' => 'required',
            'new_password' => 'required|min:8',
        ]);

        if ($v->fails()) {
            Flash::error('Veuillez corriger les erreurs du formulaire.');
            Flight::redirect('/profil');
            return;
        }

        $fullUser = User::findByEmail(Auth::user()['email']);
        if (!password_verify($data['current_password'], $fullUser['password_hash'])) {
            Flash::error('Mot de passe actuel incorrect.');
            Flight::redirect('/profil');
            return;
        }

        User::updatePassword(Auth::id(), Auth::hashPassword($data['new_password']));
        Flash::success('Mot de passe modifie.');
        Flight::redirect('/profil');
    }
}
