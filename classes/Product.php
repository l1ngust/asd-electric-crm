<?php
/**
 * classes/Product.php
 * ─────────────────────────────────────────────────────────────
 * CRUD operations for the products table.
 * Used by both the Sales CRM (price/catalogue view) and the
 * Warehouse Module (stock management for Natalia Salokina).
 * ─────────────────────────────────────────────────────────────
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Product
{
    private Database $db;

    // Stock thresholds for colour-coded badges
    public const STOCK_LOW      = 50;   // orange warning
    public const STOCK_CRITICAL = 20;   // red danger

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ═════════════════════════════════════════════════════════
    // READ
    // ═════════════════════════════════════════════════════════

    /**
     * Return every product, optionally filtered by category.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?string $category = null): array
    {
        if ($category !== null && $category !== '') {
            return $this->db->fetchAll(
                'SELECT * FROM products WHERE category = ? ORDER BY category, name',
                [$category]
            );
        }
        return $this->db->fetchAll(
            'SELECT * FROM products ORDER BY category, name'
        );
    }

    /**
     * Return a single product by its primary key.
     *
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM products WHERE id = ?',
            [$id]
        );
    }

    /**
     * Return all distinct category names (for filter dropdowns).
     *
     * @return string[]
     */
    public function getCategories(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT DISTINCT category FROM products ORDER BY category'
        );
        return array_column($rows, 'category');
    }

    /**
     * Full-text search across article, name, and category.
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(string $term): array
    {
        $like = '%' . $term . '%';
        return $this->db->fetchAll(
            'SELECT * FROM products
             WHERE  article LIKE ? OR name LIKE ? OR category LIKE ?
             ORDER  BY category, name',
            [$like, $like, $like]
        );
    }

    /**
     * Aggregated stock summary for the dashboard widget.
     *
     * @return array{total: int, low: int, critical: int}
     */
    public function getStockSummary(): array
    {
        $row = $this->db->fetchOne(
            'SELECT
                COUNT(*)                                          AS total,
                SUM(quantity <= ?)                               AS low,
                SUM(quantity <= ?)                               AS critical
             FROM products',
            [self::STOCK_LOW, self::STOCK_CRITICAL]
        );
        return [
            'total'    => (int) ($row['total']    ?? 0),
            'low'      => (int) ($row['low']      ?? 0),
            'critical' => (int) ($row['critical'] ?? 0),
        ];
    }

    // ═════════════════════════════════════════════════════════
    // WRITE
    // ═════════════════════════════════════════════════════════

    /**
     * Insert a new product into the catalogue.
     */
    public function create(
        string $article,
        string $name,
        string $category,
        int    $quantity,
        float  $price,
        ?float $thickness,
        ?int   $width
    ): bool {
        $rows = $this->db->query(
            'INSERT INTO products (article, name, category, quantity, price, thickness, width)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$article, $name, $category, $quantity, $price, $thickness, $width]
        );
        return $rows > 0;
    }

    /**
     * Update all fields for an existing product.
     */
    public function update(
        int    $id,
        string $article,
        string $name,
        string $category,
        int    $quantity,
        float  $price,
        ?float $thickness,
        ?int   $width
    ): bool {
        $rows = $this->db->query(
            'UPDATE products
             SET article=?, name=?, category=?, quantity=?, price=?, thickness=?, width=?
             WHERE id=?',
            [$article, $name, $category, $quantity, $price, $thickness, $width, $id]
        );
        return $rows > 0;
    }

    /**
     * Adjust warehouse stock by a delta (positive = restock, negative = write-off).
     * Returns false if the resulting quantity would go below 0.
     */
    public function adjustStock(int $id, int $delta): bool
    {
        // Prevent stock from going negative
        $product = $this->getById($id);
        if (!$product) {
            return false;
        }
        $newQty = (int) $product['quantity'] + $delta;
        if ($newQty < 0) {
            return false;
        }

        $rows = $this->db->query(
            'UPDATE products SET quantity = ? WHERE id = ?',
            [$newQty, $id]
        );
        return $rows > 0;
    }

    /**
     * Delete a product (only if it has no order references).
     */
    public function delete(int $id): bool
    {
        $rows = $this->db->query(
            'DELETE FROM products WHERE id = ?',
            [$id]
        );
        return $rows > 0;
    }

    // ═════════════════════════════════════════════════════════
    // Helpers
    // ═════════════════════════════════════════════════════════

    /**
     * Return a Bootstrap badge class based on the stock level.
     */
    public static function stockBadgeClass(int $quantity): string
    {
        if ($quantity <= self::STOCK_CRITICAL) {
            return 'danger';
        }
        if ($quantity <= self::STOCK_LOW) {
            return 'warning';
        }
        return 'success';
    }
}
