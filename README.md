# ASD-Electric CRM System
### Система управления для завода кабеленесущих конструкций

---

## Описание проекта

CRM-система разработана для ООО «АСД-Электрик» в рамках двух производственных практик:
- **Отдел продаж** — управление клиентами, заказами, воронкой сбыта


---

## Технический стек

| Компонент   | Технология                          |
|-------------|-------------------------------------|
| Backend     | PHP 8.x (ООП, PDO)                  |
| База данных | MySQL 8.x                           |
| Frontend    | HTML5, Bootstrap 5.3, CSS3          |
| JavaScript  | Vanilla JS (Fetch API)              |
| Авторизация | PHP Sessions + bcrypt               |
| Дизайн      | Dark Industrial Blue Theme          |

---

## Структура проекта

```
asd-electric-crm/
├── database.sql            # Схема БД + тестовые данные
├── db_config.php           # Настройки подключения PDO
├── index.php               # Дашборд (статистика)
├── login.php               # Страница входа
├── logout.php              # Выход из системы
├── clients.php             # Управление клиентами
├── products.php            # Каталог и склад
├── orders.php              # Журнал заказов
├── users.php               # Управление пользователями (Admin)
│
├── classes/
│   ├── Database.php        # Singleton PDO wrapper
│   ├── User.php            # Аутентификация + RBAC
│   ├── Product.php         # Управление продукцией
│   ├── Order.php           # Управление заказами
│   └── Client.php          # Управление клиентами
│
├── includes/
│   ├── header.php          # Шапка + сайдбар (RBAC-меню)
│   └── footer.php          # Подвал + скрипты
│
├── assets/
│   ├── css/style.css       # Кастомная тёмная тема
│   └── js/main.js          # Fetch API, тосты, хелперы
│
└── api/
    └── update_order_status.php  # AJAX-эндпоинт статуса заказа
```

---

## Установка и запуск

### 1. Требования
- PHP 8.1+
- MySQL 8.0+
- Apache / Nginx с поддержкой mod_rewrite (или PHP built-in server)

### 2. Настройка базы данных

```sql
CREATE DATABASE asd_electric_crm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Затем импортируйте схему:
```bash
mysql -u root -p asd_electric_crm < database.sql
```

### 3. Настройка подключения

Отредактируйте `db_config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'asd_electric_crm');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```

### 4. Запуск (разработка)

```bash
# Из корня проекта:
php -S localhost:8080
```

Откройте в браузере: `http://localhost:8080/login.php`

---

## Учётные записи (тестовые)

| Роль      | Логин      | Пароль   | Доступ                            |
|-----------|------------|----------|-----------------------------------|
| Admin     | `admin`    | password123 | Все разделы + управление юзерами  |
| Manager   | `manager`  | password123 | Клиенты, заказы, продукция        |
| Warehouse | `nsalokina`| password123 | Только склад (просмотр + остатки) |


---

## RBAC — Разграничение доступа

```
Admin     → Дашборд + Клиенты + Заказы + Склад + Пользователи
Manager   → Дашборд + Клиенты + Заказы + Склад (CRUD)
Warehouse → Дашборд + Склад (просмотр + корректировка остатков)
```

---

## Архитектурные решения

### Database.php — Singleton Pattern
Гарантирует одно соединение с БД на весь HTTP-запрос. Все запросы идут через PDO prepare/execute — защита от SQL-инъекций.

### User.php — RBAC
Метод `hasRole(['Admin', 'Manager'])` — Admin автоматически проходит любую проверку. `requireRole()` выводит 403-страницу без редиректа для аудита.

### Order.php — Транзакции
Создание заказа с позициями выполняется в `PDO::beginTransaction()` — атомарность гарантирована.

### Frontend
CSS-переменные (`--asd-*`) позволяют легко сменить цветовую схему. Bootstrap 5 подключён через CDN без локальной сборки.

---





*Разработано в рамках производственной практики. Версия 1.0*
