<?php
/**
 * clients.php
 * Client (company) management — list, add, edit, delete.
 * Accessible to: Manager, Admin.
 */

declare(strict_types=1);

session_start();

require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Database.php';

User::requireRole([User::ROLE_ADMIN, User::ROLE_MANAGER]);

$db  = Database::getInstance();

// ── AJAX JSON HANDLER (Обработка сохранения из JS) ──────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);

    $id      = (int) ($input['id'] ?? 0);
    $company = trim($input['company_name'] ?? '');
    $inn     = trim($input['inn'] ?? '');
    $phone   = trim($input['phone'] ?? '');
    $email   = trim($input['email'] ?? '');

    try {
        if ($id > 0) {
            $db->query(
                'UPDATE clients SET company_name=?, inn=?, phone=?, email=? WHERE id=?',
                [$company, $inn, $phone, $email, $id]
            );
            echo json_encode(['success' => true, 'message' => 'Клиент обновлён']);
        } else {
            $db->query(
                'INSERT INTO clients (company_name, inn, phone, email) VALUES (?, ?, ?, ?)',
                [$company, $inn, $phone, $email]
            );
            echo json_encode(['success' => true, 'message' => 'Клиент добавлен']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка БД: ' . $e->getMessage()]);
    }
    exit;
}

// ── AJAX DELETE HANDLER (Обработка удаления из JS) ──────────────
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    header('Content-Type: application/json');
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $db->query('DELETE FROM clients WHERE id = ?', [$id]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Неверный ID']);
    }
    exit;
}

$msg = '';

// ── Synchronous POST fallback (when JS disabled) ──────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_SERVER['CONTENT_TYPE'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $db->query('DELETE FROM clients WHERE id = ?', [$id]);
            $msg = 'Клиент удалён.';
        }
    }
}

// ── Load clients with order count ──────────────
$clients = $db->fetchAll(
    'SELECT c.*, COUNT(o.id) AS order_count
     FROM   clients c
     LEFT   JOIN orders o ON o.client_id = c.id
     GROUP  BY c.id
     ORDER  BY c.company_name'
);

$pageTitle  = 'Клиенты';
$activePage = 'clients';

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert-crm alert-crm-success mb-3">
  <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;gap:12px;flex-wrap:wrap;">
  <div class="search-wrap">
    <span class="search-icon"><i class="bi bi-search"></i></span>
    <input type="text" id="searchClients" placeholder="Поиск клиента…">
  </div>
  <button class="btn-crm-primary" onclick="openClientModal()">
    <i class="bi bi-plus-lg"></i> Добавить клиента
  </button>
</div>

<div class="card-dark">
  <div style="overflow-x:auto;">
    <table class="table-dark-crm">
      <thead>
        <tr>
          <th>#</th>
          <th>Компания</th>
          <th>ИНН</th>
          <th>Телефон</th>
          <th>Email</th>
          <th style="text-align:center;">Заказов</th>
          <th>Добавлен</th>
          <th style="width:80px;"></th>
        </tr>
      </thead>
      <tbody id="clientsTableBody">
        <?php foreach ($clients as $c): ?>
        <tr id="client-row-<?= $c['id'] ?>">
          <td class="muted text-mono" style="font-size:.8rem;"><?= $c['id'] ?></td>
          <td style="font-weight:500;"><?= htmlspecialchars($c['company_name']) ?></td>
          <td><span class="sku"><?= htmlspecialchars($c['inn']) ?></span></td>
          <td class="muted"><?= htmlspecialchars($c['phone']) ?></td>
          <td class="muted" style="font-size:.83rem;"><?= htmlspecialchars($c['email']) ?></td>
          <td style="text-align:center;">
            <span class="badge-crm <?= (int)$c['order_count'] > 0 ? 'badge-primary' : 'badge-secondary' ?>">
              <?= (int)$c['order_count'] ?>
            </span>
          </td>
          <td class="muted" style="font-size:.8rem;">
            <?= date('d.m.Y', strtotime($c['created_at'])) ?>
          </td>
          <td>
            <div style="display:flex;gap:5px;">
              <button class="btn-icon" title="Редактировать"
                onclick='openClientModal(<?= json_encode([
                    "id"           => $c["id"],
                    "company_name" => $c["company_name"],
                    "inn"          => $c["inn"],
                    "phone"        => $c["phone"],
                    "email"        => $c["email"],
                ]) ?>)'>
                <i class="bi bi-pencil"></i>
              </button>
              <button class="btn-icon" title="Удалить"
                      style="color:var(--clr-danger);border-color:rgba(239,68,68,.25);"
                      onclick="deleteClient(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['company_name'])) ?>')">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($clients)): ?>
        <tr>
          <td colspan="8" style="text-align:center;padding:32px;color:var(--clr-text-muted);">
            <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:8px;"></i>
            Клиенты не найдены
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade modal-dark" id="clientModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="clientModalTitle">Добавить клиента</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="clientForm" class="form-crm" novalidate>
          <input type="hidden" id="client_id" name="id">
          <div class="row g-3">
            <div class="col-12">
              <div class="form-group">
                <label for="company_name">Наименование компании *</label>
                <input type="text" id="company_name" name="company_name" required placeholder="ООО «Пример»">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="inn">ИНН *</label>
                <input type="text" id="inn" name="inn" required placeholder="1234567890" maxlength="12">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="phone">Телефон *</label>
                <input type="tel" id="phone" name="phone" required placeholder="+7 495 123-45-67">
              </div>
            </div>
            <div class="col-12">
              <div class="form-group" style="margin-bottom:0;">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required placeholder="info@company.ru">
              </div>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer" style="gap:8px;">
        <button type="button" class="btn-crm-secondary" data-bs-dismiss="modal">Отмена</button>
        <button type="submit" form="clientForm" class="btn-crm-primary">
          <i class="bi bi-check-lg"></i> Сохранить
        </button>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>