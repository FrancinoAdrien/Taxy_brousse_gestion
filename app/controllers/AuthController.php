<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Mailer;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;
use Flight;

class AuthController
{
    public function showRegister(): void
    {
        if (Auth::check()) {
            Flight::redirect('/');
            return;
        }
        View::render('auth/register', ['title' => 'Inscription'], 'layouts/auth');
    }

    public function register(): void
    {
        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/inscription');
            return;
        }

        $data = Flight::request()->data->getData();
        $v = Validator::make($data, [
            'name' => 'required|max:100',
            'email' => 'required|email|max:150',
            'password' => 'required|min:8',
        ]);

        if (User::emailExists($data['email'] ?? '')) {
            Flash::error('Cette adresse e-mail est deja utilisee.');
            Flight::redirect('/inscription');
            return;
        }

        if ($v->fails()) {
            Flash::error('Veuillez corriger les erreurs du formulaire.');
            Flight::redirect('/inscription');
            return;
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => Auth::hashPassword($data['password']),
            'role' => 'utilisateur',
        ]);

        Flash::success('Compte cree avec succes. Vous pouvez vous connecter.');
        Flight::redirect('/connexion');
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            Flight::redirect('/');
            return;
        }
        View::render('auth/login', ['title' => 'Connexion'], 'layouts/auth');
    }

    public function login(): void
    {
        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/connexion');
            return;
        }

        $email = trim(Flight::request()->data['email'] ?? '');
        $password = (string) (Flight::request()->data['password'] ?? '');

        if (!Auth::attempt($email, $password)) {
            Flash::error('Identifiants incorrects.');
            Flight::redirect('/connexion');
            return;
        }

        Flash::success('Bienvenue !');
        Flight::redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        Flight::redirect('/connexion');
    }

    public function forgotPasswordForm(): void
    {
        if (Auth::check()) {
            Flight::redirect('/');
            return;
        }
        View::render('auth/forgot-password', ['title' => 'Mot de passe oublie'], 'layouts/auth');
    }

    public function forgotPassword(): void
    {
        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        $email = trim(Flight::request()->data['email'] ?? '');
        $config = require __DIR__ . '/../config/config.php';
        $user = $email !== '' ? User::findByEmail($email) : null;

        $debugLink = null;
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            User::setResetToken((int) $user['id'], $hash);

            $link = rtrim($config['app']['url'], '/') . '/reinitialiser-mot-de-passe/' . $token;
            $html = '<p>Bonjour ' . htmlspecialchars($user['name']) . ',</p>'
                . '<p>Cliquez sur ce lien pour choisir un nouveau mot de passe (valable 1 heure) :</p>'
                . '<p><a href="' . htmlspecialchars($link) . '">' . htmlspecialchars($link) . '</a></p>'
                . "<p>Si vous n'etes pas a l'origine de cette demande, ignorez ce message.</p>";
            Mailer::send($user['email'], $user['name'], 'Reinitialisation de votre mot de passe', $html);

            if ($config['app']['debug']) {
                $debugLink = $link;
            }
        }

        $message = "Si un compte existe pour cette adresse, un e-mail de reinitialisation vient d'etre envoye.";
        if ($debugLink) {
            $message .= ' [Mode debug - lien : ' . $debugLink . ']';
        }
        Flash::success($message);
        Flight::redirect('/connexion');
    }

    public function resetPasswordForm($token): void
    {
        $hash = hash('sha256', (string) $token);
        if (!User::findByValidResetTokenHash($hash)) {
            Flash::error('Ce lien de reinitialisation est invalide ou a expire.');
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }
        View::render('auth/reset-password', ['title' => 'Nouveau mot de passe', 'token' => $token], 'layouts/auth');
    }

    public function resetPassword($token): void
    {
        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/reinitialiser-mot-de-passe/' . $token);
            return;
        }

        $hash = hash('sha256', (string) $token);
        $user = User::findByValidResetTokenHash($hash);
        if (!$user) {
            Flash::error('Ce lien de reinitialisation est invalide ou a expire.');
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        $data = Flight::request()->data->getData();
        $v = Validator::make($data, ['password' => 'required|min:8']);
        if ($v->fails() || ($data['password'] ?? '') !== ($data['password_confirmation'] ?? '')) {
            Flash::error('Le mot de passe doit contenir au moins 8 caracteres et la confirmation doit correspondre.');
            Flight::redirect('/reinitialiser-mot-de-passe/' . $token);
            return;
        }

        User::updatePassword((int) $user['id'], Auth::hashPassword($data['password']));
        User::clearResetToken((int) $user['id']);

        Flash::success('Mot de passe reinitialise. Vous pouvez vous connecter.');
        Flight::redirect('/connexion');
    }
}
