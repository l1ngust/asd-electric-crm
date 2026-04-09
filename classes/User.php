<?php
/**
 * classes/User.php
 * ─────────────────────────────────────────────────────────────
 * Handles authentication, session management and RBAC checks.
 *
 * Role constants mirror the `roles` table:
 *   ROLE_ADMIN     = 1
 *   ROLE_MANAGER   = 2
 *   ROLE_WAREHOUSE = 3
 * ─────────────────────────────────────────────────────────────
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class User
{
    // ── Role constants ────────────────────────────────────────
    public const ROLE_ADMIN     = 1;
    public const ROLE_MANAGER   = 2;
    public const ROLE_WAREHOUSE = 3;

    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ═════════════════════════════════════════════════════════
    // Authentication
    // ═════════════════════════════════════════════════════════

    /**
     * Attempt to log in with the given credentials.
     * On success, stores user data in $_SESSION and returns true.
     *
     * @param string $login    Plain-text login
     * @param string $password Plain-text password
     */
    public function login(string $login, string $password): bool
    {
        $sql  = 'SELECT u.*, r.role_name
                 FROM   users u
                 JOIN   roles r ON r.id = u.role_id
                 WHERE  u.login = ?
                 LIMIT  1';

        $user = $this->db->fetchOne($sql, [$login]);

        if ($user && password_verify($password, $user['password_hash'])) {
            // Start (or resume) session and populate it
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['login']     = $user['login'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role_id']   = (int) $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];

            return true;
        }

        return false;
    }

    /**
     * Destroy the session and redirect to the login page.
     */
    public static function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_unset();
        session_destroy();
        header('Location: login.php');
        exit;
    }

    // ═════════════════════════════════════════════════════════
    // Session / Auth checks
    // ═════════════════════════════════════════════════════════

    /**
     * Returns true if the user is currently logged in.
     */
    public static function isLoggedIn(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']);
    }

    /**
     * Redirects to login.php if the user is not authenticated.
     * Call this at the top of every protected page.
     */
    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }

    /**
     * Returns the current user's role ID, or 0 if not logged in.
     */
    public static function currentRoleId(): int
    {
        return (int) ($_SESSION['role_id'] ?? 0);
    }

    // ═════════════════════════════════════════════════════════
    // RBAC helpers
    // ═════════════════════════════════════════════════════════

    /** Is the current user an Admin? */
    public static function isAdmin(): bool
    {
        return self::currentRoleId() === self::ROLE_ADMIN;
    }

    /** Is the current user a Manager (or Admin)? */
    public static function isManagerOrAdmin(): bool
    {
        return in_array(self::currentRoleId(), [self::ROLE_ADMIN, self::ROLE_MANAGER], true);
    }

    /** Is the current user in the Warehouse role (or Admin)? */
    public static function isWarehouseOrAdmin(): bool
    {
        return in_array(self::currentRoleId(), [self::ROLE_ADMIN, self::ROLE_WAREHOUSE], true);
    }

    /**
     * Hard-stop: if the user doesn't have the required role, redirect.
     *
     * @param int[] $allowedRoles Array of allowed ROLE_* constants
     */
    public static function requireRole(array $allowedRoles): void
    {
        self::requireLogin();
        if (!in_array(self::currentRoleId(), $allowedRoles, true)) {
            header('Location: index.php?error=access_denied');
            exit;
        }
    }

    // ═════════════════════════════════════════════════════════
    // CRUD (Admin use)
    // ═════════════════════════════════════════════════════════

    /**
     * Fetch all users with their role names.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->db->fetchAll(
            'SELECT u.id, u.login, u.full_name, u.created_at, r.role_name
             FROM   users u
             JOIN   roles r ON r.id = u.role_id
             ORDER  BY u.id'
        );
    }

    /**
     * Create a new user. Password is bcrypt-hashed automatically.
     */
    public function create(string $login, string $password, string $fullName, int $roleId): bool
    {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $rows = $this->db->query(
            'INSERT INTO users (login, password_hash, full_name, role_id) VALUES (?, ?, ?, ?)',
            [$login, $hash, $fullName, $roleId]
        );
        return $rows > 0;
    }
}
