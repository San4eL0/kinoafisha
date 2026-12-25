<?php
/**
 * Общие настройки приложения «Киноафиша» (вариант 9).
 */

define('APP_NAME', 'Киноафиша');
define('APP_VERSION', '1.0');
define('DEBUG', false);

// Базовый URL. Если сайт расположен в корне домена — оставьте пустую строку.
define('BASE_URL', '');

// Часовой пояс для расчёта дат сеансов и возраста зрителя.
define('APP_TIMEZONE', 'Europe/Moscow');
date_default_timezone_set(APP_TIMEZONE);

// Простая авторизация администратора (учебный проект).
// На реальном хостинге обязательно смените пароль.
define('ADMIN_LOGIN', 'admin');
define('ADMIN_PASSWORD', 'admin123');

// Токен доступа к REST API.
// Передаётся в заголовке: Authorization: Bearer <token>
define('API_TOKEN', 'kinoafisha-api-token-2026');
