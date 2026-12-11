<?php

namespace App\Models;

use App\Core\Database;

class Product
{
    public static function all(): array
    {
        return Database::getConnection()
            ->query('SELECT p.*, c.name AS category_name FROM products p
                      JOIN categories c ON c.id = p.category_id
                      WHERE p.is_active = 1 AND p.deleted_at IS NULL ORDER BY p.name')
            ->fetchAll();
    }
    
    public static function paginate(int $page, int $perPage, string $search = '', ?int $categoryId = null): array
    {
        $pdo = Database::getConnection();
        $offset = max(0, ($page - 1) * $perPage);

        $conditions = ['p.deleted_at IS NULL'];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(p.name LIKE :s OR p.departure_city LIKE :s OR p.arrival_city LIKE :s)';
            $params['s'] = "%$search%";
        }
        if ($categoryId !== null) {
            $conditions[] = 'p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT p.*, c.name AS category_name FROM products p
                JOIN categories c ON c.id = p.category_id
                $where ORDER BY p.name LIMIT :limit OFFSET :offset";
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
            'SELECT p.*, c.name AS category_name FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id AND p.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO products (category_id, name, departure_city, arrival_city, price, duration_minutes,
                                    departure_time, seats_available, is_active, created_at, updated_at)
             VALUES (:category_id, :name, :departure_city, :arrival_city, :price, :duration_minutes,
                     :departure_time, :seats_available, :is_active, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );
        $stmt->execute([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'departure_city' => $data['departure_city'],
            'arrival_city' => $data['arrival_city'],
            'price' => $data['price'],
            'duration_minutes' => $data['duration_minutes'],
            'departure_time' => $data['departure_time'],
            'seats_available' => $data['seats_available'],
            'is_active' => $data['is_active'] ? 1 : 0,
        ]);
        return (int) Database::getConnection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE products SET category_id = :category_id, name = :name, departure_city = :departure_city,
                    arrival_city = :arrival_city, price = :price, duration_minutes = :duration_minutes,
                    departure_time = :departure_time, seats_available = :seats_available,
                    is_active = :is_active, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'departure_city' => $data['departure_city'],
            'arrival_city' => $data['arrival_city'],
            'price' => $data['price'],
            'duration_minutes' => $data['duration_minutes'],
            'departure_time' => $data['departure_time'],
            'seats_available' => $data['seats_available'],
            'is_active' => $data['is_active'] ? 1 : 0,
            'id' => $id,
        ]);
    }

    /** Suppression logique : le trajet part dans la corbeille (niveau 3). */
    public static function delete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Lignes de reservations actives (hors corbeille) : bloquent la mise a la corbeille du trajet. */
    public static function hasOrderLines(int $id): bool
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT COUNT(*) FROM order_lines ol JOIN orders o ON o.id = ol.order_id
             WHERE ol.product_id = :id AND o.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Seuil fixe de l'alerte "places presque epuisees" (niveau 3). */
    public const LOW_SEATS_THRESHOLD = 3;

    /**
     * Alerte calculee en base : departs a venir dont les places restantes (capacite du vehicule
     * moins places reservees hors annulations et hors corbeille) sont sous le seuil.
     */
    public static function lowSeatAlerts(int $threshold = self::LOW_SEATS_THRESHOLD): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT p.id, p.name, p.seats_available, o.travel_date,
                    p.seats_available - COALESCE(SUM(ol.quantity), 0) AS places_restantes
             FROM products p
             JOIN order_lines ol ON ol.product_id = p.id
             JOIN orders o ON o.id = ol.order_id
             WHERE o.status != 'annulee'
               AND o.deleted_at IS NULL
               AND o.travel_date >= date('now')
               AND p.is_active = 1
               AND p.deleted_at IS NULL
             GROUP BY p.id, p.name, p.seats_available, o.travel_date
             HAVING places_restantes <= :threshold
             ORDER BY o.travel_date, places_restantes"
        );
        $stmt->bindValue('threshold', $threshold, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --- Corbeille (niveau 3) ---

    public static function trashed(): array
    {
        return Database::getConnection()->query(
            'SELECT p.id, p.name AS label, c.name AS category_name, p.deleted_at
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NOT NULL ORDER BY p.deleted_at DESC'
        )->fetchAll();
    }

    public static function findTrashed(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM products WHERE id = :id AND deleted_at IS NOT NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function restoreBlocker(int $id): ?string
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id AND c.deleted_at IS NOT NULL'
        );
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0
            ? 'la compagnie de ce trajet est dans la corbeille : restaurez-la d\'abord.'
            : null;
    }

    public static function restore(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE products SET deleted_at = NULL WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function purgeBlocker(int $id): ?string
    {
        $stmt = Database::getConnection()->prepare('SELECT COUNT(*) FROM order_lines WHERE product_id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0
            ? 'ce trajet figure encore dans des reservations (actives ou dans la corbeille).'
            : null;
    }

    public static function forceDelete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
