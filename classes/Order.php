<?php
/**
 * classes/Order.php
 * ─────────────────────────────────────────────────────────────
 * Manages the full order lifecycle: creation, status updates,
 * line-item management and dashboard statistics.
 * ─────────────────────────────────────────────────────────────
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Order
{
    private Database $db;

    /** All valid order statuses (must match ENUM in DB) */
    public const STATUSES = [
        'new'         => 'Новый',
        'in_progress' => 'В работе',
        'shipped'     => 'Отгружен',
        'completed'   => 'Завершён',
        'cancelled'   => 'Отменён',
    ];

    /** Bootstrap colour for each status badge */
    public const STATUS_COLOURS = [
        'new'         => 'primary',
        'in_progress' => 'warning',
        'shipped'     => 'info',
        'completed'   => 'success',
        'cancelled'   => 'secondary',
    ];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ═════════════════════════════════════════════════════════
    // READ
    // ═════════════════════════════════════════════════════════

    /**
     * Fetch all orders joined with client and user data.
     * Managers see only their own orders; Admins see all.
     *
     * @param int|null $userId Pass null for Admin (all orders)
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?int $userId = null): array
    {
        $where  = $userId !== null ? 'WHERE o.user_id = ?' : '';
        $params = $userId !== null ? [$userId] : [];

        return $this->db->fetchAll(
            "SELECT o.*,
                    c.company_name,
                    u.full_name  AS manager_name,
                    r.role_name
             FROM   orders  o
             JOIN   clients c ON c.id = o.client_id
             JOIN   users   u ON u.id = o.user_id
             JOIN   roles   r ON r.id = u.role_id
             $where
             ORDER  BY o.created_at DESC",
            $params
        );
    }

    /**
     * Fetch a single order header by ID.
     *
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT o.*,
                    c.company_name, c.phone, c.email,
                    u.full_name AS manager_name
             FROM   orders  o
             JOIN   clients c ON c.id = o.client_id
             JOIN   users   u ON u.id = o.user_id
             WHERE  o.id = ?',
            [$id]
        );
    }

    /**
     * Fetch all line-items for an order with product details.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getItems(int $orderId): array
    {
        return $this->db->fetchAll(
            'SELECT oi.*,
                    p.article, p.name AS product_name, p.category,
                    (oi.quantity * oi.item_price) AS line_total
             FROM   order_items oi
             JOIN   products    p  ON p.id = oi.product_id
             WHERE  oi.order_id = ?
             ORDER  BY oi.id',
            [$orderId]
        );
    }

    // ═════════════════════════════════════════════════════════
    // Dashboard statistics
    // ═════════════════════════════════════════════════════════

    /**
     * Returns KPI counts and totals for the dashboard.
     *
     * @return array{total_orders: int, new_orders: int, revenue: float, clients: int}
     */
    public function getDashboardStats(): array
    {
        $row = $this->db->fetchOne(
            "SELECT
                COUNT(*)                                             AS total_orders,
                SUM(status = 'new')                                  AS new_orders,
                SUM(CASE WHEN status='completed' THEN total_amount
                         ELSE 0 END)                                 AS revenue
             FROM orders"
        );

        $clientCount = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM clients');

        return [
            'total_orders' => (int)   ($row['total_orders'] ?? 0),
            'new_orders'   => (int)   ($row['new_orders']   ?? 0),
            'revenue'      => (float) ($row['revenue']      ?? 0.0),
            'clients'      => (int)   ($clientCount['cnt']  ?? 0),
        ];
    }

    // ═════════════════════════════════════════════════════════
    // WRITE
    // ═════════════════════════════════════════════════════════

    /**
     * Create a new order and its line-items inside a transaction.
     * Returns the new order ID on success, or 0 on failure.
     *
     * @param int   $clientId
     * @param int   $userId
     * @param array $items  [ ['product_id'=>int, 'quantity'=>int, 'item_price'=>float], … ]
     */
    public function create(int $clientId, int $userId, array $items): int
    {
        $pdo = $this->db->getPdo();
        $pdo->beginTransaction();

        try {
            // Insert the order header with zero total first
            $this->db->query(
                'INSERT INTO orders (client_id, user_id, status, total_amount) VALUES (?, ?, ?, 0)',
                [$clientId, $userId, 'new']
            );
            $orderId = (int) $this->db->lastInsertId();

            $total = 0.0;

            foreach ($items as $item) {
                $lineTotal = $item['quantity'] * $item['item_price'];
                $total    += $lineTotal;

                $this->db->query(
                    'INSERT INTO order_items (order_id, product_id, quantity, item_price)
                     VALUES (?, ?, ?, ?)',
                    [$orderId, $item['product_id'], $item['quantity'], $item['item_price']]
                );
            }

            // Update the calculated total
            $this->db->query(
                'UPDATE orders SET total_amount = ? WHERE id = ?',
                [$total, $orderId]
            );

            $pdo->commit();
            return $orderId;

        } catch (\Throwable $e) {
            $pdo->rollBack();
            error_log('[ASD-CRM] Order creation failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Update the status of an existing order.
     */
    public function updateStatus(int $orderId, string $status): bool
    {
        if (!array_key_exists($status, self::STATUSES)) {
            return false;
        }
        return $this->db->query(
            'UPDATE orders SET status = ? WHERE id = ?',
            [$status, $orderId]
        ) > 0;
    }

    /**
     * Delete an order and its items (CASCADE handles items).
     */
    public function delete(int $orderId): bool
    {
        return $this->db->query(
            'DELETE FROM orders WHERE id = ?',
            [$orderId]
        ) > 0;
    }

    // ═════════════════════════════════════════════════════════
    // Helpers
    // ═════════════════════════════════════════════════════════

    /**
     * Human-readable label for a status key.
     */
    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }

    /**
     * Bootstrap badge colour class for a status.
     */
    public static function statusColour(string $status): string
    {
        return self::STATUS_COLOURS[$status] ?? 'secondary';
    }
}
