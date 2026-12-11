<?php

namespace App\Models;

use App\Core\Database;

class User
{
    public static function all(): array
    {
        return Database::getConnection()
            ->query('SELECT id, name, email, role, created_at, email_verified_at FROM users ORDER BY name')
            ->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT id, name, email, role, created_at, email_verified_at, pending_email, locale, notifications_enabled
             FROM users WHERE id = :id'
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
        // Une adresse en attente de confirmation chez un autre compte est aussi consideree comme prise.
        $sql = 'SELECT COUNT(*) FROM users WHERE (email = :email OR pending_email = :email)';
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

    /**
     * Enregistre un jeton de verification d'e-mail (hash uniquement), valable 24 h.
     * $pendingEmail : nouvelle adresse a confirmer (null = verification de l'adresse actuelle).
     */
    public static function setEmailToken(int $id, string $tokenHash, ?string $pendingEmail): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE users SET email_token_hash = :hash, email_token_expires_at = datetime('now', '+24 hours'),
                    pending_email = :pending, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id"
        );
        $stmt->execute(['hash' => $tokenHash, 'pending' => $pendingEmail, 'id' => $id]);
    }

    public static function findByValidEmailTokenHash(string $tokenHash): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM users WHERE email_token_hash = :hash AND email_token_expires_at > CURRENT_TIMESTAMP'
        );
        $stmt->execute(['hash' => $tokenHash]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Confirme l'adresse : si une nouvelle adresse etait en attente, elle remplace l'ancienne
     * seulement maintenant. Le jeton est efface (usage unique).
     */
    public static function confirmEmail(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE users SET email = COALESCE(pending_email, email), pending_email = NULL,
                    email_verified_at = CURRENT_TIMESTAMP, email_token_hash = NULL,
                    email_token_expires_at = NULL, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public static function updateName(int $id, string $name): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE users SET name = :name, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['name' => $name, 'id' => $id]);
    }

    public static function updatePreferences(int $id, string $locale, bool $notifications): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE users SET locale = :locale, notifications_enabled = :notif, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute(['locale' => $locale, 'notif' => $notifications ? 1 : 0, 'id' => $id]);
    }
}
