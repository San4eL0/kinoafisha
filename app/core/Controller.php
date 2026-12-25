<?php
/**
 * Базовый контроллер: рендер представлений, JSON, редиректы,
 * проверка прав администратора и CSRF.
 */

abstract class Controller
{
    protected function render(string $view, array $data = [], string $layout = 'main'): void
    {
        View::render($view, $data, $layout);
    }

    protected function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    protected function back(string $fallback): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '') {
            $refHost = parse_url($referer, PHP_URL_HOST);
            $currentHost = $_SERVER['HTTP_HOST'] ?? '';
            if ($refHost === null || $refHost === $currentHost) {
                $this->redirect($referer);
            }
        }
        $this->redirect($fallback);
    }

    protected function isAdmin(): bool
    {
        return !empty($_SESSION['admin_authenticated']);
    }

    protected function requireAdmin(): void
    {
        if (!$this->isAdmin()) {
            flash('error', 'Требуется авторизация администратора.');
            $this->redirect(url('/admin/login'));
        }
    }

    protected function checkCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf(is_string($token) ? $token : '')) {
            ErrorHandler::log('CSRF token mismatch: ' . ($_SERVER['REQUEST_URI'] ?? ''));
            flash('error', 'Недействительный CSRF-токен. Повторите действие.');
            $this->back(url('/'));
        }
    }

    protected function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['title' => '404 — Страница не найдена']);
        exit;
    }
}
