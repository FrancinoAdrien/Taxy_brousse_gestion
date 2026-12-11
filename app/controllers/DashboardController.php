<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Middleware;
use App\Core\View;
use App\Models\Order;
use App\Models\OrderLine;

class DashboardController
{
    public function index(): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);

        $pdo = Database::getConnection();

        $totalCustomers = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
        $totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $totalRevenue = (float) $pdo->query(
            "SELECT COALESCE(SUM(ol.quantity * ol.unit_price), 0) FROM order_lines ol
             JOIN orders o ON o.id = ol.order_id WHERE o.status != 'annulee'"
        )->fetchColumn();
        $upcomingTravels = (int) $pdo->query(
            "SELECT COUNT(*) FROM orders WHERE travel_date >= date('now') AND status != 'annulee'"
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
        ]);
    }
}
