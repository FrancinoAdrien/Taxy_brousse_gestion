<?php

namespace App\Models;

use App\Core\Database;

class OrderLine
{
    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM order_lines WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function topProducts(int $limit = 5): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT p.name, p.departure_city, p.arrival_city, SUM(ol.quantity) AS places_vendues
             FROM order_lines ol
             JOIN products p ON p.id = ol.product_id
             JOIN orders o ON o.id = ol.order_id
             WHERE o.status != 'annulee' AND o.deleted_at IS NULL
             GROUP BY ol.product_id
             ORDER BY places_vendues DESC
             LIMIT :limit"
        );
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
