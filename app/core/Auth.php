<?php

namespace App\Core;

class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            // Journal : connexion echouee (jamais le mot de passe saisi).
            \App\Models\AuditLog::record(
                'login_failed',
                $user ? 'user' : null,
                $user ? (int) $user['id'] : null,
                'Adresse saisie : ' . $email,
                null
            );
            return false;
        }

        self::login($user);
        return true;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
        // Preference de langue rechargee depuis la base a chaque connexion.
        $_SESSION['locale'] = $user['locale'] ?? 'fr';
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, name, email, role, created_at, email_verified_at, pending_email, locale, notifications_enabled
             FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => self::id()]);
        $cached = $stmt->fetch() ?: null;

        return $cached;
    }

    /** Niveau 3 : l'adresse e-mail du compte connecte a-t-elle ete verifiee ? */
    public static function isVerified(): bool
    {
        $user = self::user();
        return $user !== null && !empty($user['email_verified_at']);
    }

    public static function hasRole(array $roles): bool
    {
        return self::check() && in_array(self::role(), $roles, true);
    }

    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT);
    }
}
