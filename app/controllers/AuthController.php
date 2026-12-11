<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Mailer;
use App\Core\Middleware;
use App\Core\Validator;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\User;
use Flight;

class AuthController
{
    /** Limites des demandes de reinitialisation (fenetre glissante de 15 minutes). */
    private const RESET_WINDOW_MINUTES = 15;
    private const RESET_MAX_PER_ACCOUNT = 3;
    private const RESET_MAX_PER_IP = 10;

    /** Limite des renvois du lien de verification d'e-mail. */
    private const VERIFY_WINDOW_MINUTES = 15;
    private const VERIFY_MAX_PER_ACCOUNT = 3;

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

        $userId = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => Auth::hashPassword($data['password']),
            'role' => 'utilisateur',
        ]);

        // Niveau 3 : lien de verification envoye a l'inscription.
        self::sendVerificationLink($userId, $data['name'], $data['email'], null);

        Flash::success('Compte cree. Un lien de verification a ete envoye a ' . $data['email']
            . ' : cliquez dessus pour activer l\'acces complet. Vous pouvez deja vous connecter.');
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

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';
        $tooManyFromIp = AuditLog::countRecent('password_reset_requested', 'ip_address', $ip, self::RESET_WINDOW_MINUTES)
            >= self::RESET_MAX_PER_IP;
        $tooManyForAccount = $user && AuditLog::countRecent(
            'password_reset_requested', 'entity_id', (int) $user['id'], self::RESET_WINDOW_MINUTES
        ) >= self::RESET_MAX_PER_ACCOUNT;

        if ($tooManyFromIp || $tooManyForAccount) {
            // Limite atteinte : aucun e-mail n'est envoye, mais le message affiche reste identique
            // (sinon on revelerait qu'un compte existe pour cette adresse).
            AuditLog::record('password_reset_requested', $user ? 'user' : null, $user ? (int) $user['id'] : null,
                'Limite atteinte : aucun e-mail envoye', null);
        } else {
            AuditLog::record('password_reset_requested', $user ? 'user' : null, $user ? (int) $user['id'] : null,
                $user ? 'Lien envoye' : 'Adresse sans compte', null);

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
            }
        }

        // Message strictement identique dans tous les cas (compte existant ou non, limite atteinte ou non).
        // En mode debug, le lien n'est plus affiche a l'ecran : il est ecrit dans storage/logs/mail.log.
        Flash::success("Si un compte existe pour cette adresse, un e-mail de reinitialisation vient d'etre envoye.");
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
        AuditLog::record('password_reset_completed', 'user', (int) $user['id'], null, (int) $user['id']);

        Flash::success('Mot de passe reinitialise. Vous pouvez vous connecter.');
        Flight::redirect('/connexion');
    }

    /** GET /verifier-email/@token : confirme l'adresse (inscription ou changement d'adresse). */
    public function verifyEmail($token): void
    {
        $user = User::findByValidEmailTokenHash(hash('sha256', (string) $token));
        if (!$user) {
            Flash::error('Ce lien de verification est invalide ou a expire. Connectez-vous puis demandez un nouveau lien depuis votre profil.');
            Flight::redirect(Auth::check() ? '/profil' : '/connexion');
            return;
        }

        $newEmail = $user['pending_email'];
        if ($newEmail !== null && User::emailExists($newEmail, (int) $user['id'])) {
            Flash::error('Cette adresse e-mail est deja utilisee par un autre compte.');
            Flight::redirect(Auth::check() ? '/profil' : '/connexion');
            return;
        }

        User::confirmEmail((int) $user['id']);
        AuditLog::record('email_verified', 'user', (int) $user['id'],
            $newEmail !== null ? 'Nouvelle adresse confirmee : ' . $newEmail : 'Adresse confirmee : ' . $user['email'],
            (int) $user['id']);

        Flash::success('Adresse e-mail verifiee. Merci !');
        Flight::redirect(Auth::check() ? '/' : '/connexion');
    }

    /** POST /verifier-email/renvoyer : renvoie le lien (adresse actuelle ou adresse en attente). */
    public function resendVerification(): void
    {
        Middleware::requireAuth();
        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/profil');
            return;
        }

        $user = Auth::user();
        if (!empty($user['email_verified_at']) && $user['pending_email'] === null) {
            Flash::success('Votre adresse e-mail est deja verifiee.');
            Flight::redirect('/profil');
            return;
        }

        if (AuditLog::countRecent('email_verification_sent', 'entity_id', (int) $user['id'], self::VERIFY_WINDOW_MINUTES)
            >= self::VERIFY_MAX_PER_ACCOUNT) {
            Flash::error('Trop de demandes rapprochees. Reessayez dans quelques minutes.');
            Flight::redirect('/profil');
            return;
        }

        $target = $user['pending_email'] ?? $user['email'];
        self::sendVerificationLink((int) $user['id'], $user['name'], $target, $user['pending_email']);
        Flash::success('Un nouveau lien de verification a ete envoye a ' . $target . '.');
        Flight::redirect('/profil');
    }

    /**
     * Cree un jeton de verification (stocke hache, valable 24 h) et envoie le lien a $toEmail.
     * Reutilise par ProfileController lors d'un changement d'adresse.
     */
    public static function sendVerificationLink(int $userId, string $name, string $toEmail, ?string $pendingEmail): void
    {
        $config = require __DIR__ . '/../config/config.php';
        $token = bin2hex(random_bytes(32));
        User::setEmailToken($userId, hash('sha256', $token), $pendingEmail);

        $link = rtrim($config['app']['url'], '/') . '/verifier-email/' . $token;
        $html = '<p>Bonjour ' . htmlspecialchars($name) . ',</p>'
            . '<p>Cliquez sur ce lien pour confirmer votre adresse e-mail (valable 24 heures) :</p>'
            . '<p><a href="' . htmlspecialchars($link) . '">' . htmlspecialchars($link) . '</a></p>'
            . "<p>Si vous n'etes pas a l'origine de cette demande, ignorez ce message.</p>";
        Mailer::send($toEmail, $name, 'Verification de votre adresse e-mail', $html);

        AuditLog::record('email_verification_sent', 'user', $userId, 'Lien envoye a : ' . $toEmail, $userId);
    }
}
