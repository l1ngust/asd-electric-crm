<?php
/**
 * api/get_order.php
 * Returns JSON with order header and line-items for the detail modal.
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Order.php';

header('Content-Type: application/json');

User::requireLogin();
if (!User::isManagerOrAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

$orderModel = new Order();
$order      = $orderModel->getById($id);

if (!$order) {
    echo json_encode(['success' => false, 'error' => 'Not found']);
    exit;
}

$items = $orderModel->getItems($id);

echo json_encode([
    'success' => true,
    'order'   => $order,
    'items'   => $items,
]);
