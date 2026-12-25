<?php
/**
 * Вспомогательные функции и бизнес-логика предметной области «Киноафиша».
 */

/**
 * Экранирование HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Значение из POST (для сохранения введённых данных формы).
 */
function old(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? (string)$_POST[$key] : $default;
}

/**
 * Отладочный вывод (только для разработки).
 */
function dd(mixed $var): void
{
    echo '<pre>';
    var_dump($var);
    echo '</pre>';
    exit;
}

/**
 * Формирование URL с учётом BASE_URL.
 */
function url(string $path = ''): string
{
    $base = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
    if ($path === '' || $path === '/') {
        return $base !== '' ? $base . '/' : '/';
    }
    return $base . '/' . ltrim($path, '/');
}

/**
 * Длина строки без обязательной зависимости от mbstring.
 */
function str_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/**
 * Проверка корректности даты в формате YYYY-MM-DD.
 */
function is_valid_date(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Расчёт возраста зрителя по дате рождения (возрастной ценз).
 * Возвращает null при некорректной дате, дате из будущего или нереальном возрасте.
 */
function calculate_age(string $birthDate): ?int
{
    if (!is_valid_date($birthDate)) {
        return null;
    }
    $birth = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
    if ($birth === false) {
        return null;
    }
    $today = new DateTimeImmutable('today');
    if ($birth > $today) {
        return null;
    }
    $age = $birth->diff($today)->y;
    if ($age < 0 || $age > 130) {
        return null;
    }
    return $age;
}

/**
 * Подпись возрастного рейтинга: 0 -> «0+», 12 -> «12+».
 */
function age_rating_label(int $rating): string
{
    return max(0, $rating) . '+';
}

/**
 * Проверка: может ли зритель указанного возраста посмотреть фильм с рейтингом $ageRating.
 */
function can_watch(int $viewerAge, int $ageRating): bool
{
    return $viewerAge >= max(0, $ageRating);
}

/**
 * Текущий возраст зрителя из сессии (если дата рождения указана).
 */
function current_age(): ?int
{
    if (empty($_SESSION['birth_date']) || !is_string($_SESSION['birth_date'])) {
        return null;
    }
    return calculate_age($_SESSION['birth_date']);
}

/**
 * Является ли текущий пользователь администратором.
 */
function is_admin_user(): bool
{
    return !empty($_SESSION['admin_authenticated']);
}

/**
 * Форматирование цены.
 */
function format_price(float|string $price): string
{
    return number_format((float)$price, 2, ',', ' ') . ' ₽';
}

/**
 * Форматирование даты сеанса.
 */
function format_datetime(string $datetime): string
{
    $ts = strtotime($datetime);
    return $ts !== false ? date('d.m.Y H:i', $ts) : $datetime;
}

/* --------------------------------------------------------------------------
 * Flash-сообщения (хранятся в сессии один запрос)
 * ------------------------------------------------------------------------ */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* --------------------------------------------------------------------------
 * CSRF-защита форм
 * ------------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(string $token): bool
{
    return $token !== ''
        && !empty($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/* --------------------------------------------------------------------------
 * Функции высшего порядка для обработки массивов из БД
 * ------------------------------------------------------------------------ */

/**
 * Фильтрация массива с помощью callback-функции.
 *
 * @template T
 * @param array<int|string, T> $items
 * @param callable(T, int|string): bool $predicate
 * @return array<int|string, T>
 */
function filterCollection(array $items, callable $predicate): array
{
    $result = [];
    foreach ($items as $key => $item) {
        if ($predicate($item, $key)) {
            $result[$key] = $item;
        }
    }
    return $result;
}

/**
 * Преобразование массива с помощью callback-функции.
 *
 * @template T
 * @param array<int|string, T> $items
 * @param callable(T, int|string): mixed $callback
 * @return array<int|string, mixed>
 */
function mapCollection(array $items, callable $callback): array
{
    $result = [];
    foreach ($items as $key => $item) {
        $result[$key] = $callback($item, $key);
    }
    return $result;
}
