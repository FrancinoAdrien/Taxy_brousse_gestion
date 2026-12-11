<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Middleware;
use App\Core\View;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;

class DashboardController
{
    public function index(): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);

        $pdo = Database::getConnection();

        // Les elements dans la corbeille (deleted_at rempli) ne sont pas comptes.
        $totalCustomers = (int) $pdo->query('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL')->fetchColumn();
        $totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL')->fetchColumn();
        $totalRevenue = (float) $pdo->query(
            "SELECT COALESCE(SUM(ol.quantity * ol.unit_price), 0) FROM order_lines ol
             JOIN orders o ON o.id = ol.order_id WHERE o.status != 'annulee' AND o.deleted_at IS NULL"
        )->fetchColumn();
        $upcomingTravels = (int) $pdo->query(
            "SELECT COUNT(*) FROM orders WHERE travel_date >= date('now') AND status != 'annulee' AND deleted_at IS NULL"
        )->fetchColumn();

        View::render('dashboard/index', [
            'title' => 'Tableau de bord',
            'totalCustomers' => $totalCustomers,
            'totalOrders' => $totalOrders,
            'totalRevenue' => $totalRevenue,
            'upcomingTravels' => $upcomingTravels,
            'statusCounts' => Order::countByStatus(),
            'revenueByMonth' => Order::revenueLast6Months(),
            'topProducts' => OrderLine::topProducts(5),
            // Alertes (niveau 3), calculees en SQL.
            'lowSeatAlerts' => Product::lowSeatAlerts(),
            'lateOrders' => Order::countLate(),
        ]);
    }
}
