<?php

namespace App\Models;

use App\Core\Database;

class User
{
    public static function all(): array
    {
        return Database::getConnection()
            ->query('SELECT id, name, email, role, created_at FROM users ORDER BY name')
            ->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT id, name, email, role, created_at FROM users WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = :email';
        $params = ['email' => $email];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $exceptId;
        }
        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function create(array $data): int
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO users (name, email, password_hash, role, created_at, updated_at)
             VALUES (:name, :email, :password_hash, :role, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => $data['password_hash'],
            'role' => $data['role'],
        ]);
        return (int) Database::getConnection()->lastInsertId();
    }

    public static function updateProfile(int $id, string $name, string $email): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE users SET name = :name, email = :email, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['name' => $name, 'email' => $email, 'id' => $id]);
    }

    public static function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE users SET password_hash = :hash, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['hash' => $passwordHash, 'id' => $id]);
    }

    public static function setResetToken(int $id, string $tokenHash): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE users SET reset_token_hash = :hash, reset_token_expires_at = datetime('now', '+1 hour') WHERE id = :id"
        );
        $stmt->execute(['hash' => $tokenHash, 'id' => $id]);
    }

    public static function findByValidResetTokenHash(string $tokenHash): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM users WHERE reset_token_hash = :hash AND reset_token_expires_at > CURRENT_TIMESTAMP'
        );
        $stmt->execute(['hash' => $tokenHash]);
        return $stmt->fetch() ?: null;
    }

    public static function clearResetToken(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE users SET reset_token_hash = NULL, reset_token_expires_at = NULL WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public static function updateRole(int $id, string $role): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE users SET role = :role, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['role' => $role, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
