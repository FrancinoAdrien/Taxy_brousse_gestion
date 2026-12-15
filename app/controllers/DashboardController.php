<?php

namespace App\Controllers;

use App\Core\Middleware;
use App\Core\View;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;

class DashboardController
{
    public function index(): void
    {
        Middleware::requireRole(['gestionnaire', 'administrateur']);

        // TP webservice, partie 1 : plus aucune requete SQL dans le controleur,
        // tout passe par les modeles (partages avec l'API).
        View::render('dashboard/index', [
            'title' => 'Tableau de bord',
            'totalCustomers' => Customer::countActive(),
            'totalOrders' => Order::countActive(),
            'totalRevenue' => Order::totalRevenue(),
            'upcomingTravels' => Order::countUpcoming(),
            'statusCounts' => Order::countByStatus(),
            'revenueByMonth' => Order::revenueLast6Months(),
            'topProducts' => OrderLine::topProducts(5),
            // Alertes (niveau 3), calculees en SQL.
            'lowSeatAlerts' => Product::lowSeatAlerts(),
            'lateOrders' => Order::countLate(),
        ]);
    }
}
