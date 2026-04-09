<?php
/**
 * db_config.php
 * ─────────────────────────────────────────────────────────────
 * Central PDO connection for ASD-Electric CRM.
 * All pages include this file to obtain a shared PDO instance.
 *
 * Security: credentials should be moved to an .env file or
 * server environment variables in a production deployment.
 * ─────────────────────────────────────────────────────────────
 */

declare(strict_types=1);

// ── Database credentials ──────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'asd_electric_crm');
define('DB_USER', 'root');        // ← change for production
define('DB_PASS', '');            // ← change for production
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a singleton PDO instance.
 * Throws a PDOException (caught here) so the app fails gracefully.
 *
 * @return PDO
 */
function getDbConnection(): PDO
{
    static $pdo = null;          // static = created only once per request

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // throw on error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // arrays by default
            PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log the real message server-side, show a safe message to users
            error_log('[ASD-CRM] DB Connection failed: ' . $e->getMessage());
            die('<p style="color:red;font-family:monospace;">
                    Ошибка подключения к базе данных. Обратитесь к администратору.
                 </p>');
        }
    }

    return $pdo;
}
