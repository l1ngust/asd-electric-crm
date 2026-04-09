<?php
/**
 * includes/header.php
 * ─────────────────────────────────────────────────────────────
 * Outputs the full page <head>, the sidebar and the top-bar.
 */

declare(strict_types=1);

require_once __DIR__ . '/../classes/User.php';
User::requireLogin();

$pageTitle  = $pageTitle  ?? 'ASD-Electric CRM';
$activePage = $activePage ?? '';

// Build initials from session full_name
$nameParts = explode(' ', $_SESSION['full_name'] ?? 'U');
$initials  = strtoupper(
    ($nameParts[0][0] ?? '') . ($nameParts[1][0] ?? '')
);

// Role-aware nav visibility
$isAdmin        = User::isAdmin();
$isMgrOrAdmin   = User::isManagerOrAdmin();
$isWhOrAdmin    = User::isWarehouseOrAdmin();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — ASD-Electric CRM</title>

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="app-wrapper">

  <aside class="sidebar" id="sidebar">

    <div class="sidebar-logo">
      <div class="logo-mark">
        <div class="logo-icon">⚡</div>
        <div class="logo-text">
          <span class="brand">ASD-Electric</span>
          <span class="tagline">CRM System</span>
        </div>
      </div>
    </div>

    <nav class="sidebar-nav">

      <div class="nav-section-label">Главное</div>
      <a href="index.php" class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="bi bi-speedometer2"></i></span> Дашборд
      </a>

      <?php if ($isMgrOrAdmin): ?>
      <div class="nav-section-label">Продажи</div>
      <a href="clients.php" class="nav-item <?= $activePage === 'clients' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="bi bi-building"></i></span> Клиенты
      </a>
      <a href="orders.php" class="nav-item <?= $activePage === 'orders' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="bi bi-receipt"></i></span> Заказы
      </a>
      <?php endif; ?>

      <?php if ($isWhOrAdmin): ?>
      <div class="nav-section-label">Склад</div>
      <a href="products.php" class="nav-item <?= $activePage === 'products' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="bi bi-grid-3x3-gap"></i></span> Каталог / Склад
      </a>
      <?php endif; ?>

      <?php if ($isAdmin): ?>
      <div class="nav-section-label">Администрация</div>
      <a href="users.php" class="nav-item <?= $activePage === 'users' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="bi bi-people"></i></span> Пользователи
      </a>
      <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar"><?= htmlspecialchars($initials) ?></div>
        <div class="user-info">
          <div class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?></div>
          <div class="user-role"><?= htmlspecialchars($_SESSION['role_name'] ?? '') ?></div>
        </div>
      </div>
    </div>

  </aside>

  <div class="main-content">
    <header class="topbar">
      <button class="btn-icon d-md-none me-2" id="sidebarToggle" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Toggle sidebar">
        <i class="bi bi-list"></i>
      </button>

      <span class="topbar-title">
        <i class="bi bi-layout-three-columns me-2 text-muted-crm" style="font-size:0.8rem;"></i>
        <?= htmlspecialchars($pageTitle) ?>
      </span>

      <div class="topbar-actions">
        <a href="logout.php" class="btn-crm-secondary" style="font-size:0.8rem; padding:5px 12px;">
          <i class="bi bi-box-arrow-right"></i>
          <span class="d-none d-sm-inline">Выйти</span>
        </a>
      </div>
    </header>

    <main class="page-content">