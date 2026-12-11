<?php

namespace App\Models;

use App\Core\Database;

class Order
{
    public const STATUSES = ['en_attente', 'confirmee', 'annulee', 'terminee'];

    public static function paginate(int $page, int $perPage, string $search = '', ?string $status = null): array
    {
        $pdo = Database::getConnection();
        $offset = max(0, ($page - 1) * $perPage);

        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(cu.first_name LIKE :s OR cu.last_name LIKE :s)';
            $params['s'] = "%$search%";
        }
        if ($status !== null && $status !== '') {
            $conditions[] = 'o.status = :status';
            $params['status'] = $status;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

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

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT o.*, cu.first_name, cu.last_name, cu.phone, u.name AS agent_name
             FROM orders o
             JOIN customers cu ON cu.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             WHERE o.id = :id'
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

            $pdo->commit();
            return $orderId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function updateStatus(int $id, string $status): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE orders SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['status' => $status, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM orders WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function countByStatus(): array
    {
        return Database::getConnection()
            ->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status')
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
             GROUP BY month
             ORDER BY month"
        )->fetchAll();
    }
}
