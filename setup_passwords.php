<?php
/**
 * setup_passwords.php
 * ─────────────────────────────────────────────────────────────
 * Одноразовый скрипт — запустить ОДИН РАЗ после импорта БД.
 * Устанавливает корректные bcrypt-хеши для тестовых пользователей.
 *
 * После запуска УДАЛИТЕ этот файл с сервера!
 * ─────────────────────────────────────────────────────────────
 */

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

$users = [
    'admin'    => 'password123',
    'manager1' => 'password123',
    'nsalokina'=> 'password123',
];

$pdo = getDbConnection();

foreach ($users as $login => $plainPassword) {
    $hash = password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE login = ?");
    $stmt->execute([$hash, $login]);
    $affected = $stmt->rowCount();
    echo ($affected > 0)
        ? "✅ Пользователь «{$login}» — хеш установлен.<br>\n"
        : "⚠️  Пользователь «{$login}» не найден в БД.<br>\n";
}

echo "<br><strong style='color:red'>⚠️ Удалите этот файл (setup_passwords.php) с сервера!</strong>\n";
