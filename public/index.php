<?php
/**
 * Front Controller — точка входа приложения «Киноафиша» (вариант 9).
 */

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
}

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/db.php';

// Автозагрузка классов из app/core, app/models, app/controllers
spl_autoload_register(static function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $file = dirname(__DIR__) . '/app/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

require_once dirname(__DIR__) . '/app/helpers/functions.php';

// Кастомный обработчик ошибок (пишет stack trace в logs/error.log)
ErrorHandler::init();

// Сессия и cookie для сохранения состояния пользователя
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Восстановление даты рождения из cookie, если сессия была сброшена
if (empty($_SESSION['birth_date']) && !empty($_COOKIE['visitor_birth_date'])) {
    $cookieBirth = (string)$_COOKIE['visitor_birth_date'];
    if (is_valid_date($cookieBirth) && calculate_age($cookieBirth) !== null) {
        $_SESSION['birth_date'] = $cookieBirth;
    }
}

$router = new Router();

/* ---------------------------- Основные страницы --------------------------- */
$router->add('GET', '/', 'Home', 'index');
$router->add('POST', '/age', 'Home', 'setAge');
$router->add('POST', '/age/reset', 'Home', 'resetAge');

/* ----------------------------- Фильмы (CRUD) ------------------------------ */
$router->add('GET', '/films/list', 'Film', 'index');
$router->add('GET', '/films/show/(\d+)', 'Film', 'show');
$router->add('GET', '/films/create', 'Film', 'create');
$router->add('POST', '/films/store', 'Film', 'store');
$router->add('GET', '/films/edit/(\d+)', 'Film', 'edit');
$router->add('POST', '/films/update/(\d+)', 'Film', 'update');
$router->add('POST', '/films/delete/(\d+)', 'Film', 'delete');
$router->add('POST', '/films/favorite/(\d+)', 'Film', 'favorite');

/* ----------------------------- Сеансы (CRUD) ------------------------------ */
$router->add('GET', '/sessions/list', 'Session', 'index');
$router->add('GET', '/sessions/create', 'Session', 'create');
$router->add('POST', '/sessions/store', 'Session', 'store');
$router->add('GET', '/sessions/edit/(\d+)', 'Session', 'edit');
$router->add('POST', '/sessions/update/(\d+)', 'Session', 'update');
$router->add('POST', '/sessions/delete/(\d+)', 'Session', 'delete');

/* ----------------------- Вход, регистрация и выход ------------------------ */
$router->add('GET', '/login', 'Auth', 'loginForm');
$router->add('POST', '/login', 'Auth', 'login');
$router->add('GET', '/register', 'Auth', 'registerForm');
$router->add('POST', '/register', 'Auth', 'register');
$router->add('POST', '/logout', 'Auth', 'logout');

// Совместимость со старыми адресами администратора
$router->add('GET', '/admin/login', 'Auth', 'loginForm');
$router->add('POST', '/admin/login', 'Auth', 'login');
$router->add('POST', '/admin/logout', 'Auth', 'logout');

/* --------------------------------- REST API ------------------------------- */
$router->add('GET', '/api/(.+)', 'Api', 'handle');
$router->add('POST', '/api/(.+)', 'Api', 'handle');

/* ------------- Демонстрация работы обработчика ошибок (задание 6.4) -------- */
$router->add('GET', '/debug/error', 'Home', 'debugError');

$router->dispatch($_SERVER['REQUEST_URI'] ?? '/');
