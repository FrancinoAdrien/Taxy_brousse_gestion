<?php

namespace App\Controllers;

use App\Core\Middleware;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\User;
use Flight;

/** Ecran /admin/journal (niveau 3), reserve a l'administrateur. */
class AuditLogController
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        Middleware::requireRole(['administrateur']);

        $query = Flight::request()->query;
        $page = max(1, (int) ($query['page'] ?? 1));
        $filters = [
            'action' => array_key_exists((string) ($query['action'] ?? ''), AuditLog::LABELS) ? (string) $query['action'] : '',
            'user_id' => (int) ($query['utilisateur'] ?? 0) ?: null,
            'date_from' => $this->validDate($query['du'] ?? ''),
            'date_to' => $this->validDate($query['au'] ?? ''),
        ];

        View::render('audit/index', [
            'title' => 'Journal des actions sensibles',
            'result' => AuditLog::paginate($page, self::PER_PAGE, $filters),
            'filters' => $filters,
            'actions' => AuditLog::LABELS,
            'users' => User::all(),
        ]);
    }

    private function validDate($value): string
    {
        $value = (string) $value;
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }
}
