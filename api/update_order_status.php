<?php
/**
 * api/update_order_status.php
 * AJAX endpoint — updates the status of a single order.
 *
 * Accepts JSON body: { "order_id": int, "status": string }
 * Returns:           { "success": bool, "message": string }
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Order.php';

header('Content-Type: application/json; charset=utf-8');

// Auth
if (!User::isLoggedIn() || !User::isManagerOrAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Parse JSON or fallback to POST
$body    = json_decode(file_get_contents('php://input'), true);
$orderId = (int) ($body['order_id'] ?? $_POST['order_id'] ?? 0);
$status  = trim($body['status']  ?? $_POST['status']  ?? '');

if (!$orderId || !$status) {
    echo json_encode(['success' => false, 'message' => 'Неверные параметры.']);
    exit;
}

$orderModel = new Order();
$ok         = $orderModel->updateStatus($orderId, $status);

echo json_encode([
    'success' => $ok,
    'message' => $ok
        ? "Статус заказа #{$orderId} обновлён."
        : 'Ошибка обновления статуса.',
]);
