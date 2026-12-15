<?php

namespace App\Models;

use App\Core\Database;
use App\Core\Validator;

class Order
{
    public const STATUSES = ['en_attente', 'confirmee', 'annulee', 'terminee'];

    /**
     * Niveau 3 : transitions de statut autorisees et roles qui peuvent les effectuer.
     * annulee et terminee sont des etats finaux (aucune transition possible).
     */
    public const TRANSITIONS = [
        'en_attente' => [
            'confirmee' => ['utilisateur', 'gestionnaire', 'administrateur'],
            'annulee' => ['utilisateur', 'gestionnaire', 'administrateur'],
        ],
        'confirmee' => [
            'terminee' => ['utilisateur', 'gestionnaire', 'administrateur'],
            'annulee' => ['gestionnaire', 'administrateur'],
        ],
        'annulee' => [],
        'terminee' => [],
    ];

    /** Statuts encore "ouverts" : une reservation dont la date est passee dans ces statuts est en retard. */
    public const OPEN_STATUSES = ['en_attente', 'confirmee'];

    /** Statuts que le role donne peut choisir a partir du statut actuel. */
    public static function allowedNextStatuses(string $from, ?string $role): array
    {
        $next = [];
        foreach (self::TRANSITIONS[$from] ?? [] as $to => $roles) {
            if ($role !== null && in_array($role, $roles, true)) {
                $next[] = $to;
            }
        }
        return $next;
    }

    /**
     * @param array{trajet?: int|null, date?: string, retard?: bool} $filters filtres supplementaires (niveau 3)
     */
    public static function paginate(int $page, int $perPage, string $search = '', ?string $status = null, array $filters = []): array
    {
        $pdo = Database::getConnection();
        $offset = max(0, ($page - 1) * $perPage);

        $conditions = ['o.deleted_at IS NULL'];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(cu.first_name LIKE :s OR cu.last_name LIKE :s)';
            $params['s'] = "%$search%";
        }
        if ($status !== null && $status !== '') {
            $conditions[] = 'o.status = :status';
            $params['status'] = $status;
        }
        if (!empty($filters['trajet'])) {
            $conditions[] = 'EXISTS (SELECT 1 FROM order_lines f WHERE f.order_id = o.id AND f.product_id = :trajet)';
            $params['trajet'] = (int) $filters['trajet'];
        }
        if (!empty($filters['date'])) {
            $conditions[] = 'o.travel_date = :travel_date';
            $params['travel_date'] = $filters['date'];
        }
        if (!empty($filters['retard'])) {
            $conditions[] = "o.travel_date < date('now') AND o.status IN ('en_attente', 'confirmee')";
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);

        $countSql = "SELECT COUNT(*) FROM orders o JOIN customers cu ON cu.id = o.customer_id $where";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT o.*, cu.first_name, cu.last_name,
                       (SELECT COALESCE(SUM(ol.quantity * ol.unit_price), 0) FROM order_lines ol WHERE ol.order_id = o.id) AS total_amount
                FROM orders o
                JOIN customers cu ON cu.id = o.customer_id
                $where
                ORDER BY o.travel_date DESC, o.id DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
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

    /** Toutes les reservations actives (meme requete que la liste paginee, sans limite). */
    public static function all(string $search = '', ?string $status = null): array
    {
        return self::paginate(1, PHP_INT_MAX, $search, $status)['data'];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT o.*, cu.first_name, cu.last_name, cu.phone, u.name AS agent_name,
                    (SELECT COALESCE(SUM(ol.quantity * ol.unit_price), 0) FROM order_lines ol WHERE ol.order_id = o.id) AS total_amount
             FROM orders o
             JOIN customers cu ON cu.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             WHERE o.id = :id AND o.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function lines(int $orderId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT ol.*, p.name AS product_name, p.departure_city, p.arrival_city
             FROM order_lines ol
             JOIN products p ON p.id = ol.product_id
             WHERE ol.order_id = :id'
        );
        $stmt->execute(['id' => $orderId]);
        return $stmt->fetchAll();
    }

    /**
     * Cree une reservation.
     * @param array $lines [['product_id' => int, 'quantity' => int, 'unit_price' => float], ...]
     */
    public static function createWithLines(array $order, array $lines): int
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO orders (customer_id, user_id, travel_date, status, created_at, updated_at)
                 VALUES (:customer_id, :user_id, :travel_date, :status, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
            );
            $stmt->execute([
                'customer_id' => $order['customer_id'],
                'user_id' => $order['user_id'],
                'travel_date' => $order['travel_date'],
                'status' => $order['status'],
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $lineStmt = $pdo->prepare(
                'INSERT INTO order_lines (order_id, product_id, quantity, unit_price, created_at)
                 VALUES (:order_id, :product_id, :quantity, :unit_price, CURRENT_TIMESTAMP)'
            );
            foreach ($lines as $line) {
                $lineStmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                ]);
            }

            // Premiere entree de l'historique : creation de la reservation.
            self::addHistory($orderId, null, $order['status'], $order['user_id']);

            $pdo->commit();
            return $orderId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Change le statut et enregistre automatiquement l'historique (meme transaction).
     * $oldStatus et $userId sont optionnels pour rester compatible avec l'appel existant.
     */
    public static function updateStatus(int $id, string $status, ?string $oldStatus = null, ?int $userId = null): void
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            if ($oldStatus === null) {
                $current = $pdo->prepare('SELECT status FROM orders WHERE id = :id');
                $current->execute(['id' => $id]);
                $oldStatus = $current->fetchColumn() ?: null;
            }
            $stmt = $pdo->prepare(
                'UPDATE orders SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
            );
            $stmt->execute(['status' => $status, 'id' => $id]);
            self::addHistory($id, $oldStatus, $status, $userId);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Modifie le client et la date de voyage (le statut passe par updateStatus pour garder l'historique). */
    public static function updateDetails(int $id, int $customerId, string $travelDate): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE orders SET customer_id = :customer_id, travel_date = :travel_date, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute(['customer_id' => $customerId, 'travel_date' => $travelDate, 'id' => $id]);
    }

    /**
     * Validation commune (TP webservice, partie 5) : appelee par le formulaire web ET par
     * l'API (v1 et v2). Une regle modifiee ici s'applique partout.
     *
     * Cles attendues (noms internes) : customer_id, travel_date, et selon le cas
     * lines ([['product_id', 'quantity'], ...]) a la creation, status a la modification.
     *
     * @return array<string, string> champ => message (vide si tout est valide)
     */
    public static function validate(array $data, bool $creation = true): array
    {
        $errors = [];
        // Un tableau ou un objet JSON a la place d'une valeur simple est refuse d'emblee.
        foreach (['customer_id', 'travel_date', 'status'] as $field) {
            if (isset($data[$field]) && !is_scalar($data[$field])) {
                $errors[$field] = 'valeur simple attendue';
                unset($data[$field]);
            }
        }

        if (!isset($errors['customer_id'])) {
            foreach (Validator::make($data, ['customer_id' => 'required|integer'])->errors() as $field => $messages) {
                $errors[$field] = $messages[0] === 'Ce champ est obligatoire.' ? 'obligatoire' : 'entier attendu';
            }
            if (!isset($errors['customer_id']) && !Customer::find((int) $data['customer_id'])) {
                $errors['customer_id'] = 'client introuvable';
            }
        }

        $date = (string) ($data['travel_date'] ?? '');
        if (isset($errors['travel_date'])) {
            // deja refuse (valeur non simple)
        } elseif ($date === '') {
            $errors['travel_date'] = 'obligatoire';
        } elseif (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $errors['travel_date'] = 'date au format AAAA-MM-JJ attendue';
        }

        if ($creation) {
            $lines = $data['lines'] ?? null;
            if (!is_array($lines) || $lines === []) {
                $errors['lines'] = 'au moins un trajet est obligatoire';
            } else {
                foreach ($lines as $line) {
                    if (!is_array($line)) {
                        $errors['lines'] = 'chaque ligne doit indiquer un trajet et un nombre de places';
                        break;
                    }
                    $productId = $line['product_id'] ?? null;
                    $quantity = $line['quantity'] ?? null;
                    if (filter_var($productId, FILTER_VALIDATE_INT) === false || !Product::find((int) $productId)) {
                        $errors['lines'] = 'trajet ' . (is_scalar($productId) ? $productId : '?') . ' introuvable';
                        break;
                    }
                    if (filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                        $errors['lines'] = 'nombre de places entier positif attendu';
                        break;
                    }
                }
            }
        } elseif (!isset($errors['status'])) {
            $status = $data['status'] ?? '';
            if ($status === '' || $status === null) {
                $errors['status'] = 'obligatoire';
            } elseif (!in_array($status, self::STATUSES, true)) {
                $errors['status'] = 'valeur parmi ' . implode(', ', self::STATUSES) . ' attendue';
            }
        }

        return $errors;
    }

    /**
     * Lignes pretes a enregistrer : le prix unitaire est copie depuis le trajet.
     * @param array $lines [['product_id' => int, 'quantity' => int], ...]
     */
    public static function prepareLines(array $lines): array
    {
        $prepared = [];
        foreach ($lines as $line) {
            $product = Product::find((int) $line['product_id']);
            if (!$product) {
                continue;
            }
            $prepared[] = [
                'product_id' => (int) $line['product_id'],
                'quantity' => max(1, (int) $line['quantity']),
                'unit_price' => $product['price'],
            ];
        }
        return $prepared;
    }

    /**
     * Controle d'une transition de statut pour un role.
     * @return string|null null si permise, 'role' si un autre role pourrait la faire, 'interdite' sinon
     */
    public static function transitionRefusal(string $from, string $to, ?string $role): ?string
    {
        if ($from === $to || in_array($to, self::allowedNextStatuses($from, $role), true)) {
            return null;
        }
        return isset(self::TRANSITIONS[$from][$to]) ? 'role' : 'interdite';
    }

    private static function addHistory(int $orderId, ?string $oldStatus, string $newStatus, ?int $userId): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
             VALUES (:order_id, :old, :new, :user_id, CURRENT_TIMESTAMP)'
        );
        $stmt->execute(['order_id' => $orderId, 'old' => $oldStatus, 'new' => $newStatus, 'user_id' => $userId]);
    }

    /** Historique chronologique des statuts d'une reservation. */
    public static function history(int $orderId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT h.*, u.name AS user_name
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.order_id = :id
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmt->execute(['id' => $orderId]);
        return $stmt->fetchAll();
    }

    /** Suppression logique : la reservation part dans la corbeille (niveau 3). */
    public static function delete(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE orders SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    // --- Corbeille (niveau 3) ---

    public static function trashed(): array
    {
        return Database::getConnection()->query(
            "SELECT o.id, o.travel_date, o.status, o.deleted_at,
                    cu.last_name || ' ' || cu.first_name AS label
             FROM orders o JOIN customers cu ON cu.id = o.customer_id
             WHERE o.deleted_at IS NOT NULL ORDER BY o.deleted_at DESC"
        )->fetchAll();
    }

    public static function findTrashed(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM orders WHERE id = :id AND deleted_at IS NOT NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Raison empechant la restauration (client ou trajet encore dans la corbeille), ou null.
     */
    public static function restoreBlocker(int $id): ?string
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM orders o JOIN customers cu ON cu.id = o.customer_id
             WHERE o.id = :id AND cu.deleted_at IS NOT NULL'
        );
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return 'le client de cette reservation est dans la corbeille : restaurez-le d\'abord.';
        }
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM order_lines ol JOIN products p ON p.id = ol.product_id
             WHERE ol.order_id = :id AND p.deleted_at IS NOT NULL'
        );
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return 'un trajet de cette reservation est dans la corbeille : restaurez-le d\'abord.';
        }
        return null;
    }

    public static function restore(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE orders SET deleted_at = NULL WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Suppression definitive (lignes et historique supprimes en cascade). */
    public static function forceDelete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM orders WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    // --- Tableau de bord ---

    /** Nombre de reservations actives (hors corbeille). */
    public static function countActive(): int
    {
        return (int) Database::getConnection()
            ->query('SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL')
            ->fetchColumn();
    }

    /** Chiffre d'affaires total, hors annulations et hors corbeille. */
    public static function totalRevenue(): float
    {
        return (float) Database::getConnection()->query(
            "SELECT COALESCE(SUM(ol.quantity * ol.unit_price), 0) FROM order_lines ol
             JOIN orders o ON o.id = ol.order_id WHERE o.status != 'annulee' AND o.deleted_at IS NULL"
        )->fetchColumn();
    }

    /** Departs a venir (date de voyage aujourd'hui ou plus tard), hors annulations. */
    public static function countUpcoming(): int
    {
        return (int) Database::getConnection()->query(
            "SELECT COUNT(*) FROM orders WHERE travel_date >= date('now') AND status != 'annulee' AND deleted_at IS NULL"
        )->fetchColumn();
    }

    public static function countByStatus(): array
    {
        return Database::getConnection()
            ->query('SELECT status, COUNT(*) AS total FROM orders WHERE deleted_at IS NULL GROUP BY status')
            ->fetchAll();
    }

    public static function revenueLast6Months(): array
    {
        return Database::getConnection()->query(
            "SELECT strftime('%Y-%m', o.travel_date) AS month,
                    COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS revenue
             FROM orders o
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE o.travel_date >= date('now', '-6 months')
               AND o.status != 'annulee'
               AND o.deleted_at IS NULL
             GROUP BY month
             ORDER BY month"
        )->fetchAll();
    }

    /** Alerte : reservations dont la date de voyage est passee mais toujours ouvertes. */
    public static function countLate(): int
    {
        return (int) Database::getConnection()->query(
            "SELECT COUNT(*) FROM orders
             WHERE deleted_at IS NULL
               AND travel_date < date('now')
               AND status IN ('en_attente', 'confirmee')"
        )->fetchColumn();
    }
}
