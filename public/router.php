<?php
/**
 * Роутер для локального запуска встроенным сервером PHP:
 *   php -S 127.0.0.1:8000 -t public public/router.php
 * На виртуальном хостинге используется public/.htaccess и этот файл не нужен.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false; // отдаём статический файл (CSS, JS) как есть
}

require __DIR__ . '/index.php';
