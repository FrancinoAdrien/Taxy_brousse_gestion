<?php

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;

/**
 * Journal des actions sensibles (niveau 3).
 * Regle : ne jamais y ecrire de mot de passe, de hash ni de jeton.
 */
class AuditLog
{
    /** Libelles lisibles des actions journalisees. */
    public const LABELS = [
        'login_failed' => 'Connexion echouee',
        'password_reset_requested' => 'Demande de reinitialisation du mot de passe',
        'password_reset_completed' => 'Mot de passe reinitialise',
        'email_verification_sent' => 'Lien de verification d\'e-mail envoye',
        'email_verified' => 'Adresse e-mail verifiee',
        'role_changed' => 'Changement de role',
        'user_deleted' => 'Compte supprime',
        'record_trashed' => 'Mise a la corbeille',
        'record_restored' => 'Restauration depuis la corbeille',
        'record_purged' => 'Suppression definitive',
        'order_status_changed' => 'Changement de statut d\'une reservation',
        'preferences_updated' => 'Preferences modifiees',
    ];

    public static function record(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $details = null,
        ?int $userId = null
    ): void {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at)
             VALUES (:user_id, :action, :entity_type, :entity_id, :details, :ip, CURRENT_TIMESTAMP)'
        );
        $stmt->execute([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details !== null ? mb_substr($details, 0, 500) : null,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    /**
     * Nombre d'actions recentes pour une meme cible (limitation des demandes).
     * $column est limite a une liste blanche (jamais une valeur venant de l'utilisateur).
     */
    public static function countRecent(string $action, string $column, $value, int $minutes): int
    {
        if (!in_array($column, ['entity_id', 'ip_address', 'user_id'], true)) {
            throw new \InvalidArgumentException('Colonne non autorisee');
        }
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM audit_logs
             WHERE action = :action AND $column = :value
               AND created_at >= datetime('now', :since)"
        );
        $stmt->execute(['action' => $action, 'value' => $value, 'since' => '-' . $minutes . ' minutes']);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array{action?: string, user_id?: int|null, date_from?: string, date_to?: string} $filters
     */
    public static function paginate(int $page, int $perPage, array $filters = []): array
    {
        $pdo = Database::getConnection();
        $offset = max(0, ($page - 1) * $perPage);

        $conditions = [];
        $params = [];
        if (!empty($filters['action'])) {
            $conditions[] = 'a.action = :action';
            $params['action'] = $filters['action'];
        }
        if (!empty($filters['user_id'])) {
            $conditions[] = 'a.user_id = :user_id';
            $params['user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'date(a.created_at) >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'date(a.created_at) <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs a $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT a.*, u.name AS user_name, u.email AS user_email
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             $where
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue('limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int) max(1, ceil($total / $perPage)),
        ];
    }
}
