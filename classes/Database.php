<?php
/**
 * classes/Database.php
 * ─────────────────────────────────────────────────────────────
 * Thin wrapper around PDO providing convenience methods used
 * by all domain-model classes (User, Product, Order).
 *
 * Usage:
 *   $db = Database::getInstance();
 *   $rows = $db->fetchAll('SELECT * FROM clients WHERE id = ?', [$id]);
 * ─────────────────────────────────────────────────────────────
 */

declare(strict_types=1);

require_once __DIR__ . '/../db_config.php';

class Database
{
    /** @var Database|null Singleton instance */
    private static ?Database $instance = null;

    /** @var PDO The underlying PDO connection */
    private PDO $pdo;

    /**
     * Private constructor — use getInstance() instead.
     */
    private function __construct()
    {
        $this->pdo = getDbConnection();
    }

    /**
     * Returns the single shared Database instance (Singleton pattern).
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Prepares and executes a statement, returning the PDOStatement.
     *
     * @param string $sql    Parameterised SQL query
     * @param array  $params Values to bind (positional or named)
     */
    private function execute(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch ALL rows as an associative array.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->execute($sql, $params)->fetchAll();
    }

    /**
     * Fetch a SINGLE row as an associative array, or null if not found.
     *
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->execute($sql, $params)->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Execute an INSERT / UPDATE / DELETE statement.
     * Returns the number of affected rows.
     */
    public function query(string $sql, array $params = []): int
    {
        return $this->execute($sql, $params)->rowCount();
    }

    /**
     * Returns the last auto-generated ID from an INSERT.
     */
    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    /**
     * Expose the raw PDO instance when needed (e.g. transactions).
     */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }
}
