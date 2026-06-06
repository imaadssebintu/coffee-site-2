<?php

namespace App;

/**
 * Auth — handles user authentication, session management, and role guards.
 */
class Auth
{
    /**
     * Attempt to log in a user with email and password.
     * Returns true on success, false on failure.
     */
    public static function login(string $email, string $password): bool
    {
        $stmt = db()->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session ID to prevent session fixation
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }

            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role']  = $user['role'];

            return true;
        }

        return false;
    }

    /**
     * Log the current user out.
     */
    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        session_destroy();
    }

    /**
     * Check if a user is currently logged in.
     */
    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * Get the currently logged-in user's data from the database.
     */
    public static function user(): ?array
    {
        if (!self::isLoggedIn()) {
            return null;
        }

        $stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Require the user to be logged in. Redirects to login if not.
     */
    public static function requireLogin(string $redirect = '/'): void
    {
        if (!self::isLoggedIn()) {
            $loginUrl = '/login';
            if ($redirect !== '/') {
                $loginUrl .= '?redirect=' . urlencode($redirect);
            }
            header("Location: $loginUrl");
            exit;
        }
    }

    /**
     * Require the user to have one of the specified roles.
     * Redirects to login if not authenticated, or home if wrong role.
     */
    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();

        $userRole = $_SESSION['user_role'] ?? '';
        if (!in_array($userRole, $roles, true)) {
            header("Location: /");
            exit;
        }
    }

    /**
     * Check if the current user has a specific role.
     */
    public static function hasRole(string $role): bool
    {
        return ($_SESSION['user_role'] ?? null) === $role;
    }

    /**
     * Get the role-based redirect URL after login.
     */
    public static function getRoleRedirect(?string $userId = null): string
    {
        $uid = $userId ?? $_SESSION['user_id'] ?? null;
        if (!$uid) return '/';

        $role = $_SESSION['user_role'] ?? 'USER';

        if ($role === 'ADMIN') {
            $stmt = db()->prepare("SELECT id FROM stores WHERE user_id = ?");
            $stmt->execute([$uid]);
            return $stmt->fetch() ? '/admin' : '/onboarding';
        }

        if ($role === 'FARMER') {
            $stmt = db()->prepare("SELECT id FROM stores WHERE user_id = ?");
            $stmt->execute([$uid]);
            return $stmt->fetch() ? '/farmer' : '/onboarding';
        }

        return '/';
    }
}
