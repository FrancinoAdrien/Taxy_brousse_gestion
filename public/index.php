<?php

/**
 * Front controller FlightPHP. Toutes les requetes HTTP passent par ce fichier
 * (voir .htaccess / configuration du serveur), qui charge l'autoload, la config,
 * demarre la session puis declare les routes vers les controleurs.
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Controllers\ProfileController;
use App\Controllers\TrashController;
use App\Controllers\UserController;
use App\Core\Auth;
use App\Core\View;

$config = require __DIR__ . '/../app/config/config.php';

if (file_exists(__DIR__ . '/../.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    $config = require __DIR__ . '/../app/config/config.php';
}

if ($config['app']['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

session_name($config['session']['name']);
session_start();

// Instances uniques des controleurs (routes composees explicitement, sans magie).
$auth = new AuthController();
$profile = new ProfileController();
$dashboard = new DashboardController();
$customers = new CustomerController();
$categories = new CategoryController();
$products = new ProductController();
$orders = new OrderController();
$users = new UserController();
$trash = new TrashController();
$journal = new AuditLogController();

// --- Accueil : redirige selon le role (pas de tableau de bord pour un simple agent) ---
Flight::route('GET /', function () use ($dashboard) {
    if (!Auth::check()) {
        Flight::redirect('/connexion');
        return;
    }
    if (Auth::hasRole(['gestionnaire', 'administrateur'])) {
        Flight::redirect('/tableau-de-bord');
        return;
    }
    Flight::redirect('/reservations');
});

// --- Authentification ---
Flight::route('GET /inscription', [$auth, 'showRegister']);
Flight::route('POST /inscription', [$auth, 'register']);
Flight::route('GET /connexion', [$auth, 'showLogin']);
Flight::route('POST /connexion', [$auth, 'login']);
Flight::route('POST /deconnexion', [$auth, 'logout']);
Flight::route('GET /mot-de-passe-oublie', [$auth, 'forgotPasswordForm']);
Flight::route('POST /mot-de-passe-oublie', [$auth, 'forgotPassword']);
Flight::route('GET /reinitialiser-mot-de-passe/@token:[a-f0-9]{64}', [$auth, 'resetPasswordForm']);
Flight::route('POST /reinitialiser-mot-de-passe/@token:[a-f0-9]{64}', [$auth, 'resetPassword']);
Flight::route('GET /verifier-email/@token:[a-f0-9]{64}', [$auth, 'verifyEmail']);
Flight::route('POST /verifier-email/renvoyer', [$auth, 'resendVerification']);

// --- Test de connexion au serveur (utilise par app.js avant chaque envoi de formulaire) ---
Flight::route('GET /ping', function () {
    header('Cache-Control: no-store');
    echo 'ok';
});

// --- Profil (tous les roles connectes) ---
Flight::route('GET /profil', [$profile, 'show']);
Flight::route('POST /profil', [$profile, 'updateProfile']);
Flight::route('POST /profil/mot-de-passe', [$profile, 'updatePassword']);
Flight::route('POST /profil/preferences', [$profile, 'updatePreferences']);

// --- Tableau de bord (gestionnaire, administrateur) ---
Flight::route('GET /tableau-de-bord', [$dashboard, 'index']);

// --- Clients ---
Flight::route('GET /clients', [$customers, 'index']);
Flight::route('GET /clients/nouveau', [$customers, 'createForm']);
Flight::route('POST /clients', [$customers, 'store']);
Flight::route('GET /clients/@id:[0-9]+', [$customers, 'show']);
Flight::route('GET /clients/@id:[0-9]+/modifier', [$customers, 'editForm']);
Flight::route('POST /clients/@id:[0-9]+', [$customers, 'update']);
Flight::route('POST /clients/@id:[0-9]+/supprimer', [$customers, 'destroy']);

// --- Compagnies (Category) ---
Flight::route('GET /compagnies', [$categories, 'index']);
Flight::route('GET /compagnies/nouvelle', [$categories, 'createForm']);
Flight::route('POST /compagnies', [$categories, 'store']);
Flight::route('GET /compagnies/@id:[0-9]+', [$categories, 'show']);
Flight::route('GET /compagnies/@id:[0-9]+/modifier', [$categories, 'editForm']);
Flight::route('POST /compagnies/@id:[0-9]+', [$categories, 'update']);
Flight::route('POST /compagnies/@id:[0-9]+/supprimer', [$categories, 'destroy']);

// --- Trajets (Product) ---
Flight::route('GET /trajets', [$products, 'index']);
Flight::route('GET /trajets/nouveau', [$products, 'createForm']);
Flight::route('POST /trajets', [$products, 'store']);
Flight::route('GET /trajets/@id:[0-9]+', [$products, 'show']);
Flight::route('GET /trajets/@id:[0-9]+/modifier', [$products, 'editForm']);
Flight::route('POST /trajets/@id:[0-9]+', [$products, 'update']);
Flight::route('POST /trajets/@id:[0-9]+/supprimer', [$products, 'destroy']);

// --- Reservations (Order + OrderLine) ---
Flight::route('GET /reservations', [$orders, 'index']);
Flight::route('GET /reservations/nouvelle', [$orders, 'createForm']);
Flight::route('POST /reservations', [$orders, 'store']);
Flight::route('GET /reservations/@id:[0-9]+', [$orders, 'show']);
Flight::route('POST /reservations/@id:[0-9]+/statut', [$orders, 'updateStatus']);
Flight::route('POST /reservations/@id:[0-9]+/supprimer', [$orders, 'destroy']);

// --- Comptes & droits (administrateur) ---
Flight::route('GET /comptes', [$users, 'index']);
Flight::route('POST /comptes/@id:[0-9]+/role', [$users, 'updateRole']);
Flight::route('POST /comptes/@id:[0-9]+/supprimer', [$users, 'destroy']);

// --- Corbeille (gestionnaire, administrateur ; suppression definitive : administrateur) ---
Flight::route('GET /corbeille', [$trash, 'index']);
Flight::route('POST /corbeille/@type:[a-z]+/@id:[0-9]+/restaurer', [$trash, 'restore']);
Flight::route('POST /corbeille/@type:[a-z]+/@id:[0-9]+/supprimer', [$trash, 'purge']);

// --- Journal des actions sensibles (administrateur) ---
Flight::route('GET /admin/journal', [$journal, 'index']);

// --- API REST (TP webservice) : routes /api/v1 et /api/v2 ---
require __DIR__ . '/../app/api/routes.php';

// --- Page introuvable (adresse inexistante) ---
Flight::map('notFound', function () {
    // Statut 404 fixe des deux facons : via la reponse Flight (sinon ecrase en 200 quand
    // notFound() est appele depuis une route existante, ex. /clients/9999) et via PHP
    // (adresse inconnue : la page est envoyee directement, hors reponse Flight).
    Flight::response()->status(404);
    http_response_code(404);
    View::render('errors/404', ['title' => 'Page introuvable']);
});

Flight::start();
