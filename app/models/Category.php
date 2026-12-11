<?php

namespace App\Models;

use App\Core\Database;

class Category
{
    public static function all(): array
    {
        return Database::getConnection()
            ->query('SELECT * FROM categories WHERE deleted_at IS NULL ORDER BY name')
            ->fetchAll();
    }

    public static function paginate(int $page, int $perPage, string $search = ''): array
    {
        $pdo = Database::getConnection();
        $offset = max(0, ($page - 1) * $perPage);

        $where = 'WHERE deleted_at IS NULL';
        $params = [];
        if ($search !== '') {
            $where .= ' AND name LIKE :s';
            $params['s'] = "%$search%";
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM categories $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT * FROM categories $where ORDER BY name LIMIT :limit OFFSET :offset");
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
        $stmt = Database::getConnection()->prepare('SELECT * FROM categories WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO categories (name, description, created_at, updated_at)
             VALUES (:name, :description, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );
        $stmt->execute(['name' => $data['name'], 'description' => $data['description'] ?: null]);
        return (int) Database::getConnection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE categories SET name = :name, description = :description, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['name' => $data['name'], 'description' => $data['description'] ?: null, 'id' => $id]);
    }

    /** Suppression logique : la compagnie part dans la corbeille (niveau 3). */
    public static function delete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE categories SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Trajets actifs (hors corbeille) : bloquent la mise a la corbeille de la compagnie. */
    public static function hasProducts(int $id): bool
    {
        $stmt = Database::getConnection()->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // --- Corbeille (niveau 3) ---

    public static function trashed(): array
    {
        return Database::getConnection()->query(
            'SELECT id, name AS label, deleted_at FROM categories WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
        )->fetchAll();
    }

    public static function findTrashed(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM categories WHERE id = :id AND deleted_at IS NOT NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function restoreBlocker(int $id): ?string
    {
        return null;
    }

    public static function restore(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE categories SET deleted_at = NULL WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function purgeBlocker(int $id): ?string
    {
        $stmt = Database::getConnection()->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0
            ? 'cette compagnie a encore des trajets (actifs ou dans la corbeille).'
            : null;
    }

    public static function forceDelete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
