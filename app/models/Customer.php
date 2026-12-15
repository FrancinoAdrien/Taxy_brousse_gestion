<?php

namespace App\Models;

use App\Core\Database;

class Customer
{
    public static function paginate(int $page, int $perPage, string $search = ''): array
    {
        $pdo = Database::getConnection();
        $offset = max(0, ($page - 1) * $perPage);

        $where = 'WHERE deleted_at IS NULL';
        $params = [];
        if ($search !== '') {
            $where .= " AND (first_name LIKE :s OR last_name LIKE :s OR email LIKE :s OR phone LIKE :s)";
            $params['s'] = "%$search%";
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT * FROM customers $where ORDER BY last_name, first_name LIMIT :limit OFFSET :offset";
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

    /** Nombre de clients actifs (hors corbeille) : tableau de bord. */
    public static function countActive(): int
    {
        return (int) Database::getConnection()
            ->query('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL')
            ->fetchColumn();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM customers WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function ordersWithLines(int $customerId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT o.id AS order_id, o.travel_date, o.status,
                    ol.quantity, ol.unit_price, p.name AS product_name
             FROM orders o
             JOIN order_lines ol ON ol.order_id = o.id
             JOIN products p ON p.id = ol.product_id
             WHERE o.customer_id = :id AND o.deleted_at IS NULL
             ORDER BY o.travel_date DESC'
        );
        $stmt->execute(['id' => $customerId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO customers (first_name, last_name, email, phone, cin, address, created_at, updated_at)
             VALUES (:first_name, :last_name, :email, :phone, :cin, :address, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );
        $stmt->execute([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'] ?: null,
            'phone' => $data['phone'],
            'cin' => $data['cin'] ?: null,
            'address' => $data['address'] ?: null,
        ]);
        return (int) Database::getConnection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE customers SET first_name = :first_name, last_name = :last_name, email = :email,
                    phone = :phone, cin = :cin, address = :address, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'] ?: null,
            'phone' => $data['phone'],
            'cin' => $data['cin'] ?: null,
            'address' => $data['address'] ?: null,
            'id' => $id,
        ]);
    }

    /** Suppression logique : le client part dans la corbeille (niveau 3). */
    public static function delete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE customers SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Reservations actives (hors corbeille) : bloquent la mise a la corbeille du client. */
    public static function hasOrders(int $id): bool
    {
        $stmt = Database::getConnection()->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // --- Corbeille (niveau 3) ---

    public static function trashed(): array
    {
        return Database::getConnection()->query(
            "SELECT id, last_name || ' ' || first_name AS label, phone, deleted_at
             FROM customers WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC"
        )->fetchAll();
    }

    public static function findTrashed(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM customers WHERE id = :id AND deleted_at IS NOT NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function restoreBlocker(int $id): ?string
    {
        return null;
    }

    public static function restore(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE customers SET deleted_at = NULL WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Toute reservation (meme dans la corbeille) empeche la suppression definitive. */
    public static function purgeBlocker(int $id): ?string
    {
        $stmt = Database::getConnection()->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0
            ? 'ce client a encore des reservations (actives ou dans la corbeille).'
            : null;
    }

    public static function forceDelete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM customers WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
