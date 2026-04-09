<?php
/**
 * products.php
 * Warehouse / product catalog with category filter and stock management.
 * Column names match DB: article, quantity, thickness, width (no sku/stock_qty/min_stock).
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Product.php';

User::requireLogin();
// All roles may view; write actions gated per role below.

$productModel = new Product();
$flash = [];

// ── POST handlers ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── Create ─────────────────────────────────────────────────
    if ($action === 'create' && User::isManagerOrAdmin()) {
        $productModel->create(
            trim($_POST['article']   ?? ''),
            trim($_POST['name']      ?? ''),
            trim($_POST['category']  ?? ''),
            (int)   ($_POST['quantity']  ?? 0),
            (float) ($_POST['price']     ?? 0),
            isset($_POST['thickness']) && $_POST['thickness'] !== '' ? (float)$_POST['thickness'] : null,
            isset($_POST['width'])     && $_POST['width']     !== '' ? (int)  $_POST['width']     : null,
        );
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Товар добавлен.'];
        header('Location: products.php'); exit;
    }

    // ── Edit ───────────────────────────────────────────────────
    if ($action === 'edit' && User::isManagerOrAdmin()) {
        $productModel->update(
            (int)   ($_POST['id']       ?? 0),
            trim($_POST['article']      ?? ''),
            trim($_POST['name']         ?? ''),
            trim($_POST['category']     ?? ''),
            (int)   ($_POST['quantity'] ?? 0),
            (float) ($_POST['price']    ?? 0),
            isset($_POST['thickness']) && $_POST['thickness'] !== '' ? (float)$_POST['thickness'] : null,
            isset($_POST['width'])     && $_POST['width']     !== '' ? (int)  $_POST['width']     : null,
        );
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Товар обновлён.'];
        header('Location: products.php'); exit;
    }

    // ── Stock adjustment ───────────────────────────────────────
    if ($action === 'adjust_stock' && User::isWarehouseOrAdmin()) {
        $ok = $productModel->adjustStock((int)($_POST['id'] ?? 0), (int)($_POST['delta'] ?? 0));
        $_SESSION['flash'] = $ok
            ? ['type' => 'success', 'msg' => 'Остаток обновлён.']
            : ['type' => 'danger',  'msg' => 'Остаток не может быть отрицательным.'];
        header('Location: products.php'); exit;
    }

    // ── Delete ─────────────────────────────────────────────────
    if ($action === 'delete' && User::isAdmin()) {
        $ok = $productModel->delete((int)($_POST['id'] ?? 0));
        $_SESSION['flash'] = $ok
            ? ['type' => 'success', 'msg' => 'Товар удалён.']
            : ['type' => 'danger',  'msg' => 'Нельзя удалить товар, используемый в заказах.'];
        header('Location: products.php'); exit;
    }
}

// ── GET data ──────────────────────────────────────────────────
$search   = trim($_GET['q']   ?? '');
$category = trim($_GET['cat'] ?? '');

$products   = $search !== ''
    ? $productModel->search($search)
    : $productModel->getAll($category ?: null);

$categories = $productModel->getCategories();

if (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$pageTitle  = 'Склад / Товары';
$activePage = 'products';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="page-title mb-0">Складской каталог</h2>
    <p class="text-secondary small mb-0"><?= count($products) ?> товаров</p>
  </div>
  <?php if (User::isManagerOrAdmin()): ?>
  <button class="btn btn-primary" onclick="openProductModal()">
    <i class="bi bi-plus-lg me-1"></i> Добавить товар
  </button>
  <?php endif; ?>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
  <?= htmlspecialchars($flash['msg']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="products.php" class="d-flex flex-wrap gap-2 align-items-center">
      <select name="cat" class="form-select form-select-sm" style="max-width:220px"
              onchange="this.form.submit()">
        <option value="">Все категории</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= htmlspecialchars($cat) ?>"
                <?= $category === $cat ? 'selected' : '' ?>>
          <?= htmlspecialchars($cat) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <div class="d-flex gap-2 ms-auto">
        <input type="text" name="q" class="form-control form-control-sm"
               placeholder="Поиск по артикулу / названию…" value="<?= htmlspecialchars($search) ?>">
        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
      </div>
    </form>
  </div>
</div>

<!-- Products table -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>Артикул</th>
          <th>Наименование</th>
          <th>Категория</th>
          <th>Толщ. (мм)</th>
          <th>Шир. (мм)</th>
          <th>Цена</th>
          <th>Остаток</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($products)): ?>
        <tr><td colspan="8" class="text-center text-secondary py-4">Товары не найдены</td></tr>
        <?php else: ?>
        <?php foreach ($products as $p):
            $qty        = (int) $p['quantity'];
            $badgeCls   = Product::stockBadgeClass($qty);
            $lowStock   = $qty <= Product::STOCK_LOW;
        ?>
        <tr>
          <td><code><?= htmlspecialchars($p['article']) ?></code></td>
          <td>
            <?= htmlspecialchars($p['name']) ?>
            <?php if ($qty <= Product::STOCK_CRITICAL): ?>
              <span class="badge bg-danger ms-1">Критично!</span>
            <?php elseif ($lowStock): ?>
              <span class="badge bg-warning text-dark ms-1">Мало</span>
            <?php endif; ?>
          </td>
          <td><span class="badge bg-secondary"><?= htmlspecialchars($p['category']) ?></span></td>
          <td class="text-secondary small"><?= $p['thickness'] !== null ? $p['thickness'] : '—' ?></td>
          <td class="text-secondary small"><?= $p['width']     !== null ? $p['width']     : '—' ?></td>
          <td><?= number_format((float)$p['price'], 2, ',', ' ') ?> ₽</td>
          <td>
            <span class="badge bg-<?= $badgeCls ?>"><?= $qty ?> шт</span>
          </td>
          <td class="text-end">
            <?php if (User::isWarehouseOrAdmin()): ?>
            <button class="btn btn-sm btn-outline-secondary"
                    onclick="openStockModal(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>', <?= $qty ?>)">
              <i class="bi bi-boxes"></i>
            </button>
            <?php endif; ?>
            <?php if (User::isManagerOrAdmin()): ?>
            <button class="btn btn-sm btn-outline-primary"
                    onclick='openProductModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)'>
              <i class="bi bi-pencil"></i>
            </button>
            <?php endif; ?>
            <?php if (User::isAdmin()): ?>
            <form method="post" class="d-inline"
                  onsubmit="return confirm('Удалить «<?= htmlspecialchars(addslashes($p['name'])) ?>»?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id"     value="<?= $p['id'] ?>">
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

<!-- ── Product Create / Edit Modal ───────────────────────────── -->
<?php if (User::isManagerOrAdmin()): ?>
<div class="modal fade" id="productModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="productModalTitle">Добавить товар</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="products.php" id="productForm">
        <input type="hidden" name="action" id="pAction" value="create">
        <input type="hidden" name="id"     id="pId"     value="">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label">Артикул <span class="text-danger">*</span></label>
              <input type="text" name="article" id="fArticle" class="form-control" required>
            </div>
            <div class="col-6">
              <label class="form-label">Категория <span class="text-danger">*</span></label>
              <input type="text" name="category" id="fCategory" class="form-control"
                     list="cat-list" required>
              <datalist id="cat-list">
                <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat) ?>">
                <?php endforeach; ?>
              </datalist>
            </div>
            <div class="col-12">
              <label class="form-label">Наименование <span class="text-danger">*</span></label>
              <input type="text" name="name" id="fName" class="form-control" required>
            </div>
            <div class="col-6">
              <label class="form-label">Цена (₽) <span class="text-danger">*</span></label>
              <input type="number" name="price" id="fPrice" class="form-control"
                     step="0.01" min="0" required>
            </div>
            <div class="col-6">
              <label class="form-label">Остаток (шт)</label>
              <input type="number" name="quantity" id="fQty" class="form-control" min="0" value="0">
            </div>
            <div class="col-6">
              <label class="form-label">Толщина (мм)</label>
              <input type="number" name="thickness" id="fThickness" class="form-control"
                     step="0.01" min="0" placeholder="необязательно">
            </div>
            <div class="col-6">
              <label class="form-label">Ширина (мм)</label>
              <input type="number" name="width" id="fWidth" class="form-control"
                     min="0" placeholder="необязательно">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          <button type="submit" class="btn btn-primary">Сохранить</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ── Stock Adjustment Modal ────────────────────────────────── -->
<?php if (User::isWarehouseOrAdmin()): ?>
<div class="modal fade" id="stockModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Изменить остаток</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="products.php">
        <input type="hidden" name="action" value="adjust_stock">
        <input type="hidden" name="id" id="stockProductId">
        <div class="modal-body">
          <p id="stockProductName" class="fw-semibold mb-1"></p>
          <p class="text-secondary small mb-3">
            Текущий остаток: <strong id="stockCurrentQty"></strong> шт
          </p>
          <label class="form-label">Изменение</label>
          <input type="number" name="delta" class="form-control"
                 placeholder="+10 приход, −5 списание" required>
          <div class="form-text">Положительное число — приход, отрицательное — расход.</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          <button type="submit" class="btn btn-primary">Применить</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
function openProductModal(p) {
    document.getElementById('productModalTitle').textContent = p ? 'Редактировать товар' : 'Добавить товар';
    document.getElementById('pAction').value = p ? 'edit' : 'create';
    document.getElementById('pId').value     = p ? p.id : '';
    if (p) {
        document.getElementById('fArticle').value   = p.article   || '';
        document.getElementById('fName').value      = p.name      || '';
        document.getElementById('fCategory').value  = p.category  || '';
        document.getElementById('fPrice').value     = p.price     || '';
        document.getElementById('fQty').value       = p.quantity  ?? 0;
        document.getElementById('fThickness').value = p.thickness ?? '';
        document.getElementById('fWidth').value     = p.width     ?? '';
    } else {
        document.getElementById('productForm').reset();
    }
    new bootstrap.Modal(document.getElementById('productModal')).show();
}

function openStockModal(id, name, qty) {
    document.getElementById('stockProductId').value       = id;
    document.getElementById('stockProductName').textContent = name;
    document.getElementById('stockCurrentQty').textContent = qty;
    new bootstrap.Modal(document.getElementById('stockModal')).show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
