<?php
/**
 * login.php
 * Authentication page. Handles GET (show form) and POST (process).
 */

declare(strict_types=1);

session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/classes/User.php';

$error    = '';
$loginVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $loginVal = htmlspecialchars($login);

    if ($login === '' || $password === '') {
        $error = 'Введите логин и пароль.';
    } else {
        $userObj = new User();
        if ($userObj->login($login, $password)) {
            header('Location: index.php');
            exit;
        } else {
            $error = 'Неверный логин или пароль.';
        }
    }
}

$demoAccounts = [
    ['login' => 'admin',     'role' => 'Admin',     'pass' => 'password123'],
    ['login' => 'manager1',  'role' => 'Менеджер',  'pass' => 'password123'],
    ['login' => 'nsalokina', 'role' => 'Склад',     'pass' => 'password123'],
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Вход — ASD-Electric CRM</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">

    <div class="login-logo">
      <div class="logo-circle">⚡</div>
      <h1>ASD-Electric</h1>
      <p>CRM &amp; Warehouse System</p>
    </div>

    <?php if ($error): ?>
    <div class="alert-crm alert-crm-danger" role="alert">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="form-crm">
      <div class="form-group">
        <label for="login">Логин</label>
        <input type="text" id="login" name="login"
               value="<?= $loginVal ?>"
               autocomplete="username" required placeholder="Введите логин">
      </div>
      <div class="form-group" style="margin-bottom:22px;">
        <label for="password">Пароль</label>
        <input type="password" id="password" name="password"
               autocomplete="current-password" required placeholder="••••••••">
      </div>
      <button type="submit" class="btn-crm-primary w-100" style="justify-content:center;padding:11px;">
        <i class="bi bi-unlock"></i> Войти в систему
      </button>
    </form>

    <hr class="divider" style="margin-top:28px;">
    <p style="font-size:.72rem;color:var(--clr-text-muted);text-align:center;margin-bottom:10px;
              text-transform:uppercase;letter-spacing:1px;">Демо-доступы (учебный отчёт)</p>
    <div style="display:flex;flex-direction:column;gap:6px;">
      <?php foreach ($demoAccounts as $acc): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;
                  background:var(--clr-bg-input);border:1px solid var(--clr-border);
                  border-radius:var(--radius-sm);padding:7px 12px;font-size:.8rem;">
        <div>
          <span class="sku"><?= $acc['login'] ?></span>
          <span style="color:var(--clr-text-muted);margin-left:6px;"><?= $acc['role'] ?></span>
        </div>
        <span style="color:var(--clr-text-muted);font-family:var(--font-mono);font-size:.75rem;">
          <?= $acc['pass'] ?>
        </span>
      </div>
      <?php endforeach; ?>
    </div>

  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
