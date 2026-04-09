<?php
/**
 * users.php
 * Admin-only user management: create, edit, delete users.
 * Полная версия со всеми исправлениями.
 */

declare(strict_types=1);

session_start();

// Подключаем классы. Убедись, что пути верные.
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/User.php';

User::requireLogin();
// КРИТИЧЕСКОЕ ИСПРАВЛЕНИЕ: передаем массив [1]
User::requireRole([User::ROLE_ADMIN]);

$userModel = new User();
$flash = [];

// ── ОБРАБОТКА POST ЗАПРОСОВ (Создание, Редактирование, Удаление) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $login    = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $roleId   = (int) ($_POST['role_id'] ?? 2);

        if ($login && $password) {
            try {
                $userModel->create($login, $password, $fullName, $roleId);
                $_SESSION['flash'] = ['type' => 'success', 'msg' => "Пользователь «{$login}» создан."];
            } catch (Exception $e) {
                $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Ошибка: ' . $e->getMessage()];
            }
        } else {
            $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Логин и пароль обязательны.'];
        }
        header('Location: users.php');
        exit;
    }

    if ($action === 'edit') {
        $id       = (int) ($_POST['id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $roleId   = (int) ($_POST['role_id'] ?? 2);
        $password = trim($_POST['password'] ?? '');
        $db = Database::getInstance();
        
        try {
            if ($password) {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $db->query(
                    "UPDATE users SET full_name=?, role_id=?, password_hash=? WHERE id=?",
                    [$fullName, $roleId, $hash, $id]
                );
            } else {
                $db->query(
                    "UPDATE users SET full_name=?, role_id=? WHERE id=?",
                    [$fullName, $roleId, $id]
                );
            }
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Данные пользователя обновлены.'];
        } catch (Exception $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Ошибка обновления: ' . $e->getMessage()];
        }
        header('Location: users.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $_SESSION['user_id']) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Нельзя удалить самого себя.'];
        } else {
            Database::getInstance()->query("DELETE FROM users WHERE id=?", [$id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Пользователь удалён.'];
        }
        header('Location: users.php');
        exit;
    }
}

// ── ЗАГРУЗКА ДАННЫХ ──
$db    = Database::getInstance();
$users = $db->fetchAll("SELECT u.*, r.role_name FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.id");

if (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$pageTitle  = 'Пользователи';
$activePage = 'users';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="page-title mb-0" style="color: white;">Пользователи системы</h2>
    <p class="text-secondary small mb-0"><?= count($users) ?> записей</p>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal"
          onclick="openUserModal()">
    <i class="bi bi-person-plus me-1"></i> Добавить пользователя
  </button>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
  <?= htmlspecialchars($flash['msg']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card card-dark">
  <div class="table-responsive">
    <table class="table table-dark-crm table-hover mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Логин</th>
          <th>Полное имя</th>
          <th>Роль</th>
          <th>Создан</th>
          <th class="text-end">Действия</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td class="text-secondary"><?= $u['id'] ?></td>
          <td><strong><?= htmlspecialchars($u['login']) ?></strong></td>
          <td><?= htmlspecialchars($u['full_name'] ?? '—') ?></td>
          <td>
            <?php
              $roleId = (int)$u['role_id'];
              $badgeClass = match($roleId) {
                  1 => 'bg-danger',
                  2 => 'bg-primary',
                  3 => 'bg-info text-dark',
                  default => 'bg-secondary',
              };
            ?>
            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($u['role_name']) ?></span>
          </td>
          <td class="text-secondary small"><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-primary me-2"
                    onclick='openUserModal(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
              <i class="bi bi-pencil"></i>
            </button>
            <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
            <form method="post" class="d-inline"
                  onsubmit="return confirm('Удалить пользователя «<?= htmlspecialchars($u['login']) ?>»?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash"></i>
              </button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade modal-dark" id="userModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="userModalTitle">Добавить пользователя</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="users.php" id="userForm">
        <input type="hidden" name="action" id="userAction" value="create">
        <input type="hidden" name="id"     id="userId"     value="">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label">Логин *</label>
              <input type="text" name="username" id="fUsername" class="form-control"
                     autocomplete="off" required>
            </div>
            <div class="col-6">
              <label class="form-label">Пароль <span id="pwdHint" class="text-secondary small"></span></label>
              <input type="password" name="password" id="fPassword" class="form-control"
                     autocomplete="new-password">
            </div>
            <div class="col-12">
              <label class="form-label">Полное имя</label>
              <input type="text" name="full_name" id="fFullName" class="form-control">
            </div>
            <div class="col-12">
              <label class="form-label">Роль</label>
              <select name="role_id" id="fRoleId" class="form-select">
                <option value="1">Администратор</option>
                <option value="2">Менеджер</option>
                <option value="3">Кладовщик</option>
              </select>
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

<script>
/**
 * Открывает модальное окно для создания или редактирования
 */
function openUserModal(user = null) {
    const title = document.getElementById('userModalTitle');
    const action = document.getElementById('userAction');
    const id = document.getElementById('userId');
    const pwdHint = document.getElementById('pwdHint');
    const unameInput = document.getElementById('fUsername');
    const form = document.getElementById('userForm');

    if (user) {
        title.textContent = 'Редактировать пользователя';
        action.value = 'edit';
        id.value = user.id;
        
        // В БД поле login, в объекте из fetchAll оно тоже будет login
        unameInput.value = user.login || '';
        unameInput.readOnly = true;
        
        document.getElementById('fFullName').value = user.full_name || '';
        document.getElementById('fRoleId').value = user.role_id;
        document.getElementById('fPassword').value = '';
        pwdHint.textContent = '(пусто = не менять)';
    } else {
        form.reset();
        title.textContent = 'Добавить пользователя';
        action.value = 'create';
        id.value = '';
        unameInput.readOnly = false;
        pwdHint.textContent = '(обязателен)';
    }

    // Инициализация и показ модалки через Bootstrap 5 API
    const modalEl = document.getElementById('userModal');
    const bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
    bsModal.show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>