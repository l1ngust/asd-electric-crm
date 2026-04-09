<?php
/**
 * index.php
 */

declare(strict_types=1);

session_start();

require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Order.php';
require_once __DIR__ . '/classes/Product.php';

User::requireLogin();

$pageTitle  = 'Дашборд';
$activePage = 'dashboard';

$orderObj   = new Order();
$productObj = new Product();

$stats     = $orderObj->getDashboardStats();
$stockInfo = $productObj->getStockSummary();

$recentOrders = $orderObj->getAll(
    User::isManagerOrAdmin() && !User::isAdmin()
        ? (int) ($_SESSION['user_id'])
        : null
);
$recentOrders = array_slice($recentOrders, 0, 8);

require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-4">
  <?php if (User::isManagerOrAdmin()): ?>
  <div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon">📋</div>
      <div class="stat-value"><?= $stats['total_orders'] ?></div>
      <div class="stat-label">Всего заказов</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card stat-warning">
      <div class="stat-icon">🆕</div>
      <div class="stat-value"><?= $stats['new_orders'] ?></div>
      <div class="stat-label">Новых заказов</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card stat-success">
      <div class="stat-icon">💰</div>
      <div class="stat-value" style="font-size:1.3rem;">
        <?= number_format($stats['revenue'], 0, ',', ' ') ?> ₽
      </div>
      <div class="stat-label">Выручка (завершённые)</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card stat-info">
      <div class="stat-icon">🏢</div>
      <div class="stat-value"><?= $stats['clients'] ?></div>
      <div class="stat-label">Клиентов в базе</div>
    </div>
  </div>
  <?php endif; ?>

  <?php if (User::isWarehouseOrAdmin()): ?>
  <div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon">📦</div>
      <div class="stat-value"><?= $stockInfo['total'] ?></div>
      <div class="stat-label">Позиций на складе</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card stat-warning">
      <div class="stat-icon">⚠️</div>
      <div class="stat-value"><?= $stockInfo['low'] ?></div>
      <div class="stat-label">Остаток &lt; 50 шт.</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card stat-danger">
      <div class="stat-icon">🚨</div>
      <div class="stat-value"><?= $stockInfo['critical'] ?></div>
      <div class="stat-label">Критический остаток</div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if (User::isManagerOrAdmin() && !empty($recentOrders)): ?>
<div class="card-dark mb-4">
  <div class="card-header-dark">
    <h5><i class="bi bi-receipt me-2 text-accent"></i>Последние заказы</h5>
    <a href="orders.php" class="btn-crm-secondary" style="font-size:.78rem;padding:5px 12px;">
      Все заказы <i class="bi bi-arrow-right"></i>
    </a>
  </div>
  <div style="overflow-x:auto;">
    <table class="table-dark-crm">
      <thead>
        <tr>
          <th>#</th>
          <th>Клиент</th>
          <th>Менеджер</th>
          <th>Статус</th>
          <th>Сумма</th>
          <th>Дата</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentOrders as $order): ?>
        <tr>
          <td class="text-mono text-accent"><?= $order['id'] ?></td>
          <td><?= htmlspecialchars($order['company_name']) ?></td>
          <td class="muted"><?= htmlspecialchars($order['manager_name']) ?></td>
          <td>
            <span class="badge-crm badge-<?= Order::statusColour($order['status']) ?>">
              <?= Order::statusLabel($order['status']) ?>
            </span>
          </td>
          <td class="text-mono" style="white-space:nowrap;">
            <?= number_format((float)$order['total_amount'], 2, ',', ' ') ?> ₽
          </td>
          <td class="muted" style="font-size:.8rem;">
            <?= date('d.m.Y', strtotime($order['created_at'])) ?>
          </td>
          <td>
            <a href="orders.php?view=<?= $order['id'] ?>" class="btn-icon" title="Просмотр">
              <i class="bi bi-eye"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php
if (User::isWarehouseOrAdmin() && $stockInfo['critical'] > 0):
    $productObj2 = new Product();
    $criticalItems = array_filter(
        $productObj2->getAll(),
        fn($p) => (int)$p['quantity'] <= Product::STOCK_CRITICAL
    );
?>
<div class="card-dark">
  <div class="card-header-dark">
    <h5 style="color:var(--clr-danger);">
      <i class="bi bi-exclamation-octagon-fill me-2"></i>Критический остаток
    </h5>
    <a href="products.php" class="btn-crm-secondary" style="font-size:.78rem;padding:5px 12px;">
      Склад <i class="bi bi-arrow-right"></i>
    </a>
  </div>
  <div style="overflow-x:auto;">
    <table class="table-dark-crm">
      <thead>
        <tr>
          <th>Артикул</th>
          <th>Наименование</th>
          <th>Категория</th>
          <th>Остаток</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($criticalItems as $item): ?>
        <tr>
          <td><span class="sku"><?= htmlspecialchars($item['article']) ?></span></td>
          <td><?= htmlspecialchars($item['name']) ?></td>
          <td class="muted"><?= htmlspecialchars($item['category']) ?></td>
          <td>
            <span class="badge-crm badge-danger"><?= (int)$item['quantity'] ?> шт.</span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>