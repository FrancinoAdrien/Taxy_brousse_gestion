<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Middleware;
use App\Core\Validator;
use App\Core\View;
use App\Models\AuditLog;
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

        // Le nom est mis a jour immediatement ; une nouvelle adresse e-mail ne remplace l'ancienne
        // qu'apres confirmation par le lien envoye a la nouvelle adresse (niveau 3).
        User::updateName(Auth::id(), $data['name']);
        $_SESSION['user_name'] = $data['name'];

        if ($emailChanged) {
            AuthController::sendVerificationLink(Auth::id(), $data['name'], $data['email'], $data['email']);
            Flash::success('Profil mis a jour. Un lien de confirmation a ete envoye a ' . $data['email']
                . ' ; votre adresse actuelle reste utilisee jusqu\'a la confirmation.');
        } else {
            Flash::success('Profil mis a jour.');
        }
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

    /** POST /profil/preferences : langue et notifications, enregistrees en base (niveau 3). */
    public function updatePreferences(): void
    {
        Middleware::requireAuth();
        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/profil');
            return;
        }

        $data = Flight::request()->data->getData();
        $v = Validator::make($data, ['locale' => 'required|in:fr,en']);
        if ($v->fails()) {
            Flash::error('Langue non prise en charge.');
            Flight::redirect('/profil');
            return;
        }

        $notifications = isset($data['notifications_enabled']);
        User::updatePreferences(Auth::id(), $data['locale'], $notifications);
        $_SESSION['locale'] = $data['locale'];
        AuditLog::record('preferences_updated', 'user', Auth::id(),
            'Langue : ' . $data['locale'] . ', notifications : ' . ($notifications ? 'oui' : 'non'));

        Flash::success($data['locale'] === 'en' ? 'Preferences saved.' : 'Preferences enregistrees.');
        Flight::redirect('/profil');
    }
}
