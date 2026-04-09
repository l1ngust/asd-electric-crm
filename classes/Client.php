<?php
/**
 * classes/Client.php
 * ─────────────────────────────────────────────────────────────
 * CRUD operations for the clients table.
 * Uses the Database wrapper (fetchAll / fetchOne / query).
 * ─────────────────────────────────────────────────────────────
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Client
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── Read ──────────────────────────────────────────────────

    /**
     * Return all clients with order count and revenue.
     * Optionally filtered by a search term.
     */
    public function getAll(string $search = ''): array
    {
        if ($search !== '') {
            $like = "%{$search}%";
            return $this->db->fetchAll(
                "SELECT c.*,
                        COUNT(o.id)                        AS order_count,
                        COALESCE(SUM(o.total_amount), 0)   AS total_revenue
                 FROM   clients c
                 LEFT   JOIN orders o ON o.client_id = c.id
                 WHERE  c.company_name LIKE ?
                    OR  c.inn          LIKE ?
                 GROUP  BY c.id
                 ORDER  BY c.company_name",
                [$like, $like]
            );
        }

        return $this->db->fetchAll(
            "SELECT c.*,
                    COUNT(o.id)                        AS order_count,
                    COALESCE(SUM(o.total_amount), 0)   AS total_revenue
             FROM   clients c
             LEFT   JOIN orders o ON o.client_id = c.id
             GROUP  BY c.id
             ORDER  BY c.company_name"
        );
    }

    /** Lightweight list for dropdowns (id + company_name only). */
    public function getList(): array
    {
        return $this->db->fetchAll(
            "SELECT id, company_name FROM clients ORDER BY company_name"
        );
    }

    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM clients WHERE id = ?",
            [$id]
        );
    }

    // ── Write ─────────────────────────────────────────────────

    public function create(array $data): int
    {
        $this->db->query(
            "INSERT INTO clients (company_name, inn, phone, email)
             VALUES (?, ?, ?, ?)",
            [
                trim($data['company_name']),
                trim($data['inn']   ?? ''),
                trim($data['phone'] ?? ''),
                trim($data['email'] ?? ''),
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $rows = $this->db->query(
            "UPDATE clients
             SET company_name = ?,
                 inn          = ?,
                 phone        = ?,
                 email        = ?
             WHERE id = ?",
            [
                trim($data['company_name']),
                trim($data['inn']   ?? ''),
                trim($data['phone'] ?? ''),
                trim($data['email'] ?? ''),
                $id,
            ]
        );
        return $rows > 0;
    }

    public function delete(int $id): bool
    {
        // Guard: refuse if client has any orders
        $linked = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM orders WHERE client_id = ?",
            [$id]
        );
        if ((int) ($linked['cnt'] ?? 0) > 0) {
            return false;
        }

        return $this->db->query(
            "DELETE FROM clients WHERE id = ?",
            [$id]
        ) > 0;
    }
}
