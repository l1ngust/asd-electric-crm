<?php
/**
 * orders.php
 * Order journal with status filter tabs and inline status update.
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Order.php';
require_once __DIR__ . '/classes/Client.php';
require_once __DIR__ . '/classes/Product.php';

User::requireLogin();
if (!User::isManagerOrAdmin()) {
    header('Location: products.php');
    exit;
}

$orderModel   = new Order();
$clientModel  = new Client();
$productModel = new Product();
$flash        = [];

// ── POST: create new order ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $clientId   = (int) ($_POST['client_id'] ?? 0);
    $productIds = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity']   ?? [];
    $prices     = $_POST['item_price'] ?? [];

    $items = [];
    foreach ($productIds as $idx => $pid) {
        $pid = (int) $pid;
        $qty = (int)   ($quantities[$idx] ?? 0);
        $prc = (float) ($prices[$idx]     ?? 0);
        if ($pid > 0 && $qty > 0) {
            $items[] = ['product_id' => $pid, 'quantity' => $qty, 'item_price' => $prc];
        }
    }

    if ($clientId && !empty($items)) {
        $orderId = $orderModel->create($clientId, (int) $_SESSION['user_id'], $items);
        $_SESSION['flash'] = $orderId > 0
            ? ['type' => 'success', 'msg' => "Заказ #{$orderId} успешно создан."]
            : ['type' => 'danger',  'msg' => 'Ошибка создания заказа.'];
    } else {
        $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Выберите клиента и добавьте хотя бы одну позицию.'];
    }
    header('Location: orders.php');
    exit;
}

// ── POST: delete order ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (User::isAdmin()) {
        $orderModel->delete((int) ($_POST['id'] ?? 0));
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Заказ удалён.'];
    }
    header('Location: orders.php');
    exit;
}

// ── GET: filtered order list ──────────────────────────────────
$statusFilter = $_GET['status'] ?? '';
$search       = trim($_GET['q'] ?? '');
$isAdmin      = User::isAdmin();

$db     = Database::getInstance();
$sql    = "SELECT o.*,
                  c.company_name,
                  u.full_name AS manager_name,
                  (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
           FROM   orders  o
           JOIN   clients c ON c.id = o.client_id
           JOIN   users   u ON u.id = o.user_id
           WHERE  1=1";
$params = [];

if (!$isAdmin) {
    $sql     .= " AND o.user_id = ?";
    $params[] = (int) $_SESSION['user_id'];
}
if ($statusFilter !== '') {
    $sql     .= " AND o.status = ?";
    $params[] = $statusFilter;
}
if ($search !== '') {
    $sql     .= " AND c.company_name LIKE ?";
    $params[] = "%{$search}%";
}
$sql .= " ORDER BY o.created_at DESC";

$orders   = $db->fetchAll($sql, $params);
$clients  = $clientModel->getList();
$products = $productModel->getAll();

if (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$pageTitle  = 'Заказы';
$activePage = 'orders';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="page-title mb-0">Журнал заказов</h2>
    <p class="text-secondary small mb-0"><?= count($orders) ?> записей</p>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#orderModal">
    <i class="bi bi-plus-lg me-1"></i> Новый заказ
  </button>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
  <?= htmlspecialchars($flash['msg']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Status filter tabs -->
<div class="card mb-3">
  <div class="card-body py-2">
    <div class="d-flex flex-wrap gap-2 align-items-center">
      <?php $allStatuses = ['' => 'Все'] + Order::STATUSES;
      foreach ($allStatuses as $key => $label): ?>
        <a href="orders.php?status=<?= urlencode($key) ?><?= $search ? '&q='.urlencode($search) : '' ?>"
           class="btn btn-sm <?= $statusFilter === $key ? 'btn-primary' : 'btn-outline-secondary' ?>">
          <?= $label ?>
        </a>
      <?php endforeach; ?>
      <form class="ms-auto d-flex gap-2" method="get" action="orders.php">
        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
        <input type="text" name="q" class="form-control form-control-sm"
               placeholder="Поиск по клиенту…" value="<?= htmlspecialchars($search) ?>">
        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
      </form>
    </div>
  </div>
</div>

<!-- Orders table -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>№</th><th>Клиент</th><th>Менеджер</th><th>Дата</th>
          <th>Позиций</th><th>Сумма</th><th>Статус</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($orders)): ?>
        <tr><td colspan="8" class="text-center text-secondary py-4">Заказы не найдены</td></tr>
        <?php else: ?>
        <?php foreach ($orders as $o): ?>
        <tr>
          <td><strong>#<?= $o['id'] ?></strong></td>
          <td><?= htmlspecialchars($o['company_name']) ?></td>
          <td class="text-secondary small"><?= htmlspecialchars($o['manager_name']) ?></td>
          <td class="text-secondary small"><?= date('d.m.Y', strtotime($o['created_at'])) ?></td>
          <td><?= (int)$o['item_count'] ?></td>
          <td><strong><?= number_format((float)$o['total_amount'], 2, ',', ' ') ?> ₽</strong></td>
          <td>
            <select class="form-select form-select-sm status-select"
                    data-order-id="<?= $o['id'] ?>" style="min-width:140px">
              <?php foreach (Order::STATUSES as $sv => $sl): ?>
              <option value="<?= $sv ?>" <?= $o['status'] === $sv ? 'selected' : '' ?>><?= $sl ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-secondary view-order-btn"
                    data-id="<?= $o['id'] ?>">
              <i class="bi bi-eye"></i>
            </button>
            <?php if (User::isAdmin()): ?>
            <form method="post" class="d-inline"
                  onsubmit="return confirm('Удалить заказ #<?= $o['id'] ?>?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $o['id'] ?>">
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ── New Order Modal ───────────────────────────────────────── -->
<div class="modal fade" id="orderModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Новый заказ</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="orders.php">
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Клиент <span class="text-danger">*</span></label>
            <select name="client_id" class="form-select" required>
              <option value="">— выберите клиента —</option>
              <?php foreach ($clients as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['company_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <label class="form-label">Позиции <span class="text-danger">*</span></label>
          <div id="order-lines"></div>
          <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="add-line-btn">
            <i class="bi bi-plus-lg me-1"></i>Добавить позицию
          </button>
          <hr>
          <div class="d-flex justify-content-between">
            <span class="text-secondary">Итого:</span>
            <strong id="order-total">0,00 ₽</strong>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          <button type="submit" class="btn btn-primary">Создать заказ</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ── Order Detail Modal ────────────────────────────────────── -->
<div class="modal fade" id="orderDetailModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Детали заказа</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="order-detail-body">
        <div class="text-center py-4"><div class="spinner-border"></div></div>
      </div>
    </div>
  </div>
</div>

<script>
const PRODUCTS = <?= json_encode(array_map(fn($p) => [
    'id'       => $p['id'],
    'name'     => $p['name'],
    'article'  => $p['article'],
    'price'    => $p['price'],
    'quantity' => $p['quantity'],
], $products)) ?>;

document.querySelectorAll('.status-select').forEach(sel => {
    sel.addEventListener('change', async function () {
        try {
            const res  = await fetch('api/update_order_status.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({order_id: this.dataset.orderId, status: this.value})
            });
            const d = await res.json();
            asd.toast(d.success ? 'Статус обновлён' : 'Ошибка', d.success ? 'success' : 'danger');
        } catch { asd.toast('Ошибка сети', 'danger'); }
    });
});

document.querySelectorAll('.view-order-btn').forEach(btn => {
    btn.addEventListener('click', async function () {
        const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
        document.getElementById('order-detail-body').innerHTML =
            '<div class="text-center py-4"><div class="spinner-border"></div></div>';
        modal.show();
        try {
            const res  = await fetch('api/get_order.php?id=' + this.dataset.id);
            const data = await res.json();
            if (data.success) {
                const o = data.order;
                const rows = (data.items || []).map(i =>
                    `<tr><td>${asd.escape(i.product_name)}</td><td>${i.quantity}</td>
                     <td>${asd.fmt(i.item_price)}</td><td>${asd.fmt(i.line_total)}</td></tr>`
                ).join('') || '<tr><td colspan="4" class="text-secondary text-center">нет позиций</td></tr>';
                document.getElementById('order-detail-body').innerHTML = `
                    <dl class="row small">
                        <dt class="col-4">Заказ</dt><dd class="col-8">#${o.id}</dd>
                        <dt class="col-4">Клиент</dt><dd class="col-8">${asd.escape(o.company_name)}</dd>
                        <dt class="col-4">Менеджер</dt><dd class="col-8">${asd.escape(o.manager_name)}</dd>
                        <dt class="col-4">Дата</dt><dd class="col-8">${o.created_at}</dd>
                        <dt class="col-4">Статус</dt><dd class="col-8">${asd.escape(o.status)}</dd>
                    </dl>
                    <table class="table table-sm">
                        <thead><tr><th>Товар</th><th>Кол-во</th><th>Цена</th><th>Сумма</th></tr></thead>
                        <tbody>${rows}</tbody>
                        <tfoot><tr><td colspan="3"><strong>Итого</strong></td>
                            <td><strong>${asd.fmt(o.total_amount)}</strong></td></tr></tfoot>
                    </table>`;
            }
        } catch {
            document.getElementById('order-detail-body').innerHTML =
                '<div class="alert alert-danger">Ошибка загрузки данных</div>';
        }
    });
});

let lineCount = 0;
function addLine() {
    const opts = PRODUCTS.map(p =>
        `<option value="${p.id}" data-price="${p.price}">[${p.article}] ${p.name}</option>`
    ).join('');
    const div = document.createElement('div');
    div.className = 'row g-2 mb-2 order-line';
    div.innerHTML = `
        <div class="col-6">
            <select name="product_id[]" class="form-select form-select-sm product-sel" required>
                <option value="">— товар —</option>${opts}
            </select>
        </div>
        <div class="col-2">
            <input type="number" name="quantity[]" class="form-control form-control-sm qty-input"
                   placeholder="Кол-во" min="1" required>
        </div>
        <div class="col-3">
            <input type="number" name="item_price[]" class="form-control form-control-sm price-input"
                   placeholder="Цена ₽" step="0.01" min="0" required>
        </div>
        <div class="col-1">
            <button type="button" class="btn btn-sm btn-outline-danger remove-line">
                <i class="bi bi-x"></i>
            </button>
        </div>`;
    document.getElementById('order-lines').appendChild(div);
    div.querySelector('.product-sel').addEventListener('change', function () {
        div.querySelector('.price-input').value = this.options[this.selectedIndex].dataset.price || '';
        recalc();
    });
    div.querySelector('.qty-input').addEventListener('input', recalc);
    div.querySelector('.price-input').addEventListener('input', recalc);
    div.querySelector('.remove-line').addEventListener('click', () => { div.remove(); recalc(); });
    lineCount++;
}
function recalc() {
    let t = 0;
    document.querySelectorAll('.order-line').forEach(l => {
        t += (parseFloat(l.querySelector('.qty-input').value) || 0)
           * (parseFloat(l.querySelector('.price-input').value) || 0);
    });
    document.getElementById('order-total').textContent =
        t.toLocaleString('ru-RU', {minimumFractionDigits: 2}) + ' ₽';
}
document.getElementById('add-line-btn').addEventListener('click', addLine);
document.getElementById('orderModal').addEventListener('show.bs.modal', () => {
    if (lineCount === 0) addLine();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
