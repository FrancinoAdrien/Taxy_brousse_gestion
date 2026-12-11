<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Middleware;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Flight;

/**
 * Corbeille (niveau 3) : elements dont deleted_at est rempli.
 * Consultation et restauration : gestionnaire et administrateur.
 * Suppression definitive : administrateur uniquement.
 */
class TrashController
{
    /** Type d'element (dans l'adresse) => [classe du modele, libelle]. */
    private const TYPES = [
        'clients' => [Customer::class, 'Client'],
        'compagnies' => [Category::class, 'Compagnie'],
        'trajets' => [Product::class, 'Trajet'],
        'reservations' => [Order::class, 'Reservation'],
    ];

    public function index(): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);

        View::render('trash/index', [
            'title' => 'Corbeille',
            'customers' => Customer::trashed(),
            'categories' => Category::trashed(),
            'products' => Product::trashed(),
            'orders' => Order::trashed(),
            'canPurge' => Auth::hasRole(['administrateur']),
        ]);
    }

    public function restore($type, $id): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);
        [$model, $label, $id] = $this->resolve($type, $id);
        if ($model === null) {
            return;
        }

        $blocker = $model::restoreBlocker($id);
        if ($blocker !== null) {
            Flash::error('Restauration impossible : ' . $blocker);
            Flight::redirect('/corbeille');
            return;
        }

        $model::restore($id);
        AuditLog::record('record_restored', $type, $id, $label . ' #' . $id . ' restaure');
        Flash::success($label . ' restaure(e).');
        Flight::redirect('/corbeille');
    }

    public function purge($type, $id): void
    {
        Middleware::requireRole(['administrateur']);
        [$model, $label, $id] = $this->resolve($type, $id);
        if ($model === null) {
            return;
        }

        $blocker = method_exists($model, 'purgeBlocker') ? $model::purgeBlocker($id) : null;
        if ($blocker !== null) {
            Flash::error('Suppression definitive impossible : ' . $blocker);
            Flight::redirect('/corbeille');
            return;
        }

        $model::forceDelete($id);
        AuditLog::record('record_purged', $type, $id, $label . ' #' . $id . ' supprime(e) definitivement');
        Flash::success($label . ' supprime(e) definitivement.');
        Flight::redirect('/corbeille');
    }

    /**
     * Verifie le jeton CSRF, le type et l'existence de l'element dans la corbeille.
     * @return array{0: class-string|null, 1: string, 2: int}
     */
    private function resolve($type, $id): array
    {
        $id = (int) $id;
        if (!Csrf::verify(Flight::request()->data['_csrf'] ?? '')) {
            Flash::error('Jeton de securite invalide, veuillez reessayer.');
            Flight::redirect('/corbeille');
            return [null, '', $id];
        }
        if (!isset(self::TYPES[$type])) {
            Flight::notFound();
            return [null, '', $id];
        }
        [$model, $label] = self::TYPES[$type];
        if (!$model::findTrashed($id)) {
            Flight::notFound();
            return [null, '', $id];
        }
        return [$model, $label, $id];
    }
}
